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
$video_id = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;

// Videoları getir
$query = "SELECT v.id, v.title, l.title as lesson_title, c.title as course_title 
          FROM videos v 
          JOIN lessons l ON v.lesson_id = l.id 
          JOIN courses c ON l.course_id = c.id 
          ORDER BY c.title, l.title, v.order_index";
$stmt = $db->prepare($query);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Soruları getir
if ($video_id > 0) {
    $query = "SELECT eq.*, v.title as video_title 
              FROM exam_questions eq 
              JOIN videos v ON eq.video_id = v.id 
              WHERE eq.video_id = :video_id 
              ORDER BY eq.id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':video_id', $video_id);
    $stmt->execute();
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $query = "SELECT v.title, l.title as lesson_title, c.title as course_title 
              FROM videos v 
              JOIN lessons l ON v.lesson_id = l.id 
              JOIN courses c ON l.course_id = c.id 
              WHERE v.id = :video_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':video_id', $video_id);
    $stmt->execute();
    $current_video = $stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $questions = [];
    $current_video = null;
}

// Soru silme
if (isset($_GET['delete'])) {
    $question_id = $_GET['delete'];
    
    $query = "DELETE FROM exam_questions WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $question_id);
    
    if ($stmt->execute()) {
        Helpers::setFlash('Soru başarıyla silindi!', 'success');
        Helpers::redirect("exams.php?video_id=$video_id");
        exit();
    } else {
        $error = 'Soru silinirken hata oluştu.';
    }
}

// Yeni soru ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    if (!CSRF::validateToken('add_question', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $video_id = $_POST['video_id'];
        $question = trim($_POST['question']);
        $option_a = trim($_POST['option_a']);
        $option_b = trim($_POST['option_b']);
        $option_c = trim($_POST['option_c']);
        $option_d = trim($_POST['option_d']);
        $correct_answer = $_POST['correct_answer'];
        
        if (empty($question) || empty($option_a) || empty($option_b) || empty($correct_answer) || $video_id == 0) {
            $error = 'Tüm zorunlu alanları doldurun.';
        } else {
            $query = "INSERT INTO exam_questions (video_id, question, option_a, option_b, option_c, option_d, correct_answer) 
                      VALUES (:video_id, :question, :option_a, :option_b, :option_c, :option_d, :correct_answer)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':video_id', $video_id);
            $stmt->bindParam(':question', $question);
            $stmt->bindParam(':option_a', $option_a);
            $stmt->bindParam(':option_b', $option_b);
            $stmt->bindParam(':option_c', $option_c);
            $stmt->bindParam(':option_d', $option_d);
            $stmt->bindParam(':correct_answer', $correct_answer);
            
            if ($stmt->execute()) {
                Helpers::setFlash('Soru başarıyla eklendi!', 'success');
                Helpers::redirect("exams.php?video_id=$video_id");
                exit();
            } else {
                $error = 'Soru eklenirken hata oluştu.';
            }
        }
    }
}

