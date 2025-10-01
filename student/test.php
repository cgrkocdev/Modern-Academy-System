<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Katılım Sertifikası</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Playfair+Display:wght@400;500;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #1a2a3a 0%, #2c3e50 100%);
            padding: 40px 20px;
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
        
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: auto;
            padding-top: 30px;
        }
        
        .signature {
            text-align: center;
            width: 45%;
        }
        
        .signature p {
            margin-bottom: 8px;
            font-size: 18px;
            color: #2c3e50;
            font-weight: 500;
        }
        
        .signature-line {
            width: 220px;
            height: 2px;
            background-color: #d4af37;
            margin: 15px auto;
        }
        
        .signature-title {
            font-size: 14px;
            color: #7f8c8d;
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
            color: rgba(212, 175, 55, 0.03);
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
    </style>
</head>
<body>
    <div class="certificate-container">
        <div class="gold-accent"></div>
        <div class="pattern"></div>
   
        
        <div class="corner-decoration corner-tl"></div>
        <div class="corner-decoration corner-tr"></div>
        <div class="corner-decoration corner-bl"></div>
        <div class="corner-decoration corner-br"></div>
        
       
        <div class="certificate-id">SERTİFİKA NO: #2024-00123</div>
        <div class="premium-border"></div>
        
 
        
        <div class="certificate-content">
            <div class="header">
                <p> YAZILIM</p>
                <h1>KATILIM SERTİFİKASI</h1>
                <p>aşağıdaki şahsı onurlandırmak için takdim edilmiştir</p>
            </div>
            
            <div class="main-content">
                <div class="recipient-name">Ahmet Yılmaz</div>
                <p class="description">Dijital Strateji Konferansı etkinliğini üstün başarıyla tamamladığı<br>ve değerli katkılarından dolayı bu sertifika ile taltif edilmiştir</p>
                <p class="course-name">Dijital Strateji Konferansı 2030</p>
                <p class="date">18 Kasım 2030</p>
            </div>
            
       
        </div>
    </div>

    <script>
        // Dinamik veri girişi için örnek fonksiyonlar
        function updateCertificate(data) {
            if (data.recipientName) {
                document.querySelector('.recipient-name').textContent = data.recipientName;
            }
            if (data.courseName) {
                document.querySelector('.course-name').textContent = data.courseName;
            }
            if (data.date) {
                document.querySelector('.date').textContent = data.date;
            }
            if (data.certificateId) {
                document.querySelector('.certificate-id').textContent = 'SERTİFİKA NO: ' + data.certificateId;
            }
            if (data.sealName) {
                document.querySelector('.seal-name').textContent = data.sealName;
            }
            if (data.sealTitle) {
                document.querySelector('.seal-title').textContent = data.sealTitle;
            }
        }
        
        // Örnek kullanım:
        /*
      
        });
        */
    </script>
</body>
</html>