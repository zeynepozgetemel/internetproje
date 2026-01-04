<?php
session_start();
require_once 'inc/db.php';

// Yetki Kontrolü
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'organizer') { header("Location: login.php"); exit; }

if (!isset($_GET['id'])) { header("Location: my_events.php"); exit; }
$event_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// --- 1. SEANS SİLME ---
if (isset($_GET['delete_session'])) {
    $sess_id = (int)$_GET['delete_session'];
    $stmtDel = $pdo->prepare("DELETE FROM event_sessions WHERE id = ? AND event_id = ?");
    $stmtDel->execute([$sess_id, $event_id]);
    header("Location: edit_event.php?id=$event_id&msg=deleted"); exit;
}

// --- 2. MEVCUT ETKİNLİĞİ ÇEK ---
$stmt = $pdo->prepare("SELECT e.*, v.name as venue_name, v.address as venue_address, v.capacity, v.row_count, v.col_count FROM events e LEFT JOIN venues v ON e.venue_id = v.id WHERE e.id = ? AND e.organizer_id = ?");
$stmt->execute([$event_id, $user_id]);
$evt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$evt) { die("Etkinlik bulunamadı veya yetkiniz yok."); }

// --- 3. KATEGORİYE ÖZEL ALANLARI VE DEĞERLERİ ÇEK ---
$stmtFields = $pdo->prepare("SELECT * FROM category_fields WHERE category_id = ?");
$stmtFields->execute([$evt['category_id']]);
$custom_fields = $stmtFields->fetchAll(PDO::FETCH_ASSOC);

// JSON verisini diziye çevir
$existing_details = [];
if (!empty($evt['details'])) {
    $decoded = json_decode($evt['details'], true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $existing_details = $decoded;
    }
}

// Diğer Veriler (Seanslar vb.)
$stmtSessions = $pdo->prepare("SELECT * FROM event_sessions WHERE event_id = ? ORDER BY session_date, session_time");
$stmtSessions->execute([$event_id]);
$current_sessions = $stmtSessions->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$msg = isset($_GET['msg']) && $_GET['msg']=='deleted' ? "Seans silindi." : ""; 
$error = "";

