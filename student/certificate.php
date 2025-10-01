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

// Tüm sertifikaları getir
$query = "SELECT c.*, cr.title as course_title, cr.description as course_description 
          FROM certificates c 
          JOIN courses cr ON c.course_id = cr.id 
          WHERE c.user_id = :user_id 
          ORDER BY c.issued_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Belirli bir kursun sertifikasını getir
$current_certificate = null;
if ($course_id > 0) {
    $query = "SELECT c.*, cr.title as course_title, cr.description as course_description, 
                     u.full_name as student_name, u.email as student_email
              FROM certificates c 
              JOIN courses cr ON c.course_id = cr.id 
              JOIN users u ON c.user_id = u.id 
              WHERE c.user_id = :user_id AND c.course_id = :course_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->execute();
    $current_certificate = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikalarım - Akademi Yönetim Sistemi</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Playfair+Display:wght@400;500;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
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
        
        /* Premium Sertifika Stilleri */
        .certificate-preview-container {
            background: linear-gradient(135deg, #1a2a3a 0%, #2c3e50 100%);
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 80vh;
        }
        
        .certificate-container {
            width: 900px;
            height: 650px;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            border: 1px solid #e0e0e0;
        }
        
        .premium-border {
            position: absolute;
            top: 40px;
            left: 40px;
            right: 40px;
            bottom: 40px;
            border: 1px solid #d4af37;
            pointer-events: none;
        }
        
        .gold-accent {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: linear-gradient(90deg, #d4af37, #f7ef8a, #d4af37);
        }
        
        .certificate-content {
            padding: 60px 90px 70px;
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 2;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-family: 'Cinzel', serif;
            font-size: 48px;
            color: #2c3e50;
            margin-bottom: 15px;
            letter-spacing: 4px;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .header p {
            font-size: 16px;
            color: #7f8c8d;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 2px;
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
            font-family: 'Playfair Display', serif;
            font-size: 38px;
            color: #2c3e50;
            margin: 20px 0;
            padding: 20px 0;
            border-top: 2px solid #d4af37;
            border-bottom: 2px solid #d4af37;
            font-weight: 500;
        }
        
        .description {
            font-size: 20px;
            color: #5d6d7e;
            line-height: 1.8;
            margin-bottom: 20px;
            font-weight: 300;
        }
        
        .course-name {
            font-size: 24px;
            font-weight: 500;
            color: #d4af37;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .date {
            font-size: 18px;
            color: #7f8c8d;
            margin-bottom: 30px;
            font-weight: 300;
        }
        
        .corner-decoration {
            position: absolute;
            width: 120px;
            height: 120px;
            border: 2px solid #d4af37;
        }
        
        .corner-tl {
            top: 40px;
            left: 40px;
            border-right: none;
            border-bottom: none;
        }
        
        .corner-tr {
            top: 40px;
            right: 40px;
            border-left: none;
            border-bottom: none;
        }
        
        .corner-bl {
            bottom: 40px;
            left: 40px;
            border-right: none;
            border-top: none;
        }
        
        .corner-br {
            bottom: 40px;
            right: 40px;
            border-left: none;
            border-top: none;
        }
        
        .logo {
            position: absolute;
            top: 50px;
            left: 50px;
            font-family: 'Cinzel', serif;
            font-size: 20px;
            font-weight: 700;
            color: #d4af37;
            letter-spacing: 1px;
        }
        
        .certificate-id {
            position: absolute;
            bottom: 50px;
            left: 50px;
            font-size: 14px;
            color: #95a5a6;
            font-weight: 300;
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 180px;
            font-weight: 700;
            color: rgba(212, 175, 55, 0.20);
            pointer-events: none;
            z-index: 0;
            white-space: nowrap;
            font-family: 'Cinzel', serif;
        }
        
        .seal-container {
            position: absolute;
            bottom: 50px;
            right: 50px;
            text-align: center;
        }
        
        .seal-name {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .seal-title {
            font-size: 14px;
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
        
        .action-buttons {
            margin-top: 30px;
            text-align: center;
        }
        
        .download-btn {
            background: linear-gradient(135deg, #d4af37, #f7ef8a);
            color: #2c3e50;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            margin: 0 10px;
            transition: all 0.3s;
        }
        
        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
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
                        <a href="certificate.php" class="nav-link active">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Sertifikalarım</h2>
                </div>

                <?php Helpers::showFlash(); ?>

                <?php if ($current_certificate): ?>
                    <!-- Premium Sertifika Görünümü -->
                    <div class="certificate-preview-container">
                        <div class="certificate-container" id="certificateToDownload">
                            <div class="gold-accent"></div>
                            <div class="pattern"></div>
                            <div class="watermark">YAZILIM</div>
                            
                            <div class="corner-decoration corner-tl"></div>
                            <div class="corner-decoration corner-tr"></div>
                            <div class="corner-decoration corner-bl"></div>
                            <div class="corner-decoration corner-br"></div>
                            
                            
                            <div class="certificate-id">SERTİFİKA NO: <?php echo $current_certificate['certificate_code']; ?></div>
                            <div class="premium-border"></div>
                            
                            <div class="seal-container">
                                <div class="seal-name">NAME</div>
                                <div class="seal-title">ÜNVAN</div>
                                <div class="seal-title">Yön.Kur Bşk</div>
                            </div>
                            
                            <div class="certificate-content">
                                <div class="header">
                                    <p>YAZILIM A.Ş.</p>
                                    <h1>BAŞARI SERTİFİKASI</h1>
                                    <p>Aşağıdaki kursu başarıyla tamamlamıştır.</p>
                                </div>
                                
                                <div class="main-content">
                                    <div class="recipient-name"><?php echo Helpers::escape($current_certificate['student_name']); ?></div>
                                    <p class="description">
                                        <?php echo Helpers::escape($current_certificate['course_title']); ?> kursunu  başarıyla tamamladığından<br>
                                         dolayı bu sertifikayı almaya hak kazanmıştır.
                                    </p>
                                    <p class="course-name"><?php echo Helpers::escape($current_certificate['course_title']); ?></p>
                                    <p class="date"><?php echo date('d F Y', strtotime($current_certificate['issued_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- İndirme Butonları -->
                    <div class="action-buttons">
                        <button onclick="downloadCertificate()" class="btn download-btn">
                            <i class="fas fa-download me-2"></i> Sertifikayı İndir (PDF)
                        </button>
                        <button onclick="window.print()" class="btn btn-outline-primary">
                            <i class="fas fa-print me-2"></i> Yazdır
                        </button>
                        <a href="certificate.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i> Tüm Sertifikalar
                        </a>
                    </div>

                    <!-- Sertifika Detayları -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Sertifika Detayları</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Öğrenci Bilgileri</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>Ad Soyad:</strong> <?php echo Helpers::escape($current_certificate['student_name']); ?></li>
                                        <li><strong>Email:</strong> <?php echo Helpers::escape($current_certificate['student_email']); ?></li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Sertifika Bilgileri</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>Kurs:</strong> <?php echo Helpers::escape($current_certificate['course_title']); ?></li>
                                        <li><strong>Verilme Tarihi:</strong> <?php echo date('d.m.Y H:i', strtotime($current_certificate['issued_at'])); ?></li>
                                        <li><strong>Sertifika Kodu:</strong> <code><?php echo $current_certificate['certificate_code']; ?></code></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Sertifika Listesi -->
                    <div class="row">
                        <?php if ($certificates): ?>
                            <?php foreach ($certificates as $cert): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body text-center">
                                            <div class="text-primary mb-3">
                                                <i class="fas fa-award fa-3x"></i>
                                            </div>
                                            <h5 class="card-title"><?php echo Helpers::escape($cert['course_title']); ?></h5>
                                            <p class="text-muted small mb-3">
                                                <?php echo date('d.m.Y', strtotime($cert['issued_at'])); ?> tarihinde verildi
                                            </p>
                                            <div class="mb-3">
                                                <code class="bg-light p-2 rounded"><?php echo $cert['certificate_code']; ?></code>
                                            </div>
                                            <div class="d-grid gap-2">
                                                <a href="certificate.php?course_id=<?php echo $cert['course_id']; ?>" 
                                                   class="btn btn-primary">
                                                    <i class="fas fa-eye me-1"></i> Görüntüle
                                                </a>
                                                <a href="download_premium_certificate.php?course_id=<?php echo $cert['course_id']; ?>" 
                                                   class="btn btn-outline-success">
                                                    <i class="fas fa-download me-1"></i> İndir
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-certificate fa-4x text-muted mb-3"></i>
                                    <h4 class="text-muted">Henüz hiç sertifikanız yok</h4>
                                    <p class="text-muted">Kursları tamamlayarak sertifika kazanmaya başlayın!</p>
                                    <a href="courses.php" class="btn btn-primary">
                                        <i class="fas fa-book me-1"></i> Kurslara Göz At
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- HTML2Canvas ve jsPDF Kütüphaneleri -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sertifikayı PDF olarak indirme fonksiyonu
        function downloadCertificate() {
            const certificateElement = document.getElementById('certificateToDownload');
            
            // Butonu devre dışı bırak ve yükleniyor mesajı göster
            const downloadBtn = document.querySelector('.download-btn');
            const originalText = downloadBtn.innerHTML;
            downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Hazırlanıyor...';
            downloadBtn.disabled = true;

            html2canvas(certificateElement, {
                scale: 3, // Yüksek kalite için scale artırıldı
                useCORS: true,
                logging: false,
                backgroundColor: '#ffffff',
                width: certificateElement.offsetWidth,
                height: certificateElement.offsetHeight
            }).then(canvas => {
                const imgData = canvas.toDataURL('image/png', 1.0);
                const pdf = new jspdf.jsPDF({
                    orientation: 'landscape',
                    unit: 'mm',
                    format: 'a4'
                });

                // A4 boyutları
                const pageWidth = pdf.internal.pageSize.getWidth();
                const pageHeight = pdf.internal.pageSize.getHeight();
                
                // Görseli A4'e sığdır
                const imgWidth = pageWidth;
                const imgHeight = (canvas.height * pageWidth) / canvas.width;
                
                pdf.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
                pdf.save('sertifika_<?php echo $current_certificate ? $current_certificate['certificate_code'] : ''; ?>.pdf');
                
                // Butonu eski haline getir
                downloadBtn.innerHTML = originalText;
                downloadBtn.disabled = false;
            }).catch(error => {
                console.error('PDF oluşturma hatası:', error);
                alert('Sertifika indirilirken bir hata oluştu. Lütfen tekrar deneyin.');
                
                // Butonu eski haline getir
                downloadBtn.innerHTML = originalText;
                downloadBtn.disabled = false;
            });
        }

        // Yazdırma için özel stil
        const style = document.createElement('style');
        style.innerHTML = `
            @media print {
                .sidebar, .btn, .card:not(.certificate-container), .action-buttons, .certificate-preview-container {
                    display: none !important;
                }
                .certificate-container {
                    box-shadow: none !important;
                    margin: 0 !important;
                    border: none !important;
                    width: 100% !important;
                    height: 100% !important;
                }
                body {
                    background: white !important;
                    padding: 0 !important;
                }
                .container-fluid {
                    padding: 0 !important;
                }
                .row {
                    margin: 0 !important;
                }
                .col-md-9 {
                    flex: 0 0 100% !important;
                    max-width: 100% !important;
                    padding: 0 !important;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>