<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class BibleFavoriteRepository
{
    private static bool $tableEnsured = false;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->ensureTable();
    }

    public function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        $sql = 'CREATE TABLE IF NOT EXISTS `biblia_favorito` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `id_usuario` INT NOT NULL,
            `biblia_codigo` VARCHAR(32) NOT NULL,
            `libro_index` SMALLINT NOT NULL,
            `libro_nombre` VARCHAR(80) NOT NULL,
            `capitulo_index` SMALLINT NOT NULL,
            `capitulo` SMALLINT NOT NULL,
            `versiculo_index` SMALLINT NOT NULL,
            `versiculo` SMALLINT NOT NULL,
            `extracto` VARCHAR(255) DEFAULT NULL,
            `fecha_cre` DATETIME DEFAULT NULL,
            `usuario_cre` INT DEFAULT NULL,
            `fecha_mod` DATETIME DEFAULT NULL,
            `usuario_mod` INT DEFAULT NULL,
            `activo` BOOLEAN NOT NULL DEFAULT TRUE,
            `vigencia` BOOLEAN NOT NULL DEFAULT TRUE,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_biblia_fav_usuario_verso` (`id_usuario`, `biblia_codigo`, `libro_index`, `capitulo_index`, `versiculo_index`),
            KEY `fk_biblia_fav_usuario` (`id_usuario`),
            KEY `fk_biblia_fav_u_cre` (`usuario_cre`),
            KEY `fk_biblia_fav_u_mod` (`usuario_mod`),
            CONSTRAINT `fk_biblia_fav_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `fk_biblia_fav_u_cre` FOREIGN KEY (`usuario_cre`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT `fk_biblia_fav_u_mod` FOREIGN KEY (`usuario_mod`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->exec($sql);
        self::$tableEnsured = true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT id, biblia_codigo, libro_index, libro_nombre, capitulo_index, capitulo, versiculo_index, versiculo, extracto
             FROM biblia_favorito
             WHERE id_usuario = :id_usuario
               AND activo = 1
               AND vigencia = 1
             ORDER BY COALESCE(fecha_mod, fecha_cre) DESC, id DESC'
        );
        $stmt->execute(['id_usuario' => $userId]);
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $r): array => [
            'id'              => (int) $r['id'],
            'biblia_codigo'   => (string) $r['biblia_codigo'],
            'libro_index'     => (int) $r['libro_index'],
            'libro_nombre'    => (string) $r['libro_nombre'],
            'capitulo_index'  => (int) $r['capitulo_index'],
            'capitulo'        => (int) $r['capitulo'],
            'versiculo_index' => (int) $r['versiculo_index'],
            'versiculo'       => (int) $r['versiculo'],
            'extracto'        => (string) ($r['extracto'] ?? ''),
        ], $rows);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{is_favorite: bool, favorites: array<int, array<string, mixed>>}
     */
    public function toggle(int $userId, array $data): array
    {
        $code       = trim((string) ($data['biblia_codigo'] ?? ''));
        $bookIdx    = (int) ($data['libro_index'] ?? -1);
        $bookName   = mb_substr(trim((string) ($data['libro_nombre'] ?? '')), 0, 80, 'UTF-8');
        $chapterIdx = (int) ($data['capitulo_index'] ?? -1);
        $chapterNum = (int) ($data['capitulo'] ?? ($chapterIdx + 1));
        $verseIdx   = (int) ($data['versiculo_index'] ?? -1);
        $verseNum   = (int) ($data['versiculo'] ?? ($verseIdx + 1));
        $extracto   = mb_substr(trim((string) ($data['extracto'] ?? '')), 0, 255, 'UTF-8');

        $stmt = $this->db->prepare(
            'SELECT id, activo, vigencia
             FROM biblia_favorito
             WHERE id_usuario = :id_usuario
               AND biblia_codigo = :biblia_codigo
               AND libro_index = :libro_index
               AND capitulo_index = :capitulo_index
               AND versiculo_index = :versiculo_index
             LIMIT 1'
        );
        $stmt->execute([
            'id_usuario'      => $userId,
            'biblia_codigo'   => $code,
            'libro_index'     => $bookIdx,
            'capitulo_index'  => $chapterIdx,
            'versiculo_index' => $verseIdx,
        ]);
        $existing = $stmt->fetch();

        if ($existing !== false) {
            $currentlyActive = (int) $existing['activo'] === 1 && (int) $existing['vigencia'] === 1;
            $nextState       = $currentlyActive ? 0 : 1;

            $upd = $this->db->prepare(
                'UPDATE biblia_favorito
                 SET activo       = :activo,
                     vigencia     = :vigencia,
                     libro_nombre = CASE WHEN :libro_nombre <> \'\' THEN :libro_nombre2 ELSE libro_nombre END,
                     extracto     = CASE WHEN :extracto <> \'\' THEN :extracto2 ELSE extracto END,
                     fecha_mod    = NOW(),
                     usuario_mod  = :usuario_mod
                 WHERE id = :id'
            );
            $upd->execute([
                'activo'        => $nextState,
                'vigencia'      => $nextState,
                'libro_nombre'  => $bookName,
                'libro_nombre2' => $bookName,
                'extracto'      => $extracto,
                'extracto2'     => $extracto,
                'usuario_mod'   => $userId,
                'id'            => (int) $existing['id'],
            ]);

            return [
                'is_favorite' => $nextState === 1,
                'favorites'   => $this->findByUser($userId),
            ];
        }

        $ins = $this->db->prepare(
            'INSERT INTO biblia_favorito (
                uuid, id_usuario, biblia_codigo, libro_index, libro_nombre, capitulo_index, capitulo, versiculo_index, versiculo, extracto,
                fecha_cre, usuario_cre, activo, vigencia
             ) VALUES (
                :uuid, :id_usuario, :biblia_codigo, :libro_index, :libro_nombre, :capitulo_index, :capitulo, :versiculo_index, :versiculo, :extracto,
                NOW(), :usuario_cre, 1, 1
             )'
        );
        $ins->execute([
            'uuid'            => \App\Core\Uuid::v4(),
            'id_usuario'      => $userId,
            'biblia_codigo'   => $code,
            'libro_index'     => $bookIdx,
            'libro_nombre'    => $bookName !== '' ? $bookName : 'Libro',
            'capitulo_index'  => $chapterIdx,
            'capitulo'        => max(1, $chapterNum),
            'versiculo_index' => $verseIdx,
            'versiculo'       => max(1, $verseNum),
            'extracto'        => $extracto !== '' ? $extracto : null,
            'usuario_cre'     => $userId,
        ]);

        return [
            'is_favorite' => true,
            'favorites'   => $this->findByUser($userId),
        ];
    }
}
