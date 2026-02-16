<?php
/**
 * Modelo LoginAttempt
 * Gestiona los intentos de inicio de sesión para protección contra fuerza bruta
 */

declare(strict_types=1);

namespace App\Models;

class LoginAttempt extends Model
{
    protected string $table = 'login_attempts';
    
    protected array $fillable = [
        'ip_address',
        'username',
        'attempted_at',
        'success'
    ];

    /**
     * Registra un intento de login
     */
    public function recordAttempt(string $username, bool $success = false): int
    {
        return $this->create([
            'ip_address' => $this->getClientIp(),
            'username' => $username,
            'success' => $success ? 1 : 0
        ]);
    }

    /**
     * Cuenta los intentos fallidos recientes de una IP
     */
    public function countRecentFailedAttempts(string $ip = null, int $timeWindow = null): int
    {
        $ip = $ip ?? $this->getClientIp();
        $timeWindow = $timeWindow ?? LOGIN_LOCKOUT_TIME;
        $since = date('Y-m-d H:i:s', time() - $timeWindow);

        $sql = "SELECT COUNT(*) as total FROM {$this->table} 
                WHERE ip_address = :ip 
                AND success = 0 
                AND attempted_at > :since";
        
        $stmt = $this->raw($sql, ['ip' => $ip, 'since' => $since]);
        $result = $stmt->fetch();
        
        return (int) $result['total'];
    }

    /**
     * Verifica si la IP está bloqueada
     */
    public function isIpBlocked(string $ip = null): bool
    {
        $attempts = $this->countRecentFailedAttempts($ip);
        return $attempts >= MAX_LOGIN_ATTEMPTS;
    }

    /**
     * Obtiene el tiempo restante de bloqueo
     */
    public function getRemainingLockoutTime(string $ip = null): int
    {
        $ip = $ip ?? $this->getClientIp();
        
        $sql = "SELECT MAX(attempted_at) as last_attempt FROM {$this->table} 
                WHERE ip_address = :ip AND success = 0";
        
        $stmt = $this->raw($sql, ['ip' => $ip]);
        $result = $stmt->fetch();
        
        if (!$result['last_attempt']) {
            return 0;
        }

        $lastAttempt = strtotime($result['last_attempt']);
        $unlockTime = $lastAttempt + LOGIN_LOCKOUT_TIME;
        $remaining = $unlockTime - time();
        
        return max(0, $remaining);
    }

    /**
     * Limpia los intentos exitosos y los antiguos
     */
    public function clearOldAttempts(int $olderThan = 86400): int
    {
        $since = date('Y-m-d H:i:s', time() - $olderThan);
        
        $sql = "DELETE FROM {$this->table} WHERE attempted_at < :since";
        $stmt = $this->raw($sql, ['since' => $since]);
        
        return $stmt->rowCount();
    }

    /**
     * Limpia los intentos de una IP después de login exitoso
     */
    public function clearAttemptsForIp(string $ip = null): int
    {
        $ip = $ip ?? $this->getClientIp();
        
        $sql = "DELETE FROM {$this->table} WHERE ip_address = :ip";
        $stmt = $this->raw($sql, ['ip' => $ip]);
        
        return $stmt->rowCount();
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
     * Obtiene estadísticas de intentos
     */
    public function getStats(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) as failed,
                    COUNT(DISTINCT ip_address) as unique_ips
                FROM {$this->table}";
        
        $stmt = $this->raw($sql);
        return $stmt->fetch();
    }
}
