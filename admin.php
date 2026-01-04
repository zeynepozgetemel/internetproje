<?php
session_start();
require_once 'inc/db.php';

// GÜVENLİK
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') { header("Location: login.php"); exit; }

$msg = ""; 
$error = "";

// --- 1. SİLME İŞLEMLERİ ---
if (isset($_GET['del_cat'])) {
    $id = $_GET['del_cat'];
    $check = $pdo->prepare("SELECT COUNT(*) FROM events WHERE category_id = ?");
    $check->execute([$id]);
    if ($check->fetchColumn() > 0) { $error = "Bu kategori dolu, silinemez!"; } 
    else { $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]); header("Location: admin.php"); exit; }
}

if (isset($_GET['del_venue'])) {
    $id = $_GET['del_venue'];
    $check = $pdo->prepare("SELECT COUNT(*) FROM events WHERE venue_id = ?");
    $check->execute([$id]);
    if ($check->fetchColumn() > 0) { $error = "Bu mekan dolu, silinemez!"; } 
    else { $pdo->prepare("DELETE FROM venues WHERE id = ?")->execute([$id]); header("Location: admin.php"); exit; }
}

if (isset($_GET['del_user']) && $_GET['del_user'] != $_SESSION['user_id']) {
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$_GET['del_user']]); 
    header("Location: admin.php?msg=deleted"); exit;
}

// --- 2. EKLEME İŞLEMLERİ ---

// A) Kategori Ekle
if (isset($_POST['add_category'])) { 
    $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([trim($_POST['cat_name'])]); 
    header("Location: admin.php"); exit; 
}

// B) Mekan Ekle
if (isset($_POST['add_venue'])) { 
    $name = trim($_POST['ven_name']);
    $capacity = $_POST['capacity'];
    $address = trim($_POST['ven_address']); 
    $pdo->prepare("INSERT INTO venues (name, capacity, address) VALUES (?, ?, ?)")->execute([$name, $capacity, $address]); 
    header("Location: admin.php"); exit; 
}

// C) 🔥 YENİ KULLANICI EKLEME (Senin İstediğin Özellik) 🔥
if (isset($_POST['add_user'])) {
    $u_name  = trim($_POST['u_name']);
    $u_email = trim($_POST['u_email']);
    $u_pass  = $_POST['u_pass'];
    $u_role  = $_POST['u_role']; // admin, organizer, user

    // Email kontrolü (Aynı mailden var mı?)
    $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $checkEmail->execute([$u_email]);

    if ($checkEmail->rowCount() > 0) {
        $error = "Bu e-posta adresiyle zaten bir kullanıcı var!";
    } else {
        // Şifreyi şifrele (Hash)
        $hashed_pass = password_hash($u_pass, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$u_name, $u_email, $hashed_pass, $u_role])) {
            header("Location: admin.php?msg=user_added"); exit;
        } else {
            $error = "Kullanıcı eklenirken hata oluştu.";
        }
    }
}

