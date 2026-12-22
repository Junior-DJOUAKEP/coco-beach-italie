<?php
require_once '../config.php';
require_once __DIR__ . '/../includes/boutique_lib.php';
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate');

$db = boutique_db();
$msg = ''; $ok = false;
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $msg = '✕ La photo est trop lourde pour le serveur. Utilisez une photo plus légère (moins de 5 Mo).';
    } elseif (!csrf_ok()) {
        $msg = '✕ Session expirée, rechargez la page.';
    } elseif ($action === 'save') {
        $nom = trim(mb_substr(strip_tags($_POST['nom'] ?? ''), 0, 80));
        $desc = trim(mb_substr(strip_tags($_POST['description'] ?? ''), 0, 1000));
        $prix = parse_price($_POST['prix'] ?? '');
        $tailles = clean_sizes($_POST['tailles'] ?? '');
        $actif = isset($_POST['actif']) ? 1 : 0;
        $old = null;
        if ($id) { $q = $db->prepare('SELECT * FROM products WHERE id=?'); $q->execute([$id]); $old = $q->fetch(PDO::FETCH_ASSOC); }
        if ($nom === '') $msg = '✕ Donnez un nom à l\'article.';
        elseif ($prix === null) $msg = '✕ Prix invalide (minimum 0,50 €). Exemple : 25 ou 24,90';
        elseif ($id && !$old) $msg = '✕ Article introuvable.';
        elseif (!$id && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) $msg = '✕ Ajoutez une photo de l\'article.';
        else {
            [$okimg, $res] = save_article_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
            if (!$okimg) $msg = '✕ ' . $res;
            elseif ($id) {
                $img = $res !== '' ? $res : $old['image'];
                if ($res !== '') delete_article_image($old['image']);
                $db->prepare('UPDATE products SET nom=?,description=?,prix=?,tailles=?,image=?,actif=? WHERE id=?')
                   ->execute([$nom, $desc, $prix, $tailles, $img, $actif, $id]);
                $ok = true; $msg = '✓ Article « ' . $nom . ' » mis à jour.';
            } else {
                $db->prepare('INSERT INTO products (nom,description,prix,tailles,image,actif,epuise,created_at) VALUES (?,?,?,?,?,?,0,?)')
                   ->execute([$nom, $desc, $prix, $tailles, $res, $actif, date('Y-m-d H:i:s')]);
                $ok = true; $msg = '✓ Article « ' . $nom . ' » ajouté.';
            }
        }
        if (!$ok && $id) { $edit = $old; }
    } elseif ($action === 'toggle_actif') {
        $db->prepare('UPDATE products SET actif = 1 - actif WHERE id=?')->execute([$id]); $ok = true; $msg = '✓ Visibilité modifiée.';
    } elseif ($action === 'toggle_epuise') {
        $db->prepare('UPDATE products SET epuise = 1 - epuise WHERE id=?')->execute([$id]); $ok = true; $msg = '✓ Disponibilité modifiée.';
    } elseif ($action === 'delete') {
        $q = $db->prepare('SELECT image FROM products WHERE id=?'); $q->execute([$id]);
        $img = $q->fetchColumn();
        $db->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
        if ($img) delete_article_image($img);
        $ok = true; $msg = '✓ Article supprimé.';
    }
}
if (!$edit && isset($_GET['edit'])) {
    $q = $db->prepare('SELECT * FROM products WHERE id=?'); $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null;
}
$products = $db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Catalogue – Admin Coco Italia Beach</title>
  <link rel="stylesheet" href="_style.css">
