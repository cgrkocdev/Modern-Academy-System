<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_once '../inc/helpers.php';

// Sadece öğrenci erişebilir
if (!$auth->isStudent()) {
    http_response_code(403);
    echo 'Erişim reddedildi';
    exit();
}

// Sadece POST isteğine izin ver
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit();
}

$user_id = $_SESSION['user_id'];
$video_id = isset($_POST['video_id']) ? (int)$_POST['video_id'] : 0;
$current_time = isset($_POST['current_time']) ? (float)$_POST['current_time'] : 0;

if ($video_id == 0) {
    http_response_code(400);
    echo 'Geçersiz video ID';
    exit();
}

try {
    // Video bilgilerini al
    $query = "SELECT lesson_id FROM videos WHERE id = :video_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':video_id', $video_id);
    $stmt->execute();
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$video) {
        http_response_code(404);
        echo 'Video bulunamadı';
        exit();
    }
    
    // İlerlemeyi kaydet
    $query = "INSERT INTO user_lesson_progress (user_id, lesson_id, last_video_watched, completed_at) 
              VALUES (:user_id, :lesson_id, :video_id, NULL)
              ON DUPLICATE KEY UPDATE last_video_watched = :video_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':lesson_id', $video['lesson_id']);
    $stmt->bindParam(':video_id', $video_id);
    
    if ($stmt->execute()) {
        echo 'OK';
    } else {
        http_response_code(500);
        echo 'Kayıt hatası';
    }
} catch (Exception $e) {
    http_response_code(500);
    echo 'Sunucu hatası';
}
?>