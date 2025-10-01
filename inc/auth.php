<?php
require_once 'db.php';

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Kullanıcı girişi
    public function login($username, $password) {
        $query = "SELECT id, username, password, role, full_name FROM users WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['full_name'] = $row['full_name'];
                return true;
            }
        }
        return false;
    }
    
    // Kullanıcı kaydı
    public function register($username, $email, $password, $full_name) {
        // Kullanıcı adı ve email kontrolü
        $query = "SELECT id FROM users WHERE username = :username OR email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return false; // Kullanıcı zaten var
        }
        
        // Yeni kullanıcı oluştur
        $query = "INSERT INTO users (username, email, password, full_name) VALUES (:username, :email, :password, :full_name)";
        $stmt = $this->conn->prepare($query);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':full_name', $full_name);
        
        if ($stmt->execute()) {
            return $this->login($username, $password);
        }
        return false;
    }
    
    // Kullanıcı çıkışı
    public function logout() {
        session_destroy();
        header("Location: ../login.php");
        exit();
    }
    
    // Kullanıcı giriş kontrolü
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Admin kontrolü
    public function isAdmin() {
        return $this->isLoggedIn() && $_SESSION['role'] == 'admin';
    }
    
    // Öğrenci kontrolü
    public function isStudent() {
        return $this->isLoggedIn() && $_SESSION['role'] == 'student';
    }
    
    // Kullanıcı bilgilerini getir
    public function getUser($user_id) {
        $query = "SELECT id, username, email, role, full_name, created_at FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$auth = new Auth($db);
?>