<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\ParameterRepository;
use App\Services\ProjectorMediaService;
use RuntimeException;
use Throwable;

final class MediaController extends Controller
{
    public function uploadBackground(): void
    {
        $this->requireMediaManagePermission();

        $churchId       = Auth::activeChurchId();
        $personalUserId = $churchId === null ? Auth::personalOwnerId() : null;

        try {
            $item = ProjectorMediaService::upload(
                ProjectorMediaService::CATEGORY_BACKGROUNDS,
                $_FILES['media_file'] ?? [],
                $churchId,
                $personalUserId,
                $this->baseUrl()
            );

            Logger::info('Fondo multimedia subido', [
                'file'       => $item['file'],
                'type'       => $item['type'],
                'id_iglesia' => $churchId,
                'user_id'    => Auth::id(),
            ]);

            $this->json(['ok' => true, 'item' => $item]);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Logger::error('Error subiendo fondo multimedia', ['error' => $e->getMessage()]);
            $this->json(['ok' => false, 'error' => 'No se pudo subir el archivo.'], 500);
        }
    }

    public function deleteBackground(): void
    {
        $this->requireMediaManagePermission();

        $churchId       = Auth::activeChurchId();
        $personalUserId = $churchId === null ? Auth::personalOwnerId() : null;
        $filename       = trim((string) ($_POST['file'] ?? ''));

        try {
            ProjectorMediaService::delete(
                ProjectorMediaService::CATEGORY_BACKGROUNDS,
                $filename,
                $churchId,
                $personalUserId
            );

            Logger::info('Fondo multimedia eliminado', [
                'file'       => basename($filename),
                'id_iglesia' => $churchId,
                'user_id'    => Auth::id(),
            ]);

            $this->json(['ok' => true]);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Logger::error('Error eliminando fondo multimedia', ['error' => $e->getMessage()]);
            $this->json(['ok' => false, 'error' => 'No se pudo eliminar el archivo.'], 500);
        }
    }

    public function uploadScreensaver(): void
    {
        $this->requireMediaManagePermission();

        $churchId       = Auth::activeChurchId();
        $personalUserId = $churchId === null ? Auth::personalOwnerId() : null;

        try {
            $item = ProjectorMediaService::upload(
                ProjectorMediaService::CATEGORY_SCREENSAVERS,
                $_FILES['media_file'] ?? [],
                $churchId,
                $personalUserId,
                $this->baseUrl()
            );

            $persistedInDb = false;
            if ($churchId !== null && $churchId > 0) {
                (new ParameterRepository())->updateValueByKey(
                    'PROYECTOR_SALVAPANTALLAS',
                    $item['value'],
                    (int) Auth::id(),
                    $churchId
                );
                $persistedInDb = true;
            }

            Logger::info('Salvapantallas subido', [
                'value'      => $item['value'],
                'type'       => $item['type'],
                'id_iglesia' => $churchId,
                'user_id'    => Auth::id(),
            ]);

            $this->json([
                'ok'              => true,
                'item'            => $item,
                'persisted_in_db' => $persistedInDb,
            ]);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Logger::error('Error subiendo salvapantallas', ['error' => $e->getMessage()]);
            $this->json(['ok' => false, 'error' => 'No se pudo subir el salvapantallas.'], 500);
        }
    }

    public function selectScreensaver(): void
    {
        $this->requireMediaManagePermission();

        $churchId       = Auth::activeChurchId();
        $personalUserId = $churchId === null ? Auth::personalOwnerId() : null;
        $value          = trim((string) ($_POST['value'] ?? ''));

        if (!ProjectorMediaService::isValidScreensaverValue($value)) {
            $this->json(['ok' => false, 'error' => 'Archivo de salvapantallas no válido.'], 422);
        }

        // Si es un archivo subido, verificar que pertenezca al contexto actual
        if (str_starts_with($value, 'uploads/salvapantallas/')) {
            $expectedPrefix = 'uploads/salvapantallas/' . ProjectorMediaService::resolveScopeKey($churchId, $personalUserId) . '/';
            if (!str_starts_with($value, $expectedPrefix)) {
                $this->json(['ok' => false, 'error' => 'No tienes permiso para usar ese archivo.'], 403);
            }
        }

        $asset = ProjectorMediaService::resolveScreensaverAsset($value, $this->baseUrl());
        if ($asset['url'] === '') {
            $this->json(['ok' => false, 'error' => 'El archivo seleccionado no existe.'], 404);
        }

        $persistedInDb = false;
        if ($churchId !== null && $churchId > 0) {
            (new ParameterRepository())->updateValueByKey(
                'PROYECTOR_SALVAPANTALLAS',
                $asset['value'],
                (int) Auth::id(),
                $churchId
            );
            $persistedInDb = true;
        }

        $this->json([
            'ok'              => true,
            'asset'           => $asset,
            'persisted_in_db' => $persistedInDb,
        ]);
    }

    public function deleteScreensaver(): void
    {
        $this->requireMediaManagePermission();

        $churchId       = Auth::activeChurchId();
        $personalUserId = $churchId === null ? Auth::personalOwnerId() : null;
        $filename       = trim((string) ($_POST['file'] ?? ''));

        try {
            $deletedRelValue = ProjectorMediaService::delete(
                ProjectorMediaService::CATEGORY_SCREENSAVERS,
                $filename,
                $churchId,
                $personalUserId
            );

            $fallbackAsset = null;
            if ($churchId !== null && $churchId > 0) {
                $paramRepo = new ParameterRepository();
                $current   = trim((string) $paramRepo->getValue('PROYECTOR_SALVAPANTALLAS', 'salvapantallas.svg', $churchId));
                if ($current === $deletedRelValue) {
                    $paramRepo->updateValueByKey('PROYECTOR_SALVAPANTALLAS', 'salvapantallas.svg', (int) Auth::id(), $churchId);
                    $fallbackAsset = ProjectorMediaService::resolveScreensaverAsset('salvapantallas.svg', $this->baseUrl());
                }
            }

            Logger::info('Salvapantallas eliminado', [
                'file'       => basename($filename),
                'id_iglesia' => $churchId,
                'user_id'    => Auth::id(),
            ]);

            $this->json([
                'ok'             => true,
                'deleted_value'  => $deletedRelValue,
                'fallback_asset' => $fallbackAsset,
            ]);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Logger::error('Error eliminando salvapantallas', ['error' => $e->getMessage()]);
            $this->json(['ok' => false, 'error' => 'No se pudo eliminar el archivo.'], 500);
        }
    }

    private function requireMediaManagePermission(): void
    {
        if (!Auth::check() || !Auth::hasActiveProfile()) {
            $this->json(['ok' => false, 'error' => 'Sesión expirada. Recarga la página.'], 401);
        }
        if (Auth::isSuperAdmin()) {
            $this->json(['ok' => false, 'error' => 'Usa Configuración para gestionar archivos como super administrador.'], 403);
        }
        if (!Auth::isPersonal() && !Auth::hasRole(['Administrador'])) {
            $this->json(['ok' => false, 'error' => 'Solo administradores o cuentas personales pueden subir o eliminar fondos y salvapantallas.'], 403);
        }
    }

    private function baseUrl(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        return ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
    }
}
