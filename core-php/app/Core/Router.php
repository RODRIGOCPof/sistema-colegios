<?php

declare(strict_types=1);

namespace App\Core;

/** Enrutador mínimo basado en ?r=... (suficiente para el front controller). */
final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $route, callable $handler): void
    {
        $this->routes['GET'][$this->normalize($route)] = $handler;
    }

    public function post(string $route, callable $handler): void
    {
        $this->routes['POST'][$this->normalize($route)] = $handler;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $route = $this->normalize($_GET['r'] ?? '');

        if ($route === '') {
            $route = 'dashboard';
        }

        $handler = $this->routes[$method][$route] ?? null;

        if ($handler === null) {
            abort(404, 'Ruta no encontrada');
        }

        try {
            $handler();
        } catch (\Throwable $e) {
            $this->renderError($e);
        }
    }

    private function normalize(string $route): string
    {
        $route = strtolower(trim($route, '/'));
        return preg_replace('/[^a-z0-9_\/-]/', '', $route) ?? '';
    }

    private function renderError(\Throwable $e): void
    {
        http_response_code(500);
        $error = $e;
        require BASE_PATH . '/app/Views/layouts/error.php';
    }
}
