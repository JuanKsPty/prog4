<?php
// CU-10 Stock y alertas de insumos bajo el mínimo; costos solo para el Dueño (CU-17)
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_BARISTA, ROL_ENCARGADO, ROL_DUENO]);

$es_dueno = tiene_rol([ROL_DUENO]);
$puede_editar = tiene_rol([ROL_ENCARGADO, ROL_DUENO]);

if (es_post()) {
    verificar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id_insumo'] ?? 0);
    if (!$puede_editar || ($accion === 'costo' && !$es_dueno)) {
        flash('error', t('error.sin_permiso'));
        redirigir('vistas/inventario/index.php');
    }
    try {
        if ($accion === 'nuevo') {
            $nombre = texto_post('nombre', 60);
            $unidad = in_array($_POST['unidad'] ?? '', ['g', 'ml', 'unidad'], true) ? $_POST['unidad'] : '';
            $minimo = decimal_post('stock_minimo');
            if ($nombre === '' || $unidad === '' || $minimo === null || $minimo < 0) {
                flash('error', t('inventario.error_nuevo'));
            } else {
                // El costo lo fija el Dueño; el stock entra con una Entrada
                $costo = $es_dueno ? max(0, (float) decimal_post('costo_unitario')) : 0.0;
                ejecutar('INSERT INTO insumo (nombre, unidad, stock_minimo, costo_unitario) VALUES (?, ?, ?, ?)', [$nombre, $unidad, $minimo, $costo]);
                flash('exito', t('inventario.creado', ['insumo' => $nombre]));
            }
        } elseif ($accion === 'minimo') {
            $minimo = decimal_post('stock_minimo');
            if ($minimo === null || $minimo < 0) {
                flash('error', t('inventario.error_cantidad'));
            } else {
                ejecutar('UPDATE insumo SET stock_minimo = ? WHERE id_insumo = ?', [$minimo, $id]);
                flash('exito', t('inventario.minimo_guardado'));
            }
        } elseif ($accion === 'costo') {
            $costo = decimal_post('costo_unitario');
            if ($costo === null || $costo < 0 || $costo > 999999) {
                flash('error', t('inventario.error_costo'));
            } else {
                ejecutar('UPDATE insumo SET costo_unitario = ? WHERE id_insumo = ?', [$costo, $id]);
                flash('exito', t('inventario.costo_guardado'));
            }
        }
    } catch (mysqli_sql_exception $e) {
        flash('error', mensaje_error_bd($e));
    }
    redirigir('vistas/inventario/index.php');
}

$insumos = consultar('SELECT * FROM insumo ORDER BY nombre');
$alertas = array_filter($insumos, fn ($i) => (float) $i['stock_actual'] < (float) $i['stock_minimo']);
$movimientos = consultar(
    "SELECT m.fecha, m.tipo, m.cantidad, m.nota, m.id_pedido, i.nombre AS insumo, i.unidad, CONCAT(u.nombre, ' ', u.apellido) AS usuario
     FROM movimiento_inventario m
     JOIN insumo i ON i.id_insumo = m.id_insumo
     LEFT JOIN usuario u ON u.id_usuario = m.id_usuario
     ORDER BY m.fecha DESC, m.id_movimiento DESC LIMIT 25"
);
$valor_total = array_sum(array_map(fn ($i) => max(0, (float) $i['stock_actual']) * (float) $i['costo_unitario'], $insumos));

$titulo = t('menu.inventario');
$seccion = 'inventario';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('menu.inventario')) ?></h1>
    <p><?= e($puede_editar ? t('inventario.descripcion') : t('inventario.descripcion_lectura')) ?></p>
  </div>
  <?php if ($puede_editar): ?>
    <a class="boton boton-principal" href="<?= e(url('vistas/inventario/movimiento.php')) ?>">+ <?= e(t('inventario.registrar')) ?></a>
  <?php endif; ?>
</div>

<?php if ($alertas): ?>
  <div class="aviso aviso-error" role="alert">
    <?= e(t('inventario.alertas', ['n' => count($alertas)])) ?>
    <ul>
      <?php foreach ($alertas as $a): ?>
        <li><strong><?= e($a['nombre']) ?></strong>: <?= e(t('inventario.alerta_linea', [
            'stock' => cantidad($a['stock_actual']) . ' ' . unidad($a['unidad']),
            'minimo' => cantidad($a['stock_minimo']) . ' ' . unidad($a['unidad']),
        ])) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php else: ?>
  <div class="aviso aviso-exito"><?= e(t('inventario.sin_alertas')) ?></div>
<?php endif; ?>

