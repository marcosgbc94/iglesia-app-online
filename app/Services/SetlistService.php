<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\ChordPro;
use App\Core\Logger;
use App\Core\TextFormat;
use App\Repositories\SetlistRepository;
use RuntimeException;

final class SetlistService
{
    private SetlistRepository $repo;

    public function __construct()
    {
        $this->repo = new SetlistRepository();
    }

    public function canManage(): bool
    {
        return Auth::hasRole(['Administrador', 'Editor']);
    }

    /**
     * @return array{church_id: ?int, personal_owner_id: ?int}
     */
    private function resolveScope(?int $churchIdOverride = null): array
    {
        $churchId        = $churchIdOverride ?? Auth::activeChurchId();
        $personalOwnerId = $churchIdOverride === null ? Auth::personalOwnerId() : null;

        return [
            'church_id'         => $churchId,
            'personal_owner_id' => $personalOwnerId,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSetlists(?int $churchIdOverride = null): array
    {
        $scope = $this->resolveScope($churchIdOverride);
        $rows  = $this->repo->findAll($scope['church_id'], $scope['personal_owner_id']);

        return array_map(static function (array $r): array {
            return [
                'id'              => (int) $r['id'],
                'nombre'          => (string) ($r['nombre'] ?? ''),
                'fecha_culto'     => !empty($r['fecha_culto']) ? (string) $r['fecha_culto'] : null,
                'notas'           => !empty($r['notas']) ? (string) $r['notas'] : null,
                'share_token'     => !empty($r['share_token']) ? (string) $r['share_token'] : null,
                'total_canciones' => (int) ($r['total_canciones'] ?? 0),
                'creado_por'      => trim((string) ($r['creado_por_nombre'] ?? '')) ?: trim((string) ($r['creado_por_usuario'] ?? '')),
            ];
        }, $rows);
    }

    /**
     * @return array{setlist: array<string, mixed>, songs: array<int, array<string, mixed>>}
     */
    public function getSetlistWithSongs(int $id, ?int $churchIdOverride = null): array
    {
        $scope   = $this->resolveScope($churchIdOverride);
        $setlist = $this->repo->findById($id, $scope['church_id'], $scope['personal_owner_id']);
        if ($setlist === null) {
            throw new RuntimeException('La lista de culto solicitada no existe.');
        }

        $rows = $this->repo->findSongsBySetlistId(
            $id,
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $scope['church_id'],
            $scope['personal_owner_id']
        );

        $songs = array_map(static function (array $s): array {
            return [
                'id'     => (string) ((int) $s['id']),
                'title'  => TextFormat::songTitle((string) ($s['titulo'] ?? '')),
                'code'   => (string) ($s['codigo'] ?? ''),
                'tone'   => (string) ($s['tono'] ?? ''),
                'type'   => (string) ($s['tipo_nombre'] ?? ''),
                'pagina' => !empty($s['pagina']) ? (string) ((int) $s['pagina']) : '',
                'numero' => !empty($s['numero']) ? (string) ((int) $s['numero']) : '',
            ];
        }, $rows);

        return [
            'setlist' => [
                'id'              => (int) $setlist['id'],
                'nombre'          => (string) ($setlist['nombre'] ?? ''),
                'fecha_culto'     => !empty($setlist['fecha_culto']) ? (string) $setlist['fecha_culto'] : null,
                'notas'           => !empty($setlist['notas']) ? (string) $setlist['notas'] : null,
                'share_token'     => !empty($setlist['share_token']) ? (string) $setlist['share_token'] : null,
                'total_canciones' => count($songs),
                'creado_por'      => trim((string) ($setlist['creado_por_nombre'] ?? '')) ?: trim((string) ($setlist['creado_por_usuario'] ?? '')),
            ],
            'songs'   => $songs,
        ];
    }

    /**
     * Crea o actualiza una lista de culto en el ámbito actual.
     *
     * @param array<string, mixed> $input
     * @return array{setlist: array<string, mixed>, songs: array<int, array<string, mixed>>}
     */
    public function saveSetlist(?int $id, array $input, int $userId, ?int $churchIdOverride = null): array
    {
        if (!$this->canManage()) {
            throw new RuntimeException('Tu perfil solo permite consultar y exportar listas guardadas.');
        }

        $nombre = trim((string) ($input['nombre'] ?? ''));
        if ($nombre === '') {
            throw new RuntimeException('Ingresa un nombre para la lista de culto.');
        }
        if (mb_strlen($nombre, 'UTF-8') > 120) {
            $nombre = mb_substr($nombre, 0, 120, 'UTF-8');
        }

        $rawFecha   = trim((string) ($input['fecha_culto'] ?? ''));
        $fechaCulto = null;
        if ($rawFecha !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawFecha)) {
                throw new RuntimeException('La fecha del culto no tiene un formato válido.');
            }
            $fechaCulto = $rawFecha;
        }

        $rawNotas = trim((string) ($input['notas'] ?? ''));
        $notas    = $rawNotas !== '' ? mb_substr($rawNotas, 0, 255, 'UTF-8') : null;

        $rawIds = $input['song_ids'] ?? [];
        if (is_string($rawIds)) {
            $decoded = json_decode($rawIds, true);
            $rawIds  = is_array($decoded) ? $decoded : explode(',', $rawIds);
        }
        if (!is_array($rawIds)) {
            $rawIds = [];
        }

        $songIds = [];
        $seen    = [];
        foreach ($rawIds as $rawId) {
            $sid = (int) $rawId;
            if ($sid > 0 && !isset($seen[$sid])) {
                $seen[$sid] = true;
                $songIds[]  = $sid;
            }
        }
        $songIds = array_slice($songIds, 0, 200);

        if (empty($songIds)) {
            throw new RuntimeException('Agrega al menos una canción antes de guardar la lista de culto.');
        }

        $scope = $this->resolveScope($churchIdOverride);

        if ($id !== null && $id > 0) {
            $existing = $this->repo->findById($id, $scope['church_id'], $scope['personal_owner_id']);
            if ($existing === null) {
                throw new RuntimeException('La lista de culto que intentas actualizar no existe.');
            }
            $this->repo->update(
                $id,
                $nombre,
                $fechaCulto,
                $notas,
                $songIds,
                $userId,
                $scope['church_id'],
                $scope['personal_owner_id']
            );
            $savedId = $id;
            Logger::info('Lista de culto actualizada', [
                'id_lista_culto' => $savedId,
                'nombre'         => $nombre,
                'canciones'      => count($songIds),
                'usuario_id'     => $userId,
            ]);
        } else {
            $targetChurchId = $scope['personal_owner_id'] !== null
                ? null
                : Auth::resolveChurchIdForWrite($churchIdOverride);

            $savedId = $this->repo->create($nombre, $fechaCulto, $notas, $songIds, $userId, $targetChurchId);
            Logger::info('Lista de culto creada', [
                'id_lista_culto' => $savedId,
                'id_iglesia'     => $targetChurchId,
                'nombre'         => $nombre,
                'canciones'      => count($songIds),
                'usuario_id'     => $userId,
            ]);
        }

        return $this->getSetlistWithSongs($savedId, $churchIdOverride);
    }

