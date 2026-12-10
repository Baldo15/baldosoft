<?php

declare(strict_types=1);

namespace Balosoft;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Conexión única (singleton) a la base de datos mediante PDO.
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $config = require __DIR__ . '/config.php';
        $db     = $config['db'];
        $driver = $db['driver'] ?? 'pgsql';

        if ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset'],
            );
        } else {
            // PostgreSQL: fijamos la codificación del cliente a UTF-8 para las tildes.
            $dsn = sprintf(
                "pgsql:host=%s;port=%d;dbname=%s;options='--client_encoding=%s'",
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset'],
            );
        }

        try {
            self::$instance = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'No se pudo conectar a la base de datos. Revisa los datos de conexión en app/config.php y que la base exista.',
                (int) $e->getCode(),
                $e,
            );
        }

        return self::$instance;
    }
}
