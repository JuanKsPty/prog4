<?php
// CU-04 Actualizar perfil: todo menos id_usuario y username, y cambiar contraseña
require __DIR__ . '/../php/auth.php';

$yo = usuario_actual();
$datos = $yo;
$errores = [];
$errores_clave = [];

if (es_post()) {
    verificar_csrf();
    if (($_POST['accion'] ?? '') === 'datos') {
        [$nuevos, $errores] = leer_datos_usuario(false, false, id_usuario_actual());
        $idioma = in_array($_POST['idioma'] ?? '', IDIOMAS, true) ? $_POST['idioma'] : $yo['idioma'];
        $datos = array_merge($yo, $nuevos, ['idioma' => $idioma]);
        if (!$errores) {
            ejecutar(
                'UPDATE usuario SET nombre = ?, apellido = ?, email = ?, telefono = ?, idioma = ? WHERE id_usuario = ?',
                [$nuevos['nombre'], $nuevos['apellido'], $nuevos['email'], $nuevos['telefono'] !== '' ? $nuevos['telefono'] : null, $idioma, id_usuario_actual()]
            );
            $_SESSION['idioma'] = $idioma;
            flash('exito', t('perfil.guardado'));
            redirigir('vistas/perfil/index.php');
        }
    } elseif (($_POST['accion'] ?? '') === 'clave') {
        $actual = (string) ($_POST['actual'] ?? '');
        $clave = (string) ($_POST['clave'] ?? '');
        $hash = consultar_uno('SELECT password_hash FROM usuario WHERE id_usuario = ?', [id_usuario_actual()])['password_hash'];
        if (!password_verify($actual, $hash)) {
            $errores_clave['actual'] = t('perfil.error_actual');
        } elseif (mb_strlen($clave) < 8) {
            $errores_clave['clave'] = t('usuario.error_clave');
        } elseif ($clave !== (string) ($_POST['confirmar'] ?? '')) {
            $errores_clave['confirmar'] = t('usuario.error_confirmar');
        }
        if (!$errores_clave) {
            ejecutar('UPDATE usuario SET password_hash = ? WHERE id_usuario = ?', [password_hash($clave, PASSWORD_DEFAULT), id_usuario_actual()]);
            flash('exito', t('perfil.clave_cambiada'));
            redirigir('vistas/perfil/index.php');
        }
    }
}

$titulo = t('menu.perfil');
$seccion = 'perfil';
require __DIR__ . '/../php/header.php';
?>
<div class="encabezado-pagina">
  <div>
    <h1><?= e(t('menu.perfil')) ?></h1>
    <p><?= e(nombre_rol($yo['rol'])) ?> · <?= e(t('perfil.desde', ['fecha' => fecha($yo['creado_en'], false)])) ?></p>
  </div>
</div>

<div class="rejilla rejilla-2">
  <section class="tarjeta">
    <h2><?= e(t('perfil.datos')) ?></h2>
    <form method="post" class="formulario" novalidate>
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="datos">
      <div class="formulario-fila">
        <div class="campo">
          <label for="id_usuario"><?= e(t('usuario.id')) ?></label>
          <input type="text" id="id_usuario" value="<?= e($yo['id_usuario']) ?>" readonly>
        </div>
        <div class="campo">
          <label for="username"><?= e(t('usuario.username')) ?></label>
          <input type="text" id="username" value="<?= e($yo['username']) ?>" readonly>
        </div>
      </div>
      <p class="ayuda suave sin-margen"><?= e(t('perfil.no_editables')) ?></p>
      <div class="formulario-fila">
        <?= campo_texto('nombre', t('usuario.nombre'), $datos['nombre'], $errores, 'text', ['required' => true, 'maxlength' => 50]) ?>
        <?= campo_texto('apellido', t('usuario.apellido'), $datos['apellido'], $errores, 'text', ['required' => true, 'maxlength' => 50]) ?>
      </div>
      <?= campo_texto('email', t('usuario.email'), $datos['email'], $errores, 'email', ['required' => true, 'maxlength' => 100]) ?>
      <div class="formulario-fila">
        <?= campo_texto('telefono', t('usuario.telefono'), (string) $datos['telefono'], $errores, 'tel', ['maxlength' => 15]) ?>
        <div class="campo">
          <label for="idioma"><?= e(t('perfil.idioma')) ?></label>
          <select id="idioma" name="idioma">
            <?php foreach (IDIOMAS as $idioma): ?>
              <option value="<?= e($idioma) ?>" <?= $datos['idioma'] === $idioma ? 'selected' : '' ?>><?= e(t('idioma.' . $idioma)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="acciones-formulario">
        <button type="submit" class="boton boton-principal"><?= e(t('comun.guardar')) ?></button>
      </div>
    </form>
  </section>

  <section class="tarjeta">
    <h2><?= e(t('perfil.cambiar_clave')) ?></h2>
    <form method="post" class="formulario" novalidate>
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="clave">
      <?= campo_texto('actual', t('perfil.clave_actual'), '', $errores_clave, 'password', ['required' => true, 'autocomplete' => 'current-password']) ?>
      <?= campo_texto('clave', t('perfil.clave_nueva'), '', $errores_clave, 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
      <?= campo_texto('confirmar', t('usuario.confirmar'), '', $errores_clave, 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
      <div class="acciones-formulario">
        <button type="submit" class="boton boton-principal"><?= e(t('perfil.cambiar_clave')) ?></button>
      </div>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../php/footer.php'; ?>
