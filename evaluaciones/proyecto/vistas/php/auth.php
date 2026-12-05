<?php
// Exige una sesión iniciada; se incluye al inicio de toda página interna.
// Uso: require __DIR__ . '/auth.php'; requiere_rol([ROL_CAJERO, ROL_DUENO]);

require_once __DIR__ . '/funciones.php';

function es_peticion_api(): bool
{
    return str_starts_with(basename($_SERVER['SCRIPT_NAME'] ?? ''), 'api_');
}

function negar_acceso(int $codigo, string $mensaje, string $destino): never
{
    if (es_peticion_api()) {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $mensaje]);
        exit;
    }
    flash('error', $mensaje);
    redirigir($destino);
}

// Sin sesión, o con la sesión vencida (8 horas), se va al login
$vencida = isset($_SESSION['inicio']) && time() - (int) $_SESSION['inicio'] > SESION_DURACION;
if (empty($_SESSION['id_usuario']) || $vencida) {
    cerrar_sesion();
    negar_acceso(401, t($vencida ? 'login.sesion_vencida' : 'login.requerido'), 'login.php');
}

// Se relee el usuario en cada página: si lo desactivan, lo eliminan o le
// cambian el rol, el cambio se aplica de inmediato
$USUARIO = consultar_uno(
    'SELECT u.id_usuario, u.username, u.nombre, u.apellido, u.email, u.telefono, u.idioma, u.estado, u.creado_en, r.nombre AS rol
     FROM usuario u LEFT JOIN rol r ON r.id_rol = u.id_rol
     WHERE u.id_usuario = ?',
    [(int) $_SESSION['id_usuario']]
);
if (!$USUARIO || $USUARIO['estado'] !== 'activo') {
    cerrar_sesion();
    negar_acceso(401, t('login.desactivada'), 'login.php');
}

function usuario_actual(): array
{
    return $GLOBALS['USUARIO'];
}

function id_usuario_actual(): int
{
    return (int) $GLOBALS['USUARIO']['id_usuario'];
}

function tiene_rol(array $roles): bool
{
    return in_array($GLOBALS['USUARIO']['rol'], $roles, true);
}

// Control de acceso en el servidor (RNF-06): no basta con ocultar el enlace
function requiere_rol(array $roles): void
{
    if (!tiene_rol($roles)) {
        negar_acceso(403, t('error.sin_permiso'), inicio_por_rol($GLOBALS['USUARIO']['rol']));
    }
}
