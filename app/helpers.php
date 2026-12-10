<?php

declare(strict_types=1);

/**
 * Funciones de apoyo reutilizables.
 */

/**
 * Escapa texto para salida HTML segura.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Devuelve la configuración de la aplicación.
 */
function config(): array
{
    static $config = null;
    $config ??= require __DIR__ . '/config.php';

    return $config;
}

/**
 * Construye una URL interna respetando el base_url.
 */
function url(string $path = ''): string
{
    $base = rtrim((string) config()['app']['base_url'], '/');

    return $base . '/' . ltrim($path, '/');
}

/**
 * Redirige a una ruta interna y detiene la ejecución.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Genera (o recupera) el token CSRF de la sesión.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifica un token CSRF recibido por formulario.
 */
function csrf_verify(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Valida que una cadena tenga formato de fecha 'Y-m-d' real.
 */
function fecha_valida(string $fecha): bool
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);

    return $d !== false && $d->format('Y-m-d') === $fecha;
}

/**
 * Formatea un valor numérico como moneda (pesos, sin decimales por defecto).
 */
function moneda(float|int|string|null $valor, int $decimales = 0): string
{
    return '$' . number_format((float) $valor, $decimales, ',', '.');
}

/**
 * Guarda un mensaje flash para mostrarlo tras una redirección.
 */
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;

        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);

    return $value;
}

/**
 * ¿La excepción es una violación de unicidad (registro duplicado)?
 * PostgreSQL: SQLSTATE 23505 · MySQL/MariaDB: SQLSTATE 23000 con código 1062.
 */
function es_error_duplicado(PDOException $e): bool
{
    return $e->getCode() === '23505' || (int) ($e->errorInfo[1] ?? 0) === 1062;
}

/**
 * ¿La excepción indica que el registro está en uso por otra tabla (FK)?
 * PostgreSQL: SQLSTATE 23503 · MySQL/MariaDB: códigos 1451 / 1217.
 */
function es_error_en_uso(PDOException $e): bool
{
    return $e->getCode() === '23503' || in_array((int) ($e->errorInfo[1] ?? 0), [1451, 1217], true);
}
