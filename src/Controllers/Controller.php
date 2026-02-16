<?php
/**
 * Clase Controller Base
 * Proporciona funcionalidad común para todos los controladores
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SessionService;
use App\Services\AuthService;

abstract class Controller
{
    protected SessionService $session;
    protected AuthService $auth;

    public function __construct()
    {
        $this->session = new SessionService();
        $this->auth = new AuthService();
    }

    /**
     * Renderiza una vista
     */
    protected function view(string $view, array $data = []): void
    {
        // Extraer datos para la vista
        extract($data);

        // Agregar datos comunes
        $csrfToken = $this->session->getCsrfToken();
        $currentUser = $this->auth->user();
        $isAuthenticated = $this->auth->check();
        $flashes = $this->session->getAllFlashes();

        // Construir ruta del archivo
        $viewPath = VIEWS_PATH . '/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista no encontrada: {$view}");
        }

        // Capturar el contenido de la vista
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        // Renderizar con layout
        $layoutPath = VIEWS_PATH . '/layouts/main.php';
        
        if (file_exists($layoutPath)) {
            require $layoutPath;
        } else {
            echo $content;
        }
    }

    /**
     * Renderiza una vista parcial (sin layout)
     */
    protected function partial(string $view, array $data = []): string
    {
        extract($data);
        
        $viewPath = VIEWS_PATH . '/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewPath)) {
            return '';
        }

        ob_start();
        require $viewPath;
        return ob_get_clean();
    }

    /**
     * Redirige a una URL
     */
    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    /**
     * Responde con JSON
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Obtiene datos del request
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Obtiene todos los datos del request
     */
    protected function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    /**
     * Verifica si es una solicitud POST
     */
    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /**
     * Verifica si es una solicitud AJAX
     */
    protected function isAjax(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) 
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Valida el token CSRF
     */
    protected function validateCsrf(): bool
    {
        $token = $this->input('csrf_token') ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return $this->session->validateCsrfToken($token);
    }

    /**
     * Aborta con un código de error
     */
    protected function abort(int $code, string $message = ''): void
    {
        http_response_code($code);
        
        $messages = [
            403 => 'Acceso denegado',
            404 => 'Página no encontrada',
            500 => 'Error interno del servidor'
        ];

        $defaultMessage = $messages[$code] ?? 'Error';
        
        if ($this->isAjax()) {
            $this->json(['error' => $message ?: $defaultMessage], $code);
        }

        echo $message ?: $defaultMessage;
        exit;
    }

    /**
     * Almacena un mensaje flash
     */
    protected function flash(string $key, string $message, string $type = 'info'): void
    {
        $this->session->flash($key, $message, $type);
    }

    /**
     * Valida que el usuario esté autenticado
     */
    protected function requireAuth(): void
    {
        if (!$this->auth->check()) {
            $this->flash('error', 'Debes iniciar sesión para acceder a esta página', 'danger');
            $this->redirect('/login');
        }
    }

    /**
     * Valida que el usuario sea administrador
     */
    protected function requireAdmin(): void
    {
        $this->requireAuth();
        
        if (!$this->auth->isAdmin()) {
            $this->abort(403, 'No tienes permisos para acceder a esta sección');
        }
    }

    /**
     * Redirige si ya está autenticado
     */
    protected function redirectIfAuthenticated(): void
    {
        if ($this->auth->check()) {
            $this->redirect('/profile');
        }
    }
}
