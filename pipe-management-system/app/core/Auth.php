<?php
/**
 * Authentication Class
 * 
 * Handles user authentication, sessions, and security
 */

class Auth {
    
    private Database $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Authenticate user with username/email and password
     */
    public function attempt(string $username, string $password): bool {
        // Find user by username or email
        $sql = "SELECT * FROM users 
                WHERE (username = :identity OR email = :identity) 
                AND is_active = 1 
                LIMIT 1";
        
        $user = $this->db->fetchOne($sql, ['identity' => $username]);
        
        if (!$user) {
            $this->logFailedAttempt($username);
            return false;
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->logFailedAttempt($username);
            return false;
        }
        
        // Check if password needs rehash
        if (password_needs_rehash($user['password_hash'], HASH_ALGO, HASH_OPTIONS)) {
            $this->updatePasswordHash($user['id'], $password);
        }
        
        // Successful login - create session
        $this->createSession($user);
        $this->updateLastLogin($user['id']);
        $this->logSuccessfulLogin($user);
        
        return true;
    }
    
    /**
     * Create session for authenticated user
     */
    private function createSession(array $user): void {
        // Regenerate session ID to prevent fixation
        session_regenerate_id(true);
        
        // Store user data in session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['logged_in_at'] = time();
        $_SESSION['ip_address'] = $this->getClientIp();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Generate CSRF token
        $this->regenerateCsrfToken();
    }
    
    /**
     * Log out current user
     */
    public function logout(): void {
        if (isLoggedIn()) {
            $this->logLogout();
        }
        
        // Clear session data
        $_SESSION = [];
        
        // Delete session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(
                session_name(),
                '',
                time() - 3600,
                '/',
                '',
                false,
                true
            );
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Get current authenticated user
     */
    public function user(): ?array {
        if (!isLoggedIn()) {
            return null;
        }
        
        $sql = "SELECT u.*, e.employee_code, e.phone, e.specialization
                FROM users u
                LEFT JOIN engineers e ON u.id = e.user_id
                WHERE u.id = :id
                LIMIT 1";
        
        return $this->db->fetchOne($sql, ['id' => getCurrentUserId()]);
    }
    
    /**
     * Get user by ID
     */
    public function getUserById(int $userId): ?array {
        $sql = "SELECT * FROM users WHERE id = :id AND is_active = 1 LIMIT 1";
        return $this->db->fetchOne($sql, ['id' => $userId]);
    }
    
    /**
     * Check if user has specific role
     */
    public function hasRole(string $role): bool {
        return isLoggedIn() && getCurrentUserRole() === $role;
    }
    
