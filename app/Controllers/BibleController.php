<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\BibleService;
use App\Services\SongService;
use RuntimeException;

final class BibleController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $bibleService = new BibleService();
        $songService  = new SongService();

        $this->view('bible/index', [
            'title'           => 'Biblia - Proyector',
            'user'            => Auth::user(),
            'bibles'          => $bibleService->listBibles(),
            'projectorConfig' => $songService->getProjectorConfig(),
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
}
