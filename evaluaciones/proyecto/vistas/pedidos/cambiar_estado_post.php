<?php
// CU-15 y CU-16 Cambiar estado del pedido (solo POST) con sp_cambiar_estado_pedido,
// que valida la transición, guarda quién y cuándo, y da los puntos al entregar
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CAJERO, ROL_BARISTA, ROL_DUENO]);
require __DIR__ . '/../php/pedidos.php';
solo_post();

// Quién puede llevar un pedido a cada estado (cancelar va por cancelar.php)
$permisos = [
    'en_preparacion' => [ROL_BARISTA, ROL_DUENO],
    'listo' => [ROL_BARISTA, ROL_DUENO],
    'entregado' => [ROL_CAJERO, ROL_BARISTA, ROL_DUENO],
];

$id = (int) ($_POST['id_pedido'] ?? 0);
$nuevo = (string) ($_POST['estado'] ?? '');
$volver = ruta_volver('vistas/pedidos/index.php');

if (!isset($permisos[$nuevo]) || !tiene_rol($permisos[$nuevo])) {
    flash('error', t('error.sin_permiso'));
    redirigir($volver);
}

try {
    cambiar_estado_pedido($id, $nuevo, id_usuario_actual());
    flash('exito', t('pedidos.estado_cambiado', ['numero' => $id, 'estado' => t('estado.' . $nuevo)]));
} catch (mysqli_sql_exception $e) {
    flash('error', mensaje_error_bd($e));
}
redirigir($volver);
