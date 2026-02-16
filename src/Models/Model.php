<?php
/**
 * Clase Model Base - Patrón Active Record
 * Proporciona funcionalidad común para todos los modelos
 */

declare(strict_types=1);

namespace App\Models;

use App\Database\Connection;
use PDO;
use PDOStatement;

abstract class Model
{
    protected Connection $db;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = ['password_hash'];

    public function __construct()
    {
        $this->db = Connection::getInstance();
    }

    /**
     * Obtiene la conexión PDO
     */
    protected function getConnection(): PDO
    {
        return $this->db->getConnection();
    }

    /**
     * Busca un registro por su ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1";
        $stmt = $this->db->query($sql, ['id' => $id]);
        $result = $stmt->fetch();
        
        return $result ?: null;
    }

    /**
     * Busca un registro por un campo específico
     */
    public function findBy(string $field, mixed $value): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} = :value LIMIT 1";
        $stmt = $this->db->query($sql, ['value' => $value]);
        $result = $stmt->fetch();
        
        return $result ?: null;
    }

    /**
     * Obtiene todos los registros
     */
    public function all(): array
    {
        $sql = "SELECT * FROM {$this->table}";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene registros con condiciones
     */
    public function where(string $field, mixed $value, string $operator = '='): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} {$operator} :value";
        $stmt = $this->db->query($sql, ['value' => $value]);
        return $stmt->fetchAll();
    }

    /**
     * Crea un nuevo registro
     */
    public function create(array $data): int|false
    {
        $data = $this->filterFillable($data);
        
        if (empty($data)) {
            return false;
        }

        $fields = array_keys($data);
        $placeholders = array_map(fn($f) => ":{$f}", $fields);

        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->table,
            implode(', ', $fields),
            implode(', ', $placeholders)
        );

        $this->db->query($sql, $data);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un registro
     */
    public function update(int $id, array $data): bool
    {
        $data = $this->filterFillable($data);
        
        if (empty($data)) {
            return false;
        }

        $sets = array_map(fn($f) => "{$f} = :{$f}", array_keys($data));
        $data['id'] = $id;

        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s = :id",
            $this->table,
            implode(', ', $sets),
            $this->primaryKey
        );

        $stmt = $this->db->query($sql, $data);
        return $stmt->rowCount() > 0;
    }

    /**
     * Elimina un registro
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";
        $stmt = $this->db->query($sql, ['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Cuenta registros
     */
    public function count(string $field = '*'): int
    {
        $sql = "SELECT COUNT({$field}) as total FROM {$this->table}";
        $stmt = $this->db->query($sql);
        $result = $stmt->fetch();
        return (int) $result['total'];
    }

    /**
     * Filtra datos según campos permitidos
     */
    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }

        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * Oculta campos sensibles
     */
    public function hideFields(array $data): array
    {
        foreach ($this->hidden as $field) {
            unset($data[$field]);
        }
        return $data;
    }

    /**
     * Ejecuta una consulta personalizada
     */
    protected function raw(string $sql, array $params = []): PDOStatement
    {
        return $this->db->query($sql, $params);
    }
}
