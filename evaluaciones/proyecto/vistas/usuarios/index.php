<?php
// CU-06 Administrar usuarios: listar, cambiar rol y activar o desactivar
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_DUENO]);

// Roles que el Dueño puede asignar (la cuenta Dueño es solo admin)
const ROLES_ASIGNABLES = [ROL_CAJERO, ROL_BARISTA, ROL_ENCARGADO, ROL_CLIENTE];

function usuario_protegido(array $u): bool
{
    return $u['username'] === 'admin' || (int) $u['id_usuario'] === id_usuario_actual();
}

if (es_post()) {
    verificar_csrf();
    $id = (int) ($_POST['id_usuario'] ?? 0);
    $objetivo = consultar_uno('SELECT id_usuario, username, estado FROM usuario WHERE id_usuario = ?', [$id]);
    if (!$objetivo || usuario_protegido($objetivo)) {
        flash('error', t('usuarios.error_protegido'));
    } elseif (($_POST['accion'] ?? '') === 'rol') {
        $rol = $_POST['rol'] ?? '';
        if (in_array($rol, ROLES_ASIGNABLES, true)) {
            ejecutar('UPDATE usuario SET id_rol = (SELECT id_rol FROM rol WHERE nombre = ?) WHERE id_usuario = ?', [$rol, $id]);
            flash('exito', t('usuarios.rol_cambiado', ['usuario' => $objetivo['username'], 'rol' => nombre_rol($rol)]));
        }
    } elseif (($_POST['accion'] ?? '') === 'estado') {
        $nuevo = $objetivo['estado'] === 'activo' ? 'inactivo' : 'activo';
        ejecutar('UPDATE usuario SET estado = ? WHERE id_usuario = ?', [$nuevo, $id]);
        flash('exito', t($nuevo === 'activo' ? 'usuarios.activado' : 'usuarios.desactivado', ['usuario' => $objetivo['username']]));
    }
    redirigir(ruta_volver('vistas/usuarios/index.php'));
}

$tipo = in_array($_GET['tipo'] ?? '', ['personal', 'clientes'], true) ? $_GET['tipo'] : 'todos';
$buscar = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT u.id_usuario, u.username, u.nombre, u.apellido, u.email, u.estado, u.creado_en, r.nombre AS rol
        FROM usuario u
        LEFT JOIN rol r ON r.id_rol = u.id_rol
        WHERE 1 = 1';
$params = [];
if ($tipo === 'personal') {
    $sql .= ' AND (r.nombre IS NULL OR r.nombre <> ?)';
    $params[] = ROL_CLIENTE;
} elseif ($tipo === 'clientes') {
    $sql .= ' AND r.nombre = ?';
    $params[] = ROL_CLIENTE;
}
if ($buscar !== '') {
    $sql .= ' AND (u.username LIKE ? OR u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?)';
    $like = '%' . $buscar . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= ' ORDER BY FIELD(r.nombre, ?, ?, ?, ?, ?), u.username';
array_push($params, ROL_DUENO, ROL_ENCARGADO, ROL_CAJERO, ROL_BARISTA, ROL_CLIENTE);
$usuarios = consultar($sql, $params);
$volver = 'vistas/usuarios/index.php' . ($_SERVER['QUERY_STRING'] ?? '' ? '?' . $_SERVER['QUERY_STRING'] : '');

$titulo = t('menu.usuarios');
$seccion = 'usuarios';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('menu.usuarios')) ?></h1>
    <p><?= e(t('usuarios.descripcion')) ?></p>
  </div>
  <a class="boton boton-principal" href="<?= e(url('vistas/usuarios/crear.php')) ?>">+ <?= e(t('usuarios.nuevo')) ?></a>
</div>

<nav class="pestanas" aria-label="<?= e(t('usuarios.filtro')) ?>">
  <?php foreach (['todos', 'personal', 'clientes'] as $opcion): ?>
    <a href="?tipo=<?= e($opcion) ?>" class="<?= $tipo === $opcion ? 'activo' : '' ?>"><?= e(t('usuarios.tipo_' . $opcion)) ?></a>
  <?php endforeach; ?>
</nav>

<form method="get" class="acciones-formulario" style="margin-bottom:1rem">
  <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
  <label class="solo-lector" for="q"><?= e(t('usuarios.buscar')) ?></label>
  <input type="search" id="q" name="q" value="<?= e($buscar) ?>" placeholder="<?= e(t('usuarios.buscar')) ?>" style="max-width:320px">
  <button type="submit" class="boton"><?= e(t('comun.filtrar')) ?></button>
</form>

