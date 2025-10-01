<?php
class CSRF {
    // CSRF token oluştur
    public static function generateToken($formName) {
        if (empty($_SESSION['csrf_tokens'][$formName])) {
            $_SESSION['csrf_tokens'][$formName] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_tokens'][$formName];
    }
    
    // CSRF token doğrula
    public static function validateToken($formName, $token) {
        if (!empty($_SESSION['csrf_tokens'][$formName]) && 
            hash_equals($_SESSION['csrf_tokens'][$formName], $token)) {
            unset($_SESSION['csrf_tokens'][$formName]);
            return true;
        }
        return false;
    }
}

// Oturumda CSRF tokenları için dizi oluştur
if (!isset($_SESSION['csrf_tokens'])) {
    $_SESSION['csrf_tokens'] = array();
}
?>