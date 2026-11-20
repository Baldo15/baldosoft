<?php

declare(strict_types=1);

namespace Balosoft;

/**
 * Ventas por kilos, asociadas a un cultivo o a un lote de pescado.
 */
final class Venta
{
    /**
     * Registra una venta. $origen debe ser ['cultivo_id'=>N] o ['lote_id'=>N].
     *
     * @return bool true si se registró
     */
    public static function crear(int $empresaId, array $origen, array $datos): bool
    {
        $cultivoId = isset($origen['cultivo_id']) ? (int) $origen['cultivo_id'] : null;
        $loteId    = isset($origen['lote_id']) ? (int) $origen['lote_id'] : null;

        // Exactamente uno de los dos.
        if (($cultivoId === null) === ($loteId === null)) {
            return false;
        }

        $fecha  = (string) ($datos['fecha'] ?? '');
        $kilos  = trim((string) ($datos['kilos'] ?? ''));
        $valor  = trim((string) ($datos['valor_kilo'] ?? ''));
        $comp   = trim((string) ($datos['comprador'] ?? ''));

        if (!fecha_valida($fecha) || !is_numeric($kilos) || !is_numeric($valor)
            || (float) $kilos <= 0 || (float) $valor < 0) {
            return false;
        }

        Database::connection()->prepare(
            'INSERT INTO ventas (empresa_id, cultivo_id, lote_id, fecha, kilos, valor_kilo, comprador)
             VALUES (:e, :c, :l, :f, :k, :v, :co)'
        )->execute([
            'e'  => $empresaId,
            'c'  => $cultivoId,
            'l'  => $loteId,
            'f'  => $fecha,
            'k'  => (float) $kilos,
            'v'  => (float) $valor,
            'co' => $comp !== '' ? $comp : null,
        ]);

        return true;
    }

    /** @return array<int, array<string, mixed>> */
    public static function porCultivo(int $cultivoId): array
    {
        return self::listar('cultivo_id', $cultivoId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function porLote(int $loteId): array
    {
        return self::listar('lote_id', $loteId);
    }

    /** @return array<int, array<string, mixed>> */
    private static function listar(string $columna, int $id): array
    {
        // $columna es un literal controlado ('cultivo_id' | 'lote_id'), no viene del usuario.
        $stmt = Database::connection()->prepare(
            "SELECT venta_id, fecha, kilos, valor_kilo, comprador,
                    (kilos * valor_kilo) AS total
             FROM ventas
             WHERE {$columna} = :id
             ORDER BY fecha DESC"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    public static function eliminar(int $empresaId, int $ventaId): void
    {
        Database::connection()
            ->prepare('DELETE FROM ventas WHERE venta_id = :id AND empresa_id = :e')
            ->execute(['id' => $ventaId, 'e' => $empresaId]);
    }

    /** @return array{kilos: float, total: float} */
    public static function totalesCultivo(int $cultivoId): array
    {
        return self::totales('cultivo_id', $cultivoId);
    }

    /** @return array{kilos: float, total: float} */
    public static function totalesLote(int $loteId): array
    {
        return self::totales('lote_id', $loteId);
    }

    /** @return array{kilos: float, total: float} */
    private static function totales(string $columna, int $id): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(kilos),0) AS kilos, COALESCE(SUM(kilos*valor_kilo),0) AS total
             FROM ventas WHERE {$columna} = :id"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return ['kilos' => (float) $row['kilos'], 'total' => (float) $row['total']];
    }
}
