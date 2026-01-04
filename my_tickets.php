<?php
session_start();
require_once 'inc/db.php';

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];

try {
    // 🔥 DÜZELTME BURADA YAPILDI: 'created_at' yerine 't.id' kullanıldı 🔥
    $sql = "SELECT t.*, 
                   e.title, 
                   e.image_url, 
                   e.event_date as main_date,
                   v.name as venue_name,
                   s.session_date, 
                   s.session_time
            FROM tickets t
            JOIN events e ON t.event_id = e.id
            LEFT JOIN venues v ON e.venue_id = v.id
            LEFT JOIN event_sessions s ON t.session_id = s.id
            WHERE t.user_id = ? 
            ORDER BY t.id DESC"; // <-- ESKİSİ: t.created_at DESC (Hata veriyordu)

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Hata olursa göster
    echo '<div style="background-color: #ffebee; color: #c62828; padding: 20px; text-align: center; border: 1px solid #ef9a9a; margin: 20px; font-family: sans-serif; border-radius: 10px;">';
    echo '<h3 style="margin-top:0;">⚠️ Bir Hata Oluştu</h3>';
    echo '<p><b>Hata Mesajı:</b> ' . $e->getMessage() . '</p>';
    echo '</div>';
    exit;
}

// Tarih Formatlama Fonksiyonu
function tarih_format($date, $time = null) {
    if(!$date) return '-';
    $timeStr = ($time && $time != '00:00:00') ? $time : '00:00';
    $ts = strtotime($date . ' ' . $timeStr);
    $aylar = [1=>'Ocak',2=>'Şubat',3=>'Mart',4=>'Nisan',5=>'Mayıs',6=>'Haziran',7=>'Temmuz',8=>'Ağustos',9=>'Eylül',10=>'Ekim',11=>'Kasım',12=>'Aralık'];
    return date('d', $ts) . ' ' . $aylar[(int)date('n', $ts)] . ' ' . date('Y', $ts) . ' • ' . date('H:i', $ts);
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Biletlerim</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        .text-mor { color: var(--ana-mor); }
        .ticket-card { border: none; border-radius: 15px; overflow: hidden; transition: 0.3s; background: #fff; }
        .ticket-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(74,0,224,0.1); }
        .qr-area { background: #f8f9fa; display: flex; flex-direction: column; align-items: center; justify-content: center; border-left: 2px dashed #ddd; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-custom mb-5 p-3 shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">Biletlerim</a>
        <a href="dashboard.php" class="btn btn-sm btn-outline-light rounded-pill">Ana Sayfa</a>
    </div>
</nav>

<div class="container mb-5">
    <h3 class="fw-bold text-mor mb-4"><i class="fas fa-ticket-alt me-2"></i> Satın Aldığım Biletler</h3>

    <?php if(count($tickets) > 0): ?>
        <div class="row">
            <?php foreach($tickets as $t): ?>
                <?php 
                    $has_session = !empty($t['session_date']);
                    $gosterim_tarih = $has_session ? $t['session_date'] : $t['main_date'];
                    $gosterim_saat = $has_session ? $t['session_time'] : date('H:i', strtotime($t['main_date']));
                    $koltuk_no = isset($t['seat_number']) ? $t['seat_number'] : 'GENEL';
                ?>
                <div class="col-md-6 mb-4">
                    <div class="card ticket-card shadow-sm h-100">
                        <div class="row g-0 h-100">
                            <div class="col-4">
                                <img src="<?= htmlspecialchars($t['image_url'] ?? 'uploads/default_event.jpg') ?>" class="h-100 w-100 object-fit-cover" alt="Etkinlik">
                            </div>
                            
                            <div class="col-5 p-3 d-flex flex-column justify-content-center">
                                <h6 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($t['title']) ?></h6>
                                <div class="small text-muted mb-2">
                                    <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($t['venue_name'] ?? 'Mekan Belirtilmemiş') ?>
                                </div>
                                
                                <div class="mb-2">
                                    <span class="badge bg-light text-dark border">
                                        <i class="far fa-calendar-alt me-1"></i> <?= tarih_format($gosterim_tarih, $gosterim_saat) ?>
                                    </span>
                                </div>

                                <div>
                                    <?php if($koltuk_no && $koltuk_no != 'GENEL'): ?>
                                        <span class="badge bg-warning text-dark fs-6">
                                            <i class="fas fa-couch me-1"></i> Koltuk: <?= htmlspecialchars($koltuk_no) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Genel Giriş / Ayakta</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-3 qr-area">
                                <i class="fas fa-qrcode fa-3x text-dark opacity-50 mb-2"></i>
                                <small class="text-muted" style="font-size:0.6rem;">#<?= 1000 + $t['id'] ?></small>
                                <span class="badge bg-success mt-2">ÖDENDİ</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-light text-center py-5 shadow-sm rounded-4">
            <h4 class="text-muted">Henüz bilet almadınız.</h4>
            <a href="dashboard.php" class="btn btn-outline-primary rounded-pill mt-3">Etkinliklere Göz At</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>