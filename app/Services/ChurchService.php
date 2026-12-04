<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Repositories\ChurchRepository;
use App\Repositories\UserRepository;
use RuntimeException;

final class ChurchService
{
    private ChurchRepository $repo;

    public function __construct()
    {
        $this->repo = new ChurchRepository();
    }

    public function getChurch(): ?array
    {
        return $this->repo->findCurrent();
    }

    /**
     * Crea o actualiza el único registro de la iglesia que controla el sistema.
     */
    public function saveChurch(array $input, int $userId): int
    {
        $data     = $this->validateAndNormalize($input);
        $existing = $this->repo->findCurrent();

        if ($existing !== null) {
            $id = (int) $existing['id'];
            $this->repo->update($id, $data, $userId);
            Logger::info('Datos de la iglesia actualizados', [
                'id_iglesia' => $id,
                'nombre'     => $data['nombre'],
                'admin_id'   => $userId,
            ]);
        } else {
            $id = $this->repo->create($data, $userId);
            Logger::info('Datos de la iglesia registrados', [
                'id_iglesia' => $id,
                'nombre'     => $data['nombre'],
                'admin_id'   => $userId,
            ]);
        }

        (new UserRepository())->incrementChanges($userId);

        return $id;
    }

    /**
     * @return array{nombre:string, direccion:?string, pastor:?string, obs:?string, activo:int}
     */
    private function validateAndNormalize(array $input): array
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

        return [
            'nombre'    => $nombre,
            'direccion' => $direccion !== '' ? $direccion : null,
            'pastor'    => $pastor !== '' ? $pastor : null,
            'obs'       => $obs !== '' ? $obs : null,
            'activo'    => 1,
        ];
    }
}
