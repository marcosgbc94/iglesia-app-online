<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\AuthorRepository;
use App\Repositories\UserRepository;

final class AuthorController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $repo = new AuthorRepository();

        $this->view('authors/index', [
            'title'   => 'Autores / Intérpretes',
            'user'    => Auth::user(),
            'authors' => $repo->findAll(),
            'success' => $this->pullFlash('flash_success'),
            'error'   => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || strlen($name) > 128) {
            $_SESSION['flash_error'] = 'El nombre del autor o intérprete es obligatorio (máximo 128 caracteres).';
            $this->redirect('/authors');
        }

        $repo = new AuthorRepository();

        if ($repo->nameExists($name)) {
            $_SESSION['flash_error'] = "El autor o intérprete '{$name}' ya existe.";
            $this->redirect('/authors');
        }

        $id = $repo->create($name, $active, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Autor creado', ['id_autor' => $id, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = "Autor / Intérprete '{$name}' registrado correctamente.";
        $this->redirect('/authors');
    }

    public function quickStore(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        header('Content-Type: application/json; charset=utf-8');

        $name = trim((string) ($_POST['nombre'] ?? ''));

        if ($name === '' || mb_strlen($name, 'UTF-8') > 128) {
            http_response_code(422);
            echo json_encode([
                'ok'    => false,
                'error' => 'El nombre del autor o intérprete es obligatorio (máximo 128 caracteres).',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $repo = new AuthorRepository();

        if ($repo->nameExists($name)) {
            http_response_code(409);
            echo json_encode([
                'ok'    => false,
                'error' => "El autor o intérprete '{$name}' ya existe.",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = $repo->create($name, 1, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Autor creado (modal rápido)', ['id_autor' => $id, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        http_response_code(201);
        echo json_encode([
            'ok'     => true,
            'author' => [
                'id'     => $id,
                'nombre' => $name,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $authorId = (int) $id;

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || strlen($name) > 128) {
            $_SESSION['flash_error'] = 'El nombre del autor o intérprete es obligatorio (máximo 128 caracteres).';
            $this->redirect('/authors');
        }

        $repo = new AuthorRepository();

        if ($repo->findById($authorId) === null) {
            $_SESSION['flash_error'] = 'Autor o intérprete no encontrado.';
            $this->redirect('/authors');
        }

        if ($repo->nameExists($name, $authorId)) {
            $_SESSION['flash_error'] = "Ya existe otro autor o intérprete con el nombre '{$name}'.";
            $this->redirect('/authors');
        }

        $repo->update($authorId, $name, $active, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Autor actualizado', ['id_autor' => $authorId, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Autor / Intérprete actualizado correctamente.';
        $this->redirect('/authors');
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $authorId = (int) $id;

        $repo = new AuthorRepository();
        $author = $repo->findById($authorId);

        if ($author === null) {
            $_SESSION['flash_error'] = 'Autor o intérprete no encontrado.';
            $this->redirect('/authors');
        }

        $repo->softDelete($authorId, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::warning('Autor eliminado (baja lógica)', ['id_autor' => $authorId, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Autor / Intérprete eliminado correctamente.';
        $this->redirect('/authors');
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
