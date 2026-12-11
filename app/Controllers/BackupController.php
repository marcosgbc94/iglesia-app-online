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

        $includeUsers = ($_POST['include_users'] ?? '0') === '1';
        $rawScope     = trim((string) ($_POST['export_scope'] ?? ''));
        $rawMode      = trim((string) ($_POST['export_mode'] ?? 'full'));

        $targetChurchId = null;
        $onlyPersonal   = false;

        if ($rawScope === 'all') {
            $targetChurchId = null;
            $onlyPersonal   = false;
        } elseif ($rawScope === 'personal') {
            $onlyPersonal = true;
        } elseif ($rawScope !== '' && ctype_digit($rawScope) && (int) $rawScope > 0) {
            $targetChurchId = (int) $rawScope;
        } elseif (str_starts_with($rawScope, 'church:')) {
            $parsedId = (int) substr($rawScope, 7);
            if ($parsedId > 0) {
                $targetChurchId = $parsedId;
            }
        } else {
            // Compatibilidad si no se envía export_scope: usa el ámbito activo actual
            $onlyPersonal   = Auth::isSuperPersonalScope();
            $targetChurchId = $onlyPersonal ? null : Auth::activeChurchId();
        }

        $isPartialScope = $onlyPersonal || $targetChurchId !== null;
        $dataOnly       = $isPartialScope || $rawMode === 'data_only';

        $service = new BackupService();
        $sqlDump = $service->generateSqlDump($includeUsers, $targetChurchId, $dataOnly, $onlyPersonal);

        if ($onlyPersonal) {
            $scopeTag = 'personal_';
        } elseif ($targetChurchId !== null) {
            $scopeTag = "iglesia{$targetChurchId}_";
        } else {
            $scopeTag = 'global_';
        }

        $modeTag    = $dataOnly ? 'solo_datos_' : 'estructura_datos_';
        $contentTag = $includeUsers ? 'con_usuarios_' : 'himnario_';
        $filename   = 'backup_' . $scopeTag . $modeTag . $contentTag . date('Y-m-d_His') . '.sql';

        Logger::info('Administrador descargó respaldo SQL', [
            'admin_id'      => Auth::id(),
            'scope'         => $onlyPersonal ? 'personal' : ($targetChurchId !== null ? 'church' : 'all'),
            'id_iglesia'    => $targetChurchId,
            'data_only'     => $dataOnly,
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
