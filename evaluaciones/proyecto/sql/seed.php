<?php
// Crea la cuenta admin (Dueño) y los usuarios de prueba con password_hash.
// Uso, desde la carpeta del proyecto y después de cargar cafeteria.sql y catalogo.sql:
//   php sql/seed.php          usuarios de prueba
//   php sql/seed.php --demo   además, 30 días de ventas de ejemplo para el Panel
// Se puede correr varias veces: no repite usuarios que ya existen.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo desde la línea de comandos.');
}

require __DIR__ . '/../vistas/php/pedidos.php';

$usuarios = [
    ['admin', 'adminX1473', ROL_DUENO, 'Admin', 'Bajareque', 'admin@bajareque.test', '6000-0000'],
    ['encargado', 'encargadoX1473', ROL_ENCARGADO, 'Elena', 'Ríos', 'encargado@bajareque.test', '6000-0001'],
    ['cajero', 'cajeroX1473', ROL_CAJERO, 'Carlos', 'Pérez', 'cajero@bajareque.test', '6000-0002'],
    ['barista', 'baristaX1473', ROL_BARISTA, 'Beatriz', 'Gómez', 'barista@bajareque.test', '6000-0003'],
    ['cliente', 'clienteX1473', ROL_CLIENTE, 'Camila', 'Navarro', 'cliente@bajareque.test', '6000-0004'],
];

$ids = [];
foreach ($usuarios as [$username, $clave, $rol, $nombre, $apellido, $email, $telefono]) {
    $existe = consultar_uno('SELECT id_usuario FROM usuario WHERE username = ?', [$username]);
    if ($existe) {
        $ids[$username] = (int) $existe['id_usuario'];
        echo "· $username ya existe\n";
        continue;
    }
    ejecutar(
        'INSERT INTO usuario (id_rol, username, nombre, apellido, email, telefono, password_hash)
         VALUES ((SELECT id_rol FROM rol WHERE nombre = ?), ?, ?, ?, ?, ?, ?)',
        [$rol, $username, $nombre, $apellido, $email, $telefono, password_hash($clave, PASSWORD_DEFAULT)]
    );
    $ids[$username] = (int) db()->insert_id;
    echo "+ $username / $clave ($rol)\n";
}

if (!in_array('--demo', $argv, true)) {
    exit(0);
}

// ---------------------------------------------------------------- Ventas de ejemplo

if (consultar_uno('SELECT COUNT(*) AS n FROM pedido')['n'] > 0) {
    echo "· Ya hay pedidos; no se generan ventas de ejemplo\n";
    exit(0);
}

mt_srand(1473);

// Una clienta de ejemplo hace los pedidos de app más viejos; la cuenta
// "cliente" solo los de los últimos días, para que tenga pocos puntos
if (!consultar_uno('SELECT id_usuario FROM usuario WHERE username = ?', ['maria'])) {
    ejecutar(
        'INSERT INTO usuario (id_rol, username, nombre, apellido, email, telefono, password_hash)
         VALUES ((SELECT id_rol FROM rol WHERE nombre = ?), ?, ?, ?, ?, ?, ?)',
        [ROL_CLIENTE, 'maria', 'María', 'Castillo', 'maria@bajareque.test', '6000-0005', password_hash('mariaX1473', PASSWORD_DEFAULT)]
    );
    echo "+ maria / mariaX1473 (Cliente)\n";
}
$ids['maria'] = (int) consultar_uno('SELECT id_usuario FROM usuario WHERE username = ?', ['maria'])['id_usuario'];
$catalogo = catalogo();
$productos = array_values($catalogo['productos']);

// Entrada de inventario inicial hace 30 días, para que el stock alcance
$hace30 = date('Y-m-d 07:30:00', strtotime('-30 days'));
foreach (consultar('SELECT id_insumo, stock_actual FROM insumo') as $insumo) {
    ejecutar(
        "INSERT INTO movimiento_inventario (id_insumo, id_usuario, tipo, cantidad, nota, fecha)
         VALUES (?, ?, 'entrada', ?, 'Compra inicial', ?)",
        [(int) $insumo['id_insumo'], $ids['encargado'], (float) $insumo['stock_actual'], $hace30]
    );
    ejecutar('UPDATE insumo SET stock_actual = stock_actual * 2 WHERE id_insumo = ?', [(int) $insumo['id_insumo']]);
}