</head>
<body>
<?php $admin_active = 'catalogue'; include __DIR__ . '/_nav.php'; ?>
<div class="body">
  <?php if ($msg): ?><div class="msg <?= $ok ? 'ok' : 'err' ?>"><?= h($msg) ?></div><?php endif; ?>

  <div class="card" id="form">
    <h2><?= $edit ? '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M17 3a2.8 2.8 0 114 4L7.5 20.5 2 22l1.5-5.5z"/></svg> Modifier l\'article' : '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M12 5v14M5 12h14"/></svg> Ajouter un article' ?></h2>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="row">
        <div><label>Nom de l'article *</label><input type="text" name="nom" maxlength="80" required placeholder="T-shirt Coco Italia Beach" value="<?= h($edit['nom'] ?? ($_POST['nom'] ?? '')) ?>"></div>
        <div><label>Prix en € *</label><input type="text" name="prix" required placeholder="25 ou 24,90" value="<?= $edit ? h(number_format($edit['prix'] / 100, 2, ',', '')) : h($_POST['prix'] ?? '') ?>"></div>
      </div>
      <label>Description courte</label>
      <textarea name="description" maxlength="1000" placeholder="Coton, logo brodé, coupe unisexe…"><?= h($edit['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
      <div class="row">
        <div><label>Tailles (séparées par des virgules)</label><input type="text" name="tailles" placeholder="S, M, L, XL — vide si pas de taille (casquette, montre…)" value="<?= h($edit['tailles'] ?? ($_POST['tailles'] ?? '')) ?>"></div>
        <div>
          <label>Photo <?= $edit ? '(laisser vide pour garder l\'actuelle)' : '*' ?> — JPG, PNG ou WEBP</label>
          <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        </div>
      </div>
      <?php if ($edit && $edit['image']): ?><p style="margin:-.4rem 0 1rem"><img src="../uploads/catalogue/<?= h($edit['image']) ?>" alt="" style="height:80px;border-radius:8px"></p><?php endif; ?>
      <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:.9rem;margin-bottom:1.1rem">
        <input type="checkbox" name="actif" value="1" style="width:auto;margin:0" <?= (!$edit || $edit['actif']) ? 'checked' : '' ?>> Afficher cet article sur le site
      </label>
      <button class="btn" type="submit"><?= $edit ? '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg> Enregistrer' : '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/></svg> Ajouter au catalogue' ?></button>
      <?php if ($edit): ?><a class="btn o" href="catalogue.php">Annuler</a><?php endif; ?>
    </form>
  </div>

  <div class="card">
    <h2><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 16V8l-9-5-9 5v8l9 5z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/></svg> Articles (<?= count($products) ?>)</h2>
    <?php if (!$products): ?><p style="color:#7a5000">Aucun article pour le moment. Ajoutez le premier ci-dessus.</p><?php endif; ?>
    <div class="grid">
    <?php foreach ($products as $p): ?>
      <div class="prod">
        <?php if ($p['image']): ?><img src="../uploads/catalogue/<?= h($p['image']) ?>" alt=""><?php else: ?><div class="noimg"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/></svg></div><?php endif; ?>
        <div class="in">
          <h3><?= h($p['nom']) ?></h3>
          <div><strong><?= eur((int)$p['prix']) ?></strong>
            <?php if ($p['tailles']): ?> · <small><?= h(str_replace(',', ' / ', $p['tailles'])) ?></small><?php endif; ?></div>
          <div>
            <span class="tag <?= $p['actif'] ? 'ok2' : 'gr' ?>"><?= $p['actif'] ? 'En ligne' : 'Masqué' ?></span>
            <?php if ($p['epuise']): ?><span class="tag no2">Épuisé</span><?php endif; ?>
          </div>
          <div class="acts">
            <a class="btn o" href="catalogue.php?edit=<?= (int)$p['id'] ?>#form"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M17 3a2.8 2.8 0 114 4L7.5 20.5 2 22l1.5-5.5z"/></svg> Modifier</a>
            <form method="POST"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="toggle_actif"><button class="btn o" type="submit"><?= $p['actif'] ? '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M17.9 17.9A10.1 10.1 0 0112 20c-7 0-11-8-11-8a18.5 18.5 0 015.1-5.9M9.9 4.2A9.1 9.1 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.2 3.2M14.1 14.1a3 3 0 11-4.2-4.2M1 1l22 22"/></svg> Masquer' : '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Afficher' ?></button></form>
            <form method="POST"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="toggle_epuise"><button class="btn o" type="submit"><?= $p['epuise'] ? '✓ Remettre en stock' : '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><circle cx="12" cy="12" r="10"/><path d="M4.9 4.9l14.2 14.2"/></svg> Épuisé' ?></button></form>
            <form method="POST" onsubmit="return confirm('Supprimer définitivement cet article ?');"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn r" type="submit"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M3 6h18M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg></button></form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
</div>
</body>
</html>