<section class="tarjeta">
  <div class="encabezado-pagina" style="margin-bottom:.75rem">
    <h2 class="sin-margen"><?= e(t('inventario.stock')) ?></h2>
    <?php if ($es_dueno): ?><span class="suave"><?= e(t('inventario.valor_total', ['valor' => dinero($valor_total)])) ?></span><?php endif; ?>
  </div>
  <div class="tabla-envoltura">
    <table class="tabla tabla-apilada tabla-ancha tabla-inventario">
      <thead>
        <tr>
          <th><?= e(t('inventario.insumo')) ?></th>
          <th class="numero" style="width:8rem"><?= e(t('inventario.stock_actual')) ?></th>
          <th style="width:10rem"><?= e(t('inventario.minimo')) ?></th>
          <?php if ($es_dueno): ?><th style="width:15.5rem"><?= e(t('inventario.costo_unitario')) ?></th><?php endif; ?>
          <?php if ($puede_editar): ?><th style="width:5.5rem"><?= e(t('comun.acciones')) ?></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($insumos as $i): ?>
          <?php $bajo = (float) $i['stock_actual'] < (float) $i['stock_minimo']; ?>
          <tr class="<?= $bajo ? 'fila-alerta' : '' ?>">
            <td data-label="<?= e(t('inventario.insumo')) ?>">
              <strong><?= e($i['nombre']) ?></strong>
              <?php if ($bajo): ?><span class="etiqueta etiqueta-alerta"><?= e(t('inventario.bajo_minimo')) ?></span><?php endif; ?>
            </td>
            <td data-label="<?= e(t('inventario.stock_actual')) ?>" class="numero"><strong><?= e(cantidad($i['stock_actual'])) ?></strong> <?= e(unidad($i['unidad'])) ?></td>
            <td data-label="<?= e(t('inventario.minimo')) ?>">
              <?php if ($puede_editar): ?>
                <form method="post" class="editar-en-linea">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="minimo">
                  <input type="hidden" name="id_insumo" value="<?= e($i['id_insumo']) ?>">
<<<<<<< HEAD
                  <span class="editar-texto"><?= e(cantidad($i['stock_minimo']) . ' ' . unidad($i['unidad'])) ?></span>
                  <span class="editar-campo">
                    <label class="solo-lector" for="min-<?= e($i['id_insumo']) ?>"><?= e(t('inventario.minimo')) ?></label>
                    <input type="number" id="min-<?= e($i['id_insumo']) ?>" name="stock_minimo" value="<?= e(cantidad_campo($i['stock_minimo'])) ?>" min="0" step="0.01" style="width:4.5rem">
                  </span>
                  <button type="submit" class="boton-icono editar-boton"
                          aria-label="<?= e(t('comun.editar_de', ['que' => mb_strtolower(t('inventario.minimo')), 'nombre' => $i['nombre']])) ?>"
                          data-etiqueta-guardar="<?= e(t('comun.guardar_de', ['que' => mb_strtolower(t('inventario.minimo')), 'nombre' => $i['nombre']])) ?>">
                    <span class="icono-lapiz"><?= icono_accion('editar') ?></span>
                    <span class="icono-gancho"><?= icono_accion('confirmar') ?></span>
                  </button>
=======
                  <label class="solo-lector" for="min-<?= e($i['id_insumo']) ?>"><?= e(t('inventario.minimo')) ?></label>
                  <input type="number" id="min-<?= e($i['id_insumo']) ?>" name="stock_minimo" value="<?= e(cantidad_campo($i['stock_minimo'])) ?>" min="0" step="0.01" style="width:6.5rem">
                  <button type="submit" class="boton boton-chico"><?= e(t('comun.guardar')) ?></button>
