<?php
// CU-08 Receta de un producto: insumo y cantidad por unidad vendida
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_ENCARGADO, ROL_DUENO]);

$es_dueno = tiene_rol([ROL_DUENO]);
$id = (int) ($_GET['id'] ?? 0);
$producto = consultar_uno(
    'SELECT p.id_producto, p.nombre, p.precio, c.nombre AS categoria FROM producto p JOIN categoria c ON c.id_categoria = p.id_categoria WHERE p.id_producto = ?',
    [$id]
);
if (!$producto) {
    flash('error', t('productos.no_existe'));
    redirigir('vistas/productos/index.php');
}

if (es_post()) {
    verificar_csrf();
    $id_insumo = (int) ($_POST['id_insumo'] ?? 0);
    $cantidad = decimal_post('cantidad');
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'quitar') {
        ejecutar('DELETE FROM receta WHERE id_producto = ? AND id_insumo = ?', [$id, $id_insumo]);
        flash('exito', t('receta.quitado'));
    } elseif (!consultar_uno('SELECT 1 FROM insumo WHERE id_insumo = ?', [$id_insumo])) {
        flash('error', t('receta.error_insumo'));
    } elseif ($cantidad === null || $cantidad <= 0 || $cantidad > 99999) {
        flash('error', t('receta.error_cantidad'));
    } else {
        // Agregar un insumo que ya está en la receta actualiza su cantidad
        ejecutar(
            'INSERT INTO receta (id_producto, id_insumo, cantidad) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)',
            [$id, $id_insumo, $cantidad]
        );
        flash('exito', t('receta.guardado'));
    }
    redirigir('vistas/productos/receta.php?id=' . $id);
}

$receta = consultar(
    'SELECT r.id_insumo, r.cantidad, i.nombre, i.unidad, i.costo_unitario, r.cantidad * i.costo_unitario AS costo
     FROM receta r JOIN insumo i ON i.id_insumo = r.id_insumo WHERE r.id_producto = ? ORDER BY i.nombre',
    [$id]
);
$insumos = consultar('SELECT id_insumo, nombre, unidad FROM insumo ORDER BY nombre');
$grupos = consultar(
    'SELECT g.nombre FROM producto_grupo pg JOIN grupo_opcion g ON g.id_grupo = pg.id_grupo WHERE pg.id_producto = ? ORDER BY g.id_grupo',
    [$id]
);

$titulo = t('receta.titulo', ['producto' => $producto['nombre']]);
$seccion = 'productos';
require __DIR__ . '/../php/header.php';
?>
<?= migas([[t('productos.titulo'), 'vistas/productos/index.php'], [$producto['nombre'], 'vistas/productos/editar.php?id=' . $id], [t('receta.titulo_corto'), null]]) ?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e($titulo) ?></h1>
    <p><?= e($producto['categoria']) ?> · <?= e(dinero($producto['precio'])) ?></p>
  </div>
  <div class="acciones-formulario">
    <a class="boton boton-texto" href="<?= e(url('vistas/productos/editar.php?id=' . $id)) ?>"><?= e(t('comun.editar')) ?></a>
  </div>
</div>

