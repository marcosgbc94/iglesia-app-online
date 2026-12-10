<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\ChurchRepository;
use App\Repositories\TagRepository;
use App\Repositories\UserRepository;
use RuntimeException;

final class TagController extends Controller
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

        $repo             = new TagRepository();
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

        $tags = $personalOwnerId !== null
            ? $repo->findAll(null, $personalOwnerId)
            : ($selectedChurchId !== null ? $repo->findAll($selectedChurchId) : []);

        $this->view('tags/index', [
            'title'            => 'Tags / Tópicos',
            'user'             => Auth::user(),
            'tags'             => $tags,
            'colors'           => TagRepository::COLORS,
            'isSuperAdmin'     => $isSuperAdmin,
            'churches'         => $churches,
            'activeChurchId'   => $churchId,
            'selectedChurchId' => $selectedChurchId,
            'success'          => $this->pullFlash('flash_success'),
            'error'            => $this->pullFlash('flash_error'),
        ]);
    }

    private function tagsRedirectUrl(?int $churchId = null): string
    {
        if (Auth::isSuperAdmin() && Auth::activeChurchId() === null && $churchId !== null && $churchId > 0) {
            return '/tags?church_id=' . $churchId;
        }
        return '/tags';
    }

    public function store(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $name            = trim((string) ($_POST['nombre'] ?? ''));
        $color           = TagRepository::normalizeColor((string) ($_POST['color'] ?? 'primary'));
        $active          = isset($_POST['activo']) ? 1 : 0;
        $postedChurchId  = (int) ($_POST['id_iglesia'] ?? 0);
        $personalOwnerId = Auth::personalOwnerId();

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            $_SESSION['flash_error'] = 'El nombre del tag o tópico es obligatorio (máximo 64 caracteres).';
            $this->redirect($this->tagsRedirectUrl($postedChurchId > 0 ? $postedChurchId : null));
        }

        try {
            $churchId = Auth::resolveChurchIdForWrite($postedChurchId);
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect($this->tagsRedirectUrl($postedChurchId > 0 ? $postedChurchId : null));
        }

        $repo = new TagRepository();

        if ($repo->nameExists($name, $churchId, null, $personalOwnerId)) {
            $scopeText = $personalOwnerId !== null ? 'en tu espacio personal' : 'en esta iglesia';
            $_SESSION['flash_error'] = "El tag o tópico '{$name}' ya existe {$scopeText}.";
            $this->redirect($this->tagsRedirectUrl($churchId));
        }

        $id = $repo->create($name, $active, (int) Auth::id(), $churchId, $color);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::info('Tag/tópico creado', ['id_tag' => $id, 'id_iglesia' => $churchId, 'nombre' => $name, 'color' => $color, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = "Tag / Tópico '{$name}' creado correctamente.";
        $this->redirect($this->tagsRedirectUrl($churchId));
    }

    public function quickStore(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        header('Content-Type: application/json; charset=utf-8');

        $name            = trim((string) ($_POST['nombre'] ?? ''));
        $color           = TagRepository::normalizeColor((string) ($_POST['color'] ?? 'primary'));
        $personalOwnerId = Auth::personalOwnerId();

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            http_response_code(422);
            echo json_encode([
                'ok'    => false,
                'error' => 'El nombre del tag o tópico es obligatorio (máximo 64 caracteres).',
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

        $repo = new TagRepository();

        if ($repo->nameExists($name, $churchId, null, $personalOwnerId)) {
            $scopeText = $personalOwnerId !== null ? 'en tu espacio personal' : 'en esta iglesia';
            http_response_code(409);
            echo json_encode([
                'ok'    => false,
                'error' => "El tag o tópico '{$name}' ya existe {$scopeText}.",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = $repo->create($name, 1, (int) Auth::id(), $churchId, $color);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::info('Tag/tópico creado (modal rápido)', ['id_tag' => $id, 'id_iglesia' => $churchId, 'nombre' => $name, 'color' => $color, 'usuario_id' => Auth::id()]);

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
        $tagId           = (int) $id;
        $scopeChurchId   = Auth::activeChurchId();
        $personalOwnerId = Auth::personalOwnerId();
        $returnChurchId  = (int) ($_POST['redirect_church_id'] ?? 0);

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $color  = TagRepository::normalizeColor((string) ($_POST['color'] ?? 'primary'));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            $_SESSION['flash_error'] = 'El nombre del tag o tópico es obligatorio (máximo 64 caracteres).';
            $this->redirect($this->tagsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $repo     = new TagRepository();
        $existing = $repo->findById($tagId, $scopeChurchId, $personalOwnerId);

        if ($existing === null) {
            $_SESSION['flash_error'] = 'Tag o tópico no encontrado.';
            $this->redirect($this->tagsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $recordChurchId = $existing['id_iglesia'] !== null ? (int) $existing['id_iglesia'] : null;
        if ($repo->nameExists($name, $recordChurchId, $tagId, $personalOwnerId)) {
            $scopeText = $personalOwnerId !== null ? 'en tu espacio personal' : 'en esta iglesia';
            $_SESSION['flash_error'] = "Ya existe otro tag o tópico con el nombre '{$name}' {$scopeText}.";
            $this->redirect($this->tagsRedirectUrl($recordChurchId));
        }

        $repo->update($tagId, $name, $active, (int) Auth::id(), $color, $scopeChurchId, $personalOwnerId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::info('Tag/tópico actualizado', ['id_tag' => $tagId, 'nombre' => $name, 'color' => $color, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Tag / Tópico actualizado correctamente.';
        $this->redirect($this->tagsRedirectUrl($recordChurchId));
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['Administrador', 'Editor']);
        $tagId           = (int) $id;
        $scopeChurchId   = Auth::activeChurchId();
        $personalOwnerId = Auth::personalOwnerId();
        $returnChurchId  = (int) ($_POST['redirect_church_id'] ?? 0);

        $repo = new TagRepository();
        $tag  = $repo->findById($tagId, $scopeChurchId, $personalOwnerId);

        if ($tag === null) {
            $_SESSION['flash_error'] = 'Tag o tópico no encontrado.';
            $this->redirect($this->tagsRedirectUrl($returnChurchId > 0 ? $returnChurchId : null));
        }

        $recordChurchId = $tag['id_iglesia'] !== null ? (int) $tag['id_iglesia'] : ($returnChurchId > 0 ? $returnChurchId : null);
        $repo->softDelete($tagId, (int) Auth::id(), $scopeChurchId, $personalOwnerId);
        (new UserRepository())->incrementChanges((int) Auth::id());
        Logger::warning('Tag/tópico eliminado (baja lógica)', ['id_tag' => $tagId, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Tag / Tópico eliminado correctamente.';
        $this->redirect($this->tagsRedirectUrl($recordChurchId));
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
