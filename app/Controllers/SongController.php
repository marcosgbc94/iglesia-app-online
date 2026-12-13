<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\SimplePdf;
use App\Core\TextFormat;
use App\Repositories\ChurchRepository;
use App\Repositories\TagRepository;
use App\Repositories\UserProfileRepository;
use App\Services\SetlistService;
use App\Services\SongAudioService;
use App\Services\SongService;
use RuntimeException;

final class SongController extends Controller
{
    public function __construct()
    {
        $uri    = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $isJson = str_contains($accept, 'application/json')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains($uri, '/songs/api/')
            || str_contains($uri, '/search-lyrics')
            || str_contains($uri, '/songs/content/')
            || str_contains($uri, '/songs/favorite/')
            || str_contains($uri, '/songs/timings/');
        Auth::forbidSuperAdmin($isJson);
    }

    public function index(): void
    {
        Auth::requireLogin();

        $service        = new SongService();
        $isSuperAdmin   = Auth::isSuperAdmin();
        $isAdmin        = Auth::hasRole(['Administrador']);
        $canEdit        = Auth::hasRole(['Administrador', 'Editor']);
        $activeChurchId = Auth::activeChurchId();
        $churches       = ($isSuperAdmin && $activeChurchId === null)
            ? (new ChurchRepository())->findAllActive()
            : [];
        $selectedChurchId = $activeChurchId;

        if ($isSuperAdmin && $activeChurchId === null && !empty($churches)) {
            $requestedId      = (int) ($_GET['church_id'] ?? 0);
            $validChurchIds   = array_map(static fn(array $c): int => (int) ($c['id'] ?? 0), $churches);
            $selectedChurchId = ($requestedId > 0 && in_array($requestedId, $validChurchIds, true))
                ? $requestedId
                : (((int) ($churches[0]['id'] ?? 0)) ?: null);
        }

        $showDeleted  = $isAdmin && (($_GET['eliminadas'] ?? '') === '1');
        $showDrafts   = !$showDeleted && $canEdit && (($_GET['borradores'] ?? '') === '1');
        $mode         = $showDeleted ? 'deleted' : ($showDrafts ? 'drafts' : 'active');
        $deletedCount = $isAdmin ? $service->countDeletedSongs($selectedChurchId) : 0;
        $draftCount   = $canEdit ? $service->countDraftSongs($selectedChurchId) : 0;
        $favoriteIds  = ($showDeleted || $showDrafts) ? [] : $service->getUserFavoriteSongIds((int) Auth::id());

        $initialPerPage = 20;
        $paginated      = $service->listSongsPaginated($mode, [], 1, $initialPerPage, $selectedChurchId);
        $facets         = $service->getIndexFacets($mode, $selectedChurchId);

        $pageTitle = $showDeleted
            ? 'Canciones Eliminadas'
            : ($showDrafts ? 'Borradores' : 'Himnario');

        $transferTargets = $showDeleted
            ? []
            : $service->getTransferTargetChurches((int) Auth::id(), $selectedChurchId, Auth::isPersonal());

        $savedSetlists = (!$showDeleted && !$showDrafts)
            ? (new SetlistService())->listSetlists($selectedChurchId)
            : [];

        $this->view('songs/index', [
            'title'            => $pageTitle,
            'user'             => Auth::user(),
            'songs'            => $paginated['items'],
            'pagination'       => [
                'page'        => $paginated['page'],
                'per_page'    => $paginated['per_page'],
                'total'       => $paginated['total'],
                'total_pages' => $paginated['total_pages'],
            ],
            'facets'           => $facets,
            'mode'             => $mode,
            'favoriteIds'      => $favoriteIds,
            'showDeleted'      => $showDeleted,
            'showDrafts'       => $showDrafts,
            'deletedCount'     => $deletedCount,
            'draftCount'       => $draftCount,
            'isSuperAdmin'     => $isSuperAdmin,
            'canExportJs'      => $this->hasSuperAdminProfile(),
            'activeChurchId'   => $activeChurchId,
            'selectedChurchId' => $selectedChurchId,
            'churches'         => $churches,
            'transferTargets'  => $transferTargets,
            'savedSetlists'    => $savedSetlists,
            'success'          => $this->pullFlash('flash_success'),
            'error'            => $this->pullFlash('flash_error'),
        ]);
    }

