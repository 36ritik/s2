<?php
/**
 * User Model
 * 
 * Handles user data operations
 */

class User extends Model {
    
    protected string $table = 'users';
    
    /**
     * Find user by username or email
     */
    public function findByUsernameOrEmail(string $identity): ?array {
        $sql = "SELECT * FROM {$this->table} 
                WHERE (username = :identity OR email = :identity) 
                AND is_active = 1 
                LIMIT 1";
        return $this->db->fetchOne($sql, ['identity' => $identity]);
    }
    
    /**
     * Find user by username
     */
    public function findByUsername(string $username): ?array {
        return $this->findBy('username', $username);
    }
    
    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array {
        return $this->findBy('email', $email);
    }
    
    /**
     * Get users by role
     */
    public function findByRole(string $role): array {
        return $this->findAllBy('role', $role);
    }
    
    /**
     * Get all active users
     */
    public function getActiveUsers(): array {
        return $this->findAllBy('is_active', 1);
    }
    
    /**
     * Create new user
     */
    public function createUser(array $data): array {
        $errors = [];
        
        // Validate required fields
        $required = ['username', 'email', 'password', 'full_name'];
        $validationErrors = $this->validateRequired($data, $required);
        if (!empty($validationErrors)) {
            return ['success' => false, 'errors' => $validationErrors];
        }
        
        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address';
        }
        
        // Check username uniqueness
        if ($this->findByUsername($data['username'])) {
            $errors[] = 'Username already exists';
        }
        
        // Check email uniqueness
        if ($this->findByEmail($data['email'])) {
            $errors[] = 'Email already exists';
        }
        
        // Validate password length
        if (strlen($data['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        // Hash password
        $passwordHash = password_hash($data['password'], HASH_ALGO, HASH_OPTIONS);
        
        try {
            $userId = $this->create([
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => $passwordHash,
                'full_name' => $data['full_name'],
                'role' => $data['role'] ?? ROLE_VIEWER,
                'is_active' => $data['is_active'] ?? 1
            ]);
            
            return ['success' => true, 'user_id' => $userId];
            
        } catch (Exception $e) {
            error_log("User creation failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to create user']];
        }
    }
    
    /**
     * Update user
     */
    public function updateUser(int $id, array $data): array {
        $user = $this->find($id);
        
        if (!$user) {
            return ['success' => false, 'errors' => ['User not found']];
        }
        
        // Remove sensitive fields from update
        unset($data['password_hash'], $data['created_at']);
        
        // If password is provided, hash it
        if (isset($data['password']) && !empty($data['password'])) {
            if (strlen($data['password']) < 8) {
                return ['success' => false, 'errors' => ['Password must be at least 8 characters']];
            }
            $data['password_hash'] = password_hash($data['password'], HASH_ALGO, HASH_OPTIONS);
            unset($data['password']);
        }
        
        try {
            $this->update($id, $data);
            return ['success' => true];
        } catch (Exception $e) {
            error_log("User update failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to update user']];
        }
    }
    
    /**
     * Delete user (soft delete by setting is_active to 0)
     */
    public function deleteUser(int $id): array {
        $user = $this->find($id);
        
        if (!$user) {
            return ['success' => false, 'errors' => ['User not found']];
        }
        
        try {
            $this->update($id, ['is_active' => 0]);
            return ['success' => true];
        } catch (Exception $e) {
            error_log("User deletion failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to delete user']];
        }
    }
    
    /**
     * Update last login timestamp
     */
    public function updateLastLogin(int $userId): bool {
        $sql = "UPDATE {$this->table} SET last_login = :last_login WHERE id = :id";
        return $this->db->execute($sql, [
            'last_login' => date(DATETIME_FORMAT),
            'id' => $userId
        ]) > 0;
    }
    
    /**
     * Get user with engineer profile
     */
    public function getUserWithProfile(int $userId): ?array {
        $sql = "SELECT u.*, e.employee_code, e.phone, e.specialization, e.is_available
                FROM {$this->table} u
                LEFT JOIN engineers e ON u.id = e.user_id
                WHERE u.id = :id
                LIMIT 1";
        return $this->db->fetchOne($sql, ['id' => $userId]);
    }
    
    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(): array {
        $stats = [];
        
        // Total users
        $stats['total_users'] = $this->count();
        
        // Users by role
        $sql = "SELECT role, COUNT(*) as count FROM {$this->table} GROUP BY role";
        $stats['users_by_role'] = $this->db->fetchAll($sql);
        
        // Active users
        $stats['active_users'] = $this->count('is_active = 1');
        
        // Recent logins (last 7 days)
        $sql = "SELECT COUNT(*) FROM {$this->table} 
                WHERE last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $stats['recent_logins'] = $this->db->fetchColumn($sql);
        
        return $stats;
    }
}
