<?php
session_start();
require_once 'inc/db.php';

if (!isset($_GET['id'])) { header("Location: dashboard.php"); exit; }

$event_id = $_GET['id'];
$user_role = $_SESSION['user_role'] ?? 'guest';
$user_id = $_SESSION['user_id'] ?? 0;

// --- 1. ETKİNLİK DETAYLARINI ÇEK ---
$sql = "SELECT e.*, 
               v.name as venue_name, 
               v.address as venue_address, 
               v.capacity as venue_capacity,
               v.row_count, v.col_count,
               c.name as cat_name
        FROM events e 
        LEFT JOIN venues v ON e.venue_id = v.id 
        LEFT JOIN categories c ON e.category_id = c.id 
        WHERE e.id = ?";
        
$stmt = $pdo->prepare($sql);
$stmt->execute([$event_id]);
$evt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$evt) { die("Etkinlik bulunamadı!"); }

// --- 2. EK DETAYLAR (TÜRKÇE KARAKTER İÇİN HAZIRLIK) ---
$stmtFields = $pdo->prepare("SELECT * FROM category_fields WHERE category_id = ?");
$stmtFields->execute([$evt['category_id']]);
$custom_fields_def = $stmtFields->fetchAll(PDO::FETCH_ASSOC);

$extra_details = [];
if (!empty($evt['details'])) {
    $decoded = json_decode($evt['details'], true);
    if (is_array($decoded)) { $extra_details = $decoded; }
}

// --- 3. SEANSLARI ÇEK ---
$sessions = [];
try {
    $stmtS = $pdo->prepare("SELECT * FROM event_sessions WHERE event_id = ? ORDER BY session_date, session_time");
    $stmtS->execute([$event_id]);
    $sessions = $stmtS->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) { $sessions = []; }

$session_count = count($sessions);

// TARİH ve İLK SEANS ID HESAPLAMA
if ($session_count > 0) {
    $display_datetime = $sessions[0]['session_date'] . ' ' . $sessions[0]['session_time'];
    $first_session_id = $sessions[0]['id'];
} else {
    $display_datetime = $evt['event_date'];
    $first_session_id = 0; 
}

// 🔥 OTOMATİK HARİTA AÇMA KARARI 🔥
// Eğer oturmalıysa VE (Seans sayısı 1 veya hiç seans tablosu yoksa) -> Otomatik aç
$auto_open_map = ($evt['has_seating'] && $session_count <= 1) ? true : false;

// ADRES VE HARİTA
$adres_metni = ($evt['venue_name'] ?? '') . ' ' . ($evt['venue_address'] ?? '');
$harita_linki = "https://www.google.com/maps/search/?api=1&query=" . urlencode($adres_metni);

// FAVORİ KONTROLÜ
$is_fav = false;
if ($user_id > 0) {
    $chk = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND event_id = ?");
    $chk->execute([$user_id, $event_id]);
    if ($chk->rowCount() > 0) $is_fav = true;
}

