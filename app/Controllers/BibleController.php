<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\BibleFavoriteRepository;
use App\Services\BibleService;
use App\Services\SongService;
use RuntimeException;
use Throwable;

final class BibleController extends Controller
{
    public function __construct()
    {
        $uri    = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $isJson = str_contains($accept, 'application/json')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains($uri, '/biblia/api/');
        Auth::forbidSuperAdmin($isJson);
    }

    public function index(): void
    {
        Auth::requireLogin();

        $bibleService = new BibleService();
        $songService  = new SongService();
        $favRepo      = new BibleFavoriteRepository();
        $userId       = (int) (Auth::id() ?? 0);

        $this->view('bible/index', [
            'title'           => 'Biblia - Proyector',
            'user'            => Auth::user(),
            'bibles'          => $bibleService->listBibles(),
            'projectorConfig' => $songService->getProjectorConfig(),
            'bibleFavorites'  => $favRepo->findByUser($userId),
        ]);
    }

    public function books(string $code): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service = new BibleService();
            echo json_encode($service->getBooksCatalog($code), JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            http_response_code(404);
            echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function chapter(string $code, string $bookIndex, string $chapterIndex): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service = new BibleService();
            $data    = $service->getChapterVerses($code, (int) $bookIndex, (int) $chapterIndex);
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            http_response_code(404);
            echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function search(string $code): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        $query = trim((string) ($_GET['q'] ?? ''));

        try {
            $service = new BibleService();
            echo json_encode($service->searchVerses($code, $query), JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            http_response_code(404);
            echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function toggleFavorite(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        $userId = (int) (Auth::id() ?? 0);
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Sesión no válida.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $code       = trim((string) ($_POST['biblia_codigo'] ?? ''));
        $bookIdx    = isset($_POST['libro_index']) ? (int) $_POST['libro_index'] : -1;
        $chapterIdx = isset($_POST['capitulo_index']) ? (int) $_POST['capitulo_index'] : -1;
        $verseIdx   = isset($_POST['versiculo_index']) ? (int) $_POST['versiculo_index'] : -1;

        if ($code === '' || $bookIdx < 0 || $chapterIdx < 0 || $verseIdx < 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Datos del versículo incompletos.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $favRepo = new BibleFavoriteRepository();
            $result  = $favRepo->toggle($userId, $_POST);
            echo json_encode([
                'ok'          => true,
                'is_favorite' => $result['is_favorite'],
                'favorites'   => $result['favorites'],
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudo actualizar el favorito.'], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}
