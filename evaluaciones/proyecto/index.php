<?php
// Redirige a la pantalla de inicio según el rol, o al login si no hay sesión
require_once __DIR__ . '/includes/funciones.php';

if (empty($_SESSION['id_usuario'])) {
    redirigir('login.php');
}
require __DIR__ . '/includes/auth.php';

redirigir(inicio_por_rol(usuario_actual()['rol']));
