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
$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

// Dersleri getir
$query = "SELECT l.id, l.title, c.title as course_title 
          FROM lessons l 
          JOIN courses c ON l.course_id = c.id 
          ORDER BY c.title, l.order_index";
$stmt = $db->prepare($query);
$stmt->execute();
$lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Videoları getir
if ($lesson_id > 0) {
    $query = "SELECT v.*, l.title as lesson_title, c.title as course_title 
              FROM videos v 
              JOIN lessons l ON v.lesson_id = l.id 
              JOIN courses c ON l.course_id = c.id 
              WHERE v.lesson_id = :lesson_id 
              ORDER BY v.order_index";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':lesson_id', $lesson_id);
    $stmt->execute();
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $query = "SELECT l.title, c.title as course_title 
              FROM lessons l 
              JOIN courses c ON l.course_id = c.id 
              WHERE l.id = :lesson_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':lesson_id', $lesson_id);
    $stmt->execute();
    $current_lesson = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $videos = [];
    $current_lesson = null;
}

// Video silme
if (isset($_GET['delete'])) {
    $video_id = $_GET['delete'];
    
    $query = "DELETE FROM videos WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $video_id);
    
    if ($stmt->execute()) {
        Helpers::setFlash('Video başarıyla silindi!', 'success');
        Helpers::redirect("videos.php?lesson_id=$lesson_id");
        exit();
    } else {
        $error = 'Video silinirken hata oluştu.';
    }
}

// Yeni video ekleme
// Yeni video ekleme kısmını bulun ve şu şekilde güncelleyin:
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_video'])) {
    if (!CSRF::validateToken('add_video', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $lesson_id = $_POST['lesson_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $order_index = (int)$_POST['order_index'];
        $duration = (int)$_POST['duration'];
        
        if (empty($title) || $lesson_id == 0) {
            $error = 'Video başlığı ve ders seçimi gereklidir.';
        } else {
            // Video yükleme işlemini düzeltelim
            $video_path = null;
            if (!empty($_FILES['video_file']['name'])) {
                // Uploads dizini kontrolü
                $target_dir = "../uploads/videos/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                // Dosya uzantısı kontrolü
                $file_extension = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                $allowed_types = ['mp4', 'mov', 'avi', 'webm', 'wmv', 'flv'];
                
                if (!in_array($file_extension, $allowed_types)) {
                    $error = 'Sadece şu video formatları kabul edilir: ' . implode(', ', $allowed_types);
                } elseif ($_FILES['video_file']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Dosya yüklenirken hata oluştu: ' . $_FILES['video_file']['error'];
                } elseif ($_FILES['video_file']['size'] > 500 * 1024 * 1024) { // 500MB limit
                    $error = 'Dosya boyutu 500MB\'dan küçük olmalıdır.';
                } else {
                    // Güvenli dosya adı oluştur
                    $file_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $title) . '.' . $file_extension;
                    $target_path = $target_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['video_file']['tmp_name'], $target_path)) {
                        $video_path = $file_name;
                        
                        // Eğer duration girilmemişse, videonun süresini tahmin et (basit versiyon)
                        if ($duration == 0) {
                            $duration = 3600; // Varsayılan 1 saat (gerçek uygulamada FFmpeg kullanılır)
                        }
                    } else {
                        $error = 'Dosya yüklenirken hata oluştu. Klasör izinlerini kontrol edin.';
                    }
                }
            } else {
                $error = 'Lütfen bir video dosyası seçin.';
            }
            
            if (empty($error)) {
                $query = "INSERT INTO videos (lesson_id, title, description, video_path, duration, order_index) 
                          VALUES (:lesson_id, :title, :description, :video_path, :duration, :order_index)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':lesson_id', $lesson_id);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':video_path', $video_path);
                $stmt->bindParam(':duration', $duration);
                $stmt->bindParam(':order_index', $order_index);
                
                if ($stmt->execute()) {
                    Helpers::setFlash('Video başarıyla eklendi!', 'success');
                    Helpers::redirect("videos.php?lesson_id=$lesson_id");
                    exit();
                } else {
                    $error = 'Video eklenirken hata oluştu.';
                }
            }
        }
    }
}

