<?php
require_once 'inc/db.php';
require_once 'inc/auth.php';
require_once 'inc/helpers.php';

// Kullanıcı giriş yapmışsa uygun dashboard'a yönlendir
if ($auth->isLoggedIn()) {
    if ($auth->isAdmin()) {
        Helpers::redirect('admin/dashboard.php');
    } else {
        Helpers::redirect('student/dashboard.php');
    }
    exit();
}

// Ana sayfa içeriği - giriş yapmamış kullanıcılar için
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akademi Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-1.2.1&auto=format&fit=crop&w=1351&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            text-align: center;
        }
        .feature-card {
            transition: transform 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-graduation-cap"></i> Akademi Yönetim Sistemi
            </a>
            <div class="navbar-nav ms-auto">
                <a href="login.php" class="btn btn-outline-light me-2">Giriş Yap</a>
                <a href="register.php" class="btn btn-primary">Kayıt Ol</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1 class="display-4 fw-bold">Eğitimde Yeni Nesil Deneyim</h1>
            <p class="lead">Profesyonel eğitim içeriklerine erişin, kendinizi geliştirin ve sertifikalar kazanın.</p>
            <a href="register.php" class="btn btn-primary btn-lg mt-3">Hemen Başla</a>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col">
                    <h2 class="fw-bold">Neden Bizi Seçmelisiniz?</h2>
                    <p class="text-muted">Modern eğitim anlayışıyla hazırlanmış kapsamlı içerikler</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100 shadow">
                        <div class="card-body text-center">
                            <i class="fas fa-video fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Kaliteli Video Dersler</h5>
                            <p class="card-text">Uzman eğitmenler tarafından hazırlanan yüksek kaliteli video dersler</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100 shadow">
                        <div class="card-body text-center">
                            <i class="fas fa-tasks fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Etkileşimli Sınavlar</h5>
                            <p class="card-text">Her ders sonrası bilginizi ölçebileceğiniz interaktif sınavlar</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100 shadow">
                        <div class="card-body text-center">
                            <i class="fas fa-certificate fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Geçerli Sertifikalar</h5>
                            <p class="card-text">Başarılarınızı kanıtlayan dijital sertifikalar edinin</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; 2023 Akademi Yönetim Sistemi. Tüm hakları saklıdır.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>