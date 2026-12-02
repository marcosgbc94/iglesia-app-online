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
            $sql = 'SELECT id, codigo, nombre, archivo
                    FROM biblia
                    WHERE activo = 1 AND vigencia = 1
                    ORDER BY nombre ASC';
            return $this->db->query($sql)->fetchAll();
        } catch (Throwable) {
            return $this->fallbackFromFilesystem();
        }
    }

    public function findByCode(string $code): ?array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT id, codigo, nombre, archivo
                 FROM biblia
                 WHERE codigo = :codigo AND activo = 1 AND vigencia = 1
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
                'id'      => $id++,
                'codigo'  => $code,
                'nombre'  => strtoupper($code),
                'archivo' => $basename,
            ];
        }

        return $result;
    }
}