$csrf_token = CSRF::generateToken('add_video');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Yönetimi - Akademi Yönetim Sistemi</title>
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
                        <a href="videos.php" class="nav-link active">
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
                    <h2>Video Yönetimi</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVideoModal">
                        <i class="fas fa-plus me-1"></i> Yeni Video
                    </button>
                </div>

                <?php Helpers::showFlash(); ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Ders Seçimi -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Ders Seçin</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-8">
                                    <select class="form-select" name="lesson_id" onchange="this.form.submit()">
                                        <option value="">Ders seçin...</option>
                                        <?php foreach ($lessons as $lesson): ?>
                                            <option value="<?php echo $lesson['id']; ?>" 
                                                <?php echo $lesson_id == $lesson['id'] ? 'selected' : ''; ?>>
                                                <?php echo Helpers::escape($lesson['course_title']); ?> - 
                                                <?php echo Helpers::escape($lesson['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($lesson_id > 0 && $current_lesson): ?>
                    <!-- Video Listesi -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                Videolar - <?php echo Helpers::escape($current_lesson['course_title']); ?> - 
                                <?php echo Helpers::escape($current_lesson['title']); ?>
                            </h5>
                            <span class="badge bg-primary"><?php echo count($videos); ?> video</span>
                        </div>
                        <div class="card-body">
                            <?php if ($videos): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Sıra</th>
                                                <th>Video Adı</th>
                                                <th>Süre</th>
                                                <th>Açıklama</th>
                                                <th>İşlemler</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($videos as $video): ?>
                                                <tr>
                                                    <td><?php echo $video['order_index']; ?></td>
                                                    <td><?php echo Helpers::escape($video['title']); ?></td>
                                                    <td><?php echo Helpers::formatDuration($video['duration']); ?></td>
                                                    <td><?php echo Helpers::escape($video['description']); ?></td>
                                                    <td>
                                                        <a href="exams.php?video_id=<?php echo $video['id']; ?>" 
                                                           class="btn btn-sm btn-info" title="Sınav Soruları">
                                                            <i class="fas fa-tasks"></i>
                                                        </a>
                                                        <a href="#" class="btn btn-sm btn-warning" title="Düzenle">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="videos.php?lesson_id=<?php echo $lesson_id; ?>&delete=<?php echo $video['id']; ?>" 
                                                           class="btn btn-sm btn-danger" 
                                                           onclick="return confirm('Bu videoyu silmek istediğinize emin misiniz?')" 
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
                                <p class="text-muted">Bu derse henüz hiç video eklenmemiş.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($lesson_id > 0): ?>
                    <div class="alert alert-warning">Ders bulunamadı.</div>
                <?php else: ?>
                    <div class="alert alert-info">Lütfen bir ders seçin.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Yeni Video Ekleme Modal -->
    <div class="modal fade" id="addVideoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Yeni Video Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="add_video" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="lesson_id" class="form-label">Ders *</label>
                            <select class="form-select" id="lesson_id" name="lesson_id" required>
                                <option value="">Ders seçin...</option>
                                <?php foreach ($lessons as $lesson): ?>
                                    <option value="<?php echo $lesson['id']; ?>" 
                                        <?php echo $lesson_id == $lesson['id'] ? 'selected' : ''; ?>>
                                        <?php echo Helpers::escape($lesson['course_title']); ?> - 
                                        <?php echo Helpers::escape($lesson['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Video Başlığı *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Video Açıklaması</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
    <label for="video_file" class="form-label">Video Dosyası *</label>
    <input type="file" class="form-control" id="video_file" name="video_file" 
           accept=".mp4,.avi,.mov,.webm,.wmv,.flv" required>
    <div class="form-text">
        Desteklenen formatlar: MP4, AVI, MOV, WEBM, WMV, FLV (Max: 500MB)
    </div>
</div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="duration" class="form-label">Süre (saniye)</label>
                                    <input type="number" class="form-control" id="duration" name="duration" value="0" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="order_index" class="form-label">Sıra Numarası</label>
                                    <input type="number" class="form-control" id="order_index" name="order_index" value="0" min="0">
                                </div>
                            </div>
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