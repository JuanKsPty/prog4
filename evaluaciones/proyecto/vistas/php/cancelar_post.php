<?php
// CU-13 Cancelar pedido (solo POST, solo en Recibido). sp_cambiar_estado_pedido
// rechaza otros estados y repone el inventario y los puntos canjeados.
require __DIR__ . '/auth.php';
requiere_rol([ROL_CAJERO, ROL_DUENO, ROL_CLIENTE]);
require __DIR__ . '/pedidos.php';
solo_post();

$id = (int) ($_POST['id_pedido'] ?? 0);
$volver = ruta_volver(tiene_rol([ROL_CLIENTE]) ? 'vistas/mis-pedidos.php' : 'vistas/pedidos.php');
$pedido = consultar_uno('SELECT id_pedido, id_cliente, estado FROM pedido WHERE id_pedido = ?', [$id]);

// El cliente solo cancela sus propios pedidos
if (!$pedido || (tiene_rol([ROL_CLIENTE]) && (int) $pedido['id_cliente'] !== id_usuario_actual())) {
    flash('error', t('pedidos.no_existe'));
    redirigir($volver);
}

try {
    cambiar_estado_pedido($id, 'cancelado', id_usuario_actual());
    flash('exito', t('pedidos.cancelado', ['numero' => $id]));
} catch (mysqli_sql_exception $e) {
    flash('error', str_contains($e->getMessage(), 'Transición') ? t('pedidos.error_cancelar') : mensaje_error_bd($e));
}
redirigir($volver);
