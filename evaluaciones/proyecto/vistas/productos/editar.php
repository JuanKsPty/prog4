<?php
// CU-07 Crear o editar un producto: datos, categoría y grupos de opciones que aplican
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_ENCARGADO, ROL_DUENO]);

$id = (int) ($_GET['id'] ?? 0);
$producto = $id ? consultar_uno('SELECT * FROM producto WHERE id_producto = ?', [$id]) : null;
if ($id && !$producto) {
    flash('error', t('productos.no_existe'));
    redirigir('vistas/productos/index.php');
}
$categorias = consultar('SELECT id_categoria, nombre FROM categoria ORDER BY orden, nombre');
$grupos = consultar('SELECT id_grupo, nombre, seleccion, obligatorio FROM grupo_opcion ORDER BY id_grupo');
$grupos_producto = $id ? array_map('intval', array_column(consultar('SELECT id_grupo FROM producto_grupo WHERE id_producto = ?', [$id]), 'id_grupo')) : [];

$datos = $producto ?? [
    'nombre' => '', 'descripcion' => '', 'imagen' => '', 'precio' => '',
    'id_categoria' => $categorias[0]['id_categoria'] ?? 0, 'requiere_preparacion' => 1, 'activo' => 1,
];
$errores = [];

if (es_post()) {
    verificar_csrf();
    $datos = [
        'nombre' => texto_post('nombre', 60),
        'descripcion' => texto_post('descripcion', 255),
        'imagen' => basename(texto_post('imagen', 100)),
        'precio' => decimal_post('precio'),
        'id_categoria' => (int) ($_POST['id_categoria'] ?? 0),
        'requiere_preparacion' => casilla_post('requiere_preparacion'),
        'activo' => casilla_post('activo'),
    ];
    $ids_grupos = array_values(array_intersect(array_map('intval', (array) ($_POST['grupos'] ?? [])), array_map('intval', array_column($grupos, 'id_grupo'))));
    $grupos_producto = $ids_grupos;

    if ($datos['nombre'] === '') {
        $errores['nombre'] = t('usuario.error_obligatorio');
    }
    if ($datos['precio'] === null || $datos['precio'] < 0 || $datos['precio'] > 999) {
        $errores['precio'] = t('productos.error_precio');
    }
    if (!in_array($datos['id_categoria'], array_map('intval', array_column($categorias, 'id_categoria')), true)) {
        $errores['id_categoria'] = t('productos.error_categoria');
    }
    if ($datos['imagen'] !== '' && !preg_match('/^[a-z0-9._-]+\.(webp|jpg|jpeg|png|svg)$/i', $datos['imagen'])) {
        $errores['imagen'] = t('productos.error_imagen');
    }

    if (!$errores) {
        $db = db();
        $db->begin_transaction();
        try {
            $valores = [
                $datos['id_categoria'], $datos['nombre'], $datos['descripcion'] !== '' ? $datos['descripcion'] : null,
                $datos['imagen'] !== '' ? $datos['imagen'] : null, (float) $datos['precio'],
                $datos['requiere_preparacion'], $datos['activo'],
            ];
            if ($id) {
                ejecutar(
                    'UPDATE producto SET id_categoria = ?, nombre = ?, descripcion = ?, imagen = ?, precio = ?, requiere_preparacion = ?, activo = ?
                     WHERE id_producto = ?',
                    [...$valores, $id]
                );
            } else {
                ejecutar(
                    'INSERT INTO producto (id_categoria, nombre, descripcion, imagen, precio, requiere_preparacion, activo)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    $valores
                );
                $id = (int) $db->insert_id;
            }
            ejecutar('DELETE FROM producto_grupo WHERE id_producto = ?', [$id]);
            foreach ($ids_grupos as $id_grupo) {
                ejecutar('INSERT INTO producto_grupo (id_producto, id_grupo) VALUES (?, ?)', [$id, $id_grupo]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
        if ($producto) {
            flash('exito', t('productos.guardado', ['producto' => $datos['nombre']]));
            redirigir('vistas/productos/index.php');
        }
        flash('exito', t('productos.creado', ['producto' => $datos['nombre']]));
        redirigir('vistas/productos/receta.php?id=' . $id);
    }
}

$titulo = $producto ? t('productos.editar', ['producto' => $producto['nombre']]) : t('productos.nuevo');
$seccion = 'productos';
require __DIR__ . '/../php/header.php';
?>
<?= migas([[t('productos.titulo'), 'vistas/productos/index.php'], [$producto ? $producto['nombre'] : t('productos.nuevo'), null]]) ?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e($titulo) ?></h1>
    <p><?= e(t('productos.editar_ayuda')) ?></p>
  </div>
</div>

<form method="post" class="rejilla producto-formulario" novalidate>
  <?= csrf_campo() ?>
  <section class="tarjeta formulario">
    <?= campo_texto('nombre', t('comun.nombre'), (string) $datos['nombre'], $errores, 'text', ['required' => true, 'maxlength' => 60]) ?>
    <div class="campo">
      <label for="descripcion"><?= e(t('productos.descripcion_campo')) ?></label>
      <textarea id="descripcion" name="descripcion" maxlength="255" rows="2"><?= e((string) $datos['descripcion']) ?></textarea>
    </div>
    <div class="formulario-fila">
      <div class="campo<?= isset($errores['id_categoria']) ? ' campo-invalido' : '' ?>">
        <label for="id_categoria"><?= e(t('productos.categoria')) ?></label>
        <select id="id_categoria" name="id_categoria">
          <?php foreach ($categorias as $c): ?>
            <option value="<?= e($c['id_categoria']) ?>" <?= (int) $datos['id_categoria'] === (int) $c['id_categoria'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errores['id_categoria'])): ?><span class="error-campo"><?= e($errores['id_categoria']) ?></span><?php endif; ?>
      </div>
      <?= campo_texto('precio', t('productos.precio_base'), $datos['precio'] === null ? '' : (string) $datos['precio'], $errores, 'number', ['required' => true, 'min' => 0, 'max' => 999, 'step' => '0.05', 'inputmode' => 'decimal']) ?>
    </div>
    <?= campo_texto('imagen', t('productos.imagen'), (string) $datos['imagen'], $errores, 'text', ['maxlength' => 100, 'placeholder' => 'latte.webp']) ?>
    <p class="ayuda suave sin-margen"><small><?= e(t('productos.imagen_ayuda')) ?></small></p>
    <label class="casilla"><input type="checkbox" name="requiere_preparacion" value="1" <?= $datos['requiere_preparacion'] ? 'checked' : '' ?>> <?= e(t('productos.requiere_preparacion')) ?></label>
    <label class="casilla"><input type="checkbox" name="activo" value="1" <?= $datos['activo'] ? 'checked' : '' ?>> <?= e(t('productos.activo_campo')) ?></label>
  </section>

  <section class="tarjeta">
    <h2><?= e(t('productos.grupos')) ?></h2>
    <p class="suave"><?= e(t('productos.grupos_ayuda')) ?></p>
    <?php foreach ($grupos as $g): ?>
      <label class="casilla" style="display:flex">
        <input type="checkbox" name="grupos[]" value="<?= e($g['id_grupo']) ?>" <?= in_array((int) $g['id_grupo'], $grupos_producto, true) ? 'checked' : '' ?>>
        <?= e($g['nombre']) ?> <small class="suave">· <?= e(t('opciones.seleccion_' . $g['seleccion'])) ?><?= $g['obligatorio'] ? ' · ' . e(t('opciones.obligatorio')) : '' ?></small>
      </label>
    <?php endforeach; ?>
    <div class="vista-previa mt-1">
      <?= imagen_producto((string) $datos['imagen'], (string) ($datos['nombre'] ?: t('productos.nuevo'))) ?>
    </div>
  </section>

  <div class="acciones-formulario">
    <button type="submit" class="boton boton-principal"><?= e(t('productos.guardar')) ?></button>
    <a class="boton boton-texto" href="<?= e(url('vistas/productos/index.php')) ?>"><?= e(t('comun.cancelar')) ?></a>
    <?php if ($producto): ?>
      <a class="boton boton-texto" href="<?= e(url('vistas/productos/receta.php?id=' . $id)) ?>"><?= e(t('receta.ir')) ?> →</a>
    <?php endif; ?>
  </div>
</form>
<?php require __DIR__ . '/../php/footer.php'; ?>
