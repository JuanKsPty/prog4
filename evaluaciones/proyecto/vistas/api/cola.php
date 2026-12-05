<?php
// RF-13: pedidos Recibido y En preparación, del más antiguo al más nuevo (JSON para el refresco cada 10 s)
require __DIR__ . '/../php/auth.php';
requiere_rol([ROL_CAJERO, ROL_BARISTA, ROL_DUENO]);
require __DIR__ . '/../php/pedidos.php';

function datos_cola(): array
{
    $pedidos = consultar(
        "SELECT id_pedido, origen, nombre_cliente, tipo_entrega, datos_carro, estado,
                TIMESTAMPDIFF(MINUTE, creado_en, NOW()) AS minutos
         FROM pedido
         WHERE estado IN ('recibido', 'en_preparacion')
         ORDER BY creado_en, id_pedido"
    );
    $lineas = lineas_de_pedidos(array_column($pedidos, 'id_pedido'));
    $resultado = [];
    foreach ($pedidos as $p) {
        $preparar = [];
        $reventa = 0;
        foreach ($lineas[(int) $p['id_pedido']] ?? [] as $l) {
            // La repostería no pasa por la barra: se entrega en caja
            if (!(int) $l['requiere_preparacion']) {
                $reventa += (int) $l['cantidad'];
                continue;
            }
            $preparar[] = [
                'cantidad' => (int) $l['cantidad'],
                'producto' => $l['nombre'],
                'opciones' => texto_opciones($l),
                'nota' => (string) $l['nota'],
                'canje' => (bool) $l['es_canje'],
            ];
        }
        $resultado[] = [
            'id' => (int) $p['id_pedido'],
            'cliente' => nombre_visible_pedido($p),
            'origen' => $p['origen'],
            'carro' => $p['tipo_entrega'] === 'carro' ? (string) $p['datos_carro'] : '',
            'estado' => $p['estado'],
            'estado_texto' => t('estado.' . $p['estado']),
            'minutos' => max(0, (int) $p['minutos']),
            'lineas' => $preparar,
            'reventa' => $reventa,
        ];
    }
    $listos = (int) consultar_uno("SELECT COUNT(*) AS n FROM pedido WHERE estado = 'listo'")['n'];
    return ['hora' => date('H:i:s'), 'pedidos' => $resultado, 'listos' => $listos];
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(datos_cola(), JSON_UNESCAPED_UNICODE);
