<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class BibleRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAllActive(): array
    {
        try {
            $sql = 'SELECT b.id, b.codigo, b.nombre, b.archivo, b.id_idioma,
                           COALESCE(i.nombre, \'Español\') AS idioma_nombre
                    FROM biblia b
                    LEFT JOIN idioma i ON i.id = b.id_idioma AND i.vigencia = 1
                    WHERE b.activo = 1 AND b.vigencia = 1
                    ORDER BY (LOWER(COALESCE(i.nombre, \'Español\')) = LOWER(\'Español\')) DESC,
                             idioma_nombre ASC,
                             b.nombre ASC';
            return $this->db->query($sql)->fetchAll();
        } catch (Throwable) {
            return $this->fallbackFromFilesystem();
        }
    }

    public function findByCode(string $code): ?array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT b.id, b.codigo, b.nombre, b.archivo, b.id_idioma,
                        COALESCE(i.nombre, \'Español\') AS idioma_nombre
                 FROM biblia b
                 LEFT JOIN idioma i ON i.id = b.id_idioma AND i.vigencia = 1
                 WHERE b.codigo = :codigo AND b.activo = 1 AND b.vigencia = 1
                 LIMIT 1'
            );
            $stmt->execute(['codigo' => $code]);
            $row = $stmt->fetch();

            return $row !== false ? $row : null;
        } catch (Throwable) {
            foreach ($this->fallbackFromFilesystem() as $item) {
                if (strtolower($item['codigo']) === strtolower($code)) {
                    return $item;
                }
            }
            return null;
        }
    }

    public function findAllForAdmin(): array
    {
        try {
            $sql = 'SELECT b.id, b.codigo, b.nombre, b.archivo, b.id_idioma,
                           COALESCE(i.nombre, \'Español\') AS idioma_nombre,
                           b.activo, b.vigencia
                    FROM biblia b
                    LEFT JOIN idioma i ON i.id = b.id_idioma AND i.vigencia = 1
                    WHERE b.vigencia = 1
                    ORDER BY b.activo DESC,
                             (LOWER(COALESCE(i.nombre, \'Español\')) = LOWER(\'Español\')) DESC,
                             idioma_nombre ASC,
                             b.nombre ASC';
            return $this->db->query($sql)->fetchAll();
        } catch (Throwable) {
            return array_map(static function (array $item): array {
                $item['activo']   = 1;
                $item['vigencia'] = 1;
                return $item;
            }, $this->fallbackFromFilesystem());
        }
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, codigo, nombre, archivo, id_idioma, activo, vigencia
             FROM biblia
             WHERE id = :id AND vigencia = 1
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        if ($excludeId !== null && $excludeId > 0) {
            $stmt = $this->db->prepare(
                'SELECT 1 FROM biblia WHERE LOWER(codigo) = LOWER(:codigo) AND vigencia = 1 AND id <> :id LIMIT 1'
            );
            $stmt->execute(['codigo' => $code, 'id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT 1 FROM biblia WHERE LOWER(codigo) = LOWER(:codigo) AND vigencia = 1 LIMIT 1'
            );
            $stmt->execute(['codigo' => $code]);
        }

        return $stmt->fetchColumn() !== false;
    }

    public function countActive(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) FROM biblia WHERE activo = 1 AND vigencia = 1');
        return (int) $stmt->fetchColumn();
    }

    public function countByFilename(string $filename, ?int $excludeId = null): int
    {
        if ($excludeId !== null && $excludeId > 0) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM biblia WHERE archivo = :archivo AND vigencia = 1 AND id <> :id'
            );
            $stmt->execute(['archivo' => $filename, 'id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM biblia WHERE archivo = :archivo AND vigencia = 1'
            );
            $stmt->execute(['archivo' => $filename]);
        }
        return (int) $stmt->fetchColumn();
    }

    public function create(string $codigo, string $nombre, string $archivo, int $activo = 1, ?int $idiomaId = null): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO biblia (codigo, nombre, id_idioma, archivo, activo, vigencia)
             VALUES (:codigo, :nombre, :id_idioma, :archivo, :activo, 1)'
        );
        $stmt->execute([
            'codigo'    => $codigo,
            'nombre'    => $nombre,
            'id_idioma' => $idiomaId,
            'archivo'   => $archivo,
            'activo'    => $activo ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $codigo, string $nombre, ?string $archivo = null, ?int $idiomaId = null): bool
    {
        if ($archivo !== null) {
            $stmt = $this->db->prepare(
                'UPDATE biblia
                 SET codigo = :codigo, nombre = :nombre, id_idioma = :id_idioma, archivo = :archivo
                 WHERE id = :id AND vigencia = 1'
            );
            return $stmt->execute([
                'codigo'    => $codigo,
                'nombre'    => $nombre,
                'id_idioma' => $idiomaId,
                'archivo'   => $archivo,
                'id'        => $id,
            ]);
        }

        $stmt = $this->db->prepare(
            'UPDATE biblia
             SET codigo = :codigo, nombre = :nombre, id_idioma = :id_idioma
             WHERE id = :id AND vigencia = 1'
        );
        return $stmt->execute([
            'codigo'    => $codigo,
            'nombre'    => $nombre,
            'id_idioma' => $idiomaId,
            'id'        => $id,
        ]);
    }

    public function setActive(int $id, bool $active): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE biblia SET activo = :activo WHERE id = :id AND vigencia = 1'
        );
        return $stmt->execute([
            'activo' => $active ? 1 : 0,
            'id'     => $id,
        ]);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE biblia SET activo = 0, vigencia = 0 WHERE id = :id AND vigencia = 1'
        );
        return $stmt->execute(['id' => $id]);
    }

    private function fallbackFromFilesystem(): array
    {
        $baseDir   = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $biblesDir = $baseDir . '/storage/bibles';
        if (!is_dir($biblesDir)) {
            return [];
        }

        $files  = glob($biblesDir . '/*.json') ?: [];
        $result = [];
        $id     = 1;

        foreach ($files as $file) {
            $basename = basename($file);
            $code     = pathinfo($basename, PATHINFO_FILENAME);
            $result[] = [
                'id'            => $id++,
                'codigo'        => $code,
                'nombre'        => strtoupper($code),
                'archivo'       => $basename,
                'id_idioma'     => null,
                'idioma_nombre' => 'Español',
            ];
        }

        return $result;
    }
}
