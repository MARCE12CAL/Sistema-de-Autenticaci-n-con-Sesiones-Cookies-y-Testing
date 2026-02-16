<?php
/**
 * Punto de Entrada Principal
 * Sistema de Autenticación con Sesiones y Cookies
 * 
 * PHP 8.0+
 */

declare(strict_types=1);

// Cargar configuración
require_once __DIR__ . '/../config/config.php';

// Usar los controladores
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Controllers\SessionController;

// Crear instancia del router
$router = new Router();

// ====================
// DEFINICIÓN DE RUTAS
// ====================

// Página principal - redirige según estado de autenticación
$router->get('/', function() {
    $auth = new \App\Services\AuthService();
    if ($auth->check()) {
        header('Location: /profile');
    } else {
        header('Location: /login');
    }
    exit;
}, 'home');

// Rutas de Autenticación
$router->get('/login', [AuthController::class, 'showLogin'], 'login');
$router->post('/login', [AuthController::class, 'login'], 'login.process');
$router->get('/register', [AuthController::class, 'showRegister'], 'register');
$router->post('/register', [AuthController::class, 'register'], 'register.process');
$router->post('/logout', [AuthController::class, 'logout'], 'logout');

// Rutas de Usuario
$router->get('/profile', [UserController::class, 'profile'], 'profile');
$router->post('/profile/update', [UserController::class, 'updateProfile'], 'profile.update');
$router->post('/profile/password', [UserController::class, 'changePassword'], 'profile.password');

// Rutas de Sesiones
$router->get('/sessions', [SessionController::class, 'index'], 'sessions');
$router->post('/sessions/destroy', [SessionController::class, 'destroy'], 'sessions.destroy');
$router->post('/sessions/destroy-others', [SessionController::class, 'destroyOthers'], 'sessions.destroy-others');

// Rutas de Administración
$router->get('/admin/sessions', [SessionController::class, 'adminPanel'], 'admin.sessions');
$router->post('/admin/sessions/force-logout', [SessionController::class, 'forceLogout'], 'admin.force-logout');

// Despachar la ruta
try {
    $router->dispatch();
} catch (\Exception $e) {
    if (APP_ENV === 'development') {
        echo '<h1>Error</h1>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        http_response_code(500);
        echo 'Error interno del servidor';
    }
}
