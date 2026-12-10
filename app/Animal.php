<?php

declare(strict_types=1);

namespace Balosoft;

/**
 * Ganado: animales individuales y sus subregistros
 * (celo, producción de leche, incidencias).
 */
final class Animal
{
    public const SEXOS   = ['M' => 'Macho', 'H' => 'Hembra'];
    public const ESTADOS = ['activo' => 'Activo', 'vendido' => 'Vendido', 'muerto' => 'Muerto'];

    private const FOTO_DIR     = 'uploads/animales';
    private const FOTO_MAX     = 4 * 1024 * 1024; // 4 MB
    private const FOTO_TIPOS   = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /** @return array<int, array<string, mixed>> */
    public static function porFinca(int $empresaId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT a.animal_id, a.nombre, a.sexo, a.fecha_nacimiento, a.foto,
                    a.estado, e.nombre AS especie
             FROM animales a
             JOIN especies e ON e.especie_id = a.especie_id
             WHERE a.empresa_id = :e
             ORDER BY a.animal_id"
        );
        $stmt->execute(['e' => $empresaId]);

        return $stmt->fetchAll();
    }

    public static function encontrar(int $empresaId, int $animalId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT a.*, e.nombre AS especie, m.nombre AS madre_nombre
             FROM animales a
             JOIN especies e ON e.especie_id = a.especie_id
             LEFT JOIN animales m ON m.animal_id = a.madre_id
             WHERE a.animal_id = :id AND a.empresa_id = :e"
        );
        $stmt->execute(['id' => $animalId, 'e' => $empresaId]);

        return $stmt->fetch() ?: null;
    }

    /** Hembras de la finca, para el desplegable de madre. @return array<int, array<string,mixed>> */
    public static function hembrasDeFinca(int $empresaId, ?int $excluir = null): array
    {
        // SQL portable (PostgreSQL y MySQL): el filtro solo se añade si hay a quién excluir.
        $sql    = "SELECT animal_id, nombre
                   FROM animales
                   WHERE empresa_id = :e AND sexo = 'H'";
        $params = ['e' => $empresaId];
        if ($excluir !== null) {
            $sql          .= ' AND animal_id <> :x';
            $params['x']   = $excluir;
        }
        $stmt = Database::connection()->prepare($sql . ' ORDER BY nombre');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Crea un animal (con foto opcional).
     *
     * @param array|null $archivo entrada de $_FILES['foto']
     * @return list<string> errores (vacío si todo bien)
     */
    public static function crear(int $empresaId, array $datos, ?array $archivo = null): array
    {
        $errores = [];

        $nombre    = trim((string) ($datos['nombre'] ?? ''));
        $sexo      = (string) ($datos['sexo'] ?? '');
        $especieId = (int) ($datos['especie_id'] ?? 0);
        $fechaNac  = trim((string) ($datos['fecha_nacimiento'] ?? ''));
        $madreId   = (int) ($datos['madre_id'] ?? 0);
        $padre     = trim((string) ($datos['padre'] ?? ''));
        $notas     = trim((string) ($datos['notas'] ?? ''));

        if ($nombre === '') {
            $errores[] = 'El nombre del animal es obligatorio.';
        }
        if (!isset(self::SEXOS[$sexo])) {
            $errores[] = 'Selecciona el sexo del animal.';
        }
        if (!self::especieGanadoValida($empresaId, $especieId)) {
            $errores[] = 'Selecciona una especie de ganado válida.';
        }
        if ($fechaNac !== '' && !self::fechaValida($fechaNac)) {
            $errores[] = 'La fecha de nacimiento no es válida.';
        }
        if ($madreId > 0 && !self::esHembraDeFinca($empresaId, $madreId)) {
            $errores[] = 'La madre seleccionada no es válida.';
        }

        $rutaFoto = null;
        if ($archivo !== null && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$rutaFoto, $errFoto] = self::guardarFoto($archivo);
            if ($errFoto !== null) {
                $errores[] = $errFoto;
            }
        }

        if ($errores !== []) {
            return $errores;
        }

        Database::connection()->prepare(
            'INSERT INTO animales
                (empresa_id, especie_id, nombre, sexo, fecha_nacimiento, madre_id, padre, foto, notas)
             VALUES (:e, :esp, :n, :s, :fn, :m, :p, :f, :no)'
        )->execute([
            'e'   => $empresaId,
            'esp' => $especieId,
            'n'   => $nombre,
            's'   => $sexo,
            'fn'  => $fechaNac !== '' ? $fechaNac : null,
            'm'   => $madreId > 0 ? $madreId : null,
            'p'   => $padre !== '' ? $padre : null,
            'f'   => $rutaFoto,
            'no'  => $notas !== '' ? $notas : null,
        ]);

        return [];
    }

    public static function cambiarEstado(int $empresaId, int $animalId, string $estado): void
    {
        if (!isset(self::ESTADOS[$estado])) {
            return;
        }
        Database::connection()
            ->prepare('UPDATE animales SET estado = :s WHERE animal_id = :id AND empresa_id = :e')
            ->execute(['s' => $estado, 'id' => $animalId, 'e' => $empresaId]);
    }

    public static function eliminar(int $empresaId, int $animalId): void
    {
        $animal = self::encontrar($empresaId, $animalId);
        if ($animal === null) {
            return;
        }
        Database::connection()
            ->prepare('DELETE FROM animales WHERE animal_id = :id AND empresa_id = :e')
            ->execute(['id' => $animalId, 'e' => $empresaId]);

        if (!empty($animal['foto'])) {
            $ruta = dirname(__DIR__) . '/' . $animal['foto'];
            if (is_file($ruta)) {
                @unlink($ruta);
            }
        }
    }

    // ----------------------------------------------------------------
    //  Subregistros
    // ----------------------------------------------------------------

    public static function agregarCelo(int $animalId, string $fecha, string $obs): bool
    {
        if (!self::fechaValida($fecha)) {
            return false;
        }
        Database::connection()
            ->prepare('INSERT INTO celo_registros (animal_id, fecha, observaciones) VALUES (:a, :f, :o)')
            ->execute(['a' => $animalId, 'f' => $fecha, 'o' => $obs !== '' ? $obs : null]);

        return true;
    }

    /** @return array<int, array<string,mixed>> */
    public static function listarCelo(int $animalId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT fecha, observaciones FROM celo_registros WHERE animal_id = :a ORDER BY fecha DESC'
        );
        $stmt->execute(['a' => $animalId]);

        return $stmt->fetchAll();
    }

    public static function agregarLeche(int $animalId, string $fecha, string $litros): bool
    {
        if (!self::fechaValida($fecha) || !is_numeric($litros) || (float) $litros < 0) {
            return false;
        }
        Database::connection()
            ->prepare('INSERT INTO produccion_leche (animal_id, fecha, litros) VALUES (:a, :f, :l)')
            ->execute(['a' => $animalId, 'f' => $fecha, 'l' => (float) $litros]);

        return true;
    }

    /** @return array<int, array<string,mixed>> */
    public static function listarLeche(int $animalId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT fecha, litros FROM produccion_leche WHERE animal_id = :a ORDER BY fecha DESC'
        );
        $stmt->execute(['a' => $animalId]);

        return $stmt->fetchAll();
    }

    public static function agregarIncidencia(int $animalId, array $datos): bool
    {
        $fecha = (string) ($datos['fecha'] ?? '');
        $tipo  = (string) ($datos['tipo'] ?? '');
        $desc  = trim((string) ($datos['descripcion'] ?? ''));
        $costo = trim((string) ($datos['costo'] ?? ''));

        $tiposValidos = ['vacuna', 'alimento', 'salud', 'otro'];
        if (!self::fechaValida($fecha) || !in_array($tipo, $tiposValidos, true) || $desc === '') {
            return false;
        }

        Database::connection()->prepare(
            'INSERT INTO incidencias (animal_id, fecha, tipo, descripcion, costo)
             VALUES (:a, :f, :t, :d, :c)'
        )->execute([
            'a' => $animalId,
            'f' => $fecha,
            't' => $tipo,
            'd' => $desc,
            'c' => ($costo !== '' && is_numeric($costo)) ? (float) $costo : null,
        ]);

        return true;
    }

    /** @return array<int, array<string,mixed>> */
    public static function listarIncidencias(int $animalId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT fecha, tipo, descripcion, costo FROM incidencias WHERE animal_id = :a ORDER BY fecha DESC'
        );
        $stmt->execute(['a' => $animalId]);

        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    //  Internos
    // ----------------------------------------------------------------

    /** @return array{0: ?string, 1: ?string} [rutaRelativa, error] */
    private static function guardarFoto(array $archivo): array
    {
        if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return [null, 'Error al subir la foto.'];
        }
        if (($archivo['size'] ?? 0) > self::FOTO_MAX) {
            return [null, 'La foto supera el tamaño máximo de 4 MB.'];
        }

        $info = @getimagesize($archivo['tmp_name']);
        if ($info === false || !isset(self::FOTO_TIPOS[$info[2]])) {
            return [null, 'La foto debe ser una imagen JPG, PNG o WEBP.'];
        }

        $ext     = self::FOTO_TIPOS[$info[2]];
        $dirAbs  = dirname(__DIR__) . '/' . self::FOTO_DIR;
        if (!is_dir($dirAbs) && !@mkdir($dirAbs, 0775, true) && !is_dir($dirAbs)) {
            return [null, 'No se pudo preparar la carpeta de fotos.'];
        }

        $nombre  = bin2hex(random_bytes(16)) . '.' . $ext;
        $destino = $dirAbs . '/' . $nombre;

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            return [null, 'No se pudo guardar la foto.'];
        }

        return [self::FOTO_DIR . '/' . $nombre, null];
    }

    private static function especieGanadoValida(int $empresaId, int $especieId): bool
    {
        if ($especieId <= 0) {
            return false;
        }
        $stmt = Database::connection()->prepare(
            "SELECT 1 FROM especies WHERE especie_id = :id AND empresa_id = :e AND tipo = 'ganado'"
        );
        $stmt->execute(['id' => $especieId, 'e' => $empresaId]);

        return (bool) $stmt->fetchColumn();
    }

    private static function esHembraDeFinca(int $empresaId, int $animalId): bool
    {
        $stmt = Database::connection()->prepare(
            "SELECT 1 FROM animales WHERE animal_id = :id AND empresa_id = :e AND sexo = 'H'"
        );
        $stmt->execute(['id' => $animalId, 'e' => $empresaId]);

        return (bool) $stmt->fetchColumn();
    }

    private static function fechaValida(string $fecha): bool
    {
        $d = \DateTimeImmutable::createFromFormat('Y-m-d', $fecha);

        return $d !== false && $d->format('Y-m-d') === $fecha;
    }
}
