<?php
// CU-02 Cerrar sesión (solo POST)
require_once __DIR__ . '/includes/funciones.php';

solo_post();
cerrar_sesion();
flash('exito', t('login.salida'));
redirigir('login.php');
