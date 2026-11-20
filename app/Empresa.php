<?php

declare(strict_types=1);

namespace Balosoft;

/**
 * Operaciones sobre la tabla de empresas.
 */
final class Empresa
{
    /** Tipos de empresa permitidos. */
    public const TIPOS = ['rural', 'urbana'];

    /** @return array<int, array<string, mixed>> */
    public static function todas(): array
    {
        return Database::connection()
            ->query(
                'SELECT empresa_id, nombre, nit, tipo, direccion, telefono, activo, creado_en
                 FROM empresas
                 ORDER BY empresa_id'
            )
            ->fetchAll();
    }

    public static function encontrar(int $id): ?array
    {
        $stmt = Database::connection()
            ->prepare('SELECT * FROM empresas WHERE empresa_id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Crea una empresa. Devuelve los errores de validación (vacío si todo salió bien).
     *
     * @return list<string>
     */
    public static function crear(array $datos): array
    {
        $errores = self::validar($datos);

        if ($errores !== []) {
            return $errores;
        }

        Database::connection()
            ->prepare(
                'INSERT INTO empresas (nombre, nit, tipo, direccion, telefono, activo)
                 VALUES (:nombre, :nit, :tipo, :direccion, :telefono, :activo)'
            )
            ->execute([
                'nombre'    => trim((string) $datos['nombre']),
                'nit'       => self::limpiar($datos['nit'] ?? null),
                'tipo'      => $datos['tipo'],
                'direccion' => self::limpiar($datos['direccion'] ?? null),
                'telefono'  => self::limpiar($datos['telefono'] ?? null),
                'activo'    => !empty($datos['activo']) ? 1 : 0,
            ]);

        return [];
    }

    public static function cambiarEstado(int $id, bool $activo): void
    {
        Database::connection()
            ->prepare('UPDATE empresas SET activo = :a WHERE empresa_id = :id')
            ->execute(['a' => $activo ? 1 : 0, 'id' => $id]);
    }

    public static function eliminar(int $id): void
    {
        Database::connection()
            ->prepare('DELETE FROM empresas WHERE empresa_id = :id')
            ->execute(['id' => $id]);
    }

    /** @return list<string> */
    private static function validar(array $datos): array
    {
        $errores = [];

        if (trim((string) ($datos['nombre'] ?? '')) === '') {
            $errores[] = 'El nombre de la empresa es obligatorio.';
        }
        if (!in_array($datos['tipo'] ?? '', self::TIPOS, true)) {
            $errores[] = 'Debes seleccionar un tipo de empresa válido (rural o urbana).';
        }

        return $errores;
    }

    private static function limpiar(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
