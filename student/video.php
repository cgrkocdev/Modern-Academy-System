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
$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

if ($lesson_id == 0) {
    Helpers::redirect('courses.php');
    exit();
}

// Ders bilgilerini al
$query = "SELECT l.*, c.title as course_title, c.id as course_id 
          FROM lessons l 
          JOIN courses c ON l.course_id = c.id 
          WHERE l.id = :lesson_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':lesson_id', $lesson_id);
$stmt->execute();
$lesson = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lesson) {
    Helpers::setFlash('Ders bulunamadı.', 'danger');
    Helpers::redirect('courses.php');
    exit();
}

// Öğrencinin bu kursa kayıtlı olup olmadığını kontrol et
$query = "SELECT id FROM user_course_enrollments WHERE user_id = :user_id AND course_id = :course_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':course_id', $lesson['course_id']);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    Helpers::setFlash('Bu derse erişim izniniz yok.', 'danger');
    Helpers::redirect('courses.php');
    exit();
}

// Videoları getir
$query = "SELECT * FROM videos WHERE lesson_id = :lesson_id ORDER BY order_index";
$stmt = $db->prepare($query);
$stmt->bindParam(':lesson_id', $lesson_id);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($videos)) {
    Helpers::setFlash('Bu derse henüz video eklenmemiş.', 'warning');
    Helpers::redirect("course_view.php?course_id={$lesson['course_id']}");
    exit();
}

// İlk videoyu seç
$current_video_index = isset($_GET['video_index']) ? (int)$_GET['video_index'] : 0;
if ($current_video_index >= count($videos)) {
    $current_video_index = 0;
}

$current_video = $videos[$current_video_index];

// Video izleme durumunu GÜNCELLE - KESİN ÇALIŞAN VERSİYON
try {
    $query = "INSERT INTO user_lesson_progress (user_id, lesson_id, last_video_watched, is_completed) 
              VALUES (:user_id, :lesson_id, :video_id, FALSE)
              ON DUPLICATE KEY UPDATE last_video_watched = :video_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':lesson_id', $lesson_id);
    $stmt->bindParam(':video_id', $current_video['id']);
    $stmt->execute();
} catch (Exception $e) {
    error_log("Video progress kayıt hatası: " . $e->getMessage());
}

// Bu video için sınav sonucunu kontrol et
$query = "SELECT score FROM user_exam_results WHERE user_id = :user_id AND video_id = :video_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':video_id', $current_video['id']);
$stmt->execute();
$exam_result = $stmt->fetch(PDO::FETCH_ASSOC);
$is_exam_completed = $exam_result && $exam_result['score'] >= 70;

// Video izleme durumunu kontrol et (video izlendi olarak işaretleme)
$query = "SELECT video_watched FROM user_video_progress WHERE user_id = :user_id AND video_id = :video_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':video_id', $current_video['id']);
$stmt->execute();
$video_watched = $stmt->fetch(PDO::FETCH_ASSOC);
$is_video_watched = $video_watched && $video_watched['video_watched'];

