<?php
// CU-16 Pedidos listos para entregar (mostrador y carro) y CU-19 historial con filtros
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CAJERO, ROL_BARISTA, ROL_DUENO]);
require __DIR__ . '/../php/pedidos.php';

$es_dueno = tiene_rol([ROL_DUENO]);
$ve_historial = tiene_rol([ROL_CAJERO, ROL_DUENO]);
$puede_cancelar = tiene_rol([ROL_CAJERO, ROL_DUENO]);

// ---------- Listos para entregar
$listos = consultar(
    "SELECT p.id_pedido, p.origen, p.nombre_cliente, p.tipo_entrega, p.datos_carro, p.estado, p.metodo_pago,
            TIMESTAMPDIFF(MINUTE, p.creado_en, NOW()) AS minutos, t.total
     FROM pedido p JOIN v_pedido_total t ON t.id_pedido = p.id_pedido
     WHERE p.estado = 'listo'
     ORDER BY p.tipo_entrega = 'carro' DESC, p.creado_en"
);
$lineas_listos = lineas_de_pedidos(array_column($listos, 'id_pedido'));

// ---------- Historial
$hoy = date('Y-m-d');
$fecha_valida = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
$filtros = [
    'desde' => $fecha_valida($_GET['desde'] ?? null) ?? $hoy,
    'hasta' => $fecha_valida($_GET['hasta'] ?? null) ?? $hoy,
    'estado' => in_array($_GET['estado'] ?? '', ESTADOS_PEDIDO, true) ? $_GET['estado'] : '',
    'origen' => in_array($_GET['origen'] ?? '', ['caja', 'app'], true) ? $_GET['origen'] : '',
    'cajero' => $es_dueno ? (string) ($_GET['cajero'] ?? '') : (string) id_usuario_actual(),
];
if ($filtros['desde'] > $filtros['hasta']) {
    [$filtros['desde'], $filtros['hasta']] = [$filtros['hasta'], $filtros['desde']];
}

$historial = [];
$cajeros = [];
if ($ve_historial) {
    $sql = "SELECT p.id_pedido, p.creado_en, p.nombre_cliente, p.origen, p.estado, p.metodo_pago, p.tipo_entrega,
                   p.id_cajero, CONCAT(u.nombre, ' ', u.apellido) AS cajero, t.total
            FROM pedido p
            JOIN v_pedido_total t ON t.id_pedido = p.id_pedido
            LEFT JOIN usuario u ON u.id_usuario = p.id_cajero
            WHERE p.creado_en >= ? AND p.creado_en < ? + INTERVAL 1 DAY";
    $params = [$filtros['desde'], $filtros['hasta']];
    if ($filtros['estado'] !== '') {
        $sql .= ' AND p.estado = ?';
        $params[] = $filtros['estado'];
    }
    if ($filtros['origen'] !== '') {
        $sql .= ' AND p.origen = ?';
        $params[] = $filtros['origen'];
    }
    // El Cajero ve solo los pedidos que él cobró; el Dueño puede filtrar por cajero
    if ($filtros['cajero'] === 'eliminado') {
        $sql .= " AND p.origen = 'caja' AND p.id_cajero IS NULL";
    } elseif ($filtros['cajero'] !== '') {
        $sql .= ' AND p.id_cajero = ?';
        $params[] = (int) $filtros['cajero'];
    }
    $sql .= ' ORDER BY p.creado_en DESC, p.id_pedido DESC LIMIT 300';
    $historial = consultar($sql, $params);
    if ($es_dueno) {
        $cajeros = consultar(
            "SELECT DISTINCT u.id_usuario, CONCAT(u.nombre, ' ', u.apellido) AS nombre
             FROM usuario u JOIN pedido p ON p.id_cajero = u.id_usuario ORDER BY nombre"
        );
    }
}

$titulo = t('menu.pedidos');
$seccion = 'pedidos';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('menu.pedidos')) ?></h1>
    <p><?= e(t('pedidos.descripcion')) ?></p>
  </div>
  <?php if (tiene_rol([ROL_CAJERO, ROL_DUENO])): ?>
    <a class="boton boton-principal" href="<?= e(url('vistas/caja/nueva-venta.php')) ?>">+ <?= e(t('menu.nueva_venta')) ?></a>
  <?php endif; ?>
</div>

