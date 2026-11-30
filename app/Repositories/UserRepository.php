<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByUsername(string $username): ?array
    {
        $sql = 'SELECT 
                    u.id,
                    u.id_rol,
                    r.nombre AS rol_nombre,
                    u.usuario,
                    u.clave,
                    u.nombres,
                    u.paterno,
                    u.materno,
                    u.activo,
                    u.vigencia
                FROM usuario u
                INNER JOIN rol r ON r.id = u.id_rol
                WHERE u.usuario = :usuario
                  AND u.vigencia = 1
                  AND r.vigencia = 1
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario' => $username]);

        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }
}
