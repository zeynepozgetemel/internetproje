<?php
session_start();
require_once 'inc/db.php';

// Güvenlik
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') { header("Location: login.php"); exit; }
if (!isset($_GET['cat_id'])) { header("Location: admin.php"); exit; }

$cat_id = $_GET['cat_id'];

// Kategori Adını Çek
$stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
$stmt->execute([$cat_id]);
$category = $stmt->fetch();

// Soru Ekleme
if (isset($_POST['add_field'])) {
    $label = trim($_POST['label']);
    $name = strtolower(str_replace([' ', 'ç','ğ','ı','ö','ş','ü'], ['_','c','g','i','o','s','u'], $label));
    $type = $_POST['type'];

    $sql = "INSERT INTO category_fields (category_id, field_label, field_name, field_type) VALUES (?, ?, ?, ?)";
    $pdo->prepare($sql)->execute([$cat_id, $label, $name, $type]);
    header("Location: category_fields.php?cat_id=$cat_id"); exit;
}

// Soru Silme
if (isset($_GET['del_field'])) {
    $pdo->prepare("DELETE FROM category_fields WHERE id = ?")->execute([$_GET['del_field']]);
    header("Location: category_fields.php?cat_id=$cat_id"); exit;
}

// Mevcut Soruları Çek
$fields = $pdo->prepare("SELECT * FROM category_fields WHERE category_id = ?");
$fields->execute([$cat_id]);
$field_list = $fields->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Soru Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }

        /* ÖZEL STİLLER */
        .bg-mor-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        .text-mor { color: var(--ana-mor); }
        
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; transition: 0.2s; }
        .btn-sari:hover { background-color: #e6b800; color: #000; transform: scale(1.02); }

        .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(74, 0, 224, 0.1); }
        .form-control, .form-select { border-radius: 10px; padding: 10px; border: 1px solid #ddd; }
        .form-control:focus, .form-select:focus { border-color: var(--ana-mor); box-shadow: 0 0 0 3px rgba(74, 0, 224, 0.1); }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="card overflow-hidden">
        
        <div class="card-header bg-mor-custom text-white d-flex justify-content-between align-items-center p-4">
            <h5 class="mb-0 fw-bold"><i class="fas fa-cog me-2"></i> "<?= htmlspecialchars($category['name']) ?>" Kategorisi İçin Alanlar</h5>
            <a href="admin.php" class="btn btn-sari rounded-pill px-4 shadow-sm">Geri Dön</a>
        </div>

        <div class="card-body p-4">
            
            <form method="POST" class="row g-3 mb-4 align-items-end p-4 bg-light rounded-4 border border-light shadow-sm">
                <div class="col-md-5">
                    <label class="fw-bold small text-mor">Soru Başlığı (Label)</label>
                    <input type="text" name="label" class="form-control" placeholder="Örn: Deplasman Takımı" required>
                </div>
                <div class="col-md-5">
                    <label class="fw-bold small text-mor">Veri Tipi</label>
                    <select name="type" class="form-select">
                        <option value="text">Kısa Yazı (Text)</option>
                        <option value="number">Sayı (Number)</option>
                        <option value="date">Tarih (Date)</option>
                        <option value="time">Saat (Time)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add_field" class="btn btn-sari w-100 rounded-pill shadow-sm">
                        <i class="fas fa-plus"></i> Ekle
                    </button>
                </div>
            </form>

            <div class="card border mb-3">
                <div class="card-header bg-white fw-bold text-muted border-bottom">
                    Mevcut Alanlar
                </div>
                <ul class="list-group list-group-flush">
                    <?php foreach($field_list as $f): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <strong class="text-dark fs-5"><?= htmlspecialchars($f['field_label']) ?></strong> 
                                <span class="badge bg-light text-secondary border ms-2">Tip: <?= $f['field_type'] ?></span>
                            </div>
                            <a href="?cat_id=<?= $cat_id ?>&del_field=<?= $f['id'] ?>" class="btn btn-outline-danger rounded-circle shadow-sm" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    
                    <?php if(!$field_list): ?>
                        <li class="list-group-item text-center text-muted py-5">
                            <i class="fas fa-clipboard-list fa-3x mb-3 opacity-25"></i>
                            <p class="mb-0">Henüz bu kategori için özel bir alan eklenmemiş.</p>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>