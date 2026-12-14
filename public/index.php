<?php

declare(strict_types=1);

date_default_timezone_set('America/Santiago');

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Leer entorno desde config/database.php sin exponer errores en producción
$appEnv = 'production';
$dbConfigFile = BASE_PATH . '/config/database.php';
if (is_file($dbConfigFile)) {
    $loadedConfig = require $dbConfigFile;
    if (is_array($loadedConfig) && !empty($loadedConfig['APP_ENV'])) {
        $appEnv = strtolower(trim((string) $loadedConfig['APP_ENV']));
    }
}
$isDevEnv = in_array($appEnv, ['local', 'dev', 'development'], true);

ini_set('display_errors', $isDevEnv ? '1' : '0');
ini_set('display_startup_errors', $isDevEnv ? '1' : '0');
ini_set('log_errors', '1');
error_reporting($isDevEnv ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_STRICT));

// Cabeceras de seguridad de respaldo (útil en Nginx o hostings sin mod_headers)
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Configuración segura de cookies de sesión
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

spl_autoload_register(static function (string $class): void {
    $prefix  = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use App\Core\Csrf;
use App\Core\Logger;
use App\Core\Router;

set_exception_handler(static function (Throwable $e) use ($isDevEnv): void {
    Logger::error('Excepción no controlada', [
        'message' => $e->getMessage(),
        'file'    => $e->getFile(),
        'line'    => $e->getLine(),
        'uri'     => $_SERVER['REQUEST_URI'] ?? '/',
    ]);

    http_response_code(500);

    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (str_contains($reqPath, '/api/v1/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => $isDevEnv ? $e->getMessage() : 'Error interno del servidor.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($isDevEnv) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "Error (modo desarrollo): " . $e->getMessage() . "\n" . $e->getTraceAsString();
        exit;
    }

    require dirname(__DIR__) . '/app/Views/errors/500.php';
    exit;
});

Csrf::token();

$uri          = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isLogout     = str_ends_with($uri, '/logout');
$isApiV1Route = str_contains($uri, '/api/v1/');

if ($isApiV1Route) {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    }
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$isLogout && !$isApiV1Route) {
    // Detectar archivos/peticiones que exceden post_max_size (PHP vacía $_POST y $_FILES)
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMaxRaw    = (string) (ini_get('post_max_size') ?: '');
    $postMaxBytes  = \App\Services\HostingStatusService::parseIniBytes($postMaxRaw);
    if ($contentLength > 0 && empty($_POST) && empty($_FILES) && $postMaxBytes > 0 && $contentLength > $postMaxBytes) {
        Logger::warning('Petición POST excede post_max_size del servidor', [
            'uri'            => $uri,
            'content_length' => $contentLength,
            'post_max_size'  => $postMaxRaw,
            'ip'             => \App\Core\Request::clientIp(),
        ]);

        http_response_code(413);
        $message = 'El archivo enviado supera el límite del servidor (post_max_size = ' . $postMaxRaw . '). Reduce el tamaño o aumenta el límite en PHP.';
        require BASE_PATH . '/app/Views/errors/403.php';
        exit;
    }

    $submittedToken = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

    if (!Csrf::verify(is_string($submittedToken) ? $submittedToken : null)) {
        Logger::warning('Token CSRF inválido o ausente', [
            'uri'         => $uri,
            'has_post'    => isset($_POST['_token']),
            'has_session' => isset($_SESSION['_csrf_token']),
            'ip'          => \App\Core\Request::clientIp(),
        ]);

        http_response_code(403);
        $message = 'Token de seguridad inválido o expirado. Recarga la página e intenta nuevamente.';
        require BASE_PATH . '/app/Views/errors/403.php';
        exit;
    }
}


$router = new Router();

$router->get('/', 'AuthController@showLogin');
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->get('/terminos', 'AuthController@showTerms');
$router->get('/select-profile', 'AuthController@showSelectProfile');
$router->post('/select-profile', 'AuthController@selectProfile');
$router->post('/switch-profile', 'AuthController@selectProfile');
$router->post('/switch-church-scope', 'AuthController@switchChurchScope');
$router->post('/logout', 'AuthController@logout');

$router->get('/profile', 'ProfileController@edit');
$router->post('/profile/update', 'ProfileController@updateInfo');
$router->post('/profile/password', 'ProfileController@updatePassword');
$router->post('/profile/profiles', 'ProfileController@updateProfiles');

$router->get('/users', 'UserController@index');
$router->get('/users/create', 'UserController@create');
$router->post('/users/store', 'UserController@store');
$router->get('/users/edit/{id}', 'UserController@edit');
$router->post('/users/update/{id}', 'UserController@update');
$router->post('/users/reset-password/{id}', 'UserController@resetPassword');
$router->post('/users/delete/{id}', 'UserController@delete');

$router->get('/songs', 'SongController@index');
$router->get('/songs/api/list', 'SongController@listJson');
$router->get('/songs/api/setlists', 'SetlistController@index');
$router->get('/songs/api/setlists/{id}', 'SetlistController@show');
$router->post('/songs/api/setlists/save', 'SetlistController@save');
$router->post('/songs/api/setlists/delete/{id}', 'SetlistController@delete');
$router->post('/songs/api/setlists/share/{id}', 'SetlistController@toggleShare');
$router->get('/lista/{token}', 'SetlistController@publicShow');
$router->get('/songs/search-lyrics', 'SongController@searchLyrics');
$router->get('/songs/content/{id}', 'SongController@contentJson');
$router->get('/songs/preview/{id}', 'SongController@previewJson');
$router->get('/songs/create', 'SongController@create');
$router->post('/songs/store', 'SongController@store');
$router->get('/songs/edit/{id}', 'SongController@edit');
$router->post('/songs/update/{id}', 'SongController@update');
$router->post('/songs/delete/{id}', 'SongController@delete');
$router->post('/songs/restore/{id}', 'SongController@restore');
$router->post('/songs/favorite/{id}', 'SongController@toggleFavorite');
$router->post('/songs/timings/{id}', 'SongController@saveTimings');
$router->post('/songs/transfer/{id}', 'SongController@transfer');
$router->post('/songs/transfer-repertoire', 'SongController@transferRepertoire');
$router->get('/songs/slides/{id}', 'SongController@slides');
$router->get('/songs/export-js/{id}', 'SongController@exportJs');
$router->get('/songs/export-pdf/{id}', 'SongController@exportPdf');
$router->get('/songs/print/{id}', 'SongController@printSong');
$router->get('/proyector', 'SongController@projectorScreen');
$router->get('/retorno', 'SongController@stageScreen');
$router->get('/control', 'RemoteController@index');
$router->get('/control/api/songs', 'RemoteController@searchSongs');
$router->post('/control/api/host-sync', 'RemoteController@hostSync');
$router->get('/control/api/state', 'RemoteController@state');
$router->post('/control/api/command', 'RemoteController@command');

$router->get('/authors', 'AuthorController@index');
$router->post('/authors/store', 'AuthorController@store');
$router->post('/authors/quick-store', 'AuthorController@quickStore');
$router->post('/authors/update/{id}', 'AuthorController@update');
$router->post('/authors/delete/{id}', 'AuthorController@delete');

$router->get('/song-types', 'SongTypeController@index');
$router->post('/song-types/store', 'SongTypeController@store');
$router->post('/song-types/update/{id}', 'SongTypeController@update');
$router->post('/song-types/delete/{id}', 'SongTypeController@delete');

$router->get('/languages', 'LanguageController@index');
$router->post('/languages/store', 'LanguageController@store');
$router->post('/languages/update/{id}', 'LanguageController@update');
$router->post('/languages/delete/{id}', 'LanguageController@delete');

$router->get('/tags', 'TagController@index');
$router->post('/tags/store', 'TagController@store');
$router->post('/tags/quick-store', 'TagController@quickStore');
$router->post('/tags/update/{id}', 'TagController@update');
$router->post('/tags/delete/{id}', 'TagController@delete');

$router->post('/songs/export-repertoire', 'SongController@exportRepertoire');
$router->post('/songs/export-pdf-repertoire', 'SongController@exportPdfRepertoire');
$router->post('/songs/print-repertoire', 'SongController@printRepertoire');

$router->get('/biblia', 'BibleController@index');
$router->get('/biblia/api/{code}/books', 'BibleController@books');
$router->get('/biblia/api/{code}/chapter/{book}/{chapter}', 'BibleController@chapter');
$router->get('/biblia/api/{code}/search', 'BibleController@search');
$router->post('/biblia/api/favorite', 'BibleController@toggleFavorite');

$router->get('/estadisticas', 'BackupController@index');
$router->get('/estadisticas/reporte-ccli', 'BackupController@exportCcliCsv');
$router->get('/backup', 'BackupController@index');
$router->post('/backup/download', 'BackupController@download');

$router->get('/configuraciones', 'SettingsController@index');
$router->get('/configuraciones/usuario/{id}/cambios', 'SettingsController@userChanges');
$router->post('/configuraciones/update/{id}', 'SettingsController@update');
$router->post('/configuraciones/upload-salvapantallas', 'SettingsController@uploadScreensaver');
$router->post('/configuraciones/media/upload-global', 'SettingsController@uploadGlobalMedia');
$router->post('/configuraciones/media/delete-any', 'SettingsController@deleteAnyMedia');
$router->post('/configuraciones/audio/delete', 'SettingsController@deleteSongAudio');
$router->post('/configuraciones/import-js', 'SettingsController@importJs');
$router->post('/configuraciones/atajos/save', 'SettingsController@saveKeyboardShortcuts');
$router->post('/configuraciones/atajos/reset', 'SettingsController@resetKeyboardShortcuts');
$router->post('/configuraciones/biblias/create', 'SettingsController@createBible');
$router->post('/configuraciones/biblias/update/{id}', 'SettingsController@updateBible');
$router->post('/configuraciones/biblias/toggle/{id}', 'SettingsController@toggleBible');
$router->post('/configuraciones/biblias/delete/{id}', 'SettingsController@deleteBible');
$router->post('/configuraciones/hosting-cuota', 'SettingsController@updateHostingQuota');

$router->post('/media/backgrounds/upload', 'MediaController@uploadBackground');
$router->post('/media/backgrounds/delete', 'MediaController@deleteBackground');
$router->post('/media/screensavers/upload', 'MediaController@uploadScreensaver');
$router->post('/media/screensavers/select', 'MediaController@selectScreensaver');
$router->post('/media/screensavers/delete', 'MediaController@deleteScreensaver');

$router->post('/churches/save', 'ChurchController@save');
$router->post('/churches/delete/{id}', 'ChurchController@delete');

// API liviana v1 para futuro cliente offline (Tauri + SQLite)
$router->get('/api/v1/health', 'ApiSyncController@health');
$router->post('/api/v1/auth/login', 'ApiSyncController@login');
$router->get('/api/v1/auth/me', 'ApiSyncController@me');
$router->get('/api/v1/sync/pull', 'ApiSyncController@pull');
$router->post('/api/v1/sync/push', 'ApiSyncController@push');
$router->get('/api/v1/bibles/{code}', 'ApiSyncController@downloadBible');
$router->get('/api/v1/songs/{uuid}/audio', 'ApiSyncController@downloadSongAudio');
$router->post('/api/v1/songs/{uuid}/audio', 'ApiSyncController@uploadSongAudio');
$router->post('/api/v1/songs/{uuid}/audio/delete', 'ApiSyncController@deleteSongAudio');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

if ($scriptDir !== '/' && $scriptDir !== '.') {
    if (str_starts_with($uri, $scriptDir)) {
        $uri = substr($uri, strlen($scriptDir));
    } elseif (str_ends_with($scriptDir, '/public')) {
        $parentDir = substr($scriptDir, 0, -7);
        if ($parentDir !== '' && str_starts_with($uri, $parentDir)) {
            $uri = substr($uri, strlen($parentDir));
        }
    }
}

if ($uri === '/index.php') {
    $uri = '/';
} elseif (str_starts_with($uri, '/index.php/')) {
    $uri = substr($uri, 10);
}

$uri = '/' . trim($uri, '/');
$router->dispatch($method, $uri);

