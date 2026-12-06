<?php
// CU-07 Categorías: crear, renombrar, ordenar y eliminar (solo si no tienen productos)
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_ENCARGADO, ROL_DUENO]);

if (es_post()) {
    verificar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id_categoria'] ?? 0);
    $nombre = texto_post('nombre', 40);
    $orden = max(0, min(255, (int) ($_POST['orden'] ?? 0)));
    try {
        if ($accion === 'eliminar') {
            ejecutar('DELETE FROM categoria WHERE id_categoria = ?', [$id]);
            flash('exito', t('categorias.eliminada'));
        } elseif ($nombre === '') {
            flash('error', t('categorias.error_nombre'));
        } elseif ($accion === 'editar') {
            ejecutar('UPDATE categoria SET nombre = ?, orden = ? WHERE id_categoria = ?', [$nombre, $orden, $id]);
            flash('exito', t('categorias.guardada', ['categoria' => $nombre]));
        } elseif ($accion === 'crear') {
            ejecutar('INSERT INTO categoria (nombre, orden) VALUES (?, ?)', [$nombre, $orden]);
            flash('exito', t('categorias.creada', ['categoria' => $nombre]));
        }
    } catch (mysqli_sql_exception $e) {
        flash('error', $e->getCode() === 1451 ? t('categorias.error_en_uso') : mensaje_error_bd($e));
    }
    redirigir('vistas/productos/categorias.php');
}

$categorias = consultar(
    'SELECT c.id_categoria, c.nombre, c.orden, COUNT(p.id_producto) AS productos
     FROM categoria c LEFT JOIN producto p ON p.id_categoria = c.id_categoria
     GROUP BY c.id_categoria, c.nombre, c.orden ORDER BY c.orden, c.nombre'
);
$siguiente = $categorias ? max(array_column($categorias, 'orden')) + 1 : 1;

$titulo = t('categorias.titulo');
$seccion = 'productos';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('productos.titulo')) ?></h1>
    <p><?= e(t('categorias.descripcion')) ?></p>
  </div>
</div>
<?= pestanas_productos('vistas/productos/categorias.php') ?>

<div class="rejilla rejilla-2">
  <section class="tarjeta">
    <h2><?= e(t('categorias.titulo')) ?></h2>
    <div class="tabla-envoltura">
      <table class="tabla tabla-apilada">
        <thead>
          <tr>
            <th><?= e(t('comun.nombre')) ?> · <?= e(t('categorias.orden')) ?></th>
            <th class="numero" style="width:6.5rem"><?= e(t('productos.titulo')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categorias as $c): ?>
            <tr>
              <td data-label="<?= e(t('comun.nombre')) ?>">
                <div class="celda-categoria">
                  <form method="post" class="editar-en-linea">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id_categoria" value="<?= e($c['id_categoria']) ?>">
                    <span class="editar-texto"><?= e($c['nombre']) ?> <span class="suave">· <?= e($c['orden']) ?></span></span>
                    <span class="editar-campo">
                      <label class="solo-lector" for="nombre-<?= e($c['id_categoria']) ?>"><?= e(t('comun.nombre')) ?></label>
                      <input type="text" id="nombre-<?= e($c['id_categoria']) ?>" name="nombre" value="<?= e($c['nombre']) ?>" maxlength="40" required style="width:12rem">
                      <label class="solo-lector" for="orden-<?= e($c['id_categoria']) ?>"><?= e(t('categorias.orden')) ?></label>
                      <input type="number" id="orden-<?= e($c['id_categoria']) ?>" name="orden" value="<?= e($c['orden']) ?>" min="0" max="255" style="width:4.5rem">
                    </span>
                    <button type="submit" class="boton-icono editar-boton"
                            aria-label="<?= e(t('comun.editar_de', ['que' => mb_strtolower(t('categorias.categoria')), 'nombre' => $c['nombre']])) ?>"
                            data-etiqueta-guardar="<?= e(t('comun.guardar_de', ['que' => mb_strtolower(t('categorias.categoria')), 'nombre' => $c['nombre']])) ?>">
                      <span class="icono-lapiz"><?= icono_accion('editar') ?></span>
                      <span class="icono-gancho"><?= icono_accion('confirmar') ?></span>
                    </button>
                  </form>
                  <?php if (!$c['productos']): ?>
                    <?php /* Solo se puede borrar una categoría vacía */ ?>
                    <form method="post"<?= confirmacion(t('categorias.confirmar_eliminar', ['categoria' => $c['nombre']]), t('confirmar.si_eliminar_categoria'), t('confirmar.no_eliminar')) ?>>
                      <?= csrf_campo() ?>
                      <input type="hidden" name="accion" value="eliminar">
                      <input type="hidden" name="id_categoria" value="<?= e($c['id_categoria']) ?>">
                      <button type="submit" class="boton-icono boton-icono-peligro"
                              aria-label="<?= e(t('categorias.eliminar_de', ['categoria' => $c['nombre']])) ?>"
                              title="<?= e(t('categorias.eliminar_de', ['categoria' => $c['nombre']])) ?>"><?= icono_accion('eliminar') ?></button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
              <td data-label="<?= e(t('productos.titulo')) ?>" class="numero"><?= e($c['productos']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="tarjeta">
    <h2><?= e(t('categorias.nueva')) ?></h2>
    <form method="post" class="formulario">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="crear">
      <div class="campo">
        <label for="nombre-nueva"><?= e(t('comun.nombre')) ?></label>
        <input type="text" id="nombre-nueva" name="nombre" maxlength="40" required>
      </div>
      <div class="campo">
        <label for="orden-nueva"><?= e(t('categorias.orden')) ?></label>
        <input type="number" id="orden-nueva" name="orden" value="<?= e($siguiente) ?>" min="0" max="255">
        <span class="ayuda"><?= e(t('categorias.orden_ayuda')) ?></span>
      </div>
      <div class="acciones-formulario">
        <button type="submit" class="boton boton-principal"><?= e(t('comun.agregar')) ?></button>
      </div>
    </form>
  </section>
</div>
<?php $scripts = ['assets/js/editar-en-linea.js']; ?>
<?php require __DIR__ . '/../php/footer.php'; ?>
