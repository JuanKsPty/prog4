<?php
// CU-24 Mis puntos: saldo, tarjeta de 8 sellos y movimientos
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CLIENTE]);

$id_cliente = id_usuario_actual();
$saldo = saldo_puntos($id_cliente);
$sellos = $saldo % PUNTOS_CANJE;
$canjes_disponibles = intdiv($saldo, PUNTOS_CANJE);
$movimientos = consultar(
    'SELECT tipo, puntos, id_pedido, fecha FROM movimiento_puntos WHERE id_cliente = ? ORDER BY fecha DESC, id_mov_puntos DESC LIMIT 100',
    [$id_cliente]
);
$totales = consultar_uno(
    "SELECT COALESCE(SUM(CASE WHEN tipo = 'ganado' THEN puntos END), 0) AS ganados,
            COALESCE(SUM(CASE WHEN tipo = 'canjeado' THEN 1 END), 0) - COALESCE(SUM(CASE WHEN tipo = 'devuelto' THEN 1 END), 0) AS canjes
     FROM movimiento_puntos WHERE id_cliente = ?",
    [$id_cliente]
);

$titulo = t('menu.mis_puntos');
$seccion = 'mis_puntos';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('menu.mis_puntos')) ?></h1>
    <p><?= e(t('puntos.descripcion', ['puntos' => PUNTOS_CANJE])) ?></p>
  </div>
</div>

<section class="tarjeta tarjeta-sellos">
  <div class="sellos-encabezado">
    <div>
      <span class="suave"><?= e(t('puntos.saldo')) ?></span>
      <strong class="saldo-grande"><?= e(numero($saldo)) ?></strong>
    </div>
    <?php if ($canjes_disponibles > 0): ?>
      <a class="boton boton-principal" href="<?= e(url('vistas/cliente/menu.php')) ?>"><?= e(t('puntos.canjear_ahora', ['n' => $canjes_disponibles])) ?></a>
    <?php endif; ?>
  </div>
  <div class="sellos" role="img" aria-label="<?= e(t('puntos.sellos_aria', ['n' => $saldo >= PUNTOS_CANJE ? PUNTOS_CANJE : $sellos, 'total' => PUNTOS_CANJE])) ?>">
    <?php $llenos = $saldo >= PUNTOS_CANJE ? PUNTOS_CANJE : $sellos; ?>
    <?php for ($i = 1; $i <= PUNTOS_CANJE; $i++): ?>
      <span class="sello<?= $i <= $llenos ? ' lleno' : '' ?>"><?= $i === PUNTOS_CANJE ? '★' : e($i) ?></span>
    <?php endfor; ?>
  </div>
  <p class="sin-margen"><?= e($saldo >= PUNTOS_CANJE ? t('cliente.puedes_canjear') : t('cliente.faltan', ['n' => PUNTOS_CANJE - $saldo])) ?></p>
</section>

<div class="indicadores mt-1">
  <div class="indicador"><span><?= e(t('puntos.ganados')) ?></span><strong><?= e(numero($totales['ganados'])) ?></strong></div>
  <div class="indicador"><span><?= e(t('puntos.canjes')) ?></span><strong><?= e(numero($totales['canjes'])) ?></strong></div>
</div>

<section class="tarjeta">
  <h2><?= e(t('puntos.movimientos')) ?></h2>
  <?php if (!$movimientos): ?>
    <p class="vacio"><?= e(t('puntos.sin_movimientos')) ?></p>
  <?php else: ?>
    <ul class="lista-simple">
      <?php foreach ($movimientos as $m): ?>
        <li class="tarjeta-fila">
          <span>
            <strong><?= e(t('puntos.tipo_' . $m['tipo'])) ?></strong>
            <?php if ($m['id_pedido']): ?> · <a href="<?= e(url('vistas/cliente/seguir.php?id=' . $m['id_pedido'])) ?>"><?= e(t('pedidos.detalle', ['numero' => $m['id_pedido']])) ?></a><?php endif; ?>
            <br><small class="suave"><?= e(fecha($m['fecha'])) ?></small>
          </span>
          <strong class="<?= (int) $m['puntos'] < 0 ? 'texto-peligro' : 'texto-exito' ?>"><?= e(((int) $m['puntos'] > 0 ? '+' : '') . $m['puntos']) ?></strong>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../php/footer.php'; ?>
