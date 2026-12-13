<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\ChurchRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use RuntimeException;

final class UserController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador']);

        $repo = new UserRepository();

        $this->view('users/index', [
            'title'        => 'Administración de Usuarios',
            'user'         => Auth::user(),
            'users'        => $repo->findAll(Auth::activeChurchId()),
            'isSuperAdmin' => Auth::isSuperAdmin(),
            'success'      => $this->pullFlash('flash_success'),
            'error'        => $this->pullFlash('flash_error'),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(['Administrador']);

        $repo         = new UserRepository();
        $isSuperAdmin = Auth::isSuperAdmin();
        $roles        = $repo->getActiveRoles($isSuperAdmin ? null : 'IGLESIA');
        $churches     = $isSuperAdmin ? (new ChurchRepository())->findAllActive() : [];

        $this->view('users/form', [
            'title'              => 'Nuevo Usuario',
            'user'               => Auth::user(),
            'editUser'           => null,
            'userProfiles'       => [],
            'roles'              => $roles,
            'churches'           => $churches,
            'isSuperAdmin'       => $isSuperAdmin,
            'activeChurchId'     => Auth::activeChurchId(),
            'activeChurchName'   => Auth::activeChurchName(),
            'isSharedUser'       => false,
            'error'              => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador']);

        $username        = trim((string) ($_POST['usuario'] ?? ''));
        $password        = (string) ($_POST['clave'] ?? '');
        $confirmPassword = (string) ($_POST['clave_confirmar'] ?? '');
        $isSuperAdmin    = Auth::isSuperAdmin();

        if ($username === '' || mb_strlen($username, 'UTF-8') > 32 || strlen($password) < 6) {
            $_SESSION['flash_error'] = 'Usuario (máx. 32 caracteres) y una contraseña de al menos 6 caracteres son obligatorios.';
            $this->redirect('/users/create');
        }

        if ($password !== $confirmPassword) {
            $_SESSION['flash_error'] = 'Las contraseñas no coinciden.';
            $this->redirect('/users/create');
        }

        $repo        = new UserRepository();
        $profileRepo = new UserProfileRepository();

        if ($repo->usernameExists($username)) {
            $_SESSION['flash_error'] = "El nombre de usuario '{$username}' ya está en uso.";
            $this->redirect('/users/create');
        }

        $userWillBeActive = isset($_POST['activo']);

        try {
            $profiles = $this->parseProfilesInput($_POST, $repo, $isSuperAdmin);
            $this->assertChurchRoleLimits($profiles, $repo, $profileRepo, null, $userWillBeActive);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/users/create');
        }

        $primaryRoleId = (int) ($profiles[0]['id_rol'] ?? 0);

        $newId = $repo->create([
            'id_rol'  => $primaryRoleId > 0 ? $primaryRoleId : null,
            'usuario' => $username,
            'clave'   => password_hash($password, PASSWORD_DEFAULT),
            'nombres' => trim((string) ($_POST['nombres'] ?? '')),
            'paterno' => trim((string) ($_POST['paterno'] ?? '')),
            'materno' => trim((string) ($_POST['materno'] ?? '')),
            'obs'     => trim((string) ($_POST['obs'] ?? '')),
            'activo'  => isset($_POST['activo']) ? 1 : 0,
        ], (int) Auth::id());

        $profileRepo->syncAllProfiles($newId, $profiles, (int) Auth::id());
        $repo->incrementChanges((int) Auth::id());

        Logger::info('Administrador creó nuevo usuario', [
            'nuevo_usuario_id' => $newId,
            'usuario'          => $username,
            'perfiles'         => count($profiles),
            'admin_id'         => Auth::id(),
        ]);

        $_SESSION['flash_success'] = "Usuario '{$username}' creado correctamente.";
        $this->redirect('/configuraciones');
    }

    public function edit(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $targetId     = (int) $id;
        $isSuperAdmin = Auth::isSuperAdmin();
        $churchId     = Auth::activeChurchId();

        $repo        = new UserRepository();
        $profileRepo = new UserProfileRepository();
        $targetUser  = $repo->findById($targetId);

        if ($targetUser === null) {
            $_SESSION['flash_error'] = 'Usuario no encontrado.';
            $this->redirect('/configuraciones');
        }

        if (!$isSuperAdmin) {
            if ($churchId === null || !$profileRepo->userBelongsToChurch($targetId, $churchId)) {
                $_SESSION['flash_error'] = 'No tienes permiso para editar usuarios fuera de tu iglesia.';
                $this->redirect('/configuraciones');
            }
        }

        $userProfiles = $profileRepo->findAllByUser($targetId, $isSuperAdmin ? null : $churchId);
        $isSharedUser = !$isSuperAdmin && $churchId !== null && $profileRepo->hasProfilesOutsideChurch($targetId, $churchId);

        $this->view('users/form', [
            'title'            => 'Editar Usuario',
            'user'             => Auth::user(),
            'editUser'         => $targetUser,
            'userProfiles'     => $userProfiles,
            'roles'            => $repo->getActiveRoles($isSuperAdmin ? null : 'IGLESIA'),
            'churches'         => $isSuperAdmin ? (new ChurchRepository())->findAllActive() : [],
            'isSuperAdmin'     => $isSuperAdmin,
            'activeChurchId'   => $churchId,
            'activeChurchName' => Auth::activeChurchName(),
            'isSharedUser'     => $isSharedUser,
            'success'          => $this->pullFlash('flash_success'),
            'error'            => $this->pullFlash('flash_error'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $targetId     = (int) $id;
        $isSuperAdmin = Auth::isSuperAdmin();
        $churchId     = Auth::activeChurchId();

        $repo        = new UserRepository();
        $profileRepo = new UserProfileRepository();
        $targetUser  = $repo->findById($targetId);

        if ($targetUser === null) {
            $_SESSION['flash_error'] = 'Usuario no encontrado.';
            $this->redirect('/configuraciones');
        }

        if (!$isSuperAdmin) {
            if ($churchId === null || !$profileRepo->userBelongsToChurch($targetId, $churchId)) {
                $_SESSION['flash_error'] = 'No tienes permiso para editar este usuario.';
                $this->redirect('/configuraciones');
            }
        }

        $isSharedUser = !$isSuperAdmin && $churchId !== null && $profileRepo->hasProfilesOutsideChurch($targetId, $churchId);

        $userWillBeActive = ($isSuperAdmin || !$isSharedUser)
            ? isset($_POST['activo'])
            : ((int) ($targetUser['activo'] ?? 1) === 1);

        try {
            $profiles = $this->parseProfilesInput($_POST, $repo, $isSuperAdmin);
            $this->assertChurchRoleLimits($profiles, $repo, $profileRepo, $targetId, $userWillBeActive);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect("/users/edit/{$targetId}");
        }

        if ($isSuperAdmin || !$isSharedUser) {
            $username = trim((string) ($_POST['usuario'] ?? ''));
            $activo   = isset($_POST['activo']) ? 1 : 0;

            if ($username === '' || mb_strlen($username, 'UTF-8') > 32) {
                $_SESSION['flash_error'] = 'El nombre de usuario es obligatorio (máx. 32 caracteres).';
                $this->redirect("/users/edit/{$targetId}");
            }

            if ($repo->usernameExists($username, $targetId)) {
                $_SESSION['flash_error'] = "El nombre de usuario '{$username}' ya está en uso.";
                $this->redirect("/users/edit/{$targetId}");
            }

            if ($targetId === Auth::id() && $activo === 0) {
                $_SESSION['flash_error'] = 'No puedes desactivar tu propia cuenta mientras tienes sesión activa.';
                $this->redirect("/users/edit/{$targetId}");
            }

            $nombres = trim((string) ($_POST['nombres'] ?? ''));
            $paterno = trim((string) ($_POST['paterno'] ?? ''));

            $repo->updateByAdmin($targetId, [
                'id_rol'  => (int) ($profiles[0]['id_rol'] ?? ($targetUser['id_rol'] ?? 1)),
                'usuario' => $username,
                'nombres' => $nombres,
                'paterno' => $paterno,
                'materno' => trim((string) ($_POST['materno'] ?? '')),
                'obs'     => trim((string) ($_POST['obs'] ?? '')),
                'activo'  => $activo,
            ], (int) Auth::id());

            if ($targetId === Auth::id()) {
                $_SESSION['user']['usuario'] = $username;
                $_SESSION['user']['nombres'] = $nombres;
                $_SESSION['user']['paterno'] = $paterno;
            }
        }

        if ($isSuperAdmin) {
            $profileRepo->syncAllProfiles($targetId, $profiles, (int) Auth::id());
        } else {
            $profileRepo->syncChurchProfiles($targetId, (int) $churchId, $profiles, (int) Auth::id());
        }

        if ($targetId === Auth::id()) {
            $activeProfiles = $profileRepo->findActiveByUser($targetId);
            $curRoleId      = (int) ($_SESSION['user']['id_rol'] ?? 0);
            $curChurchId    = Auth::activeChurchId();
            $matched        = null;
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
        }

        $repo->incrementChanges((int) Auth::id());

        Logger::info('Administrador actualizó usuario y perfiles', [
            'usuario_editado_id' => $targetId,
            'admin_id'           => Auth::id(),
            'es_super_admin'     => $isSuperAdmin,
        ]);

        $_SESSION['flash_success'] = 'Datos y perfiles del usuario actualizados.';
        $this->redirect('/configuraciones');
    }

    public function resetPassword(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $targetId     = (int) $id;
        $isSuperAdmin = Auth::isSuperAdmin();
        $churchId     = Auth::activeChurchId();

        $repo        = new UserRepository();
        $profileRepo = new UserProfileRepository();

        if (!$isSuperAdmin) {
            if ($churchId === null || !$profileRepo->userBelongsToChurch($targetId, $churchId)) {
                $_SESSION['flash_error'] = 'No tienes permiso para cambiar la contraseña de este usuario.';
                $this->redirect('/configuraciones');
            }
            if ($profileRepo->hasProfilesOutsideChurch($targetId, $churchId)) {
                $_SESSION['flash_error'] = 'Este usuario pertenece a más de una iglesia; solo un Super Administrador puede restablecer su contraseña global.';
                $this->redirect("/users/edit/{$targetId}");
            }
        }

        $newPassword     = (string) ($_POST['nueva_clave'] ?? '');
        $confirmPassword = (string) ($_POST['confirmar_clave'] ?? '');

        if (strlen($newPassword) < 6 || $newPassword !== $confirmPassword) {
            $_SESSION['flash_error'] = 'La clave debe tener al menos 6 caracteres y coincidir en ambos campos.';
            $this->redirect("/users/edit/{$targetId}");
        }

        $repo->updatePassword($targetId, password_hash($newPassword, PASSWORD_DEFAULT), (int) Auth::id());
        $repo->incrementChanges((int) Auth::id());

        Logger::warning('Administrador reseteó contraseña de usuario', [
            'usuario_editado_id' => $targetId,
            'admin_id'           => Auth::id(),
        ]);

        $_SESSION['flash_success'] = 'Contraseña restablecida correctamente.';
        $this->redirect("/users/edit/{$targetId}");
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $targetId     = (int) $id;
        $isSuperAdmin = Auth::isSuperAdmin();
        $churchId     = Auth::activeChurchId();

        if ($targetId <= 0 || $targetId === Auth::id()) {
            $_SESSION['flash_error'] = 'No puedes eliminar tu propia cuenta mientras tienes sesión activa.';
            $this->redirect('/configuraciones');
        }

        $repo        = new UserRepository();
        $profileRepo = new UserProfileRepository();
        $targetUser  = $repo->findById($targetId);

        if ($targetUser === null) {
            $_SESSION['flash_error'] = 'Usuario no encontrado.';
            $this->redirect('/configuraciones');
        }

        if (!$isSuperAdmin) {
            if ($churchId === null || !$profileRepo->userBelongsToChurch($targetId, $churchId)) {
                $_SESSION['flash_error'] = 'No tienes permiso para eliminar este usuario.';
                $this->redirect('/configuraciones');
            }
            if ($profileRepo->hasProfilesOutsideChurch($targetId, $churchId)) {
                $_SESSION['flash_error'] = 'Este usuario tiene perfiles en otra iglesia o a nivel global; solo un Super Administrador puede eliminarlo.';
                $this->redirect('/configuraciones');
            }
        }

        $repo->softDelete($targetId, (int) Auth::id());
        $repo->incrementChanges((int) Auth::id());

        Logger::warning('Administrador eliminó usuario', [
            'usuario_eliminado_id' => $targetId,
            'usuario_eliminado'    => $targetUser['usuario'] ?? '',
            'admin_id'             => Auth::id(),
            'es_super_admin'       => $isSuperAdmin,
        ]);

        $_SESSION['flash_success'] = 'Usuario eliminado correctamente.';
        $this->redirect('/configuraciones');
    }

    /**
     * @return array<int, array{id_rol:int, id_iglesia:?int, activo:int}>
     */
    private function parseProfilesInput(array $post, UserRepository $repo, bool $isSuperAdmin): array
    {
        $rolesMap = [];
        foreach ($repo->getActiveRoles($isSuperAdmin ? null : 'IGLESIA') as $r) {
            $rolesMap[(int) $r['id']] = strtoupper((string) ($r['ambito'] ?? 'IGLESIA'));
        }

        $roleIds   = is_array($post['profile_rol'] ?? null) ? $post['profile_rol'] : [];
        $churchIds = is_array($post['profile_iglesia'] ?? null) ? $post['profile_iglesia'] : [];
        $actives   = is_array($post['profile_activo'] ?? null) ? $post['profile_activo'] : [];

        // Compatibilidad si viene el selector simple id_rol (iglesia fija)
        if (empty($roleIds) && !empty($post['id_rol'])) {
            $roleIds   = [(int) $post['id_rol']];
            $churchIds = [Auth::activeChurchId() ?? 0];
            $actives   = [1];
        }

        $profiles = [];
        $count    = count($roleIds);
        for ($i = 0; $i < $count; $i++) {
            $roleId = (int) ($roleIds[$i] ?? 0);
            if ($roleId <= 0 || !isset($rolesMap[$roleId])) {
                continue;
            }

            $scope  = $rolesMap[$roleId];
            $active = isset($actives[$i]) ? ((int) $actives[$i] === 1 ? 1 : 0) : 1;

            if ($scope === 'GLOBAL') {
                if (!$isSuperAdmin) {
                    throw new RuntimeException('No tienes permiso para asignar el perfil de Super Administrador.');
                }
                $profiles[] = [
                    'id_rol'     => $roleId,
                    'id_iglesia' => null,
                    'activo'     => $active,
                ];
            } elseif ($scope === 'PERSONAL') {
                if (!$isSuperAdmin) {
                    throw new RuntimeException('No tienes permiso para asignar el perfil Personal.');
                }
                $profiles[] = [
                    'id_rol'     => $roleId,
                    'id_iglesia' => null,
                    'activo'     => $active,
                ];
            } else {
                $targetChurchId = $isSuperAdmin
                    ? (int) ($churchIds[$i] ?? 0)
                    : (int) (Auth::activeChurchId() ?? 0);

                if ($targetChurchId <= 0) {
                    throw new RuntimeException('Cada perfil de iglesia debe tener una iglesia asignada.');
                }

                $profiles[] = [
                    'id_rol'     => $roleId,
                    'id_iglesia' => $targetChurchId,
                    'activo'     => $active,
                ];
            }
        }

        if (empty($profiles)) {
            throw new RuntimeException('Debes asignar al menos un perfil al usuario.');
        }

        return $profiles;
    }

    /**
     * Valida que los perfiles activos de iglesia no superen los cupos por rol configurados.
     *
     * @param array<int, array{id_rol:int, id_iglesia:?int, activo:int}> $profiles
     */
    private function assertChurchRoleLimits(array $profiles, UserRepository $userRepo, UserProfileRepository $profileRepo, ?int $excludeUserId, bool $userWillBeActive): void
    {
        if (!$userWillBeActive) {
            return;
        }

        $rolesMeta = [];
        foreach ($userRepo->getActiveRoles() as $r) {
            $rolesMeta[(int) $r['id']] = [
                'nombre' => mb_strtolower(trim((string) ($r['nombre'] ?? '')), 'UTF-8'),
                'ambito' => strtoupper(trim((string) ($r['ambito'] ?? 'IGLESIA'))),
            ];
        }

        $paramRepo = new \App\Repositories\ParameterRepository();
        $checked   = [];

        foreach ($profiles as $p) {
            $roleId   = (int) ($p['id_rol'] ?? 0);
            $churchId = isset($p['id_iglesia']) ? (int) $p['id_iglesia'] : 0;
            $active   = (int) ($p['activo'] ?? 0);

            if ($active !== 1 || $churchId <= 0 || !isset($rolesMeta[$roleId])) {
                continue;
            }
            if ($rolesMeta[$roleId]['ambito'] !== 'IGLESIA') {
                continue;
            }

            $dedupeKey = $churchId . ':' . $roleId;
            if (isset($checked[$dedupeKey])) {
                continue;
            }
            $checked[$dedupeKey] = true;

            $roleName = $rolesMeta[$roleId]['nombre'];
            $limitCfg = match ($roleName) {
                'administrador'             => ['key' => 'IGLESIA_MAX_ADMINISTRADORES', 'default' => 2, 'label' => 'Administradores'],
                'editor'                    => ['key' => 'IGLESIA_MAX_EDITORES', 'default' => 3, 'label' => 'Editores'],
                'visualizador', 'visitante' => ['key' => 'IGLESIA_MAX_VISITANTES', 'default' => 20, 'label' => 'Visualizadores / Visitantes'],
                default                     => null,
            };

            if ($limitCfg === null) {
                continue;
            }

            $maxAllowed = $paramRepo->getInt($limitCfg['key'], $limitCfg['default'], $churchId);
            if ($maxAllowed <= 0) {
                continue;
            }

            $currentActive = $profileRepo->countActiveUsersByChurchAndRole($churchId, $roleId, $excludeUserId);
            if ($currentActive + 1 > $maxAllowed) {
                throw new RuntimeException(
                    "Esta iglesia alcanzó el límite máximo de {$maxAllowed} {$limitCfg['label']} activos ({$currentActive}/{$maxAllowed}). "
                    . 'Desactiva otro usuario o solicita al Super Administrador aumentar el cupo.'
                );
            }
        }
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
