<?php
// Funciones compartidas: sesión, idioma, escape, dinero, CSRF y mensajes

require_once __DIR__ . '/db.php';

// Nombres de los roles tal como están en la tabla rol
const ROL_DUENO = 'Dueño';
const ROL_ENCARGADO = 'Encargado';
const ROL_CAJERO = 'Cajero';
const ROL_BARISTA = 'Barista';
const ROL_CLIENTE = 'Cliente';

// ---------------------------------------------------------------- Sesión

function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.gc_maxlifetime', (string) SESION_DURACION);
    ini_set('session.use_strict_mode', '1');
    session_name('bajareque');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => URL_BASE,
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function cerrar_sesion(): void
{
    $idioma = idioma_actual();
    $_SESSION = [];
    session_regenerate_id(true);
    // El visitante conserva el idioma que estaba usando
    $_SESSION['idioma'] = $idioma;
}

if (PHP_SAPI !== 'cli') {
    iniciar_sesion();
    set_exception_handler('mostrar_error_general');
}

// ---------------------------------------------------------------- Idioma

function idioma_actual(): string
{
    $idioma = $_SESSION['idioma'] ?? IDIOMA_DEFECTO;
    return in_array($idioma, IDIOMAS, true) ? $idioma : IDIOMA_DEFECTO;
}

function textos(string $idioma): array
{
    static $cache = [];
    if (!isset($cache[$idioma])) {
        $cache[$idioma] = require RAIZ . '/idiomas/' . $idioma . '.php';
    }
    return $cache[$idioma];
}

// Traduce una clave; {nombre} se reemplaza con $vars['nombre']
function t(string $clave, array $vars = []): string
{
    $texto = textos(idioma_actual())[$clave] ?? textos(IDIOMA_DEFECTO)[$clave] ?? $clave;
    foreach ($vars as $nombre => $valor) {
        $texto = str_replace('{' . $nombre . '}', (string) $valor, $texto);
    }
    return $texto;
}

// ---------------------------------------------------------------- Salida

