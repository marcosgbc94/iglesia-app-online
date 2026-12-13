<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private static bool $activityColumnsChecked = false;
    private static bool $personalRoleChecked = false;
    private static bool $legalColumnsChecked = false;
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
                    COALESCE(r.nombre, \'\') AS rol_nombre,
                    u.usuario,
                    u.clave,
                    u.nombres,
                    u.paterno,
                    u.materno,
                    u.activo,
                    u.vigencia
                FROM usuario u
                LEFT JOIN rol r ON r.id = u.id_rol AND r.vigencia = 1
                WHERE u.usuario = :usuario
                  AND u.vigencia = 1
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario' => $username]);

        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function findById(int $id): ?array
    {
        $this->ensureActivityColumns();

        $sql = 'SELECT u.id, u.id_rol, COALESCE(r.nombre, \'\') AS rol_nombre, u.usuario, u.clave,
                    u.nombres, u.paterno, u.materno, u.obs, u.activo, u.vigencia,
                    u.ingresos, u.cambios, u.ultimo_ingreso
                FROM usuario u
                LEFT JOIN rol r ON r.id = u.id_rol AND r.vigencia = 1
                WHERE u.id = :id AND u.vigencia = 1
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function findAll(?int $churchId = null, bool $onlyPersonal = false): array
    {
        $this->ensureActivityColumns();

        if ($onlyPersonal) {
            $sql = 'SELECT
                        u.id,
                        u.usuario,
                        u.nombres,
                        u.paterno,
                        u.materno,
                        u.activo,
                        u.ingresos,
                        u.cambios,
                        u.ultimo_ingreso,
                        \'Personal\' AS rol_nombre,
                        MAX(up.activo) AS perfil_activo
                    FROM usuario u
                    INNER JOIN usuario_perfil up ON up.id_usuario = u.id AND up.vigencia = 1
                    INNER JOIN rol r ON r.id = up.id_rol AND r.vigencia = 1 AND r.ambito = \'PERSONAL\'
                    WHERE u.vigencia = 1
                    GROUP BY u.id, u.usuario, u.nombres, u.paterno, u.materno, u.activo, u.ingresos, u.cambios, u.ultimo_ingreso
                    ORDER BY (u.ultimo_ingreso IS NULL) ASC, u.ultimo_ingreso DESC, u.usuario ASC';

            return $this->db->query($sql)->fetchAll();
        }

        if ($churchId !== null) {
            $sql = 'SELECT
                        u.id,
                        u.usuario,
                        u.nombres,
                        u.paterno,
                        u.materno,
                        u.activo,
                        u.ingresos,
                        u.cambios,
                        u.ultimo_ingreso,
                        GROUP_CONCAT(DISTINCT r.nombre ORDER BY r.id ASC SEPARATOR ", ") AS rol_nombre,
                        MAX(up.activo) AS perfil_activo
                    FROM usuario u
                    INNER JOIN usuario_perfil up ON up.id_usuario = u.id AND up.vigencia = 1 AND up.id_iglesia = :church_id
                    INNER JOIN rol r ON r.id = up.id_rol AND r.vigencia = 1
                    WHERE u.vigencia = 1
                    GROUP BY u.id, u.usuario, u.nombres, u.paterno, u.materno, u.activo, u.ingresos, u.cambios, u.ultimo_ingreso
                    ORDER BY (u.ultimo_ingreso IS NULL) ASC, u.ultimo_ingreso DESC, u.usuario ASC';

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['church_id' => $churchId]);
            return $stmt->fetchAll();
        }

        $sql = 'SELECT
                    u.id,
                    u.usuario,
                    u.nombres,
                    u.paterno,
                    u.materno,
                    u.activo,
                    u.ingresos,
                    u.cambios,
                    u.ultimo_ingreso,
                    COALESCE(
                        GROUP_CONCAT(
                            DISTINCT CASE
                                WHEN r.ambito = \'GLOBAL\' THEN r.nombre
                                WHEN r.ambito = \'PERSONAL\' THEN \'Personal\'
                                ELSE CONCAT(r.nombre, \' · \', COALESCE(i.nombre, \'Iglesia\'))
                            END
                            ORDER BY (r.ambito = \'GLOBAL\') DESC, (r.ambito = \'PERSONAL\') DESC, i.nombre ASC, r.id ASC
                            SEPARATOR "||"
                        ),
                        \'\'
                    ) AS profiles_summary,
                    COALESCE(GROUP_CONCAT(DISTINCT up.id_iglesia ORDER BY up.id_iglesia ASC SEPARATOR ","), \'\') AS church_ids_csv,
                    MAX(CASE WHEN r.ambito = \'GLOBAL\' THEN 1 ELSE 0 END) AS has_global_profile,
                    MAX(CASE WHEN r.ambito = \'PERSONAL\' THEN 1 ELSE 0 END) AS has_personal_profile,
                    COUNT(DISTINCT CASE WHEN up.activo = 1 THEN up.id END) AS active_profiles_count
                FROM usuario u
                LEFT JOIN usuario_perfil up ON up.id_usuario = u.id AND up.vigencia = 1
                LEFT JOIN rol r ON r.id = up.id_rol AND r.vigencia = 1
                LEFT JOIN iglesia i ON i.id = up.id_iglesia AND i.vigencia = 1
                WHERE u.vigencia = 1
                GROUP BY u.id, u.usuario, u.nombres, u.paterno, u.materno, u.activo, u.ingresos, u.cambios, u.ultimo_ingreso
                ORDER BY (u.ultimo_ingreso IS NULL) ASC, u.ultimo_ingreso DESC, u.usuario ASC';

        $rows = $this->db->query($sql)->fetchAll();
        foreach ($rows as &$row) {
            $summary = trim((string) ($row['profiles_summary'] ?? ''));
            $row['profiles_list'] = $summary !== '' ? explode('||', $summary) : [];
            $row['rol_nombre']    = !empty($row['profiles_list']) ? implode(', ', $row['profiles_list']) : 'Sin perfil';
        }
        unset($row);

        return $rows;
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

    private function ensurePersonalRole(): void
    {
        if (self::$personalRoleChecked) {
            return;
        }
        self::$personalRoleChecked = true;
        try {
            $exists = $this->db->query(
                "SELECT id FROM rol WHERE ambito = 'PERSONAL' AND vigencia = 1 LIMIT 1"
            )->fetch();
            if ($exists === false) {
                $this->db->exec(
                    "INSERT INTO rol (nombre, ambito, activo, vigencia) VALUES ('Personal', 'PERSONAL', 1, 1)"
                );
            }
        } catch (\Throwable) {
        }
    }

    public function ensureLegalColumns(): void
    {
        if (self::$legalColumnsChecked) {
            return;
        }
        self::$legalColumnsChecked = true;
        try {
            $hasVersion = $this->db->query("SHOW COLUMNS FROM `usuario` LIKE 'terminos_version'")->fetch();
            if ($hasVersion === false) {
                $this->db->exec('ALTER TABLE `usuario` ADD COLUMN `terminos_version` VARCHAR(20) DEFAULT NULL AFTER `ultimo_ingreso`');
            }
            $hasAcceptedAt = $this->db->query("SHOW COLUMNS FROM `usuario` LIKE 'terminos_aceptados_en'")->fetch();
            if ($hasAcceptedAt === false) {
                $this->db->exec('ALTER TABLE `usuario` ADD COLUMN `terminos_aceptados_en` DATETIME DEFAULT NULL AFTER `terminos_version`');
            }
            $hasIp = $this->db->query("SHOW COLUMNS FROM `usuario` LIKE 'terminos_ip'")->fetch();
            if ($hasIp === false) {
                $this->db->exec('ALTER TABLE `usuario` ADD COLUMN `terminos_ip` VARCHAR(45) DEFAULT NULL AFTER `terminos_aceptados_en`');
            }
        } catch (\Throwable) {
        }
    }

    public function recordTermsAcceptance(int $userId, string $version, ?string $ip = null): void
    {
        if ($userId <= 0) {
            return;
        }
        $cleanIp = $ip !== null ? mb_substr(trim($ip), 0, 45, 'UTF-8') : null;
        $stmt    = $this->db->prepare(
            'UPDATE usuario
             SET terminos_version = :version,
                 terminos_aceptados_en = :aceptados_en,
                 terminos_ip = :ip
             WHERE id = :id AND vigencia = 1'
        );
        $stmt->execute([
            'version'      => mb_substr(trim($version), 0, 20, 'UTF-8'),
            'aceptados_en' => date('Y-m-d H:i:s'),
            'ip'           => $cleanIp !== '' ? $cleanIp : null,
            'id'           => $userId,
        ]);
    }

    public function getActiveRoles(?string $scope = null): array
    {
        $this->ensurePersonalRole();

        $sql    = 'SELECT id, nombre, ambito FROM rol WHERE activo = 1 AND vigencia = 1';
        $params = [];
        if ($scope !== null && in_array(strtoupper($scope), ['GLOBAL', 'PERSONAL', 'IGLESIA'], true)) {
            $sql .= ' AND ambito = :ambito';
            $params['ambito'] = strtoupper($scope);
        }
        $sql .= ' ORDER BY (ambito = \'GLOBAL\') DESC, (ambito = \'PERSONAL\') DESC, id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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
        $sql    = 'SELECT COUNT(*) FROM usuario WHERE usuario = :usuario AND vigencia = 1';
        $params = ['usuario' => $username];

        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data, ?int $createdBy = null): int
    {
        $sql = 'INSERT INTO usuario (
                    uuid, id_rol, usuario, clave, nombres, paterno, materno,
                    obs, fecha_cre, usuario_cre, activo, vigencia
                ) VALUES (
                    :uuid, :id_rol, :usuario, :clave, :nombres, :paterno, :materno,
                    :obs, CURDATE(), :usuario_cre, :activo, 1
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid'        => \App\Core\Uuid::v4(),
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

    public function findChangesByUser(int $userId, ?int $churchId = null, ?int $personalOwnerId = null): array
    {
        if ($userId <= 0) {
            return [];
        }

        $events    = [];
        $pushEvent = static function (
            array &$list,
            string $entity,
            string $action,
            string $label,
            ?string $dateRaw,
            int $recordId,
            string $code = '',
            ?string $url = null,
            string $scopeLabel = 'Global',
            bool $isGlobal = true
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
                'scope_label'   => $scopeLabel,
                'is_global'     => $isGlobal,
                'date_raw'      => $raw,
                'date_relative' => $rel['relative'],
                'date_exact'    => $rel['exact'],
                'ts'            => $ts,
                'record_id'     => $recordId,
            ];
        };

        $churchFilterSql = static function (string $alias) use ($churchId, $personalOwnerId): string {
            if ($personalOwnerId !== null) {
                return " AND {$alias}.id_iglesia IS NULL AND {$alias}.usuario_cre = :personal_owner_id";
            }
            return $churchId !== null ? " AND {$alias}.id_iglesia = :church_id" : '';
        };
        $baseParams = ['u1' => $userId, 'u2' => $userId];
        if ($personalOwnerId !== null) {
            $baseParams['personal_owner_id'] = $personalOwnerId;
        } elseif ($churchId !== null) {
            $baseParams['church_id'] = $churchId;
        }

        // 1. Canciones
        try {
            $stmt = $this->db->prepare(
                'SELECT c.id, c.id_iglesia, c.codigo, c.titulo, c.fecha_cre, c.usuario_cre, c.fecha_mod, c.usuario_mod, c.activo, c.vigencia,
                        COALESCE(i.nombre, \'Personal\') AS iglesia_nombre
                 FROM cancion c
                 LEFT JOIN iglesia i ON i.id = c.id_iglesia
                 WHERE (c.usuario_cre = :u1 OR c.usuario_mod = :u2)' . $churchFilterSql('c')
            );
            $stmt->execute($baseParams);
            foreach ($stmt->fetchAll() as $r) {
                $id         = (int) $r['id'];
                $code       = (string) ($r['codigo'] ?? '');
                $title      = \App\Core\TextFormat::songTitle((string) ($r['titulo'] ?? ''));
                $url        = '/songs/slides/' . $id;
                $churchName = $r['id_iglesia'] === null ? 'Personal' : (trim((string) ($r['iglesia_nombre'] ?? '')) ?: 'Iglesia');

                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Canción', 'Creó', $title, $r['fecha_cre'] ?? null, $id, $code, $url, $churchName, false);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $isDeleted = (int) ($r['vigencia'] ?? 1) === 0 || (int) ($r['activo'] ?? 1) === 0;
                    $pushEvent($events, 'Canción', $isDeleted ? 'Eliminó' : 'Editó', $title, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id, $code, $url, $churchName, false);
                }
            }
        } catch (\Throwable) {
        }

        // 2. Autores / Intérpretes
        try {
            $stmt = $this->db->prepare(
                'SELECT a.id, a.id_iglesia, a.nombre, a.fecha_cre, a.usuario_cre, a.fecha_mod, a.usuario_mod, a.vigencia,
                        COALESCE(i.nombre, \'Personal\') AS iglesia_nombre
                 FROM autor a
                 LEFT JOIN iglesia i ON i.id = a.id_iglesia
                 WHERE (a.usuario_cre = :u1 OR a.usuario_mod = :u2)' . $churchFilterSql('a')
            );
            $stmt->execute($baseParams);
            foreach ($stmt->fetchAll() as $r) {
                $id         = (int) $r['id'];
                $name       = (string) ($r['nombre'] ?? '');
                $churchName = $r['id_iglesia'] === null ? 'Personal' : (trim((string) ($r['iglesia_nombre'] ?? '')) ?: 'Iglesia');
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Autor', 'Creó', $name, $r['fecha_cre'] ?? null, $id, '', null, $churchName, false);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $isDeleted = (int) ($r['vigencia'] ?? 1) === 0;
                    $pushEvent($events, 'Autor', $isDeleted ? 'Eliminó' : 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id, '', null, $churchName, false);
                }
            }
        } catch (\Throwable) {
        }

        // 3. Tags / Tópicos
        try {
            $stmt = $this->db->prepare(
                'SELECT t.id, t.id_iglesia, t.nombre, t.fecha_cre, t.usuario_cre, t.fecha_mod, t.usuario_mod, t.vigencia,
                        COALESCE(i.nombre, \'Personal\') AS iglesia_nombre
                 FROM tag t
                 LEFT JOIN iglesia i ON i.id = t.id_iglesia
                 WHERE (t.usuario_cre = :u1 OR t.usuario_mod = :u2)' . $churchFilterSql('t')
            );
            $stmt->execute($baseParams);
            foreach ($stmt->fetchAll() as $r) {
                $id         = (int) $r['id'];
                $name       = '#' . (string) ($r['nombre'] ?? '');
                $churchName = $r['id_iglesia'] === null ? 'Personal' : (trim((string) ($r['iglesia_nombre'] ?? '')) ?: 'Iglesia');
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Tag', 'Creó', $name, $r['fecha_cre'] ?? null, $id, '', null, $churchName, false);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $isDeleted = (int) ($r['vigencia'] ?? 1) === 0;
                    $pushEvent($events, 'Tag', $isDeleted ? 'Eliminó' : 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id, '', null, $churchName, false);
                }
            }
        } catch (\Throwable) {
        }

        if ($personalOwnerId !== null) {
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

        // 4. Parámetros
        try {
            $stmt = $this->db->prepare(
                'SELECT p.id, p.clave, p.fecha_cre, p.usuario_cre, p.fecha_mod, p.usuario_mod,
                        COALESCE(i.nombre, \'Iglesia\') AS iglesia_nombre
                 FROM parametro p
                 LEFT JOIN iglesia i ON i.id = p.id_iglesia
                 WHERE (p.usuario_cre = :u1 OR p.usuario_mod = :u2)' . $churchFilterSql('p')
            );
            $stmt->execute($baseParams);
            foreach ($stmt->fetchAll() as $r) {
                $id         = (int) $r['id'];
                $name       = (string) ($r['clave'] ?? '');
                $churchName = trim((string) ($r['iglesia_nombre'] ?? '')) ?: 'Iglesia';
                if ((int) ($r['usuario_cre'] ?? 0) === $userId) {
                    $pushEvent($events, 'Parámetro', 'Creó', $name, $r['fecha_cre'] ?? null, $id, '', null, $churchName, false);
                }
                if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                    $pushEvent($events, 'Parámetro', 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id, '', null, $churchName, false);
                }
            }
        } catch (\Throwable) {
        }

        // 5. Tipos e Iglesias (ámbito global)
        if ($churchId === null) {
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
                        $pushEvent($events, 'Tipo', 'Creó', $name, $r['fecha_cre'] ?? null, $id, '', null, 'Global', true);
                    }
                    if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                        $isDeleted = (int) ($r['vigencia'] ?? 1) === 0;
                        $pushEvent($events, 'Tipo', $isDeleted ? 'Eliminó' : 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id, '', null, 'Global', true);
                    }
                }
            } catch (\Throwable) {
            }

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
                        $pushEvent($events, 'Iglesia', 'Creó', $name, $r['fecha_cre'] ?? null, $id, '', null, 'Global', true);
                    }
                    if ((int) ($r['usuario_mod'] ?? 0) === $userId) {
                        $pushEvent($events, 'Iglesia', 'Editó', $name, $r['fecha_mod'] ?? ($r['fecha_cre'] ?? null), $id, '', null, 'Global', true);
                    }
                }
            } catch (\Throwable) {
            }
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

    /**
     * Baja lógica de un usuario y sus perfiles asociados (conserva historial de canciones y auditoría).
     */
    public function softDelete(int $userId, int $actorId): void
    {
        $stmtProfiles = $this->db->prepare(
            'UPDATE usuario_perfil
             SET activo = 0, vigencia = 0, fecha_mod = NOW(), usuario_mod = :actor
             WHERE id_usuario = :id AND vigencia = 1'
        );
        $stmtProfiles->execute([
            'actor' => $actorId,
            'id'    => $userId,
        ]);

        $stmtUser = $this->db->prepare(
            'UPDATE usuario
             SET activo = 0, vigencia = 0, fecha_mod = NOW(), usuario_mod = :actor
             WHERE id = :id AND vigencia = 1'
        );
        $stmtUser->execute([
            'actor' => $actorId,
            'id'    => $userId,
        ]);
    }
}
