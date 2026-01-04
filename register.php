<?php
session_start();
require_once 'inc/db.php';

$msg = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    // Herkes standart user
    $role = 'user'; 

    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);

    if ($check->rowCount() > 0) {
        $error = "Bu e-posta adresi zaten kullanılıyor!";
    } else {
        $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$name, $email, $password, $role])) {
            header("Location: login.php"); // Başarılıysa girişe at
            exit;
        } else {
            $error = "Bir hata oluştu.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kayıt Ol - BiletSistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --ana-mor: #4a00e0;
            --acik-mor: #8e2de2;
            --canli-sari: #ffcc00;
        }
        body {
            background: linear-gradient(135deg, var(--ana-mor), var(--acik-mor));
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }
        .btn-sari {
            background-color: var(--canli-sari);
            color: #000;
            font-weight: bold;
            border: none;
            transition: all 0.3s;
        }
        .btn-sari:hover {
            background-color: #e6b800;
            transform: scale(1.02);
        }
        .brand-icon {
            color: var(--ana-mor);
            background: var(--canli-sari);
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: -50px auto 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

<div class="card p-4 shadow-lg" style="width: 100%; max-width: 400px;">
    <div class="card-body">
        <div class="brand-icon">
            <i class="fas fa-user-plus fa-2x"></i>
        </div>

        <h3 class="text-center fw-bold mb-4" style="color: var(--ana-mor);">Aramıza Katıl</h3>
        
        <?php if($error): ?>
            <div class="alert alert-danger text-center"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="text-muted small fw-bold">AD SOYAD</label>
                <input type="text" name="name" class="form-control bg-light" required>
            </div>
            
            <div class="mb-3">
                <label class="text-muted small fw-bold">E-POSTA</label>
                <input type="email" name="email" class="form-control bg-light" required>
            </div>

            <div class="mb-4">
                <label class="text-muted small fw-bold">ŞİFRE</label>
                <input type="password" name="password" class="form-control bg-light" required>
            </div>

            <button type="submit" class="btn btn-sari w-100 btn-lg rounded-pill shadow-sm">KAYIT OL</button>
        </form>

        <div class="text-center mt-3">
            <a href="login.php" class="text-decoration-none small fw-bold" style="color: var(--ana-mor);">Zaten hesabın var mı? Giriş Yap</a>
        </div>
    </div>
</div>

</body>
</html>