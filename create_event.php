<?php
session_start();
require_once 'inc/db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'organizer') { header("Location: login.php"); exit; }

$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$venues = $pdo->query("SELECT * FROM venues ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$msg = ""; $error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $cat_id = $_POST['category_id'];
    $price = $_POST['price'];
    $rules = $_POST['rules'];
    
    // Düzen Tipi
    $layout_type = $_POST['layout_type']; 
    $v_rows = !empty($_POST['venue_rows']) ? (int)$_POST['venue_rows'] : 0;
    $v_cols = !empty($_POST['venue_cols']) ? (int)$_POST['venue_cols'] : 0;
    
    $has_seating = ($layout_type == 'seated') ? 1 : 0;

    $venue_mode = $_POST['venue_mode']; 
    $venue_id = 0;

    if ($venue_mode == 'new') {
        // YENİ MEKAN
        $new_v_name = trim($_POST['new_venue_name']);
        $new_v_address = trim($_POST['new_venue_address']);
        $new_v_capacity = (int)$_POST['new_venue_capacity'];
        if ($new_v_capacity < 1) $new_v_capacity = 100;

        if (!empty($new_v_name)) {
            $stmtV = $pdo->prepare("INSERT INTO venues (name, address, capacity, row_count, col_count) VALUES (?, ?, ?, ?, ?)");
            if ($stmtV->execute([$new_v_name, $new_v_address, $new_v_capacity, $v_rows, $v_cols])) {
                $venue_id = $pdo->lastInsertId();
            }
        }
    } else {
        // MEVCUT MEKAN (GÜNCELLEME DE YAPAR)
        $venue_id = $_POST['venue_id'];
        
        // Eğer kullanıcı formda boyutları değiştirdiyse, mekanı güncelle
        if ($venue_id > 0) {
            // Sadece seated seçiliyse güncelleme yap, ayakta ise eski veriyi bozma veya sıfırla (tercih senin)
            if ($has_seating) {
                $stmtUpd = $pdo->prepare("UPDATE venues SET row_count = ?, col_count = ? WHERE id = ?");
                $stmtUpd->execute([$v_rows, $v_cols, $venue_id]);
            }
        }
    }

    // ETKİNLİK KAYDI
    $session_dates = $_POST['session_date'] ?? [];
    $session_times = $_POST['session_time'] ?? [];
    $main_date = isset($session_dates[0]) ? $session_dates[0] . ' ' . $session_times[0] : date('Y-m-d H:i:s');
    
    $details = isset($_POST['details']) ? json_encode($_POST['details'], JSON_UNESCAPED_UNICODE) : null;
    $org_id = $_SESSION['user_id'];
    $image_url = 'uploads/default_event.jpg';

    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['event_image']['name'], PATHINFO_EXTENSION));
        $dest = 'uploads/' . uniqid('evt_', true) . '.' . $ext;
        move_uploaded_file($_FILES['event_image']['tmp_name'], $dest);
        $image_url = $dest;
    }

    if($venue_id > 0) {
        $sql = "INSERT INTO events (title, category_id, venue_id, event_date, price, organizer_id, image_url, rules, details, has_seating) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$title, $cat_id, $venue_id, $main_date, $price, $org_id, $image_url, $rules, $details, $has_seating])) {
            $event_id = $pdo->lastInsertId();
            
            $stmtSession = $pdo->prepare("INSERT INTO event_sessions (event_id, session_date, session_time) VALUES (?, ?, ?)");
            for ($i = 0; $i < count($session_dates); $i++) {
                if (!empty($session_dates[$i]) && !empty($session_times[$i])) {
                    $stmtSession->execute([$event_id, $session_dates[$i], $session_times[$i]]);
                }
            }
            $msg = "Etkinlik başarıyla oluşturuldu! 🎉";
        } else { $error = "Kayıt başarısız."; }
    } else { $error = "Mekan seçilmedi."; }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Etkinlik Oluştur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor)); }
        .text-mor { color: var(--ana-mor); }
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; }
        .btn-sari:hover { background-color: #e6b800; transform: scale(1.02); }
        
        .venue-tab { cursor: pointer; padding: 12px; text-align: center; border: 1px solid #ddd; border-radius: 10px; background: #fff; transition:0.2s; }
        .venue-tab:hover { background: #f8f9fa; }
        .venue-tab.active { background-color: var(--ana-mor); color: #fff; border-color: var(--ana-mor); }
        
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
        <a href="dashboard.php" class="btn btn-outline-light btn-sm rounded-pill">İptal</a>
    </div>
</nav>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if($msg): ?><div class="alert alert-success text-center rounded-4">✅ <?= $msg ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger text-center rounded-4">⚠️ <?= $error ?></div><?php endif; ?>
            
            <div class="card p-5 bg-white border-0 shadow rounded-4">
                <h3 class="text-center mb-4 fw-bold text-mor">📸 Yeni Etkinlik Oluştur</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    
                    <div class="mb-4 p-3 rounded-4 bg-light border">
                        <label class="form-label fw-bold">Kategori</label>
                        <select name="category_id" id="categorySelect" class="form-select" required onchange="handleCategoryChange()">
                            <option value="">Seçiniz...</option>
                            <?php foreach($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="dynamicFields" class="row p-3 mb-4 rounded-4" style="display:none; background-color: #fcf9ff; border: 2px dashed var(--acik-mor);"></div>

                    <div class="mb-3"><label class="form-label fw-bold">Başlık</label><input type="text" name="title" class="form-control" required></div>
                    
                    <div class="mb-4 p-4 rounded-4 bg-light border">
                        <label class="form-label fw-bold text-mor mb-3">📍 Mekan ve Düzen</label>
                        
                        <div class="row g-2 mb-3">
                            <div class="col-6"><div class="venue-tab active" id="tab_select" onclick="switchVenue('select')"><i class="fas fa-list"></i> Listeden Seç</div></div>
                            <div class="col-6"><div class="venue-tab" id="tab_new" onclick="switchVenue('new')"><i class="fas fa-plus"></i> Yeni Mekan Ekle</div></div>
                        </div>
                        <input type="hidden" name="venue_mode" id="venue_mode" value="select">
                        
                        <div id="venue_select_area">
                            <select name="venue_id" id="venueSelect" class="form-select" onchange="fetchVenueDetails()">
                                <option value="">Bir mekan seçiniz...</option>
                                <?php foreach($venues as $v): ?>
                                    <option value="<?= $v['id'] ?>"><?= $v['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div id="venue_new_area" style="display:none;">
                            <input type="text" name="new_venue_name" class="form-control mb-2" placeholder="Mekan Adı">
                            <textarea name="new_venue_address" class="form-control mb-2" rows="2" placeholder="Adres"></textarea>
                            <input type="number" name="new_venue_capacity" class="form-control mb-3" placeholder="Toplam Kapasite">
                        </div>

                        <div class="p-3 bg-white border rounded shadow-sm mt-3">
                            <h6 class="fw-bold text-dark small mb-3">Düzen Tipi</h6>
                            <input type="hidden" name="layout_type" id="layoutType" value="standing">
                            
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="layout-option selected text-center" id="opt_standing" onclick="selectLayout('standing')">
                                        <i class="fas fa-users"></i>
                                        <div class="fw-bold small">Ayakta / Numarasız</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="layout-option text-center" id="opt_seated" onclick="selectLayout('seated')">
                                        <i class="fas fa-couch"></i>
                                        <div class="fw-bold small">Numaralı Oturma</div>
                                    </div>
                                </div>
                            </div>

                            <div id="seatDimensions" class="mt-3 pt-3 border-top" style="display:none;">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="small text-muted fw-bold">Sıra Sayısı</label>
                                        <input type="number" name="venue_rows" id="inputRows" class="form-control form-control-sm" placeholder="10">
                                    </div>
                                    <div class="col-6">
                                        <label class="small text-muted fw-bold">Sıra Başı Koltuk</label>
                                        <input type="number" name="venue_cols" id="inputCols" class="form-control form-control-sm" placeholder="15">
                                    </div>
                                </div>
                                <div class="small text-primary mt-1">* Otomatik dolduruldu, isterseniz değiştirebilirsiniz.</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-mor">📅 Seanslar</label>
                        <div id="sessionWrapper">
                            <div class="row g-2 mb-2 session-row">
                                <div class="col-6"><input type="date" name="session_date[]" class="form-control" required></div>
                                <div class="col-5"><input type="time" name="session_time[]" class="form-control" required></div>
                                <div class="col-1"><button type="button" class="btn btn-danger w-100" onclick="removeSession(this)">X</button></div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill mt-2" onclick="addSession()">+ Seans Ekle</button>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Fiyat (₺)</label><input type="number" name="price" step="1" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label fw-bold">Afiş</label><input type="file" name="event_image" class="form-control"></div>
                    </div>
                    <div class="mb-4"><label class="form-label fw-bold">Kurallar</label><textarea name="rules" class="form-control" rows="3"></textarea></div>

                    <button type="submit" class="btn btn-sari w-100 btn-lg rounded-pill shadow">YAYINLA</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function handleCategoryChange() {
    var catId = document.getElementById('categorySelect').value;
    var container = document.getElementById('dynamicFields');
    if (catId) {
        fetch('ajax_get_fields.php?cat_id=' + catId).then(r => r.text()).then(d => {
            container.innerHTML = d; container.style.display = d.trim().length > 0 ? 'flex' : 'none';
        });
    } else { container.style.display = 'none'; }
}

function switchVenue(mode) {
    document.getElementById('venue_mode').value = mode;
    if(mode === 'select') {
        document.getElementById('tab_select').classList.add('active'); document.getElementById('tab_new').classList.remove('active');
        document.getElementById('venue_select_area').style.display = 'block'; document.getElementById('venue_new_area').style.display = 'none';
    } else {
        document.getElementById('tab_new').classList.add('active'); document.getElementById('tab_select').classList.remove('active');
        document.getElementById('venue_select_area').style.display = 'none'; document.getElementById('venue_new_area').style.display = 'block';
        // Yeni mekan eklerken varsayılanı temizle
        selectLayout('standing');
        document.getElementById('inputRows').value = '';
        document.getElementById('inputCols').value = '';
    }
}

function selectLayout(type) {
    document.getElementById('layoutType').value = type;
    var dimBox = document.getElementById('seatDimensions');
    
    document.getElementById('opt_standing').classList.remove('selected');
    document.getElementById('opt_seated').classList.remove('selected');
    document.getElementById('opt_' + type).classList.add('selected');

    dimBox.style.display = (type === 'seated') ? 'block' : 'none';
}

// 🔥 MEKAN SEÇİNCE OTOMATİK DOLDURMA (AJAX) 🔥
function fetchVenueDetails() {
    var venueId = document.getElementById('venueSelect').value;
    if(!venueId) return;

    fetch('ajax_get_venue.php?id=' + venueId)
    .then(response => response.json())
    .then(data => {
        // Eğer mekanın sıra sayısı 0'dan büyükse, bu mekan OTURMALI olarak kayıtlıdır.
        if (data.row_count > 0 && data.col_count > 0) {
            selectLayout('seated'); // Otomatik "Oturmalı" seç
            document.getElementById('inputRows').value = data.row_count; // Sayıları doldur
            document.getElementById('inputCols').value = data.col_count;
        } else {
            // Değilse Ayakta seç
            selectLayout('standing');
            document.getElementById('inputRows').value = '';
            document.getElementById('inputCols').value = '';
        }
    })
    .catch(error => console.error('Hata:', error));
}

function addSession() {
    const wrapper = document.getElementById('sessionWrapper');
    const div = document.createElement('div');
    div.className = 'row g-2 mb-2 session-row';
    div.innerHTML = `<div class="col-6"><input type="date" name="session_date[]" class="form-control" required></div><div class="col-5"><input type="time" name="session_time[]" class="form-control" required></div><div class="col-1"><button type="button" class="btn btn-danger w-100" onclick="removeSession(this)">X</button></div>`;
    wrapper.appendChild(div);
}
function removeSession(btn) {
    if(document.querySelectorAll('.session-row').length > 1) btn.closest('.session-row').remove();
    else alert("En az bir seans girmelisiniz!");
}
</script>
</body>
</html>