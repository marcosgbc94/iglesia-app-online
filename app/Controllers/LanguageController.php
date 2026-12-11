<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\LanguageRepository;
use App\Repositories\UserRepository;

final class LanguageController extends Controller
{
    public function index(): void
    {
        Auth::requireSuperAdmin();

        $repo = new LanguageRepository();

        $this->view('languages/index', [
            'title'     => 'Idiomas',
            'user'      => Auth::user(),
            'languages' => $repo->findAll(),
            'success'   => $this->pullFlash('flash_success'),
            'error'     => $this->pullFlash('flash_error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireSuperAdmin();

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            $_SESSION['flash_error'] = 'El nombre del idioma es obligatorio (máximo 64 caracteres).';
            $this->redirect('/languages');
        }

        $repo = new LanguageRepository();

        if ($repo->nameExists($name)) {
            $_SESSION['flash_error'] = "El idioma '{$name}' ya existe.";
            $this->redirect('/languages');
        }

        $id = $repo->create($name, $active, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Idioma creado', ['id_idioma' => $id, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = "Idioma '{$name}' creado correctamente.";
        $this->redirect('/languages');
    }

    public function update(string $id): void
    {
        Auth::requireSuperAdmin();
        $languageId = (int) $id;

        $name   = trim((string) ($_POST['nombre'] ?? ''));
        $active = isset($_POST['activo']) ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 64) {
            $_SESSION['flash_error'] = 'El nombre del idioma es obligatorio (máximo 64 caracteres).';
            $this->redirect('/languages');
        }

        $repo     = new LanguageRepository();
        $existing = $repo->findById($languageId);

        if ($existing === null) {
            $_SESSION['flash_error'] = 'Idioma no encontrado.';
            $this->redirect('/languages');
        }

        if ($repo->isDefaultLanguage($existing)) {
            $active = 1;
        }

        if ($repo->nameExists($name, $languageId)) {
            $_SESSION['flash_error'] = "Ya existe otro idioma con el nombre '{$name}'.";
            $this->redirect('/languages');
        }

        $repo->update($languageId, $name, $active, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::info('Idioma actualizado', ['id_idioma' => $languageId, 'nombre' => $name, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Idioma actualizado.';
        $this->redirect('/languages');
    }

    public function delete(string $id): void
    {
        Auth::requireSuperAdmin();
        $languageId = (int) $id;

        $repo     = new LanguageRepository();
        $language = $repo->findById($languageId);

        if ($language === null) {
            $_SESSION['flash_error'] = 'Idioma no encontrado.';
            $this->redirect('/languages');
        }

        if ($repo->isDefaultLanguage($language)) {
            $_SESSION['flash_error'] = 'No se puede eliminar el idioma por defecto (Español).';
            $this->redirect('/languages');
        }

        $repo->softDelete($languageId, Auth::id());
        (new UserRepository())->incrementChanges(Auth::id());
        Logger::warning('Idioma eliminado (baja lógica)', ['id_idioma' => $languageId, 'usuario_id' => Auth::id()]);

        $_SESSION['flash_success'] = 'Idioma eliminado.';
        $this->redirect('/languages');
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
