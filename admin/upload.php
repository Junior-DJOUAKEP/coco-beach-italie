<?php
require_once '../config.php';
require_once __DIR__ . '/galerie_lib.php';
if (!defined('ADMIN_PASSWORD')) define('ADMIN_PASSWORD', 'CHANGEZ_MOI_dans_le_fichier_.env');
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate');

$acte_slug = basename((string)($_GET['acte'] ?? ''));
$galerie_path = __DIR__ . '/../uploads/galerie/';
$acte_real = cib_safe_acte_dir($galerie_path, $acte_slug);
$acte_dir = $acte_real ? ($acte_real . DIRECTORY_SEPARATOR) : '';

if (!$acte_real) {
    header('Location: dashboard.php?msg=' . urlencode('✕ Édition introuvable.'));
    exit;
}

// Lire les infos de l'acte
$info = ['titre' => $acte_slug, 'date' => '', 'description' => ''];
$info_file = $acte_dir . 'acte_info.json';
if (file_exists($info_file)) $info = json_decode(file_get_contents($info_file), true) ?? $info;

$msg = '';
$uploaded = 0;
$errors   = [];
if (isset($_GET['msg'])) $msg = (string)$_GET['msg'];
if (isset($_GET['err'])) $errors[] = (string)$_GET['err'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = '';
    $errors = [];
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = "L'envoi a été rejeté par le serveur (trop lourd). Envoie moins de photos à la fois.";
    } elseif (!is_writable($acte_dir)) {
        $errors[] = "Le dossier de cette édition n'est pas modifiable. Vérifie les droits d'écriture de uploads/galerie sur l'hébergement.";
    } elseif (empty($_FILES['photos']) || !isset($_FILES['photos']['name'])) {
        $errors[] = "Aucune photo reçue. Sélectionne tes images puis appuie sur Envoyer.";
    } else {
        $files = $_FILES['photos'];
        if (!is_array($files['name'])) {
            foreach ($files as $k => $v) $files[$k] = [$v];
        }
        $count    = count($files['name']);
        $allowed  = ['jpg','jpeg','png','gif','webp'];
        $max_size = 8 * 1024 * 1024;
        $labels = [
            UPLOAD_ERR_INI_SIZE   => 'trop volumineux pour le serveur',
            UPLOAD_ERR_FORM_SIZE  => 'trop volumineux',
            UPLOAD_ERR_PARTIAL    => 'envoi incomplet, réessaie',
            UPLOAD_ERR_NO_FILE    => 'fichier vide',
            UPLOAD_ERR_NO_TMP_DIR => 'dossier temporaire manquant sur le serveur',
            UPLOAD_ERR_CANT_WRITE => "impossible d'écrire sur le serveur",
            UPLOAD_ERR_EXTENSION  => 'bloqué par le serveur',
        ];
        $seen = 0;
        for ($i = 0; $i < $count; $i++) {
            $name = (string)($files['name'][$i] ?? '');
            $err  = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($name === '' || $err === UPLOAD_ERR_NO_FILE) continue;
            $seen++;
            if ($err !== UPLOAD_ERR_OK) {
                $why = $labels[$err] ?? ("erreur d'upload (" . $err . ")");
                $errors[] = $name . ' : ' . $why;
                continue;
            }
            if (($files['size'][$i] ?? 0) > $max_size) {
                $errors[] = $name . ' : fichier trop lourd (max 8 Mo)';
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                $errors[] = $name . ' : format non autorisé (JPG, PNG, WEBP ou GIF)';
                continue;
            }
            $check = @getimagesize($files['tmp_name'][$i]);
            if (!$check) {
                $errors[] = $name . ' : fichier image invalide';
                continue;
            }
            $new_name = uniqid('photo_', true) . '.' . $ext;
            $dest = $acte_dir . $new_name;
            if (is_uploaded_file($files['tmp_name'][$i]) && move_uploaded_file($files['tmp_name'][$i], $dest)) {
                $uploaded++;
            } else {
                $errors[] = $name . " : impossible d'enregistrer la photo";
            }
        }
        if ($seen === 0) {
            $errors[] = "Aucune photo n'est arrivée. Choisis tes images puis appuie sur Envoyer — ne rafraîchis pas la page avant.";
        } elseif ($uploaded > 0) {
            $msg = '✓ ' . $uploaded . ' photo(s) ajoutée(s). Elles sont en ligne dans la galerie.';
        }
    }
}

