<?php
// inc/db.php
$host = 'localhost';
$dbname = 'etkinlik_db'; // BURASI ÇOK ÖNEMLİ
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Hata varsa ekrana koca koca yazsın
    die("Veritabanı Bağlantı Hatası: " . $e->getMessage());
}
?>