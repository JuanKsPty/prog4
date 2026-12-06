<?php
// CU-07 Productos: lista, activar o desactivar y eliminar (solo si nunca se vendió)
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_ENCARGADO, ROL_DUENO]);

$es_dueno = tiene_rol([ROL_DUENO]);

if (es_post()) {
    verificar_csrf();
    $id = (int) ($_POST['id_producto'] ?? 0);
    $producto = consultar_uno('SELECT id_producto, nombre, activo FROM producto WHERE id_producto = ?', [$id]);
    if (!$producto) {
        flash('error', t('productos.no_existe'));
    } elseif (($_POST['accion'] ?? '') === 'activo') {
        $nuevo = $producto['activo'] ? 0 : 1;
        ejecutar('UPDATE producto SET activo = ? WHERE id_producto = ?', [$nuevo, $id]);
        flash('exito', t($nuevo ? 'productos.activado' : 'productos.desactivado', ['producto' => $producto['nombre']]));
    } elseif (($_POST['accion'] ?? '') === 'eliminar') {
        try {
            ejecutar('DELETE FROM producto WHERE id_producto = ?', [$id]);
            flash('exito', t('productos.eliminado', ['producto' => $producto['nombre']]));
        } catch (mysqli_sql_exception $e) {
            // Un producto vendido no se borra (la FK lo impide): se desactiva
            flash('error', $e->getCode() === 1451 ? t('productos.error_vendido', ['producto' => $producto['nombre']]) : mensaje_error_bd($e));
        }
    }
    redirigir(ruta_volver('vistas/productos/index.php'));
}

$categorias = consultar('SELECT id_categoria, nombre FROM categoria ORDER BY orden, nombre');
$filtro = (int) ($_GET['categoria'] ?? 0);
$sql = "SELECT p.*, c.nombre AS categoria,
               COALESCE((SELECT SUM(r.cantidad * i.costo_unitario) FROM receta r JOIN insumo i ON i.id_insumo = r.id_insumo WHERE r.id_producto = p.id_producto), 0) AS costo_receta,
               (SELECT COUNT(*) FROM receta r WHERE r.id_producto = p.id_producto) AS insumos,
               (SELECT GROUP_CONCAT(g.nombre ORDER BY g.id_grupo SEPARATOR ', ') FROM producto_grupo pg JOIN grupo_opcion g ON g.id_grupo = pg.id_grupo WHERE pg.id_producto = p.id_producto) AS grupos,
               COALESCE((SELECT SUM(d.cantidad) FROM detalle_pedido d JOIN pedido pe ON pe.id_pedido = d.id_pedido
                         WHERE d.id_producto = p.id_producto AND pe.estado <> 'cancelado' AND pe.creado_en >= CURDATE() - INTERVAL 29 DAY), 0) AS vendidas
        FROM producto p JOIN categoria c ON c.id_categoria = p.id_categoria";
$params = [];
if ($filtro) {
    $sql .= ' WHERE p.id_categoria = ?';
    $params[] = $filtro;
}
$sql .= ' ORDER BY c.orden, p.id_producto';
$productos = consultar($sql, $params);
$volver = 'vistas/productos/index.php' . ($filtro ? '?categoria=' . $filtro : '');