<div class="tabla-envoltura">
  <table class="tabla tabla-apilada tabla-ancha tabla-usuarios">
    <thead>
      <tr>
        <th><?= e(t('usuario.username')) ?></th>
        <th><?= e(t('comun.nombre')) ?></th>
        <th><?= e(t('usuarios.rol')) ?></th>
        <th><?= e(t('usuarios.estado')) ?></th>
        <th><?= e(t('usuarios.registro')) ?></th>
        <th><?= e(t('comun.acciones')) ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($usuarios as $u): ?>
        <?php $protegido = usuario_protegido($u); ?>
        <tr>
          <td data-label="<?= e(t('usuario.username')) ?>"><strong><?= e($u['username']) ?></strong></td>
          <td data-label="<?= e(t('comun.nombre')) ?>">
            <?= e($u['nombre'] . ' ' . $u['apellido']) ?><br><small><?= str_replace('@', '@<wbr>', e($u['email'])) ?></small>
          </td>
          <td data-label="<?= e(t('usuarios.rol')) ?>">
            <?php if ($protegido): ?>
              <?= e(nombre_rol($u['rol'])) ?>
            <?php else: ?>
              <form method="post" class="editar-en-linea">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="rol">
                <input type="hidden" name="id_usuario" value="<?= e($u['id_usuario']) ?>">
                <input type="hidden" name="volver" value="<?= e($volver) ?>">
                <span class="editar-texto"><?= e(nombre_rol($u['rol'])) ?></span>
                <span class="editar-campo">
                  <label class="solo-lector" for="rol-<?= e($u['id_usuario']) ?>"><?= e(t('usuarios.rol')) ?></label>
                  <select id="rol-<?= e($u['id_usuario']) ?>" name="rol">
                    <?php foreach (ROLES_ASIGNABLES as $rol): ?>
                      <option value="<?= e($rol) ?>" <?= $u['rol'] === $rol ? 'selected' : '' ?>><?= e(nombre_rol($rol)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </span>
                <button type="submit" class="boton-icono editar-boton"
                        aria-label="<?= e(t('comun.editar_de', ['que' => mb_strtolower(t('usuarios.rol')), 'nombre' => $u['username']])) ?>"
                        data-etiqueta-guardar="<?= e(t('comun.guardar_de', ['que' => mb_strtolower(t('usuarios.rol')), 'nombre' => $u['username']])) ?>">
                  <span class="icono-lapiz"><?= icono_accion('editar') ?></span>
                  <span class="icono-gancho"><?= icono_accion('confirmar') ?></span>
                </button>
              </form>
            <?php endif; ?>
          </td>
          <td data-label="<?= e(t('usuarios.estado')) ?>">
            <span class="etiqueta <?= $u['estado'] === 'activo' ? 'etiqueta-matcha' : 'etiqueta-gris' ?>"><?= e(t('comun.' . $u['estado'])) ?></span>
          </td>
          <td data-label="<?= e(t('usuarios.registro')) ?>"><?= e(fecha($u['creado_en'], false)) ?></td>
          <td data-label="<?= e(t('comun.acciones')) ?>" class="celda-menu">
            <?php if ($protegido): ?>
              <small><?= e($u['username'] === 'admin' ? t('usuarios.cuenta_principal') : t('usuarios.tu_cuenta')) ?></small>
            <?php else: ?>
              <?= menu_acciones_inicio($u['username']) ?>
                <form method="post">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="estado">
                  <input type="hidden" name="id_usuario" value="<?= e($u['id_usuario']) ?>">
                  <input type="hidden" name="volver" value="<?= e($volver) ?>">
                  <button type="submit">
                    <?= icono_accion($u['estado'] === 'activo' ? 'desactivar' : 'activar') ?>
                    <?= e(t($u['estado'] === 'activo' ? 'usuarios.desactivar' : 'usuarios.activar')) ?>
                  </button>
                </form>
                <?= menu_acciones_separador() ?>
                <form method="post" action="<?= e(url('vistas/usuarios/eliminar_post.php')) ?>"
                      <?= confirmacion(t('usuarios.confirmar_eliminar', ['usuario' => $u['username']]), t('confirmar.si_eliminar_usuario'), t('confirmar.no_eliminar')) ?>>
                  <?= csrf_campo() ?>
                  <input type="hidden" name="id_usuario" value="<?= e($u['id_usuario']) ?>">
                  <input type="hidden" name="volver" value="<?= e($volver) ?>">
                  <button type="submit" class="peligro">
                    <?= icono_accion('eliminar') ?>
                    <?= e(t('comun.eliminar')) ?>
                  </button>
                </form>
              <?= menu_acciones_fin() ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$usuarios): ?>
        <tr><td colspan="6" class="vacio" data-label=""><?= e(t('comun.sin_datos')) ?></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php $scripts = ['assets/js/editar-en-linea.js']; ?>
<?php require __DIR__ . '/../php/footer.php'; ?>
