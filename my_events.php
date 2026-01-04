<?php
session_start();
require_once 'inc/db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'organizer') {
    header("Location: login.php"); exit;
}

$org_id = $_SESSION['user_id'];
$sql = "SELECT e.*, v.name as venue_name FROM events e
        LEFT JOIN venues v ON e.venue_id = v.id
        WHERE e.organizer_id = ? ORDER BY e.event_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$org_id]);
$my_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetim Paneli</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        <a class="navbar-brand fw-bold" href="dashboard.php">Yönetim Paneli</a>
        <div class="d-flex gap-2">
            <a href="create_event.php" class="btn btn-sari btn-sm rounded-pill"><i class="fas fa-plus"></i> Yeni Ekle</a>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm rounded-pill">Siteye Dön</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="card shadow border-0 rounded-4">
        <div class="card-header bg-white border-0 py-3">
            <h4 class="mb-0 fw-bold" style="color: var(--ana-mor);">📂 Etkinliklerim</h4>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Etkinlik</th>
                            <th>Mekan</th>
                            <th>Tarih</th>
                            <th>Fiyat</th>
                            <th class="text-end pe-4">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($my_events) > 0): ?>
                            <?php foreach($my_events as $evt): ?>
                                <tr>
                                    <td class="ps-4 fw-bold">
                                        <a href="event_details.php?id=<?= $evt['id'] ?>" class="text-decoration-none text-dark">
                                            <?= htmlspecialchars($evt['title']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($evt['venue_name']) ?></td>
                                    <td><?= date('d.m.Y', strtotime($evt['event_date'])) ?></td>
                                    <td><span class="badge bg-success bg-opacity-75"><?= $evt['price'] ?> ₺</span></td>
                                    <td class="text-end pe-4">
                                        <a href="edit_event.php?id=<?= $evt['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill"><i class="fas fa-edit"></i></a>
                                        <a href="delete_event.php?id=<?= $evt['id'] ?>" onclick="return confirm('Silmek istiyor musun?')" class="btn btn-outline-danger btn-sm rounded-pill"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">Henüz etkinlik yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>