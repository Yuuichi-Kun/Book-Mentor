<?php
// Authentication helper functions
require_once 'config/database.php';

class Auth {
    private $db;
    
    public function __construct() {
        global $db;
        $this->db = $db;
    }
    
    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    // Check user level
    public function hasLevel($level) {
        return $this->isLoggedIn() && $_SESSION['user_level'] == $level;
    }
    
    // Check if user is admin
    public function isAdmin() {
        return $this->hasLevel('3');
    }
    
    // Check if user is mentor
    public function isMentor() {
        return $this->hasLevel('2');
    }
    
    // Check if user is guest
    public function isGuest() {
        return $this->hasLevel('1');
    }
    
    // Login user
    public function login($username, $password) {
        $stmt = $this->db->prepare("SELECT id, username, email, password, first_name, last_name, user_level, is_active FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['user_level'] = $user['user_level'];
            $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
            
            return true;
        }
        
        return false;
    }
    
    // Register new user
    public function register($data) {
        // Validate required fields
        $required = ['username', 'email', 'password', 'first_name', 'last_name'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => ucfirst($field) . ' is required'];
            }
        }
        
        // Validate email format
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        // Check if username or email already exists
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$data['username'], $data['email']]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Set user level (default to guest unless specified)
        $userLevel = isset($data['user_level']) ? $data['user_level'] : '1';
        
        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (username, email, password, first_name, last_name, user_level, phone, bio, specialization, hourly_rate) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['username'],
                $data['email'],
                $hashedPassword,
                $data['first_name'],
                $data['last_name'],
                $userLevel,
                $data['phone'] ?? null,
                $data['bio'] ?? null,
                $data['specialization'] ?? null,
                $data['hourly_rate'] ?? null
            ]);
            
            return ['success' => true, 'message' => 'Registration successful', 'user_id' => $this->db->lastInsertId()];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }
    
    // Logout user
    public function logout() {
        session_destroy();
        return true;
    }
    
    // Get current user data
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    
    // Update user profile
    public function updateProfile($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'message' => 'Not logged in'];
        }
        
        $allowedFields = ['first_name', 'last_name', 'email', 'phone', 'bio', 'specialization', 'hourly_rate'];
        $updateFields = [];
        $values = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        
        if (empty($updateFields)) {
            return ['success' => false, 'message' => 'No fields to update'];
        }
        
        $values[] = $_SESSION['user_id'];
        
        try {
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($values);
            
            // Update session data
            if (isset($data['first_name'])) $_SESSION['first_name'] = $data['first_name'];
            if (isset($data['last_name'])) $_SESSION['last_name'] = $data['last_name'];
            if (isset($data['email'])) $_SESSION['email'] = $data['email'];
            $_SESSION['full_name'] = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
            
            return ['success' => true, 'message' => 'Profile updated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Update failed: ' . $e->getMessage()];
        }
    }
    
    // Require login
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    // Require specific user level
    public function requireLevel($level) {
        $this->requireLogin();
        if (!$this->hasLevel($level)) {
            header('Location: index.php');
            exit();
        }
    }
    
    // Require admin
    public function requireAdmin() {
        $this->requireLevel('3');
    }
    
    // Require mentor
    public function requireMentor() {
        $this->requireLevel('2');
    }
}

// Create global auth instance
$auth = new Auth();
?>
