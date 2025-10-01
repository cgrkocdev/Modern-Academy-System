<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_once '../inc/csrf.php';
require_once '../inc/helpers.php';

// Eğer zaten giriş yapılmışsa dashboard'a yönlendir
if ($auth->isLoggedIn()) {
    if ($auth->isAdmin()) {
        header("Location: dashboard.php");
        exit();
    } else {
        header("Location: ../student/dashboard.php");
        exit();
    }
}

$error = '';

// Form gönderildiyse - STATİK GİRİŞ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validateToken('admin_login', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            $error = 'Lütfen kullanıcı adı ve şifre girin.';
        } else {
            // STATİK GİRİŞ KONTROLÜ - auth.php'yi bypass et
            if ($username === 'admin' && $password === 'admin123') {
                // Session'ı manuel olarak oluştur
                $_SESSION['user_id'] = 1;
                $_SESSION['username'] = 'admin';
                $_SESSION['role'] = 'admin';
                $_SESSION['logged_in'] = true;
                
                Helpers::setFlash('Admin paneline hoş geldiniz!', 'success');
                header("Location: dashboard.php");
                exit();
            } else {
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        }
    }
}

$csrf_token = CSRF::generateToken('admin_login');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Giriş - Akademi Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .login-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        .admin-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: -40px auto 20px;
            color: white;
            font-size: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="card-body p-5">
                <div class="admin-icon">
                    <i class="fas fa-lock"></i>
                </div>
                
                <h2 class="text-center mb-4">Admin Girişi</h2>
                <p class="text-muted text-center mb-4">Yönetici paneline erişim için giriş yapın</p>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo Helpers::escape($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Kullanıcı Adı</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo isset($_POST['username']) ? Helpers::escape($_POST['username']) : ''; ?>"
                                   required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">Şifre</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                        <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
                    </button>
                    
                    <div class="text-center">
                        <a href="../index.php" class="text-decoration-none">
                            <i class="fas fa-arrow-left me-1"></i>Ana Sayfaya Dön
                        </a>
                    </div>
                </form>

                <div class="mt-4 p-3 bg-light rounded">
                    <h6 class="mb-2">Test Kullanıcı Bilgileri:</h6>
                    <p class="small mb-1"><strong>Kullanıcı Adı:</strong> admin</p>
                    <p class="small mb-0"><strong>Şifre:</strong> admin123</p>
                    <p class="small mt-2 text-success"><strong>NOT:</strong> Statik giriş aktif - veritabanı bağımsız çalışıyor</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>