<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\TextFormat;
use App\Services\SongService;

final class RemoteController extends Controller
{
    private const ALLOWED_ACTIONS = [
        'prev',
        'next',
        'clear',
        'resume',
        'font_up',
        'font_down',
        'scroll_up',
        'scroll_down',
        'stage_alert',
        'open_song',
        'switch_view',
    ];

    public function __construct()
    {
        Auth::forbidSuperAdmin(true);
    }

    public function index(): void
    {
        Auth::requireLogin();
        $userId = (int) Auth::id();
        $state  = $this->readStateFile($userId);

        require dirname(__DIR__) . '/Views/songs/remote_control.php';
        exit;
    }

    public function hostSync(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $userId = (int) Auth::id();
        $raw    = file_get_contents('php://input');
        $input  = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($input)) {
            $input = $_POST;
        }

        $stateIn        = is_array($input['state'] ?? null) ? $input['state'] : [];
        $poppedCommands = [];

        $this->updateStateFile($userId, static function (array $current) use ($stateIn, &$poppedCommands): array {
            $now      = time();
            $commands = is_array($current['commands'] ?? null) ? $current['commands'] : [];

            // Extraer comandos recientes (<= 30s) y vaciar la cola atómicamente para que nunca se repitan
            $poppedCommands = array_values(array_filter(
                $commands,
                static fn (array $c): bool => ($now - (int) ($c['ts'] ?? 0)) <= 30
            ));

            $current['updated_at'] = $now;
            $current['state'] = [
                'active'       => !empty($stateIn['active']),
                'can_resume'   => !empty($stateIn['can_resume']),
                'source'       => substr((string) ($stateIn['source'] ?? 'idle'), 0, 20),
                'current_page' => substr((string) ($stateIn['current_page'] ?? 'songs'), 0, 20),
                'title'        => mb_substr((string) ($stateIn['title'] ?? ''), 0, 140, 'UTF-8'),
                'subtitle'     => mb_substr((string) ($stateIn['subtitle'] ?? ''), 0, 140, 'UTF-8'),
                'current'      => (int) ($stateIn['current'] ?? 0),
                'total'        => (int) ($stateIn['total'] ?? 0),
                'can_prev'     => !empty($stateIn['can_prev']),
                'can_next'     => !empty($stateIn['can_next']),
                'font_size'    => (int) ($stateIn['font_size'] ?? 0),
                'stage_alert'  => mb_substr((string) ($stateIn['stage_alert'] ?? ''), 0, 160, 'UTF-8'),
            ];
            $current['commands'] = [];

            return $current;
        });

        echo json_encode([
            'ok'       => true,
            'commands' => $poppedCommands,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function state(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $userId = (int) Auth::id();
        $data   = $this->readStateFile($userId);
        $age    = time() - (int) ($data['updated_at'] ?? 0);

        echo json_encode([
            'ok'             => true,
            'host_connected' => $age >= 0 && $age <= 12,
            'updated_at'     => (int) ($data['updated_at'] ?? 0),
            'state'          => $data['state'] ?? [
                'active'      => false,
                'source'      => 'idle',
                'title'       => '',
                'subtitle'    => '',
                'current'     => 0,
                'total'       => 0,
                'can_prev'    => false,
                'can_next'    => false,
                'font_size'   => 0,
                'stage_alert' => '',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function command(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $raw   = file_get_contents('php://input');
        $input = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($input)) {
            $input = $_POST;
        }

        $action = trim((string) ($input['action'] ?? ''));
        if (!in_array($action, self::ALLOWED_ACTIONS, true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Acción no válida.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $payload = mb_substr(trim((string) ($input['payload'] ?? '')), 0, 160, 'UTF-8');
        $cmdId   = 'c_' . bin2hex(random_bytes(6));
        $userId  = (int) Auth::id();

        $this->updateStateFile($userId, static function (array $current) use ($cmdId, $action, $payload): array {
            $now      = time();
            $commands = is_array($current['commands'] ?? null) ? $current['commands'] : [];
            $commands = array_values(array_filter(
                $commands,
                static fn (array $c): bool => ($now - (int) ($c['ts'] ?? 0)) <= 30
            ));
            $commands[] = [
                'id'      => $cmdId,
                'action'  => $action,
                'payload' => $payload,
                'ts'      => $now,
            ];
            if (count($commands) > 20) {
                $commands = array_slice($commands, -20);
            }
            $current['commands'] = $commands;
            return $current;
        });

        echo json_encode([
            'ok' => true,
            'id' => $cmdId,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function searchSongs(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $q       = trim((string) ($_GET['q'] ?? ''));
        $service = new SongService();
        $result  = $service->listSongsPaginated(
            'active',
            ['q' => $q, 'field' => '', 'value' => '', 'letter' => '', 'fav' => false, 'notes' => false],
            1,
            15,
            Auth::activeChurchId()
        );

        $rows  = is_array($result['items'] ?? null) ? $result['items'] : [];
        $songs = array_map(static function (array $s): array {
            return [
                'id'     => (int) ($s['id'] ?? 0),
                'titulo' => TextFormat::songTitle((string) ($s['titulo'] ?? '')),
                'codigo' => (string) ($s['codigo'] ?? ''),
                'numero' => !empty($s['numero']) ? (int) $s['numero'] : null,
                'tono'   => trim((string) ($s['tono'] ?? '')),
                'tipo'   => trim((string) ($s['tipo_nombre'] ?? '')),
            ];
        }, $rows);

        echo json_encode([
            'ok'    => true,
            'songs' => $songs,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function storageFilePath(int $userId): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/remote';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
            $htaccess = $dir . '/.htaccess';
            if (!is_file($htaccess)) {
                @file_put_contents($htaccess, "Deny from all\n");
            }
        }
        return $dir . '/u' . max(0, $userId) . '.json';
    }

    /**
     * @return array<string, mixed>
     */
    private function readStateFile(int $userId): array
    {
        $path = $this->storageFilePath($userId);
        if (!is_file($path)) {
            return ['updated_at' => 0, 'state' => [], 'commands' => []];
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return ['updated_at' => 0, 'state' => [], 'commands' => []];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : ['updated_at' => 0, 'state' => [], 'commands' => []];
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $mutator
     * @return array<string, mixed>
     */
    private function updateStateFile(int $userId, callable $mutator): array
    {
        $path = $this->storageFilePath($userId);
        $fp   = @fopen($path, 'c+');
        if ($fp === false) {
            return ['updated_at' => 0, 'state' => [], 'commands' => []];
        }

        try {
            flock($fp, LOCK_EX);
            rewind($fp);
            $raw     = stream_get_contents($fp);
            $current = (is_string($raw) && $raw !== '') ? json_decode($raw, true) : null;
            if (!is_array($current)) {
                $current = ['updated_at' => 0, 'state' => [], 'commands' => []];
            }

            $updated = $mutator($current);

            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, (string) json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            fflush($fp);
            return $updated;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }
}
