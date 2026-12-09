<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\ChurchService;
use RuntimeException;

final class ChurchController extends Controller
{
    public function save(): void
    {
        Auth::requireRole(['Administrador']);

        try {
            $churchId = isset($_POST['id']) ? (int) $_POST['id'] : null;
            $service = new ChurchService();
            $service->saveChurch($_POST, (int) Auth::id(), $churchId > 0 ? $churchId : null);
            $_SESSION['flash_success'] = ($churchId > 0 || !Auth::isSuperAdmin())
                ? 'Datos de la iglesia guardados correctamente.'
                : 'Iglesia registrada correctamente con parámetros iniciales.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/configuraciones');
    }

    public function delete(string $id): void
    {
        Auth::requireSuperAdmin();

        try {
            $service = new ChurchService();
            $service->deleteChurch((int) $id, (int) Auth::id());
            $_SESSION['flash_success'] = 'Iglesia eliminada correctamente.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/configuraciones');
    }
}
