<?php
/**
 * Servicio de Cookies
 * Maneja las cookies de forma segura
 */

declare(strict_types=1);

namespace App\Services;

class CookieService
{
    /**
     * Establece una cookie de forma segura
     */
    public function set(
        string $name,
        string $value,
        int $expires = 0,
        string $path = COOKIE_PATH,
        bool $secure = COOKIE_SECURE,
        bool $httpOnly = COOKIE_HTTPONLY,
        string $sameSite = COOKIE_SAMESITE
    ): bool {
        return setcookie($name, $value, [
            'expires' => $expires,
            'path' => $path,
            'secure' => $secure,
            'httponly' => $httpOnly,
            'samesite' => $sameSite
        ]);
    }

    /**
     * Obtiene el valor de una cookie
     */
    public function get(string $name, mixed $default = null): mixed
    {
        return $_COOKIE[$name] ?? $default;
    }

    /**
     * Verifica si existe una cookie
     */
    public function has(string $name): bool
    {
        return isset($_COOKIE[$name]);
    }

    /**
     * Elimina una cookie
     */
    public function delete(string $name, string $path = COOKIE_PATH): bool
    {
        if ($this->has($name)) {
            unset($_COOKIE[$name]);
        }

        return setcookie($name, '', [
            'expires' => time() - 3600,
            'path' => $path,
            'secure' => COOKIE_SECURE,
            'httponly' => COOKIE_HTTPONLY,
            'samesite' => COOKIE_SAMESITE
        ]);
    }

    /**
     * Obtiene todas las cookies
     */
    public function all(): array
    {
        return $_COOKIE ?? [];
    }

    /**
     * Establece una cookie encriptada
     */
    public function setEncrypted(
        string $name,
        string $value,
        int $expires = 0,
        string $key = null
    ): bool {
        $key = $key ?? $this->getEncryptionKey();
        $encryptedValue = $this->encrypt($value, $key);
        
        return $this->set($name, $encryptedValue, $expires);
    }

    /**
     * Obtiene una cookie encriptada
     */
    public function getEncrypted(string $name, string $key = null): ?string
    {
        $value = $this->get($name);
        
        if ($value === null) {
            return null;
        }

        $key = $key ?? $this->getEncryptionKey();
        return $this->decrypt($value, $key);
    }

    /**
     * Encripta un valor
     */
    private function encrypt(string $value, string $key): string
    {
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt(
            $value,
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        return base64_encode($iv . $encrypted);
    }

    /**
     * Desencripta un valor
     */
    private function decrypt(string $value, string $key): ?string
    {
        $data = base64_decode($value, true);
        
        if ($data === false || strlen($data) < 16) {
            return null;
        }

        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);

        $decrypted = openssl_decrypt(
            $encrypted,
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        return $decrypted !== false ? $decrypted : null;
    }

    /**
     * Obtiene la clave de encriptación
     */
    private function getEncryptionKey(): string
    {
        // En producción, esta clave debería estar en variables de entorno
        return hash('sha256', 'AUTH_SYSTEM_SECRET_KEY_2024', true);
    }

    /**
     * Establece una cookie con JSON
     */
    public function setJson(string $name, array $value, int $expires = 0): bool
    {
        $jsonValue = json_encode($value, JSON_UNESCAPED_UNICODE);
        return $this->set($name, base64_encode($jsonValue), $expires);
    }

    /**
     * Obtiene una cookie JSON
     */
    public function getJson(string $name): ?array
    {
        $value = $this->get($name);
        
        if ($value === null) {
            return null;
        }

        $decoded = base64_decode($value, true);
        
        if ($decoded === false) {
            return null;
        }

        $json = json_decode($decoded, true);
        
        return is_array($json) ? $json : null;
    }
}