function e(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// "1 punto" / "3 puntos": evita el "1 puntos"
function n_puntos(int $n): string
{
    return $n === 1 ? t('puntos.uno') : t('puntos.varios', ['n' => $n]);
}

function dinero(mixed $monto): string
{
    return 'B/. ' . number_format((float) $monto, 2, '.', ',');
}

function numero(mixed $valor, int $decimales = 0): string
{
    return number_format((float) $valor, $decimales, '.', ',');
}

// Cantidad de insumo sin ceros de más: 18.00 -> 18, 0.50 -> 0.5
function cantidad(mixed $valor): string
{
    $texto = number_format((float) $valor, 2, '.', ',');
    return rtrim(rtrim($texto, '0'), '.');
}

// La misma cantidad para el value de un <input type="number">: sin separador
// de miles, porque el campo no acepta "1,000" y se mostraría vacío
function cantidad_campo(mixed $valor): string
{
    $texto = number_format((float) $valor, 2, '.', '');
    return rtrim(rtrim($texto, '0'), '.');
}

function fecha(?string $valor, bool $con_hora = true): string
{
    if (!$valor) {
        return '—';
    }
    return date($con_hora ? 'd/m/Y H:i' : 'd/m/Y', strtotime($valor));
}

function url(string $ruta = ''): string
{
    return URL_BASE . ltrim($ruta, '/');
}

function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

// Ruta interna segura para volver después de un POST (nunca otro sitio)
function ruta_volver(string $defecto): string
{
    $volver = $_POST['volver'] ?? $_GET['volver'] ?? '';
    if (is_string($volver) && preg_match('#^[a-z0-9][a-z0-9/_.\-]*\.php(\?[a-z0-9_=&%+.\-]*)?$#i', $volver)
        && !str_contains($volver, '..')) {
        return $volver;
    }
    return $defecto;
}

function etiqueta_estado(string $estado): string
{
    return '<span class="estado estado-' . e($estado) . '">' . e(t('estado.' . $estado)) . '</span>';
}

function rol_clave(?string $rol): string
{
    return match ($rol) {
        ROL_DUENO => 'dueno',
        ROL_ENCARGADO => 'encargado',
        ROL_CAJERO => 'cajero',
        ROL_BARISTA => 'barista',
        ROL_CLIENTE => 'cliente',
        default => 'sin_rol',
    };
}

function nombre_rol(?string $rol): string
{
    return t('rol.' . rol_clave($rol));
}

// Pantalla de inicio de cada rol (CU-01, paso 4)
function inicio_por_rol(?string $rol): string
{
    return match ($rol) {
        ROL_CLIENTE => 'vistas/cliente/menu.php',
        ROL_CAJERO => 'vistas/caja/nueva-venta.php',
        ROL_BARISTA => 'vistas/pedidos/index.php',
        ROL_ENCARGADO => 'vistas/inventario/index.php',
        ROL_DUENO => 'vistas/panel/index.php',
        default => 'vistas/perfil/index.php',
    };
}

// Foto del producto o, si el archivo no existe, un SVG con su nombre
function imagen_producto(?string $archivo, string $nombre, string $clase = 'foto'): string
{
    $archivo = $archivo ? basename($archivo) : '';
    if ($archivo !== '' && is_file(RAIZ . '/assets/img/productos/' . $archivo)) {
        return '<img class="' . e($clase) . '" src="' . e(url('assets/img/productos/' . $archivo))
            . '" alt="' . e($nombre) . '" loading="lazy" width="400" height="400">';
    }
    // Reparte el nombre en líneas de unos 12 caracteres
    $lineas = [];
    $actual = '';
    foreach (preg_split('/\s+/', trim($nombre)) as $palabra) {
        if ($actual !== '' && mb_strlen($actual . ' ' . $palabra) > 12) {
            $lineas[] = $actual;
            $actual = $palabra;
        } else {
            $actual = trim($actual . ' ' . $palabra);
        }
    }
    $lineas[] = $actual;
    $inicio = 100 - (count($lineas) - 1) * 12;
    $texto = '';
    foreach ($lineas as $i => $linea) {
        $texto .= '<tspan x="100" y="' . ($inicio + $i * 24) . '">' . e($linea) . '</tspan>';
    }
    return '<svg class="' . e($clase) . ' foto-vacia" viewBox="0 0 200 200" role="img" aria-label="' . e($nombre) . '">'
        . '<rect width="200" height="200" fill="#F3EDE4"/>'
        . '<circle cx="100" cy="100" r="70" fill="none" stroke="#E6DDD2" stroke-width="2"/>'
        . '<text text-anchor="middle" dominant-baseline="middle" font-family="Nunito, sans-serif" font-size="20" font-weight="600" fill="#6B5E55">'
        . $texto . '</text></svg>';
}

// ---------------------------------------------------------------- Formularios

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Las acciones que cambian datos solo aceptan POST con el token de la sesión
function solo_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit(t('error.solo_post'));
    }
    verificar_csrf();
}

function verificar_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        flash('error', t('error.csrf'));
        $volver = $_SERVER['HTTP_REFERER'] ?? '';
        header('Location: ' . (str_contains($volver, (string) ($_SERVER['HTTP_HOST'] ?? '')) ? $volver : url()));
        exit;
    }
}

function es_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function texto_post(string $campo, int $max = 255): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? mb_substr(trim($valor), 0, $max) : '';
}

