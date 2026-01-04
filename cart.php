<?php
session_start();
require_once 'inc/db.php';

if (!isset($_SESSION['cart_new'])) { $_SESSION['cart_new'] = []; }

// --- 🛡️ GÜVENLİK KONTROLÜ: SATILMIŞ KOLTUKLARI TEMİZLE 🛡️ ---
$removed_items = []; // Silinenleri not alalım

foreach ($_SESSION['cart_new'] as $key => $item) {
    if (!empty($item['seat_numbers'])) {
        $seats = explode(',', $item['seat_numbers']);
        $sess_id = $item['session_id'] ?? 0;
        
        // Bu koltuklar veritabanında var mı? (Satılmış mı?)
        foreach ($seats as $seat) {
            $stmt = $pdo->prepare("SELECT id FROM tickets WHERE event_id = ? AND session_id = ? AND seat_number = ?");
            $stmt->execute([$item['event_id'], $sess_id, trim($seat)]);
            
            if ($stmt->rowCount() > 0) {
                // EYVAH! Bilet satılmış. Sepetten sil.
                unset($_SESSION['cart_new'][$key]);
                $removed_items[] = "Etkinlik ID: {$item['event_id']} - Koltuk: $seat";
                break; // Bir koltuk bile doluysa tüm paketi sileriz
            }
        }
    }
}
// -----------------------------------------------------------

$action = $_REQUEST['action'] ?? null;

// --- 1. EKLEME ---
if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $event_id = $_POST['id'];
    $qty = (int)$_POST['qty']; 
    $session_id = isset($_POST['session_id']) ? (int)$_POST['session_id'] : 0;
    $seat_numbers = isset($_POST['selected_seats']) ? trim($_POST['selected_seats']) : '';

    // Eklemeden Önce Son Kontrol: Veritabanında var mı?
    if (!empty($seat_numbers)) {
        $check_seats = explode(',', $seat_numbers);
        foreach($check_seats as $seat) {
            $stmt = $pdo->prepare("SELECT id FROM tickets WHERE event_id=? AND session_id=? AND seat_number=?");
            $stmt->execute([$event_id, $session_id, trim($seat)]);
            if($stmt->rowCount() > 0) {
                if (isset($_POST['ajax'])) { echo json_encode(['status'=>'error', 'message'=>"Hata: $seat numaralı koltuk az önce satıldı!"]); exit; }
                header("Location: dashboard.php"); exit;
            }
        }
    }

    // Sepet İçi Çakışma Kontrolü
    if (!empty($seat_numbers)) {
        $new_seats_arr = explode(',', $seat_numbers);
        foreach ($_SESSION['cart_new'] as $item) {
            if ($item['event_id'] == $event_id && isset($item['session_id']) && $item['session_id'] == $session_id) {
                if (!empty($item['seat_numbers'])) {
                    $intersect = array_intersect($new_seats_arr, explode(',', $item['seat_numbers']));
                    if (!empty($intersect)) {
                        if (isset($_POST['ajax'])) { echo json_encode(['status'=>'error', 'message'=>'Bu koltuk zaten sepetinizde.']); exit; }
                    }
                }
            }
        }
    }

    $uniqueKey = 'evt_' . $event_id . '_ses_' . $session_id . '_' . time() . '_' . rand(100,999);
    $_SESSION['cart_new'][$uniqueKey] = [
        'event_id' => $event_id,
        'session_id' => $session_id,
        'qty' => $qty,
        'seat_numbers' => $seat_numbers,
        'added_at' => time()
    ];

    if (isset($_POST['ajax'])) { echo json_encode(['status'=>'success']); exit; }
    header("Location: cart.php"); exit;
}

// --- 2. SİLME ---
if ($action == 'remove') {
    unset($_SESSION['cart_new'][$_GET['key']]);
    header("Location: cart.php"); exit;
}

