<?php
// Detalle de un pedido: líneas, opciones, total, historial de estados y acciones
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CAJERO, ROL_BARISTA, ROL_DUENO]);
require __DIR__ . '/../php/pedidos.php';

$id = (int) ($_GET['id'] ?? 0);
$pedido = consultar_uno(
    "SELECT p.*, t.total, t.costo,
            CONCAT(c.nombre, ' ', c.apellido) AS cajero, CONCAT(cl.nombre, ' ', cl.apellido) AS cliente_cuenta, cl.username AS cliente_usuario
     FROM pedido p
     JOIN v_pedido_total t ON t.id_pedido = p.id_pedido
     LEFT JOIN usuario c ON c.id_usuario = p.id_cajero
     LEFT JOIN usuario cl ON cl.id_usuario = p.id_cliente
     WHERE p.id_pedido = ?",
    [$id]
);
if (!$pedido) {
    flash('error', t('pedidos.no_existe'));
    redirigir('vistas/pedidos/index.php');
}
$lineas = lineas_de_pedidos([$id])[$id] ?? [];
$historial = consultar(
    "SELECT h.estado, h.fecha, CONCAT(u.nombre, ' ', u.apellido) AS usuario
     FROM historial_estado h LEFT JOIN usuario u ON u.id_usuario = h.id_usuario
     WHERE h.id_pedido = ? ORDER BY h.fecha, h.id_historial",
    [$id]
);
$es_dueno = tiene_rol([ROL_DUENO]);

// Siguiente paso según el estado y el rol (igual que en cambiar-estado.php)
$siguiente = match ($pedido['estado']) {
    'recibido' => tiene_rol([ROL_BARISTA, ROL_DUENO]) ? ['en_preparacion', t('cola.empezar')] : null,
    'en_preparacion' => tiene_rol([ROL_BARISTA, ROL_DUENO]) ? ['listo', t('cola.marcar_listo')] : null,
    'listo' => ['entregado', t('pedidos.entregar')],
    default => null,
};
$puede_cancelar = $pedido['estado'] === 'recibido' && tiene_rol([ROL_CAJERO, ROL_DUENO]);

$titulo = t('pedidos.detalle', ['numero' => $id]);
$seccion = 'pedidos';
require __DIR__ . '/../php/header.php';
?>
<?= migas([[t('menu.pedidos'), 'vistas/pedidos/index.php'], [t('pedidos.detalle', ['numero' => $id]), null]]) ?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('pedidos.detalle', ['numero' => $id])) ?> <?= etiqueta_estado($pedido['estado']) ?></h1>
    <p><?= e(fecha($pedido['creado_en'])) ?> · <?= e(t('origen.' . $pedido['origen'])) ?></p>
  </div>
</div>

