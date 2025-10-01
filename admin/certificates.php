<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_once '../inc/csrf.php';
require_once '../inc/helpers.php';

// Sadece admin erişebilir
if (!$auth->isAdmin()) {
    Helpers::redirect('../login.php');
    exit();
}

// Sertifikaları getir
$query = "SELECT c.*, u.full_name as student_name, cr.title as course_title 
          FROM certificates c 
          JOIN users u ON c.user_id = u.id 
          JOIN courses cr ON c.course_id = cr.id 
          ORDER BY c.issued_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Sertifika silme
if (isset($_GET['delete'])) {
    $certificate_id = $_GET['delete'];
    
    $query = "DELETE FROM certificates WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $certificate_id);
    
    if ($stmt->execute()) {
        Helpers::setFlash('Sertifika başarıyla silindi!', 'success');
        Helpers::redirect('certificates.php');
        exit();
    } else {
        $error = 'Sertifika silinirken hata oluştu.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifika Yönetimi - Akademi Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #212529;
        }
        .sidebar .nav-link {
            color: #adb5bd;
            padding: 0.75rem 1rem;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: #495057;
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <div class="text-center py-4">
                    <i class="fas fa-graduation-cap fa-2x text-white"></i>
                    <h5 class="text-white mt-2">Akademi Yönetimi</h5>
                </div>
                <hr class="text-light">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="courses.php" class="nav-link">
                            <i class="fas fa-book me-2"></i>Kurslar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="lessons.php" class="nav-link">
                            <i class="fas fa-chapter me-2"></i>Dersler
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="videos.php" class="nav-link">
                            <i class="fas fa-video me-2"></i>Videolar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="exams.php" class="nav-link">
                            <i class="fas fa-tasks me-2"></i>Sınavlar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="certificates.php" class="nav-link active">
                            <i class="fas fa-certificate me-2"></i>Sertifikalar
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a href="../logout.php" class="nav-link text-danger">
                            <i class="fas fa-sign-out-alt me-2"></i>Çıkış Yap
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Sertifika Yönetimi</h2>
                </div>

                <?php Helpers::showFlash(); ?>

                <!-- Sertifika Listesi -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Tüm Sertifikalar</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($certificates): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Sertifika Kodu</th>
                                            <th>Öğrenci</th>
                                            <th>Kurs</th>
                                            <th>Verilme Tarihi</th>
                                            <th>İşlemler</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($certificates as $cert): ?>
                                            <tr>
                                                <td><code><?php echo $cert['certificate_code']; ?></code></td>
                                                <td><?php echo Helpers::escape($cert['student_name']); ?></td>
                                                <td><?php echo Helpers::escape($cert['course_title']); ?></td>
                                                <td><?php echo date('d.m.Y H:i', strtotime($cert['issued_at'])); ?></td>
                                                <td>
                                                    <a href="#" class="btn btn-sm btn-info" title="Görüntüle">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="certificates.php?delete=<?php echo $cert['id']; ?>" 
                                                       class="btn btn-sm btn-danger" 
                                                       onclick="return confirm('Bu sertifikayı silmek istediğinize emin misiniz?')" 
                                                       title="Sil">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Henüz hiç sertifika verilmemiş.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>