// Eğer video_watched tablosu yoksa, oluşturalım
try {
    $query = "CREATE TABLE IF NOT EXISTS user_video_progress (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        video_id INT NOT NULL,
        video_watched BOOLEAN DEFAULT FALSE,
        watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
        UNIQUE KEY unique_video_progress (user_id, video_id)
    )";
    $db->exec($query);
} catch (Exception $e) {
    error_log("Tablo oluşturma hatası: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Helpers::escape($current_video['title']); ?> - Akademi Yönetim Sistemi</title>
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
        .video-container {
            background-color: #000;
            border-radius: 8px;
            overflow: hidden;
        }
        .video-list {
            max-height: 400px;
            overflow-y: auto;
        }
        .video-item {
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        .video-item.active {
            border-left-color: #0d6efd;
            background-color: #f8f9fa;
        }
        .video-item.completed {
            border-left-color: #198754;
        }
        .video-item.watched {
            border-left-color: #17a2b8;
        }
        .video-item:hover {
            background-color: #e9ecef;
        }
        .video-controls {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }
        .exam-btn {
            transition: all 0.3s;
        }
        .exam-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .video-status-badge {
            font-size: 0.7rem;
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
                    <h5 class="text-white mt-2">Öğrenci Paneli</h5>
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
                        <li class="breadcrumb-item"><a href="course_view.php?course_id=<?php echo $lesson['course_id']; ?>"><?php echo Helpers::escape($lesson['course_title']); ?></a></li>
                        <li class="breadcrumb-item active"><?php echo Helpers::escape($lesson['title']); ?></li>
                    </ol>
                </nav>

                <?php Helpers::showFlash(); ?>

                <div class="row">
                    <!-- Video Player -->
                    <div class="col-lg-8 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <?php echo Helpers::escape($current_video['title']); ?>
                                </h5>
                                <div>
                                    <?php if ($is_video_watched): ?>
                                        <span class="badge bg-info video-status-badge">
                                            <i class="fas fa-eye me-1"></i>İzlendi
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($is_exam_completed): ?>
                                        <span class="badge bg-success video-status-badge">
                                            <i class="fas fa-check-circle me-1"></i>Sınav Geçildi
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="video-container mb-3">
                                    <?php if ($current_video['video_path'] && file_exists("../uploads/videos/" . $current_video['video_path'])): ?>
                                        <video controls width="100%" height="400" id="videoPlayer"
                                               preload="metadata">
                                            <source src="../uploads/videos/<?php echo $current_video['video_path']; ?>" type="video/mp4">
                                            Tarayıcınız video oynatmayı desteklemiyor.
                                        </video>
                                        
                                        <!-- Video kontrolleri -->
                                        <div class="video-controls mt-2 d-flex justify-content-between align-items-center">
                                            <div>
                                                <button onclick="togglePlayPause()" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-play" id="playIcon"></i> <span id="playText">Oynat</span>
                                                </button>
                                                <button onclick="toggleMute()" class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-volume-up" id="volumeIcon"></i>
                                                </button>
                                            </div>
                                            <div>
                                                <span id="timeDisplay">0:00 / 0:00</span>
                                            </div>
                                            <div>
                                                <span id="videoStatus" class="badge bg-secondary">İzlenmedi</span>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning text-center py-5">
                                            <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                                            <h5>Video Bulunamadı</h5>
                                            <p>Bu video henüz yüklenmemiş veya silinmiş.</p>
                                            <a href="course_view.php?course_id=<?php echo $lesson['course_id']; ?>" class="btn btn-primary">
                                                Kurs Sayfasına Dön
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <h6>Açıklama</h6>
                                    <p class="text-muted"><?php echo nl2br(Helpers::escape($current_video['description'])); ?></p>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-info">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo Helpers::formatDuration($current_video['duration']); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <?php if ($exam_result): ?>
                                            <span class="badge bg-<?php echo $exam_result['score'] >= 70 ? 'success' : 'warning'; ?> me-2">
                                                <i class="fas fa-<?php echo $exam_result['score'] >= 70 ? 'check-circle' : 'exclamation-triangle'; ?> me-1"></i>
                                                Sınav: %<?php echo $exam_result['score']; ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <!-- Sınava Gir Butonu -->
                                        <a href="exam.php?video_id=<?php echo $current_video['id']; ?>" 
                                           class="btn <?php echo $is_exam_completed ? 'btn-outline-success' : 'btn-success'; ?> exam-btn"
                                           id="examButton">
                                            <i class="fas fa-tasks me-1"></i> 
                                            <?php echo $is_exam_completed ? 'Sınavı Tekrarla' : 'Sınava Gir'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Video Listesi -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0">Ders Videoları</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="video-list">
                                    <?php foreach ($videos as $index => $video_item): ?>
                                        <?php
                                        // Video izleme durumunu kontrol et
                                        $query = "SELECT video_watched FROM user_video_progress WHERE user_id = :user_id AND video_id = :video_id";
                                        $stmt = $db->prepare($query);
                                        $stmt->bindParam(':user_id', $user_id);
                                        $stmt->bindParam(':video_id', $video_item['id']);
                                        $stmt->execute();
                                        $video_watched_item = $stmt->fetch(PDO::FETCH_ASSOC);
                                        $is_video_watched_item = $video_watched_item && $video_watched_item['video_watched'];

                                        // Sınav durumunu kontrol et
                                        $query = "SELECT score FROM user_exam_results WHERE user_id = :user_id AND video_id = :video_id AND score >= 70";
                                        $stmt = $db->prepare($query);
                                        $stmt->bindParam(':user_id', $user_id);
                                        $stmt->bindParam(':video_id', $video_item['id']);
                                        $stmt->execute();
                                        $is_exam_completed_item = $stmt->rowCount() > 0;

                                        // CSS class'ını belirle
                                        $item_class = '';
                                        if ($index == $current_video_index) {
                                            $item_class = 'active';
                                        }
                                        if ($is_exam_completed_item) {
                                            $item_class .= ' completed';
                                        } elseif ($is_video_watched_item) {
                                            $item_class .= ' watched';
                                        }
                                        ?>
                                        
                                        <a href="video.php?lesson_id=<?php echo $lesson_id; ?>&video_index=<?php echo $index; ?>" 
                                           class="list-group-item list-group-item-action video-item <?php echo trim($item_class); ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo Helpers::escape($video_item['title']); ?></h6>
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo Helpers::formatDuration($video_item['duration']); ?>
                                                    </small>
                                                </div>
                                                <div>
                                                    <?php if ($is_video_watched_item): ?>
                                                        <span class="badge bg-info me-1" title="İzlendi">
                                                            <i class="fas fa-eye"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($is_exam_completed_item): ?>
                                                        <span class="badge bg-success" title="Sınav Geçildi">
                                                            <i class="fas fa-check"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Hızlı Erişim Butonları -->
                        <div class="card mt-3">
                            <div class="card-body text-center">
                                <h6>Hızlı Erişim</h6>
                                <p class="text-muted small mb-3">Videoyu izledikten sonra sınava geçin</p>
                                <button onclick="goToExam()" class="btn btn-primary w-100 mb-2" id="manualExamBtn">
                                    <i class="fas fa-tasks me-1"></i> Sınava Gir
                                </button>
                                <a href="course_view.php?course_id=<?php echo $lesson['course_id']; ?>" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-arrow-left me-1"></i> Kursa Dön
                                </a>
                            </div>
                        </div>

                        <!-- İlerleme Durumu -->
                        <div class="card mt-3">
                            <div class="card-body">
                                <h6>İlerleme Durumu</h6>
                                <?php
                                $completed_count = 0;
                                $watched_count = 0;
                                foreach ($videos as $video_item) {
                                    // İzlenen videolar
                                    $query = "SELECT video_watched FROM user_video_progress WHERE user_id = :user_id AND video_id = :video_id AND video_watched = TRUE";
                                    $stmt = $db->prepare($query);
                                    $stmt->bindParam(':user_id', $user_id);
                                    $stmt->bindParam(':video_id', $video_item['id']);
                                    $stmt->execute();
                                    if ($stmt->rowCount() > 0) {
                                        $watched_count++;
                                    }

                                    // Tamamlanan sınavlar
                                    $query = "SELECT id FROM user_exam_results WHERE user_id = :user_id AND video_id = :video_id AND score >= 70";
                                    $stmt = $db->prepare($query);
                                    $stmt->bindParam(':user_id', $user_id);
                                    $stmt->bindParam(':video_id', $video_item['id']);
                                    $stmt->execute();
                                    if ($stmt->rowCount() > 0) {
                                        $completed_count++;
                                    }
                                }
                                $total_videos = count($videos);
                                $watch_percentage = $total_videos > 0 ? round(($watched_count / $total_videos) * 100) : 0;
                                $completion_percentage = $total_videos > 0 ? round(($completed_count / $total_videos) * 100) : 0;
                                ?>
                                
                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">İzleme Durumu:</small>
                                    <div class="progress mb-2" style="height: 15px;">
                                        <div class="progress-bar bg-info" role="progressbar" 
                                             style="width: <?php echo $watch_percentage; ?>%"
                                             aria-valuenow="<?php echo $watch_percentage; ?>" 
                                             aria-valuemin="0" aria-valuemax="100">
                                            %<?php echo $watch_percentage; ?>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo $watched_count; ?>/<?php echo $total_videos; ?> video izlendi</small>
                                </div>

                                <div>
                                    <small class="text-muted d-block mb-1">Tamamlama Durumu:</small>
                                    <div class="progress mb-2" style="height: 15px;">
                                        <div class="progress-bar bg-success" role="progressbar" 
                                             style="width: <?php echo $completion_percentage; ?>%"
                                             aria-valuenow="<?php echo $completion_percentage; ?>" 
                                             aria-valuemin="0" aria-valuemax="100">
                                            %<?php echo $completion_percentage; ?>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo $completed_count; ?>/<?php echo $total_videos; ?> sınav geçildi</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Video kontrol fonksiyonları
        function togglePlayPause() {
            const video = document.getElementById('videoPlayer');
            const playIcon = document.getElementById('playIcon');
            const playText = document.getElementById('playText');
            
            if (video.paused || video.ended) {
                video.play().then(() => {
                    playIcon.className = 'fas fa-pause';
                    playText.textContent = 'Duraklat';
                }).catch(error => {
                    console.log('Video oynatma hatası:', error);
                });
            } else {
                video.pause();
                playIcon.className = 'fas fa-play';
                playText.textContent = 'Oynat';
            }
        }

        function toggleMute() {
            const video = document.getElementById('videoPlayer');
            const volumeIcon = document.getElementById('volumeIcon');
            
            if (video) {
                video.muted = !video.muted;
                volumeIcon.className = video.muted ? 'fas fa-volume-mute' : 'fas fa-volume-up';
            }
        }

        // Manuel sınav butonu
        function goToExam() {
            const examButton = document.getElementById('examButton');
            if (examButton) {
                window.location.href = examButton.href;
            }
        }

        // Video izleme durumunu sunucuya kaydet
        function markVideoAsWatched() {
            const videoId = <?php echo $current_video['id']; ?>;
            
            fetch('mark_video_watched.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'video_id=' + videoId
            })
            .then(response => response.text())
            .then(data => {
                console.log('Video izlendi olarak işaretlendi:', data);
                // Durumu güncelle
                document.getElementById('videoStatus').className = 'badge bg-success';
                document.getElementById('videoStatus').textContent = 'İzlendi';
                
                // Sayfayı yenile (ilerleme çubuğunu güncellemek için)
                setTimeout(() => {
                    location.reload();
                }, 1000);
            })
            .catch(error => {
                console.error('Hata:', error);
            });
        }

        // Sayfa yüklendiğinde çalışacak kod
        document.addEventListener('DOMContentLoaded', function() {
            const video = document.getElementById('videoPlayer');
            const examButton = document.getElementById('examButton');
            
            if (video) {
                console.log('Video element bulundu');
                
                // Zaman güncelleme
                video.addEventListener('timeupdate', function() {
                    const currentTime = formatTime(video.currentTime);
                    const duration = formatTime(video.duration || 0);
                    document.getElementById('timeDisplay').textContent = `${currentTime} / ${duration}`;
                    
                    // Video %90 izlendiğinde "izlendi" olarak işaretle
                    if (video.duration > 0 && (video.currentTime / video.duration) > 0.9) {
                        markVideoAsWatched();
                    }
                });
                
                // Video oynatma durumu değişiklikleri
                video.addEventListener('play', function() {
                    document.getElementById('playIcon').className = 'fas fa-pause';
                    document.getElementById('playText').textContent = 'Duraklat';
                });
                
                video.addEventListener('pause', function() {
                    document.getElementById('playIcon').className = 'fas fa-play';
                    document.getElementById('playText').textContent = 'Oynat';
                });
                
                // Video bitince sınava yönlendir
                video.addEventListener('ended', function() {
                    console.log('Video bitti, sınava yönlendiriliyor...');
                    
                    // Önce video izlendi olarak işaretle
                    markVideoAsWatched();
                    
                    // 2 saniye bekle ve sınava yönlendir
                    setTimeout(function() {
                        window.location.href = examButton.href;
                    }, 2000);
                });
                
                // Video metadata yüklendiğinde
                video.addEventListener('loadedmetadata', function() {
                    console.log('Video metadata yüklendi');
                    document.getElementById('timeDisplay').textContent = 
                        `0:00 / ${formatTime(video.duration)}`;
                });
                
            } else {
                console.error('Video element bulunamadı!');
            }
        });

        // Zaman formatlama fonksiyonu
        function formatTime(seconds) {
            if (isNaN(seconds)) return '0:00';
            
            const mins = Math.floor(seconds / 60);
            const secs = Math.floor(seconds % 60);
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        }
    </script>
</body>
</html>