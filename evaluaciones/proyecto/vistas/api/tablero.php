<?php
// Tablero de Pedidos en JSON para el refresco cada 10 s (datos_tablero() en vistas/php/pedidos.php)
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CAJERO, ROL_BARISTA, ROL_DUENO]);
require __DIR__ . '/../php/pedidos.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(datos_tablero(), JSON_UNESCAPED_UNICODE);
