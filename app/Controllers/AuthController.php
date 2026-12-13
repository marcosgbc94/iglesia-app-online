<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Logger;
use App\Repositories\ChurchRepository;
use App\Repositories\ParameterRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use Throwable;

final class AuthController extends Controller
{
    public const TERMS_VERSION = '1.0';

    public function showLogin(): void
    {
        if (Auth::hasActiveProfile()) {
            $this->redirect(Auth::homePath());
        }
        if (Auth::check()) {
            $this->redirect('/select-profile');
        }

        $error   = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $this->view('auth/login', [
            'titulo'                    => 'Iniciar Sesión - Himnario',
            'error'                     => $error,
            'success'                   => $success,
            'termsVersion'              => self::TERMS_VERSION,
            'publicRegistrationEnabled' => $this->isPublicRegistrationEnabled(),
        ]);
    }

    public function showTerms(): void
    {
        $this->view('legal/terms', [
            'titulo'       => 'Términos de Uso y Derechos de Autor - Himnario',
            'termsVersion' => self::TERMS_VERSION,
            'isLoggedIn'   => Auth::check(),
        ]);
    }

    private function isPublicRegistrationEnabled(): bool
    {
        return (new \App\Repositories\ParameterRepository())->getInt('REGISTRO_PUBLICO_ACTIVO', 1) === 1;
    }

    public function showRegister(): void
    {
        if (Auth::hasActiveProfile()) {
            $this->redirect(Auth::homePath());
        }
        if (Auth::check()) {
            $this->redirect('/select-profile');
        }
        if (!$this->isPublicRegistrationEnabled()) {
            $_SESSION['flash_error'] = 'El registro público de cuentas se encuentra deshabilitado.';
            $this->redirect('/login');
        }

        $error = $_SESSION['flash_error'] ?? null;
        $old   = is_array($_SESSION['register_old'] ?? null) ? $_SESSION['register_old'] : [];
        unset($_SESSION['flash_error'], $_SESSION['register_old']);

        $this->view('auth/register', [
            'titulo'       => 'Crear Cuenta - Himnario',
            'error'        => $error,
            'old'          => $old,
            'termsVersion' => self::TERMS_VERSION,
        ]);
    }

