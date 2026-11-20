<?php

declare(strict_types=1);

namespace Balosoft;

use PDOException;

/**
 * Operaciones sobre la tabla de usuarios.
 */
final class Usuario
{
    public const ROLES = ['admin' => 'Administrador', 'operador' => 'Operador'];

    /** @return array<int, array<string, mixed>> */
    public static function todos(): array
    {
        return Database::connection()
            ->query(
                'SELECT u.usuario_id, u.nombre, u.usuario, u.email, u.activo, u.rol,
                        u.empresa_id, e.nombre AS empresa, u.ultimo_acceso, u.creado_en
                 FROM usuarios u
                 LEFT JOIN empresas e ON e.empresa_id = u.empresa_id
                 ORDER BY u.usuario_id'
            )
            ->fetchAll();
    }

    public static function encontrar(int $id): ?array
    {
        $stmt = Database::connection()
            ->prepare('SELECT * FROM usuarios WHERE usuario_id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Crea un usuario. Devuelve un arreglo de errores (vacío si todo salió bien).
     *
     * @return list<string>
     */
    public static function crear(array $datos): array
    {
        $errores = self::validar($datos);

        if ($errores !== []) {
            return $errores;
        }

        $rol       = ($datos['rol'] ?? '') === 'admin' ? 'admin' : 'operador';
        $empresaId = $rol === 'operador' ? (int) ($datos['empresa_id'] ?? 0) : 0;

        try {
            Database::connection()
                ->prepare(
                    'INSERT INTO usuarios (nombre, usuario, email, password_hash, activo, rol, empresa_id)
                     VALUES (:nombre, :usuario, :email, :hash, :activo, :rol, :empresa)'
                )
                ->execute([
                    'nombre'  => $datos['nombre'],
                    'usuario' => $datos['usuario'],
                    'email'   => $datos['email'],
                    'hash'    => password_hash($datos['password'], PASSWORD_DEFAULT),
                    'activo'  => !empty($datos['activo']) ? 1 : 0,
                    'rol'     => $rol,
                    'empresa' => $empresaId > 0 ? $empresaId : null,
                ]);
        } catch (PDOException $e) {
            // 23505 = violación de unicidad en PostgreSQL.
            if ($e->getCode() === '23505') {
                return ['El usuario o el correo ya están registrados.'];
            }
            throw $e;
        }

        return [];
    }

    public static function cambiarEstado(int $id, bool $activo): void
    {
        Database::connection()
            ->prepare('UPDATE usuarios SET activo = :a WHERE usuario_id = :id')
            ->execute(['a' => $activo ? 1 : 0, 'id' => $id]);
    }

    public static function eliminar(int $id): void
    {
        Database::connection()
            ->prepare('DELETE FROM usuarios WHERE usuario_id = :id')
            ->execute(['id' => $id]);
    }

    /** @return list<string> */
    private static function validar(array $datos): array
    {
        $errores = [];

        if (trim((string) ($datos['nombre'] ?? '')) === '') {
            $errores[] = 'El nombre es obligatorio.';
        }
        if (trim((string) ($datos['usuario'] ?? '')) === '') {
            $errores[] = 'El usuario es obligatorio.';
        }
        if (!filter_var($datos['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo no es válido.';
        }
        if (strlen((string) ($datos['password'] ?? '')) < 6) {
            $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
        }
        if (!in_array($datos['rol'] ?? '', ['admin', 'operador'], true)) {
            $errores[] = 'Selecciona un rol válido.';
        }
        if (($datos['rol'] ?? '') === 'operador' && (int) ($datos['empresa_id'] ?? 0) <= 0) {
            $errores[] = 'Asigna una empresa al operador.';
        }

        return $errores;
    }
}