// --- 3. ARTIRMA / AZALTMA ---
if ($action == 'increase') {
    $key = $_GET['key'];
    if (isset($_SESSION['cart_new'][$key]) && empty($_SESSION['cart_new'][$key]['seat_numbers'])) {
        if ($_SESSION['cart_new'][$key]['qty'] < 20) $_SESSION['cart_new'][$key]['qty']++;
    }
    header("Location: cart.php"); exit;
}
if ($action == 'decrease') {
    $key = $_GET['key'];
    if (isset($_SESSION['cart_new'][$key]) && empty($_SESSION['cart_new'][$key]['seat_numbers'])) {
        if ($_SESSION['cart_new'][$key]['qty'] > 1) $_SESSION['cart_new'][$key]['qty']--;
    }
    header("Location: cart.php"); exit;
}

// --- 4. CHECKOUT (SON VE KESİN KONTROL) ---
if ($action == 'checkout') {
    if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
    
    // Satın almadan hemen önce TEKRAR veritabanı kontrolü (Race Condition için)
    foreach ($_SESSION['cart_new'] as $key => $item) {
        if (!empty($item['seat_numbers'])) {
            $seats = explode(',', $item['seat_numbers']);
            $sess_id = $item['session_id'] ?? 0;
            foreach ($seats as $seat) {
                $stmt = $pdo->prepare("SELECT id FROM tickets WHERE event_id=? AND session_id=? AND seat_number=?");
                $stmt->execute([$item['event_id'], $sess_id, trim($seat)]);
                if ($stmt->rowCount() > 0) {
                    // Hata var, satın alma iptal
                    unset($_SESSION['cart_new'][$key]); // O ürünü sil
                    header("Location: cart.php?error=sold_out"); exit; 
                }
            }
        }
    }

    // Her şey temizse kaydet
    foreach ($_SESSION['cart_new'] as $item) {
        $sess_id = $item['session_id'] ?? 0;
        if (!empty($item['seat_numbers'])) {
            $seats = explode(',', $item['seat_numbers']);
            foreach ($seats as $seat) {
                $stmt = $pdo->prepare("INSERT INTO tickets (user_id, event_id, session_id, seat_number) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $item['event_id'], $sess_id, trim($seat)]);
            }
        } else {
            for($i=0; $i<$item['qty']; $i++) {
                $stmt = $pdo->prepare("INSERT INTO tickets (user_id, event_id, session_id, seat_number) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $item['event_id'], $sess_id, 'GENEL']);
            }
        }
    }
    $_SESSION['cart_new'] = [];
    header("Location: my_tickets.php"); exit;
}

// --- GÖRÜNTÜLEME ---
$cart_items = [];
$total_price = 0;
foreach ($_SESSION['cart_new'] as $key => $item) {
    $stmt = $pdo->prepare("SELECT title, price, image_url, event_date FROM events WHERE id = ?");
    $stmt->execute([$item['event_id']]);
    $evt = $stmt->fetch(PDO::FETCH_ASSOC);
    if($evt) {
        $display_date = $evt['event_date'];
        if (isset($item['session_id']) && $item['session_id'] > 0) {
            $stmtS = $pdo->prepare("SELECT session_date, session_time FROM event_sessions WHERE id = ?");
            $stmtS->execute([$item['session_id']]);
            $ses = $stmtS->fetch();
            if($ses) $display_date = $ses['session_date'] . ' ' . $ses['session_time'];
        }
        $total = $evt['price'] * $item['qty'];
        $cart_items[] = [
            'key'=>$key, 'title'=>$evt['title'], 'image'=>$evt['image_url'], 'price'=>$evt['price'],
            'qty'=>$item['qty'], 'total'=>$total, 'date'=>$display_date, 'seats'=>$item['seat_numbers']
        ];
        $total_price += $total;
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sepetim</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; }
        .text-mor { color: var(--ana-mor); }
        .btn-qty { width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #ddd; background: #fff; color: var(--ana-mor); text-decoration: none; font-weight: bold; }
        .qty-box { width: 40px; text-align: center; display: inline-block; font-weight: bold; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-custom mb-4 p-3 shadow"><div class="container"><a class="navbar-brand fw-bold" href="dashboard.php">Sepetim</a><a href="dashboard.php" class="btn btn-sm btn-outline-light rounded-pill">Alışverişe Dön</a></div></nav>

<div class="container">
    
    <?php if(!empty($removed_items)): ?>
        <div class="alert alert-danger shadow-sm rounded-4 mb-4">
            <h5 class="fw-bold"><i class="fas fa-exclamation-triangle"></i> Bazı ürünler sepetinizden çıkarıldı!</h5>
            <p class="mb-0">Aşağıdaki biletler siz satın almadan önce başkası tarafından alındığı için sepetinizden silindi:</p>
            <ul class="mb-0 mt-2 small">
                <?php foreach($removed_items as $msg): ?>
                    <li><?= $msg ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['error']) && $_GET['error'] == 'sold_out'): ?>
        <div class="alert alert-danger shadow-sm rounded-4 mb-4">
            <strong>⚠️ İşlem Başarısız!</strong> Ödeme sırasında seçtiğiniz bazı koltuklar başkası tarafından satın alındı. Lütfen kontrol edip tekrar deneyin.
        </div>
    <?php endif; ?>

    <div class="card shadow border-0 rounded-4">
        <div class="card-body p-4">
            <h4 class="mb-4 fw-bold text-mor">🛒 Alışveriş Sepeti</h4>
            
            <?php if(!empty($cart_items)): ?>
                <table class="table align-middle">
                    <thead><tr><th>Etkinlik</th><th>Adet / Koltuk</th><th>Fiyat</th><th>Toplam</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach($cart_items as $c): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $c['image'] ?>" width="60" class="rounded me-3 shadow-sm">
                                        <div>
                                            <h6 class="mb-0 fw-bold"><?= htmlspecialchars($c['title']) ?></h6>
                                            <small class="text-muted"><i class="far fa-clock me-1"></i><?= date('d.m.Y H:i', strtotime($c['date'])) ?></small>
                                            <?php if(!empty($c['seats'])): ?>
                                                <div class="mt-1"><span class="badge bg-warning text-dark"><i class="fas fa-couch me-1"></i> <?= $c['seats'] ?></span></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if(empty($c['seats'])): ?>
                                        <div class="d-flex align-items-center bg-light rounded-pill border p-1" style="width: fit-content;">
                                            <a href="cart.php?action=decrease&key=<?= $c['key'] ?>" class="btn-qty shadow-sm"><i class="fas fa-minus small"></i></a>
                                            <span class="qty-box mx-2"><?= $c['qty'] ?></span>
                                            <a href="cart.php?action=increase&key=<?= $c['key'] ?>" class="btn-qty shadow-sm"><i class="fas fa-plus small"></i></a>
                                        </div>
                                    <?php else: ?>
                                        <span class="fw-bold px-3"><?= $c['qty'] ?> Adet</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= number_format($c['price'], 0, '', '.') ?> ₺</td>
                                <td class="fw-bold text-mor fs-5"><?= number_format($c['total'], 0, '', '.') ?> ₺</td>
                                <td><a href="cart.php?action=remove&key=<?= $c['key'] ?>" class="btn btn-sm btn-outline-danger rounded-circle shadow-sm"><i class="fas fa-trash"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="text-end mt-4 border-top pt-3">
                    <h3 class="mb-3">Genel Toplam: <span class="text-mor"><?= number_format($total_price, 0, '', '.') ?> ₺</span></h3>
                    <a href="cart.php?action=checkout" class="btn btn-sari btn-lg px-5 rounded-pill shadow">ÖDEMEYİ TAMAMLA <i class="fas fa-chevron-right ms-2"></i></a>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-basket fa-4x text-muted mb-3 opacity-25"></i>
                    <h4 class="text-muted">Sepetin şu an boş.</h4>
                    <a href="dashboard.php" class="btn btn-outline-primary rounded-pill mt-3">Etkinliklere Göz At</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>