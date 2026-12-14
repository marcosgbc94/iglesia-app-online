<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\ChordPro;
use App\Core\Logger;
use App\Core\TextFormat;
use App\Repositories\ChurchRepository;
use App\Repositories\FavoriteRepository;
use App\Repositories\LanguageRepository;
use App\Repositories\ParameterRepository;
use App\Repositories\SongRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use RuntimeException;
use Throwable;

final class SongService
{
    private const DEFAULT_MAX_CHARS_PER_LINE = 45;

    private SongRepository $repo;
    private ParameterRepository $paramRepo;
    private FavoriteRepository $favoriteRepo;

    public function __construct()
    {
        $this->repo         = new SongRepository();
        $this->paramRepo    = new ParameterRepository();
        $this->favoriteRepo = new FavoriteRepository();
    }

    /**
     * @return int[]
     */
    public function getUserFavoriteSongIds(int $userId): array
    {
        return $this->favoriteRepo->findFavoriteSongIdsByUser($userId);
    }

    public function isFavorite(int $userId, int $songId): bool
    {
        return $this->favoriteRepo->isFavorite($userId, $songId);
    }

    private function assertCanAccessSong(array $song): void
    {
        $isAdmin = Auth::hasRole(['Administrador']);
        $isOwner = Auth::id() !== null && (int) ($song['usuario_cre'] ?? 0) === Auth::id();

        if ((int) ($song['borrador'] ?? 0) === 1 && !$isAdmin && !$isOwner) {
            throw new RuntimeException('No tienes permiso para acceder a este borrador.');
        }

        if ((int) ($song['visible'] ?? 1) !== 1 && !$isAdmin && !$isOwner) {
            throw new RuntimeException('Esta canción no está visible para tu usuario.');
        }
    }

    public function toggleFavorite(int $songId, int $userId): array
    {
        $song = $this->repo->findById($songId, false, Auth::activeChurchId(), Auth::personalOwnerId());
        if ($song === null || (int) ($song['activo'] ?? 0) !== 1) {
            throw new RuntimeException('La canción solicitada no existe.');
        }
        $this->assertCanAccessSong($song);

        $isFavorite = $this->favoriteRepo->toggle($userId, $songId);

        Logger::info('Favorito de canción actualizado', [
            'id_cancion' => $songId,
            'usuario_id' => $userId,
            'favorito'   => $isFavorite,
        ]);

        return [
            'song_id'     => $songId,
            'is_favorite' => $isFavorite,
        ];
    }

    public function listSongs(?int $churchIdOverride = null): array
    {
        return $this->repo->findAllActive(
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $churchIdOverride ?? Auth::activeChurchId(),
            $churchIdOverride === null ? Auth::personalOwnerId() : null
        );
    }

    public function listDraftSongs(?int $churchIdOverride = null): array
    {
        return $this->repo->findAllDrafts(
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $churchIdOverride ?? Auth::activeChurchId(),
            $churchIdOverride === null ? Auth::personalOwnerId() : null
        );
    }

    public function countDraftSongs(?int $churchIdOverride = null): int
    {
        return $this->repo->countDrafts(
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $churchIdOverride ?? Auth::activeChurchId(),
            $churchIdOverride === null ? Auth::personalOwnerId() : null
        );
    }

    public function listDeletedSongs(?int $churchIdOverride = null): array
    {
        return $this->repo->findAllDeleted(
            $churchIdOverride ?? Auth::activeChurchId(),
            $churchIdOverride === null ? Auth::personalOwnerId() : null
        );
    }

    public function countDeletedSongs(?int $churchIdOverride = null): int
    {
        return $this->repo->countDeleted(
            $churchIdOverride ?? Auth::activeChurchId(),
            $churchIdOverride === null ? Auth::personalOwnerId() : null
        );
    }

    /**
     * Lista canciones paginadas y filtradas del lado del servidor (incluye búsqueda en diapositivas).
     *
     * @param array<string, mixed> $filters
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   per_page: int,
     *   total_pages: int,
     *   snippets: array<string, string>
     * }
     */
    public function listSongsPaginated(
        string $mode,
        array $filters,
        int $page = 1,
        int $perPage = 20,
        ?int $churchIdOverride = null
    ): array {
        $resolvedMode    = in_array($mode, ['active', 'drafts', 'deleted'], true) ? $mode : 'active';
        $churchId        = $churchIdOverride ?? Auth::activeChurchId();
        $personalOwnerId = $churchIdOverride === null ? Auth::personalOwnerId() : null;
        $snippets        = [];

        $field = strtolower(trim((string) ($filters['field'] ?? '')));
        $q     = trim((string) ($filters['q'] ?? ''));

        if ($field === 'content' && mb_strlen($q, 'UTF-8') >= 2) {
            $slideSearch            = $this->searchSongsBySlides($q, $churchIdOverride);
            $filters['content_ids'] = $slideSearch['ids'];
            $snippets               = $slideSearch['snippets'];
        }

        $result = $this->repo->findPaginated(
            $resolvedMode,
            $filters,
            $page,
            $perPage,
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $churchId,
            $personalOwnerId
        );

        $result['snippets'] = $snippets;
        return $result;
    }

    /**
     * Obtiene contadores de letras, favoritos, notas y opciones de selects para /songs.
     */
    public function getIndexFacets(string $mode, ?int $churchIdOverride = null): array
    {
        $resolvedMode    = in_array($mode, ['active', 'drafts', 'deleted'], true) ? $mode : 'active';
        $churchId        = $churchIdOverride ?? Auth::activeChurchId();
        $personalOwnerId = $churchIdOverride === null ? Auth::personalOwnerId() : null;

        return $this->repo->getIndexFacets(
            $resolvedMode,
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $churchId,
            $personalOwnerId
        );
    }

    /**
     * Hidrata metadatos mínimos de canciones por ID para el Centro de exportación (multi-página).
     *
     * @param int[] $songIds
     * @return array<int, array<string, mixed>>
     */
    public function getSetlistMetadataByIds(array $songIds, ?int $churchIdOverride = null): array
    {
        $churchId        = $churchIdOverride ?? Auth::activeChurchId();
        $personalOwnerId = $churchIdOverride === null ? Auth::personalOwnerId() : null;

        return $this->repo->findByIdsForSetlist(
            $songIds,
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $churchId,
            $personalOwnerId
        );
    }

    public function searchSongsBySlides(string $query, ?int $churchIdOverride = null): array
    {
        $cleanQuery = trim($query);
        if (mb_strlen($cleanQuery, 'UTF-8') < 2) {
            return [
                'query'    => $cleanQuery,
                'ids'      => [],
                'snippets' => [],
            ];
        }

        $normQuery = TextFormat::normalizeLyricsForSearch($cleanQuery);
        if (mb_strlen($normQuery, 'UTF-8') < 2) {
            return [
                'query'    => $cleanQuery,
                'ids'      => [],
                'snippets' => [],
            ];
        }

        $candidates = $this->repo->searchBySlideContent(
            $cleanQuery,
            Auth::id(),
            Auth::hasRole(['Administrador']),
            $churchIdOverride ?? Auth::activeChurchId(),
            $churchIdOverride === null ? Auth::personalOwnerId() : null
        );
        $matchedIds = [];
        $snippets   = [];

        foreach ($candidates as $songId => $rawContent) {
            $blocks = $this->splitContentIntoBlocks($rawContent);
            foreach ($blocks as $block) {
                $slideText = (string) ($block['text'] ?? '');
                if ($slideText !== '' && str_contains(TextFormat::normalizeLyricsForSearch($slideText), $normQuery)) {
                    $matchedIds[] = (int) $songId;
                    // Extraer la línea donde aparece la coincidencia como vista previa breve
                    $matchedLine = '';
                    foreach ($block['lines'] as $line) {
                        if (str_contains(TextFormat::normalizeLyricsForSearch($line), $normQuery)) {
                            $matchedLine = trim($line);
                            break;
                        }
                    }
                    $snippets[(string) $songId] = $matchedLine !== '' ? $matchedLine : str_replace("\n", ' / ', $slideText);
                    break;
                }
            }
        }

        return [
            'query'    => $cleanQuery,
            'ids'      => $matchedIds,
            'snippets' => $snippets,
        ];
    }

