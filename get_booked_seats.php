<?php
require_once 'inc/db.php';

if (isset($_POST['event_id']) && isset($_POST['session_id'])) {
    $event_id = $_POST['event_id'];
    $session_id = $_POST['session_id'];

    $stmt = $pdo->prepare("SELECT seat_number FROM tickets WHERE event_id = ? AND session_id = ?");
    $stmt->execute([$event_id, $session_id]);
    $booked = $stmt->fetchAll(PDO::FETCH_COLUMN); // Sadece koltuk numaralarını dizi olarak al

    echo json_encode($booked);
}
?>