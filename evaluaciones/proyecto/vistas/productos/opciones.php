<?php
// CU-08 Grupos de opciones (Tamaño, Leche, Extras) y sus opciones con precio extra e insumo
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_ENCARGADO, ROL_DUENO]);

if (es_post()) {
    verificar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id_grupo = (int) ($_POST['id_grupo'] ?? 0);
    $id_opcion = (int) ($_POST['id_opcion'] ?? 0);
    $volver = 'vistas/productos/opciones.php';
    try {
        if ($accion === 'grupo_guardar') {
            $nombre = texto_post('nombre', 40);
            $seleccion = ($_POST['seleccion'] ?? '') === 'varias' ? 'varias' : 'una';
            $obligatorio = casilla_post('obligatorio');
            if ($nombre === '') {
                flash('error', t('opciones.error_nombre'));
                $volver .= $id_grupo ? '?grupo=' . $id_grupo : '';
            } elseif ($id_grupo) {
                ejecutar('UPDATE grupo_opcion SET nombre = ?, seleccion = ?, obligatorio = ? WHERE id_grupo = ?', [$nombre, $seleccion, $obligatorio, $id_grupo]);
                flash('exito', t('opciones.grupo_guardado', ['grupo' => $nombre]));
            } else {
                ejecutar('INSERT INTO grupo_opcion (nombre, seleccion, obligatorio) VALUES (?, ?, ?)', [$nombre, $seleccion, $obligatorio]);
                flash('exito', t('opciones.grupo_creado', ['grupo' => $nombre]));
            }
        } elseif ($accion === 'grupo_eliminar') {
            ejecutar('DELETE FROM grupo_opcion WHERE id_grupo = ?', [$id_grupo]);
            flash('exito', t('opciones.grupo_eliminado'));
        } elseif ($accion === 'opcion_guardar') {
            $nombre = texto_post('nombre', 40);
            $precio = decimal_post('precio_extra');
            $id_insumo = (int) ($_POST['id_insumo'] ?? 0) ?: null;
            $cantidad = $id_insumo ? decimal_post('cantidad_insumo') : null;
            $error = match (true) {
                $nombre === '' => t('opciones.error_nombre'),
                !consultar_uno('SELECT 1 FROM grupo_opcion WHERE id_grupo = ?', [$id_grupo]) => t('opciones.error_grupo'),
                $precio === null || $precio < 0 || $precio > 99 => t('productos.error_precio'),
                $id_insumo && !consultar_uno('SELECT 1 FROM insumo WHERE id_insumo = ?', [$id_insumo]) => t('receta.error_insumo'),
                $id_insumo && ($cantidad === null || $cantidad <= 0) => t('receta.error_cantidad'),
                default => '',
            };
            if ($error) {
                flash('error', $error);
                $volver .= $id_opcion ? '?opcion=' . $id_opcion : '?nueva_opcion=' . $id_grupo;
            } elseif ($id_opcion) {
                ejecutar(
                    'UPDATE opcion SET id_grupo = ?, nombre = ?, precio_extra = ?, id_insumo = ?, cantidad_insumo = ?, activo = ? WHERE id_opcion = ?',
                    [$id_grupo, $nombre, $precio, $id_insumo, $cantidad, casilla_post('activo'), $id_opcion]
                );
                flash('exito', t('opciones.opcion_guardada', ['opcion' => $nombre]));
            } else {
                ejecutar(
                    'INSERT INTO opcion (id_grupo, nombre, precio_extra, id_insumo, cantidad_insumo, activo) VALUES (?, ?, ?, ?, ?, 1)',
                    [$id_grupo, $nombre, $precio, $id_insumo, $cantidad]
                );
                flash('exito', t('opciones.opcion_creada', ['opcion' => $nombre]));
            }
        } elseif ($accion === 'opcion_activo') {
            ejecutar('UPDATE opcion SET activo = 1 - activo WHERE id_opcion = ?', [$id_opcion]);
            flash('exito', t('opciones.opcion_estado'));
        } elseif ($accion === 'opcion_eliminar') {
            ejecutar('DELETE FROM opcion WHERE id_opcion = ?', [$id_opcion]);
            flash('exito', t('opciones.opcion_eliminada'));
        }
    } catch (mysqli_sql_exception $e) {
        flash('error', $e->getCode() === 1451 ? t('opciones.error_vendida') : mensaje_error_bd($e));
    }
    redirigir($volver);
}

