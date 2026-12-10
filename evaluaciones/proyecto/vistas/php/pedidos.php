<?php
// Lógica de pedidos compartida por Nueva venta, la app del cliente y el seed.
// La lógica de inventario, estados y puntos vive en los procedimientos
// almacenados; aquí solo se arman las líneas y se llama a cada uno.

require_once __DIR__ . '/funciones.php';

// Error de validación con un mensaje ya traducido para la pantalla
class PedidoInvalido extends RuntimeException
{
}

const ESTADOS_PEDIDO = ['recibido', 'en_preparacion', 'listo', 'entregado', 'cancelado'];
const METODOS_CAJA = ['efectivo', 'tarjeta', 'yappy'];
const METODOS_APP = ['tarjeta', 'yappy'];

// Catálogo activo: categorías, productos con sus grupos y grupos con sus opciones
function catalogo(): array
{
    $categorias = consultar('SELECT id_categoria, nombre FROM categoria ORDER BY orden, nombre');
    $productos = [];
    foreach (consultar(
        'SELECT id_producto, id_categoria, nombre, descripcion, imagen, precio, requiere_preparacion, canjeable
         FROM producto WHERE activo = 1 ORDER BY id_categoria, id_producto'
    ) as $p) {
        $p['precio'] = (float) $p['precio'];
        $p['grupos'] = [];
        $productos[(int) $p['id_producto']] = $p;
    }
    $grupos = [];
    foreach (consultar('SELECT id_grupo, nombre, seleccion, obligatorio FROM grupo_opcion ORDER BY id_grupo') as $g) {
        $g['opciones'] = [];
        $grupos[(int) $g['id_grupo']] = $g;
    }
    foreach (consultar(
        'SELECT id_opcion, id_grupo, nombre, precio_extra, incluida_en_canje
         FROM opcion WHERE activo = 1 ORDER BY id_grupo, precio_extra, id_opcion'
    ) as $o) {
        $o['precio_extra'] = (float) $o['precio_extra'];
        $grupos[(int) $o['id_grupo']]['opciones'][] = $o;
    }
    foreach (consultar('SELECT id_producto, id_grupo FROM producto_grupo ORDER BY id_grupo') as $pg) {
        if (isset($productos[(int) $pg['id_producto']])) {
            $productos[(int) $pg['id_producto']]['grupos'][] = (int) $pg['id_grupo'];
        }
    }
    return ['categorias' => $categorias, 'productos' => $productos, 'grupos' => $grupos];
}

/**
 * Valida las líneas que llegan del formulario y les pone precio y costo del momento.
 * Cada línea: ['id_producto' => int, 'cantidad' => int, 'opciones' => [id...], 'nota' => string, 'canje' => bool]
 */