    public function register(): void
    {
        if (Auth::hasActiveProfile()) {
            $this->redirect(Auth::homePath());
        }
        if (Auth::check()) {
            $this->redirect('/select-profile');
        }
        if (!$this->isPublicRegistrationEnabled()) {
            $_SESSION['flash_error'] = 'El registro público de cuentas se encuentra deshabilitado.';
            $this->redirect('/login');
        }

        $tipoCuenta       = strtolower(trim((string) ($_POST['tipo_cuenta'] ?? 'iglesia')));
        $tipoCuenta       = in_array($tipoCuenta, ['iglesia', 'personal'], true) ? $tipoCuenta : 'iglesia';
        $iglesiaNombre    = trim((string) ($_POST['iglesia_nombre'] ?? ''));
        $iglesiaPastor    = trim((string) ($_POST['iglesia_pastor'] ?? ''));
        $iglesiaDireccion = trim((string) ($_POST['iglesia_direccion'] ?? ''));
        $nombres          = trim((string) ($_POST['nombres'] ?? ''));
        $paterno          = trim((string) ($_POST['paterno'] ?? ''));
        $materno          = trim((string) ($_POST['materno'] ?? ''));
        $usuario          = trim((string) ($_POST['usuario'] ?? ''));
        $clave            = (string) ($_POST['clave'] ?? '');
        $claveConfirm     = (string) ($_POST['clave_confirm'] ?? '');
        $aceptarTerminos  = (string) ($_POST['aceptar_terminos'] ?? '') === '1';
        $ip               = \App\Core\Request::clientIp('');
        $ip               = $ip !== '' ? $ip : null;

        $old = [
            'tipo_cuenta'       => $tipoCuenta,
            'iglesia_nombre'    => $iglesiaNombre,
            'iglesia_pastor'    => $iglesiaPastor,
            'iglesia_direccion' => $iglesiaDireccion,
            'nombres'           => $nombres,
            'paterno'           => $paterno,
            'materno'           => $materno,
            'usuario'           => $usuario,
            'aceptar_terminos'  => $aceptarTerminos ? '1' : '',
        ];

        $fail = function (string $msg) use ($old): void {
            $_SESSION['flash_error']  = $msg;
            $_SESSION['register_old'] = $old;
            $this->redirect('/register');
        };

        if ($tipoCuenta === 'iglesia') {
            if (mb_strlen($iglesiaNombre, 'UTF-8') < 2) {
                $fail('Debes ingresar el nombre de la iglesia o ministerio (mínimo 2 caracteres).');
            }
            if (mb_strlen($iglesiaNombre, 'UTF-8') > 160) {
                $fail('El nombre de la iglesia no puede superar los 160 caracteres.');
            }
            if (mb_strlen($iglesiaPastor, 'UTF-8') > 160) {
                $fail('El nombre del pastor o responsable no puede superar los 160 caracteres.');
            }
            if (mb_strlen($iglesiaDireccion, 'UTF-8') > 200) {
                $fail('La dirección o ciudad no puede superar los 200 caracteres.');
            }
        }

        if ($nombres === '' || $paterno === '') {
            $fail('Debes ingresar tu nombre y apellido paterno.');
        }
        if (mb_strlen($nombres, 'UTF-8') > 128 || mb_strlen($paterno, 'UTF-8') > 128 || mb_strlen($materno, 'UTF-8') > 128) {
            $fail('El nombre o los apellidos superan el largo máximo permitido.');
        }

        if (!preg_match('/^[a-zA-Z0-9._-]{3,32}$/', $usuario)) {
            $fail('El nombre de usuario debe tener entre 3 y 32 caracteres (solo letras, números, punto, guión o guión bajo).');
        }

        if (strlen($clave) < 8) {
            $fail('La contraseña debe tener al menos 8 caracteres.');
        }
        if ($clave !== $claveConfirm) {
            $fail('Las contraseñas ingresadas no coinciden.');
        }

        if (!$aceptarTerminos) {
            $fail('Debes leer y aceptar los Términos de Uso y la Política de Derechos de Autor para crear una cuenta.');
        }

        try {
            $userRepo = new UserRepository();
            $userRepo->ensureLegalColumns();

            if ($userRepo->usernameExists($usuario)) {
                $fail('Ese nombre de usuario ya está en uso. Prueba con otro.');
            }

            // Instanciar repositorios antes de la transacción para evitar DDL implícito dentro de ella
            $profileRepo = new UserProfileRepository();
            $churchRepo  = new ChurchRepository();
            $paramRepo   = new ParameterRepository();

            $targetScope = $tipoCuenta === 'iglesia' ? 'IGLESIA' : 'PERSONAL';
            $roles       = $userRepo->getActiveRoles($targetScope);
            $roleId      = 0;

            if ($tipoCuenta === 'iglesia') {
                foreach ($roles as $r) {
                    if (strcasecmp((string) ($r['nombre'] ?? ''), 'Administrador') === 0) {
                        $roleId = (int) $r['id'];
                        break;
                    }
                }
            } elseif (!empty($roles)) {
                $roleId = (int) $roles[0]['id'];
            }

            if ($roleId <= 0) {
                Logger::error('Registro público fallido: rol base no encontrado', ['tipo_cuenta' => $tipoCuenta]);
                $fail('No se pudo completar el registro por configuración de roles. Contacta al administrador.');
            }

            $db = Database::getConnection();
            $db->beginTransaction();

            try {
                $userId = $userRepo->create([
                    'id_rol'  => $roleId,
                    'usuario' => $usuario,
                    'clave'   => password_hash($clave, PASSWORD_DEFAULT),
                    'nombres' => $nombres,
                    'paterno' => $paterno,
                    'materno' => $materno !== '' ? $materno : null,
                    'obs'     => $tipoCuenta === 'iglesia'
                        ? 'Registro público (Iglesia / Ministerio)'
                        : 'Registro público (Espacio Personal)',
                    'activo'  => 1,
                ], null);

                $userRepo->recordTermsAcceptance($userId, self::TERMS_VERSION, is_string($ip) ? $ip : null);

                $churchId = null;
                if ($tipoCuenta === 'iglesia') {
                    $churchId = $churchRepo->create([
                        'nombre'    => $iglesiaNombre,
                        'direccion' => $iglesiaDireccion !== '' ? $iglesiaDireccion : null,
                        'pastor'    => $iglesiaPastor !== '' ? $iglesiaPastor : null,
                        'obs'       => null,
                        'activo'    => 1,
                    ], $userId);
                    $paramRepo->ensureDefaultsForChurch($churchId);
                }

                $profileRepo->syncAllProfiles($userId, [[
                    'id_rol'     => $roleId,
                    'id_iglesia' => $churchId,
                    'activo'     => 1,
                ]], $userId);

                $db->commit();
            } catch (Throwable $inner) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $inner;
            }

            $profiles = $profileRepo->findActiveByUser($userId);

            session_regenerate_id(true);
            unset($_SESSION['_csrf_token']);
            Csrf::token();

            $_SESSION['user'] = [
                'id'                       => $userId,
                'usuario'                  => $usuario,
                'nombres'                  => $nombres,
                'paterno'                  => $paterno,
                'profile_id'               => null,
                'id_rol'                   => null,
                'rol_nombre'               => '',
                'rol_ambito'               => $targetScope,
                'id_iglesia'               => null,
                'iglesia_nombre'           => null,
                'super_scope_mode'         => 'all',
                'super_church_filter'      => null,
                'super_church_filter_name' => null,
                'profiles_count'           => count($profiles),
            ];

            $userRepo->incrementLogins($userId);

            if (!empty($profiles)) {
                Auth::setActiveProfile($profiles[0]);
            }

            Logger::info('Registro público completado', [
                'id_usuario'       => $userId,
                'usuario'          => $usuario,
                'tipo_cuenta'      => $tipoCuenta,
                'id_iglesia'       => $churchId,
                'terminos_version' => self::TERMS_VERSION,
                'ip'               => $ip ?? 'unknown',
            ]);

            $_SESSION['flash_success'] = $tipoCuenta === 'iglesia'
                ? '¡Bienvenido! Tu iglesia "' . $iglesiaNombre . '" quedó registrada con un espacio listo para cargar tus alabanzas.'
                : '¡Bienvenido! Tu Espacio Personal quedó listo para comenzar a cargar tus alabanzas.';

            $this->redirect(Auth::homePath());
        } catch (Throwable $e) {
            Logger::error('Error técnico durante el registro público', [
                'usuario' => $usuario,
                'error'   => $e->getMessage(),
                'archivo' => $e->getFile() . ':' . $e->getLine(),
            ]);
            $fail('Ocurrió un error interno al crear la cuenta. Intenta nuevamente en unos momentos.');
        }
    }

    public function login(): void
    {
        $username = trim((string) ($_POST['usuario'] ?? ''));
        $password = (string) ($_POST['clave'] ?? '');
        $ip       = \App\Core\Request::clientIp();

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

        if ($matches('/estadisticas/reporte-ccli')) {
            return Auth::hasRole(['Administrador']);
        }

        if ($matches('/estadisticas')) {
            return Auth::hasRole(['Administrador', 'Editor', 'Visualizador', 'Visitante']);
        }

        if ($matches('/authors') || $matches('/tags') || $matches('/songs/create') || $matches('/songs/edit')) {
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
            $uid = (int) ($_SESSION['user']['id'] ?? 0);
            Logger::info('Cierre de sesión', [
                'id_usuario' => $uid,
                'usuario'    => $_SESSION['user']['usuario'],
            ]);
            if ($uid > 0) {
                $remoteFile = dirname(__DIR__, 2) . '/storage/remote/u' . $uid . '.json';
                if (is_file($remoteFile)) {
                    @unlink($remoteFile);
                }
            }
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
