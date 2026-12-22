<?php
require_once '../config.php';
require_once __DIR__ . '/galerie_lib.php';
if (!defined('ADMIN_PASSWORD')) define('ADMIN_PASSWORD', 'CHANGEZ_MOI_dans_le_fichier_.env');
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate');

// Lire les actes existants
$galerie_path = __DIR__ . '/../uploads/galerie/';
if (!is_dir($galerie_path)) mkdir($galerie_path, 0755, true);

function cib_load_actes(string $galerie_path): array {
    $actes = [];
    if (!is_dir($galerie_path)) return $actes;
    foreach (scandir($galerie_path) as $dir) {
        if ($dir === '.' || $dir === '..') continue;
        if (!preg_match('/^[a-zA-Z0-9_-]{1,80}$/', $dir)) continue;
        $full = $galerie_path . $dir;
        if (!is_dir($full)) continue;
        $info_file = $full . '/acte_info.json';
        $info = ['titre' => $dir, 'date' => '', 'description' => ''];
        if (file_exists($info_file)) $info = json_decode(file_get_contents($info_file), true) ?? $info;
        $count = 0;
        foreach (scandir($full) as $f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) $count++;
        }
        $actes[$dir] = ['info' => $info, 'count' => $count];
    }
    ksort($actes);
    return $actes;
}

