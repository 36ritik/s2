<?php
/**
 * Database Connection Class
 * 
 * Singleton PDO database connection with security features
 */

class Database {
    
    private static ?Database $instance = null;
    private ?PDO $connection = null;
    
    /**
     * Private constructor for singleton pattern
     */
    private function __construct() {
        try {
            $dsn = getDSN();
            $this->connection = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                PDO_OPTIONS
            );
        } catch (PDOException $e) {
            // Log error but don't expose details in production
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed. Please check configuration.");
        }
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection(): PDO {
        return $this->connection;
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction(): bool {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit(): bool {
        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback(): bool {
        return $this->connection->rollBack();
    }
    
    /**
     * In transaction - check if currently in transaction
     */
    public function inTransaction(): bool {
        return $this->connection->inTransaction();
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId(): string {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Execute a query and return affected rows
     */
    public function execute(string $sql, array $params = []): int {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
    
    /**
     * Fetch single row
     */
    public function fetchOne(string $sql, array $params = []): ?array {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    /**
     * Fetch all rows
     */
    public function fetchAll(string $sql, array $params = []): array {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Fetch column
     */
    public function fetchColumn(string $sql, array $params = [], int $columnIndex = 0) {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn($columnIndex);
    }
    
    /**
     * Insert data into table
     */
    public function insert(string $table, array $data): string {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->execute($sql, $data);
        
        return $this->lastInsertId();
    }
    
    /**
     * Update records in table
     */
    public function update(string $table, array $data, string $where, array $whereParams = []): int {
        $setParts = [];
        foreach (array_keys($data) as $column) {
            $setParts[] = "{$column} = :{$column}";
        }
        $setClause = implode(', ', $setParts);
        
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge($data, $whereParams);
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Delete records from table
     */
    public function delete(string $table, string $where, array $params = []): int {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        return $this->execute($sql, $params);
    }
    
    /**
     * Count records
     */
    public function count(string $table, string $where = '', array $params = []): int {
        $sql = "SELECT COUNT(*) FROM {$table}";
        if (!empty($where)) {
            $sql .= " WHERE {$where}";
        }
        return (int) $this->fetchColumn($sql, $params);
    }
    
    /**
     * Check if table exists
     */
    public function tableExists(string $table): bool {
        $sql = "SHOW TABLES LIKE ?";
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([$table]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Get table columns
     */
    public function getTableColumns(string $table): array {
        $sql = "DESCRIBE {$table}";
        return $this->fetchAll($sql);
    }
    
    /**
     * Run raw SQL (use with caution)
     */
    public function query(string $sql): PDOStatement {
        return $this->connection->query($sql);
    }
    
    /**
     * Prepare statement
     */
    public function prepare(string $sql): PDOStatement {
        return $this->connection->prepare($sql);
    }
    
    /**
     * Quote string
     */
    public function quote(string $string): string {
        return $this->connection->quote($string);
    }
    
    /**
     * Get server version
     */
    public function getServerVersion(): string {
        return $this->connection->getAttribute(PDO::ATTR_SERVER_VERSION);
    }
    
    /**
     * Close connection (on destruction)
     */
    public function __destruct() {
        $this->connection = null;
    }
}
