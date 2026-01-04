<?php
require_once 'inc/db.php';

echo "<h1>🛠️ Veritabanı Onarım Aracı</h1>";

try {
    // 1. venues tablosuna row_count ekle
    $pdo->exec("ALTER TABLE venues ADD COLUMN row_count INT DEFAULT 0");
    echo "<p style='color:green;'>✅ 'row_count' sütunu venues tablosuna eklendi.</p>";
} catch (PDOException $e) {
    echo "<p style='color:orange;'>ℹ️ 'row_count' zaten var veya hata: " . $e->getMessage() . "</p>";
}

try {
    // 2. venues tablosuna col_count ekle
    $pdo->exec("ALTER TABLE venues ADD COLUMN col_count INT DEFAULT 0");
    echo "<p style='color:green;'>✅ 'col_count' sütunu venues tablosuna eklendi.</p>";
} catch (PDOException $e) {
    echo "<p style='color:orange;'>ℹ️ 'col_count' zaten var veya hata: " . $e->getMessage() . "</p>";
}

echo "<hr><h3>🎉 İşlem Tamamlandı! Şimdi Admin Paneline gidebilirsin.</h3>";
echo "<a href='admin_venues.php'>Admin Paneline Git</a>";
?>