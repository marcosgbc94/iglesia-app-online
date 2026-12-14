<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Router
{
    /** @var array<string, array<int, array{pattern: string, handler: string}>> */
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    public function get(string $uri, string $handler): void
    {
        $this->addRoute('GET', $uri, $handler);
    }

    public function post(string $uri, string $handler): void
    {
        $this->addRoute('POST', $uri, $handler);
    }

    private function addRoute(string $method, string $uri, string $handler): void
    {
        $uri = '/' . trim($uri, '/');

        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $uri);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[$method][] = [
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $uri    = '/' . trim($uri, '/');

        $routesForMethod = $this->routes[$method] ?? [];

        foreach ($routesForMethod as $route) {
            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = array_filter(
                    $matches,
                    static fn($key): bool => is_string($key),
                    ARRAY_FILTER_USE_KEY
                );

                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        $this->handleNotFound($method, $uri);
    }

    private function invokeHandler(string $handler, array $params): void
    {
        [$controllerName, $action] = explode('@', $handler);
        $controllerClass = 'App\\Controllers\\' . $controllerName;

        if (!class_exists($controllerClass)) {
            Logger::error("Controlador no encontrado: {$controllerClass}");
            $this->handleServerError();
            return;
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $action)) {
            Logger::error("Método no encontrado: {$controllerClass}::{$action}");
            $this->handleServerError();
            return;
        }

        try {
            $controller->$action(...array_values($params));
        } catch (Throwable $e) {
            Logger::error('Excepción no controlada en ejecución de ruta', [
                'handler' => $handler,
                'mensaje' => $e->getMessage(),
                'archivo' => $e->getFile() . ':' . $e->getLine(),
            ]);
            $this->handleServerError();
        }
    }

    private function handleNotFound(string $method, string $uri): void
    {
        http_response_code(404);

        if (str_starts_with($uri, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Ruta no encontrada'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $view404 = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/app/Views/errors/404.php';
        if (is_file($view404)) {
            require $view404;
            return;
        }

        echo '404 - Página no encontrada.';
    }

    private function handleServerError(): void
    {
        http_response_code(500);

        $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (str_contains($reqPath, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Error interno del servidor.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $view500 = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/app/Views/errors/500.php';
        if (is_file($view500)) {
            require $view500;
            return;
        }

        echo '500 - Error interno del servidor. Revisa el registro de actividad.';
    }
}
