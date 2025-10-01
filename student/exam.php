<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_once '../inc/csrf.php';
require_once '../inc/helpers.php';

// Sadece öğrenci erişebilir
if (!$auth->isStudent()) {
    Helpers::redirect('../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$video_id = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;

if ($video_id == 0) {
    Helpers::redirect('courses.php');
    exit();
}

// Video bilgilerini al
$query = "SELECT v.*, l.title as lesson_title, l.id as lesson_id, c.title as course_title, c.id as course_id
          FROM videos v 
          JOIN lessons l ON v.lesson_id = l.id 
          JOIN courses c ON l.course_id = c.id 
          WHERE v.id = :video_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':video_id', $video_id);
$stmt->execute();
$video = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$video) {
    Helpers::setFlash('Video bulunamadı.', 'danger');
    Helpers::redirect('courses.php');
    exit();
}

// Öğrencinin bu kursa kayıtlı olup olmadığını kontrol et
$query = "SELECT id FROM user_course_enrollments WHERE user_id = :user_id AND course_id = :course_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':course_id', $video['course_id']);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    Helpers::setFlash('Bu sınava erişim izniniz yok.', 'danger');
    Helpers::redirect('courses.php');
    exit();
}

// Sınav sorularını getir
$query = "SELECT * FROM exam_questions WHERE video_id = :video_id ORDER BY RAND()";
$stmt = $db->prepare($query);
$stmt->bindParam(':video_id', $video_id);
$stmt->execute();
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($questions)) {
    Helpers::setFlash('Bu video için henüz sınav soruları eklenmemiş.', 'warning');
    Helpers::redirect("video.php?lesson_id={$video['lesson_id']}");
    exit();
}

$error = '';
$success = '';
$score = 0;
$correct_answers = 0;
$total_questions = count($questions);
$certificate_created = false;

// Sınavı değerlendir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CSRF::validateToken('exam', $_POST['csrf_token'])) {
        $error = 'Geçersiz CSRF token. Lütfen tekrar deneyin.';
    } else {
        $correct_answers = 0;
        $total_questions = count($questions);
        
        // Cevapları kontrol et
        foreach ($questions as $question) {
            $answer_key = 'question_' . $question['id'];
            if (isset($_POST[$answer_key]) && $_POST[$answer_key] === $question['correct_answer']) {
                $correct_answers++;
            }
        }
        
        $score = round(($correct_answers / $total_questions) * 100, 2);
        
        // Sınav sonucunu kaydet
        $query = "INSERT INTO user_exam_results (user_id, video_id, score, total_questions, correct_answers) 
                  VALUES (:user_id, :video_id, :score, :total_questions, :correct_answers) 
                  ON DUPLICATE KEY UPDATE score = :score, total_questions = :total_questions, 
                  correct_answers = :correct_answers, taken_at = NOW()";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':video_id', $video_id);
        $stmt->bindParam(':score', $score);
        $stmt->bindParam(':total_questions', $total_questions);
        $stmt->bindParam(':correct_answers', $correct_answers);
        
        if ($stmt->execute()) {
            $success = "Sınav tamamlandı! Puanınız: %$score";
            
            // Başarılıysa (70 ve üzeri) ders ilerlemesini güncelle
            if ($score >= 70) {
                // Bu video için ders ilerlemesini güncelle
                $query = "INSERT INTO user_lesson_progress (user_id, lesson_id, is_completed, completed_at, last_video_watched) 
                          VALUES (:user_id, :lesson_id, TRUE, NOW(), :video_id)
                          ON DUPLICATE KEY UPDATE is_completed = TRUE, completed_at = NOW(), last_video_watched = :video_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':lesson_id', $video['lesson_id']);
                $stmt->bindParam(':video_id', $video_id);
                $stmt->execute();
                
                // Kurs tamamlama kontrolü ve sertifika oluşturma
                $certificate_created = checkCourseCompletion($user_id, $video['course_id'], $db);
                
                if ($certificate_created) {
                    $success .= " 🎉 Tebrikler! Kursu tamamladınız ve sertifikanız oluşturuldu.";
                }
            }
        } else {
            $error = 'Sınav sonucu kaydedilirken hata oluştu.';
        }
    }
}

