<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiToken;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Uuid;
use App\Repositories\SongRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use App\Services\ProjectorMediaService;
use App\Services\SongAudioService;
use App\Services\SongService;
use PDO;
use Throwable;

final class ApiSyncController extends Controller
{
    public function health(): void
    {
        $this->json([
            'ok'          => true,
            'api'         => 'v1',
            'server_time' => date('Y-m-d H:i:s'),
        ]);
    }

    public function login(): void
    {
        $body     = $this->readJsonBody();
        $username = trim((string) ($body['usuario'] ?? $_POST['usuario'] ?? ''));
        $password = (string) ($body['clave'] ?? $_POST['clave'] ?? '');

        if ($username === '' || $password === '') {
            $this->json(['ok' => false, 'error' => 'Debes ingresar usuario y contraseña.'], 422);
        }

        $userRepo = new UserRepository();
        $user     = $userRepo->findByUsername($username);
        if (!$user || (int) ($user['activo'] ?? 0) !== 1 || (int) ($user['vigencia'] ?? 0) !== 1) {
            $this->json(['ok' => false, 'error' => 'Credenciales inválidas o usuario inactivo.'], 401);
        }

        if (!password_verify($password, (string) ($user['clave'] ?? ''))) {
            $this->json(['ok' => false, 'error' => 'Credenciales inválidas.'], 401);
        }

        $profileRepo = new UserProfileRepository();
        $profiles    = $profileRepo->findActiveByUser((int) $user['id']);
        $token       = ApiToken::issue($user);

        Logger::info('API v1 login exitoso', [
            'id_usuario' => (int) $user['id'],
            'usuario'    => $username,
            'ip'         => \App\Core\Request::clientIp(),
        ]);

        $this->json([
            'ok'          => true,
            'token'       => $token,
            'expires_in'  => 30 * 24 * 3600,
            'server_time' => date('Y-m-d H:i:s'),
            'user'        => [
                'id'      => (int) $user['id'],
                'uuid'    => (string) ($user['uuid'] ?? ''),
                'usuario' => (string) $user['usuario'],
                'nombres' => (string) ($user['nombres'] ?? ''),
                'paterno' => (string) ($user['paterno'] ?? ''),
                'materno' => (string) ($user['materno'] ?? ''),
            ],
            'profiles'    => array_map(static fn(array $p): array => [
                'id_perfil'      => (int) ($p['id'] ?? 0),
                'rol_nombre'     => (string) ($p['rol_nombre'] ?? ''),
                'ambito'         => strtoupper((string) ($p['rol_ambito'] ?? 'IGLESIA')),
                'id_iglesia'     => !empty($p['id_iglesia']) ? (int) $p['id_iglesia'] : null,
                'iglesia_nombre' => $p['iglesia_nombre'] ?? null,
            ], $profiles),
        ]);
    }

    public function me(): void
    {
        [$user, $profiles] = $this->authenticate();

        $this->json([
            'ok'          => true,
            'server_time' => date('Y-m-d H:i:s'),
            'user'        => [
                'id'      => (int) $user['id'],
                'uuid'    => (string) ($user['uuid'] ?? ''),
                'usuario' => (string) $user['usuario'],
                'nombres' => (string) ($user['nombres'] ?? ''),
                'paterno' => (string) ($user['paterno'] ?? ''),
                'materno' => (string) ($user['materno'] ?? ''),
            ],
            'profiles'    => array_map(static fn(array $p): array => [
                'id_perfil'      => (int) ($p['id'] ?? 0),
                'rol_nombre'     => (string) ($p['rol_nombre'] ?? ''),
                'ambito'         => strtoupper((string) ($p['rol_ambito'] ?? 'IGLESIA')),
                'id_iglesia'     => !empty($p['id_iglesia']) ? (int) $p['id_iglesia'] : null,
                'iglesia_nombre' => $p['iglesia_nombre'] ?? null,
            ], $profiles),
        ]);
    }