    public function deleteSetlist(int $id, int $userId, ?int $churchIdOverride = null): void
    {
        if (!$this->canManage()) {
            throw new RuntimeException('No tienes permisos para eliminar listas de culto.');
        }

        $scope    = $this->resolveScope($churchIdOverride);
        $existing = $this->repo->findById($id, $scope['church_id'], $scope['personal_owner_id']);
        if ($existing === null) {
            throw new RuntimeException('La lista de culto no existe o ya fue eliminada.');
        }

        $this->repo->softDelete($id, $userId, $scope['church_id'], $scope['personal_owner_id']);

        Logger::warning('Lista de culto eliminada', [
            'id_lista_culto' => $id,
            'nombre'         => $existing['nombre'] ?? '',
            'usuario_id'     => $userId,
        ]);
    }

    /**
     * Activa o revoca el enlace público compartible de ensayo para una lista de culto.
     *
     * @return array{setlist: array<string, mixed>, share_token: ?string}
     */
    public function toggleShareToken(int $id, bool $enable, int $userId, ?int $churchIdOverride = null): array
    {
        if (!$this->canManage()) {
            throw new RuntimeException('No tienes permisos para administrar enlaces compartidos.');
        }

        $scope    = $this->resolveScope($churchIdOverride);
        $existing = $this->repo->findById($id, $scope['church_id'], $scope['personal_owner_id']);
        if ($existing === null) {
            throw new RuntimeException('La lista de culto solicitada no existe.');
        }

        $token = null;
        if ($enable) {
            $currentToken = trim((string) ($existing['share_token'] ?? ''));
            $token        = $currentToken !== '' ? $currentToken : bin2hex(random_bytes(16));
        }

        $this->repo->updateShareToken($id, $token, $userId, $scope['church_id'], $scope['personal_owner_id']);

        Logger::info($enable ? 'Enlace compartible activado en lista de culto' : 'Enlace compartible revocado en lista de culto', [
            'id_lista_culto' => $id,
            'usuario_id'     => $userId,
        ]);

        $updated = $this->getSetlistWithSongs($id, $churchIdOverride);
        return [
            'setlist'     => $updated['setlist'],
            'share_token' => $token,
        ];
    }