// Kurs tamamlama kontrolü fonksiyonu
function checkCourseCompletion($user_id, $course_id, $db) {
    // 1. Kursun tüm derslerini al
    $query = "SELECT l.id FROM lessons l WHERE l.course_id = :course_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->execute();
    $lessons = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($lessons)) {
        return false;
    }
    
    // 2. Her dersin tüm videolarının sınavlarının geçilip geçilmediğini kontrol et
    $completed_lessons = 0;
    
    foreach ($lessons as $lesson_id) {
        // Dersin videolarını al
        $query = "SELECT id FROM videos WHERE lesson_id = :lesson_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':lesson_id', $lesson_id);
        $stmt->execute();
        $videos = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($videos)) {
            continue;
        }
        
        // Bu dersin tüm videoları geçilmiş mi?
        $all_videos_passed = true;
        foreach ($videos as $video_id) {
            $query = "SELECT score FROM user_exam_results 
                      WHERE user_id = :user_id AND video_id = :video_id AND score >= 70";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':video_id', $video_id);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                $all_videos_passed = false;
                break;
            }
        }
        
        if ($all_videos_passed) {
            $completed_lessons++;
            
            // Ders tamamlandı olarak işaretle
            $query = "INSERT INTO user_lesson_progress (user_id, lesson_id, is_completed, completed_at) 
                      VALUES (:user_id, :lesson_id, TRUE, NOW())
                      ON DUPLICATE KEY UPDATE is_completed = TRUE, completed_at = NOW()";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':lesson_id', $lesson_id);
            $stmt->execute();
        }
    }
    
    // 3. Tüm dersler tamamlandı mı?
    if ($completed_lessons == count($lessons)) {
        // Sertifika oluştur (eğer yoksa)
        $query = "SELECT id FROM certificates WHERE user_id = :user_id AND course_id = :course_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            $certificate_code = 'CERT_' . strtoupper(uniqid()) . '_' . $user_id . '_' . $course_id;
            
            $query = "INSERT INTO certificates (user_id, course_id, certificate_code) 
                      VALUES (:user_id, :course_id, :certificate_code)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->bindParam(':certificate_code', $certificate_code);
            
            if ($stmt->execute()) {
                // Kurs tamamlama tarihini güncelle
                $query = "UPDATE user_course_enrollments 
                          SET completed_at = NOW(), progress_percentage = 100 
                          WHERE user_id = :user_id AND course_id = :course_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->execute();
                
                return true;
            }
        }
    }
    
    return false;
}

