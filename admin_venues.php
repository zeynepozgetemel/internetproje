<?php
// 🔥 TARAYICI ÖNBELLEĞİNİ KAPAT 🔥
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

session_start();
require_once 'inc/db.php';

// Sadece Admin Girebilir
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') { header("Location: login.php"); exit; }

$msg = ""; $error = "";
$edit_mode = false;
$v_edit = [];

// --- DÜZENLEME MODU ---
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM venues WHERE id = ?");
    $stmt->execute([$id]);
    $v_edit = $stmt->fetch(PDO::FETCH_ASSOC);
    if($v_edit) $edit_mode = true;
}

// --- KAYDET / GÜNCELLE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $addr = trim($_POST['address']);
    $cap = (int)$_POST['capacity'];
    
    // Düzen Tipi
    $type = $_POST['layout_type']; 
    $rows = ($type == 'seated') ? (int)$_POST['row_count'] : 0;
    $cols = ($type == 'seated') ? (int)$_POST['col_count'] : 0;

    if (!empty($name) && $cap > 0) {
        if (isset($_POST['id']) && $_POST['id'] > 0) {
            // GÜNCELLE
            $sql = "UPDATE venues SET name=?, address=?, capacity=?, row_count=?, col_count=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$name, $addr, $cap, $rows, $cols, $_POST['id']])) {
                $msg = "Mekan başarıyla güncellendi! ✅";
                $edit_mode = false; $v_edit = [];
            } else { $error = "Güncelleme hatası."; }
        } else {
            // EKLE
            $sql = "INSERT INTO venues (name, address, capacity, row_count, col_count) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$name, $addr, $cap, $rows, $cols])) {
                $msg = "Yeni mekan eklendi! 🎉";
            } else { $error = "Ekleme hatası."; }
        }
    } else { $error = "Lütfen alanları doldurun."; }
}

// --- SİLME ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $chk = $pdo->prepare("SELECT count(*) FROM events WHERE venue_id=?");
    $chk->execute([$id]);
    if($chk->fetchColumn() > 0) { 
        $error = "Bu mekana bağlı etkinlikler var, silinemez!"; 
    } else {
        $pdo->prepare("DELETE FROM venues WHERE id=?")->execute([$id]);
        header("Location: admin_venues.php"); exit;
    }
}

$venues = $pdo->query("SELECT * FROM venues ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Mekan Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f8f9fa; }
        
        /* 🔥 MOR NAVBAR 🔥 */
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        
        .card { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-radius: 15px; }
        .btn-primary { background-color: var(--ana-mor); border: none; }
        .btn-primary:hover { background-color: #3b00b3; }
        .btn-warning { background-color: var(--canli-sari); border: none; color: #000; font-weight: bold; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark navbar-custom mb-4 p-3 shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">Admin Paneli</a>
        <a href="admin.php" class="btn btn-sm btn-outline-light rounded-pill">Geri Dön</a>
    </div>
</nav>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark">📍 Mekan Yönetimi</h2>
        <?php if($edit_mode): ?>
            <a href="admin_venues.php" class="btn btn-secondary btn-sm rounded-pill">Yeni Ekleme Moduna Dön</a>
        <?php endif; ?>
    </div>

    <?php if($msg): ?><div class="alert alert-success shadow-sm rounded-3"><?= $msg ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-danger shadow-sm rounded-3"><?= $error ?></div><?php endif; ?>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card p-4 shadow-sm border-0 <?= $edit_mode ? 'border border-warning border-2' : '' ?>">
                <h5 class="fw-bold mb-3" style="color: var(--ana-mor);">
                    <?= $edit_mode ? '<i class="fas fa-edit"></i> Mekanı Düzenle' : '<i class="fas fa-plus-circle"></i> Yeni Mekan Ekle' ?>
                </h5>
                
                <form method="POST" action="admin_venues.php">
                    <?php if($edit_mode): ?><input type="hidden" name="id" value="<?= $v_edit['id'] ?>"><?php endif; ?>
                    
                    <div class="mb-3"><label class="fw-bold small text-muted">Mekan Adı</label><input type="text" name="name" class="form-control" value="<?= $edit_mode ? htmlspecialchars($v_edit['name']) : '' ?>" required></div>
                    <div class="mb-3"><label class="fw-bold small text-muted">Adres</label><textarea name="address" class="form-control" rows="2" required><?= $edit_mode ? htmlspecialchars($v_edit['address']) : '' ?></textarea></div>
                    <div class="mb-3"><label class="fw-bold small text-muted">Kapasite</label><input type="number" name="capacity" class="form-control" value="<?= $edit_mode ? $v_edit['capacity'] : '' ?>" required></div>

                    <?php $is_seated = $edit_mode && ($v_edit['row_count'] > 0); ?>
                    <div class="mb-3 p-3 bg-white border rounded">
                        <label class="fw-bold small mb-2 text-dark">Oturma Düzeni Tipi</label>
                        <div class="d-flex gap-3 mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="layout_type" id="t_stand" value="standing" <?= !$is_seated ? 'checked' : '' ?> onchange="toggleL()">
                                <label class="form-check-label" for="t_stand">Ayakta / Karışık</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="layout_type" id="t_seat" value="seated" <?= $is_seated ? 'checked' : '' ?> onchange="toggleL()">
                                <label class="form-check-label" for="t_seat">Numaralı Oturma</label>
                            </div>
                        </div>

                        <div id="seatOpts" style="display: <?= $is_seated ? 'block' : 'none' ?>;">
                            <div class="row g-2">
                                <div class="col-6"><label class="small">Sıra Sayısı</label><input type="number" name="row_count" class="form-control form-control-sm" value="<?= $edit_mode ? $v_edit['row_count'] : '' ?>"></div>
                                <div class="col-6"><label class="small">Koltuk/Sıra</label><input type="number" name="col_count" class="form-control form-control-sm" value="<?= $edit_mode ? $v_edit['col_count'] : '' ?>"></div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn <?= $edit_mode ? 'btn-warning' : 'btn-primary' ?> w-100 fw-bold rounded-pill">
                        <?= $edit_mode ? 'GÜNCELLE' : 'KAYDET' ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0 overflow-hidden">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light"><tr><th>ID</th><th>Mekan</th><th>Düzen</th><th class="text-end">İşlem</th></tr></thead>
                    <tbody>
                        <?php foreach($venues as $v): ?>
                            <tr class="<?= ($edit_mode && $v['id'] == $id) ? 'table-warning' : '' ?>">
                                <td>#<?= $v['id'] ?></td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($v['name']) ?></div>
                                    <div class="small text-muted text-truncate" style="max-width: 250px;"><?= htmlspecialchars($v['address']) ?></div>
                                </td>
                                <td>
                                    <?php if($v['row_count'] > 0): ?>
                                        <span class="badge bg-primary p-2"><?= $v['row_count'] ?>x<?= $v['col_count'] ?> Oturmalı</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary p-2">Ayakta</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="?edit=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle shadow-sm me-1"><i class="fas fa-pen"></i></a>
                                    <a href="?delete=<?= $v['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle shadow-sm" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleL() {
    var isSeated = document.getElementById('t_seat').checked;
    document.getElementById('seatOpts').style.display = isSeated ? 'block' : 'none';
}
// Sayfa yüklendiğinde çalıştır
document.addEventListener("DOMContentLoaded", function() { toggleL(); });
</script>
</body>
</html>