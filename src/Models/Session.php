<?php
/**
 * Modelo Session
 * Gestiona las sesiones activas de usuarios
 */

declare(strict_types=1);

namespace App\Models;

class Session extends Model
{
    protected string $table = 'sessions';
    
    protected array $fillable = [
        'user_id',
        'session_token',
        'ip_address',
        'user_agent',
        'device_info',
        'last_activity',
        'expires_at',
        'is_active'
    ];

    /**
     * Crea una nueva sesión
     */
    public function createSession(int $userId, string $token, int $lifetime = 3600): int
    {
        // Detectar información del dispositivo
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $deviceInfo = $this->parseUserAgent($userAgent);
        
        $data = [
            'user_id' => $userId,
            'session_token' => hash('sha256', $token),
            'ip_address' => $this->getClientIp(),
            'user_agent' => substr($userAgent, 0, 512),
            'device_info' => $deviceInfo,
            'expires_at' => date('Y-m-d H:i:s', time() + $lifetime)
        ];

        return $this->create($data);
    }

    /**
     * Busca una sesión por token
     */
    public function findByToken(string $token): ?array
    {
        $hashedToken = hash('sha256', $token);
        return $this->findBy('session_token', $hashedToken);
    }

    /**
     * Valida si una sesión es válida
     */
    public function isValidSession(string $token): bool
    {
        $session = $this->findByToken($token);
        
        if ($session === null) {
            return false;
        }

        // Verificar si la sesión está activa y no ha expirado
        if (!$session['is_active']) {
            return false;
        }

        if (strtotime($session['expires_at']) < time()) {
            $this->invalidateSession($session['id']);
            return false;
        }

        return true;
    }

    /**
     * Obtiene todas las sesiones activas de un usuario
     */
    public function getUserSessions(int $userId): array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE user_id = :user_id 
                AND is_active = 1 
                AND expires_at > NOW()
                ORDER BY last_activity DESC";
        
        $stmt = $this->raw($sql, ['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Actualiza la última actividad de la sesión
     */
    public function updateActivity(string $token): bool
    {
        $hashedToken = hash('sha256', $token);
        
        $sql = "UPDATE {$this->table} 
                SET last_activity = NOW() 
                WHERE session_token = :token AND is_active = 1";
        
        $stmt = $this->raw($sql, ['token' => $hashedToken]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Extiende la expiración de la sesión
     */
    public function extendSession(string $token, int $lifetime = 3600): bool
    {
        $hashedToken = hash('sha256', $token);
        $newExpiry = date('Y-m-d H:i:s', time() + $lifetime);
        
        $sql = "UPDATE {$this->table} 
                SET expires_at = :expires_at, last_activity = NOW()
                WHERE session_token = :token AND is_active = 1";
        
        $stmt = $this->raw($sql, [
            'expires_at' => $newExpiry,
            'token' => $hashedToken
        ]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Invalida una sesión específica
     */
    public function invalidateSession(int $sessionId): bool
    {
        $sql = "UPDATE {$this->table} 
                SET is_active = 0 
                WHERE id = :id";
        
        $stmt = $this->raw($sql, ['id' => $sessionId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Invalida una sesión por token
     */
    public function invalidateByToken(string $token): bool
    {
        $hashedToken = hash('sha256', $token);
        
        $sql = "UPDATE {$this->table} 
                SET is_active = 0 
                WHERE session_token = :token";
        
        $stmt = $this->raw($sql, ['token' => $hashedToken]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Invalida todas las sesiones de un usuario
     */
    public function invalidateAllUserSessions(int $userId): int
    {
        $sql = "UPDATE {$this->table} 
                SET is_active = 0 
                WHERE user_id = :user_id";
        
        $stmt = $this->raw($sql, ['user_id' => $userId]);
        return $stmt->rowCount();
    }

    /**
     * Invalida todas las sesiones excepto la actual
     */
    public function invalidateOtherSessions(int $userId, string $currentToken): int
    {
        $hashedToken = hash('sha256', $currentToken);
        
        $sql = "UPDATE {$this->table} 
                SET is_active = 0 
                WHERE user_id = :user_id 
                AND session_token != :token";
        
        $stmt = $this->raw($sql, [
            'user_id' => $userId,
            'token' => $hashedToken
        ]);
        
        return $stmt->rowCount();
    }

    /**
     * Elimina sesiones expiradas
     */
    public function cleanExpiredSessions(): int
    {
        $sql = "DELETE FROM {$this->table} WHERE expires_at < NOW()";
        $stmt = $this->raw($sql);
        return $stmt->rowCount();
    }

    /**
     * Cuenta sesiones activas de un usuario
     */
    public function countActiveSessions(int $userId): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} 
                WHERE user_id = :user_id 
                AND is_active = 1 
                AND expires_at > NOW()";
        
        $stmt = $this->raw($sql, ['user_id' => $userId]);
        $result = $stmt->fetch();
        
        return (int) $result['total'];
    }

    /**
     * Obtiene la IP del cliente
     */
    private function getClientIp(): string
    {
        $headers = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                $ip = trim($ips[0]);
                
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0';
    }

    /**
     * Parsea el User-Agent para obtener información del dispositivo
     */
    private function parseUserAgent(string $userAgent): string
    {
        $browser = 'Desconocido';
        $os = 'Desconocido';

        // Detectar navegador
        if (preg_match('/Firefox/i', $userAgent)) {
            $browser = 'Firefox';
        } elseif (preg_match('/Chrome/i', $userAgent)) {
            $browser = 'Chrome';
        } elseif (preg_match('/Safari/i', $userAgent)) {
            $browser = 'Safari';
        } elseif (preg_match('/Edge/i', $userAgent)) {
            $browser = 'Edge';
        } elseif (preg_match('/MSIE|Trident/i', $userAgent)) {
            $browser = 'Internet Explorer';
        }

        // Detectar sistema operativo
        if (preg_match('/Windows/i', $userAgent)) {
            $os = 'Windows';
        } elseif (preg_match('/Mac/i', $userAgent)) {
            $os = 'macOS';
        } elseif (preg_match('/Linux/i', $userAgent)) {
            $os = 'Linux';
        } elseif (preg_match('/Android/i', $userAgent)) {
            $os = 'Android';
        } elseif (preg_match('/iPhone|iPad/i', $userAgent)) {
            $os = 'iOS';
        }

        return "{$browser} en {$os}";
    }
}
