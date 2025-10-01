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

$error = '';
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Kursları getir
$query = "SELECT id, title FROM courses ORDER BY title";
$stmt = $db->prepare($query);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Dersleri getir
if ($course_id > 0) {
    $query = "SELECT l.*, c.title as course_title 
              FROM lessons l 
              JOIN courses c ON l.course_id = c.id 
              WHERE l.course_id = :course_id 
              ORDER BY l.order_index";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->execute();
    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $query = "SELECT title FROM courses WHERE id = :course_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->execute();
    $current_course = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $lessons = [];
    $current_course = null;
}

// Ders silme
if (isset($_GET['delete'])) {
    $lesson_id = $_GET['delete'];
    
    $query = "DELETE FROM lessons WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $lesson_id);
    
    if ($stmt->execute()) {
        Helpers::setFlash('Ders başarıyla silindi!', 'success');
        Helpers::redirect("lessons.php?course_id=$course_id");
        exit();
    } else {
        $error = 'Ders silinirken hata oluştu.';
    }
}

// Yeni ders ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_lesson'])) {
    if (!CSRF::validateToken('add_lesson', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $course_id = $_POST['course_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $order_index = (int)$_POST['order_index'];
        
        if (empty($title) || $course_id == 0) {
            $error = 'Ders başlığı ve kurs seçimi gereklidir.';
        } else {
            $query = "INSERT INTO lessons (course_id, title, description, order_index) 
                      VALUES (:course_id, :title, :description, :order_index)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':order_index', $order_index);
            
            if ($stmt->execute()) {
                Helpers::setFlash('Ders başarıyla eklendi!', 'success');
                Helpers::redirect("lessons.php?course_id=$course_id");
                exit();
            } else {
                $error = 'Ders eklenirken hata oluştu.';
            }
        }
    }
}

$csrf_token = CSRF::generateToken('add_lesson');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ders Yönetimi - Akademi Yönetim Sistemi</title>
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
                        <a href="lessons.php" class="nav-link active">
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
                    <h2>Ders Yönetimi</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLessonModal">
                        <i class="fas fa-plus me-1"></i> Yeni Ders
                    </button>
                </div>

                <?php Helpers::showFlash(); ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Kurs Seçimi -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Kurs Seçin</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-8">
                                    <select class="form-select" name="course_id" onchange="this.form.submit()">
                                        <option value="">Kurs seçin...</option>
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?php echo $course['id']; ?>" 
                                                <?php echo $course_id == $course['id'] ? 'selected' : ''; ?>>
                                                <?php echo Helpers::escape($course['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($course_id > 0 && $current_course): ?>
                    <!-- Ders Listesi -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                Dersler - <?php echo Helpers::escape($current_course['title']); ?>
                            </h5>
                            <span class="badge bg-primary"><?php echo count($lessons); ?> ders</span>
                        </div>
                        <div class="card-body">
                            <?php if ($lessons): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Sıra</th>
                                                <th>Ders Adı</th>
                                                <th>Açıklama</th>
                                                <th>İşlemler</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($lessons as $lesson): ?>
                                                <tr>
                                                    <td><?php echo $lesson['order_index']; ?></td>
                                                    <td><?php echo Helpers::escape($lesson['title']); ?></td>
                                                    <td><?php echo Helpers::escape($lesson['description']); ?></td>
                                                    <td>
                                                        <a href="videos.php?lesson_id=<?php echo $lesson['id']; ?>" 
                                                           class="btn btn-sm btn-info" title="Videoları Gör">
                                                            <i class="fas fa-video"></i>
                                                        </a>
                                                        <a href="#" class="btn btn-sm btn-warning" title="Düzenle">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="lessons.php?course_id=<?php echo $course_id; ?>&delete=<?php echo $lesson['id']; ?>" 
                                                           class="btn btn-sm btn-danger" 
                                                           onclick="return confirm('Bu dersi silmek istediğinize emin misiniz?')" 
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
                                <p class="text-muted">Bu kursa henüz hiç ders eklenmemiş.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($course_id > 0): ?>
                    <div class="alert alert-warning">Kurs bulunamadı.</div>
                <?php else: ?>
                    <div class="alert alert-info">Lütfen bir kurs seçin.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Yeni Ders Ekleme Modal -->
    <div class="modal fade" id="addLessonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Yeni Ders Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="add_lesson" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="course_id" class="form-label">Kurs *</label>
                            <select class="form-select" id="course_id" name="course_id" required>
                                <option value="">Kurs seçin...</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                        <?php echo $course_id == $course['id'] ? 'selected' : ''; ?>>
                                        <?php echo Helpers::escape($course['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Ders Başlığı *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Ders Açıklaması</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="order_index" class="form-label">Sıra Numarası</label>
                            <input type="number" class="form-control" id="order_index" name="order_index" value="0" min="0">
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" class="btn btn-primary">Kaydet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>