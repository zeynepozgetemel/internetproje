<?php
require_once 'inc/db.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM venues WHERE id = ?");
    $stmt->execute([$id]);
    $venue = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode($venue);
}
?>