<div class="rejilla rejilla-2">
  <section class="tarjeta">
    <h2><?= e(t('receta.insumos')) ?></h2>
    <p class="suave"><?= e(t('receta.ayuda')) ?><?= $grupos ? ' ' . e(t('receta.ayuda_opciones', ['grupos' => implode(', ', array_column($grupos, 'nombre'))])) : '' ?></p>
    <div class="tabla-envoltura">
      <table class="tabla tabla-apilada">
        <thead>
          <tr>
            <th><?= e(t('inventario.insumo')) ?></th>
            <th style="width:9.5rem"><?= e(t('comun.cantidad')) ?></th>
            <?php if ($es_dueno): ?><th class="numero" style="width:5rem"><?= e(t('panel.costo')) ?></th><?php endif; ?>
            <th style="width:3.5rem"><span class="solo-lector"><?= e(t('venta.quitar')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($receta as $r): ?>
            <tr>
              <td data-label="<?= e(t('inventario.insumo')) ?>"><strong><?= e($r['nombre']) ?></strong></td>
              <td data-label="<?= e(t('comun.cantidad')) ?>">
                <form method="post" class="editar-en-linea">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="id_insumo" value="<?= e($r['id_insumo']) ?>">
                  <span class="editar-texto"><?= e(cantidad($r['cantidad'])) ?> <span class="suave"><?= e(unidad($r['unidad'])) ?></span></span>
                  <span class="editar-campo">
                    <label class="solo-lector" for="cant-<?= e($r['id_insumo']) ?>"><?= e(t('comun.cantidad')) ?></label>
                    <input type="number" id="cant-<?= e($r['id_insumo']) ?>" name="cantidad" value="<?= e(cantidad_campo($r['cantidad'])) ?>" min="0.01" step="0.01" required style="width:4.5rem">
                  </span>
                  <button type="submit" class="boton-icono editar-boton"
                          aria-label="<?= e(t('comun.editar_de', ['que' => mb_strtolower(t('comun.cantidad')), 'nombre' => $r['nombre']])) ?>"
                          data-etiqueta-guardar="<?= e(t('comun.guardar_de', ['que' => mb_strtolower(t('comun.cantidad')), 'nombre' => $r['nombre']])) ?>">
                    <span class="icono-lapiz"><?= icono_accion('editar') ?></span>
                    <span class="icono-gancho"><?= icono_accion('confirmar') ?></span>
                  </button>
                </form>
              </td>
              <?php if ($es_dueno): ?><td data-label="<?= e(t('panel.costo')) ?>" class="numero"><?= e(dinero($r['costo'])) ?></td><?php endif; ?>
              <td data-label="">
                <form method="post">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="quitar">
                  <input type="hidden" name="id_insumo" value="<?= e($r['id_insumo']) ?>">
                  <button type="submit" class="boton-icono boton-icono-peligro"
                          aria-label="<?= e(t('receta.quitar_de', ['insumo' => $r['nombre']])) ?>"
                          title="<?= e(t('receta.quitar_de', ['insumo' => $r['nombre']])) ?>"><?= icono_accion('eliminar') ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$receta): ?>
            <tr><td colspan="4" class="vacio" data-label=""><?= e(t('receta.vacia')) ?></td></tr>
          <?php endif; ?>
        </tbody>
        <?php if ($es_dueno && $receta): ?>
          <tfoot>
            <tr>
              <th colspan="2" class="numero"><?= e(t('productos.costo_base')) ?></th>
              <th class="numero"><?= e(dinero(array_sum(array_column($receta, 'costo')))) ?></th>
              <td></td>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </section>

  <section class="tarjeta">
    <h2><?= e(t('receta.agregar')) ?></h2>
    <form method="post" class="formulario">
      <?= csrf_campo() ?>
      <div class="campo">
        <label for="id_insumo"><?= e(t('inventario.insumo')) ?></label>
        <select id="id_insumo" name="id_insumo" required>
          <?php foreach ($insumos as $i): ?>
            <option value="<?= e($i['id_insumo']) ?>"><?= e($i['nombre'] . ' (' . unidad($i['unidad']) . ')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="campo">
        <label for="cantidad"><?= e(t('receta.cantidad_por_unidad')) ?></label>
        <input type="number" id="cantidad" name="cantidad" min="0.01" step="0.01" required inputmode="decimal">
      </div>
      <div class="acciones-formulario">
        <button type="submit" class="boton boton-principal"><?= e(t('comun.agregar')) ?></button>
      </div>
    </form>
  </section>
</div>
<?php $scripts = ['assets/js/editar-en-linea.js']; ?>
<?php require __DIR__ . '/../php/footer.php'; ?>