$grupos = consultar(
    'SELECT g.*, (SELECT COUNT(*) FROM producto_grupo pg WHERE pg.id_grupo = g.id_grupo) AS productos
     FROM grupo_opcion g ORDER BY g.id_grupo'
);
$opciones = [];
foreach (consultar(
    'SELECT o.*, i.nombre AS insumo, i.unidad
     FROM opcion o LEFT JOIN insumo i ON i.id_insumo = o.id_insumo ORDER BY o.id_grupo, o.precio_extra, o.id_opcion'
) as $o) {
    $opciones[(int) $o['id_grupo']][] = $o;
}
$insumos = consultar('SELECT id_insumo, nombre, unidad FROM insumo ORDER BY nombre');

// Formularios: grupo y opción, en modo nuevo o edición
$grupo_editar = isset($_GET['grupo']) ? consultar_uno('SELECT * FROM grupo_opcion WHERE id_grupo = ?', [(int) $_GET['grupo']]) : null;
$opcion_editar = isset($_GET['opcion']) ? consultar_uno('SELECT * FROM opcion WHERE id_opcion = ?', [(int) $_GET['opcion']]) : null;
$grupo_nueva_opcion = (int) ($_GET['nueva_opcion'] ?? ($opcion_editar['id_grupo'] ?? ($grupos[0]['id_grupo'] ?? 0)));

$titulo = t('opciones.titulo');
$seccion = 'productos';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('productos.titulo')) ?></h1>
    <p><?= e(t('opciones.descripcion')) ?></p>
  </div>
</div>
<?= pestanas_productos('vistas/productos/opciones.php') ?>

