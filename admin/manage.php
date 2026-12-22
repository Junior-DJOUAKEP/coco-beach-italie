<?php
require_once '../config.php';
require_once __DIR__ . '/galerie_lib.php';
if (!defined('ADMIN_PASSWORD')) define('ADMIN_PASSWORD', 'CHANGEZ_MOI_dans_le_fichier_.env');
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate');

$acte_slug    = basename($_GET['acte'] ?? $_POST['acte'] ?? '');
$galerie_path = __DIR__ . '/../uploads/galerie/';
$acte_real    = cib_safe_acte_dir($galerie_path, $acte_slug);
$acte_dir     = $acte_real ? ($acte_real . DIRECTORY_SEPARATOR) : '';

if (!$acte_real) {
    header('Location: dashboard.php?msg=' . urlencode('✕ Édition introuvable.'));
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
    header('Location: dashboard.php?msg=' . urlencode('✓ Édition « ' . $titre . ' » supprimée.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_info') {
    $info['titre']       = trim($_POST['titre'] ?? $info['titre']);
    $info['date']        = trim($_POST['date'] ?? '');
    $info['description'] = trim($_POST['description'] ?? '');
    $info['slug']        = $acte_slug;
    file_put_contents($info_file, json_encode($info, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $msg = '✓ Informations mises à jour !';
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
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23f07b1d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z'/%3E%3Cpath d='M9 12l2 2 4-4'/%3E%3C/svg%3E">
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
  <h1><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg> <?php echo htmlspecialchars($info['titre']); ?></h1>
  <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
    <a href="upload.php?acte=<?php echo urlencode($acte_slug); ?>"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/></svg> Ajouter</a>
    <a href="dashboard.php">← Dashboard</a>
    <a href="logout.php"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg> Quitter</a>
  </div>
</nav>

<div class="body-wrap">

  <?php if ($msg): ?>
  <div class="msg <?php echo strpos($msg,'✓')!==false?'ok':'err'; ?>"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <div class="card">
    <h2><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M17 3a2.8 2.8 0 114 4L7.5 20.5 2 22l1.5-5.5z"/></svg> Modifier les informations</h2>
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
      <button type="submit" class="btn btn-orange"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg> Sauvegarder</button>
    </form>
  </div>

  <div class="card">
    <h2>
      <svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg> Photos publiées
      <span class="stat-badge"><?php echo count($photos); ?> photo<?php echo count($photos)>1?'s':''; ?></span>
    </h2>

    <?php if (empty($photos)): ?>
    <div style="text-align:center;padding:2rem;color:#888;">
      <div style="font-size:3rem;margin-bottom:0.8rem;"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 002 2h16a2 2 0 002-2v-6l-3.5-6.9A2 2 0 0016.8 4H7.2a2 2 0 00-1.7 1.1z"/></svg></div>
      <p style="font-weight:600;">Aucune photo encore.<br>
        <a href="upload.php?acte=<?php echo urlencode($acte_slug); ?>" style="color:#f07b1d;font-weight:800;"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M12 5v14M5 12h14"/></svg> Ajouter des photos</a>
      </p>
    </div>
    <?php else: ?>

    <p style="font-size:0.85rem;color:#7a5000;margin-bottom:1rem;">Chaque photo a son bouton rouge : tu supprimes seulement celle-là, pas toute l'édition.</p>
    <div style="margin-bottom:1rem;">
      <a href="upload.php?acte=<?php echo urlencode($acte_slug); ?>" class="btn btn-orange"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/></svg> Ajouter des photos</a>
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
          <button type="submit" class="photo-del-btn"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M3 6h18M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg> Supprimer cette photo</button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="card" style="border:2px solid #fed7d7;">
    <h2 style="color:#c53030;"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg> Supprimer l'édition</h2>
    <p style="font-size:0.88rem;color:#7a5000;margin-bottom:1rem;">
      Ça efface cette édition, son titre et toutes ses photos. Les autres éditions ne bougent pas.
    </p>
    <form method="POST" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode('Supprimer définitivement « ' . ($info['titre'] ?? '') . ' » et ses ' . count($photos) . ' photo(s) ?'), ENT_QUOTES); ?>);">
      <input type="hidden" name="action" value="delete_acte">
      <input type="hidden" name="acte" value="<?php echo htmlspecialchars($acte_slug); ?>">
      <button type="submit" class="btn btn-red"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M3 6h18M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg> Supprimer cette édition</button>
    </form>
  </div>

</div>
</body>
</html>