>>>>>>> fix/minimo-inventario
                </form>
              <?php else: ?>
                <?= e(cantidad($i['stock_minimo']) . ' ' . unidad($i['unidad'])) ?>
              <?php endif; ?>
            </td>
            <?php if ($es_dueno): ?>
              <td data-label="<?= e(t('inventario.costo_unitario')) ?>">
                <?php $costo = rtrim(rtrim($i['costo_unitario'], '0'), '.'); ?>
                <form method="post" class="editar-en-linea">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="costo">
                  <input type="hidden" name="id_insumo" value="<?= e($i['id_insumo']) ?>">
                  <span class="editar-texto">B/. <?= e($costo === '' ? '0' : $costo) ?> <span class="suave">/ <?= e(unidad($i['unidad'])) ?></span></span>
                  <span class="editar-campo">
                    <label class="solo-lector" for="costo-<?= e($i['id_insumo']) ?>"><?= e(t('inventario.costo_unitario')) ?></label>
                    <span class="suave">B/.</span>
                    <input type="number" id="costo-<?= e($i['id_insumo']) ?>" name="costo_unitario" value="<?= e($costo) ?>" min="0" step="0.0001" style="width:4.5rem">
                    <span class="suave unidad-campo">/ <?= e(unidad($i['unidad'])) ?></span>
                  </span>
                  <button type="submit" class="boton-icono editar-boton"
                          aria-label="<?= e(t('comun.editar_de', ['que' => mb_strtolower(t('inventario.costo_unitario')), 'nombre' => $i['nombre']])) ?>"
                          data-etiqueta-guardar="<?= e(t('comun.guardar_de', ['que' => mb_strtolower(t('inventario.costo_unitario')), 'nombre' => $i['nombre']])) ?>">
                    <span class="icono-lapiz"><?= icono_accion('editar') ?></span>
                    <span class="icono-gancho"><?= icono_accion('confirmar') ?></span>
                  </button>
                </form>
              </td>
            <?php endif; ?>
            <?php if ($puede_editar): ?>
              <td data-label="<?= e(t('comun.acciones')) ?>" class="celda-menu">
                <?= menu_acciones_inicio($i['nombre']) ?>
                  <a href="<?= e(url('vistas/inventario/movimiento.php?id=' . $i['id_insumo'])) ?>">
                    <?= icono_accion('movimiento') ?>
                    <?= e(t('inventario.movimiento')) ?>
                  </a>
                <?= menu_acciones_fin() ?>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<div class="rejilla rejilla-2 mt-1">
  <section class="tarjeta">
    <h2><?= e(t('inventario.ultimos')) ?></h2>
    <ul class="lista-simple">
      <?php foreach ($movimientos as $m): ?>
        <li>
          <span class="etiqueta <?= (float) $m['cantidad'] < 0 ? 'etiqueta-gris' : 'etiqueta-matcha' ?>"><?= e(t('movimiento.' . $m['tipo'])) ?></span>
          <strong><?= e(((float) $m['cantidad'] > 0 ? '+' : '') . cantidad($m['cantidad']) . ' ' . unidad($m['unidad'])) ?></strong>
          <?= e($m['insumo']) ?>
          <br><small class="suave">
            <?= e(fecha($m['fecha'])) ?> · <?= e($m['usuario'] ?? t('usuarios.usuario_eliminado')) ?>
            <?php if ($m['id_pedido']): ?> · <?= e(t('pedidos.detalle', ['numero' => $m['id_pedido']])) ?><?php endif; ?>
            <?php if ($m['nota']): ?> · “<?= e($m['nota']) ?>”<?php endif; ?>
          </small>
        </li>
      <?php endforeach; ?>
      <?php if (!$movimientos): ?><li class="vacio"><?= e(t('comun.sin_datos')) ?></li><?php endif; ?>
    </ul>
  </section>

  <?php if ($puede_editar): ?>
    <section class="tarjeta">
      <h2><?= e(t('inventario.nuevo')) ?></h2>
      <form method="post" class="formulario">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="nuevo">
        <div class="campo">
          <label for="nuevo-nombre"><?= e(t('comun.nombre')) ?></label>
          <input type="text" id="nuevo-nombre" name="nombre" maxlength="60" required>
        </div>
        <div class="formulario-fila">
          <?= selector_toque('unidad', t('inventario.unidad'), ['g' => unidad('g'), 'ml' => unidad('ml'), 'unidad' => unidad('unidad')], 'g') ?>
          <div class="campo">
            <label for="nuevo-minimo"><?= e(t('inventario.minimo')) ?></label>
            <input type="number" id="nuevo-minimo" name="stock_minimo" min="0" step="0.01" value="0" required>
          </div>
          <?php if ($es_dueno): ?>
            <div class="campo">
              <label for="nuevo-costo"><?= e(t('inventario.costo_unitario')) ?></label>
              <input type="number" id="nuevo-costo" name="costo_unitario" min="0" step="0.0001" value="0">
            </div>
          <?php endif; ?>
        </div>
        <p class="ayuda suave sin-margen"><small><?= e(t('inventario.nuevo_ayuda')) ?></small></p>
        <div class="acciones-formulario">
          <button type="submit" class="boton boton-principal"><?= e(t('comun.agregar')) ?></button>
        </div>
      </form>
    </section>
  <?php endif; ?>
</div>
<?php $scripts = ['assets/js/editar-en-linea.js']; ?>
<?php require __DIR__ . '/../php/footer.php'; ?>
