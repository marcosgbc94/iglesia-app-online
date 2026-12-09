<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

final class TenantMigration
{
    private static bool $executed = false;

    public static function ensure(PDO $db): void
    {
        if (self::$executed) {
            return;
        }
        self::$executed = true;

        try {
            // Fast-path check: if usuario_perfil exists and cancion already has id_iglesia, skip heavy DDL checks
            $hasProfileTable = $db->query("SHOW TABLES LIKE 'usuario_perfil'")->fetch() !== false;
            $hasCancionChurch = $db->query("SHOW COLUMNS FROM `cancion` LIKE 'id_iglesia'")->fetch() !== false;
            $hasParamChurch = $db->query("SHOW COLUMNS FROM `parametro` LIKE 'id_iglesia'")->fetch() !== false;
            $hasRoleScope = $db->query("SHOW COLUMNS FROM `rol` LIKE 'ambito'")->fetch() !== false;

            if ($hasProfileTable && $hasCancionChurch && $hasParamChurch && $hasRoleScope) {
                return;
            }

            $defaultChurchId = self::ensureDefaultChurch($db);
            $superAdminRoleId = self::ensureRolesAndScope($db);
            self::ensureUserProfileTable($db, $defaultChurchId, $superAdminRoleId);
            self::ensureChurchColumnOnTable($db, 'cancion', $defaultChurchId, 'fk_cancion_iglesia');
            self::ensureChurchColumnOnTable($db, 'autor', $defaultChurchId, 'fk_autor_iglesia');
            self::ensureChurchColumnOnTable($db, 'tag', $defaultChurchId, 'fk_tag_iglesia');
            self::ensureChurchColumnOnTable($db, 'parametro', $defaultChurchId, 'fk_parametro_iglesia');
            self::ensureCompositeUnique($db, 'cancion', 'codigo', 'uk_cancion_iglesia_codigo');
            self::ensureCompositeUnique($db, 'parametro', 'clave', 'uk_parametro_iglesia_clave');
        } catch (Throwable $e) {
            Logger::warning('TenantMigration: no se pudieron completar todas las verificaciones DDL', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private static function ensureDefaultChurch(PDO $db): int
    {
        $db->exec(
            'CREATE TABLE IF NOT EXISTS `iglesia` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `nombre` VARCHAR(160) NOT NULL,
                `direccion` VARCHAR(200) DEFAULT NULL,
                `pastor` VARCHAR(160) DEFAULT NULL,
                `obs` VARCHAR(200) DEFAULT NULL,
                `fecha_cre` DATETIME DEFAULT NULL,
                `usuario_cre` INT DEFAULT NULL,
                `fecha_mod` DATETIME DEFAULT NULL,
                `usuario_mod` INT DEFAULT NULL,
                `activo` BOOLEAN NOT NULL DEFAULT TRUE,
                `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY (`id`),
                KEY `fk_iglesia_usuario_cre` (`usuario_cre`),
                KEY `fk_iglesia_usuario_mod` (`usuario_mod`),
                CONSTRAINT `fk_iglesia_usuario_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_iglesia_usuario_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $existingId = $db->query('SELECT id FROM `iglesia` WHERE vigencia = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
        if ($existingId !== false && (int) $existingId > 0) {
            return (int) $existingId;
        }

        $db->exec(
            "INSERT INTO `iglesia` (`nombre`, `fecha_cre`, `activo`, `vigencia`)
             VALUES ('Iglesia Principal', NOW(), 1, 1)"
        );

        return (int) $db->lastInsertId();
    }

    private static function ensureRolesAndScope(PDO $db): int
    {
        $hasScope = $db->query("SHOW COLUMNS FROM `rol` LIKE 'ambito'")->fetch();
        if ($hasScope === false) {
            $db->exec("ALTER TABLE `rol` ADD COLUMN `ambito` VARCHAR(16) NOT NULL DEFAULT 'IGLESIA' AFTER `nombre`");
        }

        // Asegurar roles estándar de iglesia
        $churchRoles = ['Administrador', 'Editor', 'Visualizador'];
        foreach ($churchRoles as $roleName) {
            $stmt = $db->prepare('SELECT id FROM `rol` WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1');
            $stmt->execute(['nombre' => $roleName]);
            $id = $stmt->fetchColumn();
            if ($id === false) {
                $ins = $db->prepare("INSERT INTO `rol` (`nombre`, `ambito`, `activo`, `vigencia`) VALUES (:nombre, 'IGLESIA', 1, 1)");
                $ins->execute(['nombre' => $roleName]);
            } else {
                $upd = $db->prepare("UPDATE `rol` SET `ambito` = 'IGLESIA' WHERE id = :id");
                $upd->execute(['id' => (int) $id]);
            }
        }

        // Asegurar rol global Super Administrador
        $stmt = $db->prepare("SELECT id FROM `rol` WHERE LOWER(nombre) = LOWER('Super Administrador') LIMIT 1");
        $stmt->execute();
        $superId = $stmt->fetchColumn();
        if ($superId === false) {
            $db->exec("INSERT INTO `rol` (`nombre`, `ambito`, `activo`, `vigencia`) VALUES ('Super Administrador', 'GLOBAL', 1, 1)");
            return (int) $db->lastInsertId();
        }

        $upd = $db->prepare("UPDATE `rol` SET `ambito` = 'GLOBAL', `activo` = 1, `vigencia` = 1 WHERE id = :id");
        $upd->execute(['id' => (int) $superId]);
        return (int) $superId;
    }

    private static function ensureUserProfileTable(PDO $db, int $defaultChurchId, int $superAdminRoleId): void
    {
        $db->exec(
            'CREATE TABLE IF NOT EXISTS `usuario_perfil` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `id_usuario` INT NOT NULL,
                `id_rol` INT NOT NULL,
                `id_iglesia` INT DEFAULT NULL,
                `fecha_cre` DATETIME DEFAULT NULL,
                `usuario_cre` INT DEFAULT NULL,
                `fecha_mod` DATETIME DEFAULT NULL,
                `usuario_mod` INT DEFAULT NULL,
                `activo` BOOLEAN NOT NULL DEFAULT TRUE,
                `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY (`id`),
                KEY `fk_up_usuario` (`id_usuario`),
                KEY `fk_up_rol` (`id_rol`),
                KEY `fk_up_iglesia` (`id_iglesia`),
                KEY `fk_up_u_cre` (`usuario_cre`),
                KEY `fk_up_u_mod` (`usuario_mod`),
                CONSTRAINT `fk_up_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_up_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_up_iglesia` FOREIGN KEY (`id_iglesia`) REFERENCES `iglesia` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_up_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_up_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // Permitir id_rol NULL en usuario para cuentas gestionadas por perfiles
        try {
            $db->exec('ALTER TABLE `usuario` MODIFY COLUMN `id_rol` INT DEFAULT NULL');
        } catch (Throwable) {
        }

        // Migrar usuarios existentes solo si usuario_perfil está vacía
        $count = (int) $db->query('SELECT COUNT(*) FROM `usuario_perfil`')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $users = $db->query(
            'SELECT u.id, u.id_rol, r.nombre AS rol_nombre, u.activo
             FROM `usuario` u
             LEFT JOIN `rol` r ON r.id = u.id_rol
             WHERE u.vigencia = 1'
        )->fetchAll();

        $insProfile = $db->prepare(
            'INSERT INTO `usuario_perfil` (`id_usuario`, `id_rol`, `id_iglesia`, `fecha_cre`, `activo`, `vigencia`)
             VALUES (:id_usuario, :id_rol, :id_iglesia, NOW(), :activo, 1)'
        );

        foreach ($users as $u) {
            $uid = (int) $u['id'];
            $roleId = (int) ($u['id_rol'] ?? 0);
            $roleName = (string) ($u['rol_nombre'] ?? '');
            $active = (int) ($u['activo'] ?? 1);

            if ($roleId > 0 && $roleId !== $superAdminRoleId) {
                $insProfile->execute([
                    'id_usuario' => $uid,
                    'id_rol'     => $roleId,
                    'id_iglesia' => $defaultChurchId,
                    'activo'     => $active,
                ]);
            }

            // Los administradores actuales reciben además el perfil Super Administrador
            if (strcasecmp($roleName, 'Administrador') === 0 || $roleId === $superAdminRoleId) {
                $insProfile->execute([
                    'id_usuario' => $uid,
                    'id_rol'     => $superAdminRoleId,
                    'id_iglesia' => null,
                    'activo'     => $active,
                ]);
            }
        }
    }

    private static function ensureChurchColumnOnTable(PDO $db, string $table, int $defaultChurchId, string $fkName): void
    {
        // Verificar que la tabla existe primero
        if ($db->query("SHOW TABLES LIKE '{$table}'")->fetch() === false) {
            return;
        }

        $hasCol = $db->query("SHOW COLUMNS FROM `{$table}` LIKE 'id_iglesia'")->fetch();
        if ($hasCol === false) {
            $db->exec("ALTER TABLE `{$table}` ADD COLUMN `id_iglesia` INT DEFAULT NULL AFTER `id`");
        }

        $stmt = $db->prepare("UPDATE `{$table}` SET `id_iglesia` = :church_id WHERE `id_iglesia` IS NULL");
        $stmt->execute(['church_id' => $defaultChurchId]);

        try {
            $db->exec("ALTER TABLE `{$table}` MODIFY COLUMN `id_iglesia` INT NOT NULL");
        } catch (Throwable) {
        }

        // Agregar índice y FK si no existen
        try {
            $hasIdx = $db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$fkName}'")->fetch();
            if ($hasIdx === false) {
                $db->exec("ALTER TABLE `{$table}` ADD KEY `{$fkName}` (`id_iglesia`)");
            }
        } catch (Throwable) {
        }

        try {
            $stmtFk = $db->prepare(
                'SELECT CONSTRAINT_NAME
                 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = :table_name
                   AND CONSTRAINT_NAME = :fk_name
                   AND CONSTRAINT_TYPE = \'FOREIGN KEY\'
                 LIMIT 1'
            );
            $stmtFk->execute(['table_name' => $table, 'fk_name' => $fkName]);
            if ($stmtFk->fetchColumn() === false) {
                $db->exec(
                    "ALTER TABLE `{$table}`
                     ADD CONSTRAINT `{$fkName}` FOREIGN KEY (`id_iglesia`)
                     REFERENCES `iglesia` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE"
                );
            }
        } catch (Throwable) {
        }
    }

    private static function ensureCompositeUnique(PDO $db, string $table, string $column, string $compositeName): void
    {
        if ($db->query("SHOW TABLES LIKE '{$table}'")->fetch() === false) {
            return;
        }

        try {
            // Buscar índices UNIQUE de 1 sola columna sobre $column y eliminarlos
            $stmt = $db->prepare(
                'SELECT INDEX_NAME
                 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = :table_name
                   AND NON_UNIQUE = 0
                   AND INDEX_NAME != \'PRIMARY\'
                 GROUP BY INDEX_NAME
                 HAVING COUNT(*) = 1 AND MAX(COLUMN_NAME) = :col_name'
            );
            $stmt->execute(['table_name' => $table, 'col_name' => $column]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $oldIndex) {
                $safeOld = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $oldIndex);
                if ($safeOld !== '') {
                    $db->exec("ALTER TABLE `{$table}` DROP INDEX `{$safeOld}`");
                }
            }

            // Crear índice compuesto (id_iglesia, $column) si no existe
            $hasComposite = $db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$compositeName}'")->fetch();
            if ($hasComposite === false) {
                $db->exec("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$compositeName}` (`id_iglesia`, `{$column}`)");
            }
        } catch (Throwable) {
        }
    }
}