$csrf_token = CSRF::generateToken('add_question');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sınav Yönetimi - Akademi Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background-color: #212529; }
        .sidebar .nav-link { color: #adb5bd; padding: 0.75rem 1rem; }
        .sidebar .nav-link:hover { color: #fff; background-color: #495057; }
        .sidebar .nav-link.active { color: #fff; background-color: #0d6efd; }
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
                    <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                    <li class="nav-item"><a href="courses.php" class="nav-link"><i class="fas fa-book me-2"></i>Kurslar</a></li>
                    <li class="nav-item"><a href="lessons.php" class="nav-link"><i class="fas fa-chapter me-2"></i>Dersler</a></li>
                    <li class="nav-item"><a href="videos.php" class="nav-link"><i class="fas fa-video me-2"></i>Videolar</a></li>
                    <li class="nav-item"><a href="exams.php" class="nav-link active"><i class="fas fa-tasks me-2"></i>Sınavlar</a></li>
                    <li class="nav-item"><a href="certificates.php" class="nav-link"><i class="fas fa-certificate me-2"></i>Sertifikalar</a></li>
                    <li class="nav-item mt-3"><a href="../logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Çıkış Yap</a></li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Sınav Yönetimi</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
                        <i class="fas fa-plus me-1"></i> Yeni Soru
                    </button>
                </div>

                <?php Helpers::showFlash(); ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <!-- Video Seçimi -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Video Seçin</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-8">
                                    <select class="form-select" name="video_id" onchange="this.form.submit()">
                                        <option value="">Video seçin...</option>
                                        <?php foreach ($videos as $video): ?>
                                            <option value="<?php echo $video['id']; ?>" 
                                                <?php echo $video_id == $video['id'] ? 'selected' : ''; ?>>
                                                <?php echo Helpers::escape($video['course_title']); ?> - 
                                                <?php echo Helpers::escape($video['lesson_title']); ?> - 
                                                <?php echo Helpers::escape($video['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($video_id > 0 && $current_video): ?>
                    <!-- Soru Listesi -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                Sınav Soruları - <?php echo Helpers::escape($current_video['course_title']); ?> - 
                                <?php echo Helpers::escape($current_video['lesson_title']); ?> - 
                                <?php echo Helpers::escape($current_video['title']); ?>
                            </h5>
                            <span class="badge bg-primary"><?php echo count($questions); ?> soru</span>
                        </div>
                        <div class="card-body">
                            <?php if ($questions): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Soru</th>
                                                <th>Seçenekler</th>
                                                <th>Doğru Cevap</th>
                                                <th>İşlemler</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($questions as $q): ?>
                                                <tr>
                                                    <td><?php echo Helpers::escape($q['question']); ?></td>
                                                    <td>
                                                        <small>
                                                            A) <?php echo Helpers::escape($q['option_a']); ?><br>
                                                            B) <?php echo Helpers::escape($q['option_b']); ?><br>
                                                            <?php if (!empty($q['option_c'])): ?>
                                                                C) <?php echo Helpers::escape($q['option_c']); ?><br>
                                                            <?php endif; ?>
                                                            <?php if (!empty($q['option_d'])): ?>
                                                                D) <?php echo Helpers::escape($q['option_d']); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success">
                                                            <?php echo strtoupper($q['correct_answer']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="exams.php?video_id=<?php echo $video_id; ?>&delete=<?php echo $q['id']; ?>" 
                                                           class="btn btn-sm btn-danger" 
                                                           onclick="return confirm('Bu soruyu silmek istediğinize emin misiniz?')" 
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
                                <div class="text-center py-4">
                                    <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Henüz soru eklenmemiş</h5>
                                    <p class="text-muted">Bu video için henüz hiç soru eklenmemiş.</p>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
                                        <i class="fas fa-plus me-1"></i> İlk Soruyu Ekle
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($video_id > 0): ?>
                    <div class="alert alert-warning">Video bulunamadı.</div>
                <?php else: ?>
                    <div class="alert alert-info">Lütfen bir video seçin.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Yeni Soru Ekleme Modal -->
    <div class="modal fade" id="addQuestionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Yeni Soru Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="add_question" value="1">
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="video_id" class="form-label">Video *</label>
                            <select class="form-select" id="video_id" name="video_id" required>
                                <option value="">Video seçin...</option>
                                <?php foreach ($videos as $video): ?>
                                    <option value="<?php echo $video['id']; ?>" 
                                        <?php echo $video_id == $video['id'] ? 'selected' : ''; ?>>
                                        <?php echo Helpers::escape($video['course_title']); ?> - 
                                        <?php echo Helpers::escape($video['lesson_title']); ?> - 
                                        <?php echo Helpers::escape($video['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="question" class="form-label">Soru *</label>
                            <textarea class="form-control" id="question" name="question" rows="3" required placeholder="Soru metnini yazın..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="option_a" class="form-label">A Seçeneği *</label>
                                    <input type="text" class="form-control" id="option_a" name="option_a" required placeholder="A seçeneğini yazın">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="option_b" class="form-label">B Seçeneği *</label>
                                    <input type="text" class="form-control" id="option_b" name="option_b" required placeholder="B seçeneğini yazın">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="option_c" class="form-label">C Seçeneği</label>
                                    <input type="text" class="form-control" id="option_c" name="option_c" placeholder="C seçeneğini yazın (opsiyonel)">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="option_d" class="form-label">D Seçeneği</label>
                                    <input type="text" class="form-control" id="option_d" name="option_d" placeholder="D seçeneğini yazın (opsiyonel)">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="correct_answer" class="form-label">Doğru Cevap *</label>
                            <select class="form-select" id="correct_answer" name="correct_answer" required>
                                <option value="">Seçiniz...</option>
                                <option value="a">A</option>
                                <option value="b">B</option>
                                <option value="c">C</option>
                                <option value="d">D</option>
                            </select>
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