$actes = cib_load_actes($galerie_path);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_acte') {
        $slug = basename($_POST['slug'] ?? '');
        $dir = cib_safe_acte_dir($galerie_path, $slug);
        $titre = $actes[$slug]['info']['titre'] ?? $slug;
        if ($dir) {
            cib_rrmdir($dir);
            header('Location: dashboard.php?msg=' . urlencode('✓ Édition « ' . $titre . ' » supprimée.'));
            exit;
        }
        $msg = '✕ Impossible de supprimer cette édition.';
    }

    if ($_POST['action'] === 'create_acte') {
        $titre = trim($_POST['titre'] ?? '');
        $date  = trim($_POST['date'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $num   = intval($_POST['numero'] ?? 1);
        if ($num < 1) $num = 1;
        if ($num > 99) $num = 99;
        $slug  = 'acte_' . str_pad((string)$num, 2, '0', STR_PAD_LEFT);

        if ($titre === '') {
            $msg = '✕ Indique un titre pour cette édition.';
        } elseif (isset($actes[$slug])) {
            $who = $actes[$slug]['info']['titre'] ?? $slug;
            $free = cib_next_numero(cib_used_numeros($actes));
            $msg = '✕ Le numéro ' . $num . ' est déjà utilisé par « ' . $who . ' ». Le prochain numéro libre est ' . $free . '.';
        } else {
            $dir = $galerie_path . $slug;
            if (!mkdir($dir, 0755, true) && !is_dir($dir)) {
                $msg = '✕ Impossible de créer le dossier. Vérifie les droits du dossier uploads/galerie.';
            } else {
                file_put_contents($dir . '/acte_info.json', json_encode([
                    'titre'       => $titre,
                    'date'        => $date,
                    'description' => $desc,
                    'slug'        => $slug,
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                header('Location: dashboard.php?msg=' . urlencode('✓ ' . $titre . ' créé. Tu peux maintenant y ajouter des photos.'));
                exit;
            }
        }
    }
    $actes = cib_load_actes($galerie_path);
}
if (isset($_GET['msg']) && $msg === '') $msg = $_GET['msg'];

$usedNumeros = cib_used_numeros($actes);
$nextNumero = cib_next_numero($usedNumeros);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Dashboard Admin – Coco Italia Beach</title>
  <link rel="stylesheet" href="../assets/css/main.css">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23f07b1d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z'/%3E%3Cpath d='M9 12l2 2 4-4'/%3E%3C/svg%3E">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Nunito',sans-serif;background:#f5e6c8;min-height:100vh;}
    .admin-nav{background:linear-gradient(135deg,#1a0800,#3d1500);padding:0 5%;height:64px;display:flex;align-items:center;justify-content:space-between;}
    .admin-nav h1{font-family:'Bebas Neue',sans-serif;font-size:1.5rem;color:#ffb347;letter-spacing:2px;}
    .admin-nav a{color:rgba(255,255,255,0.7);font-size:0.82rem;font-weight:700;text-decoration:none;padding:8px 16px;border-radius:8px;border:1px solid rgba(255,255,255,0.2);transition:all 0.2s;}
    .admin-nav a:hover{background:rgba(255,255,255,0.1);color:white;}
    .admin-body{max-width:1100px;margin:0 auto;padding:2rem 5%;}
    .card{background:white;border-radius:16px;padding:1.8rem;box-shadow:0 4px 20px rgba(61,26,0,0.1);margin-bottom:1.5rem;}
    .card h2{font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:2px;color:#3d1a00;margin-bottom:1.2rem;}
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem;}
    .stat{background:linear-gradient(135deg,#f07b1d,#d4640a);color:white;border-radius:14px;padding:1.2rem;text-align:center;}
    .stat-num{font-family:'Bebas Neue',sans-serif;font-size:2.5rem;line-height:1;}
    .stat-label{font-size:0.75rem;font-weight:700;letter-spacing:0.08em;opacity:0.9;text-transform:uppercase;margin-top:4px;}
    .acte-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem;}
    .acte-card{background:#fdf6e3;border:2px solid #e8d5b8;border-radius:14px;padding:1.2rem;display:flex;flex-direction:column;gap:0.8rem;}
    .acte-card h3{font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:#3d1a00;letter-spacing:1px;}
    .acte-meta{font-size:0.8rem;color:#7a5000;}
    .acte-actions{display:flex;gap:0.6rem;flex-wrap:wrap;align-items:center;}
    .btn{display:inline-flex;align-items:center;gap:6px;font-weight:800;font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;padding:8px 14px;border-radius:8px;border:none;cursor:pointer;text-decoration:none;transition:all 0.2s;}
    .btn-orange{background:#f07b1d;color:white;}
    .btn-orange:hover{background:#d4640a;}
    .btn-outline{background:transparent;color:#3d1a00;border:2px solid #e8d5b8;}
    .btn-outline:hover{border-color:#f07b1d;color:#f07b1d;}
    .btn-red{background:#e53e3e;color:white;}
    .btn-red:hover{background:#c53030;}
    label{display:block;font-weight:700;font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:#3d1a00;margin-bottom:5px;}
    input,textarea{width:100%;border:2px solid #e8d5b8;border-radius:10px;padding:10px 13px;font-family:'Nunito',sans-serif;font-size:0.92rem;color:#3d1a00;background:#fdf6e3;outline:none;transition:border-color 0.2s;margin-bottom:1rem;}
    input:focus,textarea:focus{border-color:#f07b1d;}
    textarea{resize:vertical;min-height:80px;}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
    .msg{padding:12px 16px;border-radius:10px;font-weight:700;font-size:0.88rem;margin-bottom:1.2rem;}
    .msg.ok{background:#f0fff4;border:2px solid #68d391;color:#276749;}
    .msg.err{background:#fff5f5;border:2px solid #fc8181;color:#c53030;}
    @media(max-width:600px){.form-row{grid-template-columns:1fr;}.admin-nav{height:auto;padding:12px 5%;flex-wrap:wrap;gap:8px;}}
  </style>
</head>
<body>
<?php $admin_active='galerie'; include __DIR__ . '/_nav.php'; ?>

<div class="admin-body">

  <?php if ($msg): ?>
  <div class="msg <?php echo strpos($msg,'✓') !== false ? 'ok' : 'err'; ?>"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <div class="stats-grid">
    <div class="stat">
      <div class="stat-num"><?php echo count($actes); ?></div>
      <div class="stat-label">Éditions</div>
    </div>
    <div class="stat" style="background:linear-gradient(135deg,#3d1a00,#7a3b00);">
      <div class="stat-num"><?php echo array_sum(array_column($actes, 'count')); ?></div>
      <div class="stat-label">Photos total</div>
    </div>
  </div>

  <div class="card">
    <h2><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M12 5v14M5 12h14"/></svg> Créer une nouvelle édition</h2>
    <form method="POST">
      <input type="hidden" name="action" value="create_acte">
      <div class="form-row">
        <div>
          <label>Numéro de l'acte *</label>
          <input type="number" name="numero" min="1" max="99" value="<?php echo (int)$nextNumero; ?>" required>
          <?php if ($usedNumeros): ?>
          <p style="font-size:0.78rem;color:#7a5000;margin:-0.35rem 0 0.8rem;line-height:1.45;">
            Déjà utilisés :
            <?php
              $bits = [];
              foreach ($usedNumeros as $n => $t) {
                  $bits[] = '<strong>' . (int)$n . '</strong> (' . htmlspecialchars((string)$t) . ')';
              }
              echo implode(' · ', $bits);
            ?>
            — prochain libre : <strong><?php echo (int)$nextNumero; ?></strong>
          </p>
          <?php endif; ?>
        </div>
        <div>
          <label>Titre affiché * (ex: Acte I, Édition 2026…)</label>
          <input type="text" name="titre" placeholder="Acte I – Coco Italia Beach" required>
        </div>
      </div>
      <div class="form-row">
        <div>
          <label>Date de l'événement</label>
          <input type="text" name="date" placeholder="25 Juillet 2026">
        </div>
        <div>
          <label>Description courte</label>
          <input type="text" name="description" placeholder="La première édition mémorable...">
        </div>
      </div>
      <button type="submit" class="btn btn-orange"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M12 5v14M5 12h14"/></svg> Créer cette édition</button>
    </form>
  </div>

  <?php if (!empty($actes)): ?>
  <div class="card">
    <h2><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg> Éditions existantes</h2>
    <div class="acte-list">
      <?php foreach ($actes as $slug => $acte): ?>
      <div class="acte-card">
        <h3><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg> <?php echo htmlspecialchars($acte['info']['titre'] ?? $slug); ?></h3>
        <div class="acte-meta">
          <?php if (preg_match('/^acte_(\d+)$/', $slug, $nm)): ?>
          <span style="display:inline-block;background:#f07b1d;color:white;font-size:0.68rem;font-weight:800;padding:2px 8px;border-radius:50px;margin-bottom:6px;">N° <?php echo (int)$nm[1]; ?></span><br>
          <?php endif; ?>
          <?php if (!empty($acte['info']['date'])): ?><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg> <?php echo htmlspecialchars($acte['info']['date']); ?><br><?php endif; ?>
          <svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg> <?php echo (int)$acte['count']; ?> photo(s)
        </div>
        <div class="acte-actions">
          <a href="upload.php?acte=<?php echo urlencode($slug); ?>" class="btn btn-orange"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/></svg> Ajouter photos</a>
          <a href="manage.php?acte=<?php echo urlencode($slug); ?>" class="btn btn-outline"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg> Gérer</a>
          <form method="POST" style="display:inline;margin:0;" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode('Supprimer définitivement « ' . ($acte['info']['titre'] ?? $slug) . ' » et ses ' . (int)$acte['count'] . ' photo(s) ? Cette action est irréversible.'), ENT_QUOTES); ?>);">
            <input type="hidden" name="action" value="delete_acte">
            <input type="hidden" name="slug" value="<?php echo htmlspecialchars($slug); ?>">
            <button type="submit" class="btn btn-red"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M3 6h18M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg> Supprimer</button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <h2><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 11-7.8 7.8 5.5 5.5 0 017.8-7.8zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg> Changer le mot de passe admin</h2>
    <p style="font-size:0.85rem;color:#7a5000;margin-bottom:1rem;">Pour changer le mot de passe, ouvrir le fichier <code style="background:#f0e4d0;padding:2px 6px;border-radius:4px;">config.php</code> et modifier ou ajouter cette ligne :</p>
    <div style="background:#1a0800;color:#ffb347;padding:1rem 1.2rem;border-radius:10px;font-family:monospace;font-size:0.9rem;">
      define('ADMIN_PASSWORD', '<span style="color:#98ff98;">VotreNouveauMotDePasse</span>');
    </div>
  </div>

</div>
</body>
</html>
