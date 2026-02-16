<?php
/**
 * Middleware de Autenticación
 * Verifica el estado de autenticación antes de acceder a rutas protegidas
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AuthService;
use App\Services\SessionService;

class AuthMiddleware
{
    private AuthService $auth;
    private SessionService $session;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->session = new SessionService();
    }

    /**
     * Verifica si el usuario está autenticado
     */
    public function handle(callable $next, bool $requireAuth = true, bool $requireAdmin = false): void
    {
        $isAuthenticated = $this->auth->check();

        // Rutas que requieren autenticación
        if ($requireAuth && !$isAuthenticated) {
            $this->redirectToLogin();
        }

        // Rutas que requieren rol de administrador
        if ($requireAdmin && !$this->auth->isAdmin()) {
            $this->abort(403, 'Acceso denegado');
        }

        // Continuar con la siguiente función
        $next();
    }

    /**
     * Verifica que el usuario NO esté autenticado (para login/registro)
     */
    public function guest(callable $next): void
    {
        if ($this->auth->check()) {
            $this->redirectToProfile();
        }

        $next();
    }

    /**
     * Verifica el token CSRF
     */
    public function verifyCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        
        if (empty($token)) {
            return false;
        }

        return $this->session->validateCsrfToken($token);
    }

    /**
     * Verifica rate limiting
     */
    public function rateLimit(int $maxAttempts = 60, int $decayMinutes = 1): bool
    {
        $key = 'rate_limit_' . $this->getClientIp();
        $attempts = $this->session->get($key, ['count' => 0, 'first_attempt' => time()]);

        // Resetear si ha pasado el tiempo de decaimiento
        if (time() - $attempts['first_attempt'] > ($decayMinutes * 60)) {
            $attempts = ['count' => 0, 'first_attempt' => time()];
        }

        $attempts['count']++;
        $this->session->set($key, $attempts);

        return $attempts['count'] <= $maxAttempts;
    }

    /**
     * Redirige al login
     */
    private function redirectToLogin(): void
    {
        $this->session->flash('error', 'Debes iniciar sesión para acceder a esta página', 'danger');
        header('Location: /login');
        exit;
    }

    /**
     * Redirige al perfil
     */
    private function redirectToProfile(): void
    {
        header('Location: /profile');
        exit;
    }

    /**
     * Aborta con código de error
     */
    private function abort(int $code, string $message): void
    {
        http_response_code($code);
        echo $message;
        exit;
    }

    /**
     * Obtiene la IP del cliente
     */
    private function getClientIp(): string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
