<?php

declare(strict_types=1);

namespace Balosoft;

use PDO;

/**
 * Lógica de autenticación: login, logout y estado de sesión.
 */
final class Auth
{
    /**
     * Intenta autenticar a un usuario por su nombre de usuario o correo.
     */
    public static function attempt(string $identifier, string $password): bool
    {
        $identifier = trim($identifier);

        if ($identifier === '' || $password === '') {
            return false;
        }

        $pdo = Database::connection();

        $stmt = $pdo->prepare(
            'SELECT id, nombre, usuario, email, password_hash, activo
             FROM usuarios
             WHERE usuario = :usuario OR email = :email
             LIMIT 1'
        );
        $stmt->execute(['usuario' => $identifier, 'email' => $identifier]);
        $user = $stmt->fetch();

        // Comparación constante aunque el usuario no exista (evita timing attacks).
        $hash = $user['password_hash'] ?? '$2y$12$usuarioinexistenteusuarioinexistentusuarioinexiste';

        if (!password_verify($password, $hash)) {
            return false;
        }

        if ($user === false || (int) $user['activo'] !== 1) {
            return false;
        }

        // Rehash si el algoritmo/costo cambió.
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $update = $pdo->prepare('UPDATE usuarios SET password_hash = :h WHERE id = :id');
            $update->execute(['h' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['id']]);
        }

        $pdo->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id')
            ->execute(['id' => $user['id']]);

        // Regenera el ID de sesión para prevenir fijación de sesión.
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'     => (int) $user['id'],
            'nombre' => $user['nombre'],
            'usuario' => $user['usuario'],
            'email'  => $user['email'],
        ];

        return true;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'],
                    'secure'   => $params['secure'],
                ]
            );
        }

        session_destroy();
    }

    /**
     * Protege una página: redirige al login si no hay sesión.
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Debes iniciar sesión para continuar.');
            redirect('login.php');
        }
    }
}
