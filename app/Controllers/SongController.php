<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\SongService;
use RuntimeException;

final class SongController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $service = new SongService();

        $this->view('songs/index', [
            'title'   => 'Himnario',
            'user'    => Auth::user(),
            'songs'   => $service->listSongs(),
            'success' => $this->pullFlash('flash_success'),
            'error'   => $this->pullFlash('flash_error'),
        ]);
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
            'availableSongs'      => $catalogs['availableSongs'],
            'tones'               => $catalogs['tones'],
            'nextNumbersByLetter' => $catalogs['nextNumbersByLetter'],
            'maxCharsPerLine'     => $catalogs['maxCharsPerLine'],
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
            $service  = new SongService();
            $song     = $service->getSongForEdit($songId);
            $catalogs = $service->getFormCatalogs($songId);

            $this->view('songs/form', [
                'title'               => 'Editar Canción',
                'user'                => Auth::user(),
                'song'                => $song,
                'types'               => $catalogs['types'],
                'authors'             => $catalogs['authors'],
                'availableSongs'      => $catalogs['availableSongs'],
                'tones'               => $catalogs['tones'],
                'nextNumbersByLetter' => $catalogs['nextNumbersByLetter'],
                'maxCharsPerLine'     => $catalogs['maxCharsPerLine'],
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

    public function slides(string $id): void
    {
        Auth::requireLogin();
        $songId = (int) $id;

        try {
            $service = new SongService();
            $payload = $service->buildSlidesPayload($songId);
            $service->registerView($songId);

            $this->view('songs/slides', [
                'title'           => 'Diapositivas: ' . $payload['song']['titulo'],
                'user'            => Auth::user(),
                'song'            => $payload['song'],
                'isMix'           => $payload['is_mix'],
                'slides'          => $payload['slides'],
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
            $payload = $service->buildSlidesPayload($songId);

            $json = json_encode(
                $payload['slides'],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            $filename = strtolower($payload['song']['codigo']) . '_diapositivas.js';

            header('Content-Type: application/javascript; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            echo "// Generado automáticamente desde Himnario\n";
            echo "const diapositivas = " . $json . ";\n";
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
            $payload = $service->buildRepertoirePayload($songIds, $exportAll);

            $json = json_encode(
                $payload,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            $prefix   = $exportAll ? 'himnario_completo_' : 'repertorio_';
            $filename = $prefix . date('Y-m-d') . '.js';

            header('Content-Type: application/javascript; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            echo "// Generado automáticamente desde Himnario\n";
            echo "const repertorio = " . $json . ";\n";
            exit;
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/songs');
        }
    }

}