// --- VERİLERİ ÇEKME ---
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC); // En son eklenen en üstte
$cats = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$venues = $pdo->query("SELECT * FROM venues ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

if(isset($_GET['msg']) && $_GET['msg']=='user_added') $msg = "Yeni kullanıcı başarıyla oluşturuldu! 🎉";
if(isset($_GET['msg']) && $_GET['msg']=='deleted') $msg = "Kayıt silindi.";
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Admin Paneli</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        
        .card-header-custom { background-color: var(--ana-mor); color: white; font-weight: bold; }
        
        .btn-sari { background-color: var(--canli-sari); color: #000; border: none; font-weight: bold; transition: 0.2s; }
        .btn-sari:hover { background-color: #e6b800; transform: scale(1.05); }
        
        .badge-role-admin { background-color: #dc3545; }
        .badge-role-organizer { background-color: #ffc107; color: #000; }
        .badge-role-user { background-color: #6c757d; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-custom mb-4 p-3 shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">🛡️ ADMİN <span class="text-warning">PANELİ</span></a>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm rounded-pill">Siteye Dön</a>
    </div>
</nav>

<div class="container pb-5">
    
    <?php if($msg): ?><div class="alert alert-success shadow-sm rounded-4 text-center">✅ <?= $msg ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-danger shadow-sm rounded-4 text-center">⚠️ <?= $error ?></div><?php endif; ?>

    <div class="row">
        
        <div class="col-md-5">
            
            <div class="card mb-4 shadow-sm border-0 rounded-4 overflow-hidden">
                <div class="card-header card-header-custom">📂 Kategoriler</div>
                <div class="card-body">
                    <form method="POST" class="d-flex gap-2 mb-3">
                        <input type="text" name="cat_name" class="form-control" placeholder="Yeni Kategori..." required>
                        <button type="submit" name="add_category" class="btn btn-sari"><i class="fas fa-plus"></i></button>
                    </form>
                    <ul class="list-group list-group-flush" style="max-height: 200px; overflow-y: auto;">
                        <?php foreach($cats as $c): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($c['name']) ?>
                                <div>
                                    <a href="category_fields.php?cat_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill me-1" title="Özel Alanlar"><i class="fas fa-cog"></i></a>
                                    <a href="admin.php?del_cat=<?= $c['id'] ?>" onclick="return confirm('Sil?')" class="btn btn-outline-danger btn-sm rounded-pill"><i class="fas fa-trash"></i></a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <span>📍 Mekanlar (Hızlı Ekle)</span>
                    <a href="admin_venues.php" class="btn btn-sm btn-sari rounded-pill shadow-sm px-3">
                        <i class="fas fa-sliders-h me-1"></i> YÖNET
                    </a>
                </div>
                <div class="card-body">
                    <form method="POST" class="mb-3">
                        <div class="mb-2"><input type="text" name="ven_name" class="form-control" placeholder="Mekan Adı" required></div>
                        <div class="mb-2"><input type="text" name="ven_address" class="form-control" placeholder="Adres" required></div>
                        <div class="input-group">
                            <input type="number" name="capacity" class="form-control" placeholder="Kapasite" required>
                            <button type="submit" name="add_venue" class="btn btn-sari w-50">Ekle</button>
                        </div>
                    </form>
                    
                    <ul class="list-group list-group-flush" style="max-height:200px; overflow-y:auto;">
                        <?php foreach($venues as $v): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <div>
                                    <strong><?= htmlspecialchars($v['name']) ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars($v['address'] ?? '') ?></div>
                                </div>
                                <div>
                                    <a href="admin.php?del_venue=<?= $v['id'] ?>" onclick="return confirm('Sil?')" class="btn btn-outline-danger btn-sm rounded-pill"><i class="fas fa-trash"></i></a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            
            <div class="card shadow border-0 rounded-4 mb-4" style="background-color: #fdfbff; border: 2px dashed var(--acik-mor) !important;">
                <div class="card-body">
                    <h5 class="fw-bold mb-3" style="color: var(--ana-mor);"><i class="fas fa-user-plus"></i> Yeni Kullanıcı Oluştur</h5>
                    <form method="POST" class="row g-2">
                        <div class="col-md-6">
                            <input type="text" name="u_name" class="form-control" placeholder="Ad Soyad" required>
                        </div>
                        <div class="col-md-6">
                            <input type="email" name="u_email" class="form-control" placeholder="E-posta" required>
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="u_pass" class="form-control" placeholder="Şifre" required>
                        </div>
                        <div class="col-md-6">
                            <select name="u_role" class="form-select fw-bold text-dark" required>
                                <option value="" disabled selected>Rol Seçiniz...</option>
                                <option value="user">Kullanıcı (Standart)</option>
                                <option value="organizer">Organizatör (Etkinlik Ekler)</option>
                                <option value="admin">Yönetici (Admin)</option>
                            </select>
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" name="add_user" class="btn btn-sari w-100 rounded-pill shadow-sm">
                                <i class="fas fa-check-circle me-1"></i> KULLANICIYI SİSTEME EKLE
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow border-0 rounded-4 overflow-hidden">
                <div class="card-header card-header-custom">👥 Sistemdeki Kullanıcılar</div>
                <div class="card-body p-0">
                    <div style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light sticky-top"><tr><th>Ad Soyad</th><th>Rol</th><th>Email</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach($users as $u): ?>
                                    <tr>
                                        <td class="fw-bold">
                                            <?= htmlspecialchars($u['name']) ?>
                                            <?php if($u['id'] == $_SESSION['user_id']): ?>
                                                <span class="badge bg-success ms-1">Sen</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $badgeClass = 'badge-role-user';
                                                $roleName = 'Kullanıcı';
                                                
                                                if($u['role']=='admin') { $badgeClass='badge-role-admin'; $roleName='Yönetici'; }
                                                elseif($u['role']=='organizer') { $badgeClass='badge-role-organizer'; $roleName='Organizatör'; }
                                            ?>
                                            <span class="badge <?= $badgeClass ?>"><?= $roleName ?></span>
                                        </td>
                                        <td><?= $u['email'] ?></td>
                                        <td class="text-end">
                                            <?php if($u['role']!='admin' || $u['id'] != $_SESSION['user_id']): ?>
                                                <a href="admin.php?del_user=<?= $u['id'] ?>" onclick="return confirm('Bu kullanıcıyı ve tüm verilerini silmek istediğine emin misin?')" class="btn btn-sm btn-outline-danger rounded-pill"><i class="fas fa-trash"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>