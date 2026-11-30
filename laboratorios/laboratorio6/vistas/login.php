<?php
require __DIR__ . '/php/sitio.php';
require __DIR__ . '/php/bd.php';

$mensaje = '';
$usuario = '';

// Al terminar de crear la cuenta, registro.php manda aquí el usuario nuevo para escribirlo en el formulario
$usuario_nuevo = isset($_GET['nuevo']) && is_string($_GET['nuevo']) ? trim($_GET['nuevo']) : '';
if ($usuario_nuevo !== '') {
    $usuario = $usuario_nuevo;
}

// Se verifica si fue presionado el botón enviar
if (isset($_POST['enviar'])) {
    $usuario = is_string($_POST['usuario'] ?? null) ? trim($_POST['usuario']) : '';
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    $usuario_nuevo = '';

    if ($usuario === '' || $clave === '') {
        $mensaje = t('login.vacios');
    } else {
        $con = conectar_bd();

        // Se busca el usuario en la tabla. El ? se reemplaza por lo que se escribió, de forma segura
        // (consulta preparada): así nadie puede cambiar el SQL desde el formulario.
        $consulta = mysqli_prepare($con, 'SELECT usuario, clave FROM usuarios WHERE usuario = ?');
        if (!$consulta) {
            error_bd('No se pudo preparar la consulta del login: ' . mysqli_error($con));
        }
        mysqli_stmt_bind_param($consulta, 's', $usuario);
        mysqli_stmt_execute($consulta);
        $resultado = mysqli_stmt_get_result($consulta);
        $fila = $resultado ? mysqli_fetch_assoc($resultado) : null;

        // Liberar recursos y cerrar la conexión
        mysqli_stmt_close($consulta);
        mysqli_close($con);

        // password_verify compara la contraseña escrita con la que se guardó cifrada al crear la cuenta
        if ($fila && password_verify($clave, $fila['clave'])) {
            // Se guarda el usuario en la sesión y se pasa a la página segura
            session_regenerate_id(true);
            $_SESSION['usuario'] = $fila['usuario'];
            header('Location: colores.php');
            exit;
        }

        // Mismo mensaje si el usuario no existe o si la contraseña no coincide
        $mensaje = t('login.incorrecto');
    }
}

$con_sesion = !empty($_SESSION['usuario']);
?>
<!DOCTYPE html>
<html lang="<?= $idioma ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('login.titulo') ?></title>
    <link rel="stylesheet" href="../css/styles.css">
    <?php colores_sesion(); ?>
</head>
<body class="session-page">
    <a class="skip-link" href="#contenido"><?= t('comun.saltar') ?></a>

    <?php menu('vistas/login.php'); ?>

    <header class="page-header">
        <p class="eyebrow"><?= t('login.eyebrow') ?></p>
        <h1><?= t('login.h1') ?></h1>
        <p class="lead"><?= t('login.lead') ?></p>
    </header>

    <main id="contenido" class="session-layout">
        <section class="panel session-panel">
            <?php if ($con_sesion): ?>
                <p class="session-message is-success" role="status"><?= t('login.activa', htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8')) ?></p>
                <div class="form-actions">
                    <a class="btn btn-secondary" href="php/logout.php"><?= t('nav.salir', htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8')) ?></a>
                    <a class="btn btn-primary" href="colores.php"><?= t('login.ir_colores') ?></a>
                </div>
            <?php else: ?>
                <?php if ($mensaje !== ''): ?>
                    <p class="session-message is-error" role="alert"><?= $mensaje ?></p>
                <?php elseif ($usuario_nuevo !== ''): ?>
                    <p class="session-message is-success" role="status"><?= t('login.nuevo', htmlspecialchars($usuario_nuevo, ENT_QUOTES, 'UTF-8')) ?></p>
                <?php elseif (isset($_GET['salida'])): ?>
                    <p class="session-message is-success" role="status"><?= t('login.finalizada') ?></p>
                <?php endif; ?>
                <form class="session-form" name="login" method="post" action="login.php">
                    <div class="field">
                        <label for="usuario"><?= t('login.usuario') ?></label>
                        <input type="text" id="usuario" name="usuario" maxlength="30" autocomplete="username" value="<?= htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="field">
                        <label for="clave"><?= t('login.clave') ?></label>
                        <input type="password" id="clave" name="clave" autocomplete="current-password"<?= $usuario_nuevo !== '' ? ' autofocus' : '' ?>>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" name="enviar" value="1"><?= t('login.enviar') ?></button>
                    </div>
                </form>
                <p class="session-links"><?= t('login.sin_cuenta') ?> <a href="registro.php"><?= t('nav.registro') ?></a></p>
            <?php endif; ?>
        </section>

        <aside class="adventure-note">
            <h2><?= t('login.prueba_titulo') ?></h2>
            <p><?= t('login.prueba_texto') ?></p>
            <p><?= t('login.bd_texto') ?></p>
            <p><?= t('login.sesion_texto') ?></p>
        </aside>
    </main>

    <?php pie(t('login.pie')); ?>
</body>
</html>
