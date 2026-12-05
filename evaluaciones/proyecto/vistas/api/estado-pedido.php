<?php
// RF-24: estado en vivo de un pedido propio del cliente (JSON para el refresco cada 10 s)
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CLIENTE]);
require __DIR__ . '/../php/pedidos.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$estado = estado_pedido_cliente((int) ($_GET['id'] ?? 0), id_usuario_actual());
if (!$estado) {
    http_response_code(404);
    echo json_encode(['error' => t('pedidos.no_existe')], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode($estado, JSON_UNESCAPED_UNICODE);
