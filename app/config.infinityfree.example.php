<?php

declare(strict_types=1);

/**
 * Configuración de EJEMPLO para el hosting gratuito InfinityFree.
 *
 * Cómo usarlo:
 *   1. Copia este archivo como app/config.php en el servidor (sustituye al local).
 *   2. Rellena los datos que te da el panel de InfinityFree en "MySQL Databases".
 *   3. No subas este archivo con contraseñas reales a un repositorio público.
 */

return [
    'app' => [
        'name'     => 'Balosoft',
        // Si subes el proyecto directamente a htdocs/ (raíz del dominio), déjalo vacío.
        // Si lo subes a htdocs/balosoft/, pon '/balosoft'.
        'base_url' => '',
        'env'      => 'production', // oculta detalles de errores al público
    ],
    'db' => [
        'driver'  => 'mysql',                    // InfinityFree solo ofrece MySQL
        'host'    => 'sqlXXX.infinityfree.com',  // "MySQL Hostname" del panel
        'port'    => 3306,
        'name'    => 'if0_XXXXXXXX_balosoft',    // "MySQL Database Name"
        'user'    => 'if0_XXXXXXXX',             // "MySQL Username"
        'pass'    => 'TU_CONTRASEÑA',            // contraseña de la cuenta de hosting (vPanel)
        'charset' => 'utf8mb4',                  // tildes y ñ correctas en MySQL
    ],
    'session' => [
        'name'     => 'BALOSOFT_SID',
        'lifetime' => 60 * 60 * 2, // 2 horas
    ],
];
