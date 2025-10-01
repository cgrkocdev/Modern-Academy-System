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

// Premium sertifika HTML içeriği
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Premium Sertifika - ' . htmlspecialchars($certificate['student_name']) . '</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Playfair+Display:wght@400;500;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        body {
            font-family: "Inter", sans-serif;
            margin: 0;
            padding: 0;
            background: #ffffff;
            width: 297mm;
            height: 210mm;
            position: relative;
            overflow: hidden;
        }
        .certificate-container {
            width: 297mm;
            height: 210mm;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            border: 1px solid #e0e0e0;
        }
        .premium-border {
            position: absolute;
            top: 20mm;
            left: 20mm;
            right: 20mm;
            bottom: 20mm;
            border: 1px solid #d4af37;
            pointer-events: none;
        }
        .gold-accent {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4mm;
            background: linear-gradient(90deg, #d4af37, #f7ef8a, #d4af37);
        }
        .certificate-content {
            padding: 30mm 40mm 35mm;
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 2;
        }
        .header {
            text-align: center;
            margin-bottom: 15mm;
        }
        .company-name {
            font-family: "Cinzel", serif;
            font-size: 16pt;
            color: #d4af37;
            font-weight: 700;
            margin-bottom: 5mm;
            letter-spacing: 2pt;
        }
        .header h1 {
            font-family: "Cinzel", serif;
            font-size: 24pt;
            color: #2c3e50;
            margin-bottom: 7.5pt;
            letter-spacing: 2pt;
            font-weight: 700;
            text-transform: uppercase;
        }
        .header p {
            font-size: 8pt;
            color: #7f8c8d;
            margin-bottom: 2.5pt;
            text-transform: uppercase;
            letter-spacing: 1pt;
            font-weight: 300;
        }
        .main-content {
            text-align: center;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            margin: 0;
        }
        .recipient-name {
            font-family: "Playfair Display", serif;
            font-size: 19pt;
            color: #2c3e50;
            margin: 10mm 0;
            padding: 10mm 0;
            border-top: 1px solid #d4af37;
            border-bottom: 1px solid #d4af37;
            font-weight: 500;
        }
        .description {
            font-size: 10pt;
            color: #5d6d7e;
            line-height: 1.6;
            margin-bottom: 10mm;
            font-weight: 300;
        }
        .course-name {
            font-size: 12pt;
            font-weight: 500;
            color: #d4af37;
            margin-bottom: 7.5mm;
            text-transform: uppercase;
            letter-spacing: 1pt;
        }
        .date {
            font-size: 9pt;
            color: #7f8c8d;
            margin-bottom: 15mm;
            font-weight: 300;
        }
        .corner-decoration {
            position: absolute;
            width: 60mm;
            height: 60mm;
            border: 1px solid #d4af37;
        }
        .corner-tl {
            top: 20mm;
            left: 20mm;
            border-right: none;
            border-bottom: none;
        }
        .corner-tr {
            top: 20mm;
            right: 20mm;
            border-left: none;
            border-bottom: none;
        }
        .corner-bl {
            bottom: 20mm;
            left: 20mm;
            border-right: none;
            border-top: none;
        }
        .corner-br {
            bottom: 20mm;
            right: 20mm;
            border-left: none;
            border-top: none;
        }
        .certificate-id {
            position: absolute;
            bottom: 25mm;
            left: 25mm;
            font-size: 7pt;
            color: #95a5a6;
            font-weight: 300;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 120pt;
            font-weight: 700;
            color: rgba(212, 175, 55, 0.15);
            pointer-events: none;
            z-index: 0;
            white-space: nowrap;
            font-family: "Cinzel", serif;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        .seal-container {
            position: absolute;
            bottom: 25mm;
            right: 25mm;
            text-align: center;
        }
        .seal-name {
            font-family: "Playfair Display", serif;
            font-size: 9pt;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 2.5pt;
        }
        .seal-title {
            font-size: 7pt;
            color: #7f8c8d;
            font-weight: 300;
        }
        .pattern {
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(212, 175, 55, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(212, 175, 55, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: 1;
        }
    </style>
</head>
<body>
    <div class="certificate-container">
        <div class="gold-accent"></div>
        <div class="pattern"></div>
        <div class="watermark">TOYA</div>
        
        <div class="corner-decoration corner-tl"></div>
        <div class="corner-decoration corner-tr"></div>
        <div class="corner-decoration corner-bl"></div>
        <div class="corner-decoration corner-br"></div>
        
        <div class="certificate-id">SERTİFİKA NO: ' . $certificate['certificate_code'] . '</div>
        <div class="premium-border"></div>
        
        <div class="seal-container">
            <div class="seal-name">Hikmet BAYRAM</div>
            <div class="seal-title">Toya Grup Yazılım A.Ş</div>
            <div class="seal-title">Yön.Kur Bşk</div>
        </div>
        
        <div class="certificate-content">
            <div class="header">
                <div class="company-name">TOYA YAZILIM</div>
                <h1>BAŞARI SERTİFİKASI</h1>
                <p>aşağıdaki şahsı onurlandırmak için takdim edilmiştir</p>
            </div>
            
            <div class="main-content">
                <div class="recipient-name">' . htmlspecialchars($certificate['student_name']) . '</div>
                <p class="description">
                    ' . htmlspecialchars($certificate['course_title']) . ' kursunu üstün başarıyla tamamladığı<br>
                    ve değerli katkılarından dolayı bu sertifika ile taltif edilmiştir
                </p>
                <p class="course-name">' . htmlspecialchars($certificate['course_title']) . '</p>
                <p class="date">' . date('d F Y', strtotime($certificate['issued_at'])) . '</p>
            </div>
        </div>
    </div>
</body>
</html>';

// Tarayıcıda HTML olarak göster
header('Content-Type: text/html; charset=utf-8');
echo $html;
exit();