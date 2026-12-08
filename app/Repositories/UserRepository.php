<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private static bool $activityColumnsChecked = false;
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

    public function findById(int $id): ?array
    {
        $this->ensureActivityColumns();

        $sql = 'SELECT u.id, u.id_rol, r.nombre AS rol_nombre, u.usuario, u.clave,
                    u.nombres, u.paterno, u.materno, u.obs, u.activo, u.vigencia,
                    u.ingresos, u.cambios, u.ultimo_ingreso
                FROM usuario u
                INNER JOIN rol r ON r.id = u.id_rol
                WHERE u.id = :id AND u.vigencia = 1
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function findAll(): array
    {
        $this->ensureActivityColumns();

        $sql = 'SELECT u.id, u.usuario, u.nombres, u.paterno, u.materno,
                    u.activo, u.ingresos, u.cambios, u.ultimo_ingreso, r.nombre AS rol_nombre
                FROM usuario u
                INNER JOIN rol r ON r.id = u.id_rol
                WHERE u.vigencia = 1
                ORDER BY (u.ultimo_ingreso IS NULL) ASC, u.ultimo_ingreso DESC, u.usuario ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function incrementLogins(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $this->ensureActivityColumns();
        try {
            $stmt = $this->db->prepare(
                'UPDATE usuario SET ingresos = ingresos + 1, ultimo_ingreso = :ultimo_ingreso WHERE id = :id AND vigencia = 1'
            );
            $stmt->execute([
                'ultimo_ingreso' => date('Y-m-d H:i:s'),
                'id'             => $userId,
            ]);
        } catch (\Throwable) {
        }
    }

    public function incrementChanges(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $this->ensureActivityColumns();
        try {
            $stmt = $this->db->prepare('UPDATE usuario SET cambios = cambios + 1 WHERE id = :id AND vigencia = 1');
            $stmt->execute(['id' => $userId]);
        } catch (\Throwable) {
        }
    }

    private function ensureActivityColumns(): void
    {
        if (self::$activityColumnsChecked) {
            return;
        }
        self::$activityColumnsChecked = true;
        try {
            $hasIngresos = $this->db->query("SHOW COLUMNS FROM `usuario` LIKE 'ingresos'")->fetch();
            if ($hasIngresos === false) {
                $this->db->exec('ALTER TABLE `usuario` ADD COLUMN `ingresos` INT NOT NULL DEFAULT 0 AFTER `obs`');
            }
            $hasCambios = $this->db->query("SHOW COLUMNS FROM `usuario` LIKE 'cambios'")->fetch();
            if ($hasCambios === false) {
                $this->db->exec('ALTER TABLE `usuario` ADD COLUMN `cambios` INT NOT NULL DEFAULT 0 AFTER `ingresos`');
            }
            $hasUltimoIngreso = $this->db->query("SHOW COLUMNS FROM `usuario` LIKE 'ultimo_ingreso'")->fetch();
            if ($hasUltimoIngreso === false) {
                $this->db->exec('ALTER TABLE `usuario` ADD COLUMN `ultimo_ingreso` DATETIME DEFAULT NULL AFTER `cambios`');
            }
        } catch (\Throwable) {
        }
    }

    public function getActiveRoles(): array
    {
        $this->ensureRole('Visualizador');

        $sql = 'SELECT id, nombre FROM rol WHERE activo = 1 AND vigencia = 1 ORDER BY id ASC';
        return $this->db->query($sql)->fetchAll();
    }

    private function ensureRole(string $roleName): void
    {
        try {
            $stmt = $this->db->prepare('SELECT id FROM rol WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1');
            $stmt->execute(['nombre' => $roleName]);
            if ($stmt->fetchColumn() !== false) {
                return;
            }

            $insert = $this->db->prepare(
                'INSERT INTO rol (nombre, activo, vigencia) VALUES (:nombre, 1, 1)'
            );
            $insert->execute(['nombre' => $roleName]);
        } catch (\Throwable) {
            // No interrumpir la carga si ocurre algún conflicto de restricción
        }
    }

    public function updateProfile(int $id, string $nombres, string $paterno, string $materno, int $modifiedBy, ?string $username = null): bool
    {
        if ($username !== null) {
            $sql = 'UPDATE usuario
                    SET usuario = :usuario,
                        nombres = :nombres,
                        paterno = :paterno,
                        materno = :materno,
                        fecha_mod = CURDATE(),
                        usuario_mod = :usuario_mod
                    WHERE id = :id AND vigencia = 1';

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'usuario'     => $username,
                'nombres'     => $nombres,
                'paterno'     => $paterno,
                'materno'     => $materno,
                'usuario_mod' => $modifiedBy,
                'id'          => $id,
            ]);
        }

        $sql = 'UPDATE usuario
                SET nombres = :nombres,
                    paterno = :paterno,
                    materno = :materno,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'nombres'     => $nombres,
            'paterno'     => $paterno,
            'materno'     => $materno,
            'usuario_mod' => $modifiedBy,
            'id'          => $id,
        ]);
    }

    public function updatePassword(int $id, string $newHash, int $modifiedBy): bool
    {
        $sql = 'UPDATE usuario
                SET clave = :clave,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'clave'       => $newHash,
            'usuario_mod' => $modifiedBy,
            'id'          => $id,
        ]);
    }

    public function updateByAdmin(int $id, array $data, int $modifiedBy): bool
    {
        $sql = 'UPDATE usuario
                SET id_rol = :id_rol,
                    usuario = :usuario,
                    nombres = :nombres,
                    paterno = :paterno,
                    materno = :materno,
                    obs = :obs,
                    activo = :activo,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id_rol'      => $data['id_rol'],
            'usuario'     => $data['usuario'],
            'nombres'     => $data['nombres'],
            'paterno'     => $data['paterno'],
            'materno'     => $data['materno'],
            'obs'         => $data['obs'],
            'activo'      => $data['activo'],
            'usuario_mod' => $modifiedBy,
            'id'          => $id,
        ]);
    }

    public function usernameExists(string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM usuario WHERE usuario = :usuario AND vigencia = 1';
        $params = ['usuario' => $username];

        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data, int $createdBy): int
    {
        $sql = 'INSERT INTO usuario (
                    id_rol, usuario, clave, nombres, paterno, materno,
                    obs, fecha_cre, usuario_cre, activo, vigencia
                ) VALUES (
                    :id_rol, :usuario, :clave, :nombres, :paterno, :materno,
                    :obs, CURDATE(), :usuario_cre, :activo, 1
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_rol'      => $data['id_rol'],
            'usuario'     => $data['usuario'],
            'clave'       => $data['clave'],
            'nombres'     => $data['nombres'],
            'paterno'     => $data['paterno'],
            'materno'     => $data['materno'],
            'obs'         => $data['obs'],
            'usuario_cre' => $createdBy,
            'activo'      => $data['activo'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findChangesByUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $events = [];
        $pushEvent = static function (
            array &$list,
            string $entity,
            string $action,
            string $label,
            ?string $dateRaw,
            int $recordId,
            string $code = '',
            ?string $url = null
        ): void {
            $raw = trim((string) ($dateRaw ?? ''));
            $ts  = $raw !== '' ? (strtotime($raw) ?: 0) : 0;
            $rel = \App\Core\TextFormat::relativeTime($raw !== '' ? $raw : null);

            $list[] = [
                'entity'        => $entity,
                'action'        => $action,
                'label'         => $label,
                'code'          => $code,
                'url'           => $url,
                'date_raw'      => $raw,
                'date_relative' => $rel['relative'],
                'date_exact'    => $rel['exact'],
                'ts'            => $ts,
                'record_id'     => $recordId,
            ];
        };

        // 1. Canciones
        try {
            $stmt = $this->db->prepare(
                'SELECT id, codigo, titulo, fecha_cre, usuario_cre, fecha_mod, usuario_mod, activo, vigencia
                 FROM cancion
                 WHERE usuario_cre = :u1 OR usuario_mod = :u2'
            );
            $stmt->execute(['u1' => $userId, 'u2' => $userId]);
            foreach ($stmt->fetchAll() as $r) {
                $id    = (int) $r['id'];
                $code  = (string) ($r['codigo'] ?? '');
                $title = \App\Core\TextFormat::songTitle((string) ($r['titulo'] ?? ''));
                $url   = '/songs/slides/' . $id;

                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Canción', 'Creó', $title, $r['fecha_cre'] ?? null, $id, $code, $url);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $isDeleted = (int) ($r['vigencia'] ?? 1) === 0 || (int) ($r['activo'] ?? 1) === 0;
                    $pushEvent($events, 'Canción', $isDeleted ? 'Eliminó' : 'Editó', $title, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id, $code, $url);
                }
            }
        } catch (\Throwable) {
        }

        // 2. Autores / Intérpretes
        try {
            $stmt = $this->db->prepare(
                'SELECT id, nombre, fecha_cre, usuario_cre, fecha_mod, usuario_mod, vigencia
                 FROM autor
                 WHERE usuario_cre = :u1 OR usuario_mod = :u2'
            );
            $stmt->execute(['u1' => $userId, 'u2' => $userId]);
            foreach ($stmt->fetchAll() as $r) {
                $id   = (int) $r['id'];
                $name = (string) ($r['nombre'] ?? '');
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Autor', 'Creó', $name, $r['fecha_cre'] ?? null, $id);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $isDeleted = (int) ($r['vigencia'] ?? 1) === 0;
                    $pushEvent($events, 'Autor', $isDeleted ? 'Eliminó' : 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id);
                }
            }
        } catch (\Throwable) {
        }

        // 3. Tags / Tópicos
        try {
            $stmt = $this->db->prepare(
                'SELECT id, nombre, fecha_cre, usuario_cre, fecha_mod, usuario_mod, vigencia
                 FROM tag
                 WHERE usuario_cre = :u1 OR usuario_mod = :u2'
            );
            $stmt->execute(['u1' => $userId, 'u2' => $userId]);
            foreach ($stmt->fetchAll() as $r) {
                $id   = (int) $r['id'];
                $name = '#' . (string) ($r['nombre'] ?? '');
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Tag', 'Creó', $name, $r['fecha_cre'] ?? null, $id);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $isDeleted = (int) ($r['vigencia'] ?? 1) === 0;
                    $pushEvent($events, 'Tag', $isDeleted ? 'Eliminó' : 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id);
                }
            }
        } catch (\Throwable) {
        }

        // 4. Tipos de Canción
        try {
            $stmt = $this->db->prepare(
                'SELECT id, nombre, fecha_cre, usuario_cre, fecha_mod, usuario_mod, vigencia
                 FROM tipo_cancion
                 WHERE usuario_cre = :u1 OR usuario_mod = :u2'
            );
            $stmt->execute(['u1' => $userId, 'u2' => $userId]);
            foreach ($stmt->fetchAll() as $r) {
                $id   = (int) $r['id'];
                $name = (string) ($r['nombre'] ?? '');
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Tipo', 'Creó', $name, $r['fecha_cre'] ?? null, $id);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $isDeleted = (int) ($r['vigencia'] ?? 1) === 0;
                    $pushEvent($events, 'Tipo', $isDeleted ? 'Eliminó' : 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id);
                }
            }
        } catch (\Throwable) {
        }

        // 5. Parámetros
        try {
            $stmt = $this->db->prepare(
                'SELECT id, clave, fecha_cre, usuario_cre, fecha_mod, usuario_mod
                 FROM parametro
                 WHERE usuario_cre = :u1 OR usuario_mod = :u2'
            );
            $stmt->execute(['u1' => $userId, 'u2' => $userId]);
            foreach ($stmt->fetchAll() as $r) {
                $id   = (int) $r['id'];
                $name = (string) ($r['clave'] ?? '');
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Parámetro', 'Creó', $name, $r['fecha_cre'] ?? null, $id);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $pushEvent($events, 'Parámetro', 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id);
                }
            }
        } catch (\Throwable) {
        }

        // 6. Usuarios
        try {
            $stmt = $this->db->prepare(
                'SELECT id, usuario, nombres, paterno, fecha_cre, usuario_cre, fecha_mod, usuario_mod
                 FROM usuario
                 WHERE usuario_cre = :u1 OR usuario_mod = :u2'
            );
            $stmt->execute(['u1' => $userId, 'u2' => $userId]);
            foreach ($stmt->fetchAll() as $r) {
                $id       = (int) $r['id'];
                $fullName = trim(($r['nombres'] ?? '') . ' ' . ($r['paterno'] ?? ''));
                $label    = $fullName !== '' ? ($fullName . ' (@' . ($r['usuario'] ?? '') . ')') : ('@' . ($r['usuario'] ?? ''));
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Usuario', 'Creó', $label, $r['fecha_cre'] ?? null, $id);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $pushEvent($events, 'Usuario', 'Editó', $label, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id);
                }
            }
        } catch (\Throwable) {
        }

        // 7. Iglesia
        try {
            $stmt = $this->db->prepare(
                'SELECT id, nombre, fecha_cre, usuario_cre, fecha_mod, usuario_mod
                 FROM iglesia
                 WHERE usuario_cre = :u1 OR usuario_mod = :u2'
            );
            $stmt->execute(['u1' => $userId, 'u2' => $userId]);
            foreach ($stmt->fetchAll() as $r) {
                $id   = (int) $r['id'];
                $name = (string) ($r['nombre'] ?? 'Datos de Iglesia');
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Iglesia', 'Creó', $name, $r['fecha_cre'] ?? null, $id);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $pushEvent($events, 'Iglesia', 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id);
                }
            }
        } catch (\Throwable) {
        }

        usort($events, static function (array $a, array $b): int {
            return ($b['ts'] <=> $a['ts'])
                ?: strcmp($b['date_raw'], $a['date_raw'])
                ?: ($b['record_id'] <=> $a['record_id']);
        });

        return array_map(static function (array $e): array {
            unset($e['ts'], $e['record_id']);
            return $e;
        }, $events);
    }

}
