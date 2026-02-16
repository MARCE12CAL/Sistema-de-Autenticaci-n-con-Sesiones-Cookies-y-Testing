<?php
/**
 * Clase Router
 * Maneja el enrutamiento de la aplicación
 */

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];
    private array $namedRoutes = [];

    /**
     * Registra una ruta GET
     */
    public function get(string $path, callable|array $handler, ?string $name = null): self
    {
        return $this->addRoute('GET', $path, $handler, $name);
    }

    /**
     * Registra una ruta POST
     */
    public function post(string $path, callable|array $handler, ?string $name = null): self
    {
        return $this->addRoute('POST', $path, $handler, $name);
    }

    /**
     * Registra una ruta
     */
    private function addRoute(string $method, string $path, callable|array $handler, ?string $name = null): self
    {
        $this->routes[$method][$path] = $handler;
        
        if ($name) {
            $this->namedRoutes[$name] = $path;
        }

        return $this;
    }

    /**
     * Despacha la ruta actual
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = $this->parseUri();

        // Buscar coincidencia exacta
        if (isset($this->routes[$method][$uri])) {
            $this->executeHandler($this->routes[$method][$uri]);
            return;
        }

        // Buscar coincidencia con parámetros
        foreach ($this->routes[$method] ?? [] as $route => $handler) {
            $pattern = $this->convertToRegex($route);
            
            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                $this->executeHandler($handler, $matches);
                return;
            }
        }

        // Ruta no encontrada
        $this->notFound();
    }

    /**
     * Parsea la URI actual
     */
    private function parseUri(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        return rtrim($uri, '/') ?: '/';
    }

    /**
     * Convierte una ruta a expresión regular
     */
    private function convertToRegex(string $route): string
    {
        $route = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $route);
        return '#^' . $route . '$#';
    }

    /**
     * Ejecuta el controlador
     */
    private function executeHandler(callable|array $handler, array $params = []): void
    {
        // Si es una closure o función callable
        if (is_callable($handler) && !is_array($handler)) {
            call_user_func_array($handler, $params);
            return;
        }

        // Si es un array [Controlador, método]
        [$controllerClass, $method] = $handler;

        if (!class_exists($controllerClass)) {
            throw new \RuntimeException("Controlador no encontrado: {$controllerClass}");
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $method)) {
            throw new \RuntimeException("Método no encontrado: {$method}");
        }

        call_user_func_array([$controller, $method], $params);
    }

    /**
     * Respuesta 404
     */
    private function notFound(): void
    {
        http_response_code(404);
        echo '<!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>404 - Página no encontrada</title>
            <link rel="stylesheet" href="/css/styles.css">
        </head>
        <body style="display: flex; justify-content: center; align-items: center; min-height: 100vh;">
            <div style="text-align: center;">
                <h1 style="font-size: 4rem; color: #6b7280;">404</h1>
                <p style="font-size: 1.5rem; color: #9ca3af;">Página no encontrada</p>
                <a href="/" class="btn btn-primary" style="margin-top: 1rem;">Volver al inicio</a>
            </div>
        </body>
        </html>';
    }

    /**
     * Obtiene la URL de una ruta nombrada
     */
    public function route(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \RuntimeException("Ruta no encontrada: {$name}");
        }

        $path = $this->namedRoutes[$name];

        foreach ($params as $key => $value) {
            $path = str_replace("{{$key}}", (string) $value, $path);
        }

        return $path;
    }
}
