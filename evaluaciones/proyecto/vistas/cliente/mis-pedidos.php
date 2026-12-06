<?php
// CU-23 Mis pedidos: pedidos activos con su estado e historial propio
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CLIENTE]);
require __DIR__ . '/../php/pedidos.php';

$pedidos = consultar(
    'SELECT p.id_pedido, p.creado_en, p.estado, p.tipo_entrega, p.datos_carro, p.metodo_pago, t.total
     FROM pedido p JOIN v_pedido_total t ON t.id_pedido = p.id_pedido
     WHERE p.id_cliente = ?
     ORDER BY p.creado_en DESC, p.id_pedido DESC LIMIT 100',
    [id_usuario_actual()]
);
$lineas = lineas_de_pedidos(array_column($pedidos, 'id_pedido'));
$activos = array_filter($pedidos, fn ($p) => in_array($p['estado'], ['recibido', 'en_preparacion', 'listo'], true));
$historial = array_filter($pedidos, fn ($p) => !in_array($p['estado'], ['recibido', 'en_preparacion', 'listo'], true));

function resumen_lineas(array $lineas): string
{
    return implode(' · ', array_map(fn ($l) => $l['cantidad'] . '× ' . $l['nombre'], $lineas));
}

$titulo = t('menu.mis_pedidos');
$seccion = 'mis_pedidos';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('menu.mis_pedidos')) ?></h1>
    <p><?= e(t('mis_pedidos.descripcion')) ?></p>
  </div>
  <a class="boton boton-principal" href="<?= e(url('vistas/cliente/menu.php')) ?>"><?= e(t('mis_pedidos.nuevo')) ?></a>
</div>

<?php if ($activos): ?>
  <h2><?= e(t('mis_pedidos.activos')) ?></h2>
  <div class="rejilla rejilla-2 mb-1">
    <?php foreach ($activos as $p): ?>
      <a class="tarjeta tarjeta-enlace" href="<?= e(url('vistas/cliente/seguir.php?id=' . $p['id_pedido'])) ?>">
        <div class="tarjeta-fila">
          <strong><?= e(t('pedidos.detalle', ['numero' => $p['id_pedido']])) ?></strong>
          <?= etiqueta_estado($p['estado']) ?>
        </div>
        <span class="suave"><?= e(resumen_lineas($lineas[(int) $p['id_pedido']] ?? [])) ?></span>
        <div class="tarjeta-fila">
          <small class="suave"><?= e(fecha($p['creado_en'])) ?> · <?= e(t('entrega.' . $p['tipo_entrega'])) ?></small>
          <strong><?= e(dinero($p['total'])) ?></strong>
        </div>
        <span class="enlace"><?= e(t('mis_pedidos.seguir')) ?> →</span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<section class="tarjeta">
  <h2><?= e(t('mis_pedidos.historial')) ?></h2>
  <?php if (!$historial): ?>
    <div class="vacio"><?= imagen_vacia() ?><p><?= e(t('mis_pedidos.sin_historial')) ?></p></div>
  <?php else: ?>
    <div class="tabla-envoltura">
      <table class="tabla tabla-apilada">
        <thead>
          <tr>
            <th style="width:5.5rem"><?= e(t('pedidos.numero')) ?></th>
            <th style="width:9.5rem"><?= e(t('comun.fecha')) ?></th>
            <th><?= e(t('mis_pedidos.productos')) ?></th>
            <th style="width:9rem"><?= e(t('pedidos.estado')) ?></th>
            <th class="numero" style="width:6.5rem"><?= e(t('comun.total')) ?></th>
            <th style="width:6rem"></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($historial as $p): ?>
            <tr>
              <td data-label="<?= e(t('pedidos.numero')) ?>"><strong>#<?= e($p['id_pedido']) ?></strong></td>
              <td data-label="<?= e(t('comun.fecha')) ?>"><?= e(fecha($p['creado_en'])) ?></td>
              <td data-label="<?= e(t('mis_pedidos.productos')) ?>"><?= e(resumen_lineas($lineas[(int) $p['id_pedido']] ?? [])) ?></td>
              <td data-label="<?= e(t('pedidos.estado')) ?>"><?= etiqueta_estado($p['estado']) ?></td>
              <td data-label="<?= e(t('comun.total')) ?>" class="numero"><?= e(dinero($p['total'])) ?></td>
              <td data-label="<?= e(t('comun.acciones')) ?>"><a class="boton boton-chico" href="<?= e(url('vistas/cliente/seguir.php?id=' . $p['id_pedido'])) ?>"><?= e(t('comun.ver')) ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../php/footer.php'; ?>
