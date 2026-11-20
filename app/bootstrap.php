<?php

declare(strict_types=1);

/**
 * Punto de arranque común: carga configuración, clases, helpers e inicia sesión.
 */

error_reporting(E_ALL);

$config = require __DIR__ . '/config.php';

ini_set('display_errors', $config['app']['env'] === 'development' ? '1' : '0');

// Fuerza UTF-8 en la respuesta (Apache de XAMPP suele enviar ISO-8859-1,
// y esa cabecera HTTP anula el <meta charset> del HTML, rompiendo tildes y ñ).
ini_set('default_charset', 'UTF-8');
mb_internal_encoding('UTF-8');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/Database.php';
require __DIR__ . '/Auth.php';
require __DIR__ . '/Usuario.php';
require __DIR__ . '/Empresa.php';
require __DIR__ . '/Especie.php';
require __DIR__ . '/Animal.php';
require __DIR__ . '/LotePez.php';
require __DIR__ . '/Cultivo.php';
require __DIR__ . '/Venta.php';
require __DIR__ . '/Reporte.php';

// Configuración de la sesión antes de iniciarla.
session_name($config['session']['name']);
session_set_cookie_params([
    'lifetime' => $config['session']['lifetime'],
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