    /**
     * Obtiene una lista de culto pública de solo lectura por su token compartible.
     *
     * @return array<string, mixed>|null
     */
    public function getPublicSetlistByToken(string $token): ?array
    {
        $cleanToken = trim($token);
        if ($cleanToken === '' || !preg_match('/^[a-f0-9]{16,48}$/i', $cleanToken)) {
            return null;
        }

        $row = $this->repo->findByShareToken($cleanToken);
        if ($row === null) {
            return null;
        }

        $songRows = $this->repo->findPublicSongsBySetlistId((int) $row['id']);
        $songs    = [];
        $anyChord = false;

        foreach ($songRows as $idx => $s) {
            $rawLyrics = str_replace(["\r\n", "\r"], "\n", trim((string) ($s['letra'] ?? '')));
            $blocks    = [];
            $hasChords = false;

            if ($rawLyrics !== '') {
                $chunks = preg_split('/\n\s*\n+/', $rawLyrics) ?: [];
                foreach ($chunks as $chunk) {
                    $lines = array_values(array_filter(array_map('trim', explode("\n", trim($chunk))), static fn ($l) => $l !== ''));
                    if (empty($lines)) {
                        continue;
                    }
                    $section = '';
                    if (preg_match('/^\[(.+)\]$/u', $lines[0], $m)) {
                        $secRaw = trim($m[1]);
                        $secRaw = preg_replace('/\s*\|\s*\d+\s*s\s*$/i', '', $secRaw) ?? $secRaw;
                        if (!preg_match('/^\d+\s*s$/i', $secRaw)) {
                            $section = $secRaw;
                        }
                        array_shift($lines);
                    }
                    if (empty($lines)) {
                        continue;
                    }
                    $rawBlockText   = implode("\n", $lines);
                    $blockHasChords = ChordPro::hasChords($rawBlockText);
                    if ($blockHasChords) {
                        $hasChords = true;
                        $anyChord  = true;
                    }
                    $blocks[] = [
                        'section'    => $section,
                        'text'       => ChordPro::stripChords($rawBlockText),
                        'raw_text'   => $rawBlockText,
                        'has_chords' => $blockHasChords,
                    ];
                }
            }

            $audioPath = trim((string) ($s['audio_path'] ?? ''));
            $audioUrl  = '';
            if ($audioPath !== '') {
                $relPath = ltrim(str_replace('\\', '/', $audioPath), '/');
                $absPath = dirname(__DIR__, 2) . '/public/' . $relPath;
                if (is_file($absPath)) {
                    $audioUrl = '/' . $relPath;
                }
            }

            $songs[] = [
                'order'       => $idx + 1,
                'id'          => (int) $s['id'],
                'title'       => TextFormat::songTitle((string) ($s['titulo'] ?? '')),
                'code'        => (string) ($s['codigo'] ?? ''),
                'tone'        => trim((string) ($s['tono'] ?? '')),
                'type'        => trim((string) ($s['tipo_nombre'] ?? '')),
                'pagina'      => !empty($s['pagina']) ? (int) $s['pagina'] : null,
                'numero'      => !empty($s['numero']) ? (int) $s['numero'] : null,
                'audio_url'   => $audioUrl,
                'video_url'   => trim((string) ($s['video_url'] ?? '')),
                'has_chords'  => $hasChords,
                'blocks'      => $blocks,
            ];
        }

        return [
            'id'             => (int) $row['id'],
            'nombre'         => (string) ($row['nombre'] ?? ''),
            'fecha_culto'    => !empty($row['fecha_culto']) ? (string) $row['fecha_culto'] : null,
            'notas'          => !empty($row['notas']) ? (string) $row['notas'] : null,
            'iglesia_nombre' => trim((string) ($row['iglesia_nombre'] ?? '')),
            'has_chords'     => $anyChord,
            'songs'          => $songs,
        ];
    }

    /**
     * Construye el contexto de navegación (anterior / siguiente / listado) para /songs/slides/{id}?setlist={setlistId}.
     *
     * @return array<string, mixed>|null
     */
    public function buildSlidesNavigation(int $setlistId, int $currentSongId): ?array
    {
        if ($setlistId <= 0) {
            return null;
        }

        try {
            $data = $this->getSetlistWithSongs($setlistId);
        } catch (RuntimeException) {
            return null;
        }

        $songs = $data['songs'];
        if (empty($songs)) {
            return null;
        }

        $currentIndex = null;
        foreach ($songs as $idx => $s) {
            if ((int) $s['id'] === $currentSongId) {
                $currentIndex = $idx;
                break;
            }
        }

        if ($currentIndex === null) {
            return null;
        }

        return [
            'id'          => (int) $data['setlist']['id'],
            'nombre'      => (string) $data['setlist']['nombre'],
            'fecha_culto' => $data['setlist']['fecha_culto'],
            'position'    => $currentIndex + 1,
            'total'       => count($songs),
            'prev'        => $currentIndex > 0 ? $songs[$currentIndex - 1] : null,
            'next'        => $currentIndex < count($songs) - 1 ? $songs[$currentIndex + 1] : null,
            'items'       => $songs,
        ];
    }
}
