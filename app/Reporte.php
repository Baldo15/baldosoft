<?php

declare(strict_types=1);

namespace Balosoft;

use PDO;

/**
 * Agregaciones para el reporte financiero y de producción por rango de fechas.
 * $empresaId = 0 significa "todas las fincas".
 */
final class Reporte
{
    /**
     * @return array{
     *   ingresos: array{total: float, kilos: float, cultivos: float, pescados: float},
     *   gastos:   array{total: float, incidencias: float, aplicaciones: float},
     *   produccion: array{leche_litros: float, kilos_vendidos: float, comida_peces: float},
     *   balance: float
     * }
     */
    public static function resumen(int $empresaId, string $desde, string $hasta): array
    {
        $ingresos   = self::ingresos($empresaId, $desde, $hasta);
        $gastos     = self::gastos($empresaId, $desde, $hasta);
        $produccion = self::produccion($empresaId, $desde, $hasta);

        return [
            'ingresos'   => $ingresos,
            'gastos'     => $gastos,
            'produccion' => $produccion,
            'balance'    => $ingresos['total'] - $gastos['total'],
        ];
    }

    /** @return array{total: float, kilos: float, cultivos: float, pescados: float} */
    private static function ingresos(int $empresaId, string $desde, string $hasta): array
    {
        $filtro = $empresaId > 0 ? ' AND empresa_id = :emp' : '';
        $sql = "SELECT
                    COALESCE(SUM(kilos * valor_kilo), 0) AS total,
                    COALESCE(SUM(kilos), 0) AS kilos,
                    COALESCE(SUM(CASE WHEN cultivo_id IS NOT NULL THEN kilos * valor_kilo ELSE 0 END), 0) AS cultivos,
                    COALESCE(SUM(CASE WHEN lote_id IS NOT NULL THEN kilos * valor_kilo ELSE 0 END), 0) AS pescados
                FROM ventas
                WHERE fecha BETWEEN :d AND :h{$filtro}";
        $row = self::ejecutar($sql, $empresaId, $desde, $hasta);

        return [
            'total'    => (float) $row['total'],
            'kilos'    => (float) $row['kilos'],
            'cultivos' => (float) $row['cultivos'],
            'pescados' => (float) $row['pescados'],
        ];
    }

    /** @return array{total: float, incidencias: float, aplicaciones: float} */
    private static function gastos(int $empresaId, string $desde, string $hasta): array
    {
        $fInc = $empresaId > 0 ? ' AND a.empresa_id = :emp' : '';
        $inc = (float) self::ejecutar(
            "SELECT COALESCE(SUM(i.costo), 0) AS total
             FROM incidencias i
             JOIN animales a ON a.animal_id = i.animal_id
             WHERE i.costo IS NOT NULL AND i.fecha BETWEEN :d AND :h{$fInc}",
            $empresaId, $desde, $hasta
        )['total'];

        $fApl = $empresaId > 0 ? ' AND c.empresa_id = :emp' : '';
        $apl = (float) self::ejecutar(
            "SELECT COALESCE(SUM(ap.costo), 0) AS total
             FROM cultivo_aplicaciones ap
             JOIN cultivos c ON c.cultivo_id = ap.cultivo_id
             WHERE ap.costo IS NOT NULL AND ap.fecha BETWEEN :d AND :h{$fApl}",
            $empresaId, $desde, $hasta
        )['total'];

        return ['total' => $inc + $apl, 'incidencias' => $inc, 'aplicaciones' => $apl];
    }

    /** @return array{leche_litros: float, kilos_vendidos: float, comida_peces: float} */
    private static function produccion(int $empresaId, string $desde, string $hasta): array
    {
        $fLeche = $empresaId > 0 ? ' AND a.empresa_id = :emp' : '';
        $leche = (float) self::ejecutar(
            "SELECT COALESCE(SUM(pl.litros), 0) AS total
             FROM produccion_leche pl
             JOIN animales a ON a.animal_id = pl.animal_id
             WHERE pl.fecha BETWEEN :d AND :h{$fLeche}",
            $empresaId, $desde, $hasta
        )['total'];

        $fVen = $empresaId > 0 ? ' AND empresa_id = :emp' : '';
        $kilos = (float) self::ejecutar(
            "SELECT COALESCE(SUM(kilos), 0) AS total
             FROM ventas WHERE fecha BETWEEN :d AND :h{$fVen}",
            $empresaId, $desde, $hasta
        )['total'];

        // Registros de peces usan periodo 'YYYY-MM': se filtra por el mes del rango.
        $fPez = $empresaId > 0 ? ' AND l.empresa_id = :emp' : '';
        $pdo  = Database::connection();
        $sqlP = "SELECT COALESCE(SUM(r.comida_kg), 0) AS total
                 FROM lote_pez_registros r
                 JOIN lotes_pez l ON l.lote_id = r.lote_id
                 WHERE r.periodo BETWEEN :dm AND :hm{$fPez}";
        $stmt = $pdo->prepare($sqlP);
        $params = ['dm' => substr($desde, 0, 7), 'hm' => substr($hasta, 0, 7)];
        if ($empresaId > 0) {
            $params['emp'] = $empresaId;
        }
        $stmt->execute($params);
        $comida = (float) $stmt->fetchColumn();

        return ['leche_litros' => $leche, 'kilos_vendidos' => $kilos, 'comida_peces' => $comida];
    }

    /** Ejecuta una consulta agregada con parámetros de rango (y empresa si aplica). */
    private static function ejecutar(string $sql, int $empresaId, string $desde, string $hasta): array
    {
        $stmt = Database::connection()->prepare($sql);
        $params = ['d' => $desde, 'h' => $hasta];
        if ($empresaId > 0) {
            $params['emp'] = $empresaId;
        }
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
