<?php
// Cambia el idioma: lo guarda en la sesión y, si hay usuario, en usuario.idioma
require_once __DIR__ . '/../includes/funciones.php';

solo_post();

$idioma = $_POST['idioma'] ?? '';
if (in_array($idioma, IDIOMAS, true)) {
    $_SESSION['idioma'] = $idioma;
    if (!empty($_SESSION['id_usuario'])) {
        ejecutar('UPDATE usuario SET idioma = ? WHERE id_usuario = ?', [$idioma, (int) $_SESSION['id_usuario']]);
    }
}

redirigir(ruta_volver('index.php'));
