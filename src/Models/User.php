<?php
/**
 * Modelo User
 * Gestiona las operaciones relacionadas con usuarios
 */

declare(strict_types=1);

namespace App\Models;

class User extends Model
{
    protected string $table = 'users';
    
    protected array $fillable = [
        'username',
        'email',
        'password_hash',
        'full_name',
        'avatar',
        'role',
        'is_active',
        'email_verified_at'
    ];

    protected array $hidden = ['password_hash'];

    /**
     * Busca un usuario por email
     */
    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }

    /**
     * Busca un usuario por nombre de usuario
     */
    public function findByUsername(string $username): ?array
    {
        return $this->findBy('username', $username);
    }

    /**
     * Busca un usuario por email o username
     */
    public function findByEmailOrUsername(string $identifier): ?array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE email = :email OR username = :username 
                LIMIT 1";
        $stmt = $this->raw($sql, ['email' => $identifier, 'username' => $identifier]);
        $result = $stmt->fetch();
        
        return $result ?: null;
    }

    /**
     * Verifica si un email ya existe
     */
    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    /**
     * Verifica si un username ya existe
     */
    public function usernameExists(string $username): bool
    {
        return $this->findByUsername($username) !== null;
    }

    /**
     * Crea un nuevo usuario con password hasheado
     */
    public function createUser(array $data): int|false
    {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash(
                $data['password'],
                PASSWORD_BCRYPT,
                ['cost' => 12]
            );
            unset($data['password']);
        }

        return $this->create($data);
    }

    /**
     * Actualiza la contraseña del usuario
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        
        $sql = "UPDATE {$this->table} SET password_hash = :hash WHERE id = :id";
        $stmt = $this->raw($sql, ['hash' => $hash, 'id' => $userId]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Verifica la contraseña del usuario
     */
    public function verifyPassword(array $user, string $password): bool
    {
        return password_verify($password, $user['password_hash']);
    }

    /**
     * Actualiza la última actividad del usuario
     */
    public function updateLastActivity(int $userId): bool
    {
        $sql = "UPDATE {$this->table} SET updated_at = NOW() WHERE id = :id";
        $stmt = $this->raw($sql, ['id' => $userId]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Obtiene usuarios con rol específico
     */
    public function findByRole(string $role): array
    {
        return $this->where('role', $role);
    }

    /**
     * Obtiene usuarios activos
     */
    public function getActiveUsers(): array
    {
        return $this->where('is_active', true);
    }

    /**
     * Obtiene el perfil público del usuario (sin datos sensibles)
     */
    public function getPublicProfile(int $userId): ?array
    {
        $user = $this->find($userId);
        
        if ($user === null) {
            return null;
        }

        return $this->hideFields($user);
    }

    /**
     * Obtiene estadísticas de usuarios
     */
    public function getStats(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
                    SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as users
                FROM {$this->table}";
        
        $stmt = $this->raw($sql);
        return $stmt->fetch();
    }
}
