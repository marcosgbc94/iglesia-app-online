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

        $isAdmin              = Auth::hasRole(['Administrador']);
        $isSuperAdmin         = Auth::isSuperAdmin();
        $isPersonal           = Auth::isPersonal();
        $isSuperPersonalScope = Auth::isSuperPersonalScope();
        $activeChurchId       = Auth::activeChurchId();
        $personalOwnerId      = Auth::personalOwnerId();
        $service              = new BackupService();

        $this->view('backup/index', [
            'title'                => $isSuperAdmin ? 'Estadísticas y Respaldo' : 'Estadísticas',
            'user'                 => Auth::user(),
            'isAdmin'              => $isAdmin,
            'isSuperAdmin'         => $isSuperAdmin,
            'isPersonal'           => $isPersonal,
            'isSuperPersonalScope' => $isSuperPersonalScope,
            'superScopeMode'       => Auth::superScopeMode(),
            'activeChurchId'       => $activeChurchId,
            'activeChurchName'     => Auth::activeChurchName(),
            'stats'                => $service->getDashboardStats($isAdmin ? null : Auth::id(), $activeChurchId, $personalOwnerId, $isSuperPersonalScope),
            'summary'              => $isSuperAdmin ? $service->getTablesSummary($activeChurchId, $isSuperPersonalScope) : [],
        ]);
    }

    public function download(): void
    {
        Auth::requireSuperAdmin();

        $includeUsers   = ($_POST['include_users'] ?? '0') === '1';
        $activeChurchId = Auth::activeChurchId();

        $service = new BackupService();
        $sqlDump = $service->generateSqlDump($includeUsers, $activeChurchId);

        $scopeTag = $activeChurchId !== null ? "iglesia{$activeChurchId}_" : 'global_';
        $suffix   = $includeUsers ? 'completo_' : 'himnario_';
        $filename = 'backup_' . $scopeTag . $suffix . date('Y-m-d_His') . '.sql';

        Logger::info('Administrador descargó respaldo SQL', [
            'admin_id'      => Auth::id(),
            'id_iglesia'    => $activeChurchId,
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
