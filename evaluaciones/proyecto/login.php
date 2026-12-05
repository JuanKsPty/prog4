<?php
// CU-01 Iniciar sesión
require_once __DIR__ . '/vistas/php/funciones.php';

if (!empty($_SESSION['id_usuario'])) {
    redirigir('index.php');
}

$error = '';
$username = '';
if (es_post()) {
    verificar_csrf();
    $username = texto_post('username', 30);
    $clave = (string) ($_POST['clave'] ?? '');
    $usuario = consultar_uno(
        'SELECT u.id_usuario, u.password_hash, u.estado, u.idioma, r.nombre AS rol
         FROM usuario u LEFT JOIN rol r ON r.id_rol = u.id_rol WHERE u.username = ?',
        [$username]
    );
    if (!$usuario || !password_verify($clave, $usuario['password_hash'])) {
        // Mensaje genérico: no dice si el usuario existe
        $error = t('login.incorrecto');
    } elseif ($usuario['estado'] !== 'activo') {
        $error = t('login.desactivada');
    } else {
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = (int) $usuario['id_usuario'];
        $_SESSION['inicio'] = time();
        $_SESSION['idioma'] = in_array($usuario['idioma'], IDIOMAS, true) ? $usuario['idioma'] : IDIOMA_DEFECTO;
        redirigir(inicio_por_rol($usuario['rol']));
    }
}

$titulo = t('login.titulo');
require __DIR__ . '/vistas/php/header.php';
?>
<div class="acceso">
<?php require __DIR__ . '/vistas/php/acceso.php'; ?>
<section class="caja-acceso">
  <div class="tarjeta-acceso">
    <p class="logo-acceso"><?= logo_simbolo('claro', 48) ?><span>bajareque</span></p>
    <h1><?= e(t('login.titulo')) ?></h1>
    <p class="lema"><?= e(t('login.lema')) ?></p>
    <?php if ($error): ?>
      <div class="aviso aviso-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" class="formulario" novalidate>
      <?= csrf_campo() ?>
      <div class="campo">
        <label for="username"><?= e(t('usuario.username')) ?></label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus autocapitalize="none">
      </div>
      <div class="campo">
        <label for="clave"><?= e(t('usuario.clave')) ?></label>
        <input type="password" id="clave" name="clave" autocomplete="current-password" required>
      </div>
      <button type="submit" class="boton boton-principal boton-ancho"><?= e(t('login.entrar')) ?></button>
    </form>
    <p class="acceso-otra"><?= e(t('login.sin_cuenta')) ?> <a href="<?= e(url('registro.php')) ?>"><?= e(t('login.crear_cuenta')) ?></a></p>
    <p class="acceso-personal"><?= e(t('acceso.personal')) ?></p>
  </div>
</section>
</div>
<?php require __DIR__ . '/vistas/php/footer.php'; ?>
