<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\TextFormat;
use App\Services\SongService;
use RuntimeException;

final class SongController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $service      = new SongService();
        $isAdmin      = Auth::hasRole(['Administrador']);
        $showDeleted  = $isAdmin && (($_GET['eliminadas'] ?? '') === '1');
        $deletedCount = $isAdmin ? $service->countDeletedSongs() : 0;
        $favoriteIds  = $showDeleted ? [] : $service->getUserFavoriteSongIds((int) Auth::id());

        $this->view('songs/index', [
            'title'        => $showDeleted ? 'Canciones Eliminadas' : 'Himnario',
            'user'         => Auth::user(),
            'songs'        => $showDeleted ? $service->listDeletedSongs() : $service->listSongs(),
            'favoriteIds'  => $favoriteIds,
            'showDeleted'  => $showDeleted,
            'deletedCount' => $deletedCount,
            'success'      => $this->pullFlash('flash_success'),
            'error'        => $this->pullFlash('flash_error'),
        ]);
    }

    public function searchLyrics(): void
    {
        Auth::requireLogin();

        header('Content-Type: application/json; charset=utf-8');
        $query   = (string) ($_GET['q'] ?? '');
        $service = new SongService();
        $result  = $service->searchSongsBySlides($query);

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

    public function create(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $service  = new SongService();
        $catalogs = $service->getFormCatalogs();

        $this->view('songs/form', [
            'title'               => 'Nueva Canción',
            'user'                => Auth::user(),
            'song'                => null,
            'types'               => $catalogs['types'],
            'authors'             => $catalogs['authors'],
            'tags'                => $catalogs['tags'],
            'availableSongs'      => $catalogs['availableSongs'],
            'tones'               => $catalogs['tones'],
            'nextNumbersByLetter' => $catalogs['nextNumbersByLetter'],
            'maxCharsPerLine'     => $catalogs['maxCharsPerLine'],
            'projectorConfig'     => $service->getProjectorConfig(),
            'isFavorite'          => false,
            'error'               => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        try {
            $service = new SongService();
            $service->createSong($_POST, Auth::id());

            $_SESSION['flash_success'] = 'Canción registrada correctamente.';
            $this->redirect('/songs');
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
            $service    = new SongService();
            $song       = $service->getSongForEdit($songId);
            $catalogs   = $service->getFormCatalogs($songId);
            $isFavorite = $service->isFavorite((int) Auth::id(), $songId);

            $this->view('songs/form', [
                'title'               => 'Editar Canción',
                'user'                => Auth::user(),
                'song'                => $song,
                'types'               => $catalogs['types'],
                'authors'             => $catalogs['authors'],
                'tags'                => $catalogs['tags'],
                'availableSongs'      => $catalogs['availableSongs'],
                'tones'               => $catalogs['tones'],
                'nextNumbersByLetter' => $catalogs['nextNumbersByLetter'],
                'maxCharsPerLine'     => $catalogs['maxCharsPerLine'],
                'projectorConfig'     => $service->getProjectorConfig(),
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
            $service = new SongService();
            $service->updateSong($songId, $_POST, Auth::id());

            $_SESSION['flash_success'] = 'Canción actualizada (nueva versión guardada).';
            $this->redirect('/songs');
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

    public function slides(string $id): void
    {
        Auth::requireLogin();
        $songId = (int) $id;

        try {
            $service = new SongService();
            $payload = $service->buildSlidesPayload($songId);
            $service->registerView($songId);

            $this->view('songs/slides', [
                'title'           => 'Diapositivas: ' . TextFormat::songTitle((string) $payload['song']['titulo']),
                'user'            => Auth::user(),
                'song'            => $payload['song'],
                'isMix'           => $payload['is_mix'],
                'slides'          => $payload['slides'],
                'isFavorite'      => $service->isFavorite((int) Auth::id(), $songId),
                'praiseExport'    => $service->buildWindowDataExport([$songId], false),
                'projectorConfig' => $service->getProjectorConfig(),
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

    public function exportJs(string $id): void
    {
        Auth::requireRole(['Administrador']);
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

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }

    public function exportRepertoire(): void
    {
        Auth::requireRole(['Administrador']);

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

}