<div class="rejilla rejilla-2">
  <section class="tarjeta" id="form-grupo">
    <h2><?= e($grupo_editar ? t('opciones.editar_grupo', ['grupo' => $grupo_editar['nombre']]) : t('opciones.nuevo_grupo')) ?></h2>
    <form method="post" class="formulario">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="grupo_guardar">
      <input type="hidden" name="id_grupo" value="<?= e($grupo_editar['id_grupo'] ?? 0) ?>">
      <div class="campo">
        <label for="grupo-nombre"><?= e(t('comun.nombre')) ?></label>
        <input type="text" id="grupo-nombre" name="nombre" maxlength="40" required value="<?= e($grupo_editar['nombre'] ?? '') ?>">
      </div>
      <?= selector_toque('seleccion', t('opciones.seleccion'), ['una' => t('opciones.seleccion_una'), 'varias' => t('opciones.seleccion_varias')], (string) ($grupo_editar['seleccion'] ?? 'una')) ?>
      <label class="casilla"><input type="checkbox" name="obligatorio" value="1" <?= !empty($grupo_editar['obligatorio']) ? 'checked' : '' ?>> <?= e(t('opciones.obligatorio_campo')) ?></label>
      <div class="acciones-formulario">
        <button type="submit" class="boton boton-principal"><?= e(t('opciones.guardar_grupo')) ?></button>
        <?php if ($grupo_editar): ?><a class="boton boton-texto" href="<?= e(url('vistas/productos/opciones.php')) ?>"><?= e(t('comun.cancelar')) ?></a><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="tarjeta" id="form-opcion">
    <h2><?= e($opcion_editar ? t('opciones.editar_opcion', ['opcion' => $opcion_editar['nombre']]) : t('opciones.nueva_opcion')) ?></h2>
    <form method="post" class="formulario">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="opcion_guardar">
      <input type="hidden" name="id_opcion" value="<?= e($opcion_editar['id_opcion'] ?? 0) ?>">
      <div class="formulario-fila">
        <div class="campo">
          <label for="opcion-grupo"><?= e(t('opciones.grupo')) ?></label>
          <select id="opcion-grupo" name="id_grupo">
            <?php foreach ($grupos as $g): ?>
              <option value="<?= e($g['id_grupo']) ?>" <?= $grupo_nueva_opcion === (int) $g['id_grupo'] ? 'selected' : '' ?>><?= e($g['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label for="opcion-nombre"><?= e(t('comun.nombre')) ?></label>
          <input type="text" id="opcion-nombre" name="nombre" maxlength="40" required value="<?= e($opcion_editar['nombre'] ?? '') ?>">
        </div>
      </div>
      <div class="formulario-fila">
        <div class="campo">
          <label for="opcion-precio"><?= e(t('opciones.precio_extra')) ?></label>
          <input type="number" id="opcion-precio" name="precio_extra" min="0" max="99" step="0.05" required inputmode="decimal" value="<?= e($opcion_editar['precio_extra'] ?? '0.00') ?>">
        </div>
        <div class="campo">
          <label for="opcion-insumo"><?= e(t('opciones.consume')) ?></label>
          <select id="opcion-insumo" name="id_insumo">
            <option value="0"><?= e(t('opciones.sin_insumo')) ?></option>
            <?php foreach ($insumos as $i): ?>
              <option value="<?= e($i['id_insumo']) ?>" <?= (int) ($opcion_editar['id_insumo'] ?? 0) === (int) $i['id_insumo'] ? 'selected' : '' ?>><?= e($i['nombre'] . ' (' . unidad($i['unidad']) . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label for="opcion-cantidad"><?= e(t('comun.cantidad')) ?></label>
          <input type="number" id="opcion-cantidad" name="cantidad_insumo" min="0.01" step="0.01" inputmode="decimal" value="<?= e(isset($opcion_editar['cantidad_insumo']) ? cantidad_campo($opcion_editar['cantidad_insumo']) : '') ?>">
        </div>
      </div>
      <?php if ($opcion_editar): ?>
        <label class="casilla"><input type="checkbox" name="activo" value="1" <?= $opcion_editar['activo'] ? 'checked' : '' ?>> <?= e(t('productos.activo_campo')) ?></label>
      <?php endif; ?>
      <div class="acciones-formulario">
        <button type="submit" class="boton boton-principal"><?= e(t('opciones.guardar_opcion')) ?></button>
        <?php if ($opcion_editar): ?><a class="boton boton-texto" href="<?= e(url('vistas/productos/opciones.php')) ?>"><?= e(t('comun.cancelar')) ?></a><?php endif; ?>
      </div>
    </form>
  </section>
</div>

<?php foreach ($grupos as $g): ?>
  <section class="tarjeta mt-1">
    <div class="encabezado-pagina" style="margin-bottom:.75rem">
      <div>
        <h2 class="sin-margen"><?= e($g['nombre']) ?></h2>
        <p><?= e(t('opciones.seleccion_' . $g['seleccion'])) ?><?= $g['obligatorio'] ? ' · ' . e(t('opciones.obligatorio')) : '' ?> · <?= e(t('opciones.usado_en', ['n' => $g['productos']])) ?></p>
      </div>
      <div class="celda-acciones">
        <?php // Agregar opción es lo más usado y queda a la vista; lo demás va en el menú ⋮ ?>
        <a class="boton boton-chico" href="<?= e(url('vistas/productos/opciones.php?nueva_opcion=' . $g['id_grupo'] . '#form-opcion')) ?>">+ <?= e(t('opciones.opcion')) ?></a>
        <?= menu_acciones_inicio($g['nombre']) ?>
          <a href="<?= e(url('vistas/productos/opciones.php?grupo=' . $g['id_grupo'] . '#form-grupo')) ?>">
            <?= icono_accion('editar') ?>
            <?= e(t('comun.editar')) ?>
          </a>
          <?= menu_acciones_separador() ?>
          <form method="post"<?= confirmacion(t('opciones.confirmar_eliminar_grupo', ['grupo' => $g['nombre']]), t('confirmar.si_eliminar_grupo'), t('confirmar.no_eliminar')) ?>>
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="grupo_eliminar">
            <input type="hidden" name="id_grupo" value="<?= e($g['id_grupo']) ?>">
            <button type="submit" class="peligro">
              <?= icono_accion('eliminar') ?>
              <?= e(t('comun.eliminar')) ?>
            </button>
          </form>
        <?= menu_acciones_fin() ?>
      </div>
    </div>
    <div class="tabla-envoltura">
      <table class="tabla tabla-apilada">
        <thead>
          <tr>
            <th><?= e(t('opciones.opcion')) ?></th>
            <th class="numero" style="width:8.5rem"><?= e(t('opciones.precio_extra')) ?></th>
            <th><?= e(t('opciones.consume')) ?></th>
            <th style="width:8.5rem"><?= e(t('opciones.en_canje')) ?></th>
            <th style="width:5rem"><?= e(t('usuarios.estado')) ?></th>
            <th style="width:5.5rem"><?= e(t('comun.acciones')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($opciones[(int) $g['id_grupo']] ?? [] as $o): ?>
            <tr>
              <td data-label="<?= e(t('opciones.opcion')) ?>"><strong><?= e($o['nombre']) ?></strong></td>
              <td data-label="<?= e(t('opciones.precio_extra')) ?>" class="numero"><?= e(dinero($o['precio_extra'])) ?></td>
              <td data-label="<?= e(t('opciones.consume')) ?>"><?= $o['insumo'] ? e(cantidad($o['cantidad_insumo']) . ' ' . unidad($o['unidad']) . ' · ' . $o['insumo']) : '—' ?></td>
              <td data-label="<?= e(t('opciones.en_canje')) ?>"><?= e(t($o['incluida_en_canje'] ? 'comun.si' : 'comun.no')) ?></td>
              <td data-label="<?= e(t('usuarios.estado')) ?>"><span class="etiqueta <?= $o['activo'] ? 'etiqueta-matcha' : 'etiqueta-gris' ?>"><?= e(t($o['activo'] ? 'comun.activo' : 'comun.inactivo')) ?></span></td>
              <td data-label="<?= e(t('comun.acciones')) ?>" class="celda-menu">
                <?= menu_acciones_inicio($o['nombre']) ?>
                  <a href="<?= e(url('vistas/productos/opciones.php?opcion=' . $o['id_opcion'] . '#form-opcion')) ?>">
                    <?= icono_accion('editar') ?>
                    <?= e(t('comun.editar')) ?>
                  </a>
                  <form method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="opcion_activo">
                    <input type="hidden" name="id_opcion" value="<?= e($o['id_opcion']) ?>">
                    <button type="submit">
                      <?= icono_accion($o['activo'] ? 'desactivar' : 'activar') ?>
                      <?= e(t($o['activo'] ? 'usuarios.desactivar' : 'usuarios.activar')) ?>
                    </button>
                  </form>
                  <?= menu_acciones_separador() ?>
                  <form method="post"<?= confirmacion(t('opciones.confirmar_eliminar_opcion', ['opcion' => $o['nombre']]), t('confirmar.si_eliminar_opcion'), t('confirmar.no_eliminar')) ?>>
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="opcion_eliminar">
                    <input type="hidden" name="id_opcion" value="<?= e($o['id_opcion']) ?>">
                    <button type="submit" class="peligro">
                      <?= icono_accion('eliminar') ?>
                      <?= e(t('comun.eliminar')) ?>
                    </button>
                  </form>
                <?= menu_acciones_fin() ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($opciones[(int) $g['id_grupo']])): ?>
            <tr><td colspan="6" class="vacio" data-label=""><?= e(t('opciones.sin_opciones')) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endforeach; ?>
<p class="suave mt-1"><small><?= e(t('opciones.nota_canje')) ?></small></p>
<?php require __DIR__ . '/../php/footer.php'; ?>
