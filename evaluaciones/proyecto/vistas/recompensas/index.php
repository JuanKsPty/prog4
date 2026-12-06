<?php
// CU-25 Configurar recompensas: productos canjeables y opciones incluidas en un canje
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_DUENO]);

if (es_post()) {
    verificar_csrf();
    $canjeables = array_map('intval', (array) ($_POST['canjeable'] ?? []));
    $incluidas = array_map('intval', (array) ($_POST['incluida'] ?? []));
    $db = db();
    $db->begin_transaction();
    try {
        // Cada casilla del formulario manda el estado completo
        // Solo se canjean bebidas: la repostería nunca es canjeable
        foreach (consultar('SELECT id_producto, requiere_preparacion FROM producto') as $p) {
            $canjeable = $p['requiere_preparacion'] && in_array((int) $p['id_producto'], $canjeables, true) ? 1 : 0;
            ejecutar('UPDATE producto SET canjeable = ? WHERE id_producto = ?', [$canjeable, (int) $p['id_producto']]);
        }
        foreach (consultar('SELECT id_opcion FROM opcion') as $o) {
            ejecutar('UPDATE opcion SET incluida_en_canje = ? WHERE id_opcion = ?', [in_array((int) $o['id_opcion'], $incluidas, true) ? 1 : 0, (int) $o['id_opcion']]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    flash('exito', t('recompensas.guardado'));
    redirigir('vistas/recompensas/index.php');
}

$productos = consultar(
    'SELECT p.id_producto, p.nombre, p.precio, p.canjeable, p.activo, p.requiere_preparacion, c.nombre AS categoria
     FROM producto p JOIN categoria c ON c.id_categoria = p.id_categoria ORDER BY c.orden, p.id_producto'
);
$grupos = consultar('SELECT id_grupo, nombre FROM grupo_opcion ORDER BY id_grupo');
$opciones = [];
foreach (consultar('SELECT id_opcion, id_grupo, nombre, precio_extra, incluida_en_canje, activo FROM opcion ORDER BY id_grupo, precio_extra, id_opcion') as $o) {
    $opciones[(int) $o['id_grupo']][] = $o;
}
$resumen = consultar_uno(
    "SELECT COALESCE(SUM(CASE WHEN tipo = 'canjeado' THEN 1 ELSE 0 END), 0)
              - COALESCE(SUM(CASE WHEN tipo = 'devuelto' THEN 1 ELSE 0 END), 0) AS canjes,
            COALESCE(SUM(puntos), 0) AS circulacion
     FROM movimiento_puntos"
);
$clientes_con_canje = (int) consultar_uno('SELECT COUNT(*) AS n FROM v_saldo_puntos WHERE saldo >= ?', [PUNTOS_CANJE])['n'];

$titulo = t('menu.recompensas');
$seccion = 'recompensas';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('menu.recompensas')) ?></h1>
    <p><?= e(t('recompensas.descripcion', ['puntos' => PUNTOS_CANJE])) ?></p>
  </div>
</div>

<div class="indicadores">
  <div class="indicador"><span><?= e(t('recompensas.canjes')) ?></span><strong><?= e(numero($resumen['canjes'])) ?></strong></div>
  <div class="indicador"><span><?= e(t('recompensas.circulacion')) ?></span><strong><?= e(numero($resumen['circulacion'])) ?></strong></div>
  <div class="indicador"><span><?= e(t('recompensas.pueden_canjear')) ?></span><strong><?= e(numero($clientes_con_canje)) ?></strong></div>
</div>

<form method="post">
  <?= csrf_campo() ?>
  <div class="rejilla rejilla-2">
    <section class="tarjeta">
      <h2><?= e(t('recompensas.productos')) ?></h2>
      <p class="suave"><?= e(t('recompensas.productos_ayuda')) ?></p>
      <ul class="lista-simple">
        <?php foreach ($productos as $p): ?>
          <li>
            <label class="casilla">
              <input type="checkbox" name="canjeable[]" value="<?= e($p['id_producto']) ?>" <?= $p['canjeable'] ? 'checked' : '' ?> <?= $p['requiere_preparacion'] ? '' : 'disabled' ?>>
              <span>
                <strong><?= e($p['nombre']) ?></strong> <small class="suave">· <?= e($p['categoria']) ?> · <?= e(dinero($p['precio'])) ?></small>
                <?php if (!$p['activo']): ?><span class="etiqueta etiqueta-gris"><?= e(t('comun.inactivo')) ?></span><?php endif; ?>
                <?php if (!$p['requiere_preparacion']): ?><small class="suave"> · <?= e(t('recompensas.solo_bebidas')) ?></small><?php endif; ?>
              </span>
            </label>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="tarjeta">
      <h2><?= e(t('recompensas.opciones')) ?></h2>
      <p class="suave"><?= e(t('recompensas.opciones_ayuda')) ?></p>
      <?php foreach ($grupos as $g): ?>
        <h3 class="mt-1"><?= e($g['nombre']) ?></h3>
        <ul class="lista-simple">
          <?php foreach ($opciones[(int) $g['id_grupo']] ?? [] as $o): ?>
            <li>
              <label class="casilla">
                <input type="checkbox" name="incluida[]" value="<?= e($o['id_opcion']) ?>" <?= $o['incluida_en_canje'] ? 'checked' : '' ?>>
                <span><?= e($o['nombre']) ?> <small class="suave">· +<?= e(dinero($o['precio_extra'])) ?></small></span>
              </label>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </section>
  </div>
  <div class="acciones-formulario mt-1">
    <button type="submit" class="boton boton-principal"><?= e(t('recompensas.guardar')) ?></button>
  </div>
</form>
<?php require __DIR__ . '/../php/footer.php'; ?>