function preparar_lineas(array $lineas, bool $permitir_canje): array
{
    if (!$lineas) {
        throw new PedidoInvalido(t('pedido.error_vacio'));
    }
    $catalogo = catalogo();
    $costo_receta = [];
    foreach (consultar(
        'SELECT r.id_producto, SUM(r.cantidad * i.costo_unitario) AS costo
         FROM receta r JOIN insumo i USING (id_insumo) GROUP BY r.id_producto'
    ) as $fila) {
        $costo_receta[(int) $fila['id_producto']] = (float) $fila['costo'];
    }
    $opciones = [];
    foreach (consultar(
        'SELECT o.id_opcion, o.id_grupo, o.nombre, o.precio_extra, o.incluida_en_canje,
                COALESCE(o.cantidad_insumo * i.costo_unitario, 0) AS costo
         FROM opcion o LEFT JOIN insumo i ON i.id_insumo = o.id_insumo
         WHERE o.activo = 1'
    ) as $o) {
        $opciones[(int) $o['id_opcion']] = $o;
    }

    $resultado = [];
    $canjes = 0;
    foreach (array_values($lineas) as $linea) {
        $id_producto = (int) ($linea['id_producto'] ?? 0);
        $producto = $catalogo['productos'][$id_producto] ?? null;
        if (!$producto) {
            throw new PedidoInvalido(t('pedido.error_producto'));
        }
        $cantidad = (int) ($linea['cantidad'] ?? 1);
        if ($cantidad < 1 || $cantidad > 50) {
            throw new PedidoInvalido(t('pedido.error_cantidad'));
        }
        $canje = !empty($linea['canje']);
        if ($canje) {
            if (!$permitir_canje || !$producto['canjeable']) {
                throw new PedidoInvalido(t('pedido.error_no_canjeable', ['producto' => $producto['nombre']]));
            }
            if (++$canjes > 1) {
                throw new PedidoInvalido(t('pedido.error_un_canje'));
            }
            $cantidad = 1;
        }

        // Opciones: cada una debe pertenecer a un grupo del producto
        $por_grupo = [];
        foreach (array_filter(array_unique(array_map('intval', array_values((array) ($linea['opciones'] ?? []))))) as $id_opcion) {
            $opcion = $opciones[$id_opcion] ?? null;
            if (!$opcion || !in_array((int) $opcion['id_grupo'], $producto['grupos'], true)) {
                throw new PedidoInvalido(t('pedido.error_opcion', ['producto' => $producto['nombre']]));
            }
            $por_grupo[(int) $opcion['id_grupo']][] = $opcion;
        }
        foreach ($producto['grupos'] as $id_grupo) {
            $grupo = $catalogo['grupos'][$id_grupo];
            $elegidas = count($por_grupo[$id_grupo] ?? []);
            if ($grupo['obligatorio'] && $elegidas === 0 && $grupo['opciones']) {
                throw new PedidoInvalido(t('pedido.error_obligatorio', ['grupo' => $grupo['nombre'], 'producto' => $producto['nombre']]));
            }
            if ($grupo['seleccion'] === 'una' && $elegidas > 1) {
                throw new PedidoInvalido(t('pedido.error_una', ['grupo' => $grupo['nombre'], 'producto' => $producto['nombre']]));
            }
        }

        $lista = [];
        $extras = 0.0;
        foreach ($producto['grupos'] as $id_grupo) {
            foreach ($por_grupo[$id_grupo] ?? [] as $opcion) {
                // En un canje, las opciones incluidas van en 0; las demás se cobran
                $precio = $canje && $opcion['incluida_en_canje'] ? 0.0 : (float) $opcion['precio_extra'];
                $extras += $precio;
                $lista[] = [
                    'id_opcion' => (int) $opcion['id_opcion'],
                    'nombre' => $opcion['nombre'],
                    'precio_extra' => $precio,
                    'costo_extra' => round((float) $opcion['costo'], 4),
                ];
            }
        }
        $precio_unitario = $canje ? 0.0 : $producto['precio'];
        $resultado[] = [
            'id_producto' => $id_producto,
            'nombre' => $producto['nombre'],
            'cantidad' => $cantidad,
            'precio_unitario' => $precio_unitario,
            'costo_unitario' => round($costo_receta[$id_producto] ?? 0, 4),
            'es_canje' => $canje ? 1 : 0,
            'nota' => mb_substr(trim((string) ($linea['nota'] ?? '')), 0, 120),
            'opciones' => $lista,
            'requiere_preparacion' => (int) $producto['requiere_preparacion'],
            'subtotal' => round($cantidad * ($precio_unitario + $extras), 2),
        ];
    }
    return $resultado;
}

function total_lineas(array $lineas): float
{
    return round(array_sum(array_column($lineas, 'subtotal')), 2);
}

// RF-12: insumos que no alcanzan para el pedido (el cajero puede continuar)
function faltantes_stock(array $lineas): array
{
    $usa = [];
    $recetas = [];
    foreach (consultar('SELECT id_producto, id_insumo, cantidad FROM receta') as $r) {
        $recetas[(int) $r['id_producto']][] = $r;
    }
    $opciones = [];
    foreach (consultar('SELECT id_opcion, id_insumo, cantidad_insumo FROM opcion WHERE id_insumo IS NOT NULL') as $o) {
        $opciones[(int) $o['id_opcion']] = $o;
    }
    foreach ($lineas as $linea) {
        foreach ($recetas[$linea['id_producto']] ?? [] as $r) {
            $usa[(int) $r['id_insumo']] = ($usa[(int) $r['id_insumo']] ?? 0) + $r['cantidad'] * $linea['cantidad'];
        }
        foreach ($linea['opciones'] as $op) {
            if (isset($opciones[$op['id_opcion']])) {
                $o = $opciones[$op['id_opcion']];
                $usa[(int) $o['id_insumo']] = ($usa[(int) $o['id_insumo']] ?? 0) + $o['cantidad_insumo'] * $linea['cantidad'];
            }
        }
    }
    if (!$usa) {
        return [];
    }
    $faltantes = [];
    foreach (consultar('SELECT id_insumo, nombre, unidad, stock_actual FROM insumo') as $i) {
        $necesita = $usa[(int) $i['id_insumo']] ?? 0;
        if ($necesita > 0 && $necesita > (float) $i['stock_actual']) {
            $faltantes[] = [
                'nombre' => $i['nombre'],
                'unidad' => $i['unidad'],
                'stock' => (float) $i['stock_actual'],
                'usa' => $necesita,
            ];
        }
    }
    return $faltantes;
}

