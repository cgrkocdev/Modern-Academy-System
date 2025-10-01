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
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id == 0) {
    Helpers::setFlash('Geçersiz sertifika isteği.', 'danger');
    Helpers::redirect('certificate.php');
    exit();
}

// Sertifika bilgilerini getir
$query = "SELECT c.*, cr.title as course_title, u.full_name as student_name
          FROM certificates c 
          JOIN courses cr ON c.course_id = cr.id 
          JOIN users u ON c.user_id = u.id 
          WHERE c.user_id = :user_id AND c.course_id = :course_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$certificate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$certificate) {
    Helpers::setFlash('Sertifika bulunamadı.', 'danger');
    Helpers::redirect('certificate.php');
    exit();
}

// Basit bir HTML PDF çıktısı oluştur
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: "Arial", sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .certificate {
            background: white;
            color: #333;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 800px;
            border: 10px solid #fff;
            position: relative;
        }
        .certificate::before {
            content: "";
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            bottom: 10px;
            border: 2px solid #667eea;
            border-radius: 10px;
            pointer-events: none;
        }
        .logo {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 20px;
        }
        .title {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        .subtitle {
            font-size: 18px;
            margin-bottom: 30px;
            color: #666;
        }
        .student-name {
            font-size: 32px;
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border: 2px solid #e9ecef;
        }
        .course-name {
            font-size: 24px;
            margin-bottom: 20px;
            color: #667eea;
            font-weight: 500;
        }
        .date {
            font-size: 16px;
            margin-bottom: 20px;
            color: #666;
        }
        .code {
            font-family: "Courier New", monospace;
            background: #f8f9fa;
            padding: 10px 20px;
            border-radius: 5px;
            display: inline-block;
            margin-bottom: 20px;
        }
        .company {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            color: #666;
            font-size: 14px;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 80px;
            color: rgba(102, 126, 234, 0.1);
            pointer-events: none;
            z-index: 1;
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="watermark">TOYA YAZILIM</div>
        
        <div class="logo">
            <i class="fas fa-award"></i>
        </div>
        
        <h1 class="title">BAŞARI SERTİFİKASI</h1>
        <p class="subtitle">Aşağıdaki kursu başarıyla tamamladığı takdirde</p>
        
        <div class="student-name">' . htmlspecialchars($certificate['student_name']) . '</div>
        
        <h2 class="course-name">"' . htmlspecialchars($certificate['course_title']) . '"</h2>
        
        <p class="date">
            <i class="fas fa-calendar"></i> ' . date('d F Y', strtotime($certificate['issued_at'])) . ' tarihinde verilmiştir.
        </p>
        
        <div class="code">
            <i class="fas fa-hashtag"></i> ' . $certificate['certificate_code'] . '
        </div>
        
        <div class="company">
            <strong>Toya Yazılım Akademi</strong><br>
            Geleceği Kodluyoruz
        </div>
    </div>
</body>
</html>';

// PDF oluşturmak için mPDF kütüphanesi kullanılabilir
// Bu örnekte basit HTML çıktısı gösteriyoruz
// Gerçek uygulamada mPDF veya TCPDF kullanmanızı öneririm

header('Content-Type: text/html; charset=utf-8');
echo $html;
exit();