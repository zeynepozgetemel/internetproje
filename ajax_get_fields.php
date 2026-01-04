<?php
require_once 'inc/db.php';

if (isset($_GET['cat_id'])) {
    $cat_id = (int)$_GET['cat_id']; // Güvenlik için int'e çevirdim
    $stmt = $pdo->prepare("SELECT * FROM category_fields WHERE category_id = ?");
    $stmt->execute([$cat_id]);
    $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($fields) {
        // 🔥 TÜRKÇE KARAKTER DÜZELTME SÖZLÜĞÜ 🔥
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

        // Şık görünsün diye başlık ekleyelim
        echo '<div class="col-12 mb-2"><h6 class="fw-bold" style="color: #4a00e0;"><i class="fas fa-star"></i> Kategori Detayları</h6></div>';

        foreach ($fields as $f) {
            $db_key = $f['field_name']; // Veritabanındaki adı (örn: film_turu)
            
            // 1. Sözlükte var mı? Varsa al.
            if (isset($sozluk[$db_key])) {
                $etiket = $sozluk[$db_key];
            } 
            // 2. Admin panelinden elle girilmiş "Film Turu" gibi bozukları düzelt
            elseif (!empty($f['field_label'])) {
                $gelen = $f['field_label'];
                $fix = [
                    'Film Turu' => 'Film Türü', 
                    'Sanatci' => 'Sanatçı', 
                    'Sure' => 'Süre',
                    'Yonetmen' => 'Yönetmen',
                    'Film Suresi (Dk)' => 'Film Süresi (Dk)'
                ];
                $etiket = isset($fix[$gelen]) ? $fix[$gelen] : $gelen;
            } 
            // 3. Hiçbiri yoksa varsayılan temizleme
            else {
                $etiket = ucwords(str_replace('_', ' ', $db_key));
            }

            echo '<div class="col-md-6 mb-3">';
            
            // Düzeltilmiş Etiketi Bas
            echo '<label class="form-label fw-bold small" style="color: #4a00e0;">' . htmlspecialchars($etiket) . '</label>';
            
            // Input'u Bas
            echo '<input type="'.$f['field_type'].'" 
                         name="details['.$f['field_name'].']" 
                         class="form-control" 
                         style="border: 1px solid #ffcc00; color: #333;" 
                         placeholder="'.htmlspecialchars($etiket).' giriniz..." 
                         required>';
            
            echo '</div>';
        }
    } else {
        echo '<div class="col-12 small text-center p-3 border rounded" style="color: #8e2de2; background:#f3f0f7;">Bu kategori için ekstra soru tanımlanmamış.</div>';
    }
}
?>