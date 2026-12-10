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
    public function __construct()
    {
        $uri    = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $isJson = str_contains($accept, 'application/json')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || str_contains($uri, '/quick-store');
        Auth::forbidSuperAdmin($isJson);
    }

    public function index(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $repo             = new AuthorRepository();
        $isSuperAdmin     = Auth::isSuperAdmin();
        $personalOwnerId  = Auth::personalOwnerId();
        $churchId         = Auth::activeChurchId();
        $churches         = $isSuperAdmin ? (new ChurchRepository())->findAllActive() : [];
        $selectedChurchId = $churchId;

        if ($isSuperAdmin && $churchId === null && !empty($churches)) {
            $requestedId      = (int) ($_GET['church_id'] ?? 0);
            $validChurchIds   = array_map(static fn(array $c): int => (int) ($c['id'] ?? 0), $churches);
            $selectedChurchId = ($requestedId > 0 && in_array($requestedId, $validChurchIds, true))
                ? $requestedId
                : (((int) ($churches[0]['id'] ?? 0)) ?: null);
        }

        $authors = $personalOwnerId !== null
            ? $repo->findAll(null, $personalOwnerId)
            : ($selectedChurchId !== null ? $repo->findAll($selectedChurchId) : []);

        $this->view('authors/index', [
            'title'            => 'Autores / Intérpretes',
            'user'             => Auth::user(),
            'authors'          => $authors,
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
        if (Auth::isSuperAdmin() && Auth::activeChurchId() === null && $churchId !== null && $churchId > 0) {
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
        $personalOwnerId = Auth::personalOwnerId();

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

        if ($repo->nameExists($name, $churchId, null, $personalOwnerId)) {
            $scopeText = $personalOwnerId !== null ? 'en tu espacio personal' : 'en esta iglesia';
            $_SESSION['flash_error'] = "El autor o intérprete '{$name}' ya existe {$scopeText}.";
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

        $name            = trim((string) ($_POST['nombre'] ?? ''));
        $personalOwnerId = Auth::personalOwnerId();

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

        if ($repo->nameExists($name, $churchId, null, $personalOwnerId)) {
            $scopeText = $personalOwnerId !== null ? 'en tu espacio personal' : 'en esta iglesia';
            http_response_code(409);
            echo json_encode([
                'ok'    => false,
                'error' => "El autor o intérprete '{$name}' ya existe {$scopeText}.",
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
        $authorId        = (int) $id;
        $scopeChurchId   = Auth::activeChurchId();
        $personalOwnerId = Auth::personalOwnerId();
        $returnChurchId  = (int) ($_POST['redirect_church_id'] ?? 0);

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 128) {
            $_SESSION['flash_error'] = 'El nombre del autor o intérprete es obligatorio (máximo 128 caracteres).';
            $this->redirect($this->authorsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $repo     = new AuthorRepository();
        $existing = $repo->findById($authorId, $scopeChurchId, $personalOwnerId);

        if ($existing === null) {
            $_SESSION['flash_error'] = 'Autor o intérprete no encontrado.';
            $this->redirect($this->authorsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $recordChurchId = $existing['id_iglesia'] !== null ? (int) $existing['id_iglesia'] : null;
        if ($repo->nameExists($name, $recordChurchId, $authorId, $personalOwnerId)) {
            $scopeText = $personalOwnerId !== null ? 'en tu espacio personal' : 'en esta iglesia';
            $_SESSION['flash_error'] = "Ya existe otro autor o intérprete con el nombre '{$name}' {$scopeText}.";
            $this->redirect($this->authorsRedirectUrl($recordChurchId));
        }

        $repo->update($authorId, $name, $active, (int) Auth::id(), $scopeChurchId, $personalOwnerId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::info('Autor actualizado', ['id_autor' => $authorId, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Autor / Intérprete actualizado correctamente.';
        $this->redirect($this->authorsRedirectUrl($recordChurchId));
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $authorId        = (int) $id;
        $scopeChurchId   = Auth::activeChurchId();
        $personalOwnerId = Auth::personalOwnerId();
        $returnChurchId  = (int) ($_POST['redirect_church_id'] ?? 0);

        $repo   = new AuthorRepository();
        $author = $repo->findById($authorId, $scopeChurchId, $personalOwnerId);

        if ($author === null) {
            $_SESSION['flash_error'] = 'Autor o intérprete no encontrado.';
            $this->redirect($this->authorsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $recordChurchId = $author['id_iglesia'] !== null ? (int) $author['id_iglesia'] : ($returnChurchId > 0 ? $returnChurchId : null);
        $repo->softDelete($authorId, (int) Auth::id(), $scopeChurchId, $personalOwnerId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::warning('Autor eliminado (baja lógica)', ['id_autor' => $authorId, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Autor / Intérprete eliminado correctamente.';
        $this->redirect($this->authorsRedirectUrl($recordChurchId));
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
