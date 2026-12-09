<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\ParameterRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\UserRepository;
use App\Services\BibleService;
use App\Services\ChurchService;
use App\Services\SongImportService;
use RuntimeException;
use Throwable;

final class SettingsController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador']);

        $paramRepo     = new ParameterRepository();
        $userRepo      = new UserRepository();
        $bibleService  = new BibleService();
        $churchService = new ChurchService();

        $isSuperAdmin          = Auth::isSuperAdmin();
        $activeChurchId        = Auth::activeChurchId();
        $churches              = $isSuperAdmin ? $churchService->listAll() : [];
        $selectedParamChurchId = $activeChurchId;

        if ($isSuperAdmin && $activeChurchId === null && !empty($churches)) {
            $requestedParamChurchId = (int) ($_GET['param_church_id'] ?? 0);
            $validChurchIds         = array_map(static fn(array $c): int => (int) ($c['id'] ?? 0), $churches);

            if ($requestedParamChurchId > 0 && in_array($requestedParamChurchId, $validChurchIds, true)) {
                $selectedParamChurchId = $requestedParamChurchId;
            } else {
                foreach ($churches as $ch) {
                    if ((int) ($ch['activo'] ?? 0) === 1) {
                        $selectedParamChurchId = (int) $ch['id'];
                        break;
                    }
                }
                if ($selectedParamChurchId === null) {
                    $selectedParamChurchId = (int) ($churches[0]['id'] ?? 0) ?: null;
                }
            }
        }

        if ($selectedParamChurchId !== null) {
            $paramRepo->ensureDefaultsForChurch($selectedParamChurchId);
        }

        $this->view('settings/index', [
            'title'                 => 'Configuraciones',
            'user'                  => Auth::user(),
            'isSuperAdmin'          => $isSuperAdmin,
            'activeChurchId'        => $activeChurchId,
            'selectedParamChurchId' => $selectedParamChurchId,
            'parameters'            => $selectedParamChurchId !== null ? $paramRepo->findAll($selectedParamChurchId) : [],
            'users'                 => $userRepo->findAll($activeChurchId),
            'bibles'                => $bibleService->listBibles(),
            'church'                => $activeChurchId !== null ? $churchService->getChurch($activeChurchId) : null,
            'churches'              => $churches,
            'success'               => $this->pullFlash('flash_success'),
            'error'                 => $this->pullFlash('flash_error'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $paramId       = (int) $id;
        $scopeChurchId = Auth::activeChurchId();
        $returnChurchId = (int) ($_POST['param_church_id'] ?? 0);
        $redirectUrl    = ($scopeChurchId === null && $returnChurchId > 0)
            ? '/configuraciones?param_church_id=' . $returnChurchId
            : '/configuraciones';

        $repo  = new ParameterRepository();
        $param = $repo->findById($paramId, $scopeChurchId);

        if ($param === null) {
            $_SESSION['flash_error'] = 'Parámetro no encontrado.';
            $this->redirect($redirectUrl);
        }

        if ($scopeChurchId === null && $returnChurchId <= 0 && !empty($param['id_iglesia'])) {
            $redirectUrl = '/configuraciones?param_church_id=' . (int) $param['id_iglesia'];
        }

        $clave = (string) $param['clave'];
        $valor = trim((string) ($_POST['valor'] ?? ''));

        if ($valor === '') {
            $_SESSION['flash_error'] = "El valor del parámetro '{$clave}' no puede estar vacío.";
            $this->redirect($redirectUrl);
        }

        if (str_contains($clave, 'COLOR')) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $valor)) {
                $_SESSION['flash_error'] = "El parámetro '{$clave}' debe ser un color hexadecimal válido (ej: #0f172a).";
                $this->redirect($redirectUrl);
            }
            $valor = strtolower($valor);
        } elseif ($clave === 'MAX_CARACTERES_LINEA') {
            if (!ctype_digit($valor) || (int) $valor < 0 || (int) $valor > 200) {
                $_SESSION['flash_error'] = 'El máximo de caracteres por línea debe ser un número entero entre 0 y 200.';
                $this->redirect($redirectUrl);
            }
        } elseif (in_array($clave, ['HIMNARIO_FONT_SIZE', 'PROYECTOR_FONT_SIZE', 'BIBLIA_FONT_SIZE'], true)) {
            if (!ctype_digit($valor) || (int) $valor < 20 || (int) $valor > 140) {
                $_SESSION['flash_error'] = 'El tamaño base de fuente debe estar entre 20 y 140 px.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'BIBLIA_MAX_LECTURAS') {
            if (!ctype_digit($valor) || (int) $valor < 1 || (int) $valor > 50) {
                $_SESSION['flash_error'] = 'El máximo de lecturas de Biblia consecutivas debe estar entre 1 y 50.';
                $this->redirect($redirectUrl);
            }
        } elseif ($clave === 'PROYECTOR_SALVAPANTALLAS') {
            $valor = basename($valor);
            if (!preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp|svg|gif)$/i', $valor)) {
                $_SESSION['flash_error'] = 'El nombre del salvapantallas debe ser un archivo de imagen válido (ej: salvapantallas.jpg, fondo.png o salvapantallas.svg).';
                $this->redirect($redirectUrl);
            }
        }

        $applyAll = Auth::isSuperAdmin()
            && $scopeChurchId === null
            && (string) ($_POST['apply_all'] ?? '') === '1';

        try {
            if ($applyAll) {
                $updatedCount = $repo->updateValueForAllChurches(
                    $clave,
                    $valor,
                    (int) Auth::id(),
                    isset($param['descripcion']) ? (string) $param['descripcion'] : null
                );
                (new UserRepository())->incrementChanges((int) Auth::id());

                Logger::info('Parámetro actualizado para todas las iglesias', [
                    'clave'                 => $clave,
                    'valor'                 => $valor,
                    'iglesias_actualizadas' => $updatedCount,
                    'admin_id'              => Auth::id(),
                ]);

                $_SESSION['flash_success'] = "Parámetro '{$clave}' actualizado para todas las iglesias ({$updatedCount}).";
            } else {
                $repo->updateValue($paramId, $valor, (int) Auth::id(), $scopeChurchId);
                (new UserRepository())->incrementChanges((int) Auth::id());

                Logger::info('Parámetro actualizado', [
                    'id_parametro' => $paramId,
                    'clave'        => $clave,
                    'valor'        => $valor,
                    'admin_id'     => Auth::id(),
                ]);

                $_SESSION['flash_success'] = "Parámetro '{$clave}' actualizado correctamente.";
            }
        } catch (Throwable $e) {
            Logger::error('Error al actualizar parámetro', [
                'id_parametro' => $paramId,
                'error'        => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = 'No se pudo actualizar el parámetro.';
        }

        $this->redirect($redirectUrl);
    }

    public function importJs(): void
    {
        Auth::requireSuperAdmin();

        $duplicateMode = (string) ($_POST['duplicate_mode'] ?? 'skip');
        $uploadedFile  = $_FILES['js_file'] ?? [];

        try {
            $churchId = Auth::resolveChurchIdForWrite((int) ($_POST['id_iglesia'] ?? 0));
            $service  = new SongImportService();
            $stats    = $service->importFromUploadedFile($uploadedFile, $duplicateMode, (int) Auth::id(), $churchId);

            $parts = [
                $stats['inserted'] . ' ' . ($stats['inserted'] === 1 ? 'insertada' : 'insertadas'),
                $stats['updated'] . ' ' . ($stats['updated'] === 1 ? 'actualizada' : 'actualizadas'),
                $stats['skipped'] . ' ' . ($stats['skipped'] === 1 ? 'omitida' : 'omitidas'),
            ];
            if (!empty($stats['recoded'])) {
                $parts[] = $stats['recoded'] . ' ' . ($stats['recoded'] === 1 ? 'recodificada por conflicto' : 'recodificadas por conflicto');
            }
            if ($stats['authors_created'] > 0) {
                $parts[] = $stats['authors_created'] . ' ' . ($stats['authors_created'] === 1 ? 'autor nuevo' : 'autores nuevos');
            }
            if ($stats['types_created'] > 0) {
                $parts[] = $stats['types_created'] . ' ' . ($stats['types_created'] === 1 ? 'tipo nuevo' : 'tipos nuevos');
            }

            $_SESSION['flash_success'] = 'Importación JS completada: ' . implode(', ', $parts) . '.';
        } catch (RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        } catch (Throwable $e) {
            Logger::error('Error inesperado al importar archivo JS', [
                'admin_id' => Auth::id(),
                'error'    => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = 'Ocurrió un error al importar las canciones. No se guardaron cambios parciales.';
        }

        $this->redirect('/configuraciones');
    }

    public function userChanges(string $id): void
    {
        Auth::requireRole(['Administrador']);

        $userId        = (int) $id;
        $scopeChurchId = Auth::activeChurchId();
        $repo          = new UserRepository();
        $target        = $repo->findById($userId);

        header('Content-Type: application/json; charset=utf-8');

        if ($target === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Usuario no encontrado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!Auth::isSuperAdmin() && ($scopeChurchId === null || !(new UserProfileRepository())->userBelongsToChurch($userId, $scopeChurchId))) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Sin permiso para consultar este usuario.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $changes  = $repo->findChangesByUser($userId, $scopeChurchId);
        $fullName = trim(($target['nombres'] ?? '') . ' ' . ($target['paterno'] ?? '') . ' ' . ($target['materno'] ?? ''));

        echo json_encode([
            'ok'      => true,
            'user'    => [
                'id'      => $userId,
                'usuario' => (string) ($target['usuario'] ?? ''),
                'nombre'  => $fullName !== '' ? $fullName : (string) ($target['usuario'] ?? ''),
            ],
            'total'   => count($changes),
            'changes' => $changes,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
