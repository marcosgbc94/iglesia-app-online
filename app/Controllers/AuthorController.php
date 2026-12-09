<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\AuthorRepository;
use App\Repositories\ChurchRepository;
use App\Repositories\UserRepository;
use RuntimeException;

final class AuthorController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $repo             = new AuthorRepository();
        $isSuperAdmin     = Auth::isSuperAdmin();
        $churchId         = Auth::activeChurchId();
        $churches         = $isSuperAdmin ? (new ChurchRepository())->findAllActive() : [];
        $selectedChurchId = $churchId;

        if ($isSuperAdmin && $churchId === null && !empty($churches)) {
            $requestedId    = (int) ($_GET['church_id'] ?? 0);
            $validChurchIds = array_map(static fn(array $c): int => (int) ($c['id'] ?? 0), $churches);
            $selectedChurchId = ($requestedId > 0 && in_array($requestedId, $validChurchIds, true))
                ? $requestedId
                : (((int) ($churches[0]['id'] ?? 0)) ?: null);
        }

        $this->view('authors/index', [
            'title'            => 'Autores / Intérpretes',
            'user'             => Auth::user(),
            'authors'          => $selectedChurchId !== null ? $repo->findAll($selectedChurchId) : [],
            'isSuperAdmin'     => $isSuperAdmin,
            'churches'         => $churches,
            'activeChurchId'   => $churchId,
            'selectedChurchId' => $selectedChurchId,
            'success'          => $this->pullFlash('flash_success'),
            'error'            => $this->pullFlash('flash_error'),
        ]);
    }

    private function authorsRedirectUrl(?int $churchId = null): string
    {
        if (Auth::activeChurchId() === null && $churchId !== null && $churchId > 0) {
            return '/authors?church_id=' . $churchId;
        }
        return '/authors';
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $name            = trim((string) ($_POST['nombre'] ?? ''));
        $active          = isset($_POST['activo']) ? 1 : 0;
        $postedChurchId  = (int) ($_POST['id_iglesia'] ?? 0);

        if ($name === '' || mb_strlen($name, 'UTF-8') > 128) {
            $_SESSION['flash_error'] = 'El nombre del autor o intérprete es obligatorio (máximo 128 caracteres).';
            $this->redirect($this->authorsRedirectUrl($postedChurchId > 0 ? $postedChurchId : null));
        }

        try {
            $churchId = Auth::resolveChurchIdForWrite($postedChurchId);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect($this->authorsRedirectUrl($postedChurchId > 0 ? $postedChurchId : null));
        }

        $repo = new AuthorRepository();

        if ($repo->nameExists($name, $churchId)) {
            $_SESSION['flash_error'] = "El autor o intérprete '{$name}' ya existe en esta iglesia.";
            $this->redirect($this->authorsRedirectUrl($churchId));
        }

        $id = $repo->create($name, $active, (int) Auth::id(), $churchId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::info('Autor creado', ['id_autor' => $id, 'id_iglesia' => $churchId, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = "Autor / Intérprete '{$name}' registrado correctamente.";
        $this->redirect($this->authorsRedirectUrl($churchId));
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

        try {
            $churchId = Auth::resolveChurchIdForWrite((int) ($_POST['id_iglesia'] ?? 0));
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $repo = new AuthorRepository();

        if ($repo->nameExists($name, $churchId)) {
            http_response_code(409);
            echo json_encode([
                'ok'    => false,
                'error' => "El autor o intérprete '{$name}' ya existe en esta iglesia.",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = $repo->create($name, 1, (int) Auth::id(), $churchId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::info('Autor creado (modal rápido)', ['id_autor' => $id, 'id_iglesia' => $churchId, 'nombre' => $name, 'usuario_id' => Auth::id()]);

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
        $authorId       = (int) $id;
        $scopeChurchId  = Auth::activeChurchId();
        $returnChurchId = (int) ($_POST['redirect_church_id'] ?? 0);

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 128) {
            $_SESSION['flash_error'] = 'El nombre del autor o intérprete es obligatorio (máximo 128 caracteres).';
            $this->redirect($this->authorsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $repo     = new AuthorRepository();
        $existing = $repo->findById($authorId, $scopeChurchId);

        if ($existing === null) {
            $_SESSION['flash_error'] = 'Autor o intérprete no encontrado.';
            $this->redirect($this->authorsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $recordChurchId = (int) $existing['id_iglesia'];
        if ($repo->nameExists($name, $recordChurchId, $authorId)) {
            $_SESSION['flash_error'] = "Ya existe otro autor o intérprete con el nombre '{$name}' en esta iglesia.";
            $this->redirect($this->authorsRedirectUrl($recordChurchId));
        }

        $repo->update($authorId, $name, $active, (int) Auth::id(), $scopeChurchId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::info('Autor actualizado', ['id_autor' => $authorId, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Autor / Intérprete actualizado correctamente.';
        $this->redirect($this->authorsRedirectUrl($recordChurchId));
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $authorId       = (int) $id;
        $scopeChurchId  = Auth::activeChurchId();
        $returnChurchId = (int) ($_POST['redirect_church_id'] ?? 0);

        $repo   = new AuthorRepository();
        $author = $repo->findById($authorId, $scopeChurchId);

        if ($author === null) {
            $_SESSION['flash_error'] = 'Autor o intérprete no encontrado.';
            $this->redirect($this->authorsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $recordChurchId = (int) ($author['id_iglesia'] ?? $returnChurchId);
        $repo->softDelete($authorId, (int) Auth::id(), $scopeChurchId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::warning('Autor eliminado (baja lógica)', ['id_autor' => $authorId, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Autor / Intérprete eliminado correctamente.';
        $this->redirect($this->authorsRedirectUrl($recordChurchId > 0 ? $recordChurchId : null));
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