/**
 * Registra un pedido en una sola transacción (RNF-09): pedido, líneas, opciones,
 * canje de puntos, descuento de inventario y estado inicial.
 * $datos: origen, id_cajero, id_cliente, nombre_cliente, tipo_entrega, datos_carro, metodo_pago, id_usuario
 */
function crear_pedido(array $datos, array $lineas): int
{
    $db = db();
    // Un pedido solo de repostería nace Listo y no entra a la cola
    $requiere = array_sum(array_column($lineas, 'requiere_preparacion')) > 0;
    $estado = $requiere ? 'recibido' : 'listo';
    $hay_canje = array_sum(array_column($lineas, 'es_canje')) > 0;

    $db->begin_transaction();
    try {
        ejecutar(
            'INSERT INTO pedido (id_cajero, id_cliente, origen, nombre_cliente, tipo_entrega, datos_carro, estado, metodo_pago)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $datos['id_cajero'] ?? null,
                $datos['id_cliente'] ?? null,
                $datos['origen'],
                $datos['nombre_cliente'] ?? null,
                $datos['tipo_entrega'] ?? 'mostrador',
                $datos['datos_carro'] ?? null,
                $estado,
                $datos['metodo_pago'],
            ]
        );
        $id_pedido = (int) $db->insert_id;

        foreach ($lineas as $linea) {
            ejecutar(
                'INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, costo_unitario, es_canje, nota)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $id_pedido,
                    $linea['id_producto'],
                    $linea['cantidad'],
                    (float) $linea['precio_unitario'],
                    (float) $linea['costo_unitario'],
                    $linea['es_canje'],
                    $linea['nota'] !== '' ? $linea['nota'] : null,
                ]
            );
            $id_detalle = (int) $db->insert_id;
            foreach ($linea['opciones'] as $opcion) {
                ejecutar(
                    'INSERT INTO detalle_opcion (id_detalle, id_opcion, precio_extra, costo_extra) VALUES (?, ?, ?, ?)',
                    [$id_detalle, $opcion['id_opcion'], (float) $opcion['precio_extra'], (float) $opcion['costo_extra']]
                );
            }
        }

        if ($hay_canje) {
            // Falla con SIGNAL si el saldo no alcanza y todo se deshace
            consultar('CALL sp_registrar_canje(?, ?, ?)', [$id_pedido, (int) $datos['id_cliente'], PUNTOS_CANJE]);
        }
        consultar('CALL sp_descontar_inventario(?, ?)', [$id_pedido, $datos['id_usuario']]);
        ejecutar(
            'INSERT INTO historial_estado (id_pedido, estado, id_usuario) VALUES (?, ?, ?)',
            [$id_pedido, $estado, $datos['id_usuario']]
        );
        $db->commit();
        return $id_pedido;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

