<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Repositories\ParameterRepository;
use App\Repositories\UserRepository;
use App\Services\BibleService;
use Throwable;

final class SettingsController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Administrador']);

        $paramRepo    = new ParameterRepository();
        $userRepo     = new UserRepository();
        $bibleService = new BibleService();

        $paramRepo->ensureDefault(
            'PROYECTOR_SALVAPANTALLAS',
            'salvapantallas.svg',
            'Nombre del archivo de imagen en public/assets/img/ para el salvapantallas del proyector externo'
        );

        $this->view('settings/index', [
            'title'      => 'Configuraciones',
            'user'       => Auth::user(),
            'parameters' => $paramRepo->findAll(),
            'users'      => $userRepo->findAll(),
            'bibles'     => $bibleService->listBibles(),
            'success'    => $this->pullFlash('flash_success'),
            'error'      => $this->pullFlash('flash_error'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole(['Administrador']);
        $paramId = (int) $id;

        $repo  = new ParameterRepository();
        $param = $repo->findById($paramId);

        if ($param === null) {
            $_SESSION['flash_error'] = 'Parámetro no encontrado.';
            $this->redirect('/configuraciones');
        }

        $clave = (string) $param['clave'];
        $valor = trim((string) ($_POST['valor'] ?? ''));

        if ($valor === '') {
            $_SESSION['flash_error'] = "El valor del parámetro '{$clave}' no puede estar vacío.";
            $this->redirect('/configuraciones');
        }

        // Validaciones específicas según tipo de parámetro
        if (str_contains($clave, 'COLOR')) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $valor)) {
                $_SESSION['flash_error'] = "El parámetro '{$clave}' debe ser un color hexadecimal válido (ej: #0f172a).";
                $this->redirect('/configuraciones');
            }
            $valor = strtolower($valor);
        } elseif ($clave === 'MAX_CARACTERES_LINEA') {
            if (!ctype_digit($valor) || (int) $valor < 0 || (int) $valor > 200) {
                $_SESSION['flash_error'] = 'El máximo de caracteres por línea debe ser un número entero entre 0 y 200.';
                $this->redirect('/configuraciones');
            }
        } elseif ($clave === 'PROYECTOR_FONT_SIZE' || $clave === 'BIBLIA_FONT_SIZE') {
            if (!ctype_digit($valor) || (int) $valor < 20 || (int) $valor > 140) {
                $_SESSION['flash_error'] = 'El tamaño base de fuente debe estar entre 20 y 140 px.';
                $this->redirect('/configuraciones');
            }
        } elseif ($clave === 'PROYECTOR_SALVAPANTALLAS') {
            $valor = basename($valor);
            if (!preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp|svg|gif)$/i', $valor)) {
                $_SESSION['flash_error'] = 'El nombre del salvapantallas debe ser un archivo de imagen válido (ej: salvapantallas.jpg, fondo.png o salvapantallas.svg).';
                $this->redirect('/configuraciones');
            }
        }

        try {
            $repo->updateValue($paramId, $valor, Auth::id());
            (new UserRepository())->incrementChanges(Auth::id());

            Logger::info('Parámetro actualizado', [
                'id_parametro' => $paramId,
                'clave'        => $clave,
                'valor'        => $valor,
                'admin_id'     => Auth::id(),
            ]);

            $_SESSION['flash_success'] = "Parámetro '{$clave}' actualizado correctamente.";
        } catch (Throwable $e) {
            Logger::error('Error al actualizar parámetro', [
                'id_parametro' => $paramId,
                'error'        => $e->getMessage(),
            ]);
            $_SESSION['flash_error'] = 'No se pudo actualizar el parámetro.';
        }

        $this->redirect('/configuraciones');
    }

    private function pullFlash(string $key): ?string
    {
        $msg = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $msg;
    }
}