    /**
     * Check if user has any of the specified roles
     */
    public function hasAnyRole(array $roles): bool {
        if (!isLoggedIn()) {
            return false;
        }
        return in_array(getCurrentUserRole(), $roles);
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin(): bool {
        return $this->hasRole(ROLE_ADMIN);
    }
    
    /**
     * Check if user is engineer
     */
    public function isEngineer(): bool {
        return $this->hasRole(ROLE_ENGINEER);
    }
    
    /**
     * Require authentication - redirect if not logged in
     */
    public function requireAuth(string $redirectUrl = '/login'): void {
        if (!isLoggedIn()) {
            redirect($redirectUrl);
        }
    }
    
    /**
     * Require specific role - redirect if not authorized
     */
    public function requireRole(string $role, string $redirectUrl = '/unauthorized'): void {
        $this->requireAuth();
        
        if (!$this->hasRole($role)) {
            redirect($redirectUrl);
        }
    }
    
    /**
     * Require any of the specified roles
     */
    public function requireAnyRole(array $roles, string $redirectUrl = '/unauthorized'): void {
        $this->requireAuth();
        
        if (!$this->hasAnyRole($roles)) {
            redirect($redirectUrl);
        }
    }
    
    /**
     * Register new user
     */
    public function register(array $data): array {
        $db = Database::getInstance();
        
        // Validate input
        $errors = $this->validateRegistration($data);
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        // Check if username or email already exists
        $existing = $db->fetchOne(
            "SELECT id FROM users WHERE username = :username OR email = :email",
            ['username' => $data['username'], 'email' => $data['email']]
        );
        
        if ($existing) {
            return ['success' => false, 'errors' => ['Username or email already exists']];
        }
        
        // Hash password
        $passwordHash = password_hash($data['password'], HASH_ALGO, HASH_OPTIONS);
        
        // Insert user
        try {
            $userId = $db->insert('users', [
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => $passwordHash,
                'full_name' => $data['full_name'],
                'role' => $data['role'] ?? ROLE_VIEWER,
                'is_active' => 1
            ]);
            
            // Create engineer profile if role is engineer
            if (($data['role'] ?? ROLE_VIEWER) === ROLE_ENGINEER) {
                $db->insert('engineers', [
                    'user_id' => $userId,
                    'employee_code' => $data['employee_code'] ?? 'ENG-' . str_pad($userId, 3, '0', STR_PAD_LEFT),
                    'is_available' => 1
                ]);
            }
            
            $this->logRegistration($userId, $data['username']);
            
            return ['success' => true, 'user_id' => $userId];
            
        } catch (Exception $e) {
            error_log("Registration failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Registration failed. Please try again.']];
        }
    }
    
    /**
     * Update user password
     */
    public function updatePassword(int $userId, string $currentPassword, string $newPassword): array {
        $user = $this->getUserById($userId);
        
        if (!$user) {
            return ['success' => false, 'errors' => ['User not found']];
        }
        
        if (!password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'errors' => ['Current password is incorrect']];
        }
        
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'errors' => ['New password must be at least 8 characters']];
        }
        
        $passwordHash = password_hash($newPassword, HASH_ALGO, HASH_OPTIONS);
        
        $this->updatePasswordHash($userId, $newPassword);
        
        return ['success' => true];
    }
    
    /**
     * Update password hash in database
     */
    private function updatePasswordHash(int $userId, string $password): void {
        $passwordHash = password_hash($password, HASH_ALGO, HASH_OPTIONS);
        $this->db->update('users', ['password_hash' => $passwordHash], 'id = :id', ['id' => $userId]);
    }
    
    /**
     * Validate registration data
     */
    private function validateRegistration(array $data): array {
        $errors = [];
        
        if (empty($data['username']) || strlen($data['username']) < 3) {
            $errors[] = 'Username must be at least 3 characters';
        }
        
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        if (empty($data['full_name'])) {
            $errors[] = 'Full name is required';
        }
        
        if (empty($data['password']) || strlen($data['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        }
        
        return $errors;
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin(int $userId): void {
        $this->db->update(
            'users',
            ['last_login' => date(DATETIME_FORMAT)],
            'id = :id',
            ['id' => $userId]
        );
    }
    
    /**
     * Get client IP address
     */
    private function getClientIp(): string {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = explode(',', $_SERVER[$key])[0];
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCsrfToken(): string {
        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Regenerate CSRF token
     */
    public function regenerateCsrfToken(): string {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCsrfToken(?string $token): bool {
        if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
            return false;
        }
        return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
    
    /**
     * Get CSRF token field HTML
     */
    public function csrfField(): string {
        $token = $this->generateCsrfToken();
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }
    
    /**
     * Log failed login attempt
     */
    private function logFailedAttempt(string $username): void {
        $this->db->insert('audit_logs', [
            'action' => 'FAILED_LOGIN',
            'old_values' => json_encode(['username' => $username]),
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    /**
     * Log successful login
     */
    private function logSuccessfulLogin(array $user): void {
        $this->db->insert('audit_logs', [
            'user_id' => $user['id'],
            'action' => 'LOGIN',
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    /**
     * Log logout
     */
    private function logLogout(): void {
        $this->db->insert('audit_logs', [
            'user_id' => getCurrentUserId(),
            'action' => 'LOGOUT',
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    /**
     * Log registration
     */
    private function logRegistration(int $userId, string $username): void {
        $this->db->insert('audit_logs', [
            'user_id' => $userId,
            'action' => 'REGISTER',
            'new_values' => json_encode(['username' => $username]),
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
}
