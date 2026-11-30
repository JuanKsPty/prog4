<?php
// Conexión a MySQL con las funciones de mysqli (mysqli_connect, mysqli_query...), como en la guía.
// La base de datos, la tabla usuarios y el usuario de prueba se crean solos la primera vez,
// así el sitio funciona sin tener que entrar antes a phpMyAdmin.
// Se incluye después de sitio.php, en las páginas que usan la base de datos.

// Los errores se revisan a mano con el valor que devuelve cada función (como el "or die" de la guía)
mysqli_report(MYSQLI_REPORT_OFF);

// Contraseña del usuario de prueba "test" (la contraseña es "test"), ya cifrada con password_hash
const CLAVE_PRUEBA_CIFRADA = '$2y$12$4hrZbCFF/.O0iWoMBTSiJ.5G/XS3hYkvHDD25zYjaYTwpWSlR7Y0S';

function conectar_bd() {
    // Conexión con el servidor de MySQL
    $con = @mysqli_connect(BD_SERVIDOR, BD_USUARIO, BD_CLAVE, '', BD_PUERTO);
    if (!$con) {
        error_bd('No se pudo conectar con MySQL: ' . mysqli_connect_error());
    }
    mysqli_set_charset($con, 'utf8mb4');

    // Se elige la base de datos; si todavía no existe (pasa en XAMPP la primera vez), se crea
    if (!mysqli_select_db($con, BD_NOMBRE)) {
        $base = str_replace('`', '', BD_NOMBRE);
        mysqli_query($con, "CREATE DATABASE IF NOT EXISTS `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        if (!mysqli_select_db($con, BD_NOMBRE)) {
            error_bd('No se pudo abrir la base de datos ' . BD_NOMBRE . ': ' . mysqli_error($con));
        }
    }

    crear_tabla_usuarios($con);
    return $con;
}

// Tabla usuarios: los campos de la guía (Nombre, Apellido y Teléfono) más el usuario y la contraseña
// para iniciar sesión. El usuario es único: no puede haber dos cuentas con el mismo.
function crear_tabla_usuarios($con) {
    $sql = "CREATE TABLE IF NOT EXISTS usuarios (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        nombre VARCHAR(50) NOT NULL,
        apellido VARCHAR(50) NOT NULL,
        telefono VARCHAR(10) NOT NULL,
        usuario VARCHAR(30) NOT NULL,
        clave VARCHAR(255) NOT NULL,
        creado_en DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY usuario_unico (usuario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!mysqli_query($con, $sql)) {
        error_bd('No se pudo crear la tabla usuarios: ' . mysqli_error($con));
    }

    // Usuario de prueba test / test. INSERT IGNORE no hace nada si ya existe.
    $sql = "INSERT IGNORE INTO usuarios (nombre, apellido, telefono, usuario, clave, creado_en)
            VALUES ('Ash', 'Ketchum', '60000000', 'test', '" . CLAVE_PRUEBA_CIFRADA . "', '" . date('Y-m-d H:i:s') . "')";
    mysqli_query($con, $sql);
}

// Página que se muestra cuando MySQL no responde. El detalle técnico va al registro de errores
// del servidor, no a la pantalla del visitante.
function error_bd($detalle) {
    global $idioma, $raiz;

    error_log('Pokémon Lab, base de datos: ' . $detalle);
    http_response_code(503);
    ?>
<!DOCTYPE html>
<html lang="<?= $idioma ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('bd.titulo') ?></title>
    <link rel="stylesheet" href="<?= $raiz ?>css/styles.css">
    <?php colores_sesion(); ?>
</head>
<body class="session-page">
    <a class="skip-link" href="#contenido"><?= t('comun.saltar') ?></a>

    <?php menu(''); ?>

    <header class="page-header">
        <p class="eyebrow"><?= t('bd.eyebrow') ?></p>
        <h1><?= t('bd.h1') ?></h1>
        <p class="lead"><?= t('bd.lead') ?></p>
    </header>

    <main id="contenido" class="session-layout">
        <section class="panel session-panel">
            <p class="session-message is-error" role="alert"><?= t('bd.texto') ?></p>
            <div class="form-actions">
                <a class="btn btn-primary" href="<?= $raiz ?>index.php"><?= t('bd.volver') ?></a>
            </div>
        </section>
    </main>

    <?php pie(t('bd.pie')); ?>
</body>
</html>
    <?php
    exit;
}
