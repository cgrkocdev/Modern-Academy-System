<?php
class Helpers {
    // Güvenli çıktı
    public static function escape($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    
    // Yönlendirme
    public static function redirect($url) {
        header("Location: " . $url);
        exit();
    }
    
    // Başarı mesajı
    public static function setFlash($message, $type = 'success') {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    
    // Başarı mesajını göster
    public static function showFlash() {
        if (isset($_SESSION['flash_message'])) {
            $message = self::escape($_SESSION['flash_message']);
            $type = self::escape($_SESSION['flash_type']);
            
            echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                    $message
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
            
            unset($_SESSION['flash_message']);
            unset($_SESSION['flash_type']);
        }
    }
    
    // Dosya yükleme
    public static function uploadFile($file, $target_dir, $allowed_types = []) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Dosya yüklenirken hata oluştu.'];
        }
        
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!empty($allowed_types) && !in_array($file_extension, $allowed_types)) {
            return ['success' => false, 'message' => 'Geçersiz dosya türü.'];
        }
        
        $file_name = uniqid() . '.' . $file_extension;
        $target_path = $target_dir . $file_name;
        
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            return ['success' => true, 'file_name' => $file_name];
        }
        
        return ['success' => false, 'message' => 'Dosya yüklenirken hata oluştu.'];
    }
    
    // Süreyi formatla (saniye -> dk:sn)
    public static function formatDuration($seconds) {
        $minutes = floor($seconds / 60);
        $seconds = $seconds % 60;
        return sprintf("%02d:%02d", $minutes, $seconds);
    }
    
    // İlerleme yüzdesi hesapla
    public static function calculateProgress($completed, $total) {
        if ($total == 0) return 0;
        return round(($completed / $total) * 100, 2);
    }

// helpers.php dosyasına bu fonksiyonu ekleyin
public static function checkCourseCompletionAndCreateCertificate($user_id, $course_id, $db) {
    try {
        // 1. Kursun tüm derslerini al
        $query = "SELECT l.id FROM lessons l WHERE l.course_id = :course_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->execute();
        $lessons = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($lessons)) {
            return false;
        }
        
        $completed_lessons = 0;
        
        foreach ($lessons as $lesson_id) {
            // 2. Dersin tüm videolarını al
            $query = "SELECT id FROM videos WHERE lesson_id = :lesson_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':lesson_id', $lesson_id);
            $stmt->execute();
            $videos = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (empty($videos)) {
                continue;
            }
            
            // 3. Bu dersin tüm videoları geçilmiş mi?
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
        
        // 4. Tüm dersler tamamlandı mı?
        if ($completed_lessons == count($lessons)) {
            // Sertifika var mı kontrol et
            $query = "SELECT id FROM certificates WHERE user_id = :user_id AND course_id = :course_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                // Benzersiz sertifika kodu oluştur
                $certificate_code = 'CERT_' . strtoupper(uniqid());
                
                $query = "INSERT INTO certificates (user_id, course_id, certificate_code) 
                          VALUES (:user_id, :course_id, :certificate_code)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':certificate_code', $certificate_code);
                
                if ($stmt->execute()) {
                    // Kurs tamamlandı olarak işaretle
                    $query = "UPDATE user_course_enrollments 
                              SET completed_at = NOW(), progress_percentage = 100 
                              WHERE user_id = :user_id AND course_id = :course_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':course_id', $course_id);
                    $stmt->execute();
                    
                    return true;
                }
            } else {
                return true; // Sertifika zaten var
            }
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Sertifika oluşturma hatası: " . $e->getMessage());
        return false;
    }
}

      public static function checkAndCreateCertificate($user_id, $course_id, $db) {
        // Kursun tüm derslerini al
        $query = "SELECT l.id FROM lessons l WHERE l.course_id = :course_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->execute();
        $lessons = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($lessons)) return false;
        
        $completed_lessons = 0;
        
        foreach ($lessons as $lesson_id) {
            // Dersin videolarını al
            $query = "SELECT id FROM videos WHERE lesson_id = :lesson_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':lesson_id', $lesson_id);
            $stmt->execute();
            $videos = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (empty($videos)) continue;
            
            // Bu dersin tüm videoları geçilmiş mi?
            $all_passed = true;
            foreach ($videos as $video_id) {
                $query = "SELECT id FROM user_exam_results 
                          WHERE user_id = :user_id AND video_id = :video_id AND score >= 70";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':video_id', $video_id);
                $stmt->execute();
                
                if ($stmt->rowCount() == 0) {
                    $all_passed = false;
                    break;
                }
            }
            
            if ($all_passed) $completed_lessons++;
        }
        
        // Tüm dersler tamamlandı mı?
        if ($completed_lessons == count($lessons)) {
            // Sertifika var mı kontrol et
            $query = "SELECT id FROM certificates WHERE user_id = :user_id AND course_id = :course_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                // Sertifika oluştur
                $certificate_code = 'CERT_' . strtoupper(uniqid());
                
                $query = "INSERT INTO certificates (user_id, course_id, certificate_code) 
                          VALUES (:user_id, :course_id, :certificate_code)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':course_id', $course_id);
                $stmt->bindParam(':certificate_code', $certificate_code);
                
                if ($stmt->execute()) {
                    // Kurs tamamlandı olarak işaretle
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
}


?>