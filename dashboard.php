<?php
session_start();
require_once 'inc/db.php';

// --- OTO-LOGIN KISMI (Beni Hatırla) ---
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    list($cookie_id, $cookie_hash) = explode('__', $_COOKIE['remember_me']);
    if (md5($cookie_id . "gizli_anahtar_999") === $cookie_hash) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$cookie_id]);
        $user = $stmt->fetch();
        if ($user) {
            $_SESSION['user_id'] = $user['id']; 
            $_SESSION['user_name'] = $user['name']; 
            $_SESSION['user_role'] = $user['role'];
        }
    }
}

// --- ARTIK ZORUNLU YÖNLENDİRME YOK! ---
// Kullanıcı giriş yapmış mı kontrol edelim, yapmamışsa "guest" (misafir) diyelim.
$user_id = $_SESSION['user_id'] ?? 0;
$user_role = $_SESSION['user_role'] ?? 'guest';
$user_name = $_SESSION['user_name'] ?? '';

// PARAMETRELER
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 9; 
$offset = ($page - 1) * $limit;

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$cat_filter = isset($_GET['cat_id']) ? (int)$_GET['cat_id'] : 0;

// SORGULAR
$where_clauses = []; $params = [];
if ($search) { $where_clauses[] = "(e.title LIKE ? OR v.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($cat_filter > 0) { $where_clauses[] = "e.category_id = ?"; $params[] = $cat_filter; }
$where_sql = count($where_clauses) > 0 ? " WHERE " . implode(" AND ", $where_clauses) : "";

// Sayfalama Hesabı
$stmt_count = $pdo->prepare("SELECT COUNT(*) FROM events e LEFT JOIN venues v ON e.venue_id = v.id $where_sql");
$stmt_count->execute($params);
$total_events = $stmt_count->fetchColumn();
$total_pages = ceil($total_events / $limit);

// Verileri Çek
$sql = "SELECT e.*, v.name as venue_name, c.name as cat_name FROM events e LEFT JOIN venues v ON e.venue_id = v.id LEFT JOIN categories c ON e.category_id = c.id $where_sql ORDER BY e.event_date ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Sepet Sayısı (Sadece üyeler için)
$cart_total_count = 0;
if ($user_role == 'user' && isset($_SESSION['cart_new']) && is_array($_SESSION['cart_new'])) { 
    $cart_total_count = count($_SESSION['cart_new']); 
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Ana Sayfa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; transition: 0.2s; }
        .btn-sari:hover { background-color: #e6b800; color: #000; }
        .text-mor { color: var(--ana-mor) !important; }

        .card { border: none; border-radius: 15px; transition: transform 0.3s; overflow: hidden; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(74, 0, 224, 0.15) !important; }
        .img-container { width: 100%; height: 220px; overflow: hidden; position: relative; }
        .img-container img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .card:hover .img-container img { transform: scale(1.1); }
        .kategori-badge { background-color: var(--canli-sari); color: #000; font-weight: bold; position: absolute; top: 15px; right: 15px; padding: 5px 12px; border-radius: 20px; }

        /* Kategori Slider */
        .cat-scroll-container { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px; white-space: nowrap; -webkit-overflow-scrolling: touch; }
        .cat-scroll-container::-webkit-scrollbar { height: 6px; }
        .cat-scroll-container::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }
        .btn-cat { border: 1px solid #ddd; background: #fff; color: #555; padding: 8px 20px; border-radius: 50px; text-decoration: none; font-weight: bold; transition: all 0.2s; }
        .btn-cat:hover, .btn-cat.active { background: var(--ana-mor); color: #fff; border-color: var(--ana-mor); transform: translateY(-2px); }

        /* Sayfalama */
        .pagination { gap: 10px; align-items: center; }
        .page-link { border: none; border-radius: 50% !important; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; color: var(--ana-mor); font-weight: bold; box-shadow: 0 4px 10px rgba(0,0,0,0.08); transition: all 0.3s ease; }
        .page-item.active .page-link { background-color: var(--ana-mor); color: #fff; transform: scale(1.1); box-shadow: 0 8px 15px rgba(74, 0, 224, 0.3); }
        .page-link:hover { background-color: var(--canli-sari); color: #000; transform: translateY(-5px); }
        .page-item:first-child .page-link, .page-item:last-child .page-link { border-radius: 30px !important; width: auto; padding: 0 20px; }
        .page-item.disabled .page-link { background-color: #f0f0f0; color: #ccc; box-shadow: none; transform: none; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom mb-4 p-3 shadow-lg">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3" href="dashboard.php"><i class="fas fa-ticket-alt text-warning"></i> BiletSistemi</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navbarNav">
            
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active fw-bold" href="dashboard.php">Etkinlikler</a></li>
                
                <?php if($user_role == 'user'): ?>
                    <li class="nav-item"><a class="nav-link" href="my_tickets.php">Biletlerim</a></li>
                    <li class="nav-item"><a class="nav-link" href="favorites.php"><i class="fas fa-heart text-danger"></i> Favorilerim</a></li>
                <?php endif; ?>
                
                <?php if($user_role == 'organizer'): ?>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="my_events.php">Yönetim Paneli</a></li>
                <?php endif; ?>
                
                <?php if($user_role == 'admin'): ?>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold border border-warning rounded px-3 ms-2" href="admin.php">ADMIN PANELİ</a></li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                
                <?php if($user_role == 'guest'): ?>
                    <a href="login.php" class="btn btn-outline-light rounded-pill px-4 fw-bold">Giriş Yap</a>
                    <a href="register.php" class="btn btn-sari rounded-pill px-4 fw-bold">Kayıt Ol</a>
                
                <?php else: ?>
                    <?php if($user_role == 'user'): ?>
                        <a href="cart.php" class="btn btn-sari me-2 position-relative rounded-pill px-4">
                            <i class="fas fa-shopping-cart"></i> Sepet
                            <?php if($cart_total_count > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light"><?= $cart_total_count ?></span><?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <div class="text-white d-flex align-items-center gap-2 bg-black bg-opacity-25 px-3 py-2 rounded-pill">
                        <i class="fas fa-user-circle fa-lg"></i>
                        <span class="small fw-bold me-1"><?= htmlspecialchars($user_name) ?></span>
                        <a href="logout.php" class="text-warning text-decoration-none small fw-bold">Çıkış</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>

<div class="container">
    
    <div class="row justify-content-center mb-4">
        <div class="col-md-10">
            <form method="GET" class="position-relative mb-3">
                <?php if($cat_filter): ?><input type="hidden" name="cat_id" value="<?= $cat_filter ?>"><?php endif; ?>
                <input type="text" name="q" class="form-control form-control-lg rounded-pill shadow-sm border-0 ps-4 py-3" placeholder="Sanatçı, konser veya mekan ara..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-mor text-white rounded-pill position-absolute top-0 end-0 m-1 px-4 py-2 mt-2" style="background:var(--ana-mor);">Ara</button>
            </form>
            <div class="cat-scroll-container">
                <a href="dashboard.php?q=<?= urlencode($search) ?>" class="btn-cat <?= $cat_filter == 0 ? 'active' : '' ?>">Tümü</a>
                <?php foreach($cats as $cat): ?>
                    <a href="dashboard.php?cat_id=<?= $cat['id'] ?>&q=<?= urlencode($search) ?>" class="btn-cat <?= $cat_filter == $cat['id'] ? 'active' : '' ?>"><?= htmlspecialchars($cat['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row">
        <?php if(count($events) > 0): ?>
            <?php foreach($events as $evt): ?>
                <?php 
                    $img_src = !empty($evt['image_url']) ? $evt['image_url'] : 'uploads/default_event.jpg'; 
                ?>
                <div class="col-md-4 mb-5">
                    <div class="card h-100 shadow-sm">
                        <div class="img-container">
                            <img src="<?= htmlspecialchars($img_src) ?>" alt="Etkinlik">
                            <span class="kategori-badge"><?= htmlspecialchars($evt['cat_name'] ?? 'Genel') ?></span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="text-mor small fw-bold mb-2"><i class="fas fa-calendar-day"></i> <?= date('d.m.Y • H:i', strtotime($evt['event_date'])) ?></div>
                            <h5 class="card-title fw-bold text-dark mb-1">
                                <a href="event_details.php?id=<?= $evt['id'] ?>" class="text-decoration-none text-dark stretched-link"><?= htmlspecialchars($evt['title']) ?></a>
                            </h5>
                            
                            <p class="text-muted small mb-3"><i class="fas fa-map-pin text-danger"></i> <?= htmlspecialchars($evt['venue_name'] ?? 'Belirsiz') ?></p>
                            <hr class="my-2 text-muted opacity-25">
                            <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                                <div><span class="d-block small text-muted">Bilet Fiyatı</span><h4 class="mb-0 fw-bold text-mor"><?= number_format($evt['price'], 0, '', '') ?> ₺</h4></div>
                                
                                <a href="event_details.php?id=<?= $evt['id'] ?>" class="btn btn-sari rounded-pill px-4 shadow-sm text-decoration-none">
                                    <?= ($user_role == 'guest') ? 'Giriş Yap & Al' : 'İncele' ?>
                                </a>

                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12"><div class="alert alert-light text-center py-5 shadow-sm rounded-4"><h4 class="text-muted">Etkinlik bulunamadı.</h4></div></div>
        <?php endif; ?>
    </div>

    <?php if($total_pages > 0): ?>
        <nav aria-label="Page navigation" class="mb-5">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page-1 ?>&q=<?= urlencode($search) ?>&cat_id=<?= $cat_filter ?>"><i class="fas fa-chevron-left me-1"></i> Önceki</a>
                </li>
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&cat_id=<?= $cat_filter ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&q=<?= urlencode($search) ?>&cat_id=<?= $cat_filter ?>">Sonraki <i class="fas fa-chevron-right ms-1"></i></a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>