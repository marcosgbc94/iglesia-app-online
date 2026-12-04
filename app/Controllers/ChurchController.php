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
            $service = new ChurchService();
            $service->saveChurch($_POST, Auth::id());
            $_SESSION['flash_success'] = 'Datos de la iglesia guardados correctamente.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/configuraciones');
    }
}