    /**
     * GET /api/v1/sync/pull?scope=church&church_id=1&since=2026-12-01 00:00:00
     * Descarga datos incrementales o completos para el perfil autorizado.
     */
    public function pull(): void
    {
        [$user, $profiles] = $this->authenticate();
        $userId = (int) $user['id'];

        $scope    = strtolower(trim((string) ($_GET['scope'] ?? 'church')));
        $churchId = isset($_GET['church_id']) && $_GET['church_id'] !== '' ? (int) $_GET['church_id'] : null;
        $sinceRaw = trim((string) ($_GET['since'] ?? ''));
        $since    = ($sinceRaw !== '' && strtotime($sinceRaw) !== false) ? date('Y-m-d H:i:s', strtotime($sinceRaw)) : null;

        $activeProfile = $this->resolveAuthorizedProfile($profiles, $scope, $churchId);
        if ($activeProfile === null) {
            $this->json(['ok' => false, 'error' => 'No tienes un perfil activo para el ámbito solicitado.'], 403);
        }

        $isPersonal    = strtoupper((string) ($activeProfile['rol_ambito'] ?? '')) === 'PERSONAL';
        $targetChurch  = $isPersonal ? null : (int) ($activeProfile['id_iglesia'] ?? 0);
        $db            = Database::getConnection();
        SongRepository::ensureStatusColumns($db);
        $serverTime    = date('Y-m-d H:i:s');

        // 1. Catálogos globales: tipo_cancion, tono, biblia
        $songTypes = $db->query(
            'SELECT id, uuid, nombre, fecha_cre, fecha_mod, activo, vigencia FROM tipo_cancion ORDER BY id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $tones = $db->query(
            'SELECT id, nombre, orden, activo, vigencia FROM tono ORDER BY orden ASC, id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $bibles = $db->query(
            'SELECT id, uuid, codigo, nombre, archivo, activo, vigencia FROM biblia WHERE activo = 1 AND vigencia = 1 ORDER BY id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        // 2. Autores del ámbito
        $authors = $this->fetchScopedRows(
            $db,
            'autor',
            'id, uuid, id_iglesia, nombre, obs, fecha_cre, fecha_mod, activo, vigencia',
            $isPersonal,
            $targetChurch,
            $userId,
            $since
        );

        // 3. Tags del ámbito
        $tags = $this->fetchScopedRows(
            $db,
            'tag',
            'id, uuid, id_iglesia, nombre, color, fecha_cre, fecha_mod, activo, vigencia',
            $isPersonal,
            $targetChurch,
            $userId,
            $since
        );

        // 4. Canciones del ámbito (incluye relaciones por uuid)
        $songs = $this->fetchScopedRows(
            $db,
            'cancion',
            'id, uuid, id_iglesia, id_tipo_cancion, id_tono, codigo, titulo, pagina, numero, obs, video_url, audio_path, audio_size, audio_sha256, contenido, version, vistas, fecha_cre, usuario_cre, fecha_mod, usuario_mod, activo, vigencia, editable, eliminable, borrador, visible',
            $isPersonal,
            $targetChurch,
            $userId,
            $since
        );

        if (!empty($songs)) {
            $songIds      = array_map(static fn(array $s): int => (int) $s['id'], $songs);
            $placeholders = implode(',', array_fill(0, count($songIds), '?'));

            // Autores por canción
            $stAut = $db->prepare(
                "SELECT ac.id_cancion, a.uuid AS autor_uuid
                 FROM autor_cancion ac
                 INNER JOIN autor a ON a.id = ac.id_autor
                 WHERE ac.id_cancion IN ({$placeholders}) AND ac.activo = 1 AND ac.vigencia = 1"
            );
            $stAut->execute($songIds);
            $authorsBySong = [];
            foreach ($stAut->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $authorsBySong[(int) $r['id_cancion']][] = (string) $r['autor_uuid'];
            }

            // Tags por canción
            $stTag = $db->prepare(
                "SELECT ct.id_cancion, t.uuid AS tag_uuid
                 FROM cancion_tag ct
                 INNER JOIN tag t ON t.id = ct.id_tag
                 WHERE ct.id_cancion IN ({$placeholders}) AND ct.activo = 1 AND ct.vigencia = 1"
            );
            $stTag->execute($songIds);
            $tagsBySong = [];
            foreach ($stTag->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $tagsBySong[(int) $r['id_cancion']][] = (string) $r['tag_uuid'];
            }

            // Ítems de mix por canción
            $stMix = $db->prepare(
                "SELECT cm.uuid, cm.id_cancion_mix, c.uuid AS song_uuid, cm.titulo_custom, cm.contenido_custom, cm.orden
                 FROM cancion_mix cm
                 LEFT JOIN cancion c ON c.id = cm.id_cancion
                 WHERE cm.id_cancion_mix IN ({$placeholders}) AND cm.activo = 1 AND cm.vigencia = 1
                 ORDER BY cm.orden ASC, cm.id ASC"
            );
            $stMix->execute($songIds);
            $mixBySong = [];
            foreach ($stMix->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $mixBySong[(int) $r['id_cancion_mix']][] = [
                    'uuid'             => (string) ($r['uuid'] ?? ''),
                    'song_uuid'        => $r['song_uuid'] ?? null,
                    'titulo_custom'    => $r['titulo_custom'] ?? null,
                    'contenido_custom' => $r['contenido_custom'] ?? null,
                    'orden'            => (int) $r['orden'],
                ];
            }

            foreach ($songs as &$s) {
                $sid = (int) $s['id'];
                $s['author_uuids'] = $authorsBySong[$sid] ?? [];
                $s['tag_uuids']    = $tagsBySong[$sid] ?? [];
                $s['mix_items']    = $mixBySong[$sid] ?? [];
            }
            unset($s);
        }

        // 5. Parámetros del ámbito
        if ($isPersonal) {
            $stParam = $db->query(
                'SELECT id, uuid, id_iglesia, clave, valor, descripcion, fecha_mod, activo, vigencia FROM parametro WHERE id_iglesia IS NULL AND activo = 1 AND vigencia = 1'
            );
            $parameters = $stParam->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stParam = $db->prepare(
                'SELECT id, uuid, id_iglesia, clave, valor, descripcion, fecha_mod, activo, vigencia FROM parametro WHERE id_iglesia = :cid AND activo = 1 AND vigencia = 1'
            );
            $stParam->execute(['cid' => $targetChurch]);
            $parameters = $stParam->fetchAll(PDO::FETCH_ASSOC);
        }

        // 6. Favoritos bíblicos del usuario
        $bfSql    = 'SELECT id, uuid, biblia_codigo, libro_index, libro_nombre, capitulo_index, capitulo, versiculo_index, versiculo, extracto, fecha_cre, fecha_mod, activo, vigencia FROM biblia_favorito WHERE id_usuario = :uid';
        $bfParams = ['uid' => $userId];
        if ($since !== null) {
            $bfSql .= ' AND COALESCE(fecha_mod, fecha_cre) >= :since';
            $bfParams['since'] = $since;
        }
        $stBf = $db->prepare($bfSql);
        $stBf->execute($bfParams);
        $bibleFavorites = $stBf->fetchAll(PDO::FETCH_ASSOC);

        // 7. Fondos y salvapantallas disponibles para este ámbito
        $baseUrl = $this->baseUrl();
        $media   = [
            'backgrounds'  => ProjectorMediaService::listBackgrounds($baseUrl, $targetChurch, $isPersonal ? $userId : null),
            'screensavers' => ProjectorMediaService::listScreensavers($baseUrl, $targetChurch, $isPersonal ? $userId : null),
        ];

        $this->json([
            'ok'              => true,
            'server_time'     => $serverTime,
            'scope'           => $isPersonal ? 'personal' : 'church',
            'church_id'       => $targetChurch,
            'role'            => (string) ($activeProfile['rol_nombre'] ?? ''),
            'song_types'      => $songTypes,
            'tones'           => $tones,
            'bibles'          => $bibles,
            'authors'         => $authors,
            'tags'            => $tags,
            'songs'           => $songs,
            'parameters'      => $parameters,
            'bible_favorites' => $bibleFavorites,
            'media'           => $media,
            'audio_enabled'   => SongAudioService::isEnabled(),
            'audio_quota'     => SongAudioService::getScopeUsage($targetChurch, $isPersonal ? $userId : null),
        ]);
    }

    /**
     * POST /api/v1/sync/push
     * Recibe cambios locales desde un cliente offline y hace upsert por UUID.
     */
    public function push(): void
    {
        [$user, $profiles] = $this->authenticate();
        $userId = (int) $user['id'];
        $body   = $this->readJsonBody();

        $scope    = strtolower(trim((string) ($body['scope'] ?? 'church')));
        $churchId = isset($body['church_id']) && $body['church_id'] !== null && $body['church_id'] !== '' ? (int) $body['church_id'] : null;

        $activeProfile = $this->resolveAuthorizedProfile($profiles, $scope, $churchId);
        if ($activeProfile === null) {
            $this->json(['ok' => false, 'error' => 'No tienes un perfil activo para el ámbito solicitado.'], 403);
        }

        $isPersonal = strtoupper((string) ($activeProfile['rol_ambito'] ?? '')) === 'PERSONAL';
        $roleName   = (string) ($activeProfile['rol_nombre'] ?? '');
        if (!$isPersonal && !in_array($roleName, ['Administrador', 'Editor'], true)) {
            $this->json(['ok' => false, 'error' => 'Tu rol en esta iglesia es solo lectura.'], 403);
        }

        $targetChurch = $isPersonal ? null : (int) ($activeProfile['id_iglesia'] ?? 0);
        $db           = Database::getConnection();
        SongRepository::ensureStatusColumns($db);
        $applied      = ['authors' => 0, 'tags' => 0, 'songs' => 0, 'bible_favorites' => 0];
        $conflicts    = [];

        try {
            $db->beginTransaction();

            // 1. Autores
            foreach ((array) ($body['authors'] ?? []) as $item) {
                if (!is_array($item)) continue;
                $uuid = strtolower(trim((string) ($item['uuid'] ?? '')));
                $name = trim((string) ($item['nombre'] ?? ''));
                if (!Uuid::isValid($uuid) || $name === '') continue;

                $existing = $this->findByUuid($db, 'autor', $uuid);
                if ($existing !== null) {
                    if (!$this->ownsScopedRow($existing, $isPersonal, $targetChurch, $userId)) continue;
                    $st = $db->prepare('UPDATE autor SET nombre = :nombre, obs = :obs, vigencia = :vigencia, activo = :activo, fecha_mod = NOW(), usuario_mod = :umod WHERE id = :id');
                    $st->execute([
                        'nombre'   => mb_substr($name, 0, 200, 'UTF-8'),
                        'obs'      => isset($item['obs']) ? mb_substr((string) $item['obs'], 0, 200, 'UTF-8') : null,
                        'vigencia' => isset($item['vigencia']) ? (int) (bool) $item['vigencia'] : 1,
                        'activo'   => isset($item['activo']) ? (int) (bool) $item['activo'] : 1,
                        'umod'     => $userId,
                        'id'       => (int) $existing['id'],
                    ]);
                } else {
                    $st = $db->prepare('INSERT INTO autor (uuid, id_iglesia, nombre, obs, fecha_cre, usuario_cre, activo, vigencia) VALUES (:uuid, :cid, :nombre, :obs, NOW(), :ucre, 1, 1)');
                    $st->execute([
                        'uuid'   => $uuid,
                        'cid'    => $targetChurch,
                        'nombre' => mb_substr($name, 0, 200, 'UTF-8'),
                        'obs'    => isset($item['obs']) ? mb_substr((string) $item['obs'], 0, 200, 'UTF-8') : null,
                        'ucre'   => $userId,
                    ]);
                }
                $applied['authors']++;
            }

            // 2. Tags
            foreach ((array) ($body['tags'] ?? []) as $item) {
                if (!is_array($item)) continue;
                $uuid = strtolower(trim((string) ($item['uuid'] ?? '')));
                $name = trim((string) ($item['nombre'] ?? ''));
                if (!Uuid::isValid($uuid) || $name === '') continue;

                $existing = $this->findByUuid($db, 'tag', $uuid);
                if ($existing !== null) {
                    if (!$this->ownsScopedRow($existing, $isPersonal, $targetChurch, $userId)) continue;
                    $st = $db->prepare('UPDATE tag SET nombre = :nombre, color = :color, vigencia = :vigencia, activo = :activo, fecha_mod = NOW(), usuario_mod = :umod WHERE id = :id');
                    $st->execute([
                        'nombre'   => mb_substr($name, 0, 64, 'UTF-8'),
                        'color'    => mb_substr((string) ($item['color'] ?? 'primary'), 0, 20, 'UTF-8'),
                        'vigencia' => isset($item['vigencia']) ? (int) (bool) $item['vigencia'] : 1,
                        'activo'   => isset($item['activo']) ? (int) (bool) $item['activo'] : 1,
                        'umod'     => $userId,
                        'id'       => (int) $existing['id'],
                    ]);
                } else {
                    $st = $db->prepare('INSERT INTO tag (uuid, id_iglesia, nombre, color, fecha_cre, usuario_cre, activo, vigencia) VALUES (:uuid, :cid, :nombre, :color, NOW(), :ucre, 1, 1)');
                    $st->execute([
                        'uuid'   => $uuid,
                        'cid'    => $targetChurch,
                        'nombre' => mb_substr($name, 0, 64, 'UTF-8'),
                        'color'  => mb_substr((string) ($item['color'] ?? 'primary'), 0, 20, 'UTF-8'),
                        'ucre'   => $userId,
                    ]);
                }
                $applied['tags']++;
            }

            // 3. Canciones (con detección básica de conflicto por fecha_mod)
            foreach ((array) ($body['songs'] ?? []) as $item) {
                if (!is_array($item)) continue;
                $uuid   = strtolower(trim((string) ($item['uuid'] ?? '')));
                $titulo = trim((string) ($item['titulo'] ?? ''));
                if (!Uuid::isValid($uuid) || $titulo === '') continue;

                $existing = $this->findByUuid($db, 'cancion', $uuid);
                if ($existing !== null) {
                    if (!$this->ownsScopedRow($existing, $isPersonal, $targetChurch, $userId)) continue;

                    $serverMod = (string) ($existing['fecha_mod'] ?? '');
                    $clientMod = trim((string) ($item['fecha_mod'] ?? ''));
                    if ($serverMod !== '' && $clientMod !== '' && strtotime($serverMod) > strtotime($clientMod)) {
                        $conflicts[] = [
                            'entity'     => 'song',
                            'uuid'       => $uuid,
                            'server_mod' => $serverMod,
                            'client_mod' => $clientMod,
                            'reason'     => 'El servidor tiene una versión más reciente.',
                        ];
                        continue;
                    }

                    $st = $db->prepare(
                        'UPDATE cancion
                         SET id_tipo_cancion = :tipo, id_tono = :tono, titulo = :titulo, pagina = :pagina, numero = :numero,
                             obs = :obs, video_url = :video_url, contenido = :contenido, borrador = :borrador, visible = :visible,
                             vigencia = :vigencia, activo = :activo, version = version + 1, fecha_mod = NOW(), usuario_mod = :umod
                         WHERE id = :id'
                    );
                    $st->execute([
                        'tipo'      => (int) ($item['id_tipo_cancion'] ?? $existing['id_tipo_cancion']),
                        'tono'      => !empty($item['id_tono']) ? (int) $item['id_tono'] : null,
                        'titulo'    => mb_substr($titulo, 0, 200, 'UTF-8'),
                        'pagina'    => isset($item['pagina']) && $item['pagina'] !== '' ? (int) $item['pagina'] : null,
                        'numero'    => isset($item['numero']) && $item['numero'] !== '' ? (int) $item['numero'] : null,
                        'obs'       => isset($item['obs']) ? mb_substr((string) $item['obs'], 0, 200, 'UTF-8') : null,
                        'video_url' => array_key_exists('video_url', $item) ? SongService::normalizeVideoUrl((string) ($item['video_url'] ?? ''), false) : ($existing['video_url'] ?? null),
                        'contenido' => (string) ($item['contenido'] ?? ''),
                        'borrador'  => !empty($item['borrador']) ? 1 : 0,
                        'visible'   => isset($item['visible']) ? (int) (bool) $item['visible'] : 1,
                        'vigencia'  => isset($item['vigencia']) ? (int) (bool) $item['vigencia'] : 1,
                        'activo'    => isset($item['activo']) ? (int) (bool) $item['activo'] : 1,
                        'umod'      => $userId,
                        'id'        => (int) $existing['id'],
                    ]);
                } else {
                    $code = strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', (string) ($item['codigo'] ?? '')) ?? '', 0, 5));
                    if ($code === '') {
                        $code = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                    }
                    $st = $db->prepare(
                        'INSERT INTO cancion (uuid, id_iglesia, id_tipo_cancion, id_tono, codigo, titulo, pagina, numero, obs, video_url, contenido, version, fecha_cre, usuario_cre, fecha_mod, activo, vigencia, editable, eliminable, borrador, visible)
                         VALUES (:uuid, :cid, :tipo, :tono, :codigo, :titulo, :pagina, :numero, :obs, :video_url, :contenido, 1, NOW(), :ucre, NOW(), 1, 1, 1, 0, :borrador, :visible)'
                    );
                    $st->execute([
                        'uuid'      => $uuid,
                        'cid'       => $targetChurch,
                        'tipo'      => (int) ($item['id_tipo_cancion'] ?? 1),
                        'tono'      => !empty($item['id_tono']) ? (int) $item['id_tono'] : null,
                        'codigo'    => $code,
                        'titulo'    => mb_substr($titulo, 0, 200, 'UTF-8'),
                        'pagina'    => isset($item['pagina']) && $item['pagina'] !== '' ? (int) $item['pagina'] : null,
                        'numero'    => isset($item['numero']) && $item['numero'] !== '' ? (int) $item['numero'] : null,
                        'obs'       => isset($item['obs']) ? mb_substr((string) $item['obs'], 0, 200, 'UTF-8') : null,
                        'video_url' => SongService::normalizeVideoUrl((string) ($item['video_url'] ?? ''), false),
                        'contenido' => (string) ($item['contenido'] ?? ''),
                        'ucre'      => $userId,
                        'borrador'  => !empty($item['borrador']) ? 1 : 0,
                        'visible'   => isset($item['visible']) ? (int) (bool) $item['visible'] : 1,
                    ]);
                }
                $applied['songs']++;
            }

            // 4. Favoritos bíblicos del usuario
            foreach ((array) ($body['bible_favorites'] ?? []) as $item) {
                if (!is_array($item)) continue;
                $uuid = strtolower(trim((string) ($item['uuid'] ?? '')));
                if (!Uuid::isValid($uuid)) continue;

                $existing = $this->findByUuid($db, 'biblia_favorito', $uuid);
                if ($existing !== null) {
                    if ((int) ($existing['id_usuario'] ?? 0) !== $userId) continue;
                    $st = $db->prepare('UPDATE biblia_favorito SET extracto = :extracto, activo = :activo, vigencia = :vigencia, fecha_mod = NOW(), usuario_mod = :umod WHERE id = :id');
                    $st->execute([
                        'extracto' => isset($item['extracto']) ? mb_substr((string) $item['extracto'], 0, 255, 'UTF-8') : null,
                        'activo'   => isset($item['activo']) ? (int) (bool) $item['activo'] : 1,
                        'vigencia' => isset($item['vigencia']) ? (int) (bool) $item['vigencia'] : 1,
                        'umod'     => $userId,
                        'id'       => (int) $existing['id'],
                    ]);
                } else {
                    $st = $db->prepare(
                        'INSERT INTO biblia_favorito (uuid, id_usuario, biblia_codigo, libro_index, libro_nombre, capitulo_index, capitulo, versiculo_index, versiculo, extracto, fecha_cre, usuario_cre, activo, vigencia)
                         VALUES (:uuid, :uid, :bcode, :lidx, :lnom, :cidx, :cap, :vidx, :ver, :ext, NOW(), :ucre, 1, 1)'
                    );
                    $st->execute([
                        'uuid'  => $uuid,
                        'uid'   => $userId,
                        'bcode' => mb_substr((string) ($item['biblia_codigo'] ?? 'rv1960'), 0, 32, 'UTF-8'),
                        'lidx'  => (int) ($item['libro_index'] ?? 0),
                        'lnom'  => mb_substr((string) ($item['libro_nombre'] ?? 'Libro'), 0, 80, 'UTF-8'),
                        'cidx'  => (int) ($item['capitulo_index'] ?? 0),
                        'cap'   => max(1, (int) ($item['capitulo'] ?? 1)),
                        'vidx'  => (int) ($item['versiculo_index'] ?? 0),
                        'ver'   => max(1, (int) ($item['versiculo'] ?? 1)),
                        'ext'   => isset($item['extracto']) ? mb_substr((string) $item['extracto'], 0, 255, 'UTF-8') : null,
                        'ucre'  => $userId,
                    ]);
                }
                $applied['bible_favorites']++;
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error('API v1 sync push error', ['error' => $e->getMessage(), 'user_id' => $userId]);
            $this->json(['ok' => false, 'error' => 'No se pudieron aplicar los cambios sincronizados.'], 500);
        }

        $this->json([
            'ok'          => true,
            'server_time' => date('Y-m-d H:i:s'),
            'applied'     => $applied,
            'conflicts'   => $conflicts,
        ]);
    }

    /**
     * GET /api/v1/bibles/{code}
     * Descarga el archivo JSON completo de una Biblia para uso 100% offline.
     */
    public function downloadBible(string $code): void
    {
        $this->authenticate();

        $safeCode = preg_replace('/[^a-zA-Z0-9_-]/', '', $code) ?? '';
        if ($safeCode === '') {
            $this->json(['ok' => false, 'error' => 'Código de Biblia inválido.'], 422);
        }

        $db   = Database::getConnection();
        $stmt = $db->prepare('SELECT codigo, nombre, archivo FROM biblia WHERE codigo = :code AND activo = 1 AND vigencia = 1 LIMIT 1');
        $stmt->execute(['code' => $safeCode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $this->json(['ok' => false, 'error' => 'Biblia no encontrada.'], 404);
        }

        $file = \App\Services\BibleService::resolveBiblesDir() . '/' . basename((string) $row['archivo']);
        if (!is_file($file)) {
            $this->json(['ok' => false, 'error' => 'Archivo de Biblia no disponible en el servidor.'], 404);
        }

        // Protección de licencias: solo permitir descarga completa de Biblias de Dominio Público
        $raw = @file_get_contents($file);
        if ($raw === false) {
            $this->json(['ok' => false, 'error' => 'No se pudo leer el archivo de Biblia.'], 500);
        }

        $decoded        = json_decode($raw, true);
        $isPublicDomain = false;
        $normCode       = strtolower(preg_replace('/[^a-z0-9]/', '', (string) $row['codigo']) ?? '');

        if (in_array($normCode, ['rv1909', 'rvr1909', 'rv09', 'rvr09'], true)) {
            $isPublicDomain = true;
        } elseif (is_array($decoded)) {
            $rights      = is_array($decoded['meta']['rights'] ?? null) ? $decoded['meta']['rights'] : [];
            $copyright   = strtolower(trim((string) ($rights['copyright'] ?? $decoded['meta']['copyright'] ?? '')));
            $attribution = strtolower(trim((string) ($rights['attribution'] ?? $decoded['meta']['attribution'] ?? '')));
            if (
                str_contains($copyright, 'public domain')
                || str_contains($copyright, 'dominio público')
                || str_contains($copyright, 'dominio publico')
                || str_contains($attribution, 'public domain')
                || str_contains($attribution, 'dominio público')
                || str_contains($attribution, 'dominio publico')
            ) {
                $isPublicDomain = true;
            }
        }

        if (!$isPublicDomain) {
            $this->json([
                'ok'    => false,
                'error' => 'Esta versión bíblica no permite descarga completa del archivo por restricciones de licencia.',
            ], 403);
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
        echo $raw;
        exit;
    }

    /**
     * GET /api/v1/songs/{uuid}/audio
     * Descarga el archivo de audio asociado a una canción para uso offline.
     */
    public function downloadSongAudio(string $uuid): void
    {
        [$user, $profiles] = $this->authenticate();
        if (!SongAudioService::isEnabled()) {
            $this->json(['ok' => false, 'error' => 'El sistema de audios está desactivado por el Super Administrador.'], 403);
        }
        $userId   = (int) $user['id'];
        $cleanUid = strtolower(trim($uuid));
        if (!Uuid::isValid($cleanUid)) {
            $this->json(['ok' => false, 'error' => 'UUID de canción inválido.'], 422);
        }

        $db = Database::getConnection();
        SongRepository::ensureStatusColumns($db);
        $song = $this->findByUuid($db, 'cancion', $cleanUid);
        if ($song === null || (int) ($song['vigencia'] ?? 0) !== 1) {
            $this->json(['ok' => false, 'error' => 'Canción no encontrada.'], 404);
        }

        $profile = $this->resolveProfileForSong($profiles, $song, $userId, false);
        if ($profile === null) {
            $this->json(['ok' => false, 'error' => 'Sin permiso para acceder al audio de esta canción.'], 403);
        }

        $relPath  = trim((string) ($song['audio_path'] ?? ''));
        $diskPath = SongAudioService::resolveDiskPath($relPath);
        if ($diskPath === null || !is_file($diskPath)) {
            $this->json(['ok' => false, 'error' => 'La canción no tiene audio disponible.'], 404);
        }

        $sha256 = trim((string) ($song['audio_sha256'] ?? ''));
        if ($sha256 === '') {
            $sha256 = (string) (@hash_file('sha256', $diskPath) ?: '');
        }

        $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''), " \"\t");
        if ($sha256 !== '' && $ifNoneMatch !== '' && hash_equals($sha256, $ifNoneMatch)) {
            http_response_code(304);
            exit;
        }

        $size = (int) (@filesize($diskPath) ?: 0);
        header('Content-Type: ' . SongAudioService::mimeTypeForPath($relPath));
        if ($size > 0) {
            header('Content-Length: ' . $size);
        }
        if ($sha256 !== '') {
            header('ETag: "' . $sha256 . '"');
            header('X-Audio-Sha256: ' . $sha256);
        }
        header('Cache-Control: private, max-age=86400');
        readfile($diskPath);
        exit;
    }

    /**
     * POST /api/v1/songs/{uuid}/audio (multipart/form-data: campo audio_file o file)
     * Sube o reemplaza el audio de una canción desde un cliente externo/offline.
     */
    public function uploadSongAudio(string $uuid): void
    {
        [$user, $profiles] = $this->authenticate();
        if (!SongAudioService::isEnabled()) {
            $this->json(['ok' => false, 'error' => 'El sistema de audios está desactivado por el Super Administrador.'], 403);
        }
        $userId   = (int) $user['id'];
        $cleanUid = strtolower(trim($uuid));
        if (!Uuid::isValid($cleanUid)) {
            $this->json(['ok' => false, 'error' => 'UUID de canción inválido.'], 422);
        }

        $db = Database::getConnection();
        SongRepository::ensureStatusColumns($db);
        $song = $this->findByUuid($db, 'cancion', $cleanUid);
        if ($song === null || (int) ($song['vigencia'] ?? 0) !== 1) {
            $this->json(['ok' => false, 'error' => 'Canción no encontrada.'], 404);
        }

        $profile = $this->resolveProfileForSong($profiles, $song, $userId, true);
        if ($profile === null) {
            $this->json(['ok' => false, 'error' => 'No tienes permisos de escritura sobre esta canción.'], 403);
        }

        $file = $_FILES['audio_file'] ?? $_FILES['file'] ?? [];
        if (!is_array($file) || empty($file)) {
            $this->json(['ok' => false, 'error' => 'Debes adjuntar el archivo en el campo audio_file.'], 422);
        }

        $songId          = (int) $song['id'];
        $churchId        = $song['id_iglesia'] !== null ? (int) $song['id_iglesia'] : null;
        $personalOwnerId = $churchId === null ? (int) ($song['usuario_cre'] ?? $userId) : null;
        $prevPath        = trim((string) ($song['audio_path'] ?? '')) ?: null;
        $isSuper         = strtoupper((string) ($profile['rol_ambito'] ?? '')) === 'GLOBAL';

        try {
            $meta = SongAudioService::uploadForSong($file, $songId, $churchId, $personalOwnerId, $prevPath, $isSuper);
            (new SongRepository())->updateAudioMetadata($songId, $meta['audio_path'], $meta['audio_size'], $meta['audio_sha256'], $userId);
            (new UserRepository())->incrementChanges($userId);

            Logger::info('API v1 audio subido para canción', [
                'id_cancion' => $songId,
                'uuid'       => $cleanUid,
                'audio_size' => $meta['audio_size'],
                'usuario_id' => $userId,
            ]);

            $this->json([
                'ok'           => true,
                'uuid'         => $cleanUid,
                'audio_path'   => $meta['audio_path'],
                'audio_size'   => $meta['audio_size'],
                'audio_sha256' => $meta['audio_sha256'],
                'quota'        => SongAudioService::getScopeUsage($churchId, $personalOwnerId),
            ]);
        } catch (\RuntimeException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/v1/songs/{uuid}/audio/delete
     * Elimina el audio asociado a una canción.
     */
    public function deleteSongAudio(string $uuid): void
    {
        [$user, $profiles] = $this->authenticate();
        $userId   = (int) $user['id'];
        $cleanUid = strtolower(trim($uuid));
        if (!Uuid::isValid($cleanUid)) {
            $this->json(['ok' => false, 'error' => 'UUID de canción inválido.'], 422);
        }

        $db = Database::getConnection();
        SongRepository::ensureStatusColumns($db);
        $song = $this->findByUuid($db, 'cancion', $cleanUid);
        if ($song === null || (int) ($song['vigencia'] ?? 0) !== 1) {
            $this->json(['ok' => false, 'error' => 'Canción no encontrada.'], 404);
        }

        $profile = $this->resolveProfileForSong($profiles, $song, $userId, true);
        if ($profile === null) {
            $this->json(['ok' => false, 'error' => 'No tienes permisos de escritura sobre esta canción.'], 403);
        }

        $songId          = (int) $song['id'];
        $churchId        = $song['id_iglesia'] !== null ? (int) $song['id_iglesia'] : null;
        $personalOwnerId = $churchId === null ? (int) ($song['usuario_cre'] ?? $userId) : null;

        if (!empty($song['audio_path'])) {
            SongAudioService::deleteFile((string) $song['audio_path']);
            (new SongRepository())->updateAudioMetadata($songId, null, null, null, $userId);
            (new UserRepository())->incrementChanges($userId);

            Logger::info('API v1 audio eliminado de canción', [
                'id_cancion' => $songId,
                'uuid'       => $cleanUid,
                'usuario_id' => $userId,
            ]);
        }

        $this->json([
            'ok'    => true,
            'uuid'  => $cleanUid,
            'quota' => SongAudioService::getScopeUsage($churchId, $personalOwnerId),
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $profiles
     * @param array<string, mixed> $song
     * @return array<string, mixed>|null
     */
    private function resolveProfileForSong(array $profiles, array $song, int $userId, bool $requireWrite): ?array
    {
        $isPersonalSong = $song['id_iglesia'] === null;
        $songChurchId   = $isPersonalSong ? null : (int) $song['id_iglesia'];

        foreach ($profiles as $p) {
            $ambito   = strtoupper((string) ($p['rol_ambito'] ?? 'IGLESIA'));
            $roleName = (string) ($p['rol_nombre'] ?? '');

            if ($ambito === 'GLOBAL') {
                return $p;
            }
            if ($isPersonalSong && $ambito === 'PERSONAL' && (int) ($song['usuario_cre'] ?? 0) === $userId) {
                return $p;
            }
            if (!$isPersonalSong && $ambito === 'IGLESIA' && (int) ($p['id_iglesia'] ?? 0) === $songChurchId) {
                if (!$requireWrite || in_array($roleName, ['Administrador', 'Editor'], true)) {
                    return $p;
                }
            }
        }
        return null;
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    private function authenticate(): array
    {
        $token = ApiToken::extractBearer();
        if ($token === null) {
            $this->json(['ok' => false, 'error' => 'Token de autorización requerido (Bearer).'], 401);
        }

        $payload = ApiToken::verify($token);
        if ($payload === null) {
            $this->json(['ok' => false, 'error' => 'Token inválido o expirado.'], 401);
        }

        $userRepo = new UserRepository();
        $user     = $userRepo->findById((int) $payload['uid']);
        if (!$user || (int) ($user['activo'] ?? 0) !== 1 || (int) ($user['vigencia'] ?? 0) !== 1) {
            $this->json(['ok' => false, 'error' => 'Usuario inactivo o no encontrado.'], 401);
        }

        $expectedFp = ApiToken::passwordFingerprint((string) ($user['clave'] ?? ''));
        if (!hash_equals($expectedFp, (string) ($payload['ver'] ?? ''))) {
            $this->json(['ok' => false, 'error' => 'La contraseña cambió. Inicia sesión nuevamente.'], 401);
        }

        $profiles = (new UserProfileRepository())->findActiveByUser((int) $user['id']);
        return [$user, $profiles];
    }

    /**
     * @param array<int, array<string, mixed>> $profiles
     * @return array<string, mixed>|null
     */
    private function resolveAuthorizedProfile(array $profiles, string $scope, ?int $churchId): ?array
    {
        foreach ($profiles as $p) {
            $ambito = strtoupper((string) ($p['rol_ambito'] ?? 'IGLESIA'));
            if ($scope === 'personal' && $ambito === 'PERSONAL') {
                return $p;
            }
            if ($scope === 'church' && $ambito === 'IGLESIA' && $churchId !== null && (int) ($p['id_iglesia'] ?? 0) === $churchId) {
                return $p;
            }
        }
        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchScopedRows(
        PDO $db,
        string $table,
        string $columns,
        bool $isPersonal,
        ?int $churchId,
        int $userId,
        ?string $since
    ): array {
        $params = [];
        if ($isPersonal) {
            $where = 'id_iglesia IS NULL AND usuario_cre = :uid';
            $params['uid'] = $userId;
        } else {
            $where = 'id_iglesia = :cid';
            $params['cid'] = $churchId;
        }

        if ($since !== null) {
            $where .= ' AND COALESCE(fecha_mod, fecha_cre) >= :since';
            $params['since'] = $since;
        }

        $stmt = $db->prepare("SELECT {$columns} FROM `{$table}` WHERE {$where} ORDER BY id ASC");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findByUuid(PDO $db, string $table, string $uuid): ?array
    {
        $stmt = $db->prepare("SELECT * FROM `{$table}` WHERE uuid = :uuid LIMIT 1");
        $stmt->execute(['uuid' => $uuid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function ownsScopedRow(array $row, bool $isPersonal, ?int $churchId, int $userId): bool
    {
        if ($isPersonal) {
            return ($row['id_iglesia'] === null) && ((int) ($row['usuario_cre'] ?? 0) === $userId);
        }
        return (int) ($row['id_iglesia'] ?? 0) === (int) $churchId;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function baseUrl(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        return ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
    }
}
