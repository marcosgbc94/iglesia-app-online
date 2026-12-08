<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\UserRepository;

final class UserController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador']);

        $repo = new UserRepository();

        $this->view('users/index', [
            'title'   => 'Administración de Usuarios',
            'user'    => Auth::user(),
            'users'   => $repo->findAll(),
            'success' => $this->pullFlash('flash_success'),
            'error'   => $this->pullFlash('flash_error'),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(['Administrador']);

        $repo = new UserRepository();

        $this->view('users/form', [
            'title'    => 'Nuevo Usuario',
            'user'     => Auth::user(),
            'editUser' => null,
            'roles'    => $repo->getActiveRoles(),
            'error'    => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador']);

        $username        = trim((string) ($_POST['usuario'] ?? ''));
        $password        = (string) ($_POST['clave'] ?? '');
        $confirmPassword = (string) ($_POST['clave_confirmar'] ?? '');
        $idRol           = (int) ($_POST['id_rol'] ?? 0);

        if ($username === '' || strlen($password) < 6 || $idRol <= 0) {
            $_SESSION['flash_error'] = 'Usuario, rol y una contraseña de al menos 6 caracteres son obligatorios.';
            $this->redirect('/users/create');
        }

        if ($password !== $confirmPassword) {
            $_SESSION['flash_error'] = 'Las contraseñas no coinciden.';
            $this->redirect('/users/create');
        }

        $repo = new UserRepository();

        if ($repo->usernameExists($username)) {
            $_SESSION['flash_error'] = "El nombre de usuario '{$username}' ya está en uso.";
            $this->redirect('/users/create');
        }

        $newId = $repo->create([
            'id_rol'  => $idRol,
            'usuario' => $username,
            'clave'   => password_hash($password, PASSWORD_DEFAULT),
            'nombres' => trim((string) ($_POST['nombres'] ?? '')),
            'paterno' => trim((string) ($_POST['paterno'] ?? '')),
            'materno' => trim((string) ($_POST['materno'] ?? '')),
            'obs'     => trim((string) ($_POST['obs'] ?? '')),
            'activo'  => isset($_POST['activo']) ? 1 : 0,
        ], Auth::id());
        $repo->incrementChanges(Auth::id());

        Logger::info('Administrador creó nuevo usuario', [
            'nuevo_usuario_id' => $newId,
            'usuario'          => $username,
            'admin_id'         => Auth::id(),
        ]);

        $_SESSION['flash_success'] = "Usuario '{$username}' creado correctamente.";
        $this->redirect('/configuraciones');
    }

    public function edit(string $id): void
    {
        Auth::requireRole(['Administrador']);

        $repo = new UserRepository();
        $targetUser = $repo->findById((int) $id);

        if ($targetUser === null) {
            $_SESSION['flash_error'] = 'Usuario no encontrado.';
            $this->redirect('/users');
        }

        $this->view('users/form', [
            'title'    => 'Editar Usuario',
            'user'     => Auth::user(),
            'editUser' => $targetUser,
            'roles'    => $repo->getActiveRoles(),
            'success'  => $this->pullFlash('flash_success'),
            'error'    => $this->pullFlash('flash_error'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $targetId = (int) $id;

        $repo = new UserRepository();
        $targetUser = $repo->findById($targetId);

        if ($targetUser === null) {
            $_SESSION['flash_error'] = 'Usuario no encontrado.';
            $this->redirect('/users');
        }

        $username = trim((string) ($_POST['usuario'] ?? ''));
        $idRol    = (int) ($_POST['id_rol'] ?? 0);
        $activo   = isset($_POST['activo']) ? 1 : 0;

        if ($username === '' || mb_strlen($username) > 32 || $idRol <= 0) {
            $_SESSION['flash_error'] = 'El nombre de usuario (máx. 32 caracteres) y el rol son obligatorios.';
            $this->redirect("/users/edit/{$targetId}");
        }

        if ($repo->usernameExists($username, $targetId)) {
            $_SESSION['flash_error'] = "El nombre de usuario '{$username}' ya está en uso.";
            $this->redirect("/users/edit/{$targetId}");
        }

        // Evitar que el propio administrador se desactive a sí mismo por accidente
        if ($targetId === Auth::id() && $activo === 0) {
            $_SESSION['flash_error'] = 'No puedes desactivar tu propia cuenta mientras tienes sesión activa.';
            $this->redirect("/users/edit/{$targetId}");
        }

        $nombres = trim((string) ($_POST['nombres'] ?? ''));
        $paterno = trim((string) ($_POST['paterno'] ?? ''));

        $repo->updateByAdmin($targetId, [
            'id_rol'  => $idRol,
            'usuario' => $username,
            'nombres' => $nombres,
            'paterno' => $paterno,
            'materno' => trim((string) ($_POST['materno'] ?? '')),
            'obs'     => trim((string) ($_POST['obs'] ?? '')),
            'activo'  => $activo,
        ], Auth::id());
        $repo->incrementChanges(Auth::id());

        // Si el administrador editó su propia cuenta, reflejar los cambios en la sesión activa
        if ($targetId === Auth::id()) {
            $updated = $repo->findById($targetId);
            $_SESSION['user']['usuario'] = $username;
            $_SESSION['user']['nombres'] = $nombres;
            $_SESSION['user']['paterno'] = $paterno;
            if ($updated !== null) {
                $_SESSION['user']['id_rol']     = (int) $updated['id_rol'];
                $_SESSION['user']['rol_nombre'] = $updated['rol_nombre'];
            }
        }

        Logger::info('Administrador actualizó usuario', [
            'usuario_editado_id' => $targetId,
            'usuario_anterior'   => $targetUser['usuario'],
            'usuario_nuevo'      => $username,
            'admin_id'           => Auth::id(),
        ]);

        $_SESSION['flash_success'] = 'Datos del usuario actualizados.';
        $this->redirect('/configuraciones');
    }

    public function resetPassword(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $targetId = (int) $id;

        $newPassword     = (string) ($_POST['nueva_clave'] ?? '');
        $confirmPassword = (string) ($_POST['confirmar_clave'] ?? '');

        if (strlen($newPassword) < 6 || $newPassword !== $confirmPassword) {
            $_SESSION['flash_error'] = 'La clave debe tener al menos 6 caracteres y coincidir en ambos campos.';
            $this->redirect("/users/edit/{$targetId}");
        }

        $repo = new UserRepository();
        $repo->updatePassword($targetId, password_hash($newPassword, PASSWORD_DEFAULT), Auth::id());
        $repo->incrementChanges(Auth::id());

        Logger::warning('Administrador reseteó contraseña de usuario', [
            'usuario_editado_id' => $targetId,
            'admin_id'           => Auth::id(),
        ]);

        $_SESSION['flash_success'] = 'Contraseña restablecida correctamente.';
        $this->redirect("/users/edit/{$targetId}");
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
