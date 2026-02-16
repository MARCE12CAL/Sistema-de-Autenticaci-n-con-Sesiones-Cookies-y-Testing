<?php
/**
 * Archivo de Configuración General
 * Define constantes y configuraciones del sistema
 */

declare(strict_types=1);

// ====================
// CONFIGURACIÓN DE APLICACIÓN
// ====================
define('APP_NAME', 'Sistema de Autenticación');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/auth-system');
define('APP_ENV', 'development'); // development | production

// ====================
// RUTAS DEL SISTEMA
// ====================
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('SRC_PATH', ROOT_PATH . '/src');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');

// ====================
// CONFIGURACIÓN DE SESIONES
// ====================
define('SESSION_NAME', 'AUTH_SESSION');
define('SESSION_LIFETIME', 3600); // 1 hora en segundos
define('SESSION_SECURE', false); // true en producción con HTTPS
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Strict');

// ====================
// CONFIGURACIÓN DE COOKIES
// ====================
define('COOKIE_REMEMBER_NAME', 'remember_token');
define('COOKIE_REMEMBER_LIFETIME', 60 * 60 * 24 * 30); // 30 días
define('COOKIE_SECURE', false); // true en producción con HTTPS
define('COOKIE_HTTPONLY', true);
define('COOKIE_SAMESITE', 'Strict');
define('COOKIE_PATH', '/');

// ====================
// CONFIGURACIÓN DE SEGURIDAD
// ====================
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutos en segundos
define('CSRF_TOKEN_NAME', 'csrf_token');

// ====================
// CONFIGURACIÓN DE ZONA HORARIA
// ====================
date_default_timezone_set('America/Guayaquil');

// ====================
// MANEJO DE ERRORES
// ====================
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// ====================
// AUTOLOADER
// ====================
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = SRC_PATH . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});
