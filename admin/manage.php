<?php
require_once '../config.php';
require_once __DIR__ . '/galerie_lib.php';
if (!defined('ADMIN_PASSWORD')) define('ADMIN_PASSWORD', '');
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate');

$acte_slug    = basename($_GET['acte'] ?? $_POST['acte'] ?? '');
$galerie_path = __DIR__ . '/../uploads/galerie/';
$acte_real    = cib_safe_acte_dir($galerie_path, $acte_slug);
$acte_dir     = $acte_real ? ($acte_real . DIRECTORY_SEPARATOR) : '';

if (!$acte_real) {
    header('Location: dashboard.php?msg=' . urlencode('❌ Édition introuvable.'));
    exit;
}

$info_file = $acte_dir . 'acte_info.json';
$info = ['titre' => $acte_slug, 'date' => '', 'description' => ''];
if (file_exists($info_file)) $info = json_decode(file_get_contents($info_file), true) ?? $info;

$msg = '';
if (isset($_GET['msg'])) $msg = (string)$_GET['msg'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_acte') {
    $titre = $info['titre'] ?? $acte_slug;
    cib_rrmdir($acte_real);
    header('Location: dashboard.php?msg=' . urlencode('✅ Édition « ' . $titre . ' » supprimée.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_info') {
    $info['titre']       = trim($_POST['titre'] ?? $info['titre']);
    $info['date']        = trim($_POST['date'] ?? '');
    $info['description'] = trim($_POST['description'] ?? '');
    $info['slug']        = $acte_slug;
    file_put_contents($info_file, json_encode($info, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $msg = '✅ Informations mises à jour !';
}

$photos = [];
foreach (scandir($acte_dir) as $f) {
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) $photos[] = $f;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Gérer – <?php echo htmlspecialchars($info['titre']); ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌴</text></svg>">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Nunito',sans-serif;background:#f5e6c8;min-height:100vh;}
    .admin-nav{background:linear-gradient(135deg,#1a0800,#3d1500);padding:0 5%;height:64px;display:flex;align-items:center;justify-content:space-between;gap:1rem;}
    .admin-nav h1{font-family:'Bebas Neue',sans-serif;font-size:1.3rem;color:#ffb347;letter-spacing:2px;}
    .admin-nav a{color:rgba(255,255,255,0.75);font-size:0.8rem;font-weight:700;text-decoration:none;padding:7px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.2);transition:all 0.2s;}
    .admin-nav a:hover{background:rgba(255,255,255,0.12);color:white;}
    .body-wrap{max-width:1100px;margin:0 auto;padding:2rem 5%;}
    .card{background:white;border-radius:16px;padding:1.8rem;box-shadow:0 4px 20px rgba(61,26,0,0.1);margin-bottom:1.5rem;}
    .card h2{font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:2px;color:#3d1a00;margin-bottom:1.2rem;}
    label{display:block;font-weight:700;font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:#3d1a00;margin-bottom:5px;}
    input[type=text],textarea{width:100%;border:2px solid #e8d5b8;border-radius:10px;padding:10px 13px;font-family:'Nunito',sans-serif;font-size:0.92rem;color:#3d1a00;background:#fdf6e3;outline:none;transition:border-color 0.2s;margin-bottom:1rem;}
    input[type=text]:focus,textarea:focus{border-color:#f07b1d;}
    textarea{resize:vertical;min-height:80px;}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
    .btn{display:inline-flex;align-items:center;gap:6px;font-weight:800;font-size:0.82rem;letter-spacing:0.06em;text-transform:uppercase;padding:10px 18px;border-radius:10px;border:none;cursor:pointer;text-decoration:none;transition:all 0.2s;}
    .btn-orange{background:#f07b1d;color:white;}
    .btn-orange:hover{background:#d4640a;}
    .btn-red{background:#e53e3e;color:white;}
    .btn-red:hover{background:#c53030;}
    .btn-outline{background:transparent;color:#3d1a00;border:2px solid #e8d5b8;}
    .btn-outline:hover{border-color:#f07b1d;color:#f07b1d;}
    .photos-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;}
    .photo-item{border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,0.08);display:flex;flex-direction:column;}
    .photo-item img{width:100%;aspect-ratio:1;object-fit:cover;display:block;background:#f0e4d0;}
    .photo-del-btn{background:#e53e3e;color:white;border:none;padding:10px 8px;font-weight:800;font-size:0.75rem;cursor:pointer;letter-spacing:0.04em;width:100%;}
    .photo-del-btn:hover{background:#c53030;}
    .msg{padding:12px 16px;border-radius:10px;font-weight:700;font-size:0.88rem;margin-bottom:1.2rem;}
    .msg.ok{background:#f0fff4;border:2px solid #68d391;color:#276749;}
    .msg.err{background:#fff5f5;border:2px solid #fc8181;color:#c53030;}
    .stat-badge{display:inline-flex;align-items:center;gap:6px;background:#f07b1d;color:white;font-size:0.78rem;font-weight:800;padding:4px 12px;border-radius:50px;margin-left:8px;}
    @media(max-width:600px){.form-row{grid-template-columns:1fr;}.admin-nav{height:auto;padding:12px 5%;flex-wrap:wrap;}}
  </style>
</head>
<body>

<nav class="admin-nav">
  <h1>🗂️ <?php echo htmlspecialchars($info['titre']); ?></h1>
  <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
    <a href="upload.php?acte=<?php echo urlencode($acte_slug); ?>">📤 Ajouter</a>
    <a href="dashboard.php">← Dashboard</a>
    <a href="logout.php">🚪 Quitter</a>
  </div>
</nav>

<div class="body-wrap">

  <?php if ($msg): ?>
  <div class="msg <?php echo strpos($msg,'✅')!==false?'ok':'err'; ?>"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <div class="card">
    <h2>✏️ Modifier les informations</h2>
    <form method="POST">
      <input type="hidden" name="action" value="update_info">
      <input type="hidden" name="acte" value="<?php echo htmlspecialchars($acte_slug); ?>">
      <div class="form-row">
        <div>
          <label>Titre affiché *</label>
          <input type="text" name="titre" value="<?php echo htmlspecialchars($info['titre']); ?>" required>
        </div>
        <div>
          <label>Date de l'événement</label>
          <input type="text" name="date" value="<?php echo htmlspecialchars($info['date'] ?? ''); ?>" placeholder="25 Juillet 2026">
        </div>
      </div>
      <label>Description</label>
      <textarea name="description" placeholder="Description de cette édition..."><?php echo htmlspecialchars($info['description'] ?? ''); ?></textarea>
      <button type="submit" class="btn btn-orange">💾 Sauvegarder</button>
    </form>
  </div>

  <div class="card">
    <h2>
      📸 Photos publiées
      <span class="stat-badge"><?php echo count($photos); ?> photo<?php echo count($photos)>1?'s':''; ?></span>
    </h2>

    <?php if (empty($photos)): ?>
    <div style="text-align:center;padding:2rem;color:#888;">
      <div style="font-size:3rem;margin-bottom:0.8rem;">📭</div>
      <p style="font-weight:600;">Aucune photo encore.<br>
        <a href="upload.php?acte=<?php echo urlencode($acte_slug); ?>" style="color:#f07b1d;font-weight:800;">➕ Ajouter des photos</a>
      </p>
    </div>
    <?php else: ?>

    <p style="font-size:0.85rem;color:#7a5000;margin-bottom:1rem;">Chaque photo a son bouton rouge : tu supprimes seulement celle-là, pas toute l'édition.</p>
    <div style="margin-bottom:1rem;">
      <a href="upload.php?acte=<?php echo urlencode($acte_slug); ?>" class="btn btn-orange">📤 Ajouter des photos</a>
    </div>

    <div class="photos-grid">
      <?php foreach ($photos as $img): ?>
      <div class="photo-item">
        <img src="../uploads/galerie/<?php echo urlencode($acte_slug).'/'.urlencode($img); ?>"
             alt="<?php echo htmlspecialchars($img); ?>" loading="lazy">
        <form method="POST" action="delete_photo.php" onsubmit="return confirm('Supprimer uniquement cette photo ?');">
          <input type="hidden" name="redirect" value="1">
          <input type="hidden" name="back" value="manage.php">
          <input type="hidden" name="acte" value="<?php echo htmlspecialchars($acte_slug); ?>">
          <input type="hidden" name="file" value="<?php echo htmlspecialchars($img); ?>">
          <button type="submit" class="photo-del-btn">🗑️ Supprimer cette photo</button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="card" style="border:2px solid #fed7d7;">
    <h2 style="color:#c53030;">⚠️ Supprimer l'édition</h2>
    <p style="font-size:0.88rem;color:#7a5000;margin-bottom:1rem;">
      Ça efface cette édition, son titre et toutes ses photos. Les autres éditions ne bougent pas.
    </p>
    <form method="POST" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode('Supprimer définitivement « ' . ($info['titre'] ?? '') . ' » et ses ' . count($photos) . ' photo(s) ?'), ENT_QUOTES); ?>);">
      <input type="hidden" name="action" value="delete_acte">
      <input type="hidden" name="acte" value="<?php echo htmlspecialchars($acte_slug); ?>">
      <button type="submit" class="btn btn-red">🗑️ Supprimer cette édition</button>
    </form>
  </div>

</div>
</body>
</html>
