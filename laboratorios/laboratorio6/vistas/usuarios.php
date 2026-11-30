<?php
require __DIR__ . '/php/sitio.php';
require __DIR__ . '/php/bd.php';

$con_sesion = !empty($_SESSION['usuario']);

// La consulta solo se hace si hay una sesión iniciada: esta página es restringida
if ($con_sesion) {
    $con = conectar_bd();

    // Crear la consulta SQL (la contraseña nunca se consulta)
    $sql = 'SELECT nombre, apellido, telefono, usuario, creado_en FROM usuarios ORDER BY creado_en, id';

    // Ejecutar la consulta
    $resultado = mysqli_query($con, $sql);
    if (!$resultado) {
        error_log('Pokémon Lab, error en la consulta de usuarios: ' . mysqli_error($con));
    }
}

function valor($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

// 8 dígitos se muestran como 6123-4567; los demás, tal como se guardaron
function telefono($numero) {
    return strlen($numero) === 8 ? substr($numero, 0, 4) . '-' . substr($numero, 4) : $numero;
}
?>
<!DOCTYPE html>
<html lang="<?= $idioma ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('usuarios.titulo') ?></title>
    <link rel="stylesheet" href="../css/styles.css">
    <?php colores_sesion(); ?>
</head>
<body class="session-page">
    <a class="skip-link" href="#contenido"><?= t('comun.saltar') ?></a>

    <?php menu('vistas/usuarios.php'); ?>

    <header class="page-header">
        <p class="eyebrow"><?= t('usuarios.eyebrow') ?></p>
        <h1><?= t('usuarios.h1') ?></h1>
        <p class="lead"><?= t('usuarios.lead') ?></p>
    </header>

    <main id="contenido" class="session-layout">
        <?php if (!$con_sesion): ?>
            <section class="panel session-panel">
                <p class="session-message is-error"><strong><?= t('usuarios.restringida_titulo') ?></strong><br><?= t('usuarios.restringida_texto') ?></p>
                <div class="form-actions">
                    <a class="btn btn-secondary" href="registro.php"><?= t('nav.registro') ?></a>
                    <a class="btn btn-primary" href="login.php"><?= t('nav.login') ?></a>
                </div>
            </section>
        <?php else: ?>
            <section class="panel session-panel">
                <?php
                // Verificar si existen registros en la consulta
                if ($resultado && mysqli_num_rows($resultado) > 0) {
                ?>
                    <p class="users-total"><?= t('usuarios.total', mysqli_num_rows($resultado)) ?></p>
                    <div class="table-scroll">
                        <table class="dex-table users-table">
                            <caption class="sr-only"><?= t('usuarios.caption') ?></caption>
                            <thead>
                                <tr>
                                    <th scope="col"><?= t('usuarios.col_nombre') ?></th>
                                    <th scope="col"><?= t('usuarios.col_apellido') ?></th>
                                    <th scope="col"><?= t('usuarios.col_telefono') ?></th>
                                    <th scope="col"><?= t('usuarios.col_usuario') ?></th>
                                    <th scope="col"><?= t('usuarios.col_fecha') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Recorrer los registros obtenidos
                                while ($fila = mysqli_fetch_assoc($resultado)) {
                                    $es_mio = strcasecmp($fila['usuario'], $_SESSION['usuario']) === 0;
                                ?>
                                    <tr<?= $es_mio ? ' class="is-me"' : '' ?>>
                                        <td><?= valor($fila['nombre']) ?></td>
                                        <td><?= valor($fila['apellido']) ?></td>
                                        <td class="users-phone"><?= valor(telefono($fila['telefono'])) ?></td>
                                        <td>
                                            <?= valor($fila['usuario']) ?>
                                            <?php if ($es_mio): ?><span class="user-tag"><?= t('usuarios.tu') ?></span><?php endif; ?>
                                        </td>
                                        <td><?= fecha(strtotime($fila['creado_en'])) ?></td>
                                    </tr>
                                <?php
                                } // cierre de la estructura repetitiva
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php
                } elseif ($resultado) {
                ?>
                    <p><?= t('usuarios.vacia') ?></p>
                <?php
                } else {
                ?>
                    <p class="session-message is-error" role="alert"><?= t('usuarios.error') ?></p>
                <?php
                }
                ?>
            </section>

            <aside class="adventure-note">
                <h2><?= t('usuarios.consulta_titulo') ?></h2>
                <p><?= t('usuarios.consulta_texto') ?></p>
                <pre class="sql-snippet"><code><?= valor($sql) ?></code></pre>
            </aside>
        <?php endif; ?>
    </main>

    <?php pie(t('usuarios.pie')); ?>
</body>
</html>
<?php
// Liberar recursos y cerrar la conexión con la base de datos
if ($con_sesion) {
    if ($resultado) {
        mysqli_free_result($resultado);
    }
    mysqli_close($con);
}
