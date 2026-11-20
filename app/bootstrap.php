<?php

declare(strict_types=1);

/**
 * Punto de arranque común: carga configuración, clases, helpers e inicia sesión.
 */

error_reporting(E_ALL);

$config = require __DIR__ . '/config.php';

ini_set('display_errors', $config['app']['env'] === 'development' ? '1' : '0');

require __DIR__ . '/helpers.php';
require __DIR__ . '/Database.php';
require __DIR__ . '/Auth.php';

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
