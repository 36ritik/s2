<?php
/**
 * Base Model Class
 * 
 * Provides common database operations for all models
 */

class Model {
    
    protected Database $db;
    protected string $table;
    protected string $primaryKey = 'id';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Find record by ID
     */
    public function find(int $id): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1";
        return $this->db->fetchOne($sql, ['id' => $id]);
    }
    
    /**
     * Find record by column value
     */
    public function findBy(string $column, $value): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = :value LIMIT 1";
        return $this->db->fetchOne($sql, ['value' => $value]);
    }
    
    /**
     * Find records by column value
     */
    public function findAllBy(string $column, $value): array {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = :value";
        return $this->db->fetchAll($sql, ['value' => $value]);
    }
    
    /**
     * Get all records
     */
    public function findAll(array $orderBy = [], ?int $limit = null, ?int $offset = null): array {
        $sql = "SELECT * FROM {$this->table}";
        
        $params = [];
        
        if (!empty($orderBy)) {
            $orderClauses = [];
            foreach ($orderBy as $column => $direction) {
                $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
                $orderClauses[] = "{$column} {$direction}";
            }
            $sql .= " ORDER BY " . implode(', ', $orderClauses);
        }
        
        if ($limit !== null) {
            $sql .= " LIMIT :limit";
            $params['limit'] = (int) $limit;
        }
        
        if ($offset !== null) {
            $sql .= " OFFSET :offset";
            $params['offset'] = (int) $offset;
        }
        
        // For LIMIT/OFFSET with PDO, we need to use bindValue
        if (!empty($params)) {
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
            }
            $stmt->execute();
            return $stmt->fetchAll();
        }
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Create new record
     */
    public function create(array $data): string {
        $data['created_at'] = date(DATETIME_FORMAT);
        $data['updated_at'] = date(DATETIME_FORMAT);
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Update record by ID
     */
    public function update(int $id, array $data): int {
        $data['updated_at'] = date(DATETIME_FORMAT);
        return $this->db->update(
            $this->table,
            $data,
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Delete record by ID
     */
    public function delete(int $id): int {
        return $this->db->delete(
            $this->table,
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Count records
     */
    public function count(string $where = '', array $params = []): int {
        return $this->db->count($this->table, $where, $params);
    }
    
    /**
     * Check if record exists
     */
    public function exists(int $id): bool {
        return $this->find($id) !== null;
    }
    
    /**
     * Get paginated results
     */
    public function paginate(int $page = 1, int $perPage = DEFAULT_PER_PAGE, array $orderBy = []): array {
        $page = max(1, $page);
        $perPage = min($perPage, MAX_PER_PAGE);
        $offset = ($page - 1) * $perPage;
        
        $total = $this->count();
        $results = $this->findAll($orderBy, $perPage, $offset);
        
        return [
            'data' => $results,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => ceil($total / $perPage),
                'has_next' => $page < ceil($total / $perPage),
                'has_prev' => $page > 1
            ]
        ];
    }
    
    /**
     * Execute custom query
     */
    public function query(string $sql, array $params = []): array {
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Execute custom query and get single result
     */
    public function queryOne(string $sql, array $params = []): ?array {
        return $this->db->fetchOne($sql, $params);
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction(): bool {
        return $this->db->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit(): bool {
        return $this->db->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback(): bool {
        return $this->db->rollback();
    }
    
    /**
     * Get table name
     */
    public function getTable(): string {
        return $this->table;
    }
    
    /**
     * Set table name
     */
    public function setTable(string $table): void {
        $this->table = $table;
    }
    
    /**
     * Sanitize input data
     */
    protected function sanitize(array $data): array {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
    
    /**
     * Validate required fields
     */
    protected function validateRequired(array $data, array $required): array {
        $errors = [];
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }
        return $errors;
    }
}