// Lister les photos existantes
$existing = [];
foreach (scandir($acte_dir) as $f) {
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
        $existing[] = $f;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Upload Photos – <?php echo htmlspecialchars($info['titre']); ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23f07b1d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z'/%3E%3Cpath d='M9 12l2 2 4-4'/%3E%3C/svg%3E">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Nunito',sans-serif;background:#f5e6c8;min-height:100vh;}
    .admin-nav{background:linear-gradient(135deg,#1a0800,#3d1500);padding:0 5%;height:64px;display:flex;align-items:center;justify-content:space-between;gap:1rem;}
    .admin-nav h1{font-family:'Bebas Neue',sans-serif;font-size:1.3rem;color:#ffb347;letter-spacing:2px;white-space:nowrap;}
    .admin-nav a{color:rgba(255,255,255,0.75);font-size:0.8rem;font-weight:700;text-decoration:none;padding:7px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.2);transition:all 0.2s;white-space:nowrap;}
    .admin-nav a:hover{background:rgba(255,255,255,0.12);color:white;}
    .body-wrap{max-width:1000px;margin:0 auto;padding:2rem 5%;}
    .card{background:white;border-radius:16px;padding:1.8rem;box-shadow:0 4px 20px rgba(61,26,0,0.1);margin-bottom:1.5rem;}
    .card h2{font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:2px;color:#3d1a00;margin-bottom:1.2rem;}
    /* Drop zone */
    .drop-zone{border:3px dashed #f07b1d;border-radius:16px;padding:3rem 2rem;text-align:center;cursor:pointer;background:#fff8f0;transition:all 0.2s;position:relative;}
    .drop-zone:hover,.drop-zone.dragover{background:#fff0dc;border-color:#d4640a;}
    .drop-zone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
    .drop-icon{font-size:3.5rem;margin-bottom:0.8rem;}
    .drop-title{font-weight:900;font-size:1.1rem;color:#3d1a00;margin-bottom:0.4rem;}
    .drop-sub{font-size:0.82rem;color:#888;}
    /* Preview grid */
    #preview-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px;margin-top:1.2rem;}
    .preview-item{aspect-ratio:1;border-radius:10px;overflow:hidden;position:relative;background:#f0e4d0;}
    .preview-item img{width:100%;height:100%;object-fit:cover;}
    .preview-remove{position:absolute;top:4px;right:4px;background:rgba(229,62,62,0.9);color:white;border:none;border-radius:50%;width:24px;height:24px;font-size:0.75rem;cursor:pointer;display:flex;align-items:center;justify-content:center;font-weight:900;}
    /* Btn */
    .btn-upload{width:100%;background:#f07b1d;color:white;font-weight:900;font-size:1rem;letter-spacing:0.08em;text-transform:uppercase;padding:14px;border-radius:12px;border:none;cursor:pointer;margin-top:1.2rem;display:flex;align-items:center;justify-content:center;gap:10px;transition:background 0.2s;}
    .btn-upload:hover{background:#d4640a;}
    .btn-upload:disabled{opacity:0.6;cursor:not-allowed;}
    /* Photos existantes */
    .existing-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;}
    .existing-item{border-radius:10px;overflow:hidden;position:relative;background:#f0e4d0;box-shadow:0 2px 8px rgba(0,0,0,0.08);display:flex;flex-direction:column;}
    .existing-item img{width:100%;aspect-ratio:1;object-fit:cover;display:block;}
    .existing-delete{background:#e53e3e;color:white;border:none;padding:10px 8px;font-size:0.75rem;font-weight:800;cursor:pointer;width:100%;letter-spacing:0.04em;}
    .existing-delete:hover{background:#c53030;}
    .msg{padding:12px 16px;border-radius:10px;font-weight:700;font-size:0.88rem;margin-bottom:1.2rem;}
    .msg.ok{background:#f0fff4;border:2px solid #68d391;color:#276749;}
    .msg.err{background:#fff5f5;border:2px solid #fc8181;color:#c53030;}
    .badge{display:inline-block;background:#f07b1d;color:white;font-size:0.72rem;font-weight:800;padding:3px 10px;border-radius:50px;letter-spacing:0.06em;margin-left:8px;}
    .progress-bar{height:6px;background:#e8d5b8;border-radius:3px;margin-top:10px;display:none;}
    .progress-fill{height:100%;background:#f07b1d;border-radius:3px;width:0;transition:width 0.3s;}
  </style>
</head>
<body>

<nav class="admin-nav">
  <h1><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/></svg> Upload – <?php echo htmlspecialchars($info['titre']); ?></h1>
  <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
    <a href="dashboard.php">← Dashboard</a>
    <a href="manage.php?acte=<?php echo urlencode($acte_slug); ?>"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg> Gérer</a>
    <a href="logout.php"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg> Quitter</a>
  </div>
</nav>

<div class="body-wrap">

  <?php if ($msg): ?>
  <div class="msg ok"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
  <div class="msg err">
    <?php foreach ($errors as $e): ?>
    <svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg> <?php echo htmlspecialchars($e); ?><br>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- UPLOAD -->
  <div class="card">
    <h2><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg> Ajouter des photos à : <?php echo htmlspecialchars($info['titre']); ?></h2>
    <?php if ($info['date']): ?>
    <p style="font-size:0.85rem;color:#888;margin-bottom:1.2rem;"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg> <?php echo htmlspecialchars($info['date']); ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="upload-form">
      <div class="drop-zone" id="drop-zone">
        <input type="file" id="file-input" multiple accept="image/*,.heic,.heif">
        <div class="drop-icon"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg></div>
        <div class="drop-title">Glissez vos photos ici</div>
        <div class="drop-sub">ou cliquez pour sélectionner · JPG, PNG, WEBP · Max 8 Mo par photo</div>
      </div>

      <div id="preview-grid"></div>
      <div class="progress-bar" id="progress-bar"><div class="progress-fill" id="progress-fill"></div></div>

      <button type="submit" class="btn-upload" id="btn-upload" disabled>
        <svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/></svg> Envoyer les photos
      </button>
    </form>
  </div>

  <!-- PHOTOS EXISTANTES -->
  <?php if (!empty($existing)): ?>
  <div class="card">
    <h2><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg> Photos publiées <span class="badge"><?php echo count($existing); ?></span></h2>
    <div class="existing-grid">
      <?php foreach ($existing as $img): ?>
      <div class="existing-item">
        <img src="../uploads/galerie/<?php echo urlencode($acte_slug); ?>/<?php echo urlencode($img); ?>"
             alt="<?php echo htmlspecialchars($img); ?>" loading="lazy">
        <form method="POST" action="delete_photo.php" onsubmit="return confirm('Supprimer uniquement cette photo ?');">
          <input type="hidden" name="redirect" value="1">
          <input type="hidden" name="back" value="upload.php">
          <input type="hidden" name="acte" value="<?php echo htmlspecialchars($acte_slug); ?>">
          <input type="hidden" name="file" value="<?php echo htmlspecialchars($img); ?>">
          <button type="submit" class="existing-delete"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M3 6h18M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg> Supprimer cette photo</button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php else: ?>
  <div class="card" style="text-align:center;padding:2.5rem;">
    <div style="font-size:3rem;margin-bottom:0.8rem;"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 002 2h16a2 2 0 002-2v-6l-3.5-6.9A2 2 0 0016.8 4H7.2a2 2 0 00-1.7 1.1z"/></svg></div>
    <p style="color:#888;font-weight:600;">Aucune photo pour cette édition encore.<br>Ajoutez-en via le formulaire ci-dessus !</p>
  </div>
  <?php endif; ?>

</div>

<script>
const input    = document.getElementById('file-input');
const grid     = document.getElementById('preview-grid');
const btnUp    = document.getElementById('btn-upload');
const dropZone = document.getElementById('drop-zone');
const form     = document.getElementById('upload-form');
let items = [];
let preparing = 0;
let seq = 1;

['dragenter','dragover'].forEach(e => dropZone.addEventListener(e, ev => { ev.preventDefault(); dropZone.classList.add('dragover'); }));
['dragleave','drop'].forEach(e => dropZone.addEventListener(e, ev => { ev.preventDefault(); dropZone.classList.remove('dragover'); }));
dropZone.addEventListener('drop', ev => { addFiles(ev.dataTransfer.files); });
input.addEventListener('change', () => { addFiles(input.files); input.value = ''; });

function updateButton() {
  const n = items.length;
  btnUp.disabled = n === 0 || preparing > 0;
  if (preparing > 0) btnUp.textContent = '⏳ Préparation des photos…';
  else if (n > 0) btnUp.textContent = ' Envoyer ' + n + ' photo' + (n > 1 ? 's' : '');
  else btnUp.textContent = ' Envoyer les photos';
}

async function prepareFile(file) {
  const okType = /image\/(jpeg|png|gif|webp)/i.test(file.type);
  const big = file.size > 2.5 * 1024 * 1024;
  if (okType && !big) return file;
  let bitmap;
  try { bitmap = await createImageBitmap(file); }
  catch (e) { bitmap = null; }
  if (!bitmap) {
    if (!okType) throw new Error(file.name + ' : format non lisible. Utilise JPG ou PNG.');
    return file;
  }
  const max = 2400;
  let w = bitmap.width, h = bitmap.height;
  if (w > max || h > max) {
    const r = Math.min(max / w, max / h);
    w = Math.round(w * r);
    h = Math.round(h * r);
  }
  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  canvas.getContext('2d').drawImage(bitmap, 0, 0, w, h);
  const blob = await new Promise(res => canvas.toBlob(res, 'image/jpeg', 0.86));
  if (!blob) return file;
  const base = (file.name || 'photo').replace(/\.[^.]+$/, '') || 'photo';
  return new File([blob], base + '.jpg', { type: 'image/jpeg' });
}

async function addFiles(fileList) {
  const incoming = Array.from(fileList || []);
  if (!incoming.length) return;
  preparing += incoming.length;
  updateButton();
  for (const file of incoming) {
    try {
      const looksImage = (file.type || '').startsWith('image/') || /\.(jpe?g|png|gif|webp|heic|heif)$/i.test(file.name || '');
      if (!looksImage) {
        alert((file.name || 'Fichier') + " n'est pas une image.");
        continue;
      }
      const ready = await prepareFile(file);
      items.push({ id: seq++, file: ready });
    } catch (err) {
      alert(err && err.message ? err.message : 'Photo impossible à préparer.');
    } finally {
      preparing--;
      renderPreviews();
    }
  }
}

function renderPreviews() {
  grid.innerHTML = '';
  updateButton();
  items.forEach((it) => {
    const reader = new FileReader();
    const div = document.createElement('div');
    div.className = 'preview-item';
    const img = document.createElement('img');
    reader.onload = e => { img.src = e.target.result; };
    reader.readAsDataURL(it.file);
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'preview-remove';
    btn.innerHTML = '';
    btn.onclick = () => { items = items.filter(x => x.id !== it.id); renderPreviews(); };
    div.appendChild(img);
    div.appendChild(btn);
    grid.appendChild(div);
  });
}

form.addEventListener('submit', function(e) {
  e.preventDefault();
  if (preparing > 0) { alert('Patiente, les photos sont encore en préparation.'); return; }
  if (!items.length) { alert('Ajoute au moins une photo.'); return; }
  btnUp.disabled = true;
  btnUp.textContent = '⏳ Envoi en cours…';
  document.getElementById('progress-bar').style.display = 'block';

  const carrier = document.createElement('form');
  carrier.method = 'POST';
  carrier.enctype = 'multipart/form-data';
  carrier.action = window.location.pathname + window.location.search;
  carrier.style.display = 'none';
  const fresh = document.createElement('input');
  fresh.type = 'file';
  fresh.name = 'photos[]';
  fresh.multiple = true;
  carrier.appendChild(fresh);
  document.body.appendChild(carrier);
  let assigned = false;
  try {
    const dt = new DataTransfer();
    items.forEach(it => dt.items.add(it.file));
    fresh.files = dt.files;
    assigned = !!(fresh.files && fresh.files.length === items.length);
  } catch (err) { assigned = false; }

  if (assigned) {
    carrier.submit();
    return;
  }
  carrier.remove();

  const fd = new FormData();
  items.forEach(it => fd.append('photos[]', it.file, it.file.name));
  const xhr = new XMLHttpRequest();
  xhr.open('POST', window.location.href);
  xhr.withCredentials = true;
  xhr.upload.onprogress = (ev) => {
    if (!ev.lengthComputable) return;
    document.getElementById('progress-fill').style.width = Math.round(ev.loaded / ev.total * 100) + '%';
  };
  xhr.onload = () => {
    if (xhr.status >= 200 && xhr.status < 400) {
      document.open();
      document.write(xhr.responseText);
      document.close();
    } else {
      alert('Erreur serveur (' + xhr.status + '). Réessaie.');
      updateButton();
    }
  };
  xhr.onerror = () => { alert("Erreur réseau pendant l'envoi."); updateButton(); };
  xhr.send(fd);
});
</script>
</body>
</html>
