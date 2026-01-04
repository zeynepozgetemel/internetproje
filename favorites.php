<?php
session_start();
require_once 'inc/db.php';

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];

// FAVORİLERİ ÇEK (favorites tablosu ile events tablosunu birleştiriyoruz)
$sql = "SELECT e.*, v.name as venue_name, c.name as cat_name 
        FROM favorites f
        JOIN events e ON f.event_id = e.id
        LEFT JOIN venues v ON e.venue_id = v.id
        LEFT JOIN categories c ON e.category_id = c.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$fav_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Sepet Sayısı (Navbar için)
$cart_total_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) { if(is_numeric($qty)) $cart_total_count += $qty; }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Favorilerim</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; transition: 0.2s; }
        .btn-sari:hover { background-color: #e6b800; color: #000; }
        .text-mor { color: var(--ana-mor) !important; }

        /* Kart Tasarımı */
        .card { border: none; border-radius: 15px; transition: transform 0.3s; overflow: hidden; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(74, 0, 224, 0.15) !important; }
        .img-container { width: 100%; height: 200px; overflow: hidden; position: relative; }
        .img-container img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .card:hover .img-container img { transform: scale(1.1); }
        .kategori-badge { background-color: var(--canli-sari); color: #000; font-weight: bold; position: absolute; top: 15px; right: 15px; padding: 5px 12px; border-radius: 20px; }
        
        .btn-remove-fav {
            position: absolute; top: 15px; left: 15px; 
            background: rgba(255, 255, 255, 0.9); color: #e74c3c; 
            width: 35px; height: 35px; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s; text-decoration: none;
        }
        .btn-remove-fav:hover { background: #e74c3c; color: white; transform: scale(1.1); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom mb-4 p-3 shadow-lg">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><i class="fas fa-ticket-alt text-warning"></i> BiletSistemi</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Ana Sayfa</a></li>
                <li class="nav-item"><a class="nav-link active fw-bold" href="favorites.php">Favorilerim</a></li>
            </ul>
            <a href="cart.php" class="btn btn-sari me-3 position-relative rounded-pill px-4">
                <i class="fas fa-shopping-cart"></i> Sepet
                <?php if($cart_total_count > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light"><?= $cart_total_count ?></span><?php endif; ?>
            </a>
        </div>
    </div>
</nav>

<div class="container">
    
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold text-mor"><i class="fas fa-heart text-danger"></i> Favori Etkinliklerim</h3>
            <p class="text-muted">Beğendiğin etkinlikler burada saklanır.</p>
        </div>
    </div>

    <div class="row">
        <?php if(count($fav_events) > 0): ?>
            <?php foreach($fav_events as $evt): ?>
                <?php $img_src = !empty($evt['image_url']) ? $evt['image_url'] : 'uploads/default_event.jpg'; ?>
                
                <div class="col-md-3 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="img-container">
                            <img src="<?= htmlspecialchars($img_src) ?>" alt="Etkinlik">
                            <span class="kategori-badge"><?= htmlspecialchars($evt['cat_name'] ?? 'Genel') ?></span>
                            
                            <a href="toggle_fav.php?id=<?= $evt['id'] ?>" class="btn-remove-fav shadow-sm" title="Favorilerden Çıkar">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                        <div class="card-body d-flex flex-column p-3">
                            <div class="text-mor small fw-bold mb-1"><i class="fas fa-calendar-day"></i> <?= date('d.m.Y', strtotime($evt['event_date'])) ?></div>
                            <h6 class="card-title fw-bold text-dark mb-1 text-truncate">
                                <a href="event_details.php?id=<?= $evt['id'] ?>" class="text-decoration-none text-dark stretched-link"><?= htmlspecialchars($evt['title']) ?></a>
                            </h6>
                            <p class="text-muted small mb-2 text-truncate"><?= htmlspecialchars($evt['artist']) ?></p>
                            
                            <hr class="my-2 opacity-25">
                            
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-mor"><?= number_format($evt['price'], 0, '', '') ?> ₺</span>
                                <a href="event_details.php?id=<?= $evt['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 position-relative" style="z-index: 2;">İncele</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="bg-white p-5 rounded-4 shadow-sm d-inline-block">
                    <i class="far fa-heart fa-4x text-muted mb-3 opacity-25"></i>
                    <h4 class="text-muted">Henüz favori etkinliğin yok.</h4>
                    <p class="text-muted small">Beğendiğin konserleri kalp ikonuna basarak buraya ekleyebilirsin.</p>
                    <a href="dashboard.php" class="btn btn-mor text-white mt-3 px-4 rounded-pill" style="background:var(--ana-mor);">Keşfetmeye Başla</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>