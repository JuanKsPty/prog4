<?php
// Constantes de la aplicación Bajareque

// Puntos necesarios para canjear una bebida gratis
const PUNTOS_CANJE = 8;

// Idiomas disponibles y el que se usa por defecto
const IDIOMA_DEFECTO = 'es';
const IDIOMAS = ['es', 'en'];

// La sesión expira tras 8 horas
const SESION_DURACION = 8 * 60 * 60;

// Fechas en hora de Panamá (UTC-5)
const ZONA_HORARIA = 'America/Panama';
const ZONA_HORARIA_SQL = '-05:00';

date_default_timezone_set(ZONA_HORARIA);

// Carpeta raíz de la app en el disco y en la URL (sirve igual en XAMPP, en
// http://localhost/bajareque/ y en un dominio propio)
define('RAIZ', dirname(__DIR__, 2));

function calcular_url_base(): string
{
    $doc = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $raiz = realpath(RAIZ);
    if ($doc === false || $raiz === false || !str_starts_with($raiz, $doc)) {
        return '/';
    }
    $ruta = str_replace('\\', '/', substr($raiz, strlen($doc)));
    return rtrim($ruta, '/') . '/';
}

define('URL_BASE', calcular_url_base());