function decimal_post(string $campo): ?float
{
    $valor = str_replace(',', '.', trim((string) ($_POST[$campo] ?? '')));
    return is_numeric($valor) ? (float) $valor : null;
}

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flash_tomar(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

// ---------------------------------------------------------------- Base de datos

// Ejecuta una consulta preparada y devuelve todas las filas
function consultar(string $sql, array $params = []): array
{
    $stmt = ejecutar($sql, $params);
    $resultado = $stmt->get_result();
    $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    // Un CALL deja resultados pendientes que hay que vaciar
    while ($stmt->more_results() && $stmt->next_result()) {
        $extra = $stmt->get_result();
        if ($extra) {
            $extra->free();
        }
    }
    $stmt->close();
    return $filas;
}

function consultar_uno(string $sql, array $params = []): ?array
{
    return consultar($sql, $params)[0] ?? null;
}

function ejecutar(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $tipos = '';
        foreach ($params as $p) {
            $tipos .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $stmt->bind_param($tipos, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// Traduce los errores de los procedimientos almacenados (SIGNAL 45000)
function mensaje_error_bd(mysqli_sql_exception $e): string
{
    $mensaje = $e->getMessage();
    return match (true) {
        str_contains($mensaje, 'Transición de estado') => t('error.transicion'),
        str_contains($mensaje, 'Puntos insuficientes') => t('error.puntos_insuficientes'),
        str_contains($mensaje, 'no se puede eliminar') => t('error.usuario_protegido'),
        $e->getCode() === 1451 => t('error.en_uso'),
        $e->getCode() === 1062 => t('error.duplicado'),
        default => t('error.general'),
    };
}

function mostrar_error_general(Throwable $e): void
{
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Bajareque</title></head><body style="font-family:sans-serif;padding:2rem">'
        . '<h1>Bajareque</h1><p>' . e(t('error.general')) . '</p><p><a href="' . e(url()) . '">' . e(t('comun.volver_inicio')) . '</a></p></body></html>';
}

function saldo_puntos(int $id_cliente): int
{
    $fila = consultar_uno('SELECT saldo FROM v_saldo_puntos WHERE id_cliente = ?', [$id_cliente]);
    return (int) ($fila['saldo'] ?? 0);
}

// ---------------------------------------------------------------- Usuarios

// Lee y valida los datos de un usuario (registro, perfil y crear personal).
// Devuelve [datos, errores por campo].
function leer_datos_usuario(bool $con_username, bool $con_clave, ?int $id_actual = null): array
{
    $datos = [
        'nombre' => texto_post('nombre', 50),
        'apellido' => texto_post('apellido', 50),
        'email' => mb_strtolower(texto_post('email', 100)),
        'telefono' => texto_post('telefono', 15),
    ];
    $errores = [];
    foreach (['nombre', 'apellido', 'email'] as $campo) {
        if ($datos[$campo] === '') {
            $errores[$campo] = t('usuario.error_obligatorio');
        }
    }
    if (!isset($errores['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = t('usuario.error_email');
    }
    if ($datos['telefono'] !== '' && !preg_match('/^[0-9+\-\s]{7,15}$/', $datos['telefono'])) {
        $errores['telefono'] = t('usuario.error_telefono');
    }
    if (!isset($errores['email'])
        && consultar_uno('SELECT 1 FROM usuario WHERE email = ? AND id_usuario <> ?', [$datos['email'], $id_actual ?? 0])) {
        $errores['email'] = t('usuario.error_email_repetido');
    }
    if ($con_username) {
        $datos['username'] = texto_post('username', 30);
        if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $datos['username'])) {
            $errores['username'] = t('usuario.error_username');
        } elseif (consultar_uno('SELECT 1 FROM usuario WHERE username = ?', [$datos['username']])) {
            $errores['username'] = t('usuario.error_username_repetido');
        }
    }
    if ($con_clave) {
        $clave = (string) ($_POST['clave'] ?? '');
        $confirmar = (string) ($_POST['confirmar'] ?? '');
        if (mb_strlen($clave) < 8) {
            $errores['clave'] = t('usuario.error_clave');
        } elseif ($clave !== $confirmar) {
            $errores['confirmar'] = t('usuario.error_confirmar');
        }
        $datos['clave'] = $clave;
    }
    return [$datos, $errores];
}

// Campo de formulario con su etiqueta y su error
function campo_texto(string $nombre, string $etiqueta, string $valor, array $errores, string $tipo = 'text', array $extra = []): string
{
    $atributos = '';
    foreach ($extra as $k => $v) {
        $atributos .= $v === true ? ' ' . e($k) : ' ' . e($k) . '="' . e($v) . '"';
    }
    $error = $errores[$nombre] ?? '';
    $id = 'campo-' . $nombre;
    return '<div class="campo' . ($error ? ' campo-invalido' : '') . '">'
        . '<label for="' . e($id) . '">' . e($etiqueta) . '</label>'
        . '<input type="' . e($tipo) . '" id="' . e($id) . '" name="' . e($nombre) . '" value="' . e($valor) . '"' . $atributos
        . ($error ? ' aria-invalid="true" aria-describedby="' . e($id) . '-error"' : '') . '>'
        . ($error ? '<span class="error-campo" id="' . e($id) . '-error">' . e($error) . '</span>' : '')
        . '</div>';
}

// Migas de pan: dónde estoy y cómo subir un nivel. $pasos: [texto, ruta] y el último sin ruta
function migas(array $pasos): string
{
    $html = '<nav class="migas" aria-label="' . e(t('migas.aria')) . '"><ol>';
    foreach ($pasos as [$texto, $ruta]) {
        $html .= $ruta !== null
            ? '<li><a href="' . e(url($ruta)) . '">' . e($texto) . '</a></li>'
            : '<li aria-current="page">' . e($texto) . '</li>';
    }
    return $html . '</ol></nav>';
}

// Grupo de botones para elegir entre pocas opciones (2 a 5): todas a la vista, un toque
// $opciones: valor => texto
function selector_toque(string $nombre, string $etiqueta, array $opciones, string $actual, ?string $error = null): string
{
    $html = '<fieldset class="campo sin-borde' . ($error ? ' campo-invalido' : '') . '">'
        . '<legend class="etiqueta-campo">' . e($etiqueta) . '</legend>'
        . '<div class="opciones-toque">';
    foreach ($opciones as $valor => $texto) {
        $html .= '<label class="opcion-toque"><input type="radio" name="' . e($nombre) . '" value="' . e($valor) . '"'
            . ((string) $valor === $actual ? ' checked' : '') . '><span>' . e($texto) . '</span></label>';
    }
    $html .= '</div>';
    if ($error) {
        $html .= '<span class="error-campo">' . e($error) . '</span>';
    }
    return $html . '</fieldset>';
}

// Unidad de un insumo para mostrar: g, ml o unidades
function unidad(string $unidad): string
{
    return t('unidad.' . $unidad);
}

// Pestañas de navegación entre páginas de una sección: [ruta => texto]
function pestanas(array $items, string $activa): string
{
    $html = '<nav class="pestanas">';
    foreach ($items as $ruta => $texto) {
        $html .= '<a href="' . e(url($ruta)) . '"' . ($ruta === $activa ? ' class="activo" aria-current="page"' : '') . '>' . e($texto) . '</a>';
    }
    return $html . '</nav>';
}

// $accion: HTML opcional (un botón) que va a la derecha de las pestañas
function pestanas_productos(string $activa, string $accion = ''): string
{
    $html = pestanas([
        'vistas/productos/index.php' => t('productos.titulo'),
        'vistas/productos/categorias.php' => t('categorias.titulo'),
        'vistas/productos/opciones.php' => t('opciones.titulo'),
    ], $activa);
    return $accion === '' ? $html : '<div class="pestanas-barra">' . $html . $accion . '</div>';
}

// Atributos para pedir confirmación antes de enviar un formulario peligroso.
// assets/js/confirmar.js abre una ventana con el mensaje y dos botones que dicen
// exactamente qué pasa ("Sí, eliminar el producto" / "No, conservarlo"), en lugar
// del Aceptar/Cancelar genérico de confirm(). Se imprime dentro de la etiqueta <form>.
function confirmacion(string $mensaje, string $si, string $no, bool $irreversible = true): string
{
    return ' data-confirmar="' . e($mensaje) . '" data-confirmar-si="' . e($si) . '" data-confirmar-no="' . e($no) . '"'
        . ($irreversible ? ' data-confirmar-irreversible' : '');
}

// Casilla de verificación marcada en el POST
function casilla_post(string $campo): int
{
    return !empty($_POST[$campo]) ? 1 : 0;
}

// Símbolo del logo (gota-grano) en SVG. Tema "claro": gota espresso sobre fondo claro;
// "oscuro": monocromo crema sobre espresso o caramelo. Bajo 48 px no lleva los trazos de llovizna.
function logo_simbolo(string $tema = 'claro', int $tam = 32): string
{
    [$gota, $grieta, $llovizna] = $tema === 'oscuro' ? ['#FAF6F0', '#3B2A20', '#FAF6F0'] : ['#3B2A20', '#FAF6F0', '#A0592A'];
    $trazos = $tam >= 48
        ? '<path d="M46 6l-3.5 7M55 13l-3.5 7" fill="none" stroke="' . $llovizna . '" stroke-width="4" stroke-linecap="round"/>'
        : '';
    return '<svg class="logo-simbolo" viewBox="0 0 64 64" width="' . $tam . '" height="' . $tam . '" aria-hidden="true" focusable="false">'
        . '<path d="M32 4C32 4 12 27 12 40a20 20 0 0 0 40 0C52 27 32 4 32 4Z" fill="' . $gota . '"/>'
        . '<path d="M35 19c-7 8-1 15-3 22-1 5-3 8-5 10" fill="none" stroke="' . $grieta . '" stroke-width="4" stroke-linecap="round"/>'
        . $trazos . '</svg>';
}

// Menú de acciones de tres puntos (⋮) para las filas de las tablas. Se abre con
// menu_acciones_inicio(), se llenan enlaces y formularios, y se cierra con
// menu_acciones_fin(). assets/js/menu-acciones.js lo coloca y lo cierra.
function menu_acciones_inicio(string $nombre): string
{
    $etiqueta = e(t('comun.mas_acciones', ['nombre' => $nombre]));
    return '<details class="menu-acciones"><summary title="' . $etiqueta . '" aria-label="' . $etiqueta . '">'
        . '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>'
        . '</summary><div class="menu-acciones-lista">';
}

function menu_acciones_fin(): string
{
    return '</div></details>';
}

function menu_acciones_separador(): string
{
    return '<div class="menu-acciones-separador" role="separator"></div>';
}

// Íconos de las opciones del menú de acciones
function icono_accion(string $nombre): string
{
    $trazos = match ($nombre) {
        'editar' => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
        'confirmar' => '<path d="m5 12.5 4.5 4.5L19 7"/>',
        'receta' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
        'desactivar' => '<circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/>',
        'activar' => '<circle cx="12" cy="12" r="9"/><path d="m10 8.5 5 3.5-5 3.5v-7Z"/>',
        'agregar' => '<path d="M12 5v14M5 12h14"/>',
        'ver' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'cancelar' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
        'eliminar' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'movimiento' => '<path d="M7 4v16M3 8l4-4 4 4M17 20V4M13 16l4 4 4-4"/>',
        default => '',
    };
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $trazos . '</svg>';
}

// Ilustración de estado vacío: taza vacía con la misma luz que las fotos del menú
function imagen_vacia(): string
{
    return '<img class="ilustracion-vacia" src="' . e(url('assets/img/ui/vacio.webp')) . '" alt="" width="160" height="160" loading="lazy">';
}
