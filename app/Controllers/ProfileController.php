<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\UserRepository;
use App\Services\ChurchService;

final class ProfileController extends Controller
{
    public function edit(): void
    {
        Auth::requireLogin();

        $repo    = new UserRepository();
        $userId  = Auth::id();
        $profile = $repo->findById($userId);
        $changes = $repo->findChangesByUser($userId);
        $church  = (new ChurchService())->getChurch();

        $success = $_SESSION['flash_success'] ?? null;
        $error   = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->view('profile/edit', [
            'title'   => 'Mi Perfil y Seguridad',
            'user'    => Auth::user(),
            'profile' => $profile,
            'changes' => $changes,
            'church'  => $church,
            'success' => $success,
            'error'   => $error,
        ]);
    }

    public function updateInfo(): void
    {
        Auth::requireLogin();
        $userId = Auth::id();

        $nombres = trim((string) ($_POST['nombres'] ?? ''));
        $paterno = trim((string) ($_POST['paterno'] ?? ''));
        $materno = trim((string) ($_POST['materno'] ?? ''));

        $repo     = new UserRepository();
        $username = null;

        if (Auth::hasRole(['Administrador'])) {
            $username = trim((string) ($_POST['usuario'] ?? ''));
            if ($username === '' || mb_strlen($username) > 32) {
                $_SESSION['flash_error'] = 'El nombre de usuario es obligatorio (máx. 32 caracteres).';
                $this->redirect('/profile');
            }
            if ($repo->usernameExists($username, $userId)) {
                $_SESSION['flash_error'] = "El nombre de usuario '{$username}' ya está en uso.";
                $this->redirect('/profile');
            }
        }

        $repo->updateProfile($userId, $nombres, $paterno, $materno, $userId, $username);

        // Actualizar datos en la sesión activa para reflejarlos en la navbar
        if ($username !== null) {
            $_SESSION['user']['usuario'] = $username;
        }
        $_SESSION['user']['nombres'] = $nombres;
        $_SESSION['user']['paterno'] = $paterno;

        Logger::info('Usuario actualizó sus datos personales', ['id_usuario' => $userId]);
        $_SESSION['flash_success'] = 'Datos personales actualizados correctamente.';
        $this->redirect('/profile');
    }

    public function updatePassword(): void
    {
        Auth::requireLogin();
        $userId = Auth::id();

        $currentPassword = (string) ($_POST['clave_actual'] ?? '');
        $newPassword     = (string) ($_POST['clave_nueva'] ?? '');
        $confirmPassword = (string) ($_POST['clave_confirmar'] ?? '');

        if (strlen($newPassword) < 6) {
            $_SESSION['flash_error'] = 'La nueva contraseña debe tener al menos 6 caracteres.';
            $this->redirect('/profile');
        }

        if ($newPassword !== $confirmPassword) {
            $_SESSION['flash_error'] = 'La confirmación no coincide con la nueva contraseña.';
            $this->redirect('/profile');
        }

        $repo = new UserRepository();
        $dbUser = $repo->findById($userId);

        if ($dbUser === null || !password_verify($currentPassword, $dbUser['clave'])) {
            Logger::warning('Fallo al cambiar contraseña: clave actual incorrecta', ['id_usuario' => $userId]);
            $_SESSION['flash_error'] = 'La contraseña actual ingresada es incorrecta.';
            $this->redirect('/profile');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $repo->updatePassword($userId, $newHash, $userId);

        Logger::info('Usuario cambió su contraseña exitosamente', ['id_usuario' => $userId]);
        $_SESSION['flash_success'] = 'Tu contraseña ha sido actualizada.';
        $this->redirect('/profile');
    }
}
