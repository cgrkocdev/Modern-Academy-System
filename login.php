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

// Form gönderildiyse
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!CSRF::validateToken('login', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            $error = 'Lütfen tüm alanları doldurun.';
        } else {
            if ($auth->login($username, $password)) {
                Helpers::setFlash('Başarıyla giriş yapıldı!', 'success');
                
                if ($auth->isAdmin()) {
                    Helpers::redirect('admin/dashboard.php');
                } else {
                    Helpers::redirect('student/dashboard.php');
                }
                exit();
            } else {
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        }
    }
}

$csrf_token = CSRF::generateToken('login');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Akademi Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .login-container {
            max-width: 400px;
            margin: 100px auto;
            padding: 20px;
        }
        .login-card {
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 10px;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="card login-card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-graduation-cap fa-3x text-primary"></i>
                        <h2 class="mt-2">Giriş Yap</h2>
                        <p class="text-muted">Hesabınıza erişim sağlayın</p>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo Helpers::escape($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Kullanıcı Adı</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" id="username" name="username" required 
                                       value="<?php echo isset($_POST['username']) ? Helpers::escape($_POST['username']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Şifre</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2">Giriş Yap</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Hesabınız yok mu? <a href="register.php">Kayıt Olun</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>