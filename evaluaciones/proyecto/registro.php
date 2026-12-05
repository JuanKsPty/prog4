<?php
// CU-03 Registrarse como cliente: la cuenta queda activa con rol Cliente
require_once __DIR__ . '/vistas/php/funciones.php';

if (!empty($_SESSION['id_usuario'])) {
    redirigir('index.php');
}

$datos = ['nombre' => '', 'apellido' => '', 'username' => '', 'email' => '', 'telefono' => ''];
$errores = [];
if (es_post()) {
    verificar_csrf();
    [$datos, $errores] = leer_datos_usuario(true, true);
    if (!$errores) {
        ejecutar(
            'INSERT INTO usuario (id_rol, username, nombre, apellido, email, telefono, password_hash, idioma)
             VALUES ((SELECT id_rol FROM rol WHERE nombre = ?), ?, ?, ?, ?, ?, ?, ?)',
            [
                ROL_CLIENTE, $datos['username'], $datos['nombre'], $datos['apellido'], $datos['email'],
                $datos['telefono'] !== '' ? $datos['telefono'] : null,
                password_hash($datos['clave'], PASSWORD_DEFAULT), idioma_actual(),
            ]
        );
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = (int) db()->insert_id;
        $_SESSION['inicio'] = time();
        flash('exito', t('registro.bienvenida', ['nombre' => $datos['nombre']]));
        redirigir('vistas/cliente/menu.php');
    }
}

$titulo = t('registro.titulo');
require __DIR__ . '/vistas/php/header.php';
?>
<div class="acceso">
<?php require __DIR__ . '/vistas/php/acceso.php'; ?>
<section class="caja-acceso caja-acceso-ancha">
  <div class="tarjeta-acceso">
    <p class="logo-acceso"><?= logo_simbolo('claro', 48) ?><span>bajareque</span></p>
    <h1><?= e(t('registro.titulo')) ?></h1>
    <p class="lema"><?= e(t('registro.lema', ['puntos' => PUNTOS_CANJE])) ?></p>
    <form method="post" class="formulario" novalidate>
      <?= csrf_campo() ?>
      <div class="formulario-fila">
        <?= campo_texto('nombre', t('usuario.nombre'), $datos['nombre'], $errores, 'text', ['required' => true, 'maxlength' => 50, 'autocomplete' => 'given-name']) ?>
        <?= campo_texto('apellido', t('usuario.apellido'), $datos['apellido'], $errores, 'text', ['required' => true, 'maxlength' => 50, 'autocomplete' => 'family-name']) ?>
      </div>
      <div class="formulario-fila">
        <?= campo_texto('username', t('usuario.username'), $datos['username'], $errores, 'text', ['required' => true, 'maxlength' => 30, 'autocomplete' => 'username', 'autocapitalize' => 'none']) ?>
        <?= campo_texto('email', t('usuario.email'), $datos['email'], $errores, 'email', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'email']) ?>
      </div>
      <?= campo_texto('telefono', t('usuario.telefono') . ' (' . t('comun.opcional') . ')', $datos['telefono'], $errores, 'tel', ['maxlength' => 15, 'autocomplete' => 'tel']) ?>
      <div class="formulario-fila">
        <?= campo_texto('clave', t('usuario.clave'), '', $errores, 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
        <?= campo_texto('confirmar', t('usuario.confirmar'), '', $errores, 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
      </div>
      <button type="submit" class="boton boton-principal boton-ancho"><?= e(t('registro.crear')) ?></button>
    </form>
    <p class="acceso-otra"><?= e(t('registro.con_cuenta')) ?> <a href="<?= e(url('login.php')) ?>"><?= e(t('login.entrar')) ?></a></p>
  </div>
</section>
</div>
<?php require __DIR__ . '/vistas/php/footer.php'; ?>
