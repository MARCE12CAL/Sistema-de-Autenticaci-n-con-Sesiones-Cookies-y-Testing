<?php
/**
 * Clase Connection - Patrón Singleton
 * Gestiona la conexión a la base de datos usando PDO
 */

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;

class Connection
{
    private static ?Connection $instance = null;
    private ?PDO $connection = null;

    /**
     * Constructor privado - Patrón Singleton
     */
    private function __construct()
    {
        $this->connect();
    }

    /**
     * Evita la clonación del objeto
     */
    private function __clone(): void {}

    /**
     * Evita la deserialización
     */
    public function __wakeup(): void
    {
        throw new \Exception("Cannot unserialize singleton");
    }

    /**
     * Obtiene la instancia única de Connection
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Establece la conexión a la base de datos
     */
    private function connect(): void
    {
        $config = require CONFIG_PATH . '/database.php';

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $this->connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            if (APP_ENV === 'development') {
                throw new PDOException("Error de conexión: " . $e->getMessage());
            }
            throw new PDOException("Error de conexión a la base de datos");
        }
    }

    /**
     * Obtiene la conexión PDO
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    /**
     * Inicia una transacción
     */
    public function beginTransaction(): bool
    {
        return $this->connection->beginTransaction();
    }

    /**
     * Confirma una transacción
     */
    public function commit(): bool
    {
        return $this->connection->commit();
    }

    /**
     * Revierte una transacción
     */
    public function rollback(): bool
    {
        return $this->connection->rollBack();
    }

    /**
     * Ejecuta una consulta preparada
     */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Obtiene el último ID insertado
     */
    public function lastInsertId(): string
    {
        return $this->connection->lastInsertId();
    }
}
