<?php
session_start();
require_once 'inc/db.php';

// --- 1. BENİ HATIRLA KONTROLÜ (Otomatik Giriş) ---
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    list($cookie_id, $cookie_hash) = explode('__', $_COOKIE['remember_me']);
    
    if (md5($cookie_id . "gizli_anahtar_999") === $cookie_hash) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$cookie_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            
            // 🔥 DEĞİŞİKLİK BURADA: Kim olursa olsun dashboard'a git
            header("Location: dashboard.php");
            exit;
        }
    }
}

// Zaten giriş yapmışsa yönlendir
if (isset($_SESSION['user_id'])) { 
    // 🔥 DEĞİŞİKLİK BURADA: Admin kontrolünü kaldırdık, herkes dashboard'a
    header("Location: dashboard.php");
    exit; 
}

$error = "";

// --- 2. GİRİŞ İŞLEMİ ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password']; 
    $remember = isset($_POST['remember']); 

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $login_success = false;

    if ($user) {
        // A) Yeni Şifreli (Hash) Yöntem
        if (password_verify($password, $user['password'])) {
            $login_success = true;
        } 
        // B) Eski Usul (Düz Metin/MD5) ve Otomatik Güncelleme
        elseif ($password === $user['password'] || md5($password) === $user['password']) {
            $login_success = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $user['id']]);
        }
    }

    if ($login_success) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        if ($remember) {
            $cookie_value = $user['id'] . "__" . md5($user['id'] . "gizli_anahtar_999");
            setcookie('remember_me', $cookie_value, time() + (86400 * 30), "/"); 
        }

        // 🔥 DEĞİŞİKLİK BURADA: Admin ayrımı yok, direkt dashboard
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Hatalı e-posta veya şifre!";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Giriş Yap - BiletSistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ana-mor: #4a00e0; --acik-mor: #8e2de2; --canli-sari: #ffcc00; }
        body {
            background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor));
            height: 100vh;
            display: flex; align-items: center; justify-content: center;
        }
        .card { border: none; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); }
        .btn-sari { background-color: var(--canli-sari); color: #000; font-weight: bold; border: none; transition: all 0.3s; }
        .btn-sari:hover { background-color: #e6b800; transform: scale(1.02); }
        .brand-icon {
            color: var(--ana-mor); background: var(--canli-sari);
            width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;
            border-radius: 50%; margin: -60px auto 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .form-check-input:checked { background-color: var(--ana-mor); border-color: var(--ana-mor); }
    </style>
</head>
<body>

<div class="card p-4" style="width: 100%; max-width: 400px;">
    <div class="card-body">
        <div class="brand-icon"><i class="fas fa-ticket-alt fa-3x"></i></div>
        <h3 class="text-center fw-bold mb-4" style="color: var(--ana-mor);">Hoş Geldiniz</h3>
        
        <?php if($error): ?>
            <div class="alert alert-danger text-center py-2 rounded-pill small"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">E-POSTA ADRESİ</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control border-start-0 bg-light" placeholder="ornek@bilet.com" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">ŞİFRE</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" class="form-control border-start-0 bg-light" placeholder="••••••" required>
                </div>
            </div>

            <div class="mb-4 d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
                    <label class="form-check-label small text-muted" for="rememberMe">Beni Hatırla</label>
                </div>
                <a href="#" class="text-decoration-none small text-muted">Şifremi Unuttum</a>
            </div>

            <button type="submit" class="btn btn-sari w-100 btn-lg py-3 rounded-pill shadow-sm">GİRİŞ YAP</button>
        </form>

        <div class="text-center mt-4">
            <p class="text-muted small">Hesabın yok mu? <a href="register.php" class="text-decoration-none fw-bold" style="color: var(--ana-mor);">Hemen Kayıt Ol</a></p>
        </div>
    </div>
</div>

</body>
</html>