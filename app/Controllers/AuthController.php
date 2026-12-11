<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Logger;
use App\Repositories\ChurchRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use Throwable;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::hasActiveProfile()) {
            $this->redirect(Auth::homePath());
        }
        if (Auth::check()) {
            $this->redirect('/select-profile');
        }

        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);

        $this->view('auth/login', [
            'titulo' => 'Iniciar Sesión - Himnario',
            'error'  => $error,
        ]);
    }

    public function login(): void
    {
        $username = trim((string) ($_POST['usuario'] ?? ''));
        $password = (string) ($_POST['clave'] ?? '');
        $ip       = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if ($username === '' || $password === '') {
            Logger::warning('Intento de login con campos vacíos', ['ip' => $ip]);
            $_SESSION['flash_error'] = 'Debes ingresar usuario y contraseña.';
            $this->redirect('/login');
        }

        try {
            $repo = new UserRepository();
            $user = $repo->findByUsername($username);

            if ($user === null) {
                Logger::warning('Login fallido: usuario no existe o sin vigencia', [
                    'usuario' => $username,
                    'ip'      => $ip,
                ]);
                $_SESSION['flash_error'] = 'Usuario o contraseña incorrectos.';
                $this->redirect('/login');
            }

            if ((int) $user['activo'] !== 1) {
                Logger::warning('Login fallido: cuenta inactiva', [
                    'id_usuario' => $user['id'],
                    'usuario'    => $username,
                    'ip'         => $ip,
                ]);
                $_SESSION['flash_error'] = 'Tu cuenta está desactivada. Contacta al administrador.';
                $this->redirect('/login');
            }

            if (!password_verify($password, $user['clave'])) {
                Logger::warning('Login fallido: contraseña incorrecta', [
                    'id_usuario' => $user['id'],
                    'usuario'    => $username,
                    'ip'         => $ip,
                ]);
                $_SESSION['flash_error'] = 'Usuario o contraseña incorrectos.';
                $this->redirect('/login');
            }

            $profileRepo = new UserProfileRepository();
            $profiles    = $profileRepo->findActiveByUser((int) $user['id']);

            if (empty($profiles)) {
                Logger::warning('Login fallido: usuario sin perfiles activos', [
                    'id_usuario' => $user['id'],
                    'usuario'    => $username,
                    'ip'         => $ip,
                ]);
                $_SESSION['flash_error'] = 'Tu cuenta no tiene ningún perfil o iglesia activa asignada. Contacta al administrador.';
                $this->redirect('/login');
            }

            session_regenerate_id(true);
            unset($_SESSION['_csrf_token']);
            Csrf::token();

            $_SESSION['user'] = [
                'id'                       => (int) $user['id'],
                'usuario'                  => $user['usuario'],
                'nombres'                  => $user['nombres'],
                'paterno'                  => $user['paterno'],
                'profile_id'               => null,
                'id_rol'                   => null,
                'rol_nombre'               => '',
                'rol_ambito'               => 'IGLESIA',
                'id_iglesia'               => null,
                'iglesia_nombre'           => null,
                'super_scope_mode'         => 'all',
                'super_church_filter'      => null,
                'super_church_filter_name' => null,
                'profiles_count'           => count($profiles),
            ];

            $repo->incrementLogins((int) $user['id']);

            Logger::info('Inicio de sesión exitoso', [
                'id_usuario' => $user['id'],
                'usuario'    => $user['usuario'],
                'perfiles'   => count($profiles),
                'ip'         => $ip,
            ]);

            if (count($profiles) === 1) {
                Auth::setActiveProfile($profiles[0]);
                $this->redirect(Auth::homePath());
            }

            $this->redirect('/select-profile');

        } catch (Throwable $e) {
            Logger::error('Error técnico durante el proceso de login', [
                'usuario' => $username,
                'error'   => $e->getMessage(),
                'archivo' => $e->getFile() . ':' . $e->getLine(),
            ]);

            $_SESSION['flash_error'] = 'Ocurrió un error interno al intentar iniciar sesión.';
            $this->redirect('/login');
        }
    }

    public function showSelectProfile(): void
    {
        Auth::requireAuthOnly();

        $profileRepo = new UserProfileRepository();
        $profiles    = $profileRepo->findActiveByUser((int) Auth::id());

        if (empty($profiles)) {
            $_SESSION['flash_error'] = 'Tu cuenta ya no tiene perfiles activos.';
            $this->logout();
        }

        if (count($profiles) === 1 && !Auth::hasActiveProfile()) {
            Auth::setActiveProfile($profiles[0]);
            $this->redirect(Auth::homePath());
        }

        $_SESSION['user']['profiles_count'] = count($profiles);

        $this->view('auth/select_profile', [
            'titulo'   => 'Seleccionar Perfil - Himnario',
            'profiles' => $profiles,
            'error'    => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_error']);
    }

    public function selectProfile(): void
    {
        Auth::requireAuthOnly();

        $profileId = (int) ($_POST['profile_id'] ?? 0);
        $returnTo  = trim((string) ($_POST['return_to'] ?? ''));

        $profileRepo = new UserProfileRepository();
        $profile     = $profileRepo->findActiveProfileForUser($profileId, (int) Auth::id());

        if ($profile === null) {
            $_SESSION['flash_error'] = 'El perfil seleccionado no es válido o ya no está activo.';
            $this->redirect('/select-profile');
        }

        Auth::setActiveProfile($profile);
        $allProfiles = $profileRepo->findActiveByUser((int) Auth::id());
        $_SESSION['user']['profiles_count'] = count($allProfiles);

        $scope = strtoupper((string) ($profile['rol_ambito'] ?? 'IGLESIA'));
        $label = match ($scope) {
            'GLOBAL'   => $profile['rol_nombre'] . ' (Sistema Global)',
            'PERSONAL' => 'Mi Espacio Personal',
            default    => $profile['rol_nombre'] . ' · ' . ($profile['iglesia_nombre'] ?? 'Iglesia'),
        };

        $_SESSION['flash_success'] = 'Perfil activo: ' . $label . '.';

        if ($returnTo !== '' && str_starts_with($returnTo, '/') && !str_starts_with($returnTo, '//') && $this->canAccessReturnPath($returnTo)) {
            $this->redirect($returnTo);
        }

        $this->redirect(Auth::homePath());
    }

    private function canAccessReturnPath(string $path): bool
    {
        $cleanPath = parse_url($path, PHP_URL_PATH) ?: $path;
        $cleanPath = rtrim($cleanPath, '/') ?: '/';

        $matches = static fn(string $prefix): bool => $cleanPath === $prefix || str_starts_with($cleanPath, $prefix . '/');

        if (Auth::isSuperAdmin()) {
            if ($matches('/songs') || $matches('/proyector') || $matches('/biblia') || $matches('/authors') || $matches('/tags')) {
                return false;
            }
        }

        if ($matches('/song-types') || $matches('/languages') || $matches('/backup')) {
            return Auth::isSuperAdmin();
        }

        if ($matches('/configuraciones') || $matches('/users')) {
            return Auth::hasRole(['Administrador']);
        }

        if ($matches('/authors') || $matches('/tags') || $matches('/estadisticas') || $matches('/songs/create') || $matches('/songs/edit')) {
            return Auth::hasRole(['Administrador', 'Editor']);
        }

        return true;
    }

    public function switchChurchScope(): void
    {
        Auth::requireSuperAdmin();

        $rawScope = trim((string) ($_POST['church_id'] ?? '0'));
        $returnTo = trim((string) ($_POST['return_to'] ?? ''));

        if ($rawScope === 'personal') {
            Auth::setSuperScope('personal');
            $_SESSION['flash_success'] = 'Vista filtrada a: Espacios Personales.';
        } elseif (ctype_digit($rawScope) && (int) $rawScope > 0) {
            $churchId = (int) $rawScope;
            $church   = (new ChurchRepository())->findById($churchId);
            if ($church === null) {
                $_SESSION['flash_error'] = 'La iglesia seleccionada no existe.';
            } else {
                Auth::setSuperScope('church', (int) $church['id'], (string) $church['nombre']);
                $_SESSION['flash_success'] = 'Vista filtrada a: ' . $church['nombre'] . '.';
            }
        } else {
            Auth::setSuperScope('all');
            $_SESSION['flash_success'] = 'Vista cambiada a: Todos (Global).';
        }

        if ($returnTo !== '' && str_starts_with($returnTo, '/') && !str_starts_with($returnTo, '//') && $this->canAccessReturnPath($returnTo)) {
            $this->redirect($returnTo);
        }

        $this->redirect(Auth::homePath());
    }

    public function logout(): void
    {
        if (isset($_SESSION['user'])) {
            Logger::info('Cierre de sesión', [
                'id_usuario' => $_SESSION['user']['id'],
                'usuario'    => $_SESSION['user']['usuario'],
            ]);
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();

        $this->redirect('/login');
    }
}
