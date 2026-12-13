<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\SetlistService;
use RuntimeException;

final class SetlistController extends Controller
{
    public function __construct()
    {
        Auth::forbidSuperAdmin(true);
    }

    private function resolveChurchOverride(): ?int
    {
        if (Auth::isSuperAdmin() && Auth::activeChurchId() === null && !empty($_REQUEST['church_id'])) {
            $cid = (int) $_REQUEST['church_id'];
            return $cid > 0 ? $cid : null;
        }
        return null;
    }

    public function index(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        $service = new SetlistService();
        echo json_encode([
            'ok'         => true,
            'can_manage' => $service->canManage(),
            'setlists'   => $service->listSetlists($this->resolveChurchOverride()),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function show(string $id): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service = new SetlistService();
            $data    = $service->getSetlistWithSongs((int) $id, $this->resolveChurchOverride());

            echo json_encode([
                'ok'      => true,
                'setlist' => $data['setlist'],
                'songs'   => $data['songs'],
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

    public function save(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service   = new SetlistService();
            $setlistId = isset($_POST['id']) && (int) $_POST['id'] > 0 ? (int) $_POST['id'] : null;
            $churchOvr = $this->resolveChurchOverride();
            $saved     = $service->saveSetlist($setlistId, $_POST, (int) Auth::id(), $churchOvr);

            echo json_encode([
                'ok'       => true,
                'setlist'  => $saved['setlist'],
                'songs'    => $saved['songs'],
                'setlists' => $service->listSetlists($churchOvr),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function delete(string $id): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service   = new SetlistService();
            $churchOvr = $this->resolveChurchOverride();
            $service->deleteSetlist((int) $id, (int) Auth::id(), $churchOvr);

            echo json_encode([
                'ok'       => true,
                'setlists' => $service->listSetlists($churchOvr),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function toggleShare(string $id): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $service   = new SetlistService();
            $churchOvr = $this->resolveChurchOverride();
            $enable    = (string) ($_POST['enable'] ?? '1') !== '0';
            $res       = $service->toggleShareToken((int) $id, $enable, (int) Auth::id(), $churchOvr);

            echo json_encode([
                'ok'          => true,
                'share_token' => $res['share_token'],
                'setlist'     => $res['setlist'],
                'setlists'    => $service->listSetlists($churchOvr),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function publicShow(string $token): void
    {
        $service = new SetlistService();
        $data    = $service->getPublicSetlistByToken($token);

        if ($data === null) {
            http_response_code(404);
            $notFound = true;
            require dirname(__DIR__) . '/Views/setlists/public.php';
            exit;
        }

        $notFound = false;
        $setlist  = $data;
        require dirname(__DIR__) . '/Views/setlists/public.php';
        exit;
    }
}
