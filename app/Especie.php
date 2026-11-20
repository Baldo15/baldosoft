<?php

declare(strict_types=1);

namespace Balosoft;

use PDOException;

/**
 * Catálogo de especies de una finca (pez / ganado / agrícola).
 */
final class Especie
{
    public const TIPOS = ['pez', 'ganado', 'agricola'];

    public const ETIQUETAS = [
        'pez'      => 'Pez',
        'ganado'   => 'Ganado',
        'agricola' => 'Agrícola',
    ];

    /** @return array<int, array<string, mixed>> */
    public static function porFinca(int $empresaId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT especie_id, nombre, tipo, creado_en
             FROM especies
             WHERE empresa_id = :e
             ORDER BY tipo, nombre'
        );
        $stmt->execute(['e' => $empresaId]);

        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public static function porFincaYTipo(int $empresaId, string $tipo): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT especie_id, nombre
             FROM especies
             WHERE empresa_id = :e AND tipo = :t
             ORDER BY nombre'
        );
        $stmt->execute(['e' => $empresaId, 't' => $tipo]);

        return $stmt->fetchAll();
    }

    /** @return list<string> errores (vacío si todo bien) */
    public static function crear(int $empresaId, array $datos): array
    {
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $tipo   = (string) ($datos['tipo'] ?? '');
        $errores = [];

        if ($nombre === '') {
            $errores[] = 'El nombre de la especie es obligatorio.';
        }
        if (!in_array($tipo, self::TIPOS, true)) {
            $errores[] = 'Selecciona un tipo de especie válido.';
        }
        if ($errores !== []) {
            return $errores;
        }

        try {
            Database::connection()
                ->prepare('INSERT INTO especies (empresa_id, nombre, tipo) VALUES (:e, :n, :t)')
                ->execute(['e' => $empresaId, 'n' => $nombre, 't' => $tipo]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23505') {
                return ['Ya existe una especie con ese nombre en esta finca.'];
            }
            throw $ex;
        }

        return [];
    }

    /** @return string|null null si se eliminó, o un mensaje de error */
    public static function eliminar(int $empresaId, int $especieId): ?string
    {
        try {
            Database::connection()
                ->prepare('DELETE FROM especies WHERE especie_id = :id AND empresa_id = :e')
                ->execute(['id' => $especieId, 'e' => $empresaId]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23503') {
                return 'No se puede eliminar: la especie tiene animales o cultivos asociados.';
            }
            throw $ex;
        }

        return null;
    }
}
