<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class BackupService
{
    private PDO $db;

    /**
     * Orden respetando dependencias de claves foráneas (padres antes que hijos)
     */
    private const TABLES = [
        'rol',
        'usuario',
        'tipo_cancion',
        'autor',
        'cancion',
        'autor_cancion',
        'cancion_mix',
    ];

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getTablesSummary(): array
    {
        $summary = [];

        foreach (self::TABLES as $table) {
            $count = (int) $this->db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            $summary[] = [
                'table' => $table,
                'rows'  => $count,
            ];
        }

        return $summary;
    }

    public function generateSqlDump(bool $includeUsers = false): string
    {
        $tablesToExport = $includeUsers
            ? self::TABLES
            : ['tipo_cancion', 'autor', 'cancion', 'autor_cancion', 'cancion_mix'];

        $lines = [];
        $lines[] = '-- ==========================================================';
        $lines[] = '-- Respaldo SQL - Sistema Cancionero';
        $lines[] = '-- Generado el: ' . date('Y-m-d H:i:s');
        $lines[] = '-- ==========================================================';
        $lines[] = '';
        $lines[] = 'SET NAMES utf8mb4;';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $lines[] = '';

        foreach ($tablesToExport as $table) {
            $lines[] = "-- ----------------------------------------------------------";
            $lines[] = "-- Estructura y datos de la tabla `{$table}`";
            $lines[] = "-- ----------------------------------------------------------";
            $lines[] = "DROP TABLE IF EXISTS `{$table}`;";

            $createStmt = $this->db->query("SHOW CREATE TABLE `{$table}`")->fetch();
            $lines[] = ($createStmt['Create Table'] ?? '') . ';';
            $lines[] = '';

            $rows = $this->db->query("SELECT * FROM `{$table}`")->fetchAll();

            if (!empty($rows)) {
                $columns = array_keys($rows[0]);
                $colList = '`' . implode('`, `', $columns) . '`';

                foreach ($rows as $row) {
                    $values = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $values[] = 'NULL';
                        } elseif (is_int($val) || is_float($val)) {
                            $values[] = (string) $val;
                        } else {
                            $values[] = $this->db->quote((string) $val);
                        }
                    }

                    $lines[] = "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $values) . ");";
                }

                $lines[] = '';
            }
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        return implode("\n", $lines);
    }
}
