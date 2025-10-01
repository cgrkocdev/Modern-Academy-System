<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_once '../inc/helpers.php';

// Sadece öğrenci erişebilir
if (!$auth->isStudent()) {
    Helpers::redirect('../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // Öğrenci istatistiklerini al
    $query = "SELECT 
                (SELECT COUNT(*) FROM user_course_enrollments WHERE user_id = :user_id) as enrolled_courses,
                (SELECT COUNT(*) FROM certificates WHERE user_id = :user_id) as completed_courses,
                (SELECT COUNT(*) FROM user_lesson_progress WHERE user_id = :user_id AND is_completed = TRUE) as completed_lessons";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Devam eden kurslar (kayıtlı olduğu kurslar)
    $query = "SELECT c.*, uce.progress_percentage 
              FROM user_course_enrollments uce 
              JOIN courses c ON uce.course_id = c.id 
              WHERE uce.user_id = :user_id AND uce.completed_at IS NULL 
              ORDER BY uce.enrolled_at DESC 
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $ongoing_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Tamamlanan kurslar
    $query = "SELECT c.*, cert.issued_at 
              FROM certificates cert 
              JOIN courses c ON cert.course_id = c.id 
              WHERE cert.user_id = :user_id 
              ORDER BY cert.issued_at DESC 
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $completed_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // MEVCUT TÜM KURSLARI GÖSTER (kayıtlı olmasa bile)
    $query = "SELECT c.*, 
                     (SELECT COUNT(*) FROM user_course_enrollments WHERE user_id = :user_id AND course_id = c.id) as is_enrolled,
                     (SELECT progress_percentage FROM user_course_enrollments WHERE user_id = :user_id AND course_id = c.id) as progress
              FROM courses c 
              WHERE c.is_published = 1 
              ORDER BY c.created_at DESC 
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $available_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "<!-- Debug: Database error: " . $e->getMessage() . " -->";
    $stats = ['enrolled_courses' => 0, 'completed_courses' => 0, 'completed_lessons' => 0];
    $ongoing_courses = [];
    $completed_courses = [];
    $available_courses = [];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bayi Paneli  Akademi Yönetim Sistemi</title>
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
        .progress {
            height: 8px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <div class="text-center py-4">
                    <i class="fas fa-user-graduate fa-2x text-white"></i>
                    <h5 class="text-white mt-2">Akademi</h5>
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
                        <a href="certificate.php" class="nav-link">
                            <i class="fas fa-certificate me-2"></i>Sertifikalarım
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
                    <h2>Bayi Paneli</h2>
                    <span class="text-muted">Hoş geldiniz, <?php echo $_SESSION['full_name']; ?></span>
                </div>

                <?php Helpers::showFlash(); ?>

                <!-- İstatistik Kartları -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title"><?php echo $stats['enrolled_courses'] ?? 0; ?></h5>
                                        <p class="card-text">Kayıtlı Kurslar</p>
                                    </div>
                                    <i class="fas fa-book fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title"><?php echo $stats['completed_courses'] ?? 0; ?></h5>
                                        <p class="card-text">Tamamlanan Kurslar</p>
                                    </div>
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title"><?php echo $stats['completed_lessons'] ?? 0; ?></h5>
                                        <p class="card-text">Tamamlanan Dersler</p>
                                    </div>
                                    <i class="fas fa-chapter fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Mevcut Kurslar -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Mevcut Kurslar</h5>
                                <a href="courses.php" class="btn btn-sm btn-outline-primary">Tümünü Gör</a>
                            </div>
                            <div class="card-body">
                                <?php if ($available_courses): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($available_courses as $course): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <h6 class="mb-0"><?php echo Helpers::escape($course['title']); ?></h6>
                                                    <?php if ($course['is_enrolled']): ?>
                                                        <span class="badge bg-success">Kayıtlı</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Kayıtlı Değil</span>
                                                    <?php endif; ?>
                                                </div>
                                                <p class="text-muted small"><?php echo Helpers::escape($course['description'] ?? 'Açıklama yok'); ?></p>
                                                <div class="mt-2">
                                                    <?php if ($course['is_enrolled']): ?>
                                                        <a href="course_view.php?course_id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-sm btn-primary">Kursa Devam Et</a>
                                                    <?php else: ?>
                                                        <a href="course_enroll.php?course_id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary">Kursa Kaydol</a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">Henüz hiç kurs bulunmuyor.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Devam Eden Kurslar -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Devam Eden Kurslar</h5>
                                <a href="courses.php" class="btn btn-sm btn-outline-primary">Tümünü Gör</a>
                            </div>
                            <div class="card-body">
                                <?php if ($ongoing_courses): ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($ongoing_courses as $course): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <h6 class="mb-0"><?php echo Helpers::escape($course['title']); ?></h6>
                                                    <span class="badge bg-primary">%<?php echo $course['progress_percentage']; ?></span>
                                                </div>
                                                <div class="progress mb-2">
                                                    <div class="progress-bar" role="progressbar" 
                                                         style="width: <?php echo $course['progress_percentage']; ?>%"
                                                         aria-valuenow="<?php echo $course['progress_percentage']; ?>" 
                                                         aria-valuemin="0" aria-valuemax="100">
                                                    </div>
                                                </div>
                                                <a href="course_view.php?course_id=<?php echo $course['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">Kursa Devam Et</a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">Henüz hiç kursa kayıtlı değilsiniz.</p>
                                    <a href="courses.php" class="btn btn-primary">Kurslara Göz At</a>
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