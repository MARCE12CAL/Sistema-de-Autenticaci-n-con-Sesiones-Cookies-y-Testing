<?php
/**
 * Servicio de Sesiones
 * Maneja las sesiones PHP de forma segura
 */

declare(strict_types=1);

namespace App\Services;

class SessionService
{
    private bool $started = false;

    public function __construct()
    {
        $this->start();
    }

    /**
     * Inicia la sesión con configuraciones seguras
     */
    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        // Configurar opciones de sesión seguras
        $options = [
            'name' => SESSION_NAME,
            'cookie_lifetime' => 0, // Sesión de navegador
            'cookie_path' => COOKIE_PATH,
            'cookie_secure' => SESSION_SECURE,
            'cookie_httponly' => SESSION_HTTPONLY,
            'cookie_samesite' => SESSION_SAMESITE,
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'use_trans_sid' => false,
            'gc_maxlifetime' => SESSION_LIFETIME,
        ];

        foreach ($options as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            ini_set("session.{$key}", (string) $value);
        }

        session_start();
        $this->started = true;

        // Regenerar ID de sesión periódicamente
        $this->regenerateIfNeeded();
    }

    /**
     * Regenera el ID de sesión si es necesario
     */
    private function regenerateIfNeeded(): void
    {
        $lastRegeneration = $_SESSION['_last_regeneration'] ?? 0;
        $regenerationInterval = 300; // 5 minutos

        if (time() - $lastRegeneration > $regenerationInterval) {
            $this->regenerate();
        }
    }

    /**
     * Regenera el ID de sesión
     */
    public function regenerate(bool $deleteOldSession = true): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $result = session_regenerate_id($deleteOldSession);
        $_SESSION['_last_regeneration'] = time();

        return $result;
    }

    /**
     * Establece un valor en la sesión
     */
    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Obtiene un valor de la sesión
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Verifica si existe una clave en la sesión
     */
    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Elimina un valor de la sesión
     */
    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Obtiene todos los datos de la sesión
     */
    public function all(): array
    {
        return $_SESSION ?? [];
    }

    /**
     * Limpia todos los datos de la sesión
     */
    public function clear(): void
    {
        $_SESSION = [];
    }

    /**
     * Destruye la sesión completamente
     */
    public function destroy(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        // Limpiar variables de sesión
        $_SESSION = [];

        // Eliminar cookie de sesión
        if (isset($_COOKIE[SESSION_NAME])) {
            setcookie(
                SESSION_NAME,
                '',
                [
                    'expires' => time() - 3600,
                    'path' => COOKIE_PATH,
                    'secure' => SESSION_SECURE,
                    'httponly' => SESSION_HTTPONLY,
                    'samesite' => SESSION_SAMESITE
                ]
            );
        }

        // Destruir sesión
        session_destroy();
        $this->started = false;

        return true;
    }

    /**
     * Crea una sesión de usuario autenticado
     */
    public function createUserSession(array $user): string
    {
        // Regenerar ID de sesión por seguridad
        $this->regenerate();

        // Generar token único de sesión
        $sessionToken = bin2hex(random_bytes(32));

        // Almacenar datos del usuario en sesión
        $this->set('user_id', $user['id']);
        $this->set('username', $user['username']);
        $this->set('email', $user['email']);
        $this->set('full_name', $user['full_name']);
        $this->set('role', $user['role']);
        $this->set('session_token', $sessionToken);
        $this->set('login_time', time());
        $this->set('last_activity', time());
        $this->set('is_authenticated', true);

        return $sessionToken;
    }

    /**
     * Verifica si el usuario está autenticado
     */
    public function isAuthenticated(): bool
    {
        if (!$this->get('is_authenticated', false)) {
            return false;
        }

        // Verificar tiempo de inactividad
        $lastActivity = $this->get('last_activity', 0);
        if (time() - $lastActivity > SESSION_LIFETIME) {
            $this->destroy();
            return false;
        }

        // Actualizar última actividad
        $this->set('last_activity', time());

        return true;
    }

    /**
     * Obtiene el ID del usuario actual
     */
    public function getUserId(): ?int
    {
        $userId = $this->get('user_id');
        return $userId ? (int) $userId : null;
    }

    /**
     * Obtiene el rol del usuario actual
     */
    public function getUserRole(): ?string
    {
        return $this->get('role');
    }

    /**
     * Genera y almacena un token CSRF
     */
    public function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->set(CSRF_TOKEN_NAME, $token);
        $this->set(CSRF_TOKEN_NAME . '_time', time());
        
        return $token;
    }

    /**
     * Obtiene el token CSRF actual o genera uno nuevo
     */
    public function getCsrfToken(): string
    {
        $token = $this->get(CSRF_TOKEN_NAME);
        $tokenTime = $this->get(CSRF_TOKEN_NAME . '_time', 0);
        
        // Regenerar si el token tiene más de 30 minutos
        if (!$token || (time() - $tokenTime > 1800)) {
            return $this->generateCsrfToken();
        }

        return $token;
    }

    /**
     * Valida el token CSRF
     */
    public function validateCsrfToken(string $token): bool
    {
        $storedToken = $this->get(CSRF_TOKEN_NAME);
        
        if (!$storedToken) {
            return false;
        }

        return hash_equals($storedToken, $token);
    }

    /**
     * Almacena un mensaje flash
     */
    public function flash(string $key, string $message, string $type = 'info'): void
    {
        $flashes = $this->get('_flash', []);
        $flashes[$key] = [
            'message' => $message,
            'type' => $type
        ];
        $this->set('_flash', $flashes);
    }

    /**
     * Obtiene y elimina un mensaje flash
     */
    public function getFlash(string $key): ?array
    {
        $flashes = $this->get('_flash', []);
        
        if (!isset($flashes[$key])) {
            return null;
        }

        $flash = $flashes[$key];
        unset($flashes[$key]);
        $this->set('_flash', $flashes);

        return $flash;
    }

    /**
     * Obtiene todos los mensajes flash
     */
    public function getAllFlashes(): array
    {
        $flashes = $this->get('_flash', []);
        $this->remove('_flash');
        return $flashes;
    }
}
