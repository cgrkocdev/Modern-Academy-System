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

// Tüm kursları getir (yayında olanlar)
$query = "SELECT c.*, u.full_name as instructor_name, 
          (SELECT COUNT(*) FROM user_course_enrollments WHERE user_id = :user_id AND course_id = c.id) as is_enrolled
          FROM courses c 
          LEFT JOIN users u ON c.instructor_id = u.id 
          WHERE c.is_published = TRUE 
          ORDER BY c.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kursa kayıt olma
if (isset($_GET['enroll'])) {
    $course_id = (int)$_GET['enroll'];
    
    // Önceden kayıtlı mı kontrol et
    $query = "SELECT id FROM user_course_enrollments WHERE user_id = :user_id AND course_id = :course_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $query = "INSERT INTO user_course_enrollments (user_id, course_id) VALUES (:user_id, :course_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':course_id', $course_id);
        
        if ($stmt->execute()) {
            Helpers::setFlash('Kursa başarıyla kaydoldunuz!', 'success');
            Helpers::redirect('courses.php');
            exit();
        } else {
            $error = 'Kursa kayıt olurken hata oluştu.';
        }
    } else {
        Helpers::setFlash('Zaten bu kursa kayıtlısınız.', 'info');
        Helpers::redirect('courses.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kurslar - Akademi Yönetim Sistemi</title>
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
        .course-card {
            transition: transform 0.3s;
            height: 100%;
        }
        .course-card:hover {
            transform: translateY(-5px);
        }
        .course-thumb {
            height: 200px;
            object-fit: cover;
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
                        <a href="courses.php" class="nav-link active">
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
                    <h2>Tüm Kurslar</h2>
                </div>

                <?php Helpers::showFlash(); ?>

                <!-- Kurs Listesi -->
                <div class="row">
                    <?php if ($courses): ?>
                        <?php foreach ($courses as $course): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card course-card shadow">
                                    <?php if ($course['thumbnail']): ?>
                                        <img src="../uploads/images/<?php echo $course['thumbnail']; ?>" 
                                             class="card-img-top course-thumb" alt="<?php echo Helpers::escape($course['title']); ?>">
                                    <?php else: ?>
                                        <div class="course-thumb bg-secondary d-flex align-items-center justify-content-center">
                                            <i class="fas fa-book fa-3x text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo Helpers::escape($course['title']); ?></h5>
                                        <p class="card-text text-muted">
                                            <small>
                                                <i class="fas fa-user-tie me-1"></i>
                                                <?php echo Helpers::escape($course['instructor_name'] ?? 'Admin'); ?>
                                            </small>
                                        </p>
                                        <p class="card-text">
                                            <?php echo strlen($course['description']) > 100 ? 
                                                substr($course['description'], 0, 100) . '...' : 
                                                $course['description']; ?>
                                        </p>
                                    </div>
                                    
                                    <div class="card-footer">
                                        <?php if ($course['is_enrolled']): ?>
                                            <a href="course_view.php?course_id=<?php echo $course['id']; ?>" 
                                               class="btn btn-success w-100">
                                                <i class="fas fa-play-circle me-1"></i> Kursa Devam Et
                                            </a>
                                        <?php else: ?>
                                            <a href="courses.php?enroll=<?php echo $course['id']; ?>" 
                                               class="btn btn-primary w-100"
                                               onclick="return confirm('Bu kursa kaydolmak istediğinize emin misiniz?')">
                                                <i class="fas fa-plus me-1"></i> Kursa Kaydol
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Henüz hiç kurs bulunmamaktadır.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>