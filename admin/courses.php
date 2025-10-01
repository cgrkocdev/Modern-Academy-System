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
$success = '';

// Kurs silme
if (isset($_GET['delete'])) {
    $course_id = $_GET['delete'];
    
    $query = "DELETE FROM courses WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $course_id);
    
    if ($stmt->execute()) {
        Helpers::setFlash('Kurs başarıyla silindi!', 'success');
        Helpers::redirect('courses.php');
        exit();
    } else {
        $error = 'Kurs silinirken hata oluştu.';
    }
}

// Yeni kurs ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    if (!CSRF::validateToken('add_course', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $instructor_id = $_POST['instructor_id'] ?: null;
        
        if (empty($title)) {
            $error = 'Kurs başlığı gereklidir.';
        } else {
            // Thumbnail yükleme
            $thumbnail = null;
            if (!empty($_FILES['thumbnail']['name'])) {
                $upload = Helpers::uploadFile($_FILES['thumbnail'], '../uploads/images/', ['jpg', 'jpeg', 'png', 'gif']);
                if ($upload['success']) {
                    $thumbnail = $upload['file_name'];
                } else {
                    $error = $upload['message'];
                }
            }
            
            if (empty($error)) {
                $query = "INSERT INTO courses (title, description, instructor_id, thumbnail) 
                          VALUES (:title, :description, :instructor_id, :thumbnail)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':instructor_id', $instructor_id);
                $stmt->bindParam(':thumbnail', $thumbnail);
                
                if ($stmt->execute()) {
                    Helpers::setFlash('Kurs başarıyla eklendi!', 'success');
                    Helpers::redirect('courses.php');
                    exit();
                } else {
                    $error = 'Kurs eklenirken hata oluştu.';
                }
            }
        }
    }
}

// Eğitmenleri getir
$query = "SELECT id, full_name FROM users WHERE role = 'admin'";
$stmt = $db->prepare($query);
$stmt->execute();
$instructors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kursları getir
$query = "SELECT c.*, u.full_name as instructor_name 
          FROM courses c 
          LEFT JOIN users u ON c.instructor_id = u.id 
          ORDER BY c.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf_token = CSRF::generateToken('add_course');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kurs Yönetimi - Akademi Yönetim Sistemi</title>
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
        .course-thumb {
            width: 100px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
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
                        <a href="courses.php" class="nav-link active">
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
                    <h2>Kurs Yönetimi</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                        <i class="fas fa-plus me-1"></i> Yeni Kurs
                    </button>
                </div>

                <?php Helpers::showFlash(); ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Kurs Listesi -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Tüm Kurslar</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($courses): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Görsel</th>
                                            <th>Kurs Adı</th>
                                            <th>Eğitmen</th>
                                            <th>Durum</th>
                                            <th>İşlemler</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($courses as $course): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($course['thumbnail']): ?>
                                                        <img src="../uploads/images/<?php echo $course['thumbnail']; ?>" 
                                                             class="course-thumb" alt="Kurs Görseli">
                                                    <?php else: ?>
                                                        <div class="course-thumb bg-secondary d-flex align-items-center justify-content-center">
                                                            <i class="fas fa-book text-white"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo Helpers::escape($course['title']); ?></td>
                                                <td><?php echo Helpers::escape($course['instructor_name'] ?? 'Admin'); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $course['is_published'] ? 'bg-success' : 'bg-warning'; ?>">
                                                        <?php echo $course['is_published'] ? 'Yayında' : 'Taslak'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="lessons.php?course_id=<?php echo $course['id']; ?>" 
                                                       class="btn btn-sm btn-info" title="Dersleri Gör">
                                                        <i class="fas fa-chapter"></i>
                                                    </a>
                                                    <a href="#" class="btn btn-sm btn-warning" title="Düzenle">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="courses.php?delete=<?php echo $course['id']; ?>" 
                                                       class="btn btn-sm btn-danger" 
                                                       onclick="return confirm('Bu kursu silmek istediğinize emin misiniz?')" 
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
                            <p class="text-muted">Henüz hiç kurs bulunmamaktadır.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Yeni Kurs Ekleme Modal -->
    <div class="modal fade" id="addCourseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Yeni Kurs Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="add_course" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="title" class="form-label">Kurs Başlığı *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Kurs Açıklaması</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="instructor_id" class="form-label">Eğitmen</label>
                            <select class="form-select" id="instructor_id" name="instructor_id">
                                <option value="">Admin</option>
                                <?php foreach ($instructors as $instructor): ?>
                                    <option value="<?php echo $instructor['id']; ?>">
                                        <?php echo Helpers::escape($instructor['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="thumbnail" class="form-label">Kurs Görseli</label>
                            <input type="file" class="form-control" id="thumbnail" name="thumbnail" accept="image/*">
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