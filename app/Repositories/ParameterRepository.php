<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class ParameterRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(): array
    {
        try {
            $sql = 'SELECT id, clave, valor, descripcion, fecha_mod
                    FROM parametro
                    WHERE activo = 1 AND vigencia = 1
                    ORDER BY id ASC';
            return $this->db->query($sql)->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    public function findById(int $id): ?array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT id, clave, valor, descripcion
                 FROM parametro
                 WHERE id = :id AND activo = 1 AND vigencia = 1
                 LIMIT 1'
            );
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();

            return $row !== false ? $row : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function updateValue(int $id, string $value, int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE parametro
             SET valor = :valor,
                 fecha_mod = NOW(),
                 usuario_mod = :usuario_mod
             WHERE id = :id AND vigencia = 1'
        );
        $stmt->execute([
            'valor'       => $value,
            'usuario_mod' => $userId,
            'id'          => $id,
        ]);
    }

    public function getValue(string $key, ?string $default = null): ?string
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT valor FROM parametro WHERE clave = :clave AND activo = 1 AND vigencia = 1 LIMIT 1'
            );
            $stmt->execute(['clave' => $key]);
            $value = $stmt->fetchColumn();

            return $value !== false ? (string) $value : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public function getInt(string $key, int $default): int
    {
        $raw = $this->getValue($key);
        if ($raw === null || !is_numeric(trim($raw))) {
            return $default;
        }

        return max(0, (int) trim($raw));
    }

    public function ensureDefault(string $key, string $defaultValue, string $description): void
    {
        try {
            $stmt = $this->db->prepare('SELECT id FROM parametro WHERE clave = :clave LIMIT 1');
            $stmt->execute(['clave' => $key]);
            if ($stmt->fetchColumn() !== false) {
                return;
            }

            $insert = $this->db->prepare(
                'INSERT INTO parametro (clave, valor, descripcion, activo, vigencia)
                 VALUES (:clave, :valor, :descripcion, 1, 1)'
            );
            $insert->execute([
                'clave'       => $key,
                'valor'       => $defaultValue,
                'descripcion' => $description,
            ]);
        } catch (Throwable) {
            // No bloquear la vista si la tabla aún no existe
        }
    }
}
