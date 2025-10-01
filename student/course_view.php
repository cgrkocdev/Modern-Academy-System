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
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id == 0) {
    Helpers::redirect('courses.php');
    exit();
}

// Kurs bilgilerini al
$query = "SELECT c.*, u.full_name as instructor_name 
          FROM courses c 
          LEFT JOIN users u ON c.instructor_id = u.id 
          WHERE c.id = :course_id AND c.is_published = TRUE";
$stmt = $db->prepare($query);
$stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    Helpers::setFlash('Kurs bulunamadı.', 'danger');
    Helpers::redirect('courses.php');
    exit();
}

// Öğrencinin bu kursa kayıtlı olup olmadığını kontrol et
$query = "SELECT id FROM user_course_enrollments WHERE user_id = :user_id AND course_id = :course_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':course_id', $course_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    Helpers::setFlash('Bu kursa kayıtlı değilsiniz.', 'danger');
    Helpers::redirect('courses.php');
    exit();
}

// Dersleri ve ilerlemeyi getir
$query = "SELECT l.*, 
          (SELECT COUNT(*) FROM videos WHERE lesson_id = l.id) as video_count,
          (SELECT COUNT(*) FROM user_lesson_progress WHERE user_id = :user_id AND lesson_id = l.id AND is_completed = TRUE) as completed
          FROM lessons l 
          WHERE l.course_id = :course_id 
          ORDER BY l.order_index";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Toplam ilerleme yüzdesini hesapla
$total_lessons = count($lessons);
$completed_lessons = 0;
foreach ($lessons as $lesson) {
    if ($lesson['completed'] > 0) {
        $completed_lessons++;
    }
}
$progress_percentage = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100, 2) : 0;

// İlerlemeyi güncelle
if ($total_lessons > 0 && $completed_lessons == $total_lessons) {
    // Kursu tamamlandı olarak işaretle
    $query = "UPDATE user_course_enrollments SET completed_at = NOW(), progress_percentage = 100 
              WHERE user_id = :user_id AND course_id = :course_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->execute();
    
    // Sertifika oluştur (eğer yoksa)
    $query = "SELECT id FROM certificates WHERE user_id = :user_id AND course_id = :course_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $certificate_code = strtoupper(uniqid('CERT_'));
        $query = "INSERT INTO certificates (user_id, course_id, certificate_code) 
                  VALUES (:user_id, :course_id, :certificate_code)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->bindParam(':certificate_code', $certificate_code);
        $stmt->execute();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Helpers::escape($course['title']); ?> - Akademi Yönetim Sistemi</title>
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
        .progress {
            height: 8px;
        }
        .lesson-item {
            border-left: 4px solid #dee2e6;
            transition: border-color 0.3s;
        }
        .lesson-item.completed {
            border-left-color: #198754;
        }
        .lesson-item:hover {
            background-color: #f8f9fa;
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
                    <h5 class="text-white mt-2"> Akademi</h5>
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
                    <h2><?php echo Helpers::escape($course['title']); ?></h2>
                    <span class="badge bg-primary">%<?php echo $progress_percentage; ?> Tamamlandı</span>
                </div>

                <?php Helpers::showFlash(); ?>

                <!-- Kurs Bilgileri -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5 class="card-title">Kurs Açıklaması</h5>
                                <p class="card-text"><?php echo nl2br(Helpers::escape($course['description'])); ?></p>
                                <p class="text-muted">
                                    <i class="fas fa-user-tie me-1"></i>
                                    Eğitmen: <?php echo Helpers::escape($course['instructor_name'] ?? 'Admin'); ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6>Kurs İlerlemesi</h6>
                                        <div class="progress mb-2">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $progress_percentage; ?>%"
                                                 aria-valuenow="<?php echo $progress_percentage; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo $completed_lessons; ?> / <?php echo $total_lessons; ?> ders tamamlandı
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ders Listesi -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Dersler</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($lessons): ?>
                            <div class="list-group">
                                <?php foreach ($lessons as $lesson): ?>
                                    <div class="list-group-item lesson-item <?php echo $lesson['completed'] > 0 ? 'completed' : ''; ?>">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo Helpers::escape($lesson['title']); ?></h6>
                                                <p class="mb-1 text-muted"><?php echo Helpers::escape($lesson['description']); ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-video me-1"></i>
                                                    <?php echo $lesson['video_count']; ?> video
                                                </small>
                                            </div>
                                            <div>
                                                <?php if ($lesson['completed'] > 0): ?>
                                                    <span class="badge bg-success me-2">
                                                        <i class="fas fa-check me-1"></i> Tamamlandı
                                                    </span>
                                                <?php endif; ?>
                                                <a href="video.php?lesson_id=<?php echo $lesson['id']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-play me-1"></i>
                                                    <?php echo $lesson['completed'] > 0 ? 'Tekrar İzle' : 'Derse Başla'; ?>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Bu kursa henüz hiç ders eklenmemiş.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($progress_percentage == 100): ?>
                    <div class="text-center mt-4">
                        <div class="alert alert-success">
                            <h5><i class="fas fa-trophy me-2"></i> Tebrikler!</h5>
                            <p>Bu kursu başarıyla tamamladınız. Sertifikanızı görüntüleyebilirsiniz.</p>
                            <a href="certificate.php?course_id=<?php echo $course_id; ?>" class="btn btn-success">
                                <i class="fas fa-certificate me-1"></i> Sertifikayı Görüntüle
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>