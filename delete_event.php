<?php
session_start();
require_once 'inc/db.php';

// GÜVENLİK 1: Sadece Organizatör girebilir
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'organizer') {
    die("Yetkisiz erişim!");
}

if (isset($_GET['id'])) {
    $event_id = $_GET['id'];
    $org_id = $_SESSION['user_id'];

    // GÜVENLİK 2: Silinmek istenen etkinlik GERÇEKTEN bu organizatöre mi ait?
    // Başkasının etkinliğini silmeye çalışırsa diye bu kontrol ŞARTTIR.
    $check = $pdo->prepare("SELECT id FROM events WHERE id = ? AND organizer_id = ?");
    $check->execute([$event_id, $org_id]);
    
    if ($check->rowCount() > 0) {
        // Evet, etkinlik bu kişinin. Silebiliriz.
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$event_id]);
        
        // İşlem tamam, listeye geri dön
        header("Location: my_events.php?msg=deleted");
        exit;
    } else {
        die("HATA: Bu etkinliği silme yetkiniz yok veya etkinlik bulunamadı.");
    }
} else {
    header("Location: my_events.php");
    exit;
}
?>