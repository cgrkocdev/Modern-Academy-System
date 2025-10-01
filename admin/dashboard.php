<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_once '../inc/helpers.php';

// Sadece admin erişebilir - GÜVENLİK KONTROLÜ
if (!$auth->isAdmin()) {
    header("Location: index.php");
    exit();
}

// İstatistikleri al
$query = "SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'student') as total_students,
            (SELECT COUNT(*) FROM courses) as total_courses,
            (SELECT COUNT(*) FROM lessons) as total_lessons,
            (SELECT COUNT(*) FROM certificates) as total_certificates";

$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Son kayıtlı öğrenciler
$query = "SELECT username, full_name, created_at FROM users WHERE role = 'student' ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Son eklenen kurslar
$query = "SELECT c.title, u.full_name as instructor, c.created_at 
          FROM courses c 
          LEFT JOIN users u ON c.instructor_id = u.id 
          ORDER BY c.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Akademi Yönetim Sistemi</title>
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
        .stat-card {
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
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
                        <a href="dashboard.php" class="nav-link active">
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
                        <a href="certificates.php" class="nav-link">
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
                    <h2>Admin Dashboard</h2>
                    <span class="text-muted">Hoş geldiniz, <?php echo $_SESSION['full_name']; ?></span>
                </div>

                <?php Helpers::showFlash(); ?>

                <!-- İstatistik Kartları -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title"><?php echo $stats['total_students']; ?></h5>
                                        <p class="card-text">Toplam Öğrenci</p>
                                    </div>
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title"><?php echo $stats['total_courses']; ?></h5>
                                        <p class="card-text">Toplam Kurs</p>
                                    </div>
                                    <i class="fas fa-book fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title"><?php echo $stats['total_lessons']; ?></h5>
                                        <p class="card-text">Toplam Ders</p>
                                    </div>
                                    <i class="fas fa-chapter fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-warning text-dark">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title"><?php echo $stats['total_certificates']; ?></h5>
                                        <p class="card-text">Sertifika</p>
                                    </div>
                                    <i class="fas fa-certificate fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Son Öğrenciler -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Son Kayıtlı Öğrenciler</h5>
                                <a href="#" class="btn btn-sm btn-outline-primary">Tümünü Gör</a>
                            </div>
                            <div class="card-body">
                                <?php if ($recent_students): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_students as $student): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-0"><?php echo Helpers::escape($student['full_name']); ?></h6>
                                                    <small class="text-muted">@<?php echo Helpers::escape($student['username']); ?></small>
                                                </div>
                                                <small class="text-muted"><?php echo date('d.m.Y', strtotime($student['created_at'])); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">Henüz öğrenci kaydı bulunmamaktadır.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Son Kurslar -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Son Eklenen Kurslar</h5>
                                <a href="courses.php" class="btn btn-sm btn-outline-primary">Tümünü Gör</a>
                            </div>
                            <div class="card-body">
                                <?php if ($recent_courses): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_courses as $course): ?>
                                            <div class="list-group-item">
                                                <h6 class="mb-1"><?php echo Helpers::escape($course['title']); ?></h6>
                                                <small class="text-muted">Eğitmen: <?php echo Helpers::escape($course['instructor'] ?? 'Admin'); ?></small>
                                                <br>
                                                <small class="text-muted">Eklenme: <?php echo date('d.m.Y', strtotime($course['created_at'])); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">Henüz kurs bulunmamaktadır.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>