    public function getSongForEdit(int $id): array
    {
        $song = $this->repo->findById($id, false, Auth::activeChurchId(), Auth::personalOwnerId());

        if ($song === null) {
            throw new RuntimeException('La canción solicitada no existe.');
        }

        $this->assertCanAccessSong($song);

        $isOwner = Auth::id() !== null && (int) ($song['usuario_cre'] ?? 0) === Auth::id();
        if ((int) $song['editable'] !== 1 && !Auth::hasRole(['Administrador']) && !$isOwner) {
            throw new RuntimeException('Esta canción está bloqueada contra edición.');
        }

        return $song;
    }

    public function createSong(array $input, int $userId, ?array $audioFile = null): int
    {
        $churchId        = Auth::resolveChurchIdForWrite((int) ($input['id_iglesia'] ?? 0));
        $personalOwnerId = $churchId === null ? Auth::personalOwnerId() : null;
        $clean           = $this->validateAndNormalize($input, null, $churchId);

        $hasAudio = is_array($audioFile) && ((int) ($audioFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        if ($hasAudio) {
            if (!SongAudioService::isEnabled()) {
                throw new RuntimeException('El sistema de audios está desactivado por el Super Administrador.');
            }
            SongAudioService::validateUpload($audioFile, $churchId, $personalOwnerId, null, Auth::isSuperAdmin());
        }

        $clean['data']['id_iglesia'] = $churchId;
        $clean['data']['borrador']   = (($input['save_mode'] ?? '') === 'draft') ? 1 : 0;
        $clean['data']['visible']    = isset($input['visible']) ? 1 : 0;

        $songId = $this->repo->create($clean['data'], $clean['author_ids'], $clean['mix_song_ids'], $userId, $clean['tag_ids']);

        if ($hasAudio) {
            $audioMeta = SongAudioService::uploadForSong($audioFile, $songId, $churchId, $personalOwnerId, null, Auth::isSuperAdmin());
            $this->repo->updateAudioMetadata($songId, $audioMeta['audio_path'], $audioMeta['audio_size'], $audioMeta['audio_sha256'], $userId);
        }

        (new UserRepository())->incrementChanges($userId);

        Logger::info($clean['data']['borrador'] === 1 ? 'Borrador de canción creado' : 'Canción creada', [
            'id_cancion' => $songId,
            'id_iglesia' => $churchId,
            'codigo'     => $clean['data']['codigo'],
            'borrador'   => $clean['data']['borrador'],
            'visible'    => $clean['data']['visible'],
            'tiene_audio' => $hasAudio,
            'usuario_id' => $userId,
        ]);

        return $songId;
    }

    public function updateSong(int $songId, array $input, int $userId, ?array $audioFile = null): void
    {
        $existing        = $this->getSongForEdit($songId);
        $churchId        = $existing['id_iglesia'] !== null ? (int) $existing['id_iglesia'] : Auth::resolveChurchIdForWrite();
        $personalOwnerId = $churchId === null ? (int) ($existing['usuario_cre'] ?? Auth::personalOwnerId() ?? $userId) : null;
        $clean           = $this->validateAndNormalize($input, $existing, $churchId);
        $isAdmin         = Auth::hasRole(['Administrador']);
        $isOwner         = (int) ($existing['usuario_cre'] ?? 0) === $userId;

        $hasAudio    = is_array($audioFile) && ((int) ($audioFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        $removeAudio = !empty($input['remove_audio']);
        $prevAudio   = trim((string) ($existing['audio_path'] ?? '')) ?: null;

        if ($hasAudio) {
            if (!SongAudioService::isEnabled()) {
                throw new RuntimeException('El sistema de audios está desactivado por el Super Administrador.');
            }
            SongAudioService::validateUpload($audioFile, $churchId, $personalOwnerId, $prevAudio, Auth::isSuperAdmin());
        }

        if ($isAdmin || $isOwner) {
            $clean['data']['visible'] = isset($input['visible']) ? 1 : 0;
        } else {
            $clean['data']['editable']   = (int) $existing['editable'];
            $clean['data']['eliminable'] = (int) $existing['eliminable'];
            $clean['data']['visible']    = (int) ($existing['visible'] ?? 1);
        }

        $wasDraft = (int) ($existing['borrador'] ?? 0) === 1;
        $clean['data']['borrador'] = ($wasDraft && (($input['save_mode'] ?? '') === 'draft')) ? 1 : 0;

        $this->repo->update($songId, $clean['data'], $clean['author_ids'], $clean['mix_song_ids'], $userId, $clean['tag_ids']);

        if ($hasAudio) {
            $audioMeta = SongAudioService::uploadForSong($audioFile, $songId, $churchId, $personalOwnerId, $prevAudio, Auth::isSuperAdmin());
            $this->repo->updateAudioMetadata($songId, $audioMeta['audio_path'], $audioMeta['audio_size'], $audioMeta['audio_sha256'], $userId);
        } elseif ($removeAudio && $prevAudio !== null) {
            SongAudioService::deleteFile($prevAudio);
            $this->repo->updateAudioMetadata($songId, null, null, null, $userId);
        }

        (new UserRepository())->incrementChanges($userId);

        Logger::info('Canción actualizada', [
            'id_cancion' => $songId,
            'id_iglesia' => $churchId,
            'version'    => (int) $existing['version'] + 1,
            'borrador'   => $clean['data']['borrador'],
            'visible'    => $clean['data']['visible'],
            'usuario_id' => $userId,
        ]);
    }

    public function deleteSong(int $songId, int $userId): void
    {
        $song = $this->repo->findById($songId, false, Auth::activeChurchId(), Auth::personalOwnerId());

        if ($song === null) {
            throw new RuntimeException('Canción no encontrada.');
        }

        $this->assertCanAccessSong($song);

        $isOwner = (int) ($song['usuario_cre'] ?? 0) === $userId;
        if ((int) $song['eliminable'] !== 1 && !Auth::hasRole(['Administrador']) && !$isOwner) {
            throw new RuntimeException('Esta canción está protegida y no puede eliminarse.');
        }

        $this->repo->softDelete($songId, $userId);
        (new UserRepository())->incrementChanges($userId);

        Logger::warning('Canción eliminada (baja lógica)', [
            'id_cancion' => $songId,
            'codigo'     => $song['codigo'],
            'usuario_id' => $userId,
        ]);
    }

    public function restoreSong(int $songId, int $userId): array
    {
        if (!Auth::hasRole(['Administrador'])) {
            throw new RuntimeException('Solo un Administrador puede restablecer canciones eliminadas.');
        }

        $song = $this->repo->findById($songId, true, Auth::activeChurchId(), Auth::personalOwnerId());
        if ($song === null) {
            throw new RuntimeException('Canción no encontrada.');
        }

        $this->repo->restore($songId, $userId);
        (new UserRepository())->incrementChanges($userId);

        Logger::info('Canción restablecida', [
            'id_cancion' => $songId,
            'codigo'     => $song['codigo'],
            'usuario_id' => $userId,
        ]);

        return $song;
    }

    private function validateAndNormalize(array $input, ?array $existingSong, ?int $churchId): array
    {
        $titulo    = trim((string) ($input['titulo'] ?? ''));
        $idTonoRaw = trim((string) ($input['id_tono'] ?? ''));
        $idTono    = ($idTonoRaw !== '' && (int) $idTonoRaw > 0) ? (int) $idTonoRaw : null;
        $contenido = trim((string) ($input['contenido'] ?? ''));
        $tipoId    = (int) ($input['id_tipo_cancion'] ?? 0);
        $idiomaId  = (int) ($input['id_idioma'] ?? 0);
        $langRepo  = new LanguageRepository();
        if ($idiomaId > 0) {
            if ($langRepo->findById($idiomaId) === null) {
                throw new RuntimeException('El idioma seleccionado no es válido.');
            }
            $resolvedLanguageId = $idiomaId;
        } else {
            $resolvedLanguageId = $langRepo->getDefaultId();
        }
        if ($titulo === '') {
            throw new RuntimeException('El título de la canción es obligatorio.');
        }

        if ($tipoId <= 0) {
            throw new RuntimeException('Debes seleccionar un tipo de canción.');
        }

        $typeName = $this->repo->getTypeNameById($tipoId);
        if ($typeName === null) {
            throw new RuntimeException('El tipo de canción seleccionado no es válido.');
        }

        $isMixType = mb_strtolower(trim($typeName), 'UTF-8') === 'mix';
        $mixItems  = [];

        if ($isMixType) {
            $mixItems = $this->parseMixItemsFromInput($input, $churchId);
            if (empty($mixItems)) {
                throw new RuntimeException('Debes agregar al menos una alabanza para el Mix.');
            }
            $contenido = '';
        } else {
            if ($contenido === '') {
                throw new RuntimeException('El contenido / letra de la canción no puede estar vacío.');
            }
            $this->validateLineLengths($contenido, $churchId);
        }

        if ($existingSong !== null) {
            $codigo = (string) $existingSong['codigo'];
        } else {
            $prefixLetter = $this->extractCodeLetter($titulo);
            $codigo       = $this->repo->generateNextCode($prefixLetter, $churchId, $churchId === null ? Auth::personalOwnerId() : null);
        }

        $numero = null;
        if (isset($input['numero']) && trim((string) $input['numero']) !== '') {
            if (!is_numeric($input['numero']) || (int) $input['numero'] < 0) {
                throw new RuntimeException('El número de himnario no puede ser negativo.');
            }
            $numero = (int) $input['numero'];
        }

        $pagina = null;
        if (isset($input['pagina']) && trim((string) $input['pagina']) !== '') {
            if (!is_numeric($input['pagina']) || (int) $input['pagina'] < 0) {
                throw new RuntimeException('El número de página no puede ser negativo.');
            }
            $pagina = (int) $input['pagina'];
        }

        $videoUrl = self::normalizeVideoUrl((string) ($input['video_url'] ?? ''));

        $copyrightRaw = trim((string) ($input['copyright'] ?? ''));
        if ($copyrightRaw !== '' && mb_strlen($copyrightRaw, 'UTF-8') > 255) {
            throw new RuntimeException('El campo de copyright / editorial no puede superar los 255 caracteres.');
        }
        $copyright = $copyrightRaw !== '' ? $copyrightRaw : null;

        $ccliCancionRaw = trim((string) ($input['ccli_cancion'] ?? ''));
        if ($ccliCancionRaw !== '' && !preg_match('/^[A-Za-z0-9\-\s]{1,32}$/', $ccliCancionRaw)) {
            throw new RuntimeException('El número CCLI de la canción solo puede contener letras, números y guiones (máx. 32 caracteres).');
        }
        $ccliCancion = $ccliCancionRaw !== '' ? $ccliCancionRaw : null;

        return [
            'data' => [
                'id_tipo_cancion' => $tipoId,
                'id_idioma'       => $resolvedLanguageId,
                'id_tono'         => $idTono,
                'codigo'          => $codigo,
                'titulo'          => $titulo,
                'pagina'          => $pagina,
                'numero'          => $numero,
                'obs'             => trim((string) ($input['obs'] ?? '')) ?: null,
                'video_url'       => $videoUrl,
                'contenido'       => $contenido,
                'editable'        => isset($input['editable']) ? 1 : 0,
                'eliminable'      => isset($input['eliminable']) ? 1 : 0,
                'borrador'        => 0,
                'visible'         => isset($input['visible']) ? 1 : 0,
                'dominio_publico' => isset($input['dominio_publico']) ? 1 : 0,
                'copyright'       => $copyright,
                'ccli_cancion'    => $ccliCancion,
            ],
            'author_ids'   => is_array($input['autores'] ?? null) ? $input['autores'] : [],
            'tag_ids'      => is_array($input['tags'] ?? null) ? $input['tags'] : [],
            'mix_song_ids' => $mixItems,
        ];
    }

    public static function normalizeVideoUrl(?string $raw, bool $strict = true): ?string
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '') {
            return null;
        }

        if (preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $val)) {
            if ($strict) {
                throw new RuntimeException('El enlace o ruta de video contiene un protocolo no permitido.');
            }
            return null;
        }

        if (mb_strlen($val, 'UTF-8') > 500) {
            if ($strict) {
                throw new RuntimeException('El enlace o ruta de video no puede superar los 500 caracteres.');
            }
            $val = mb_substr($val, 0, 500, 'UTF-8');
        }

        return $val;
    }

    private function parseMixItemsFromInput(array $input, ?int $churchId = null): array
    {
        $items = [];

        if (is_array($input['mix_item_content'] ?? null) || is_array($input['mix_item_title'] ?? null) || is_array($input['mix_item_song_id'] ?? null)) {
            $songIds  = is_array($input['mix_item_song_id'] ?? null) ? $input['mix_item_song_id'] : [];
            $titles   = is_array($input['mix_item_title'] ?? null) ? $input['mix_item_title'] : [];
            $contents = is_array($input['mix_item_content'] ?? null) ? $input['mix_item_content'] : [];
            $count    = max(count($songIds), count($titles), count($contents));

            for ($i = 0; $i < $count; $i++) {
                $rawSongId = isset($songIds[$i]) ? (int) $songIds[$i] : 0;
                $songId    = $rawSongId > 0 ? $rawSongId : null;
                $itemTitle = trim((string) ($titles[$i] ?? ''));
                $itemText  = trim((string) ($contents[$i] ?? ''));
                $pos       = $i + 1;

                if ($songId === null && $itemTitle === '') {
                    throw new RuntimeException("La alabanza #{$pos} del Mix debe tener un nombre.");
                }
                if ($itemText === '') {
                    $label = $itemTitle !== '' ? "\"{$itemTitle}\"" : "#{$pos}";
                    throw new RuntimeException("La letra de la alabanza {$label} en el Mix no puede estar vacía.");
                }
                $this->validateLineLengths($itemText, $churchId);

                $items[] = [
                    'id_cancion'       => $songId,
                    'titulo_custom'    => $itemTitle !== '' ? mb_substr($itemTitle, 0, 200, 'UTF-8') : null,
                    'contenido_custom' => $itemText,
                ];
            }

            return $items;
        }

        if (is_array($input['mix_songs'] ?? null)) {
            foreach ($input['mix_songs'] as $rawId) {
                $id = (int) $rawId;
                if ($id > 0) {
                    $items[] = [
                        'id_cancion'       => $id,
                        'titulo_custom'    => null,
                        'contenido_custom' => null,
                    ];
                }
            }
        }

        return $items;
    }

    public function getSongContentForMix(int $songId): array
    {
        $song = $this->repo->findById($songId, false, Auth::activeChurchId(), Auth::personalOwnerId());
        if ($song === null || (int) ($song['activo'] ?? 0) !== 1) {
            throw new RuntimeException('La alabanza seleccionada no existe.');
        }
        $this->assertCanAccessSong($song);

        return [
            'id'        => (int) $song['id'],
            'codigo'    => (string) ($song['codigo'] ?? ''),
            'titulo'    => (string) ($song['titulo'] ?? ''),
            'tono'      => (string) ($song['tono'] ?? ''),
            'contenido' => (string) ($song['contenido'] ?? ''),
        ];
    }

    private function extractCodeLetter(string $title): string
    {
        $upper = mb_strtoupper(trim($title), 'UTF-8');
        $normalized = strtr($upper, [
            'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A',
            'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
            'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
            'Ñ' => 'N',
        ]);

        if (preg_match('/[A-Z]/', $normalized, $matches)) {
            return $matches[0];
        }

        return 'X';
    }

    public function registerView(int $songId): void
    {
        $song = $this->repo->findById($songId, false, Auth::activeChurchId(), Auth::personalOwnerId());
        if ($song !== null && (int) ($song['borrador'] ?? 0) === 1) {
            return;
        }
        $this->repo->incrementViews($songId);
    }

    public function buildSlidesPayload(int $songId): array
    {
        $includeDeleted = Auth::hasRole(['Administrador']);
        $song = $this->repo->findById($songId, $includeDeleted, Auth::activeChurchId(), Auth::personalOwnerId());

        if ($song === null) {
            throw new RuntimeException('La canción solicitada no existe.');
        }
        $this->assertCanAccessSong($song);

        $mixChildren = $this->repo->findMixChildren($songId);
        $isMix = !empty($mixChildren);

        $slides       = [];
        $slideIndex   = 1;
        $anyHasChords = false;

        if ($isMix) {
            // Si es un Mix: cada canción hija aporta sus diapositivas en orden
            foreach ($mixChildren as $child) {
                $blocks = $this->splitContentIntoBlocks($child['contenido']);

                foreach ($blocks as $blockIndex => $block) {
                    if (!empty($block['has_chords'])) {
                        $anyHasChords = true;
                    }
                    $slides[] = [
                        'slide'         => $slideIndex++,
                        'codigo'        => trim((string) ($child['codigo'] ?? '')) !== '' ? $child['codigo'] : $song['codigo'],
                        'titulo'        => $child['titulo'],
                        'tono'          => $child['tono'],
                        'autores'       => $child['autores'] ?? '',
                        'mix_titulo'    => $song['titulo'],
                        'seccion'       => $block['section'],
                        'duracion'      => $block['duration'],
                        'es_inicio'     => $blockIndex === 0,
                        'texto'         => $block['text'],
                        'texto_acordes' => !empty($block['has_chords']) ? $block['raw_text'] : '',
                        'tiene_acordes' => !empty($block['has_chords']),
                        'lineas'        => $block['lines'],
                    ];
                }
            }
        } else {
            // Canción individual
            $blocks = $this->splitContentIntoBlocks($song['contenido']);
            $authorsText = $this->getAuthorsLabel($songId);

            foreach ($blocks as $blockIndex => $block) {
                if (!empty($block['has_chords'])) {
                    $anyHasChords = true;
                }
                $slides[] = [
                    'slide'         => $slideIndex++,
                    'codigo'        => $song['codigo'],
                    'titulo'        => $song['titulo'],
                    'tono'          => $song['tono'],
                    'autores'       => $authorsText,
                    'mix_titulo'    => null,
                    'seccion'       => $block['section'],
                    'duracion'      => $block['duration'],
                    'es_inicio'     => $blockIndex === 0,
                    'texto'         => $block['text'],
                    'texto_acordes' => !empty($block['has_chords']) ? $block['raw_text'] : '',
                    'tiene_acordes' => !empty($block['has_chords']),
                    'lineas'        => $block['lines'],
                ];
            }
        }

        return [
            'song'       => $song,
            'is_mix'     => $isMix,
            'has_chords' => $anyHasChords,
            'slides'     => $slides,
        ];
    }

    /**
     * Guarda duraciones (en segundos) por diapositiva directamente dentro del texto de la canción o Mix.
     *
     * @param array<int, int|string|null> $rawDurations Lista indexada (0..N-1) correspondiente a las diapositivas de letra
     * @return array{updated_count:int, durations:array<int, ?int>}
     */
    public function saveSlideTimings(int $songId, array $rawDurations, int $userId): array
    {
        $song = $this->getSongForEdit($songId);
        $durations = [];
        foreach ($rawDurations as $idx => $val) {
            if ($val === null || $val === '' || $val === false) {
                $durations[(int) $idx] = null;
                continue;
            }
            $sec = (int) round((float) $val);
            $durations[(int) $idx] = $sec > 0 ? min($sec, 3600) : null;
        }

        $mixChildren = $this->repo->findMixChildren($songId);
        $isMix       = !empty($mixChildren);
        $updatedDurations = [];

        if ($isMix) {
            $offset = 0;
            $contentsByMixItemId = [];

            foreach ($mixChildren as $child) {
                $mixItemId  = (int) ($child['mix_item_id'] ?? 0);
                $rawContent = (string) ($child['contenido'] ?? '');
                $blocks     = $this->splitContentIntoBlocks($rawContent);
                $count      = count($blocks);
                if ($mixItemId <= 0 || $count === 0) {
                    continue;
                }

                $slice = [];
                for ($i = 0; $i < $count; $i++) {
                    if (array_key_exists($offset + $i, $durations)) {
                        $slice[$i] = $durations[$offset + $i];
                    }
                }
                $offset += $count;

                $newContent = $this->applyTimingsToRawContent($rawContent, $slice);
                $contentsByMixItemId[$mixItemId] = $newContent;

                foreach ($this->splitContentIntoBlocks($newContent) as $b) {
                    $updatedDurations[] = $b['duration'];
                }
            }

            if (empty($contentsByMixItemId)) {
                throw new RuntimeException('No hay diapositivas disponibles en este Mix para guardar tiempos.');
            }

            $this->repo->updateMixChildrenContents($songId, $contentsByMixItemId, $userId);
        } else {
            $rawContent = (string) ($song['contenido'] ?? '');
            if (trim($rawContent) === '') {
                throw new RuntimeException('La canción no tiene diapositivas para guardar tiempos.');
            }

            $newContent = $this->applyTimingsToRawContent($rawContent, $durations);
            $this->repo->updateSongContent($songId, $newContent, $userId);

            foreach ($this->splitContentIntoBlocks($newContent) as $b) {
                $updatedDurations[] = $b['duration'];
            }
        }

        (new UserRepository())->incrementChanges($userId);

        $timedCount = count(array_filter($updatedDurations, static fn(?int $d): bool => $d !== null && $d > 0));
        Logger::info('Tiempos de diapositivas actualizados', [
            'id_cancion'   => $songId,
            'es_mix'       => $isMix,
            'slides_total' => count($updatedDurations),
            'slides_timed' => $timedCount,
            'usuario_id'   => $userId,
        ]);

        return [
            'updated_count' => $timedCount,
            'durations'     => $updatedDurations,
        ];
    }

    /**
     * Interpreta el contenido interior de una etiqueta [SECCION], [SECCION | 12s] o [12s].
     *
     * @return array{section:string, duration:?int}
     */
    private static function parseSlideHeaderTag(string $inner): array
    {
        $trimmed = trim($inner);
        if ($trimmed === '') {
            return ['section' => '', 'duration' => null];
        }

        if (preg_match('/^(\d{1,4})\s*s$/i', $trimmed, $m)) {
            $sec = (int) $m[1];
            return [
                'section'  => '',
                'duration' => $sec > 0 ? min($sec, 3600) : null,
            ];
        }

        if (preg_match('/^(.+?)\s*\|\s*(\d{1,4})\s*s$/i', $trimmed, $m)) {
            $sec = (int) $m[2];
            return [
                'section'  => mb_strtoupper(trim($m[1]), 'UTF-8'),
                'duration' => $sec > 0 ? min($sec, 3600) : null,
            ];
        }

        return [
            'section'  => mb_strtoupper($trimmed, 'UTF-8'),
            'duration' => null,
        ];
    }

    /**
     * Inyecta, actualiza o limpia las marcas de tiempo [SECCION | Ns] / [Ns] en el texto crudo.
     *
     * @param array<int, ?int> $durationsByIndex Mapa [indice_bloque => segundos|null]
     */
    private function applyTimingsToRawContent(string $rawContent, array $durationsByIndex): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($rawContent));
        $rawBlocks  = preg_split('/\n\s*\n/', $normalized) ?: [];
        $rebuilt    = [];
        $blockIdx   = 0;

