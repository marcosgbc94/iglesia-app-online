<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\UserRepository;
use Throwable;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (isset($_SESSION['user'])) {
            $this->redirect('/songs');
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

            // 3. Verificar hash de contraseña
            if (!password_verify($password, $user['clave'])) {
                Logger::warning('Login fallido: contraseña incorrecta', [
                    'id_usuario' => $user['id'],
                    'usuario'    => $username,
                    'ip'         => $ip,
                ]);
                $_SESSION['flash_error'] = 'Usuario o contraseña incorrectos.';
                $this->redirect('/login');
            }

            session_regenerate_id(true);
            unset($_SESSION['_csrf_token']);
            \App\Core\Csrf::token();

            $_SESSION['user'] = [
                'id'         => (int) $user['id'],
                'id_rol'     => (int) $user['id_rol'],
                'rol_nombre' => $user['rol_nombre'],
                'usuario'    => $user['usuario'],
                'nombres'    => $user['nombres'],
                'paterno'    => $user['paterno'],
            ];

            $repo->incrementLogins((int) $user['id']);

            Logger::info('Inicio de sesión exitoso', [
                'id_usuario' => $user['id'],
                'usuario'    => $user['usuario'],
                'ip'         => $ip,
            ]);

            $this->redirect('/songs');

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
