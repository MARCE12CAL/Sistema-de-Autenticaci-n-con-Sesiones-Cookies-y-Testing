<?php
/**
 * Servicio de Autenticación
 * Maneja la lógica de autenticación de usuarios
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\Session;
use App\Models\RememberToken;
use App\Models\LoginAttempt;

class AuthService
{
    private User $userModel;
    private Session $sessionModel;
    private RememberToken $rememberTokenModel;
    private LoginAttempt $loginAttemptModel;
    private SessionService $sessionService;
    private CookieService $cookieService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->sessionModel = new Session();
        $this->rememberTokenModel = new RememberToken();
        $this->loginAttemptModel = new LoginAttempt();
        $this->sessionService = new SessionService();
        $this->cookieService = new CookieService();
    }

    /**
     * Registra un nuevo usuario
     */
    public function register(array $data): array
    {
        // Verificar si el email ya existe
        if ($this->userModel->emailExists($data['email'])) {
            return [
                'success' => false,
                'message' => 'El correo electrónico ya está registrado'
            ];
        }

        // Verificar si el username ya existe
        if ($this->userModel->usernameExists($data['username'])) {
            return [
                'success' => false,
                'message' => 'El nombre de usuario ya está en uso'
            ];
        }

        // Crear el usuario
        $userId = $this->userModel->createUser([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'full_name' => $data['full_name'] ?? $data['username'],
            'role' => 'user'
        ]);

        if (!$userId) {
            return [
                'success' => false,
                'message' => 'Error al crear el usuario'
            ];
        }

        return [
            'success' => true,
            'message' => 'Usuario registrado exitosamente',
            'user_id' => $userId
        ];
    }

    /**
     * Inicia sesión de un usuario
     */
    public function login(string $identifier, string $password, bool $remember = false): array
    {
        // Verificar bloqueo por intentos fallidos
        if ($this->loginAttemptModel->isIpBlocked()) {
            $remaining = $this->loginAttemptModel->getRemainingLockoutTime();
            $minutes = ceil($remaining / 60);
            
            return [
                'success' => false,
                'message' => "Demasiados intentos fallidos. Intente nuevamente en {$minutes} minutos",
                'locked' => true
            ];
        }

        // Buscar usuario
        $user = $this->userModel->findByEmailOrUsername($identifier);

        if (!$user) {
            $this->loginAttemptModel->recordAttempt($identifier, false);
            return [
                'success' => false,
                'message' => 'Credenciales inválidas'
            ];
        }

        // Verificar si el usuario está activo
        if (!$user['is_active']) {
            return [
                'success' => false,
                'message' => 'Tu cuenta ha sido desactivada'
            ];
        }

        // Verificar contraseña
        if (!$this->userModel->verifyPassword($user, $password)) {
            $this->loginAttemptModel->recordAttempt($identifier, false);
            return [
                'success' => false,
                'message' => 'Credenciales inválidas'
            ];
        }

        // Login exitoso - registrar intento y limpiar intentos fallidos
        $this->loginAttemptModel->recordAttempt($identifier, true);
        $this->loginAttemptModel->clearAttemptsForIp();

        // Crear sesión
        $sessionToken = $this->sessionService->createUserSession($user);

        // Crear token de sesión en BD
        $this->sessionModel->createSession(
            $user['id'],
            $sessionToken,
            SESSION_LIFETIME
        );

        // Si "Recordarme" está activo, crear cookie persistente
        if ($remember) {
            $this->setRememberCookie($user['id']);
        }

        return [
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'user' => $this->userModel->hideFields($user)
        ];
    }

    /**
     * Cierra la sesión del usuario
     */
    public function logout(): bool
    {
        $sessionToken = $this->sessionService->get('session_token');
        
        if ($sessionToken) {
            // Invalidar sesión en BD
            $this->sessionModel->invalidateByToken($sessionToken);
        }

        // Eliminar cookie "Recordarme"
        $rememberToken = $this->cookieService->get(COOKIE_REMEMBER_NAME);
        if ($rememberToken) {
            $parts = explode(':', $rememberToken);
            if (count($parts) === 2) {
                $this->rememberTokenModel->deleteBySelector($parts[0]);
            }
            $this->cookieService->delete(COOKIE_REMEMBER_NAME);
        }

        // Destruir sesión PHP
        $this->sessionService->destroy();

        return true;
    }

    /**
     * Verifica si hay una sesión autenticada
     */
    public function check(): bool
    {
        if ($this->sessionService->isAuthenticated()) {
            return true;
        }

        // Intentar autenticación por cookie "Recordarme"
        return $this->attemptRememberLogin();
    }

    /**
     * Obtiene el usuario autenticado actual
     */
    public function user(): ?array
    {
        if (!$this->check()) {
            return null;
        }

        $userId = $this->sessionService->getUserId();
        
        if (!$userId) {
            return null;
        }

        return $this->userModel->getPublicProfile($userId);
    }

    /**
     * Obtiene el ID del usuario autenticado
     */
    public function id(): ?int
    {
        return $this->sessionService->getUserId();
    }

    /**
     * Verifica si el usuario es administrador
     */
    public function isAdmin(): bool
    {
        $user = $this->user();
        return $user && $user['role'] === 'admin';
    }

    /**
     * Intenta login automático con cookie "Recordarme"
     */
    private function attemptRememberLogin(): bool
    {
        $rememberToken = $this->cookieService->get(COOKIE_REMEMBER_NAME);
        
        if (!$rememberToken) {
            return false;
        }

        $userId = $this->rememberTokenModel->validateToken($rememberToken);
        
        if (!$userId) {
            $this->cookieService->delete(COOKIE_REMEMBER_NAME);
            return false;
        }

        $user = $this->userModel->find($userId);
        
        if (!$user || !$user['is_active']) {
            $this->cookieService->delete(COOKIE_REMEMBER_NAME);
            return false;
        }

        // Crear nueva sesión
        $sessionToken = $this->sessionService->createUserSession($user);
        
        $this->sessionModel->createSession(
            $user['id'],
            $sessionToken,
            SESSION_LIFETIME
        );

        // Rotar el token "Recordarme" por seguridad
        $newToken = $this->rememberTokenModel->rotateToken($userId, $rememberToken);
        
        if ($newToken) {
            $this->cookieService->set(
                COOKIE_REMEMBER_NAME,
                $newToken['token'],
                $newToken['expires']
            );
        }

        return true;
    }

    /**
     * Establece la cookie "Recordarme"
     */
    private function setRememberCookie(int $userId): void
    {
        $tokenData = $this->rememberTokenModel->createToken($userId);
        
        $this->cookieService->set(
            COOKIE_REMEMBER_NAME,
            $tokenData['token'],
            $tokenData['expires']
        );
    }

    /**
     * Cambia la contraseña del usuario
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        $user = $this->userModel->find($userId);
        
        if (!$user) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }

        if (!$this->userModel->verifyPassword($user, $currentPassword)) {
            return [
                'success' => false,
                'message' => 'La contraseña actual es incorrecta'
            ];
        }

        $updated = $this->userModel->updatePassword($userId, $newPassword);
        
        if (!$updated) {
            return [
                'success' => false,
                'message' => 'Error al actualizar la contraseña'
            ];
        }

        // Invalidar todas las otras sesiones
        $currentToken = $this->sessionService->get('session_token');
        if ($currentToken) {
            $this->sessionModel->invalidateOtherSessions($userId, $currentToken);
        }

        // Eliminar todos los tokens "Recordarme"
        $this->rememberTokenModel->deleteAllUserTokens($userId);

        return [
            'success' => true,
            'message' => 'Contraseña actualizada exitosamente'
        ];
    }

    /**
     * Cierra todas las otras sesiones del usuario
     */
    public function logoutOtherSessions(): int
    {
        $userId = $this->id();
        $currentToken = $this->sessionService->get('session_token');
        
        if (!$userId || !$currentToken) {
            return 0;
        }

        return $this->sessionModel->invalidateOtherSessions($userId, $currentToken);
    }
}
