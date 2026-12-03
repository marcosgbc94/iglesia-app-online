<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\SongTypeRepository;
use App\Repositories\UserRepository;

final class SongTypeController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador']);

        $repo = new SongTypeRepository();

        $this->view('song_types/index', [
            'title'   => 'Tipos de Canción',
            'user'    => Auth::user(),
            'types'   => $repo->findAll(),
            'success' => $this->pullFlash('flash_success'),
            'error'   => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador']);

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || strlen($name) > 64) {
            $_SESSION['flash_error'] = 'El nombre del tipo es obligatorio (máximo 64 caracteres).';
            $this->redirect('/song-types');
        }

        $repo = new SongTypeRepository();

        if ($repo->nameExists($name)) {
            $_SESSION['flash_error'] = "El tipo '{$name}' ya existe.";
            $this->redirect('/song-types');
        }

        $id = $repo->create($name, $active, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Tipo de canción creado', ['id_tipo' => $id, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = "Tipo '{$name}' creado correctamente.";
        $this->redirect('/song-types');
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $typeId = (int) $id;

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || strlen($name) > 64) {
            $_SESSION['flash_error'] = 'El nombre del tipo es obligatorio (máximo 64 caracteres).';
            $this->redirect('/song-types');
        }

        $repo = new SongTypeRepository();

        if ($repo->findById($typeId) === null) {
            $_SESSION['flash_error'] = 'Tipo de canción no encontrado.';
            $this->redirect('/song-types');
        }

        if ($repo->nameExists($name, $typeId)) {
            $_SESSION['flash_error'] = "Ya existe otro tipo con el nombre '{$name}'.";
            $this->redirect('/song-types');
        }

        $repo->update($typeId, $name, $active, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Tipo de canción actualizado', ['id_tipo' => $typeId, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Tipo de canción actualizado.';
        $this->redirect('/song-types');
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $typeId = (int) $id;

        $repo = new SongTypeRepository();
        $type = $repo->findById($typeId);

        if ($type === null) {
            $_SESSION['flash_error'] = 'Tipo de canción no encontrado.';
            $this->redirect('/song-types');
        }

        $repo->softDelete($typeId, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::warning('Tipo de canción eliminado (baja lógica)', ['id_tipo' => $typeId, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Tipo de canción eliminado.';
        $this->redirect('/song-types');
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
