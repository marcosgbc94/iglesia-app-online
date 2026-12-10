<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

abstract class Controller
{
    /**
     * Renderiza una vista dentro de app/Views/
     * Ejemplo: $this->view('auth/login', ['error' => 'Credenciales inválidas']);
     */
    protected function view(string $viewPath, array $data = []): void
    {
        $baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $fullPath = $baseDir . '/app/Views/' . ltrim($viewPath, '/') . '.php';

        if (!file_exists($fullPath)) {
            throw new RuntimeException("Vista no encontrada: {$viewPath}");
        }

        extract($data, EXTR_SKIP);

        require $fullPath;
    }

    /**
     * Redirige a otra ruta interna de la aplicación
     */
    protected function redirect(string $path): void
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $baseUrl = ($scriptDir !== '/') ? rtrim($scriptDir, '/') : '';

        header('Location: ' . $baseUrl . '/' . ltrim($path, '/'));
        exit;
    }

    /**
     * Envía una respuesta JSON limpia y finaliza la ejecución
     */
    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
