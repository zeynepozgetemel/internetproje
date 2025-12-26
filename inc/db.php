 <?php
// inc/db.php

$host = 'localhost';
$dbname = 'site_yonetim_db';
$username = 'root'; // XAMPP varsayılanı
$password = '';     // XAMPP varsayılanı (boş)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    
    // Hata modunu aktif et (Hata olursa ekranda görelim)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch (PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}
?>