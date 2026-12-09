<?php
require_once '../config.php';

// Mot de passe admin (modifier ici ou dans config.php)
if (!defined('ADMIN_PASSWORD')) {
    define('ADMIN_PASSWORD', '');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (ADMIN_PASSWORD !== '' && hash_equals(ADMIN_PASSWORD, (string)$password)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_login_time'] = time();
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Mot de passe incorrect.';
    }
}

// Déjà connecté
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin – Coco Italia Beach</title>
  <link rel="stylesheet" href="../assets/css/main.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌴</text></svg>">
  <style>
    body { background: linear-gradient(135deg,#1a0800,#5a2200); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:2rem; }
    .login-card { background:white; border-radius:20px; padding:2.5rem 2rem; max-width:400px; width:100%; box-shadow:0 24px 64px rgba(0,0,0,0.4); text-align:center; }
    .login-logo { font-size:3rem; margin-bottom:0.5rem; }
    .login-title { font-family:'Bebas Neue',sans-serif; font-size:1.8rem; color:#3d1a00; letter-spacing:2px; margin-bottom:0.3rem; }
    .login-sub { font-size:0.82rem; color:#888; margin-bottom:2rem; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; }
    .login-card label { display:block; text-align:left; font-weight:700; font-size:0.78rem; letter-spacing:0.06em; text-transform:uppercase; color:#3d1a00; margin-bottom:6px; }
    .login-card input[type=password] { width:100%; border:2px solid #e8d5b8; border-radius:10px; padding:13px 14px; font-size:1rem; color:#3d1a00; background:#fdf6e3; outline:none; margin-bottom:1.2rem; transition:border-color 0.2s; }
    .login-card input[type=password]:focus { border-color:#f07b1d; }
    .btn-login { width:100%; background:#f07b1d; color:white; font-weight:900; font-size:0.95rem; letter-spacing:0.08em; text-transform:uppercase; padding:14px; border-radius:12px; border:none; cursor:pointer; transition:background 0.2s; }
    .btn-login:hover { background:#d4640a; }
    .error-msg { background:#fff5f5; border:2px solid #fc8181; color:#c53030; border-radius:8px; padding:10px; font-size:0.85rem; font-weight:700; margin-bottom:1rem; }
    .back-link { display:inline-block; margin-top:1.5rem; font-size:0.82rem; color:#888; text-decoration:none; }
    .back-link:hover { color:#f07b1d; }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="login-logo">🌴</div>
    <div class="login-title">ESPACE ADMIN</div>
    <div class="login-sub">Coco Italia Beach</div>

    <?php if ($error): ?>
    <div class="error-msg">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
      <label>Mot de passe</label>
      <input type="password" name="password" placeholder="••••••••••••" autofocus required>
      <button type="submit" class="btn-login">🔐 Se connecter</button>
    </form>

    <a href="../index.php" class="back-link">← Retour au site</a>
  </div>
</body>
</html>