// --- 4. GÜNCELLEME İŞLEMİ ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    // Kategori ID'yi posttan değil, mevcut veriden alıyoruz (çünkü disabled)
    $cat_id = $evt['category_id'];
    $price = $_POST['price'];
    $rules = $_POST['rules'];
    
    // JSON Paketleme
    $details_json = isset($_POST['details']) ? json_encode($_POST['details'], JSON_UNESCAPED_UNICODE) : null;
    
    // Düzen Tipi
    $layout_type = $_POST['layout_type']; 
    $v_rows = !empty($_POST['venue_rows']) ? (int)$_POST['venue_rows'] : 0;
    $v_cols = !empty($_POST['venue_cols']) ? (int)$_POST['venue_cols'] : 0;
    $has_seating = ($layout_type == 'seated') ? 1 : 0;

    // Resim
    $image_url = $evt['image_url'];
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['event_image']['name'], PATHINFO_EXTENSION));
        $dest = 'uploads/' . uniqid('evt_', true) . '.' . $ext;
        move_uploaded_file($_FILES['event_image']['tmp_name'], $dest);
        $image_url = $dest;
    }

    // GÜNCELLEME SQL
    $sql = "UPDATE events SET title=?, category_id=?, price=?, image_url=?, rules=?, details=?, has_seating=? WHERE id=?";
    $stmtUpd = $pdo->prepare($sql);
    
    if ($stmtUpd->execute([$title, $cat_id, $price, $image_url, $rules, $details_json, $has_seating, $event_id])) {
        
        // Mekan Düzeni
        if ($evt['venue_id'] > 0 && $layout_type == 'seated') {
            $stmtV = $pdo->prepare("UPDATE venues SET row_count=?, col_count=? WHERE id=?");
            $stmtV->execute([$v_rows, $v_cols, $evt['venue_id']]);
        }

        // Yeni Seanslar
        if (isset($_POST['new_dates']) && isset($_POST['new_times'])) {
            $stmtNewSes = $pdo->prepare("INSERT INTO event_sessions (event_id, session_date, session_time) VALUES (?, ?, ?)");
            foreach ($_POST['new_dates'] as $index => $d) {
                $t = $_POST['new_times'][$index];
                if (!empty($d) && !empty($t)) {
                    $stmtNewSes->execute([$event_id, $d, $t]);
                }
            }
        }

        $msg = "Etkinlik başarıyla güncellendi! 🎉";
        header("Refresh: 1; url=edit_event.php?id=$event_id");
    } else {
        $error = "Güncelleme sırasında hata oluştu.";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Etkinlik Düzenle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        .text-mor { color: var(--ana-mor); }
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; }
        .layout-option { border: 2px solid #eee; border-radius: 10px; padding: 15px; cursor: pointer; background: #fff; transition: 0.2s; }
        .layout-option:hover { border-color: var(--acik-mor); }
        .layout-option.selected { border-color: var(--ana-mor); background-color: #f4f0ff; }
        .layout-option i { font-size: 1.5rem; margin-bottom: 5px; display: block; color: #aaa; }
        .layout-option.selected i { color: var(--ana-mor); }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-custom mb-5 p-3 shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">Yönetim Paneli</a>
        <a href="my_events.php" class="btn btn-outline-light btn-sm rounded-pill">Geri Dön</a>
    </div>
</nav>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if($msg): ?><div class="alert alert-success text-center rounded-4">✅ <?= $msg ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger text-center rounded-4">⚠️ <?= $error ?></div><?php endif; ?>
            
            <div class="card p-5 bg-white border-0 shadow rounded-4">
                <h3 class="text-center mb-4 fw-bold text-mor">✏️ Etkinliği Düzenle</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">Kategori</label>
                        <select class="form-select bg-light" disabled> 
                            <?php foreach($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $c['id'] == $evt['category_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Başlık</label>
                        <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($evt['title']) ?>" required>
                    </div>

                    <?php if(!empty($custom_fields)): ?>
                        <div class="mb-4 p-3 rounded-4 border" style="background-color: #fdfbff; border-color: var(--acik-mor) !important; border-style: dashed !important;">
                            <h6 class="fw-bold text-mor mb-3"><i class="fas fa-star"></i> Kategoriye Özel Bilgiler</h6>
                            <div class="row">
                                <?php foreach($custom_fields as $field): ?>
                                    <div class="col-md-6 mb-3">
                                        <?php 
                                            // 🔥 TÜRKÇE KARAKTER DÜZELTME MANTIĞI 🔥
                                            
                                            // 1. Sözlük Tanımla
                                            $sozluk = [
                                                'sanatci'          => 'Sanatçı',
                                                'yonetmen'         => 'Yönetmen',
                                                'film_turu'        => 'Film Türü',
                                                'film_suresi'      => 'Film Süresi (Dk)',
                                                'vizyon_tarihi'    => 'Vizyon Tarihi',
                                                'yapim_yili'       => 'Yapım Yılı',
                                                'imdb_puani'       => 'IMDb Puanı',
                                                'oyuncular'        => 'Oyuncular',
                                                'film_konusu'      => 'Film Konusu',
                                                'deplasman_takimi' => 'Deplasman Takımı',
                                                'ev_sahibi'        => 'Ev Sahibi Takım',
                                                'mac_turu'         => 'Maç Türü',
                                                'mekan_turu'       => 'Mekan Türü'
                                            ];

                                            $db_key = $field['field_name'] ?? $field['name'];

                                            // 2. Etiketi Belirle
                                            if (isset($sozluk[$db_key])) {
                                                // Veritabanındaki key (örn: film_turu) sözlükte varsa oradan al
                                                $etiket = $sozluk[$db_key];
                                            } elseif (!empty($field['label'])) {
                                                // Eğer Admin panelinden elle girilmişse (örn: Film Turu), onu düzelt
                                                $gelen_label = $field['label'];
                                                $bozuk_duzelt = [
                                                    'Film Turu' => 'Film Türü', 
                                                    'Sanatci' => 'Sanatçı',
                                                    'Sure' => 'Süre',
                                                    'Yonetmen' => 'Yönetmen',
                                                    'Film Suresi (Dk)' => 'Film Süresi (Dk)'
                                                ];
                                                $etiket = isset($bozuk_duzelt[$gelen_label]) ? $bozuk_duzelt[$gelen_label] : $gelen_label;
                                            } else {
                                                // Hiçbiri yoksa fallback (alt çizgileri sil)
                                                $etiket = ucwords(str_replace('_', ' ', $db_key));
                                            }
                                            
                                            // 3. Mevcut Değeri Bul
                                            $val = isset($existing_details[$field['field_name']]) ? $existing_details[$field['field_name']] : ''; 
                                        ?>
                                        
                                        <label class="form-label fw-bold small text-dark">
                                            <?= htmlspecialchars($etiket) ?>
                                        </label>
                                        
                                        <input type="<?= htmlspecialchars($field['field_type']) ?>" 
                                               name="details[<?= htmlspecialchars($field['field_name']) ?>]" 
                                               class="form-control" 
                                               value="<?= htmlspecialchars($val) ?>"
                                               placeholder="<?= htmlspecialchars($etiket) ?> giriniz...">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mb-4 p-4 rounded-4 bg-light border">
                        <label class="form-label fw-bold text-mor mb-2">📍 Mekan ve Oturma Düzeni</label>
                        <p class="small text-muted mb-3">Mekan: <strong><?= htmlspecialchars($evt['venue_name']) ?></strong></p>
                        
                        <input type="hidden" name="layout_type" id="layoutType" value="<?= $evt['has_seating'] ? 'seated' : 'standing' ?>">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="layout-option text-center <?= !$evt['has_seating'] ? 'selected' : '' ?>" id="opt_standing" onclick="selectLayout('standing')">
                                    <i class="fas fa-users"></i><div class="fw-bold small">Ayakta</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="layout-option text-center <?= $evt['has_seating'] ? 'selected' : '' ?>" id="opt_seated" onclick="selectLayout('seated')">
                                    <i class="fas fa-couch"></i><div class="fw-bold small">Oturmalı</div>
                                </div>
                            </div>
                        </div>

                        <div id="seatDimensions" class="mt-3 pt-3 border-top" style="display: <?= $evt['has_seating'] ? 'block' : 'none' ?>;">
                            <div class="row g-2">
                                <div class="col-6"><label class="small fw-bold">Sıra Sayısı</label><input type="number" name="venue_rows" class="form-control form-control-sm" value="<?= $evt['row_count'] > 0 ? $evt['row_count'] : 10 ?>"></div>
                                <div class="col-6"><label class="small fw-bold">Sıra Başı Koltuk</label><input type="number" name="venue_cols" class="form-control form-control-sm" value="<?= $evt['col_count'] > 0 ? $evt['col_count'] : 15 ?>"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 p-4 rounded-4 border bg-white">
                        <label class="form-label fw-bold text-mor">📅 Seans Yönetimi</label>
                        
                        <?php if(!empty($current_sessions)): ?>
                            <div class="mb-3">
                                <div class="row g-2">
                                    <?php foreach($current_sessions as $cs): ?>
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center justify-content-between bg-light p-2 border rounded">
                                                <small>
                                                    <i class="far fa-calendar-alt text-warning me-1"></i> <?= date('d.m.Y', strtotime($cs['session_date'])) ?> 
                                                    <i class="far fa-clock text-warning ms-2 me-1"></i> <?= date('H:i', strtotime($cs['session_time'])) ?>
                                                </small>
                                                <a href="edit_event.php?id=<?= $event_id ?>&delete_session=<?= $cs['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Bu seansı silmek istediğine emin misin?')"><i class="fas fa-trash-alt"></i></a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div>
                            <label class="small text-muted fw-bold mb-2">Yeni Seans Ekle:</label>
                            <div id="newSessionWrapper"></div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill mt-2" onclick="addSessionRow()">+ Yeni Tarih Ekle</button>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Fiyat (₺)</label><input type="number" name="price" step="1" class="form-control" value="<?= (int)$evt['price'] ?>" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Afiş</label><input type="file" name="event_image" class="form-control"></div>
                    </div>

                    <div class="mb-4"><label class="form-label fw-bold">Kurallar</label><textarea name="rules" class="form-control" rows="3"><?= htmlspecialchars($evt['rules']) ?></textarea></div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg rounded-pill shadow">DEĞİŞİKLİKLERİ KAYDET</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function selectLayout(type) {
    document.getElementById('layoutType').value = type;
    var dimBox = document.getElementById('seatDimensions');
    document.getElementById('opt_standing').classList.remove('selected');
    document.getElementById('opt_seated').classList.remove('selected');
    document.getElementById('opt_' + type).classList.add('selected');
    dimBox.style.display = (type === 'seated') ? 'block' : 'none';
}

function addSessionRow() {
    const wrapper = document.getElementById('newSessionWrapper');
    const div = document.createElement('div');
    div.className = 'row g-2 mb-2 new-session-row';
    div.innerHTML = `
        <div class="col-6"><input type="date" name="new_dates[]" class="form-control" required></div>
        <div class="col-5"><input type="time" name="new_times[]" class="form-control" required></div>
        <div class="col-1"><button type="button" class="btn btn-danger w-100" onclick="this.closest('.new-session-row').remove()">X</button></div>
    `;
    wrapper.appendChild(div);
}
</script>
</body>
</html>