<section aria-labelledby="titulo-listos">
  <h2 id="titulo-listos"><?= e(t('pedidos.listos')) ?> <span class="etiqueta"><?= count($listos) ?></span></h2>
  <?php if (!$listos): ?>
    <p class="tarjeta vacio"><?= e(t('pedidos.sin_listos')) ?></p>
  <?php else: ?>
    <div class="cola cola-filas">
      <?php foreach ($listos as $p): ?>
        <article class="tarjeta-pedido listo pedido-listo-fila">
          <div class="tarjeta-pedido-cabeza">
            <div>
              <div class="tarjeta-pedido-numero">#<?= e($p['id_pedido']) ?></div>
              <div class="tarjeta-pedido-cliente"><?= e(nombre_visible_pedido($p)) ?></div>
            </div>
            <div class="tarjeta-pedido-meta">
              <?= etiqueta_estado($p['estado']) ?>
              <?php if ($p['origen'] === 'app'): ?><span class="etiqueta etiqueta-app"><?= e(t('cola.app')) ?></span><?php endif; ?>
              <span class="espera"><?= e(t('cola.minutos', ['n' => max(0, (int) $p['minutos'])])) ?></span>
            </div>
          </div>
          <?php if ($p['tipo_entrega'] === 'carro'): ?>
            <div class="carro"><?= e(t('cola.carro', ['carro' => $p['datos_carro']])) ?></div>
          <?php else: ?>
            <div class="carro carro-mostrador"><?= e(t('pedidos.en_mostrador')) ?></div>
          <?php endif; ?>
          <ul class="tarjeta-pedido-lineas">
            <?php foreach ($lineas_listos[(int) $p['id_pedido']] ?? [] as $l): ?>
              <li>
                <strong><?= e($l['cantidad'] . ' × ' . $l['nombre']) ?></strong>
                <?php if ($l['es_canje']): ?><span class="etiqueta"><?= e(t('cola.canje')) ?></span><?php endif; ?>
                <?php if ($l['opciones']): ?><span class="linea-opciones" title="<?= e(texto_opciones($l)) ?>"><?= e(texto_opciones($l)) ?></span><?php endif; ?>
                <?php if ($l['nota']): ?><span class="linea-nota">“<?= e($l['nota']) ?>”</span><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="tarjeta-pedido-acciones">
            <p class="sin-margen suave"><?= e(t('comun.total')) ?>: <strong><?= e(dinero($p['total'])) ?></strong> · <?= e(t('pago.' . $p['metodo_pago'])) ?></p>
            <form method="post" action="<?= e(url('vistas/pedidos/cambiar_estado_post.php')) ?>" class="mt-1">
              <?= csrf_campo() ?>
              <input type="hidden" name="id_pedido" value="<?= e($p['id_pedido']) ?>">
              <input type="hidden" name="estado" value="entregado">
              <input type="hidden" name="volver" value="vistas/pedidos/index.php">
              <button type="submit" class="boton boton-secundario boton-grande"><?= e(t('pedidos.entregar')) ?></button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php if ($ve_historial): ?>
  <section class="mt-1" aria-labelledby="titulo-historial" style="margin-top:2rem">
    <h2 id="titulo-historial"><?= e($es_dueno ? t('pedidos.historial') : t('pedidos.historial_propio')) ?></h2>
    <form method="get" class="tarjeta formulario filtros">
      <div class="formulario-fila">
        <div class="campo">
          <label for="desde"><?= e(t('filtro.desde')) ?></label>
          <input type="date" id="desde" name="desde" value="<?= e($filtros['desde']) ?>" max="<?= e($hoy) ?>">
        </div>
        <div class="campo">
          <label for="hasta"><?= e(t('filtro.hasta')) ?></label>
          <input type="date" id="hasta" name="hasta" value="<?= e($filtros['hasta']) ?>" max="<?= e($hoy) ?>">
        </div>
        <div class="campo">
          <label for="estado"><?= e(t('pedidos.estado')) ?></label>
          <select id="estado" name="estado">
            <option value=""><?= e(t('comun.todos')) ?></option>
            <?php foreach (ESTADOS_PEDIDO as $estado): ?>
              <option value="<?= e($estado) ?>" <?= $filtros['estado'] === $estado ? 'selected' : '' ?>><?= e(t('estado.' . $estado)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?= selector_toque('origen', t('pedidos.origen'), ['' => t('comun.todos'), 'caja' => t('origen.caja'), 'app' => t('origen.app')], (string) $filtros['origen']) ?>
        <?php if ($es_dueno): ?>
          <div class="campo">
            <label for="cajero"><?= e(t('pedidos.cajero')) ?></label>
            <select id="cajero" name="cajero">
              <option value=""><?= e(t('comun.todos')) ?></option>
              <?php foreach ($cajeros as $c): ?>
                <option value="<?= e($c['id_usuario']) ?>" <?= $filtros['cajero'] === (string) $c['id_usuario'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
              <?php endforeach; ?>
              <option value="eliminado" <?= $filtros['cajero'] === 'eliminado' ? 'selected' : '' ?>><?= e(t('usuarios.usuario_eliminado')) ?></option>
            </select>
          </div>
        <?php endif; ?>
      </div>
      <div class="acciones-formulario">
        <button type="submit" class="boton boton-principal"><?= e(t('comun.filtrar')) ?></button>
        <a class="boton boton-texto" href="<?= e(url('vistas/pedidos/index.php')) ?>"><?= e(t('comun.limpiar')) ?></a>
        <span class="suave"><?= e(t('pedidos.resultados', ['n' => count($historial), 'total' => dinero(array_sum(array_map(fn ($h) => $h['estado'] === 'cancelado' ? 0 : $h['total'], $historial)))])) ?></span>
      </div>
    </form>

    <div class="tabla-envoltura mt-1">
      <table class="tabla tabla-apilada tabla-ancha">
        <thead>
          <tr>
            <th style="width:4rem">#</th>
            <th style="width:8rem"><?= e(t('comun.fecha')) ?></th>
            <th><?= e(t('pedidos.cliente')) ?></th>
            <th style="width:5.5rem"><?= e(t('pedidos.origen')) ?></th>
            <?php if ($es_dueno): ?><th style="width:7rem"><?= e(t('pedidos.cajero')) ?></th><?php endif; ?>
            <th style="width:8rem"><?= e(t('pedidos.estado')) ?></th>
            <th class="numero" style="width:5.5rem"><?= e(t('comun.total')) ?></th>
            <th style="width:5.5rem"><?= e(t('comun.acciones')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($historial as $h): ?>
            <tr>
              <td data-label="#"><strong>#<?= e($h['id_pedido']) ?></strong></td>
              <td data-label="<?= e(t('comun.fecha')) ?>"><?= e(fecha($h['creado_en'])) ?></td>
              <td data-label="<?= e(t('pedidos.cliente')) ?>"><?= e(nombre_visible_pedido($h)) ?></td>
              <td data-label="<?= e(t('pedidos.origen')) ?>">
                <?= e(t('origen.' . $h['origen'])) ?><?= $h['tipo_entrega'] === 'carro' ? ' · ' . e(t('entrega.carro')) : '' ?>
              </td>
              <?php if ($es_dueno): ?>
                <td data-label="<?= e(t('pedidos.cajero')) ?>">
                  <?= $h['origen'] === 'app' ? '—' : e($h['cajero'] ?? t('usuarios.usuario_eliminado')) ?>
                </td>
              <?php endif; ?>
              <td data-label="<?= e(t('pedidos.estado')) ?>"><?= etiqueta_estado($h['estado']) ?></td>
              <td data-label="<?= e(t('comun.total')) ?>" class="numero"><?= e(dinero($h['total'])) ?></td>
              <td data-label="<?= e(t('comun.acciones')) ?>" class="celda-menu">
                <?= menu_acciones_inicio('#' . $h['id_pedido']) ?>
                  <a href="<?= e(url('vistas/pedidos/detalle.php?id=' . $h['id_pedido'])) ?>">
                    <?= icono_accion('ver') ?>
                    <?= e(t('comun.ver')) ?>
                  </a>
                  <?php if ($puede_cancelar && $h['estado'] === 'recibido'): ?>
                    <?= menu_acciones_separador() ?>
                    <form method="post" action="<?= e(url('vistas/pedidos/cancelar_post.php')) ?>"
                          <?= confirmacion(t('pedidos.confirmar_cancelar', ['numero' => $h['id_pedido']]), t('confirmar.si_cancelar_pedido'), t('confirmar.no_cancelar_pedido')) ?>>
                      <?= csrf_campo() ?>
                      <input type="hidden" name="id_pedido" value="<?= e($h['id_pedido']) ?>">
                      <input type="hidden" name="volver" value="<?= e('vistas/pedidos/index.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>">
                      <button type="submit" class="peligro">
                        <?= icono_accion('cancelar') ?>
                        <?= e(t('comun.cancelar')) ?>
                      </button>
                    </form>
                  <?php endif; ?>
                <?= menu_acciones_fin() ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$historial): ?>
            <tr><td colspan="8" class="vacio" data-label=""><?= e(t('pedidos.sin_historial')) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../php/footer.php'; ?>
