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

if ($video_id == 0) {
    http_response_code(400);
    echo 'Geçersiz video ID';
    exit();
}

try {
    // Video izlendi olarak işaretle
    $query = "INSERT INTO user_video_progress (user_id, video_id, video_watched) 
              VALUES (:user_id, :video_id, TRUE)
              ON DUPLICATE KEY UPDATE video_watched = TRUE, watched_at = NOW()";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':video_id', $video_id);
    
    if ($stmt->execute()) {
        echo 'OK';
    } else {
        http_response_code(500);
        echo 'Kayıt hatası';
    }
} catch (Exception $e) {
    http_response_code(500);
    echo 'Sunucu hatası: ' . $e->getMessage();
}
?>