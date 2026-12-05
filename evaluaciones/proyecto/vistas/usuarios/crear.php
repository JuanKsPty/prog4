<?php
// CU-06 Crear cuenta del personal (Cajero, Barista, Encargado) con contraseña temporal
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_DUENO]);

const ROLES_PERSONAL = [ROL_CAJERO, ROL_BARISTA, ROL_ENCARGADO];

$datos = ['nombre' => '', 'apellido' => '', 'username' => '', 'email' => '', 'telefono' => '', 'rol' => ROL_CAJERO];
$errores = [];
if (es_post()) {
    verificar_csrf();
    [$leidos, $errores] = leer_datos_usuario(true, true);
    $rol = $_POST['rol'] ?? '';
    if (!in_array($rol, ROLES_PERSONAL, true)) {
        $errores['rol'] = t('usuarios.error_rol');
    }
    $datos = array_merge($datos, $leidos, ['rol' => $rol]);
    if (!$errores) {
        ejecutar(
            'INSERT INTO usuario (id_rol, username, nombre, apellido, email, telefono, password_hash, idioma)
             VALUES ((SELECT id_rol FROM rol WHERE nombre = ?), ?, ?, ?, ?, ?, ?, ?)',
            [
                $rol, $datos['username'], $datos['nombre'], $datos['apellido'], $datos['email'],
                $datos['telefono'] !== '' ? $datos['telefono'] : null,
                password_hash($datos['clave'], PASSWORD_DEFAULT), IDIOMA_DEFECTO,
            ]
        );
        flash('exito', t('usuarios.creado', ['usuario' => $datos['username'], 'rol' => nombre_rol($rol)]));
        redirigir('vistas/usuarios/index.php?tipo=personal');
    }
}

$titulo = t('usuarios.nuevo');
$seccion = 'usuarios';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('usuarios.nuevo')) ?></h1>
    <p><?= e(t('usuarios.nuevo_ayuda')) ?></p>
  </div>
  <a class="boton boton-texto" href="<?= e(url('vistas/usuarios/index.php')) ?>">← <?= e(t('comun.volver')) ?></a>
</div>

<section class="tarjeta" style="max-width:720px">
  <form method="post" class="formulario" novalidate>
    <?= csrf_campo() ?>
    <div class="formulario-fila">
      <?= campo_texto('nombre', t('usuario.nombre'), $datos['nombre'], $errores, 'text', ['required' => true, 'maxlength' => 50]) ?>
      <?= campo_texto('apellido', t('usuario.apellido'), $datos['apellido'], $errores, 'text', ['required' => true, 'maxlength' => 50]) ?>
    </div>
    <div class="formulario-fila">
      <?= campo_texto('username', t('usuario.username'), $datos['username'], $errores, 'text', ['required' => true, 'maxlength' => 30, 'autocapitalize' => 'none']) ?>
      <?= campo_texto('email', t('usuario.email'), $datos['email'], $errores, 'email', ['required' => true, 'maxlength' => 100]) ?>
    </div>
    <div class="formulario-fila">
      <?= campo_texto('telefono', t('usuario.telefono') . ' (' . t('comun.opcional') . ')', $datos['telefono'], $errores, 'tel', ['maxlength' => 15]) ?>
      <div class="campo<?= isset($errores['rol']) ? ' campo-invalido' : '' ?>">
        <label for="rol"><?= e(t('usuarios.rol')) ?></label>
        <select id="rol" name="rol">
          <?php foreach (ROLES_PERSONAL as $rol): ?>
            <option value="<?= e($rol) ?>" <?= $datos['rol'] === $rol ? 'selected' : '' ?>><?= e(nombre_rol($rol)) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errores['rol'])): ?><span class="error-campo"><?= e($errores['rol']) ?></span><?php endif; ?>
      </div>
    </div>
    <div class="formulario-fila">
      <?= campo_texto('clave', t('usuarios.clave_temporal'), '', $errores, 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
      <?= campo_texto('confirmar', t('usuario.confirmar'), '', $errores, 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
    </div>
    <div class="acciones-formulario">
      <button type="submit" class="boton boton-principal"><?= e(t('usuarios.crear')) ?></button>
      <a class="boton boton-texto" href="<?= e(url('vistas/usuarios/index.php')) ?>"><?= e(t('comun.cancelar')) ?></a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../php/footer.php'; ?>
