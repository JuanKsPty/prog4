<?php
// Conexión a MySQL / MariaDB: único lugar con el usuario y la clave de la base.
// En XAMPP se usan los valores por defecto (root sin clave). En el servidor
// los valores llegan por variables de entorno.

require_once __DIR__ . '/config.php';

const DB_HOST_DEFECTO = 'localhost';
const DB_PORT_DEFECTO = 3306;
const DB_NAME_DEFECTO = 'cafeteria';
const DB_USER_DEFECTO = 'root';
const DB_PASS_DEFECTO = '';

function db(): mysqli
{
    static $conexion = null;
    if ($conexion instanceof mysqli) {
        return $conexion;
    }

    // Los errores de mysqli se lanzan como excepciones
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $host = getenv('DB_HOST') ?: DB_HOST_DEFECTO;
    $port = (int) (getenv('DB_PORT') ?: DB_PORT_DEFECTO);
    $name = getenv('DB_NAME') ?: DB_NAME_DEFECTO;
    $user = getenv('DB_USER') ?: DB_USER_DEFECTO;
    $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : DB_PASS_DEFECTO;

    $conexion = new mysqli($host, $user, $pass, $name, $port);
    $conexion->set_charset('utf8mb4');
    $conexion->query("SET time_zone = '" . ZONA_HORARIA_SQL . "'");
    return $conexion;
}
