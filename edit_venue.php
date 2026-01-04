<?php
session_start();
require_once 'inc/db.php';

// Güvenlik: Sadece Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') { header("Location: login.php"); exit; }
if (!isset($_GET['id'])) { header("Location: admin.php"); exit; }

$id = $_GET['id'];

// Mekanı Çek
$stmt = $pdo->prepare("SELECT * FROM venues WHERE id = ?");
$stmt->execute([$id]);
$venue = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venue) { die("Mekan bulunamadı."); }

$msg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $capacity = $_POST['capacity'];

    $sql = "UPDATE venues SET name=?, address=?, capacity=? WHERE id=?";
    if ($pdo->prepare($sql)->execute([$name, $address, $capacity, $id])) {
        $msg = "Mekan bilgileri güncellendi!";
        // Yenilenmiş veriyi çek
        $stmt->execute([$id]);
        $venue = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Mekan Düzenle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; }
        .btn-sari:hover { background-color: #e6b800; transform: scale(1.02); }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-custom mb-4 p-3 shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">Admin Paneli</a>
        <a href="admin.php" class="btn btn-outline-light btn-sm rounded-pill">Geri Dön</a>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            
            <?php if($msg): ?>
                <div class="alert alert-success text-center rounded-4 shadow-sm">
                    ✅ <?= $msg ?> <br>
                    <a href="admin.php" class="alert-link">Panele Dön</a>
                </div>
            <?php endif; ?>

            <div class="card shadow border-0 rounded-4">
                <div class="card-header bg-white text-center py-3">
                    <h4 class="fw-bold" style="color: var(--ana-mor);">📍 Mekan Bilgilerini Düzenle</h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Mekan Adı</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($venue['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Adres (Harita İçin)</label>
                            <textarea name="address" class="form-control" rows="3" required><?= htmlspecialchars($venue['address'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Kapasite</label>
                            <input type="number" name="capacity" class="form-control" value="<?= $venue['capacity'] ?>" required>
                        </div>
                        <button type="submit" class="btn btn-sari w-100 rounded-pill py-2 shadow-sm">Güncelle</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>