    public function listJson(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        $service        = new SongService();
        $isSuperAdmin   = Auth::isSuperAdmin();
        $isAdmin        = Auth::hasRole(['Administrador']);
        $canEdit        = Auth::hasRole(['Administrador', 'Editor']);
        $currentUserId  = Auth::id();
        $activeChurchId = Auth::activeChurchId();

        $selectedChurchId = $activeChurchId;
        if ($isSuperAdmin && $activeChurchId === null && !empty($_GET['church_id'])) {
            $reqChurchId = (int) $_GET['church_id'];
            if ($reqChurchId > 0) {
                $selectedChurchId = $reqChurchId;
            }
        }

        $reqMode     = strtolower(trim((string) ($_GET['mode'] ?? 'active')));
        $showDeleted = $isAdmin && $reqMode === 'deleted';
        $showDrafts  = !$showDeleted && $canEdit && $reqMode === 'drafts';
        $mode        = $showDeleted ? 'deleted' : ($showDrafts ? 'drafts' : 'active');

        $filters = [
            'q'      => (string) ($_GET['q'] ?? ''),
            'field'  => (string) ($_GET['field'] ?? ''),
            'value'  => (string) ($_GET['value'] ?? ''),
            'letter' => (string) ($_GET['letter'] ?? ''),
            'fav'    => ($_GET['fav'] ?? '') === '1',
            'notes'  => ($_GET['notes'] ?? '') === '1',
        ];
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = (int) ($_GET['per_page'] ?? 20);
        if (!in_array($perPage, [20, 50, 100], true)) {
            $perPage = 20;
        }

        $paginated   = $service->listSongsPaginated($mode, $filters, $page, $perPage, $selectedChurchId);
        $favoriteMap = ($showDeleted || $showDrafts)
            ? []
            : array_flip(array_map('intval', $service->getUserFavoriteSongIds((int) $currentUserId)));

        $transferTargets = $showDeleted
            ? []
            : $service->getTransferTargetChurches((int) $currentUserId, $selectedChurchId, Auth::isPersonal());

        $snippets = is_array($paginated['snippets'] ?? null) ? $paginated['snippets'] : [];
        $items    = [];

        foreach ($paginated['items'] as $s) {
            $id             = (int) $s['id'];
            $formattedTitle = TextFormat::songTitle((string) ($s['titulo'] ?? ''));
            $isFav          = !$showDeleted && !$showDrafts && isset($favoriteMap[$id]);
            $isNote         = in_array(mb_strtolower(trim((string) ($s['tipo_nombre'] ?? '')), 'UTF-8'), ['nota', 'notas'], true);

            $tags = [];
            if (!empty($s['tags_meta'])) {
                foreach (explode('||', (string) $s['tags_meta']) as $rawEntry) {
                    $parts    = explode('::', $rawEntry, 2);
                    $tagLabel = trim($parts[0] ?? '');
                    $tagColor = $parts[1] ?? 'primary';
                    if ($tagLabel === '') {
                        continue;
                    }
                    $tags[] = [
                        'nombre'      => $tagLabel,
                        'badge_class' => TagRepository::badgeClasses($tagColor),
                    ];
                }
            } elseif (!empty($s['tags'])) {
                foreach (explode(', ', (string) $s['tags']) as $tagLabel) {
                    $tagLabel = trim($tagLabel);
                    if ($tagLabel === '') {
                        continue;
                    }
                    $tags[] = [
                        'nombre'      => $tagLabel,
                        'badge_class' => TagRepository::badgeClasses('primary'),
                    ];
                }
            }

            $songChurchId         = (int) ($s['id_iglesia'] ?? 0);
            $songTargetKey        = $songChurchId > 0 ? (string) $songChurchId : 'personal';
            $rowHasTransferTarget = false;
            if (!$showDeleted && !empty($transferTargets)) {
                foreach ($transferTargets as $tCh) {
                    if ((string) ($tCh['id'] ?? '') !== $songTargetKey) {
                        $rowHasTransferTarget = true;
                        break;
                    }
                }
            }

            $isOwner         = $currentUserId !== null && (int) ($s['usuario_cre'] ?? 0) === $currentUserId;
            $canEditRow      = !$showDeleted && $canEdit && ((int) ($s['editable'] ?? 0) === 1 || $isAdmin || $isOwner);
            $canDeleteRow    = !$showDeleted && $canEdit && ((int) ($s['eliminable'] ?? 0) === 1 || $isAdmin || $isOwner);
            $draftOwnerLabel = '';
            if ((int) ($s['borrador'] ?? 0) === 1 && $isAdmin) {
                $draftOwnerName  = trim((string) ($s['creado_por_nombre'] ?? ''));
                $draftOwnerUser  = trim((string) ($s['creado_por_usuario'] ?? ''));
                $draftOwnerLabel = $draftOwnerName !== ''
                    ? ($draftOwnerUser !== '' ? "{$draftOwnerName} (@{$draftOwnerUser})" : $draftOwnerName)
                    : ($draftOwnerUser !== '' ? "@{$draftOwnerUser}" : 'Sin usuario');
            }

            $items[] = [
                'id'                      => $id,
                'codigo'                  => (string) ($s['codigo'] ?? ''),
                'titulo'                  => $formattedTitle,
                'pagina'                  => !empty($s['pagina']) ? (int) $s['pagina'] : null,
                'numero'                  => !empty($s['numero']) ? (int) $s['numero'] : null,
                'tono'                    => (string) ($s['tono'] ?? ''),
                'tipo_nombre'             => (string) ($s['tipo_nombre'] ?? ''),
                'idioma_nombre'           => (string) ($s['idioma_nombre'] ?? 'Español'),
                'autores'                 => (string) ($s['autores'] ?? ''),
                'tags'                    => $tags,
                'borrador'                => (int) ($s['borrador'] ?? 0) === 1,
                'visible'                 => (int) ($s['visible'] ?? 1) === 1,
                'dominio_publico'         => (int) ($s['dominio_publico'] ?? 0) === 1,
                'is_favorite'             => $isFav,
                'is_note'                 => $isNote,
                'draft_owner_label'       => $draftOwnerLabel,
                'can_edit'                => $canEditRow,
                'can_delete'              => $canDeleteRow,
                'row_has_transfer_target' => $rowHasTransferTarget,
                'song_target_key'         => $songTargetKey,
                'snippet'                 => (string) ($snippets[(string) $id] ?? ''),
            ];
        }

        // Opcional: hidratar metadatos de canciones guardadas en el Centro de exportación (otras páginas)
        $setlistItems = null;
        if ($mode === 'active' && !empty($_GET['setlist_ids'])) {
            $rawSetlistIds = array_map('intval', explode(',', (string) $_GET['setlist_ids']));
            $metaRows      = $service->getSetlistMetadataByIds($rawSetlistIds, $selectedChurchId);
            $setlistItems  = [];
            foreach ($metaRows as $m) {
                $setlistItems[(string) ((int) $m['id'])] = [
                    'id'     => (string) ((int) $m['id']),
                    'title'  => TextFormat::songTitle((string) ($m['titulo'] ?? '')),
                    'code'   => (string) ($m['codigo'] ?? ''),
                    'tone'   => (string) ($m['tono'] ?? ''),
                    'type'   => (string) ($m['tipo_nombre'] ?? ''),
                    'pagina' => !empty($m['pagina']) ? (string) ((int) $m['pagina']) : '',
                    'numero' => !empty($m['numero']) ? (string) ((int) $m['numero']) : '',
                ];
            }
        }

        $response = [
            'ok'         => true,
            'items'      => $items,
            'pagination' => [
                'page'        => $paginated['page'],
                'per_page'    => $paginated['per_page'],
                'total'       => $paginated['total'],
                'total_pages' => $paginated['total_pages'],
            ],
            'snippets'   => $snippets,
        ];
        if ($setlistItems !== null) {
            $response['setlist_items'] = $setlistItems;
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function searchLyrics(): void
    {
        Auth::requireLogin();

        header('Content-Type: application/json; charset=utf-8');
        $query    = (string) ($_GET['q'] ?? '');
        $churchId = null;
        if (Auth::isSuperAdmin() && Auth::activeChurchId() === null && !empty($_GET['church_id'])) {
            $reqChurchId = (int) $_GET['church_id'];
            if ($reqChurchId > 0) {
                $churchId = $reqChurchId;
            }
        }
        $service = new SongService();
        $result  = $service->searchSongsBySlides($query, $churchId);

        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function contentJson(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service = new SongService();
            $song    = $service->getSongContentForMix((int) $id);
            $song['titulo'] = TextFormat::songTitle($song['titulo']);

            echo json_encode([
                'ok'   => true,
                'song' => $song,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RuntimeException $e) {
            http_response_code(404);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function previewJson(string $id): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service = new SongService();
            $payload = $service->buildSlidesPayload((int) $id);
            $song    = $payload['song'];
            $slides  = array_map(static function (array $sl): array {
                return [
                    'slide'     => (int) ($sl['slide'] ?? 0),
                    'codigo'    => (string) ($sl['codigo'] ?? ''),
                    'titulo'    => TextFormat::songTitle((string) ($sl['titulo'] ?? '')),
                    'tono'      => (string) ($sl['tono'] ?? ''),
                    'autores'   => (string) ($sl['autores'] ?? ''),
                    'seccion'   => (string) ($sl['seccion'] ?? ''),
                    'es_inicio' => !empty($sl['es_inicio']),
                    'texto'     => (string) ($sl['texto'] ?? ''),
                ];
            }, $payload['slides']);

            echo json_encode([
                'ok'     => true,
                'is_mix' => !empty($payload['is_mix']),
                'song'   => [
                    'id'          => (int) ($song['id'] ?? 0),
                    'codigo'      => (string) ($song['codigo'] ?? ''),
                    'titulo'      => TextFormat::songTitle((string) ($song['titulo'] ?? '')),
                    'tono'        => (string) ($song['tono'] ?? ''),
                    'tipo_nombre'   => (string) ($song['tipo_nombre'] ?? ''),
                    'idioma_nombre' => (string) ($song['idioma_nombre'] ?? 'Español'),
                    'autores'     => (string) ($slides[0]['autores'] ?? ''),
                ],
                'slides' => $slides,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RuntimeException $e) {
            http_response_code(404);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function create(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $service        = new SongService();
        $isSuperAdmin   = Auth::isSuperAdmin();
        $churches       = $isSuperAdmin ? (new ChurchRepository())->findAllActive() : [];
        $activeChurchId = Auth::activeChurchId();
        $catalogs       = $service->getFormCatalogs(null, $activeChurchId);
        $audioUsage     = SongAudioService::getScopeUsage($activeChurchId, $activeChurchId === null ? Auth::personalOwnerId() : null);

        $this->view('songs/form', [
            'title'               => 'Nueva Canción',
            'user'                => Auth::user(),
            'song'                => null,
            'types'               => $catalogs['types'],
            'authors'             => $catalogs['authors'],
            'tags'                => $catalogs['tags'],
            'availableSongs'      => $catalogs['availableSongs'],
            'tones'               => $catalogs['tones'],
            'languages'           => $catalogs['languages'],
            'defaultLanguageId'   => $catalogs['defaultLanguageId'],
            'nextNumbersByLetter' => $catalogs['nextNumbersByLetter'],
            'maxCharsPerLine'     => $catalogs['maxCharsPerLine'],
            'projectorConfig'     => $service->getProjectorConfig(),
            'audioUsage'          => $audioUsage,
            'isSuperAdmin'        => $isSuperAdmin,
            'churches'            => $churches,
            'activeChurchId'      => $activeChurchId,
            'isFavorite'          => false,
            'error'               => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        try {
            $service = new SongService();
            $service->createSong($_POST, Auth::id(), $_FILES['audio_file'] ?? null);
            $isDraft = (($_POST['save_mode'] ?? '') === 'draft');

            $_SESSION['flash_success'] = $isDraft
                ? 'Borrador guardado correctamente.'
                : 'Canción registrada correctamente.';
            $this->redirect($isDraft ? '/songs?borradores=1' : '/songs');
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs/create');
        }
    }

    public function edit(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $songId = (int) $id;

        try {
            $service      = new SongService();
            $song         = $service->getSongForEdit($songId);
            $songChurchId    = (int) ($song['id_iglesia'] ?? 0);
            $resolvedChurch  = $songChurchId > 0 ? $songChurchId : null;
            $personalOwnerId = $resolvedChurch === null ? (int) ($song['usuario_cre'] ?? Auth::personalOwnerId() ?? 0) : null;
            $catalogs        = $service->getFormCatalogs($songId, $resolvedChurch);
            $audioUsage      = SongAudioService::getScopeUsage($resolvedChurch, $personalOwnerId);
            $isFavorite      = $service->isFavorite((int) Auth::id(), $songId);

            $this->view('songs/form', [
                'title'               => 'Editar Canción',
                'user'                => Auth::user(),
                'song'                => $song,
                'types'               => $catalogs['types'],
                'authors'             => $catalogs['authors'],
                'tags'                => $catalogs['tags'],
                'availableSongs'      => $catalogs['availableSongs'],
                'tones'               => $catalogs['tones'],
                'languages'           => $catalogs['languages'],
                'defaultLanguageId'   => $catalogs['defaultLanguageId'],
                'nextNumbersByLetter' => $catalogs['nextNumbersByLetter'],
                'maxCharsPerLine'     => $catalogs['maxCharsPerLine'],
                'projectorConfig'     => $service->getProjectorConfig(),
                'audioUsage'          => $audioUsage,
                'isSuperAdmin'        => Auth::isSuperAdmin(),
                'churches'            => [],
                'activeChurchId'      => $songChurchId > 0 ? $songChurchId : Auth::activeChurchId(),
                'isFavorite'          => $isFavorite,
                'error'               => $this->pullFlash('flash_error'),
            ]);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $songId = (int) $id;

        try {
            $service  = new SongService();
            $existing = $service->getSongForEdit($songId);
            $wasDraft = (int) ($existing['borrador'] ?? 0) === 1;
            $stayDraft = $wasDraft && (($_POST['save_mode'] ?? '') === 'draft');

            $service->updateSong($songId, $_POST, Auth::id(), $_FILES['audio_file'] ?? null);

            if ($wasDraft && !$stayDraft) {
                $_SESSION['flash_success'] = 'Canción publicada correctamente en el himnario.';
            } elseif ($stayDraft) {
                $_SESSION['flash_success'] = 'Borrador actualizado correctamente.';
            } else {
                $_SESSION['flash_success'] = 'Canción actualizada (nueva versión guardada).';
            }
            $this->redirect($stayDraft ? '/songs?borradores=1' : '/songs');
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect("/songs/edit/{$songId}");
        }
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $songId = (int) $id;

        try {
            $service = new SongService();
            $service->deleteSong($songId, Auth::id());

            $_SESSION['flash_success'] = 'Canción eliminada correctamente.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/songs');
    }

    public function restore(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $songId = (int) $id;

        try {
            $service = new SongService();
            $song    = $service->restoreSong($songId, Auth::id());

            $_SESSION['flash_success'] = 'Canción "' . TextFormat::songTitle((string) $song['titulo']) . '" restablecida correctamente.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $redirectTo = (($_POST['redirect'] ?? '') === 'deleted') ? '/songs?eliminadas=1' : '/songs';
        $this->redirect($redirectTo);
    }

    public function toggleFavorite(string $id): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        $songId = (int) $id;
        $userId = (int) Auth::id();

        try {
            $service = new SongService();
            $result  = $service->toggleFavorite($songId, $userId);

            echo json_encode([
                'ok'          => true,
                'song_id'     => $result['song_id'],
                'is_favorite' => $result['is_favorite'],
            ], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            http_response_code(404);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function saveTimings(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        header('Content-Type: application/json; charset=utf-8');

        $songId = (int) $id;
        $rawTimings = $_POST['timings'] ?? null;
        if (is_string($rawTimings)) {
            $decoded = json_decode($rawTimings, true);
            $rawTimings = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($rawTimings)) {
            http_response_code(400);
            echo json_encode([
                'ok'    => false,
                'error' => 'Formato de tiempos inválido.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $service = new SongService();
            $result  = $service->saveSlideTimings($songId, $rawTimings, (int) Auth::id());

            echo json_encode([
                'ok'            => true,
                'updated_count' => $result['updated_count'],
                'durations'     => $result['durations'],
            ], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            http_response_code(403);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function slides(string $id): void
    {
        Auth::requireLogin();
        $songId = (int) $id;

        try {
            $service = new SongService();
            $payload = $service->buildSlidesPayload($songId);
            $service->registerView($songId);

            $songChurchId    = (int) ($payload['song']['id_iglesia'] ?? 0);
            $isDeletedSong   = (int) ($payload['song']['vigencia'] ?? 1) === 0 || (int) ($payload['song']['activo'] ?? 1) === 0;
            $transferTargets = $isDeletedSong
                ? []
                : $service->getTransferTargetChurches(
                    (int) Auth::id(),
                    $songChurchId > 0 ? $songChurchId : null,
                    $songChurchId === 0
                );

            $setlistNav = !empty($_GET['setlist'])
                ? (new SetlistService())->buildSlidesNavigation((int) $_GET['setlist'], $songId)
                : null;

            $this->view('songs/slides', [
                'title'           => 'Diapositivas: ' . TextFormat::songTitle((string) $payload['song']['titulo']),
                'user'            => Auth::user(),
                'song'            => $payload['song'],
                'isMix'           => $payload['is_mix'],
                'slides'          => $payload['slides'],
                'isFavorite'      => $service->isFavorite((int) Auth::id(), $songId),
                'canExportJs'     => $this->hasSuperAdminProfile(),
                'praiseExport'    => $service->buildWindowDataExport([$songId], false),
                'projectorConfig' => $service->getProjectorConfig(),
                'transferTargets' => $transferTargets,
                'setlistNav'      => $setlistNav,
                'success'         => $this->pullFlash('flash_success'),
                'error'           => $this->pullFlash('flash_error'),
            ]);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    public function projectorScreen(): void
    {
        Auth::requireLogin();

        $service = new SongService();

        $this->view('songs/projector_screen', [
            'title'           => 'Pantalla de Proyección - Himnario',
            'projectorConfig' => $service->getProjectorConfig(),
        ]);
    }

    public function stageScreen(): void
    {
        Auth::requireLogin();

        $this->view('songs/stage_screen', [
            'title' => 'Pantalla de Retorno - Himnario',
        ]);
    }

    public function exportJs(string $id): void
    {
        Auth::requireLogin();
        if (!$this->hasSuperAdminProfile()) {
            $_SESSION['flash_error'] = 'No tienes permisos para exportar canciones en formato JS.';
            $this->redirect('/songs');
        }
        $songId = (int) $id;

        try {
            $service = new SongService();
            $payload = $service->buildWindowDataExport([$songId], false);
            $code    = (string) ($payload['praise'][0]['code'] ?? 'cancion');

            $json = json_encode(
                $payload,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            $filename = 'data.hymnal.' . $code . '.js';

            header('Content-Type: application/javascript; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            echo "window.data = " . $json . ";\n";
            exit;
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    public function exportPdf(string $id): void
    {
        Auth::requireLogin();
        $songId = (int) $id;

        try {
            $service = new SongService();
            $payload = $service->buildSlidesPayload($songId);
            $song    = $payload['song'];
            $code    = trim((string) ($song['codigo'] ?? ''));
            $title   = TextFormat::songTitle((string) ($song['titulo'] ?? 'Canción'));

            $footerLeft = $code !== '' ? "Himnario · {$code} - {$title}" : "Himnario · {$title}";
            $pdf = new SimplePdf($footerLeft);
            $this->appendSongToPdf($pdf, $payload);

            $rawBase = trim(($code !== '' ? $code . ' - ' : '') . $title);
            $this->sendPdfDownload($pdf->output(), $rawBase);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    public function exportPdfRepertoire(): void
    {
        Auth::requireLogin();

        $rawIds  = is_array($_POST['song_ids'] ?? null) ? $_POST['song_ids'] : [];
        $songIds = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn(int $v): bool => $v > 0
        )));

        if (empty($songIds)) {
            $_SESSION['flash_error'] = 'Selecciona al menos una canción para exportar a PDF.';
            $this->redirect('/songs');
        }

        try {
            $service  = new SongService();
            $payloads = [];
            foreach ($songIds as $songId) {
                try {
                    $payloads[] = $service->buildSlidesPayload($songId);
                } catch (RuntimeException) {
                    // Omitir IDs inexistentes o inaccesibles
                }
            }

            if (empty($payloads)) {
                $_SESSION['flash_error'] = 'No se encontraron canciones válidas para exportar.';
                $this->redirect('/songs');
            }

            $count = count($payloads);
            if ($count === 1) {
                $song       = $payloads[0]['song'];
                $code       = trim((string) ($song['codigo'] ?? ''));
                $title      = TextFormat::songTitle((string) ($song['titulo'] ?? 'Canción'));
                $footerLeft = $code !== '' ? "Himnario · {$code} - {$title}" : "Himnario · {$title}";
                $rawBase    = trim(($code !== '' ? $code . ' - ' : '') . $title);
            } else {
                $footerLeft = "Himnario · Repertorio ({$count} canciones)";
                $rawBase    = 'Himnario - Repertorio ' . date('Y-m-d');
            }

            $pdf = new SimplePdf($footerLeft);
            foreach ($payloads as $index => $payload) {
                if ($index > 0) {
                    $pdf->addPage();
                }
                $this->appendSongToPdf($pdf, $payload);
            }

            $this->sendPdfDownload($pdf->output(), $rawBase);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    public function printSong(string $id): void
    {
        Auth::requireLogin();
        $songId = (int) $id;

        try {
            $service = new SongService();
            $payload = $service->buildSlidesPayload($songId);
            $song    = $payload['song'];
            $code    = trim((string) ($song['codigo'] ?? ''));
            $title   = TextFormat::songTitle((string) ($song['titulo'] ?? 'Canción'));
            $docTitle = $code !== '' ? "{$code} - {$title}" : $title;

            $this->view('songs/print', [
                'docTitle' => $docTitle,
                'payloads' => [$payload],
            ]);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    public function printRepertoire(): void
    {
        Auth::requireLogin();

        $rawIds  = is_array($_POST['song_ids'] ?? null) ? $_POST['song_ids'] : [];
        $songIds = array_values(array_unique(array_filter(
            array_map('intval', $rawIds),
            static fn(int $v): bool => $v > 0
        )));

        if (empty($songIds)) {
            $_SESSION['flash_error'] = 'Selecciona al menos una canción para imprimir.';
            $this->redirect('/songs');
        }

        try {
            $service  = new SongService();
            $payloads = [];
            foreach ($songIds as $songId) {
                try {
                    $payloads[] = $service->buildSlidesPayload($songId);
                } catch (RuntimeException) {
                    // Omitir IDs inexistentes o inaccesibles
                }
            }

            if (empty($payloads)) {
                $_SESSION['flash_error'] = 'No se encontraron canciones válidas para imprimir.';
                $this->redirect('/songs');
            }

            if (count($payloads) === 1) {
                $song     = $payloads[0]['song'];
                $code     = trim((string) ($song['codigo'] ?? ''));
                $title    = TextFormat::songTitle((string) ($song['titulo'] ?? 'Canción'));
                $docTitle = $code !== '' ? "{$code} - {$title}" : $title;
            } else {
                $docTitle = 'Himnario - Repertorio (' . count($payloads) . ' canciones)';
            }

            $this->view('songs/print', [
                'docTitle' => $docTitle,
                'payloads' => $payloads,
            ]);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function appendSongToPdf(SimplePdf $pdf, array $payload): void
    {
        $song   = $payload['song'];
        $slides = $payload['slides'] ?? [];
        $isMix  = (bool) ($payload['is_mix'] ?? false);

        $code  = trim((string) ($song['codigo'] ?? ''));
        $title = TextFormat::songTitle((string) ($song['titulo'] ?? 'Canción'));

        $metaParts = [];
        if (!empty($song['tipo_nombre'])) {
            $metaParts[] = (string) $song['tipo_nombre'];
        }
        if (!empty($song['tono'])) {
            $metaParts[] = 'Tono: ' . (string) $song['tono'];
        }
        if (!empty($song['numero'])) {
            $metaParts[] = 'N° ' . (int) $song['numero'];
        }
        if (!empty($song['pagina'])) {
            $metaParts[] = 'Pág. ' . (int) $song['pagina'];
        }
        $authors = trim((string) ($slides[0]['autores'] ?? ''));
        if ($authors !== '') {
            $metaParts[] = $authors;
        }

        $tagsLine = '';
        if (!empty($song['tags']) && is_array($song['tags'])) {
            $tagNames = [];
            foreach ($song['tags'] as $tg) {
                $name = trim((string) ($tg['nombre'] ?? ''));
                if ($name !== '') {
                    $tagNames[] = '#' . $name;
                }
            }
            $tagsLine = implode('  ', $tagNames);
        }

        $pdf->addSongHeader($code, $title, implode(' · ', $metaParts), $tagsLine);

        $lastSubTitle = '';
        foreach ($slides as $slide) {
            $subTitle = TextFormat::songTitle((string) ($slide['titulo'] ?? ''));
            if ($isMix && $subTitle !== '' && $subTitle !== $lastSubTitle) {
                $lastSubTitle = $subTitle;
                $pdf->addSubSongHeader($subTitle, (string) ($slide['tono'] ?? ''));
            }

            $section  = trim((string) ($slide['seccion'] ?? ''));
            $rawText  = str_replace(["\r\n", "\r"], "\n", (string) ($slide['texto'] ?? ''));
            $rawLines = explode("\n", $rawText);
            $pdf->addSlideBlock($section, $rawLines);
        }
    }

    private function sendPdfDownload(string $binary, string $rawBase): void
    {
        $safeUtf8  = preg_replace('/[\\\\\/:*?"<>|]+/u', '', $rawBase) ?: 'cancion';
        $asciiBase = function_exists('iconv')
            ? (@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $safeUtf8) ?: $safeUtf8)
            : $safeUtf8;
        $safeAscii = preg_replace('/[^A-Za-z0-9 _.-]+/', '', $asciiBase);
        $safeAscii = trim((string) $safeAscii) !== '' ? trim((string) $safeAscii) : 'cancion';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeAscii . '.pdf"; filename*=UTF-8\'\'' . rawurlencode($safeUtf8 . '.pdf'));
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: private, max-age=0, must-revalidate');

        echo $binary;
        exit;
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }

    private function hasSuperAdminProfile(): bool
    {
        if (Auth::isSuperAdmin()) {
            return true;
        }

        $userId = Auth::id();
        if ($userId === null || $userId <= 0) {
            return false;
        }

        $profiles = (new UserProfileRepository())->findActiveByUser($userId);
        foreach ($profiles as $p) {
            $scope = strtoupper(trim((string) ($p['rol_ambito'] ?? 'IGLESIA')));
            $role  = trim((string) ($p['rol_nombre'] ?? ''));
            if ($scope === 'GLOBAL' || strcasecmp($role, 'Super Administrador') === 0) {
                return true;
            }
        }

        return false;
    }

    public function exportRepertoire(): void
    {
        Auth::requireLogin();
        if (!$this->hasSuperAdminProfile()) {
            http_response_code(403);
            $message = 'Esta acción está reservada para el perfil de Super Administrador.';
            require dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }

        $exportAll = ($_POST['export_all'] ?? '0') === '1';
        $songIds   = is_array($_POST['song_ids'] ?? null) ? $_POST['song_ids'] : [];

        try {
            $service = new SongService();
            $payload = $service->buildWindowDataExport($songIds, $exportAll);

            $json = json_encode(
                $payload,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            $prefix   = $exportAll ? 'data.hymnal.' : 'data.hymnal.repertorio.';
            $filename = $prefix . date('Y-m-d') . '.js';

            header('Content-Type: application/javascript; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            echo "window.data = " . $json . ";\n";
            exit;
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

    public function transfer(string $id): void
    {
        Auth::requireLogin();
        $songId         = (int) $id;
        $rawTarget      = trim((string) ($_POST['target_church_id'] ?? ''));
        $target         = strtolower($rawTarget) === 'personal' ? 'personal' : (int) $rawTarget;
        $redirectTarget = (string) ($_POST['redirect'] ?? 'songs');

        try {
            $service = new SongService();
            $result  = $service->copySongToChurch($songId, $target, (int) Auth::id());

            $title = TextFormat::songTitle((string) $result['titulo']);
            $_SESSION['flash_success'] = "Alabanza \"{$title}\" copiada a {$result['target_church_name']} con código {$result['codigo']}.";
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        if ($redirectTarget === 'slides') {
            $this->redirect("/songs/slides/{$songId}");
        }
        if ($redirectTarget === 'drafts') {
            $this->redirect('/songs?borradores=1');
        }
        $this->redirect('/songs');
    }

    public function transferRepertoire(): void
    {
        Auth::requireLogin();

        $rawTarget = trim((string) ($_POST['target_church_id'] ?? ''));
        $target    = strtolower($rawTarget) === 'personal' ? 'personal' : (int) $rawTarget;
        $rawIds    = is_array($_POST['song_ids'] ?? null) ? $_POST['song_ids'] : [];

        try {
            $service = new SongService();
            $result  = $service->copyMultipleSongsToChurch($rawIds, $target, (int) Auth::id());

            $copied = (int) $result['copied'];
            $msg    = $copied === 1
                ? "1 alabanza copiada a {$result['target_church_name']}."
                : "{$copied} alabanzas copiadas a {$result['target_church_name']}.";
            if ((int) $result['skipped'] > 0) {
                $skipped = (int) $result['skipped'];
                $msg .= " ({$skipped} omitida" . ($skipped === 1 ? '' : 's') . ' por pertenecer ya a ese destino o no estar disponible).';
            }
            $_SESSION['flash_success'] = $msg;
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/songs');
    }

}
