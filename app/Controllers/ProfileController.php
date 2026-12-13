<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\ChurchRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use App\Services\ChurchService;

final class ProfileController extends Controller
{
    public function edit(): void
    {
        Auth::requireLogin();

        $repo           = new UserRepository();
        $userId         = (int) Auth::id();
        $isSuperAdmin    = Auth::isSuperAdmin();
        $isPersonal      = Auth::isPersonal();
        $activeChurchId  = Auth::activeChurchId();
        $personalOwnerId = Auth::personalOwnerId();
        $profile         = $repo->findById($userId);
        $changes         = $repo->findChangesByUser($userId, $activeChurchId, $personalOwnerId);
        $church          = (!$isSuperAdmin && !$isPersonal && $activeChurchId !== null)
            ? (new ChurchService())->getChurch($activeChurchId)
            : null;
        $hideChurchInfo  = $isSuperAdmin || $isPersonal;

        $profileRepo        = new UserProfileRepository();
        $activeUserProfiles = $profileRepo->findActiveByUser($userId);
        $_SESSION['user']['profiles_count'] = count($activeUserProfiles);

        $userProfiles = $isSuperAdmin ? $profileRepo->findAllByUser($userId, null) : [];
        $roles        = $isSuperAdmin ? $repo->getActiveRoles(null) : [];
        $churches     = $isSuperAdmin ? (new ChurchRepository())->findAllActive() : [];

        $success = $_SESSION['flash_success'] ?? null;
        $error   = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->view('profile/edit', [
            'title'              => 'Mi Perfil y Seguridad',
            'user'               => Auth::user(),
            'profile'            => $profile,
            'changes'            => $changes,
            'church'             => $church,
            'hideChurchInfo'     => $hideChurchInfo,
            'isSuperAdmin'       => $isSuperAdmin,
            'activeChurchId'     => $activeChurchId,
            'activeUserProfiles' => $activeUserProfiles,
            'userProfiles'       => $userProfiles,
            'roles'              => $roles,
            'churches'           => $churches,
            'success'            => $success,
            'error'              => $error,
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

    public function updateProfiles(): void
    {
        Auth::requireSuperAdmin();
        $userId = (int) Auth::id();

        $repo        = new UserRepository();
        $profileRepo = new UserProfileRepository();

        $rolesMap = [];
        foreach ($repo->getActiveRoles(null) as $r) {
            $rolesMap[(int) $r['id']] = strtoupper((string) ($r['ambito'] ?? 'IGLESIA'));
        }

        $roleIds   = is_array($_POST['profile_rol'] ?? null) ? $_POST['profile_rol'] : [];
        $churchIds = is_array($_POST['profile_iglesia'] ?? null) ? $_POST['profile_iglesia'] : [];
        $actives   = is_array($_POST['profile_activo'] ?? null) ? $_POST['profile_activo'] : [];

        $profiles           = [];
        $hasActiveSuperAdmin = false;
        $count              = count($roleIds);

        for ($i = 0; $i < $count; $i++) {
            $roleId = (int) ($roleIds[$i] ?? 0);
            if ($roleId <= 0 || !isset($rolesMap[$roleId])) {
                continue;
            }

            $scope  = $rolesMap[$roleId];
            $active = isset($actives[$i]) ? ((int) $actives[$i] === 1 ? 1 : 0) : 1;

            if ($scope === 'GLOBAL') {
                if ($active === 1) {
                    $hasActiveSuperAdmin = true;
                }
                $profiles[] = [
                    'id_rol'     => $roleId,
                    'id_iglesia' => null,
                    'activo'     => $active,
                ];
            } elseif ($scope === 'PERSONAL') {
                $profiles[] = [
                    'id_rol'     => $roleId,
                    'id_iglesia' => null,
                    'activo'     => $active,
                ];
            } else {
                $targetChurchId = (int) ($churchIds[$i] ?? 0);
                if ($targetChurchId <= 0) {
                    $_SESSION['flash_error'] = 'Cada perfil de iglesia debe tener una iglesia asignada.';
                    $this->redirect('/profile');
                }
                $profiles[] = [
                    'id_rol'     => $roleId,
                    'id_iglesia' => $targetChurchId,
                    'activo'     => $active,
                ];
            }
        }

        if (empty($profiles)) {
            $_SESSION['flash_error'] = 'Debes mantener al menos un perfil asignado.';
            $this->redirect('/profile');
        }

        if (!$hasActiveSuperAdmin) {
            $_SESSION['flash_error'] = 'No puedes quitar ni desactivar tu propio perfil de Super Administrador desde Mi Cuenta.';
            $this->redirect('/profile');
        }

        $profileRepo->syncAllProfiles($userId, $profiles, $userId);
        $activeProfiles = $profileRepo->findActiveByUser($userId);

        $curRoleId   = (int) ($_SESSION['user']['id_rol'] ?? 0);
        $curChurchId = Auth::activeChurchId();
        $matched     = null;
        foreach ($activeProfiles as $ap) {
            $apChurch = isset($ap['id_iglesia']) && (int) $ap['id_iglesia'] > 0 ? (int) $ap['id_iglesia'] : null;
            if ((int) $ap['id_rol'] === $curRoleId && $apChurch === $curChurchId) {
                $matched = $ap;
                break;
            }
        }
        if ($matched === null && !empty($activeProfiles)) {
            $matched = $activeProfiles[0];
        }
        if ($matched !== null) {
            Auth::setActiveProfile($matched);
        }
        $_SESSION['user']['profiles_count'] = count($activeProfiles);

        $repo->incrementChanges($userId);
        Logger::info('Super Administrador actualizó sus propios perfiles', [
            'id_usuario' => $userId,
            'perfiles'   => count($profiles),
        ]);

        $_SESSION['flash_success'] = 'Tus perfiles de acceso se actualizaron correctamente.';
        $this->redirect('/profile');
    }
}