// Cambia el estado con sp_cambiar_estado_pedido, que valida la transición,
// guarda el historial, repone inventario y puntos al cancelar y da puntos al entregar
function cambiar_estado_pedido(int $id_pedido, string $nuevo, ?int $id_usuario): void
{
    $db = db();
    $db->begin_transaction();
    try {
        consultar('CALL sp_cambiar_estado_pedido(?, ?, ?)', [$id_pedido, $nuevo, $id_usuario]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

// Líneas de varios pedidos con sus opciones, agrupadas por id_pedido
function lineas_de_pedidos(array $ids): array
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $lineas = consultar(
        "SELECT d.id_detalle, d.id_pedido, d.cantidad, d.precio_unitario, d.costo_unitario, d.es_canje, d.nota,
                pr.nombre, pr.requiere_preparacion
         FROM detalle_pedido d JOIN producto pr ON pr.id_producto = d.id_producto
         WHERE d.id_pedido IN ($marcas) ORDER BY d.id_detalle",
        $ids
    );
    $opciones = [];
    if ($lineas) {
        $detalles = array_column($lineas, 'id_detalle');
        $marcas_d = implode(',', array_fill(0, count($detalles), '?'));
        foreach (consultar(
            "SELECT dop.id_detalle, o.nombre, dop.precio_extra, dop.costo_extra
             FROM detalle_opcion dop JOIN opcion o ON o.id_opcion = dop.id_opcion
             WHERE dop.id_detalle IN ($marcas_d) ORDER BY o.id_grupo, o.id_opcion",
            array_map('intval', $detalles)
        ) as $o) {
            $opciones[(int) $o['id_detalle']][] = $o;
        }
    }
    $por_pedido = [];
    foreach ($lineas as $l) {
        $l['opciones'] = $opciones[(int) $l['id_detalle']] ?? [];
        $extras = array_sum(array_column($l['opciones'], 'precio_extra'));
        $l['subtotal'] = round($l['cantidad'] * ($l['precio_unitario'] + $extras), 2);
        $por_pedido[(int) $l['id_pedido']][] = $l;
    }
    return $por_pedido;
}

/**
 * RF-13 Tablero de Pedidos: Recibido, En preparación y Listo, del más antiguo al más nuevo
 * (en Listo, los del carro primero). Lo pinta la página al cargar y vistas/api/tablero.php
 * lo devuelve en JSON para el refresco cada 10 s.
 */
function datos_tablero(): array
{
    $pedidos = consultar(
        "SELECT p.id_pedido, p.origen, p.nombre_cliente, p.tipo_entrega, p.datos_carro, p.estado, p.metodo_pago,
                TIMESTAMPDIFF(MINUTE, p.creado_en, NOW()) AS minutos, t.total
         FROM pedido p JOIN v_pedido_total t ON t.id_pedido = p.id_pedido
         WHERE p.estado IN ('recibido', 'en_preparacion', 'listo')
         ORDER BY p.estado = 'listo' AND p.tipo_entrega = 'carro' DESC, p.creado_en, p.id_pedido"
    );
    $lineas = lineas_de_pedidos(array_column($pedidos, 'id_pedido'));
    $resultado = [];
    foreach ($pedidos as $p) {
        $listo = $p['estado'] === 'listo';
        $mostrar = [];
        $reventa = 0;
        foreach ($lineas[(int) $p['id_pedido']] ?? [] as $l) {
            // En la barra, la repostería no se prepara: se entrega en caja junto con el pedido listo
            if (!$listo && !(int) $l['requiere_preparacion']) {
                $reventa += (int) $l['cantidad'];
                continue;
            }
            $mostrar[] = [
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
            'lineas' => $mostrar,
            'reventa' => $reventa,
            'total' => dinero($p['total']),
            'pago' => t('pago.' . $p['metodo_pago']),
        ];
    }
    return ['hora' => date('H:i:s'), 'pedidos' => $resultado];
}

// Texto corto de las opciones de una línea: "Mediano 12 oz, Avena"
function texto_opciones(array $linea): string
{
    return implode(', ', array_column($linea['opciones'], 'nombre'));
}

function armar_datos_carro(string $placa, string $color): string
{
    return mb_substr(mb_strtoupper($placa) . ' · ' . $color, 0, 60);
}

function nombre_visible_pedido(array $pedido): string
{
    return $pedido['nombre_cliente'] ?: t('pedido.sin_nombre');
}

// Paso del pedido en la línea de tiempo del cliente (0 = cancelado)
const PASOS_PEDIDO = ['recibido' => 1, 'en_preparacion' => 2, 'listo' => 3, 'entregado' => 4, 'cancelado' => 0];

// Estado de un pedido del cliente para Seguir pedido y vistas/api/estado-pedido.php
function estado_pedido_cliente(int $id_pedido, int $id_cliente): ?array
{
    $p = consultar_uno(
        'SELECT p.id_pedido, p.estado, p.tipo_entrega, p.datos_carro, t.total,
                (SELECT MAX(h.fecha) FROM historial_estado h WHERE h.id_pedido = p.id_pedido) AS actualizado_en
         FROM pedido p JOIN v_pedido_total t ON t.id_pedido = p.id_pedido
         WHERE p.id_pedido = ? AND p.id_cliente = ?',
        [$id_pedido, $id_cliente]
    );
    if (!$p) {
        return null;
    }
    $mensaje = $p['estado'] === 'listo'
        ? t($p['tipo_entrega'] === 'carro' ? 'seguir.mensaje_listo_carro' : 'seguir.mensaje_listo')
        : t('seguir.mensaje_' . $p['estado']);
    return [
        'id' => (int) $p['id_pedido'],
        'estado' => $p['estado'],
        'estado_texto' => t('estado.' . $p['estado']),
        'paso' => PASOS_PEDIDO[$p['estado']],
        'mensaje' => $mensaje,
        'actualizado' => fecha($p['actualizado_en']),
        'hora' => date('H:i:s'),
        'total' => dinero($p['total']),
    ];
}
