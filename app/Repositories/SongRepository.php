<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class SongRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAllActive(): array
    {
        $sql = 'SELECT 
                    c.id,
                    c.codigo,
                    c.titulo,
                    c.tono,
                    c.pagina,
                    c.numero,
                    c.version,
                    c.editable,
                    c.eliminable,
                    tc.nombre AS tipo_nombre,
                    GROUP_CONCAT(a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                WHERE c.vigencia = 1
                  AND c.activo = 1
                GROUP BY c.id
                ORDER BY c.titulo ASC';

        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT c.*, tc.nombre AS tipo_nombre
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                WHERE c.id = :id AND c.vigencia = 1
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' =>$id]);
        $song =$stmt->fetch();

        if ($song === false) {
            return null;
        }

        // Obtener IDs de autores asociados vigentes
        $stmtAuthors =$this->db->prepare(
            'SELECT id_autor FROM autor_cancion WHERE id_cancion = :id AND vigencia = 1'
        );
        $stmtAuthors->execute(['id' =>$id]);
        $song['author_ids'] = array_map('intval',$stmtAuthors->fetchAll(PDO::FETCH_COLUMN));
        $song['mix_children'] = $this->findMixChildren($id);

        return $song;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM cancion WHERE codigo = :codigo AND vigencia = 1';
        $params = ['codigo' =>$code];

        if ($excludeId !== null) {$sql .= ' AND id != :id';
            $params['id'] =$excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function getActiveTypes(): array
    {
        $sql = 'SELECT id, nombre FROM tipo_cancion WHERE activo = 1 AND vigencia = 1 ORDER BY nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getActiveAuthors(): array
    {
        $sql = 'SELECT id, nombre FROM autor WHERE activo = 1 AND vigencia = 1 ORDER BY nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $data, array $authorIds, array $mixSongIds, int $userId): int
    {
        $this->db->beginTransaction();

        try {
            $sql = 'INSERT INTO cancion (
                        id_tipo_cancion, codigo, titulo, tono, pagina, numero,
                        obs, contenido, version, fecha_cre, usuario_cre,
                        activo, vigencia, editable, eliminable
                    ) VALUES (
                        :id_tipo_cancion, :codigo, :titulo, :tono, :pagina, :numero,
                        :obs, :contenido, 1, CURDATE(), :usuario_cre,
                        1, 1, :editable, :eliminable
                    )';

            $stmt =$this->db->prepare($sql);$stmt->execute([
                'id_tipo_cancion' => $data['id_tipo_cancion'],
                'codigo'          => $data['codigo'],
                'titulo'          => $data['titulo'],
                'tono'            => $data['tono'],
                'pagina'          => $data['pagina'],
                'numero'          => $data['numero'],
                'obs'             => $data['obs'],
                'contenido'       => $data['contenido'],
                'usuario_cre'     => $userId,
                'editable'        => $data['editable'],
                'eliminable'      => $data['eliminable'],
            ]);

            $songId = (int)$this->db->lastInsertId();
            $this->syncAuthors($songId, $authorIds,$userId);
            $this->syncMixChildren($songId, $mixSongIds, $userId);

            $this->db->commit();
            return $songId;

        } catch (Throwable $e) {$this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $songId, array $data, array $authorIds, array $mixSongIds, int $userId): void
    {
        $this->db->beginTransaction();

        try {
            $sql = 'UPDATE cancion
                    SET id_tipo_cancion = :id_tipo_cancion,
                        codigo          = :codigo,
                        titulo          = :titulo,
                        tono            = :tono,
                        pagina          = :pagina,
                        numero          = :numero,
                        obs             = :obs,
                        contenido       = :contenido,
                        version         = version + 1,
                        fecha_mod       = CURDATE(),
                        usuario_mod     = :usuario_mod,
                        editable        = :editable,
                        eliminable      = :eliminable
                    WHERE id = :id AND vigencia = 1';

            $stmt =$this->db->prepare($sql);$stmt->execute([
                'id_tipo_cancion' => $data['id_tipo_cancion'],
                'codigo'          => $data['codigo'],
                'titulo'          => $data['titulo'],
                'tono'            => $data['tono'],
                'pagina'          => $data['pagina'],
                'numero'          => $data['numero'],
                'obs'             => $data['obs'],
                'contenido'       => $data['contenido'],
                'usuario_mod'     => $userId,
                'editable'        => $data['editable'],
                'eliminable'      => $data['eliminable'],
                'id'              => $songId,
            ]);

            $this->syncAuthors($songId, $authorIds,$userId);
            $this->syncMixChildren($songId, $mixSongIds, $userId);

            $this->db->commit();

        } catch (Throwable $e) {$this->db->rollBack();
            throw $e;
        }
    }

    public function softDelete(int $songId, int$userId): void
    {
        $sql = 'UPDATE cancion
                SET activo = 0,
                    vigencia = 0,
                    fecha_mod = CURDATE(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';

        $stmt =$this->db->prepare($sql);$stmt->execute([
            'usuario_mod' => $userId,
            'id'          => $songId,
        ]);
    }

    private function syncAuthors(int $songId, array $authorIds, int$userId): void
    {
        // Dar de baja lógica las asociaciones previas
        $stmtClear = $this->db->prepare( 'UPDATE autor_cancion SET activo = 0, vigencia = 0, fecha_mod = CURDATE(), usuario_mod = :u WHERE id_cancion = :id AND vigencia = 1' );$stmtClear->execute(['u' => $userId, 'id' =>$songId]);

        if (empty($authorIds)) {
            return;
        }

        $stmtInsert =$this->db->prepare(
            'INSERT INTO autor_cancion (id_cancion, id_autor, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:id_cancion, :id_autor, CURDATE(), :usuario_cre, 1, 1)'
        );

        foreach (array_unique($authorIds) as$authorId) {
            $authorId = (int)$authorId;
            if ($authorId > 0) {$stmtInsert->execute([
                    'id_cancion'  => $songId,
                    'id_autor'    => $authorId,
                    'usuario_cre' => $userId,
                ]);
            }
        }
    }

    public function findMixChildren(int $mixSongId): array
    {
        $sql = 'SELECT 
                    c.id,
                    c.codigo,
                    c.titulo,
                    c.tono,
                    c.contenido,
                    cm.orden,
                    GROUP_CONCAT(a.nombre ORDER BY a.nombre SEPARATOR ", ") AS autores
                FROM cancion_mix cm
                INNER JOIN cancion c ON c.id = cm.id_cancion AND c.vigencia = 1 AND c.activo = 1
                LEFT JOIN autor_cancion ac ON ac.id_cancion = c.id AND ac.vigencia = 1
                LEFT JOIN autor a ON a.id = ac.id_autor AND a.vigencia = 1
                WHERE cm.id_cancion_mix = :mix_id
                AND cm.vigencia = 1
                AND cm.activo = 1
                GROUP BY c.id, cm.id, cm.orden
                ORDER BY cm.orden ASC, cm.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['mix_id' => $mixSongId]);

        return $stmt->fetchAll();
    }

    public function getAvailableSongsForMix(?int $excludeSongId = null): array
    {
        $sql = 'SELECT c.id, c.codigo, c.titulo, c.tono, tc.nombre AS tipo_nombre
                FROM cancion c
                INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
                WHERE c.vigencia = 1
                AND c.activo = 1';

        $params = [];
        if ($excludeSongId !== null) {
            $sql .= ' AND c.id != :exclude_id';
            $params['exclude_id'] = $excludeSongId;
        }

        $sql .= ' ORDER BY c.titulo ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function syncMixChildren(int $mixSongId, array $childSongIds, int $userId): void
    {
        // Baja lógica de las asociaciones anteriores
        $stmtClear = $this->db->prepare(
            'UPDATE cancion_mix
            SET activo = 0, vigencia = 0, fecha_mod = CURDATE(), usuario_mod = :u
            WHERE id_cancion_mix = :mix_id AND vigencia = 1'
        );
        $stmtClear->execute(['u' => $userId, 'mix_id' => $mixSongId]);

        if (empty($childSongIds)) {
            return;
        }

        $stmtInsert = $this->db->prepare(
            'INSERT INTO cancion_mix (
                id_cancion_mix, id_cancion, orden, fecha_cre, usuario_cre, activo, vigencia
            ) VALUES (
                :id_cancion_mix, :id_cancion, :orden, CURDATE(), :usuario_cre, 1, 1
            )'
        );

        $order = 1;
        foreach ($childSongIds as $childId) {
            $childId = (int) $childId;
            // Evitar que una canción se contenga a sí misma
            if ($childId > 0 && $childId !== $mixSongId) {
                $stmtInsert->execute([
                    'id_cancion_mix' => $mixSongId,
                    'id_cancion'     => $childId,
                    'orden'          => $order++,
                    'usuario_cre'    => $userId,
                ]);
            }
        }
    }

}