<div class="rejilla rejilla-2">
  <section class="tarjeta">
    <h2><?= e(t('pedidos.datos')) ?></h2>
    <dl class="datos">
      <dt><?= e(t('pedidos.cliente')) ?></dt>
      <dd><?= e(nombre_visible_pedido($pedido)) ?><?= $pedido['cliente_usuario'] ? ' (' . e($pedido['cliente_usuario']) . ')' : '' ?></dd>
      <dt><?= e(t('pedidos.entrega')) ?></dt>
      <dd><?= e(t('entrega.' . $pedido['tipo_entrega'])) ?><?= $pedido['tipo_entrega'] === 'carro' ? ': <strong>' . e($pedido['datos_carro']) . '</strong>' : '' ?></dd>
      <dt><?= e(t('pedidos.metodo')) ?></dt>
      <dd><?= e(t('pago.' . $pedido['metodo_pago'])) ?></dd>
      <?php if ($pedido['origen'] === 'caja'): ?>
        <dt><?= e(t('pedidos.cajero')) ?></dt>
        <dd><?= e($pedido['cajero'] ?? t('usuarios.usuario_eliminado')) ?></dd>
      <?php endif; ?>
    </dl>
    <?php if ($siguiente || $puede_cancelar): ?>
      <div class="acciones-formulario mt-1">
        <?php if ($siguiente): ?>
          <form method="post" action="<?= e(url('vistas/pedidos/cambiar_estado_post.php')) ?>">
            <?= csrf_campo() ?>
            <input type="hidden" name="id_pedido" value="<?= e($id) ?>">
            <input type="hidden" name="estado" value="<?= e($siguiente[0]) ?>">
            <input type="hidden" name="volver" value="vistas/pedidos/detalle.php?id=<?= e($id) ?>">
            <button type="submit" class="boton boton-secundario"><?= e($siguiente[1]) ?></button>
          </form>
        <?php endif; ?>
        <?php if ($puede_cancelar): ?>
          <form method="post" action="<?= e(url('vistas/pedidos/cancelar_post.php')) ?>"
                <?= confirmacion(t('pedidos.confirmar_cancelar', ['numero' => $id]), t('confirmar.si_cancelar_pedido'), t('confirmar.no_cancelar_pedido')) ?>>
            <?= csrf_campo() ?>
            <input type="hidden" name="id_pedido" value="<?= e($id) ?>">
            <input type="hidden" name="volver" value="vistas/pedidos/detalle.php?id=<?= e($id) ?>">
            <button type="submit" class="boton boton-peligro"><?= e(t('pedidos.cancelar_pedido')) ?></button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="tarjeta">
    <h2><?= e(t('pedidos.historial_estados')) ?></h2>
    <ol class="lista-simple historial-estados">
      <?php foreach ($historial as $h): ?>
        <li><?= etiqueta_estado($h['estado']) ?> <span><?= e(fecha($h['fecha'])) ?> · <span class="suave"><?= e($h['usuario'] ?? t('usuarios.usuario_eliminado')) ?></span></span></li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>

<section class="tarjeta mt-1">
  <h2><?= e(t('pedidos.productos')) ?></h2>
  <div class="tabla-envoltura">
    <table class="tabla tabla-apilada tabla-detalle">
      <thead>
        <tr>
          <th><?= e(t('pedidos.producto')) ?></th>
          <th class="col-opciones"><span class="solo-lector"><?= e(t('productos.opciones')) ?></span></th>
          <th class="numero" style="width:7rem"><?= e(t('comun.cantidad')) ?></th>
          <th class="numero" style="width:9rem"><?= e(t('pedidos.precio_unitario')) ?></th>
          <th class="numero" style="width:9rem"><?= e(t('pedidos.subtotal')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lineas as $l): ?>
          <tr>
            <td data-label="<?= e(t('pedidos.producto')) ?>">
              <strong><?= e($l['nombre']) ?></strong>
              <?php if ($l['es_canje']): ?><span class="etiqueta"><?= e(t('cola.canje')) ?></span><?php endif; ?>
              <?php if ($l['nota']): ?><br><small class="linea-nota">“<?= e($l['nota']) ?>”</small><?php endif; ?>
            </td>
            <?php /* Opciones en su propia columna, sin encabezado visible: misma anchura en todas las filas */ ?>
            <td data-label="" class="col-opciones<?= $l['opciones'] ? '' : ' sin-opciones' ?>"><?php foreach ($l['opciones'] as $o): ?><span class="opcion-linea"><?= e($o['nombre']) ?><?= (float) $o['precio_extra'] > 0 ? ' +' . e(dinero($o['precio_extra'])) : '' ?></span><?php endforeach; ?></td>
            <td data-label="<?= e(t('comun.cantidad')) ?>" class="numero"><?= e($l['cantidad']) ?></td>
            <td data-label="<?= e(t('pedidos.precio_unitario')) ?>" class="numero"><?= e(dinero($l['precio_unitario'])) ?></td>
            <td data-label="<?= e(t('pedidos.subtotal')) ?>" class="numero"><?= e(dinero($l['subtotal'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="4" class="numero"><?= e(t('comun.total')) ?></th>
          <th class="numero"><?= e(dinero($pedido['total'])) ?></th>
        </tr>
        <?php if ($es_dueno): ?>
          <tr>
            <td colspan="4" class="numero suave"><?= e(t('panel.costo')) ?> / <?= e(t('panel.ganancia')) ?></td>
            <td class="numero suave"><?= e(dinero($pedido['costo'])) ?> / <?= e(dinero($pedido['total'] - $pedido['costo'])) ?></td>
          </tr>
        <?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../php/footer.php'; ?>
