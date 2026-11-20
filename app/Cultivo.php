<?php

declare(strict_types=1);

namespace Balosoft;

/**
 * Cultivos agrícolas y sus aplicaciones (abonos, fumigaciones, etc.).
 */
final class Cultivo
{
    public const ESTADOS = ['activo' => 'Activo', 'cosechado' => 'Cosechado'];

    public const TIPOS_APLICACION = [
        'abono'      => 'Abono',
        'fumigacion' => 'Fumigación',
        'riego'      => 'Riego',
        'otro'       => 'Otro',
    ];

    /** @return array<int, array<string, mixed>> */
    public static function porFinca(int $empresaId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT c.cultivo_id, c.nombre, c.fecha_siembra, c.area, c.estado, e.nombre AS especie
             FROM cultivos c
             JOIN especies e ON e.especie_id = c.especie_id
             WHERE c.empresa_id = :e
             ORDER BY c.cultivo_id"
        );
        $stmt->execute(['e' => $empresaId]);

        return $stmt->fetchAll();
    }

    public static function encontrar(int $empresaId, int $cultivoId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT c.*, e.nombre AS especie
             FROM cultivos c
             JOIN especies e ON e.especie_id = c.especie_id
             WHERE c.cultivo_id = :id AND c.empresa_id = :e"
        );
        $stmt->execute(['id' => $cultivoId, 'e' => $empresaId]);

        return $stmt->fetch() ?: null;
    }

    /** @return list<string> errores */
    public static function crear(int $empresaId, array $datos): array
    {
        $errores   = [];
        $nombre    = trim((string) ($datos['nombre'] ?? ''));
        $especieId = (int) ($datos['especie_id'] ?? 0);
        $siembra   = trim((string) ($datos['fecha_siembra'] ?? ''));
        $area      = trim((string) ($datos['area'] ?? ''));
        $notas     = trim((string) ($datos['notas'] ?? ''));

        if ($nombre === '') {
            $errores[] = 'El nombre del cultivo es obligatorio.';
        }
        if (!self::especieValida($empresaId, $especieId)) {
            $errores[] = 'Selecciona una especie de tipo Agrícola válida.';
        }
        if (!fecha_valida($siembra)) {
            $errores[] = 'La fecha de siembra es obligatoria y debe ser válida.';
        }
        if ($area !== '' && !is_numeric($area)) {
            $errores[] = 'El área debe ser numérica.';
        }
        if ($errores !== []) {
            return $errores;
        }

        Database::connection()->prepare(
            'INSERT INTO cultivos (empresa_id, especie_id, nombre, fecha_siembra, area, notas)
             VALUES (:e, :esp, :n, :fs, :a, :no)'
        )->execute([
            'e'   => $empresaId,
            'esp' => $especieId,
            'n'   => $nombre,
            'fs'  => $siembra,
            'a'   => $area !== '' ? (float) $area : null,
            'no'  => $notas !== '' ? $notas : null,
        ]);

        return [];
    }

    public static function cambiarEstado(int $empresaId, int $cultivoId, string $estado): void
    {
        if (!isset(self::ESTADOS[$estado])) {
            return;
        }
        Database::connection()
            ->prepare('UPDATE cultivos SET estado = :s WHERE cultivo_id = :id AND empresa_id = :e')
            ->execute(['s' => $estado, 'id' => $cultivoId, 'e' => $empresaId]);
    }

    public static function eliminar(int $empresaId, int $cultivoId): void
    {
        Database::connection()
            ->prepare('DELETE FROM cultivos WHERE cultivo_id = :id AND empresa_id = :e')
            ->execute(['id' => $cultivoId, 'e' => $empresaId]);
    }

    /** @return bool true si se agregó */
    public static function agregarAplicacion(int $cultivoId, array $datos): bool
    {
        $fecha    = (string) ($datos['fecha'] ?? '');
        $tipo     = (string) ($datos['tipo'] ?? '');
        $producto = trim((string) ($datos['producto'] ?? ''));
        $cantidad = trim((string) ($datos['cantidad'] ?? ''));
        $costo    = trim((string) ($datos['costo'] ?? ''));

        if (!fecha_valida($fecha) || !isset(self::TIPOS_APLICACION[$tipo]) || $producto === '') {
            return false;
        }

        Database::connection()->prepare(
            'INSERT INTO cultivo_aplicaciones (cultivo_id, fecha, tipo, producto, cantidad, costo)
             VALUES (:c, :f, :t, :p, :ca, :co)'
        )->execute([
            'c'  => $cultivoId,
            'f'  => $fecha,
            't'  => $tipo,
            'p'  => $producto,
            'ca' => $cantidad !== '' ? $cantidad : null,
            'co' => ($costo !== '' && is_numeric($costo)) ? (float) $costo : null,
        ]);

        return true;
    }

    /** @return array<int, array<string, mixed>> */
    public static function aplicaciones(int $cultivoId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT fecha, tipo, producto, cantidad, costo
             FROM cultivo_aplicaciones
             WHERE cultivo_id = :c
             ORDER BY fecha DESC'
        );
        $stmt->execute(['c' => $cultivoId]);

        return $stmt->fetchAll();
    }

    private static function especieValida(int $empresaId, int $especieId): bool
    {
        if ($especieId <= 0) {
            return false;
        }
        $stmt = Database::connection()->prepare(
            "SELECT 1 FROM especies WHERE especie_id = :id AND empresa_id = :e AND tipo = 'agricola'"
        );
        $stmt->execute(['id' => $especieId, 'e' => $empresaId]);

        return (bool) $stmt->fetchColumn();
    }
}