$titulo = t('productos.titulo');
$seccion = 'productos';
require __DIR__ . '/../php/header.php';
?>
<h1 class="solo-lector"><?= e(t('productos.titulo')) ?></h1>
<?php ob_start(); ?>
<div class="pestanas-barra-acciones">
  <form method="get">
    <label for="categoria" class="solo-lector"><?= e(t('productos.categoria')) ?></label>
    <select id="categoria" name="categoria" onchange="this.form.submit()">
      <option value="0"><?= e(t('productos.todas_categorias')) ?></option>
      <?php foreach ($categorias as $c): ?>
        <option value="<?= e($c['id_categoria']) ?>" <?= $filtro === (int) $c['id_categoria'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
    <noscript><button type="submit" class="boton"><?= e(t('comun.filtrar')) ?></button></noscript>
  </form>
  <a class="boton boton-principal" href="<?= e(url('vistas/productos/editar.php')) ?>">+ <?= e(t('productos.nuevo')) ?></a>
</div>
<?php /* Filtro de categoría y "Nuevo producto" a la derecha de las pestañas */ ?>
<?= pestanas_productos('vistas/productos/index.php', ob_get_clean()) ?>

<div class="tabla-envoltura">
  <table class="tabla tabla-apilada tabla-ancha">
    <thead>
      <tr>
        <th><?= e(t('productos.producto')) ?></th>
        <th style="width:8rem"><?= e(t('productos.categoria')) ?></th>
        <th class="numero" style="width:5rem"><?= e(t('comun.precio')) ?></th>
        <?php if ($es_dueno): ?><th class="numero" style="width:6rem"><?= e(t('productos.costo_base')) ?></th><?php endif; ?>
        <th><?= e(t('productos.opciones')) ?></th>
        <th class="numero" style="width:9rem"><?= e(t('productos.vendidas')) ?></th>
        <th style="width:5rem"><?= e(t('usuarios.estado')) ?></th>
        <th style="width:5.5rem"><?= e(t('comun.acciones')) ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($productos as $p): ?>
        <tr>
          <td data-label="<?= e(t('productos.producto')) ?>">
            <div class="producto-celda">
              <?= imagen_producto($p['imagen'], $p['nombre'], 'miniatura') ?>
              <div>
                <strong><?= e($p['nombre']) ?></strong>
                <?php if (!$p['requiere_preparacion']): ?><span class="etiqueta etiqueta-gris"><?= e(t('productos.reventa')) ?></span><?php endif; ?>
                <?php if ($p['canjeable']): ?><span class="etiqueta"><?= e(t('productos.canjeable')) ?></span><?php endif; ?>
                <?php if (!$p['insumos']): ?><br><span class="etiqueta etiqueta-alerta"><?= e(t('productos.sin_receta')) ?></span><?php endif; ?>
              </div>
            </div>
          </td>
          <td data-label="<?= e(t('productos.categoria')) ?>"><?= e($p['categoria']) ?></td>
          <td data-label="<?= e(t('comun.precio')) ?>" class="numero"><?= e(dinero($p['precio'])) ?></td>
          <?php if ($es_dueno): ?><td data-label="<?= e(t('productos.costo_base')) ?>" class="numero"><?= e(dinero($p['costo_receta'])) ?></td><?php endif; ?>
          <td data-label="<?= e(t('productos.opciones')) ?>"><small><?= e($p['grupos'] ?: '—') ?></small></td>
          <td data-label="<?= e(t('productos.vendidas')) ?>" class="numero"><?= e(numero($p['vendidas'])) ?></td>
          <td data-label="<?= e(t('usuarios.estado')) ?>">
            <span class="etiqueta <?= $p['activo'] ? 'etiqueta-matcha' : 'etiqueta-gris' ?>"><?= e(t($p['activo'] ? 'comun.activo' : 'comun.inactivo')) ?></span>
          </td>
          <td data-label="<?= e(t('comun.acciones')) ?>" class="celda-menu">
            <?php // Las acciones van en un menú de tres puntos para no llenar cada fila de botones ?>
            <?= menu_acciones_inicio($p['nombre']) ?>
                <a href="<?= e(url('vistas/productos/editar.php?id=' . $p['id_producto'])) ?>">
                  <?= icono_accion('editar') ?>
                  <?= e(t('comun.editar')) ?>
                </a>
                <a href="<?= e(url('vistas/productos/receta.php?id=' . $p['id_producto'])) ?>">
                  <?= icono_accion('receta') ?>
                  <?= e(t('receta.titulo_corto')) ?>
                </a>
                <form method="post">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="activo">
                  <input type="hidden" name="id_producto" value="<?= e($p['id_producto']) ?>">
                  <input type="hidden" name="volver" value="<?= e($volver) ?>">
                  <button type="submit">
                    <?= icono_accion($p['activo'] ? 'desactivar' : 'activar') ?>
                    <?= e(t($p['activo'] ? 'usuarios.desactivar' : 'usuarios.activar')) ?>
                  </button>
                </form>
                <?php if (!$p['vendidas']): ?>
                  <?= menu_acciones_separador() ?>
                  <form method="post"<?= confirmacion(t('productos.confirmar_eliminar', ['producto' => $p['nombre']]), t('confirmar.si_eliminar_producto'), t('confirmar.no_eliminar')) ?>>
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_producto" value="<?= e($p['id_producto']) ?>">
                    <input type="hidden" name="volver" value="<?= e($volver) ?>">
                    <button type="submit" class="peligro">
                      <?= icono_accion('eliminar') ?>
                      <?= e(t('comun.eliminar')) ?>
                    </button>
                  </form>
                <?php endif; ?>
            <?= menu_acciones_fin() ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$productos): ?>
        <tr><td colspan="8" class="vacio" data-label=""><?= e(t('comun.sin_datos')) ?></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<p class="suave mt-1"><small><?= e(t('productos.nota_vendidas')) ?></small></p>
<?php require __DIR__ . '/../php/footer.php'; ?>
