<?php

declare(strict_types=1);

namespace Balosoft;

use PDO;
use PDOException;

/**
 * Lotes de pescado y su registro mensual (comida y peso).
 */
final class LotePez
{
    public const ESTADOS = ['activo' => 'Activo', 'cosechado' => 'Cosechado'];

    /** @return array<int, array<string, mixed>> */
    public static function porFinca(int $empresaId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT l.lote_id, l.nombre, l.fecha_siembra, l.cantidad_inicial, l.estado,
                    e.nombre AS especie
             FROM lotes_pez l
             JOIN especies e ON e.especie_id = l.especie_id
             WHERE l.empresa_id = :e
             ORDER BY l.lote_id"
        );
        $stmt->execute(['e' => $empresaId]);

        return $stmt->fetchAll();
    }

    public static function encontrar(int $empresaId, int $loteId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT l.*, e.nombre AS especie
             FROM lotes_pez l
             JOIN especies e ON e.especie_id = l.especie_id
             WHERE l.lote_id = :id AND l.empresa_id = :e"
        );
        $stmt->execute(['id' => $loteId, 'e' => $empresaId]);

        return $stmt->fetch() ?: null;
    }

    /** @return list<string> errores */
    public static function crear(int $empresaId, array $datos): array
    {
        $errores   = [];
        $nombre    = trim((string) ($datos['nombre'] ?? ''));
        $especieId = (int) ($datos['especie_id'] ?? 0);
        $siembra   = trim((string) ($datos['fecha_siembra'] ?? ''));
        $cantidad  = trim((string) ($datos['cantidad_inicial'] ?? ''));
        $notas     = trim((string) ($datos['notas'] ?? ''));

        if ($nombre === '') {
            $errores[] = 'El nombre del lote es obligatorio.';
        }
        if (!self::especieValida($empresaId, $especieId)) {
            $errores[] = 'Selecciona una especie de tipo Pez válida.';
        }
        if (!fecha_valida($siembra)) {
            $errores[] = 'La fecha de siembra es obligatoria y debe ser válida.';
        }
        if ($cantidad !== '' && (!ctype_digit($cantidad))) {
            $errores[] = 'La cantidad inicial debe ser un número entero.';
        }
        if ($errores !== []) {
            return $errores;
        }

        Database::connection()->prepare(
            'INSERT INTO lotes_pez (empresa_id, especie_id, nombre, fecha_siembra, cantidad_inicial, notas)
             VALUES (:e, :esp, :n, :fs, :c, :no)'
        )->execute([
            'e'   => $empresaId,
            'esp' => $especieId,
            'n'   => $nombre,
            'fs'  => $siembra,
            'c'   => $cantidad !== '' ? (int) $cantidad : null,
            'no'  => $notas !== '' ? $notas : null,
        ]);

        return [];
    }

    public static function cambiarEstado(int $empresaId, int $loteId, string $estado): void
    {
        if (!isset(self::ESTADOS[$estado])) {
            return;
        }
        Database::connection()
            ->prepare('UPDATE lotes_pez SET estado = :s WHERE lote_id = :id AND empresa_id = :e')
            ->execute(['s' => $estado, 'id' => $loteId, 'e' => $empresaId]);
    }

    public static function eliminar(int $empresaId, int $loteId): void
    {
        Database::connection()
            ->prepare('DELETE FROM lotes_pez WHERE lote_id = :id AND empresa_id = :e')
            ->execute(['id' => $loteId, 'e' => $empresaId]);
    }

    /**
     * Agrega o actualiza el registro mensual de un lote.
     *
     * @return list<string> errores
     */
    public static function guardarRegistro(int $loteId, array $datos): array
    {
        $periodo = trim((string) ($datos['periodo'] ?? ''));
        $comida  = trim((string) ($datos['comida_kg'] ?? ''));
        $peso    = trim((string) ($datos['peso_promedio'] ?? ''));
        $obs     = trim((string) ($datos['observaciones'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            return ['Selecciona el mes del registro.'];
        }
        if ($comida !== '' && !is_numeric($comida)) {
            return ['La comida debe ser numérica.'];
        }
        if ($peso !== '' && !is_numeric($peso)) {
            return ['El peso debe ser numérico.'];
        }

        // Upsert por (lote, periodo): un registro por mes. La sintaxis cambia según el motor.
        $pdo = Database::connection();
        $sql = 'INSERT INTO lote_pez_registros (lote_id, periodo, comida_kg, peso_promedio, observaciones)
                VALUES (:l, :p, :c, :pe, :o) ';
        $sql .= $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE comida_kg = VALUES(comida_kg),
                                       peso_promedio = VALUES(peso_promedio),
                                       observaciones = VALUES(observaciones)'
            : 'ON CONFLICT (lote_id, periodo)
               DO UPDATE SET comida_kg = EXCLUDED.comida_kg,
                             peso_promedio = EXCLUDED.peso_promedio,
                             observaciones = EXCLUDED.observaciones';

        $pdo->prepare($sql)->execute([
            'l'  => $loteId,
            'p'  => $periodo,
            'c'  => $comida !== '' ? (float) $comida : null,
            'pe' => $peso !== '' ? (float) $peso : null,
            'o'  => $obs !== '' ? $obs : null,
        ]);

        return [];
    }

    /** @return array<int, array<string, mixed>> */
    public static function registros(int $loteId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT periodo, comida_kg, peso_promedio, observaciones
             FROM lote_pez_registros
             WHERE lote_id = :l
             ORDER BY periodo DESC'
        );
        $stmt->execute(['l' => $loteId]);

        return $stmt->fetchAll();
    }

    private static function especieValida(int $empresaId, int $especieId): bool
    {
        if ($especieId <= 0) {
            return false;
        }
        $stmt = Database::connection()->prepare(
            "SELECT 1 FROM especies WHERE especie_id = :id AND empresa_id = :e AND tipo = 'pez'"
        );
        $stmt->execute(['id' => $especieId, 'e' => $empresaId]);

        return (bool) $stmt->fetchColumn();
    }
}
