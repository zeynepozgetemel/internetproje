<?php
// Hataları görelim
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'inc/db.php';

// 1. GÜVENLİK: Giriş yapmamışsa index'e gönder
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// 2. KONTROL: ID gelmediyse dashboard'a gönder
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$event_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// 3. VERİ ÇEKME: Etkinlik detayını al
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    die("HATA: Böyle bir etkinlik bulunamadı!");
}

// 4. İŞLEM: Satın Alma (Butona basıldıysa)
$msg = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Tickets tablosuna kayıt ekle
    $stmt = $pdo->prepare("INSERT INTO tickets (user_id, event_id) VALUES (?, ?)");
    if ($stmt->execute([$user_id, $event_id])) {
        $msg = "success";
    } else {
        $msg = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Bilet Satın Al</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            
            <?php if($msg == 'success'): ?>
                <div class="card shadow border-success text-center p-5">
                    <div class="card-body">
                        <h1 class="display-1">🎉</h1>
                        <h2 class="text-success">Tebrikler!</h2>
                        <p class="lead">Biletiniz başarıyla oluşturuldu.</p>
                        <hr>
                        <a href="dashboard.php" class="btn btn-success btn-lg">Ana Sayfaya Dön</a>
                    </div>
                </div>
            
            <?php elseif($msg == 'error'): ?>
                <div class="alert alert-danger">Bir hata oluştu, lütfen tekrar deneyin.</div>
            
            <?php else: ?>
                <div class="card shadow">
                    <div class="card-header bg-dark text-white text-center">
                        <h4>Bilet Onayı</h4>
                    </div>
                    <div class="card-body text-center">
                        <h5 class="text-muted">Seçilen Etkinlik:</h5>
                        <h2 class="card-title fw-bold"><?= htmlspecialchars($event['title']) ?></h2>
                        <p class="text-primary fs-5">
                            📅 <?= date('d.m.Y H:i', strtotime($event['event_date'])) ?>
                        </p>
                        
                        <hr>
                        
                        <p>Ödenecek Tutar:</p>
                        <h1 class="display-4 text-success fw-bold"><?= $event['price'] ?> ₺</h1>
                        
                        <div class="alert alert-info mt-3">
                            Sayın <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>, işlemi onaylıyor musunuz?
                        </div>

                        <form method="POST">
                            <button type="submit" class="btn btn-success w-100 btn-lg p-3">
                                ✅ Ödemeyi Onayla ve Bitir
                            </button>
                        </form>
                        
                        <a href="dashboard.php" class="btn btn-link text-muted mt-3">İptal Et</a>
                    </div>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

</body>
</html>