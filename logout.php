<?php
session_start();

// Session'ı bitir
session_unset();
session_destroy();

// Çerezi sil (Süresini geçmişe ayarla)
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', time() - 3600, "/");
}

header("Location: login.php");
exit;
?>