function tarih_turkce($datetime) {
    if(!$datetime) return '-';
    $zaman = strtotime($datetime);
    if (!$zaman) return $datetime; 
    $aylar = [1=>'Ocak',2=>'Şubat',3=>'Mart',4=>'Nisan',5=>'Mayıs',6=>'Haziran',7=>'Temmuz',8=>'Ağustos',9=>'Eylül',10=>'Ekim',11=>'Kasım',12=>'Aralık'];
    return date('d', $zaman) . ' ' . $aylar[(int)date('n', $zaman)] . ' ' . date('Y', $zaman) . ' • ' . date('H:i', $zaman);
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($evt['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body { background-color: #f3f0f7; }
        .navbar-custom { background: linear-gradient(135deg, #4a00e0, #8e2de2); }
        .event-image { max-height: 500px; object-fit: cover; width: 100%; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .text-mor { color: #4a00e0 !important; }
        .btn-sari { background-color: #ffcc00; color: #000; font-weight: bold; border: none; transition: transform 0.2s; }
        .btn-sari:hover { background-color: #e6b800; transform: scale(1.02); }
        .btn-fav { color: #ccc; transition: 0.3s; font-size: 1.5rem; border: none; background: none; }
        .btn-fav:hover, .btn-fav.active { color: #e74c3c; transform: scale(1.2); }

        /* KOLTUK HARİTASI */
        .seat-map-container { overflow-x: auto; padding: 20px 0; min-height: 200px; display: flex; justify-content: center; align-items: center; }
        .screen-display { width: 80%; margin: 0 auto 20px; background: #ddd; height: 15px; border-radius: 50%; box-shadow: 0 5px 10px rgba(0,0,0,0.1); text-align: center; font-size: 10px; color: #666; line-height: 15px; }
        .seat-row { display: flex; gap: 8px; justify-content: center; margin-bottom: 8px; }
        .seat { width: 35px; height: 35px; border-radius: 8px 8px 12px 12px; background: #fff; border: 1px solid #ccc; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; color: #555; transition: 0.2s; }
        .seat:hover:not(.disabled) { background: var(--canli-sari); transform: translateY(-3px); }
        .seat.selected { background: var(--ana-mor); color: #fff; border-color: var(--ana-mor); box-shadow: 0 5px 15px rgba(74, 0, 224, 0.3); }
        .seat.disabled { background: #e74c3c; color: #fff; border-color: #c0392b; cursor: not-allowed; opacity: 0.5; }
        
        .session-btn { border: 2px solid #ddd; padding: 8px 15px; border-radius: 10px; cursor: pointer; text-align: center; min-width: 110px; transition: 0.2s; background: #fff; }
        .session-btn:hover { border-color: var(--ana-mor); background: #f8f4ff; }
        .session-btn.active { border-color: var(--ana-mor); background: var(--ana-mor); color: #fff; }

        .sidebar-box { background: #fff; padding: 20px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
        
        .info-box { background: #fff; border-radius: 12px; padding: 15px 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 15px; border-left: 5px solid #4a00e0; display: flex; align-items: center; }
        .info-box i { font-size: 2rem; color: #4a00e0; margin-right: 15px; }
        .info-content small { display: block; text-transform: uppercase; font-size: 0.75rem; color: #888; font-weight: 700; }
        .info-content span { display: block; font-size: 1.1rem; font-weight: 800; color: #222; }
        
        .collapsible-content { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; transition: all 0.3s ease; color: #6c757d; font-size: 0.9rem; line-height: 1.6; }
        .collapsible-content.expanded { -webkit-line-clamp: unset; overflow: visible; }
        .read-more-btn { color: var(--ana-mor); font-weight: bold; font-size: 0.85rem; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; margin-top: 10px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom mb-4 p-3 shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i> Listeye Dön</a>
        <?php if($user_role == 'guest'): ?><div><a href="login.php" class="btn btn-sm btn-outline-light rounded-pill">Giriş Yap</a></div><?php endif; ?>
    </div>
</nav>

<div class="container mb-5">
    <div class="row">
        
        <div class="col-md-5 mb-4"><img src="<?= htmlspecialchars($evt['image_url']) ?>" class="event-image" alt="Afiş"></div>
        
        <div class="col-md-4 mb-4">
            
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h1 class="fw-bold text-dark m-0"><?= htmlspecialchars($evt['title']) ?></h1>
                <?php if($user_role == 'user'): ?><a href="toggle_fav.php?id=<?= $evt['id'] ?>" class="btn-fav <?= $is_fav ? 'active' : '' ?>"><i class="<?= $is_fav ? 'fas' : 'far' ?> fa-heart"></i></a><?php endif; ?>
            </div>

            <div class="mb-4">
                <span class="badge bg-dark px-3 py-2 rounded-pill mb-3"><?= htmlspecialchars($evt['cat_name']) ?></span>

                <div class="info-box">
                    <i class="fas fa-calendar-alt"></i>
                    <div class="info-content">
                        <small>TARİH</small>
                        <span>
                            <?php 
                                if ($session_count > 1) { echo "Aşağıdan Seans Seçiniz"; } 
                                else { echo tarih_turkce($display_datetime); }
                            ?>
                        </span>
                    </div>
                </div>

                <div class="info-box">
                    <i class="fas fa-map-marker-alt"></i>
                    <div class="info-content">
                        <small>MEKAN</small>
                        <span><?= htmlspecialchars($evt['venue_name']) ?></span>
                    </div>
                </div>

                <div class="info-box">
                    <?php if($evt['has_seating']): ?>
                        <i class="fas fa-couch"></i>
                        <div class="info-content"><small>DÜZEN</small><span>Numaralı Oturma</span></div>
                    <?php else: ?>
                        <i class="fas fa-users"></i>
                        <div class="info-content"><small>DÜZEN</small><span>Ayakta / Numarasız</span></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm p-3 mb-4" style="background: #fff; border-left: 5px solid #ffcc00 !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fs-5 text-muted">Bilet Fiyatı:</span>
                    <span class="fs-3 fw-bold text-mor" id="basePrice" data-price="<?= $evt['price'] ?>"><?= number_format($evt['price'], 0, '', '') ?> ₺</span>
                </div>
            </div>

            <?php if(isset($evt['has_seating']) && $evt['has_seating']): ?>
                
                <?php if($session_count > 1): ?>
                    <div class="mb-3">
                        <h6 class="fw-bold text-dark mb-2">📅 Seans Seçiniz:</h6>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php foreach($sessions as $ses): ?>
                                <div class="session-btn" onclick="selectSession(<?= $ses['id'] ?>, this)">
                                    <div class="small" style="font-size:0.8rem"><?= date('d.m.Y', strtotime($ses['session_date'])) ?></div>
                                    <div class="fw-bold fs-5"><?= date('H:i', strtotime($ses['session_time'])) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="mb-3 p-3 bg-light rounded text-center border">
                        <i class="fas fa-clock text-warning me-2"></i> <strong>Seans:</strong> <?= tarih_turkce($display_datetime) ?>
                    </div>
                <?php endif; ?>

                <div id="seatMapArea" class="card border-0 shadow-sm p-3 mb-4" style="<?= $auto_open_map ? 'display:block;' : 'display:none;' ?> background:#fff;">
                    <div class="screen-display">SAHNE / PERDE</div>
                    
                    <div class="seat-map-container" id="seatGrid">
                         <div class="text-center w-100 text-muted">
                            <i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Harita Yükleniyor...
                            <div class="mt-3">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="loadSeatMap(<?= $first_session_id ?>)">Harita Açılmadıysa Tıkla</button>
                            </div>
                         </div>
                    </div>

                    <div class="d-flex justify-content-center gap-3 text-muted small mt-2">
                        <div><span class="badge bg-white border border-secondary text-dark"> </span> Boş</div>
                        <div><span class="badge bg-danger"> </span> Dolu</div>
                        <div><span class="badge" style="background:var(--ana-mor);"> </span> Seçili</div>
                    </div>
                    <div class="text-center mt-3 fw-bold text-mor" id="seatSelectionText"></div>
                </div>
            <?php endif; ?>

            <?php if($user_role == 'guest'): ?>
                <a href="login.php" class="btn btn-sari btn-lg w-100 rounded-pill shadow"><i class="fas fa-sign-in-alt me-2"></i> GİRİŞ YAP & AL</a>
            <?php elseif($user_role == 'user'): ?>
                
                <form id="addToCartForm">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="id" value="<?= $evt['id'] ?>">
                    
                    <?php if(isset($evt['has_seating']) && $evt['has_seating']): ?>
                        <input type="hidden" name="session_id" id="inputSessionId" value="<?= ($auto_open_map) ? $first_session_id : '' ?>">
                        <input type="hidden" name="selected_seats" id="inputSeats">
                        <input type="hidden" name="qty" id="inputQty" value="0">
                        <button type="submit" id="btnSubmit" class="btn btn-sari btn-lg w-100 rounded-pill shadow" disabled>
                            <i class="fas fa-couch me-2"></i> KOLTUK SEÇİNİZ
                        </button>
                    <?php else: ?>
                        <input type="hidden" name="session_id" value="<?= $first_session_id ?>">
                        <div class="d-flex gap-2">
                            <input type="number" name="qty" value="1" min="1" max="10" class="form-control text-center fw-bold border-warning p-3" style="width: 80px; font-size: 1.2rem;">
                            <button type="submit" class="btn btn-sari btn-lg w-100 rounded-pill shadow"><i class="fas fa-cart-plus me-2"></i> SEPETE EKLE</button>
                        </div>
                    <?php endif; ?>
                </form>

            <?php elseif($user_role == 'organizer' || $user_role == 'admin'): ?>
                <a href="edit_event.php?id=<?= $evt['id'] ?>" class="btn btn-primary w-100 rounded-pill">Düzenle</a>
            <?php else: ?>
                <button class="btn btn-secondary w-100 rounded-pill" disabled>Satışa Kapalı</button>
            <?php endif; ?>

        </div>

        <div class="col-md-3">
            <div class="sidebar-box">
                <h6 class="fw-bold mb-2 text-mor">📍 Adres</h6>
                <p class="text-muted small mb-2"><?= htmlspecialchars($evt['venue_address'] ?? '') ?></p>
                <a href="<?= $harita_linki ?>" target="_blank" class="btn btn-outline-primary btn-sm w-100">Haritada Gör</a>
            </div>

            <?php if(!empty($custom_fields_def) && !empty($extra_details)): ?>
                <div class="sidebar-box">
                    <h6 class="fw-bold text-dark mb-3"><i class="fas fa-info-circle text-warning me-2"></i> Etkinlik Detayları</h6>
                    
                    <ul class="list-unstyled m-0">
                        <?php 
                        // 🔥 TÜRKÇE KARAKTER DÜZELTME LİSTESİ 🔥
                        $turkce_sozluk = [
                            'sanatci'          => 'Sanatçı',
                            'sanatci_adi'      => 'Sanatçı Adı',
                            'yonetmen'         => 'Yönetmen',
                            'film_turu'        => 'Film Türü',
                            'etkinlik_turu'    => 'Etkinlik Türü',
                            'yapim_yili'       => 'Yapım Yılı',
                            'imdb_puani'       => 'IMDb Puanı',
                            'sure'             => 'Süre',
                            'deplasman_takimi' => 'Deplasman Takımı',
                            'ev_sahibi'        => 'Ev Sahibi Takım',
                            'mac_turu'         => 'Maç Kategorisi',
                            'mekan_turu'       => 'Mekan Türü'
                        ];

                        foreach($custom_fields_def as $field): 
                            $key = $field['field_name'];
                            
                            if(isset($extra_details[$key]) && !empty($extra_details[$key])):
                                $label = isset($turkce_sozluk[$key]) ? $turkce_sozluk[$key] : ( !empty($field['label']) ? $field['label'] : ucwords(str_replace('_', ' ', $key)) );
                                $val = $extra_details[$key];
                        ?>
                            <li class="mb-4 pb-2 border-bottom border-light">
                                <div class="d-block text-uppercase text-dark mb-1" style="font-weight: 800; font-size: 0.9rem; letter-spacing: 0.5px;">
                                    <?= htmlspecialchars($label) ?>
                                </div>
                                <span class="text-secondary" style="font-weight: 500; font-size: 1rem;">
                                    <?= htmlspecialchars($val) ?>
                                </span>
                            </li>
                        <?php endif; endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if(!empty($evt['rules'])): ?>
                <div class="sidebar-box">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-exclamation-circle text-warning me-2"></i> Kurallar</h6>
                    <div class="collapsible-content" id="rulesText"><?= nl2br(htmlspecialchars($evt['rules'])) ?></div>
                    <div class="text-center w-100 mt-2">
                        <span onclick="toggleText('rulesText', this)" class="read-more-btn">Devamını Oku <i class="fas fa-chevron-down"></i></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// PHP'den gelen kritik veriler
const autoOpen = <?= $auto_open_map ? 'true' : 'false' ?>;
const firstSessionId = <?= $first_session_id ?>;
const rowCount = <?= (int)($evt['row_count'] ?? 10) ?>;
const colCount = <?= (int)($evt['col_count'] ?? 10) ?>;
let selectedSeats = [];

// 🔥 HARİTAYI OTOMATİK BAŞLAT (GARANTİLİ YÖNTEM) 🔥
document.addEventListener("DOMContentLoaded", function() {
    if (autoOpen) {
        console.log("Otomatik harita yükleniyor: Session ID " + firstSessionId);
        // Form inputunu doldur
        var hiddenInput = document.getElementById('inputSessionId');
        if(hiddenInput) hiddenInput.value = firstSessionId;
        // Haritayı yükle
        loadSeatMap(firstSessionId);
    }
});

function toggleText(elementId, btn) {
    var content = document.getElementById(elementId);
    if (content.classList.contains("expanded")) { 
        content.classList.remove("expanded"); 
        btn.innerHTML = 'Devamını Oku <i class="fas fa-chevron-down"></i>'; 
    } else { 
        content.classList.add("expanded"); 
        btn.innerHTML = 'Daha Az <i class="fas fa-chevron-up"></i>'; 
    }
}

function selectSession(sessionId, btn) {
    if(btn) {
        document.querySelectorAll('.session-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
    }
    document.getElementById('inputSessionId').value = sessionId;
    selectedSeats = [];
    updateCartButton();
    loadSeatMap(sessionId);
}

function loadSeatMap(sessionId) {
    const grid = document.getElementById('seatGrid');
    const area = document.getElementById('seatMapArea');
    
    // Alanı görünür yap
    if(area) area.style.display = 'block';
    
    // Yükleniyor ikonu koy
    grid.innerHTML = '<div class="text-center w-100 py-4"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Koltuklar Yükleniyor...</p></div>';

    const formData = new FormData();
    formData.append('event_id', <?= $evt['id'] ?>);
    formData.append('session_id', sessionId);

    fetch('get_booked_seats.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(bookedSeats => {
        grid.innerHTML = '';
        const wrapper = document.createElement('div');
        const rows = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
        
        // Satır ve Sütunları Çiz
        for(let r=0; r<rowCount; r++) {
            let rowDiv = document.createElement('div');
            rowDiv.className = 'seat-row';
            for(let c=1; c<=colCount; c++) {
                let seatId = rows[r] + c;
                let div = document.createElement('div');
                div.className = 'seat';
                div.innerText = seatId;
                
                // Dolu mu?
                if(bookedSeats.includes(seatId)) { 
                    div.classList.add('disabled'); 
                    div.title = "Dolu"; 
                } else { 
                    // Tıklama olayı
                    div.onclick = function() { toggleSeat(this, seatId); }; 
                }
                rowDiv.appendChild(div);
            }
            wrapper.appendChild(rowDiv);
        }
        grid.appendChild(wrapper);
    })
    .catch(e => { 
        console.error(e);
        grid.innerHTML = '<div class="text-danger text-center">Harita yüklenirken hata oluştu.<br><button class="btn btn-sm btn-outline-dark mt-2" onclick="loadSeatMap('+sessionId+')">Tekrar Dene</button></div>'; 
    });
}

function toggleSeat(el, id) {
    if(el.classList.contains('selected')) {
        el.classList.remove('selected'); selectedSeats = selectedSeats.filter(s=>s!==id);
    } else {
        if(selectedSeats.length >= 10) { Swal.fire('Hop!', 'En fazla 10 koltuk seçebilirsin.', 'warning'); return; }
        el.classList.add('selected'); selectedSeats.push(id);
    }
    updateCartButton();
}

function updateCartButton() {
    const btn = document.getElementById('btnSubmit');
    const txt = document.getElementById('seatSelectionText');
    const basePrice = parseFloat(document.getElementById('basePrice').dataset.price);

    if(selectedSeats.length > 0) {
        btn.disabled = false;
        btn.innerHTML = `<i class="fas fa-check me-2"></i> ${selectedSeats.length} BİLET EKLE (${selectedSeats.length * basePrice} ₺)`;
        btn.classList.remove('btn-sari'); btn.classList.add('btn-success');
        txt.innerHTML = `Seçilenler: ${selectedSeats.join(', ')}`;
        document.getElementById('inputSeats').value = selectedSeats.join(',');
        document.getElementById('inputQty').value = selectedSeats.length;
    } else {
        btn.disabled = true;
        btn.innerHTML = `<i class="fas fa-couch me-2"></i> KOLTUK SEÇİNİZ`;
        btn.classList.add('btn-sari'); btn.classList.remove('btn-success');
        txt.innerHTML = '';
        document.getElementById('inputSeats').value = '';
        document.getElementById('inputQty').value = 0;
    }
}

const form = document.getElementById('addToCartForm');
if(form) {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('cart.php', { method:'POST', body:new FormData(this) })
        .then(r=>r.json()).then(d=>{
            if(d.status === 'success') {
                Swal.fire({
                    title:'Harika! 🎟️', icon:'success', showCancelButton:true, 
                    confirmButtonText:'Sepete Git', cancelButtonText:'Devam Et',
                    confirmButtonColor:'#4a00e0', cancelButtonColor:'#ffcc00'
                }).then(r=>{
                    if(r.isConfirmed) window.location.href='cart.php';
                    else {
                        if(hasSeating) {
                            selectedSeats = [];
                            document.querySelectorAll('.seat.selected').forEach(s => s.classList.remove('selected'));
                            updateCartButton();
                        }
                    }
                });
            } else if (d.status === 'error') {
                Swal.fire({ title: 'Dikkat!', text: d.message, icon: 'warning', confirmButtonText: 'Tamam' });
            }
        });
    });
}
</script>
</body>
</html>