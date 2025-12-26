<?php
session_start();
// Veritabanı bağlantı dosyamızı çağırıyoruz
require_once 'inc/db.php';

// Eğer kullanıcı zaten giriş yapmışsa, direkt panele gönder
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

// Form gönderildi mi kontrol et
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error = "Lütfen tüm alanları doldurun.";
    } else {
        // Veritabanında bu kullanıcı var mı?
        // NOT: Öğrenci projesi olduğu için şifreyi düz metin karşılaştırıyoruz.
        // Gerçek hayatta password_verify() kullanılır.
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email AND password = :password");
        $stmt->execute(['email' => $email, 'password' => $password]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Giriş Başarılı! Bilgileri oturuma kaydet
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role']; // admin, resident veya staff
            
            // Panele yönlendir
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "E-posta veya şifre hatalı!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Site Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 30px;
            border-radius: 15px;
            background: white;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .brand-logo {
            font-size: 3rem;
            text-align: center;
            margin-bottom: 20px;
            color: #0d6efd;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="brand-logo">🏢</div>
    <h3 class="text-center mb-4">Site Yönetimi</h3>
    
    <?php if($error): ?>
        <div class="alert alert-danger text-center"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label for="email" class="form-label">E-Posta Adresi</label>
            <input type="email" name="email" id="email" class="form-control" required placeholder="admin@site.com">
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Şifre</label>
            <input type="password" name="password" id="password" class="form-control" required placeholder="******">
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Giriş Yap</button>
    </form>

    <div class="text-center mt-4 text-muted border-top pt-3">
        <small>Örnek Giriş Bilgileri:</small><br>
        <small><strong>Admin:</strong> admin@site.com / 1234</small><br>
        <small><strong>Sakin:</strong> ahmet@site.com / 1234</small>
    </div>
</div>

</body>
</html>