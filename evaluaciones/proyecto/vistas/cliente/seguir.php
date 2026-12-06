<?php
// CU-22 Seguir estado del pedido: se actualiza cada 10 s con vistas/api/estado-pedido.php
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CLIENTE]);
require __DIR__ . '/../php/pedidos.php';

$id_cliente = id_usuario_actual();
$id = (int) ($_GET['id'] ?? 0);
if ($id === 0) {
    // Sin número: el pedido activo más reciente
    $activo = consultar_uno(
        "SELECT id_pedido FROM pedido WHERE id_cliente = ? AND estado IN ('recibido', 'en_preparacion', 'listo')
         ORDER BY creado_en DESC, id_pedido DESC LIMIT 1",
        [$id_cliente]
    );
    if (!$activo) {
        flash('info', t('seguir.sin_activo'));
        redirigir('vistas/cliente/mis-pedidos.php');
    }
    $id = (int) $activo['id_pedido'];
}

$estado = estado_pedido_cliente($id, $id_cliente);
if (!$estado) {
    flash('error', t('pedidos.no_existe'));
    redirigir('vistas/cliente/mis-pedidos.php');
}
$pedido = consultar_uno('SELECT * FROM pedido WHERE id_pedido = ?', [$id]);
$lineas = lineas_de_pedidos([$id])[$id] ?? [];
$canje = (bool) array_filter($lineas, fn ($l) => $l['es_canje']);
$ganara = array_sum(array_map(fn ($l) => $l['requiere_preparacion'] && !$l['es_canje'] ? (int) $l['cantidad'] : 0, $lineas));

$titulo = t('seguir.titulo', ['numero' => $id]);
$seccion = 'mis_pedidos';
$scripts = ['assets/js/refresco.js'];
require __DIR__ . '/../php/header.php';
?>
<div class="seguimiento" data-seguimiento data-api="<?= e(url('vistas/api/estado-pedido.php?id=' . $id)) ?>" data-estado="<?= e($estado['estado']) ?>">
  <div class="encabezado-pagina">
    <div>
      <h1><?= e(t('seguir.titulo', ['numero' => $id])) ?></h1>
      <p><?= e(fecha($pedido['creado_en'])) ?> · <?= e(t('entrega.' . $pedido['tipo_entrega'])) ?><?php if ($pedido['datos_carro']): ?> · <?= e($pedido['datos_carro']) ?><?php endif; ?></p>
    </div>
    <a class="boton boton-texto" href="<?= e(url('vistas/cliente/mis-pedidos.php')) ?>">← <?= e(t('menu.mis_pedidos')) ?></a>
  </div>

  <section class="tarjeta tarjeta-estado">
    <span class="estado estado-<?= e($estado['estado']) ?> estado-grande" data-insignia><span data-campo="estado_texto"><?= e($estado['estado_texto']) ?></span></span>
    <p class="mensaje-estado" data-campo="mensaje"><?= e($estado['mensaje']) ?></p>

    <ol class="pasos" <?= $estado['estado'] === 'cancelado' ? 'hidden' : '' ?> data-si-estado="recibido en_preparacion listo entregado">
      <?php foreach (['recibido', 'en_preparacion', 'listo', 'entregado'] as $paso): ?>
        <?php $n = PASOS_PEDIDO[$paso]; ?>
        <li data-paso="<?= e($n) ?>" class="<?= $n < $estado['paso'] ? 'hecho' : '' ?><?= $n === $estado['paso'] ? 'actual' : '' ?>">
          <span class="paso-punto" aria-hidden="true"></span><span><?= e(t('estado.' . $paso)) ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="suave sin-margen"><small><?= e(t('seguir.actualizado')) ?> <span data-campo="hora"><?= e($estado['hora']) ?></span></small></p>

    <form method="post" action="<?= e(url('vistas/pedidos/cancelar_post.php')) ?>" class="mt-1" data-si-estado="recibido" <?= $estado['estado'] === 'recibido' ? '' : 'hidden' ?>
          <?= confirmacion(t('seguir.confirmar_cancelar', ['numero' => $id]), t('confirmar.si_cancelar_pedido'), t('confirmar.no_cancelar_pedido')) ?>>
      <?= csrf_campo() ?>
      <input type="hidden" name="id_pedido" value="<?= e($id) ?>">
      <input type="hidden" name="volver" value="vistas/cliente/seguir.php?id=<?= e($id) ?>">
      <button type="submit" class="boton boton-peligro"><?= e(t('seguir.cancelar')) ?></button>
      <small class="suave"><?= e($canje ? t('seguir.cancelar_ayuda_canje', ['puntos' => PUNTOS_CANJE]) : t('seguir.cancelar_ayuda')) ?></small>
    </form>
  </section>

  <section class="tarjeta">
    <h2><?= e(t('cliente.tu_pedido')) ?></h2>
    <ul class="lineas-cliente">
      <?php foreach ($lineas as $l): ?>
        <li class="linea-cliente">
          <div class="linea-cliente-info">
            <strong><?= e($l['cantidad']) ?>× <?= e($l['nombre']) ?></strong>
            <?php if ($l['es_canje']): ?><span class="etiqueta etiqueta-matcha"><?= e(t('cliente.canje_etiqueta', ['puntos' => PUNTOS_CANJE])) ?></span><?php endif; ?>
            <?php if ($l['opciones']): ?><small class="suave"><?= e(texto_opciones($l)) ?></small><?php endif; ?>
            <?php if ($l['nota']): ?><small class="suave">“<?= e($l['nota']) ?>”</small><?php endif; ?>
          </div>
          <strong class="precio"><?= e(dinero($l['subtotal'])) ?></strong>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="total-carrito">
      <span><?= e(t('comun.total')) ?> · <?= e(t('pago.' . $pedido['metodo_pago'])) ?></span>
      <strong><?= e($estado['total']) ?></strong>
    </div>
    <?php if ($ganara): ?>
      <?php // Los puntos solo se prometen mientras el pedido sigue en curso; al entregarse ya se ganaron y al cancelarse no hay ?>
      <p class="suave sin-margen" data-si-estado="recibido en_preparacion listo" <?= in_array($estado['estado'], ['recibido', 'en_preparacion', 'listo'], true) ? '' : 'hidden' ?>>
        <small><?= e(t('seguir.puntos', ['cuantos' => n_puntos($ganara)])) ?></small>
      </p>
      <p class="texto-exito sin-margen" data-si-estado="entregado" <?= $estado['estado'] === 'entregado' ? '' : 'hidden' ?>>
        <small><strong><?= e(t('seguir.puntos_ganados', ['cuantos' => n_puntos($ganara)])) ?></strong></small>
      </p>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../php/footer.php'; ?>
