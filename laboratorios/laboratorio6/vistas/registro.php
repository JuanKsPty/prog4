<?php
require __DIR__ . '/php/sitio.php';
require __DIR__ . '/php/bd.php';

$errores = [];
$nombre = '';
$apellido = '';
$telefono = '';
$usuario = '';

function leer($campo) {
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

// Se verifica si fue presionado el botón Guardar
if (isset($_POST['botonGuardar'])) {
    // Variables que contienen los valores introducidos y captados mediante el método POST
    $nombre = leer('nombre');
    $apellido = leer('apellido');
    $telefono = str_replace([' ', '-'], '', leer('telefono'));
    $usuario = leer('usuario');
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    $confirmacion = is_string($_POST['confirmacion'] ?? null) ? $_POST['confirmacion'] : '';

    // Condición para verificar que todos los campos contengan información
    if ($nombre === '' || $apellido === '' || $telefono === '' || $usuario === '' || $clave === '' || $confirmacion === '') {
        $errores[] = t('registro.vacios');
    } else {
        if (mb_strlen($nombre) > 50 || mb_strlen($apellido) > 50) {
            $errores[] = t('registro.error_nombre');
        }
        if (!preg_match('/^\d{7,10}$/', $telefono)) {
            $errores[] = t('registro.error_telefono');
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $usuario)) {
            $errores[] = t('registro.error_usuario');
        }
        if (mb_strlen($clave) < 4 || strlen($clave) > 72) {
            $errores[] = t('registro.error_clave');
        } elseif ($clave !== $confirmacion) {
            $errores[] = t('registro.error_confirmacion');
        }
    }

    if (!$errores) {
        $con = conectar_bd();

        // La contraseña no se guarda como se escribió: password_hash la cifra
        // y al iniciar sesión password_verify la compara
        $clave_cifrada = password_hash($clave, PASSWORD_DEFAULT);
        $fecha = date('Y-m-d H:i:s');

        // Query para insertar los valores en la tabla usuarios. Cada ? se reemplaza por un dato
        // del formulario de forma segura (consulta preparada), así nadie puede cambiar el SQL.
        $sql = 'INSERT INTO usuarios (nombre, apellido, telefono, usuario, clave, creado_en) VALUES (?, ?, ?, ?, ?, ?)';
        $consulta = mysqli_prepare($con, $sql);
        if (!$consulta) {
            error_bd('No se pudo preparar el registro: ' . mysqli_error($con));
        }
        mysqli_stmt_bind_param($consulta, 'ssssss', $nombre, $apellido, $telefono, $usuario, $clave_cifrada, $fecha);
        $guardado = mysqli_stmt_execute($consulta);
        $codigo_error = mysqli_stmt_errno($consulta);
        $detalle_error = mysqli_stmt_error($consulta);

        // Liberar recursos y cerrar la conexión
        mysqli_stmt_close($consulta);
        mysqli_close($con);

        if ($guardado) {
            // Guardado correctamente: se pasa al login con el usuario nuevo ya escrito
            header('Location: login.php?nuevo=' . urlencode($usuario));
            exit;
        }

        // 1062: ya existe una cuenta con ese usuario (la columna usuario es única)
        if ($codigo_error === 1062) {
            $errores[] = t('registro.repetido', htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8'));
        } else {
            error_log('Pokémon Lab, no se pudo guardar la cuenta: ' . $detalle_error);
            $errores[] = t('registro.error_guardar');
        }
    }
}

$con_sesion = !empty($_SESSION['usuario']);

function valor($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="<?= $idioma ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('registro.titulo') ?></title>
    <link rel="stylesheet" href="../css/styles.css">
    <?php colores_sesion(); ?>
</head>
<body class="session-page">
    <a class="skip-link" href="#contenido"><?= t('comun.saltar') ?></a>

    <?php menu('vistas/registro.php'); ?>

    <header class="page-header">
        <p class="eyebrow"><?= t('registro.eyebrow') ?></p>
        <h1><?= t('registro.h1') ?></h1>
        <p class="lead"><?= t('registro.lead') ?></p>
    </header>

    <main id="contenido" class="session-layout">
        <section class="panel session-panel">
            <?php if ($con_sesion): ?>
                <p class="session-message is-success" role="status"><?= t('login.activa', valor($_SESSION['usuario'])) ?> <?= t('registro.cerrar_para_crear') ?></p>
                <div class="form-actions">
                    <a class="btn btn-secondary" href="php/logout.php"><?= t('nav.salir', valor($_SESSION['usuario'])) ?></a>
                    <a class="btn btn-primary" href="usuarios.php"><?= t('registro.ver_usuarios') ?></a>
                </div>
            <?php else: ?>
                <?php if (count($errores) === 1): ?>
                    <p class="session-message is-error" role="alert"><?= $errores[0] ?></p>
                <?php elseif ($errores): ?>
                    <div class="session-message is-error" role="alert">
                        <p><?= t('registro.revisa') ?></p>
                        <ul>
                            <?php foreach ($errores as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form class="session-form" name="formulario" method="post" action="registro.php">
                    <div class="field-grid">
                        <div class="field">
                            <label for="nombre"><?= t('registro.nombre') ?></label>
                            <input type="text" id="nombre" name="nombre" maxlength="50" autocomplete="given-name" value="<?= valor($nombre) ?>">
                        </div>
                        <div class="field">
                            <label for="apellido"><?= t('registro.apellido') ?></label>
                            <input type="text" id="apellido" name="apellido" maxlength="50" autocomplete="family-name" value="<?= valor($apellido) ?>">
                        </div>
                        <div class="field">
                            <label for="telefono"><?= t('registro.telefono') ?></label>
                            <input type="tel" id="telefono" name="telefono" maxlength="12" inputmode="tel" autocomplete="tel-national" aria-describedby="telefono-ayuda" value="<?= valor($telefono) ?>">
                            <small class="field-help" id="telefono-ayuda"><?= t('registro.telefono_ayuda') ?></small>
                        </div>
                        <div class="field">
                            <label for="usuario"><?= t('registro.usuario') ?></label>
                            <input type="text" id="usuario" name="usuario" maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false" aria-describedby="usuario-ayuda" value="<?= valor($usuario) ?>">
                            <small class="field-help" id="usuario-ayuda"><?= t('registro.usuario_ayuda') ?></small>
                        </div>
                        <div class="field">
                            <label for="clave"><?= t('registro.clave') ?></label>
                            <input type="password" id="clave" name="clave" autocomplete="new-password" aria-describedby="clave-ayuda">
                            <small class="field-help" id="clave-ayuda"><?= t('registro.clave_ayuda') ?></small>
                        </div>
                        <div class="field">
                            <label for="confirmacion"><?= t('registro.confirmacion') ?></label>
                            <input type="password" id="confirmacion" name="confirmacion" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" name="botonGuardar" value="Guardar"><?= t('registro.guardar') ?></button>
                    </div>
                </form>
                <p class="session-links"><?= t('registro.ya_tienes') ?> <a href="login.php"><?= t('nav.login') ?></a></p>
            <?php endif; ?>
        </section>

        <aside class="adventure-note">
            <h2><?= t('registro.nota_titulo') ?></h2>
            <p><?= t('registro.nota_texto') ?></p>
            <p><?= t('registro.nota_prueba') ?></p>
        </aside>
    </main>

    <?php pie(t('registro.pie')); ?>
</body>
</html>