        foreach ($rawBlocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $lines = array_values(array_filter(
                array_map('trim', explode("\n", $block)),
                static fn(string $l): bool => $l !== ''
            ));

            $section         = '';
            $existingDur     = null;
            if (!empty($lines) && preg_match('/^\[(.+)\]$/', $lines[0], $matches)) {
                $parsed      = self::parseSlideHeaderTag($matches[1]);
                $section     = $parsed['section'];
                $existingDur = $parsed['duration'];
                array_shift($lines);
            }

            if (empty($lines)) {
                continue;
            }

            $nextDur = array_key_exists($blockIdx, $durationsByIndex)
                ? $durationsByIndex[$blockIdx]
                : $existingDur;
            $blockIdx++;

            $headerLine = '';
            if ($section !== '' && $nextDur !== null && $nextDur > 0) {
                $headerLine = "[{$section} | {$nextDur}s]";
            } elseif ($section !== '') {
                $headerLine = "[{$section}]";
            } elseif ($nextDur !== null && $nextDur > 0) {
                $headerLine = "[{$nextDur}s]";
            }

            if ($headerLine !== '') {
                array_unshift($lines, $headerLine);
            }

            $rebuilt[] = implode("\n", $lines);
        }

        return implode("\n\n", $rebuilt);
    }

    private function splitContentIntoBlocks(string $rawContent): array
    {
        // Normalizar saltos de línea Windows/Mac/Linux
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($rawContent));

        // Dividir por una o más líneas en blanco
        $rawBlocks = preg_split('/\n\s*\n/', $normalized) ?: [];
        $result = [];

        foreach ($rawBlocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $lines = array_values(array_filter(
                array_map('trim', explode("\n", $block)),
                static fn(string $l): bool => $l !== ''
            ));

            $section  = '';
            $duration = null;

            // Si la primera línea viene entre corchetes, ej. [CORO], [CORO | 12s] o [12s], extraemos etiqueta y duración
            if (!empty($lines) && preg_match('/^\[(.+)\]$/', $lines[0], $matches)) {
                $parsed   = self::parseSlideHeaderTag($matches[1]);
                $section  = $parsed['section'];
                $duration = $parsed['duration'];
                array_shift($lines);
            }

            if (!empty($lines)) {
                $rawText    = implode("\n", $lines);
                $hasChords  = ChordPro::hasChords($rawText);
                $cleanText  = $hasChords ? ChordPro::stripChords($rawText) : $rawText;
                $cleanLines = explode("\n", $cleanText);
                $result[] = [
                    'section'    => $section,
                    'duration'   => $duration,
                    'text'       => $cleanText,
                    'raw_text'   => $rawText,
                    'has_chords' => $hasChords,
                    'lines'      => $cleanLines,
                ];
            }
        }

        return $result;
    }

    private function getAuthorsLabel(int $songId, ?int $churchId = null): string
    {
        $all = $this->repo->findAllActive(Auth::id(), Auth::hasRole(['Administrador']), $churchId ?? Auth::activeChurchId(), $churchId === null ? Auth::personalOwnerId() : null);
        foreach ($all as $item) {
            if ((int) $item['id'] === $songId) {
                return (string) ($item['autores'] ?? '');
            }
        }
        return '';
    }

    private function validateLineLengths(string $rawContent, ?int $churchId = null): void
    {
        $maxChars = $this->paramRepo->getInt('MAX_CARACTERES_LINEA', self::DEFAULT_MAX_CHARS_PER_LINE, $churchId);
        if ($maxChars <= 0) {
            return;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $rawContent);
        $lines      = explode("\n", $normalized);

        foreach ($lines as $index => $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || preg_match('/^\[.+\]$/', $trimmed)) {
                continue;
            }

            $length = mb_strlen(ChordPro::stripChords($trimmed), 'UTF-8');
            if ($length > $maxChars) {
                $lineNumber = $index + 1;
                throw new RuntimeException(
                    "La línea {$lineNumber} supera el límite de {$maxChars} caracteres permitidos ({$length} caracteres)."
                );
            }
        }
    }

    public function getProjectorConfig(): array
    {
        $bgColor            = trim((string) $this->paramRepo->getValue('PROYECTOR_BG_COLOR', '#0f172a'));
        $textColor          = trim((string) $this->paramRepo->getValue('PROYECTOR_TEXT_COLOR', '#f8fafc'));
        $titleColor         = trim((string) $this->paramRepo->getValue('PROYECTOR_TEXT_TITLE_COLOR', '#fbbf24'));
        $projectorFontSize  = $this->paramRepo->getInt('PROYECTOR_FONT_SIZE', 68);
        $himnarioFontSize   = $this->paramRepo->getInt('HIMNARIO_FONT_SIZE', $projectorFontSize);
        $hymnalOverflowMode = strtolower(trim((string) $this->paramRepo->getValue('HIMNARIO_MODO_DESBORDE', 'ajustar')));
        $hymnalLineWrapRaw  = trim((string) $this->paramRepo->getValue('HIMNARIO_AJUSTE_LINEA', '1'));
        $bibleFontSize      = $this->paramRepo->getInt('BIBLIA_FONT_SIZE', 52);
        $bibleOverflowMode  = strtolower(trim((string) $this->paramRepo->getValue('BIBLIA_MODO_DESBORDE', 'paginar')));
        $bibleMaxReadings   = $this->paramRepo->getInt('BIBLIA_MAX_LECTURAS', 10);
        $screensaverImage   = trim(str_replace('\\', '/', (string) $this->paramRepo->getValue('PROYECTOR_SALVAPANTALLAS', 'salvapantallas.svg')));
        $ccliNumero         = trim((string) $this->paramRepo->getValue('CCLI_NUMERO', ''));
        $showCreditsRaw     = trim((string) $this->paramRepo->getValue('PROYECTOR_MOSTRAR_CREDITOS', '1'));

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bgColor)) {
            $bgColor = '#0f172a';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $textColor)) {
            $textColor = '#f8fafc';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $titleColor)) {
            $titleColor = '#fbbf24';
        }
        if ($projectorFontSize < 20 || $projectorFontSize > 140) {
            $projectorFontSize = 68;
        }
        if ($himnarioFontSize < 20 || $himnarioFontSize > 140) {
            $himnarioFontSize = 68;
        }
        if (!in_array($hymnalOverflowMode, ['ajustar', 'paginar', 'scroll'], true)) {
            $hymnalOverflowMode = 'ajustar';
        }
        if ($bibleFontSize < 20 || $bibleFontSize > 140) {
            $bibleFontSize = 52;
        }
        if (!in_array($bibleOverflowMode, ['paginar', 'scroll'], true)) {
            $bibleOverflowMode = 'paginar';
        }
        if ($bibleMaxReadings < 1 || $bibleMaxReadings > 50) {
            $bibleMaxReadings = 10;
        }
        if (!ProjectorMediaService::isValidScreensaverValue($screensaverImage)) {
            $screensaverImage = 'salvapantallas.svg';
        }

        return [
            'bg_color'             => $bgColor,
            'text_color'           => $textColor,
            'accent_color'         => $titleColor,
            'font_size'            => $himnarioFontSize,
            'himnario_font_size'   => $himnarioFontSize,
            'hymnal_overflow_mode' => $hymnalOverflowMode,
            'hymnal_line_wrap'     => $hymnalLineWrapRaw !== '0',
            'bible_font_size'      => $bibleFontSize,
            'bible_overflow_mode'  => $bibleOverflowMode,
            'bible_max_readings'   => $bibleMaxReadings,
            'projector_font_size'  => $projectorFontSize,
            'screensaver_image'    => $screensaverImage,
            'ccli_numero'          => $ccliNumero,
            'show_credits'         => $showCreditsRaw !== '0',
        ];
    }

    public function getFormCatalogs(?int $excludeSongId = null, ?int $churchId = null): array
    {
        $targetChurchId  = $churchId ?? Auth::activeChurchId();
        $personalOwnerId = $targetChurchId === null ? Auth::personalOwnerId() : null;
        $langRepo        = new LanguageRepository();
        return [
            'types'               => $this->repo->getActiveTypes(),
            'authors'             => $this->repo->getActiveAuthors($targetChurchId, $personalOwnerId),
            'tags'                => $this->repo->getActiveTags($targetChurchId, $personalOwnerId),
            'availableSongs'      => $this->repo->getAvailableSongsForMix($excludeSongId, Auth::id(), Auth::hasRole(['Administrador']), $targetChurchId, $personalOwnerId),
            'tones'               => $this->repo->getActiveTones(),
            'languages'           => $langRepo->findAllActive(),
            'defaultLanguageId'   => $langRepo->getDefaultId(),
            'nextNumbersByLetter' => $this->repo->getNextNumbersByLetter($targetChurchId, $personalOwnerId),
            'maxCharsPerLine'     => $this->paramRepo->getInt('MAX_CARACTERES_LINEA', self::DEFAULT_MAX_CHARS_PER_LINE, $targetChurchId),
        ];
    }

    public function buildWindowDataExport(array $songIds = [], bool $exportAll = false): array
    {
        $authorsBySongId = [];
        $viewerId        = Auth::id();
        $isAdmin         = Auth::hasRole(['Administrador']);
        $churchId        = Auth::activeChurchId();
        $personalOwnerId = Auth::personalOwnerId();

        if ($exportAll) {
            $allSongs = $this->repo->findAllActive($viewerId, $isAdmin, $churchId, $personalOwnerId);
            $songIds  = [];
            foreach ($allSongs as $s) {
                $id = (int) $s['id'];
                $songIds[] = $id;
                $authorsBySongId[$id] = (string) ($s['autores'] ?? '');
            }
        } else {
            $songIds = array_values(array_unique(array_filter(
                array_map('intval', $songIds),
                static fn(int $id): bool => $id > 0
            )));
            if (!empty($songIds)) {
                foreach ($this->repo->findAllActive($viewerId, $isAdmin, $churchId, $personalOwnerId) as $s) {
                    $authorsBySongId[(int) $s['id']] = (string) ($s['autores'] ?? '');
                }
            }
        }

        if (empty($songIds)) {
            throw new RuntimeException('No hay canciones seleccionadas para exportar.');
        }

        $praise = [];
        foreach ($songIds as $songId) {
            $praise[] = $this->buildPraiseItem($songId, $authorsBySongId[$songId] ?? null);
        }

        return [
            'praise' => $praise,
        ];
    }

    public function buildPraiseItem(int $songId, ?string $preloadedAuthors = null): array
    {
        $includeDeleted = Auth::hasRole(['Administrador']);
        $song = $this->repo->findById($songId, $includeDeleted, Auth::activeChurchId(), Auth::personalOwnerId());

        if ($song === null) {
            throw new RuntimeException('La canción solicitada no existe.');
        }
        $this->assertCanAccessSong($song);

        $mixChildren = $this->repo->findMixChildren($songId);
        $isMix       = !empty($mixChildren);

        $code       = mb_strtolower(trim((string) ($song['codigo'] ?? '')), 'UTF-8');
        $name       = mb_strtolower(trim((string) ($song['titulo'] ?? '')), 'UTF-8');
        $typeRaw    = mb_strtolower(trim((string) ($song['tipo_nombre'] ?? '')), 'UTF-8');
        $pagina     = isset($song['pagina']) && $song['pagina'] !== null && $song['pagina'] !== '' ? (int) $song['pagina'] : null;
        $numero     = isset($song['numero']) && $song['numero'] !== null && $song['numero'] !== '' ? (int) $song['numero'] : null;
        $authorsRaw = $preloadedAuthors !== null ? $preloadedAuthors : $this->getAuthorsLabel($songId);
        $authors    = mb_strtolower(trim($authorsRaw), 'UTF-8');

        $info     = '';
        $infoHtml = '';
        $desc     = '';

        if ($isMix) {
            $info     = 'popurrí';
            $infoHtml = 'popurrí';
            $childTitles = array_map(
                static fn(array $c): string => htmlspecialchars(
                    mb_strtolower(trim((string) ($c['titulo'] ?? '')), 'UTF-8'),
                    ENT_NOQUOTES,
                    'UTF-8'
                ),
                $mixChildren
            );
            $desc = implode('<br />', array_filter($childTitles, static fn(string $t): bool => $t !== ''));
        } elseif ($pagina !== null || $numero !== null) {
            $infoParts     = [];
            $infoHtmlParts = [];
            if ($pagina !== null) {
                $infoParts[]     = "página {$pagina}";
                $infoHtmlParts[] = "página <strong>{$pagina}</strong>";
            }
            if ($numero !== null) {
                $infoParts[]     = "número {$numero}";
                $infoHtmlParts[] = "número <strong>{$numero}</strong>";
            }
            $info     = implode(' ', $infoParts);
            $infoHtml = implode(' ', $infoHtmlParts);
        } elseif ($authors !== '') {
            $info     = $authors;
            $infoHtml = htmlspecialchars($authors, ENT_NOQUOTES, 'UTF-8');
        }

        $isNoteType = in_array($typeRaw, ['nota', 'notas'], true);
        $body = [];

        // 1. Portada (slide inicial) — omitida para Notas
        if (!$isNoteType) {
            $introTitleHtml = $this->wrapIntroTitleHtml($name);
            $introSlide     = '<h4>' . htmlspecialchars($typeRaw, ENT_NOQUOTES, 'UTF-8') . '</h4>'
                . '<h1>' . $introTitleHtml . '</h1>'
                . ($infoHtml !== '' ? '<h3>' . $infoHtml . '</h3>' : '');
            $body[] = ['slide' => $introSlide];
        }

        // 2. Diapositivas de contenido
        if ($isMix) {
            foreach ($mixChildren as $child) {
                $blocks = $this->splitContentIntoBlocks((string) ($child['contenido'] ?? ''));
                foreach ($blocks as $block) {
                    $body[] = ['slide' => $this->formatExportSlideHtml($block['lines'], (string) $block['section'])];
                }
            }
        } else {
            $blocks = $this->splitContentIntoBlocks((string) ($song['contenido'] ?? ''));
            foreach ($blocks as $block) {
                $body[] = ['slide' => $this->formatExportSlideHtml($block['lines'], (string) $block['section'])];
            }
        }

        // 3. Cierre (slide final) — omitido para Notas
        if (!$isNoteType) {
            $body[] = ['slide' => '<h1>fin</h1>'];
        }

        $rawCreatedAt = trim((string) ($song['fecha_cre'] ?? ''));
        $createdAtTs  = ($rawCreatedAt !== '' && $rawCreatedAt !== '0000-00-00' && $rawCreatedAt !== '0000-00-00 00:00:00')
            ? strtotime($rawCreatedAt)
            : false;
        $createdAt = $createdAtTs !== false
            ? date('Y-m-d\TH:i:s', $createdAtTs) . '.000'
            : date('Y-m-d\TH:i:s') . '.000';

        $rawUpdatedAt = trim((string) ($song['fecha_mod'] ?? ''));
        $updatedAtTs  = ($rawUpdatedAt !== '' && $rawUpdatedAt !== '0000-00-00' && $rawUpdatedAt !== '0000-00-00 00:00:00')
            ? strtotime($rawUpdatedAt)
            : false;

        $exportItem = [
            'code'      => $code,
            'name'      => $name,
            'info'      => $info,
            'type'      => $typeRaw,
            'desc'      => $desc,
            'body'      => $body,
            'createdAt' => $createdAt,
        ];

        if ($updatedAtTs !== false) {
            $exportItem['updatedAt'] = date('Y-m-d\TH:i:s', $updatedAtTs) . '.000';
        }

        $exportItem['version'] = (int) ($song['version'] ?? 1);

        return $exportItem;
    }

    private function wrapIntroTitleHtml(string $lowerTitle, int $maxLineChars = 16): string
    {
        $words = preg_split('/\s+/', trim($lowerTitle)) ?: [];
        if (count($words) <= 2 || mb_strlen($lowerTitle, 'UTF-8') <= $maxLineChars) {
            return htmlspecialchars($lowerTitle, ENT_NOQUOTES, 'UTF-8');
        }

        $lines   = [];
        $current = '';
        foreach ($words as $word) {
            $candidate = $current === '' ? $word : ($current . ' ' . $word);
            if ($current !== '' && mb_strlen($candidate, 'UTF-8') > $maxLineChars) {
                $lines[] = htmlspecialchars($current, ENT_NOQUOTES, 'UTF-8');
                $current = $word;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $lines[] = htmlspecialchars($current, ENT_NOQUOTES, 'UTF-8');
        }

        return implode('<br />', $lines);
    }

    private function formatExportSlideHtml(array $lines, string $section): string
    {
        $formattedLines = [];
        foreach ($lines as $line) {
            $safe = htmlspecialchars($line, ENT_NOQUOTES, 'UTF-8');
            $formattedLines[] = (string) preg_replace('/(\/+)/', '<i>$1</i>', $safe);
        }

        $prefix = '';
        if (trim($section) !== '') {
            $prefix = '<h4>' . htmlspecialchars(mb_strtolower(trim($section), 'UTF-8'), ENT_NOQUOTES, 'UTF-8') . '</h4>';
        }

        return $prefix . implode('<br />', $formattedLines);
    }

    public function buildRepertoirePayload(array $songIds = [], bool $exportAll = false): array
    {
        return $this->buildWindowDataExport($songIds, $exportAll);
    }

    /**
     * Retorna los destinos (iglesias activas y/o Espacio Personal) a los que el usuario puede copiar alabanzas.
     * - Espacio Personal: disponible si el usuario tiene perfil Personal activo (excepto si $excludePersonal es true).
     * - Iglesias: iglesias activas donde tiene perfil de Administrador o Editor (excepto $excludeChurchId si se indica).
     *
     * @return array<int, array{id:string, nombre:string, rol_nombre:string, is_personal:bool}>
     */
    public static function isSongTransferEnabled(): bool
    {
        try {
            return (new ParameterRepository())->getInt('TRASPASO_CANCIONES_ACTIVO', 1) === 1;
        } catch (Throwable) {
            return true;
        }
    }

    public function getTransferTargetChurches(int $userId, ?int $excludeChurchId = null, bool $excludePersonal = false): array
    {
        if ($userId <= 0 || !self::isSongTransferEnabled()) {
            return [];
        }

        $churchTargets = [];
        $hasPersonal   = false;

        $profileRepo = new UserProfileRepository();
        $profiles    = $profileRepo->findActiveByUser($userId);

        foreach ($profiles as $p) {
            $scope = strtoupper(trim((string) ($p['rol_ambito'] ?? 'IGLESIA')));
            $role  = trim((string) ($p['rol_nombre'] ?? ''));

            if ($scope === 'PERSONAL') {
                $hasPersonal = true;
                continue;
            }

            if ($scope === 'GLOBAL' || strcasecmp($role, 'Super Administrador') === 0) {
                continue;
            }

            if (!in_array($role, ['Administrador', 'Editor'], true)) {
                continue;
            }

            $cid = (int) ($p['id_iglesia'] ?? 0);
            if ($cid <= 0 || ($excludeChurchId !== null && $cid === $excludeChurchId)) {
                continue;
            }

            if (!isset($churchTargets[$cid]) || strcasecmp($role, 'Administrador') === 0) {
                $churchTargets[$cid] = [
                    'id'          => (string) $cid,
                    'nombre'      => (string) ($p['iglesia_nombre'] ?? ''),
                    'rol_nombre'  => $role,
                    'is_personal' => false,
                ];
            }
        }

        usort($churchTargets, static fn(array $a, array $b): int => strcasecmp($a['nombre'], $b['nombre']));

        $targets = [];
        if ($hasPersonal && !$excludePersonal) {
            $targets[] = [
                'id'          => 'personal',
                'nombre'      => 'Mi Espacio Personal',
                'rol_nombre'  => 'Personal',
                'is_personal' => true,
            ];
        }

        foreach ($churchTargets as $ct) {
            $targets[] = $ct;
        }

        return $targets;
    }

    /**
     * Copia una alabanza de forma completa e independiente (sin referencias ni favoritos)
     * hacia otra iglesia o hacia el Espacio Personal del usuario.
     *
     * @param int|string $target 'personal' o ID numérico de la iglesia destino
     * @return array{new_song_id:int, codigo:string, titulo:string, target_church_name:string}
     */
    public function copySongToChurch(int $songId, int|string $target, int $userId): array
    {
        if (!self::isSongTransferEnabled()) {
            throw new RuntimeException('El traspaso de canciones está desactivado por el Super Administrador.');
        }

        $targetRaw        = is_string($target) ? strtolower(trim($target)) : (string) $target;
        $isTargetPersonal = ($targetRaw === 'personal');
        $targetChurchId   = $isTargetPersonal ? null : (int) $targetRaw;

        if (!$isTargetPersonal && $targetChurchId <= 0) {
            throw new RuntimeException('Debes seleccionar un destino válido.');
        }

        $song = $this->repo->findById($songId, false, Auth::activeChurchId(), Auth::personalOwnerId());
        if ($song === null || (int) ($song['activo'] ?? 0) !== 1) {
            throw new RuntimeException('La canción solicitada no existe o no está disponible.');
        }
        $this->assertCanAccessSong($song);

        $sourceChurchId   = $song['id_iglesia'] !== null ? (int) $song['id_iglesia'] : null;
        $isSourcePersonal = ($sourceChurchId === null);

        if ($isSourcePersonal && $isTargetPersonal) {
            throw new RuntimeException('La canción ya pertenece a tu Espacio Personal.');
        }
        if (!$isSourcePersonal && !$isTargetPersonal && $sourceChurchId === $targetChurchId) {
            throw new RuntimeException('La canción ya pertenece a la iglesia seleccionada.');
        }
        if (!$isSourcePersonal && !$isTargetPersonal && (int) ($song['dominio_publico'] ?? 0) !== 1) {
            throw new RuntimeException('Por cumplimiento de derechos de autor (CCLI), entre iglesias distintas solo se pueden copiar canciones marcadas como «Dominio público». Puedes copiar libremente hacia o desde tu Espacio Personal.');
        }

        $allowedTargets = $this->getTransferTargetChurches($userId, $sourceChurchId, $isSourcePersonal);
        $targetKey      = $isTargetPersonal ? 'personal' : (string) $targetChurchId;
        $targetSpace    = null;
        foreach ($allowedTargets as $t) {
            if ((string) $t['id'] === $targetKey) {
                $targetSpace = $t;
                break;
            }
        }

        if ($targetSpace === null) {
            throw new RuntimeException('No tienes permisos de escritura en el destino seleccionado.');
        }

        $personalOwnerId = $isTargetPersonal ? $userId : null;
        $sourceCode      = trim((string) ($song['codigo'] ?? ''));
        if ($sourceCode !== '' && !$this->repo->codeExistsAny($sourceCode, $targetChurchId, $personalOwnerId)) {
            $targetCode = $sourceCode;
        } else {
            $prefixLetter = $this->extractCodeLetter((string) ($song['titulo'] ?? ''));
            $targetCode   = $this->repo->generateNextCode($prefixLetter, $targetChurchId, $personalOwnerId);
        }

        $authorDetails = $this->repo->findAuthorDetailsBySong($songId);
        $tags          = is_array($song['tags'] ?? null) ? $song['tags'] : [];
        $mixChildren   = is_array($song['mix_children'] ?? null) ? $song['mix_children'] : [];

        $newSongId = $this->repo->duplicateToChurch(
            $song,
            $authorDetails,
            $tags,
            $mixChildren,
            $targetChurchId,
            $targetCode,
            $userId
        );

        (new UserRepository())->incrementChanges($userId);

        Logger::info('Canción copiada a otro espacio', [
            'source_song_id'   => $songId,
            'source_church_id' => $sourceChurchId,
            'new_song_id'      => $newSongId,
            'target_church_id' => $targetChurchId,
            'target_personal'  => $isTargetPersonal,
            'target_codigo'    => $targetCode,
            'usuario_id'       => $userId,
        ]);

        return [
            'new_song_id'        => $newSongId,
            'codigo'             => $targetCode,
            'titulo'             => (string) $song['titulo'],
            'target_church_name' => (string) $targetSpace['nombre'],
        ];
    }

    /**
     * Copia varias alabanzas seleccionadas a otra iglesia o al Espacio Personal de forma independiente.
     *
     * @param int[]      $songIds
     * @param int|string $target 'personal' o ID numérico de la iglesia destino
     * @return array{copied:int, skipped:int, target_church_name:string}
     */
    public function copyMultipleSongsToChurch(array $songIds, int|string $target, int $userId): array
    {
        if (!self::isSongTransferEnabled()) {
            throw new RuntimeException('El traspaso de canciones está desactivado por el Super Administrador.');
        }

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $songIds),
            static fn(int $id): bool => $id > 0
        )));

        if (empty($cleanIds)) {
            throw new RuntimeException('Selecciona al menos una canción para copiar.');
        }

        $targetRaw        = is_string($target) ? strtolower(trim($target)) : (string) $target;
        $isTargetPersonal = ($targetRaw === 'personal');
        $targetChurchId   = $isTargetPersonal ? null : (int) $targetRaw;

        if (!$isTargetPersonal && $targetChurchId <= 0) {
            throw new RuntimeException('Debes seleccionar un destino válido.');
        }

        $allowedTargets = $this->getTransferTargetChurches($userId, null, false);
        $targetKey      = $isTargetPersonal ? 'personal' : (string) $targetChurchId;
        $targetSpace    = null;
        foreach ($allowedTargets as $t) {
            if ((string) $t['id'] === $targetKey) {
                $targetSpace = $t;
                break;
            }
        }

        if ($targetSpace === null) {
            throw new RuntimeException('No tienes permisos de escritura en el destino seleccionado.');
        }

        $copied           = 0;
        $skipped          = 0;
        $copyrightBlocked = 0;
        foreach ($cleanIds as $songId) {
            try {
                $this->copySongToChurch($songId, $target, $userId);
                $copied++;
            } catch (RuntimeException $e) {
                $skipped++;
                if (str_contains($e->getMessage(), 'Dominio público')) {
                    $copyrightBlocked++;
                }
            }
        }

        if ($copied === 0) {
            if ($copyrightBlocked > 0) {
                throw new RuntimeException('Por cumplimiento de derechos de autor (CCLI), entre iglesias distintas solo se pueden copiar canciones marcadas como «Dominio público». Ninguna de las seleccionadas tenía esa marca.');
            }
            throw new RuntimeException('No se pudo copiar ninguna de las canciones seleccionadas (puede que ya pertenezcan a ese destino).');
        }

        return [
            'copied'             => $copied,
            'skipped'            => $skipped,
            'target_church_name' => (string) $targetSpace['nombre'],
        ];
    }
}
