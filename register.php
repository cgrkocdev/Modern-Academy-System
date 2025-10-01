<?php
require_once 'inc/db.php';
require_once 'inc/auth.php';
require_once 'inc/csrf.php';
require_once 'inc/helpers.php';

// Kullanıcı zaten giriş yapmışsa yönlendir
if ($auth->isLoggedIn()) {
    if ($auth->isAdmin()) {
        Helpers::redirect('admin/dashboard.php');
    } else {
        Helpers::redirect('student/dashboard.php');
    }
    exit();
}

$error = '';
$success = '';

// Form gönderildiyse
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!CSRF::validateToken('register', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $password_confirm = $_POST['password_confirm'];
        $full_name = trim($_POST['full_name']);
        
        // Validasyon
        if (empty($username) || empty($email) || empty($password) || empty($password_confirm) || empty($full_name)) {
            $error = 'Lütfen tüm alanları doldurun.';
        } elseif ($password !== $password_confirm) {
            $error = 'Şifreler eşleşmiyor.';
        } elseif (strlen($password) < 6) {
            $error = 'Şifre en az 6 karakter olmalıdır.';
        } else {
            if ($auth->register($username, $email, $password, $full_name)) {
                $success = 'Kayıt başarılı! Yönlendiriliyorsunuz...';
                Helpers::setFlash('Hesabınız başarıyla oluşturuldu!', 'success');
                
                // 2 saniye bekle ve yönlendir
                header("Refresh: 2; URL=student/dashboard.php");
            } else {
                $error = 'Bu kullanıcı adı veya email zaten kullanılıyor.';
            }
        }
    }
}

$csrf_token = CSRF::generateToken('register');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - Akademi Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .register-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
        }
        .register-card {
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 10px;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="card register-card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-graduation-cap fa-3x text-primary"></i>
                        <h2 class="mt-2">Kayıt Ol</h2>
                        <p class="text-muted">Yeni bir hesap oluşturun</p>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo Helpers::escape($error); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success"><?php echo Helpers::escape($success); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Tam Adınız</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="full_name" name="full_name" required 
                                       value="<?php echo isset($_POST['full_name']) ? Helpers::escape($_POST['full_name']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Kullanıcı Adı</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-at"></i></span>
                                <input type="text" class="form-control" id="username" name="username" required 
                                       value="<?php echo isset($_POST['username']) ? Helpers::escape($_POST['username']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" required 
                                       value="<?php echo isset($_POST['email']) ? Helpers::escape($_POST['email']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Şifre</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="form-text">Şifre en az 6 karakter olmalıdır.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label">Şifre Tekrar</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2">Kayıt Ol</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Zaten hesabınız var mı? <a href="login.php">Giriş Yapın</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>