function linea_al_azar(array $producto, array $grupos): array
{
    $opciones = [];
    foreach ($producto['grupos'] as $id_grupo) {
        $grupo = $grupos[$id_grupo];
        if (!$grupo['opciones']) {
            continue;
        }
        if ($grupo['obligatorio']) {
            // Leche: entera la mayoría de las veces
            $i = mt_rand(1, 10) <= 6 ? 0 : mt_rand(0, count($grupo['opciones']) - 1);
            $opciones[] = (int) $grupo['opciones'][$i]['id_opcion'];
        } elseif (mt_rand(1, 10) <= 3) {
            $opciones[] = (int) $grupo['opciones'][mt_rand(0, count($grupo['opciones']) - 1)]['id_opcion'];
        }
    }
    $notas = ['', '', '', '', 'Poco hielo', 'Extra caliente', 'Sin azúcar'];
    return [
        'id_producto' => (int) $producto['id_producto'],
        'cantidad' => mt_rand(1, 10) <= 8 ? 1 : 2,
        'opciones' => $opciones,
        'nota' => $notas[mt_rand(0, count($notas) - 1)],
    ];
}

$nombres = ['Ana', 'Luis', 'Sofía', 'Diego', 'Valeria', 'José', 'María', 'Andrés', 'Lucía', 'Pedro', 'Isabel', 'Raúl'];
$colores = ['Blanco', 'Gris', 'Rojo', 'Negro', 'Azul'];
$creados = 0;

for ($dia = 29; $dia >= 0; $dia--) {
    $pedidos_dia = mt_rand(2, 5);
    for ($n = 0; $n < $pedidos_dia; $n++) {
        $lineas = [];
        $cuantas = mt_rand(1, 3);
        for ($k = 0; $k < $cuantas; $k++) {
            $lineas[] = linea_al_azar($productos[mt_rand(0, count($productos) - 1)], $catalogo['grupos']);
        }
        $app = mt_rand(1, 10) <= 4;
        $carro = $app && mt_rand(1, 10) <= 3;
        $cajero = mt_rand(1, 10) <= 8 ? $ids['cajero'] : $ids['admin'];
        $cliente = $dia <= 4 ? 'cliente' : 'maria';
        $datos = [
            'origen' => $app ? 'app' : 'caja',
            'id_cajero' => $app ? null : $cajero,
            'id_cliente' => $app ? $ids[$cliente] : null,
            'nombre_cliente' => $app ? ($cliente === 'cliente' ? 'Camila N.' : 'María C.') : $nombres[mt_rand(0, count($nombres) - 1)],
            'tipo_entrega' => $carro ? 'carro' : 'mostrador',
            'datos_carro' => $carro ? armar_datos_carro('AB' . mt_rand(1000, 9999), $colores[mt_rand(0, 4)]) : null,
            'metodo_pago' => $app ? METODOS_APP[mt_rand(0, 1)] : METODOS_CAJA[mt_rand(0, 2)],
            'id_usuario' => $app ? $ids[$cliente] : $cajero,
        ];
        $id = crear_pedido($datos, preparar_lineas($lineas, false));

        // Hora del pedido entre las 7:00 y las 18:00
        $hora = strtotime(date('Y-m-d', strtotime("-$dia days")) . ' 07:00:00') + mt_rand(0, 11 * 3600);
        if ($dia === 0) {
            $hora = min($hora, time() - mt_rand(2, 40) * 60);
        }
        $estado = consultar_uno('SELECT estado FROM pedido WHERE id_pedido = ?', [$id])['estado'];
        $ultimo = $dia === 0 && $n >= $pedidos_dia - 2;
        if (!$ultimo) {
            if (mt_rand(1, 20) === 1 && $estado === 'recibido') {
                cambiar_estado_pedido($id, 'cancelado', $cajero);
            } else {
                $camino = $estado === 'recibido' ? ['en_preparacion', 'listo', 'entregado'] : ['entregado'];
                foreach ($camino as $paso) {
                    cambiar_estado_pedido($id, $paso, $paso === 'entregado' ? $cajero : $ids['barista']);
                }
            }
        }
        $fecha = date('Y-m-d H:i:s', $hora);
        ejecutar('UPDATE pedido SET creado_en = ? WHERE id_pedido = ?', [$fecha, $id]);
        foreach (consultar('SELECT id_historial FROM historial_estado WHERE id_pedido = ? ORDER BY id_historial', [$id]) as $i => $h) {
            ejecutar('UPDATE historial_estado SET fecha = ? WHERE id_historial = ?', [date('Y-m-d H:i:s', $hora + $i * 240), (int) $h['id_historial']]);
        }
        ejecutar('UPDATE movimiento_inventario SET fecha = ? WHERE id_pedido = ?', [$fecha, $id]);
        ejecutar('UPDATE movimiento_puntos SET fecha = ? WHERE id_pedido = ?', [$fecha, $id]);
        $creados++;
    }
}
echo "+ $creados pedidos de ejemplo en los últimos 30 días\n";
