<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Logger;
use App\Repositories\ChurchRepository;
use App\Repositories\ParameterRepository;
use App\Repositories\UserRepository;
use RuntimeException;

final class ChurchService
{
    private ChurchRepository $repo;

    public function __construct()
    {
        $this->repo = new ChurchRepository();
    }

    public function listAll(): array
    {
        return $this->repo->findAll();
    }

    public function listActive(): array
    {
        return $this->repo->findAllActive();
    }

    public function getChurch(?int $churchId = null): ?array
    {
        $targetId = $churchId ?? Auth::activeChurchId();
        return $this->repo->findCurrent($targetId);
    }

    /**
     * Crea una iglesia nueva (solo Super Admin) o actualiza una iglesia existente.
     */
    public function saveChurch(array $input, int $userId, ?int $churchId = null): int
    {
        $isSuperAdmin = Auth::isSuperAdmin();
        $data = $this->validateAndNormalize($input, $isSuperAdmin);

        if (!$isSuperAdmin) {
            $ownChurchId = Auth::activeChurchId();
            if ($ownChurchId === null || $ownChurchId <= 0) {
                throw new RuntimeException('No tienes una iglesia asignada para editar.');
            }
            $ownChurch = $this->repo->findById($ownChurchId);
            if ($ownChurch !== null && (int) ($ownChurch['es_sistema'] ?? 0) === 1) {
                throw new RuntimeException('Solo el Super Administrador puede modificar el espacio general "Sin iglesia".');
            }
            $data['activo'] = 1; // Un administrador de iglesia no puede desactivar su propia iglesia
            $this->repo->update($ownChurchId, $data, $userId);
            if (isset($_SESSION['user']['id_iglesia']) && (int) $_SESSION['user']['id_iglesia'] === $ownChurchId) {
                $_SESSION['user']['iglesia_nombre'] = $data['nombre'];
            }
            Logger::info('Datos de la iglesia actualizados', [
                'id_iglesia' => $ownChurchId,
                'nombre'     => $data['nombre'],
                'admin_id'   => $userId,
            ]);
            (new UserRepository())->incrementChanges($userId);
            return $ownChurchId;
        }

        // Super Administrador: crear o actualizar cualquier iglesia
        $targetId = ($churchId !== null && $churchId > 0) ? $churchId : (int) ($input['id'] ?? 0);

        if ($targetId > 0) {
            $existing = $this->repo->findById($targetId);
            if ($existing === null) {
                throw new RuntimeException('La iglesia indicada no existe.');
            }
            if ((int) ($existing['es_sistema'] ?? 0) === 1) {
                // La iglesia especial del sistema siempre debe permanecer activa
                $data['activo'] = 1;
            } elseif ((int) $data['activo'] === 0 && (int) $existing['activo'] === 1 && $this->repo->countActive() <= 1) {
                throw new RuntimeException('No puedes desactivar la única iglesia activa del sistema.');
            }
            $this->repo->update($targetId, $data, $userId);
            if (Auth::activeChurchId() === $targetId) {
                Auth::setSuperChurchFilter($targetId, $data['nombre']);
            }
            Logger::info('Iglesia actualizada por Super Admin', [
                'id_iglesia' => $targetId,
                'nombre'     => $data['nombre'],
                'admin_id'   => $userId,
            ]);
            (new UserRepository())->incrementChanges($userId);
            return $targetId;
        }

        $newId = $this->repo->create($data, $userId);
        (new ParameterRepository())->ensureDefaultsForChurch($newId);

        Logger::info('Nueva iglesia registrada', [
            'id_iglesia' => $newId,
            'nombre'     => $data['nombre'],
            'admin_id'   => $userId,
        ]);

        (new UserRepository())->incrementChanges($userId);

        return $newId;
    }

    public function deleteChurch(int $id, int $userId): void
    {
        if (!Auth::isSuperAdmin()) {
            throw new RuntimeException('Solo el Super Administrador puede eliminar iglesias.');
        }

        $existing = $this->repo->findById($id);
        if ($existing === null) {
            throw new RuntimeException('La iglesia indicada no existe.');
        }

        if ((int) ($existing['es_sistema'] ?? 0) === 1) {
            throw new RuntimeException('La iglesia especial "Sin iglesia" es del sistema y no se puede eliminar.');
        }

        if ((int) $existing['activo'] === 1 && $this->repo->countActive() <= 1) {
            throw new RuntimeException('No puedes eliminar la única iglesia activa del sistema.');
        }

        $this->repo->softDelete($id, $userId);
        if (Auth::activeChurchId() === $id) {
            Auth::setSuperChurchFilter(null);
        }

        Logger::info('Iglesia eliminada lógicamente', [
            'id_iglesia' => $id,
            'nombre'     => $existing['nombre'],
            'admin_id'   => $userId,
        ]);

        (new UserRepository())->incrementChanges($userId);
    }

    /**
     * @return array{nombre:string, direccion:?string, pastor:?string, obs:?string, activo:int}
     */
    private function validateAndNormalize(array $input, bool $allowToggleActive): array
    {
        $nombre    = trim((string) ($input['nombre'] ?? ''));
        $direccion = trim((string) ($input['direccion'] ?? ''));
        $pastor    = trim((string) ($input['pastor'] ?? ''));
        $obs       = trim((string) ($input['obs'] ?? ''));

        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 160) {
            throw new RuntimeException('El nombre de la iglesia es obligatorio (máximo 160 caracteres).');
        }

        if (mb_strlen($direccion, 'UTF-8') > 200) {
            throw new RuntimeException('La dirección no puede superar los 200 caracteres.');
        }

        if (mb_strlen($pastor, 'UTF-8') > 160) {
            throw new RuntimeException('El campo de pastores / persona a cargo no puede superar los 160 caracteres.');
        }

        if (mb_strlen($obs, 'UTF-8') > 200) {
            throw new RuntimeException('Las observaciones no pueden superar los 200 caracteres.');
        }

        $activo = 1;
        if ($allowToggleActive) {
            $activo = (isset($input['activo']) && ((string) $input['activo'] === '1' || (string) $input['activo'] === 'on')) ? 1 : 0;
        }

        return [
            'nombre'    => $nombre,
            'direccion' => $direccion !== '' ? $direccion : null,
            'pastor'    => $pastor !== '' ? $pastor : null,
            'obs'       => $obs !== '' ? $obs : null,
            'activo'    => $activo,
        ];
    }
}
