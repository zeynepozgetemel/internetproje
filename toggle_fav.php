<?php
session_start();
require_once 'inc/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$event_id = $_GET['id'];
$return_url = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';

// Zaten favoride mi?
$check = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND event_id = ?");
$check->execute([$user_id, $event_id]);

if ($check->rowCount() > 0) {
    // Varsa SİL (Favoriden çıkar)
    $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND event_id = ?")->execute([$user_id, $event_id]);
} else {
    // Yoksa EKLE (Favorilere al)
    $pdo->prepare("INSERT INTO favorites (user_id, event_id) VALUES (?, ?)")->execute([$user_id, $event_id]);
}

// Geldiği sayfaya geri dön
header("Location: $return_url");
exit;
?>