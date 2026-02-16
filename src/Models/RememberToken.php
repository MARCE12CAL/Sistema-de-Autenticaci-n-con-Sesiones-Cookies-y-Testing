<?php
/**
 * Modelo RememberToken
 * Gestiona los tokens "Recordarme" para autenticación persistente
 */

declare(strict_types=1);

namespace App\Models;

class RememberToken extends Model
{
    protected string $table = 'remember_tokens';
    
    protected array $fillable = [
        'user_id',
        'token_hash',
        'selector',
        'expires_at'
    ];

    /**
     * Crea un nuevo token "Recordarme"
     * Retorna el selector y el token en texto plano
     */
    public function createToken(int $userId, int $lifetime = null): array
    {
        $lifetime = $lifetime ?? COOKIE_REMEMBER_LIFETIME;
        
        // Generar selector y validador únicos
        $selector = bin2hex(random_bytes(32));
        $validator = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $validator);
        
        $data = [
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'selector' => $selector,
            'expires_at' => date('Y-m-d H:i:s', time() + $lifetime)
        ];

        $this->create($data);

        return [
            'selector' => $selector,
            'validator' => $validator,
            'token' => "{$selector}:{$validator}",
            'expires' => time() + $lifetime
        ];
    }

    /**
     * Valida un token "Recordarme"
     */
    public function validateToken(string $token): ?int
    {
        $parts = explode(':', $token);
        
        if (count($parts) !== 2) {
            return null;
        }

        [$selector, $validator] = $parts;

        // Buscar por selector
        $record = $this->findBy('selector', $selector);
        
        if ($record === null) {
            return null;
        }

        // Verificar expiración
        if (strtotime($record['expires_at']) < time()) {
            $this->delete($record['id']);
            return null;
        }

        // Verificar el hash del validador
        if (!hash_equals($record['token_hash'], hash('sha256', $validator))) {
            // Posible robo de token - invalidar todos los tokens del usuario
            $this->deleteAllUserTokens($record['user_id']);
            return null;
        }

        return (int) $record['user_id'];
    }

    /**
     * Elimina un token específico por selector
     */
    public function deleteBySelector(string $selector): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE selector = :selector";
        $stmt = $this->raw($sql, ['selector' => $selector]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Elimina todos los tokens de un usuario
     */
    public function deleteAllUserTokens(int $userId): int
    {
        $sql = "DELETE FROM {$this->table} WHERE user_id = :user_id";
        $stmt = $this->raw($sql, ['user_id' => $userId]);
        return $stmt->rowCount();
    }

    /**
     * Elimina tokens expirados
     */
    public function cleanExpiredTokens(): int
    {
        $sql = "DELETE FROM {$this->table} WHERE expires_at < NOW()";
        $stmt = $this->raw($sql);
        return $stmt->rowCount();
    }

    /**
     * Rota el token (elimina el actual y crea uno nuevo)
     */
    public function rotateToken(int $userId, string $oldToken): ?array
    {
        $parts = explode(':', $oldToken);
        
        if (count($parts) === 2) {
            $this->deleteBySelector($parts[0]);
        }

        return $this->createToken($userId);
    }

    /**
     * Cuenta tokens activos de un usuario
     */
    public function countActiveTokens(int $userId): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} 
                WHERE user_id = :user_id AND expires_at > NOW()";
        
        $stmt = $this->raw($sql, ['user_id' => $userId]);
        $result = $stmt->fetch();
        
        return (int) $result['total'];
    }
}
