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
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'balosoft',
        'user'    => 'root',
        'pass'    => 'admin',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => 'BALOSOFT_SID',
        'lifetime' => 60 * 60 * 2, // 2 horas
    ],
];