$csrf_token = CSRF::generateToken('exam');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sınav - <?php echo Helpers::escape($video['title']); ?> - Akademi Yönetim Sistemi</title>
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
        .question-card {
            border-left: 4px solid #0d6efd;
            margin-bottom: 1.5rem;
            transition: transform 0.2s;
        }
        .question-card:hover {
            transform: translateY(-2px);
        }
        .options-list {
            list-style-type: none;
            padding: 0;
        }
        .options-list li {
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .options-list li:hover {
            background-color: #f8f9fa;
            border-color: #0d6efd;
        }
        .options-list li.selected {
            background-color: #e3f2fd;
            border-color: #0d6efd;
            box-shadow: 0 2px 5px rgba(13, 110, 253, 0.2);
        }
        .result-card {
            text-align: center;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .score-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: bold;
            margin: 0 auto 1.5rem;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .progress-bar {
            transition: width 0.5s ease-in-out;
        }
        .certificate-badge {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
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
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="courses.php">Kurslar</a></li>
                        <li class="breadcrumb-item"><a href="course_view.php?course_id=<?php echo $video['course_id']; ?>"><?php echo Helpers::escape($video['course_title']); ?></a></li>
                        <li class="breadcrumb-item"><a href="video.php?lesson_id=<?php echo $video['lesson_id']; ?>"><?php echo Helpers::escape($video['lesson_title']); ?></a></li>
                        <li class="breadcrumb-item active">Sınav: <?php echo Helpers::escape($video['title']); ?></li>
                    </ol>
                </nav>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="card result-card mb-4 border-0">
                        <div class="card-body py-5">
                            <?php
                            $bg_color = $score >= 70 ? 'bg-success' : 'bg-danger';
                            $icon = $score >= 70 ? 'fa-trophy' : 'fa-times-circle';
                            ?>
                            <div class="score-circle <?php echo $bg_color; ?> text-white">
                                <i class="fas <?php echo $icon; ?> me-2"></i>%<?php echo $score; ?>
                            </div>
                            
                            <h3 class="mb-3"><?php echo $score >= 70 ? '🎉 Tebrikler! Sınavı Geçtiniz' : '❌ Maalesef, Sınavı Geçemediniz'; ?></h3>
                            
                            <div class="row justify-content-center mb-4">
                                <div class="col-md-6">
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar <?php echo $score >= 70 ? 'bg-success' : 'bg-danger'; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $score; ?>%"
                                             aria-valuenow="<?php echo $score; ?>" 
                                             aria-valuemin="0" aria-valuemax="100">
                                            %<?php echo $score; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <p class="lead"><?php echo $success; ?></p>
                            <p class="text-muted h5">
                                <i class="fas fa-check-circle text-success me-1"></i>
                                <?php echo $correct_answers; ?> / <?php echo $total_questions; ?> doğru cevap
                            </p>

                            <?php if ($score >= 70 && $certificate_created): ?>
                                <div class="alert alert-success mt-4 certificate-badge">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-certificate fa-2x me-3"></i>
                                        <div>
                                            <h5 class="alert-heading mb-1">🏆 Sertifikanız Hazır!</h5>
                                            <p class="mb-0">Kursu başarıyla tamamladınız. Sertifikanızı hemen görüntüleyin.</p>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <a href="certificate.php?course_id=<?php echo $video['course_id']; ?>" class="btn btn-success btn-lg">
                                            <i class="fas fa-award me-2"></i>Sertifikamı Görüntüle
                                        </a>
                                    </div>
                                </div>
                            <?php elseif ($score >= 70): ?>
                                <div class="alert alert-info mt-3">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Sınavı geçtiniz! Kursu tamamlamak için diğer derslere devam edin.
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-4">
                                <a href="video.php?lesson_id=<?php echo $video['lesson_id']; ?>" class="btn btn-outline-primary btn-lg me-3">
                                    <i class="fas fa-arrow-left me-1"></i> Videoya Dön
                                </a>
                                <?php if ($score < 70): ?>
                                    <a href="exam.php?video_id=<?php echo $video_id; ?>" class="btn btn-warning btn-lg">
                                        <i class="fas fa-redo me-1"></i> Sınavı Tekrarla
                                    </a>
                                <?php else: ?>
                                    <a href="course_view.php?course_id=<?php echo $video['course_id']; ?>" class="btn btn-success btn-lg">
                                        <i class="fas fa-book me-1"></i> Kursa Devam Et
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($success)): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-tasks me-2"></i>
                                <?php echo Helpers::escape($video['title']); ?> - Sınav
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info border-0">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle fa-2x me-3"></i>
                                    <div>
                                        <h6 class="alert-heading mb-1">Sınav Bilgilendirmesi</h6>
                                        <p class="mb-0">
                                            Bu sınavda <strong><?php echo count($questions); ?> soru</strong> bulunmaktadır. 
                                            Geçmek için en az <strong>%70 başarı</strong> gerekir. 
                                            Süre sınırı yoktur.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="" id="examForm">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                
                                <?php foreach ($questions as $index => $question): ?>
                                    <div class="card question-card shadow-sm">
                                        <div class="card-body">
                                            <h6 class="card-title text-primary">
                                                <span class="badge bg-primary me-2"><?php echo $index + 1; ?></span>
                                                <?php echo Helpers::escape($question['question']); ?>
                                            </h6>
                                            
                                            <ul class="options-list mt-3">
                                                <li onclick="selectOption(this, 'question_<?php echo $question['id']; ?>', 'a')">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" 
                                                               name="question_<?php echo $question['id']; ?>" 
                                                               id="q<?php echo $question['id']; ?>_a" value="a" required>
                                                        <label class="form-check-label w-100" for="q<?php echo $question['id']; ?>_a">
                                                            <strong>A)</strong> <?php echo Helpers::escape($question['option_a']); ?>
                                                        </label>
                                                    </div>
                                                </li>
                                                <li onclick="selectOption(this, 'question_<?php echo $question['id']; ?>', 'b')">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" 
                                                               name="question_<?php echo $question['id']; ?>" 
                                                               id="q<?php echo $question['id']; ?>_b" value="b">
                                                        <label class="form-check-label w-100" for="q<?php echo $question['id']; ?>_b">
                                                            <strong>B)</strong> <?php echo Helpers::escape($question['option_b']); ?>
                                                        </label>
                                                    </div>
                                                </li>
                                                <?php if (!empty($question['option_c'])): ?>
                                                <li onclick="selectOption(this, 'question_<?php echo $question['id']; ?>', 'c')">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" 
                                                               name="question_<?php echo $question['id']; ?>" 
                                                               id="q<?php echo $question['id']; ?>_c" value="c">
                                                        <label class="form-check-label w-100" for="q<?php echo $question['id']; ?>_c">
                                                            <strong>C)</strong> <?php echo Helpers::escape($question['option_c']); ?>
                                                        </label>
                                                    </div>
                                                </li>
                                                <?php endif; ?>
                                                <?php if (!empty($question['option_d'])): ?>
                                                <li onclick="selectOption(this, 'question_<?php echo $question['id']; ?>', 'd')">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" 
                                                               name="question_<?php echo $question['id']; ?>" 
                                                               id="q<?php echo $question['id']; ?>_d" value="d">
                                                        <label class="form-check-label w-100" for="q<?php echo $question['id']; ?>_d">
                                                            <strong>D)</strong> <?php echo Helpers::escape($question['option_d']); ?>
                                                        </label>
                                                    </div>
                                                </li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <div class="text-center mt-4 p-3 bg-light rounded">
                                    <div class="mb-3">
                                        <span id="answeredCount">0</span> / <?php echo count($questions); ?> soru cevaplandı
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-lg px-5" onclick="return validateForm()">
                                        <i class="fas fa-paper-plane me-2"></i> Sınavı Tamamla
                                    </button>
                                    <p class="text-muted mt-2 small">
                                        Tüm soruları cevapladığınızdan emin olun.
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectOption(element, name, value) {
            // Seçili radio butonunu işaretle
            const radio = document.querySelector(`input[name="${name}"][value="${value}"]`);
            radio.checked = true;
            
            // Tüm seçeneklerden selected classını kaldır
            const allOptions = element.parentElement.querySelectorAll('li');
            allOptions.forEach(opt => opt.classList.remove('selected'));
            
            // Seçili seçeneğe selected classını ekle
            element.classList.add('selected');
            
            // Cevaplanan soru sayısını güncelle
            updateAnsweredCount();
        }
        
        function updateAnsweredCount() {
            const answered = document.querySelectorAll('input[type="radio"]:checked').length;
            document.getElementById('answeredCount').textContent = answered;
        }
        
        function validateForm() {
            const totalQuestions = <?php echo count($questions); ?>;
            const answered = document.querySelectorAll('input[type="radio"]:checked').length;
            
            if (answered < totalQuestions) {
                if (!confirm(`${answered}/${totalQuestions} soru cevaplandı. Eksik sorular ile devam etmek istediğinize emin misiniz?`)) {
                    return false;
                }
            }
            
            return true;
        }
        
        // Sayfa yüklendiğinde cevaplanan soru sayısını güncelle
        document.addEventListener('DOMContentLoaded', function() {
            updateAnsweredCount();
            
            // Radio butonlarına tıklama olayı ekle
            document.querySelectorAll('input[type="radio"]').forEach(radio => {
                radio.addEventListener('click', function() {
                    const li = this.closest('li');
                    const name = this.name;
                    const value = this.value;
                    
                    // Tüm seçeneklerden selected classını kaldır
                    const allOptions = li.parentElement.querySelectorAll('li');
                    allOptions.forEach(opt => opt.classList.remove('selected'));
                    
                    // Seçili seçeneğe selected classını ekle
                    li.classList.add('selected');
                    updateAnsweredCount();
                });
            });
        });
    </script>
</body>
</html>