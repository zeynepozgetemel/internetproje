<?php
// Hataları zorla açıyoruz
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>PHP Çalışıyor! ✅</h1>";

echo "<h3>Veritabanı Bağlantısı Deneniyor...</h3>";

// Veritabanı ayarlarını buraya elle yazıyoruz (inc/db.php'ye bakmadan)
$host = 'localhost';
$dbname = 'etkinlik_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h3 style='color: green;'>BAĞLANTI BAŞARILI! 🎉</h3>";
    
    // Tabloları kontrol edelim
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<b>Veritabanındaki Tablolar:</b><br>";
    if ($tables) {
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>Hiç tablo yok! SQL kodlarını çalıştırmamışsın.</p>";
    }

} catch (PDOException $e) {
    echo "<h3 style='color: red;'>BAĞLANTI HATASI:</h3>";
    echo $e->getMessage();
}
?>