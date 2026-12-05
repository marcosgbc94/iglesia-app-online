<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\TagRepository;
use App\Repositories\UserRepository;

final class TagController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $repo = new TagRepository();

        $this->view('tags/index', [
            'title'   => 'Tags / Tópicos',
            'user'    => Auth::user(),
            'tags'    => $repo->findAll(),
            'colors'  => TagRepository::COLORS,
            'success' => $this->pullFlash('flash_success'),
            'error'   => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $color  = TagRepository::normalizeColor((string) ($_POST['color'] ?? 'primary'));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            $_SESSION['flash_error'] = 'El nombre del tag o tópico es obligatorio (máximo 64 caracteres).';
            $this->redirect('/tags');
        }

        $repo = new TagRepository();

        if ($repo->nameExists($name)) {
            $_SESSION['flash_error'] = "El tag o tópico '{$name}' ya existe.";
            $this->redirect('/tags');
        }

        $id = $repo->create($name, $active, Auth::id(), $color);
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Tag/tópico creado', ['id_tag' => $id, 'nombre' => $name, 'color' => $color, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = "Tag / Tópico '{$name}' creado correctamente.";
        $this->redirect('/tags');
    }

    public function quickStore(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        header('Content-Type: application/json; charset=utf-8');

        $name  = trim((string) ($_POST['nombre'] ?? ''));
        $color = TagRepository::normalizeColor((string) ($_POST['color'] ?? 'primary'));

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            http_response_code(422);
            echo json_encode([
                'ok'    => false,
                'error' => 'El nombre del tag o tópico es obligatorio (máximo 64 caracteres).',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $repo = new TagRepository();

        if ($repo->nameExists($name)) {
            http_response_code(409);
            echo json_encode([
                'ok'    => false,
                'error' => "El tag o tópico '{$name}' ya existe.",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = $repo->create($name, 1, Auth::id(), $color);
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Tag/tópico creado (modal rápido)', ['id_tag' => $id, 'nombre' => $name, 'color' => $color, 'usuario_id' => Auth::id()]);

        http_response_code(201);
        echo json_encode([
            'ok'  => true,
            'tag' => [
                'id'     => $id,
                'nombre' => $name,
                'color'  => $color,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $tagId = (int) $id;

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $color  = TagRepository::normalizeColor((string) ($_POST['color'] ?? 'primary'));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            $_SESSION['flash_error'] = 'El nombre del tag o tópico es obligatorio (máximo 64 caracteres).';
            $this->redirect('/tags');
        }

        $repo = new TagRepository();

        if ($repo->findById($tagId) === null) {
            $_SESSION['flash_error'] = 'Tag o tópico no encontrado.';
            $this->redirect('/tags');
        }

        if ($repo->nameExists($name, $tagId)) {
            $_SESSION['flash_error'] = "Ya existe otro tag o tópico con el nombre '{$name}'.";
            $this->redirect('/tags');
        }

        $repo->update($tagId, $name, $active, Auth::id(), $color);
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Tag/tópico actualizado', ['id_tag' => $tagId, 'nombre' => $name, 'color' => $color, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Tag / Tópico actualizado correctamente.';
        $this->redirect('/tags');
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $tagId = (int) $id;

        $repo = new TagRepository();
        $tag  = $repo->findById($tagId);

        if ($tag === null) {
            $_SESSION['flash_error'] = 'Tag o tópico no encontrado.';
            $this->redirect('/tags');
        }

        $repo->softDelete($tagId, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::warning('Tag/tópico eliminado (baja lógica)', ['id_tag' => $tagId, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Tag / Tópico eliminado correctamente.';
        $this->redirect('/tags');
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
