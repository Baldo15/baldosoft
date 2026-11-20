<?php

declare(strict_types=1);

/**
 * Configuración central de Balosoft.
 * Ajusta estos valores según tu entorno XAMPP.
 */

return [
    'app' => [
        'name'     => 'Balosoft',
        'base_url' => '/balosoft',
        'env'      => 'development', // 'development' | 'production'
    ],
    'db' => [
        'driver'  => 'pgsql',        // 'pgsql' | 'mysql'
        'host'    => '127.0.0.1',
        'port'    => 5432,            // PostgreSQL por defecto
        'name'    => 'balosoft',
        'user'    => 'postgres',
        'pass'    => 'admin',        // <-- contraseña del usuario postgres
        'charset' => 'UTF8',
    ],
    'session' => [
        'name'     => 'BALOSOFT_SID',
        'lifetime' => 60 * 60 * 2, // 2 horas
    ],
];
