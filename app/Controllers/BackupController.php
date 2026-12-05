<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Services\BackupService;

final class BackupController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador', 'Editor']);

        $isAdmin = Auth::hasRole(['Administrador']);
        $service = new BackupService();

        $this->view('backup/index', [
            'title'   => $isAdmin ? 'Estadísticas y Respaldo' : 'Estadísticas',
            'user'    => Auth::user(),
            'isAdmin' => $isAdmin,
            'stats'   => $service->getDashboardStats($isAdmin ? null : Auth::id()),
            'summary' => $isAdmin ? $service->getTablesSummary() : [],
        ]);
    }

    public function download(): void
    {
        Auth::requireRole(['Administrador']);

        $includeUsers = ($_POST['include_users'] ?? '0') === '1';

        $service = new BackupService();
        $sqlDump = $service->generateSqlDump($includeUsers);

        $suffix   = $includeUsers ? 'completo_' : 'himnario_';
        $filename = 'backup_' . $suffix . date('Y-m-d_His') . '.sql';

        Logger::info('Administrador descargó respaldo SQL', [
            'admin_id'      => Auth::id(),
            'include_users' => $includeUsers,
            'archivo'       => $filename,
        ]);

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($sqlDump));

        echo $sqlDump;
        exit;
    }
}
