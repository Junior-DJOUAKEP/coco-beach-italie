<?php
require_once '../config.php';
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate');

$LABELS = ['journee' => 'Entrée Journée (10€)', 'full' => 'Toute la Journée (20€)', 'vip' => 'Accès Soirée (15€)'];
$db_path = __DIR__ . '/../logs/tickets.db';
$tickets = [];
if (file_exists($db_path)) {
    $db = new PDO('sqlite:' . $db_path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Actions : marquer utilisé / réinitialiser
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        if ($code !== '') {
            if (($_POST['action'] ?? '') === 'mark_used') {
                $db->prepare("UPDATE tickets SET used_at = ? WHERE code = ? AND used_at IS NULL")->execute([date('Y-m-d H:i:s'), $code]);
            } elseif (($_POST['action'] ?? '') === 'reset') {
                $db->prepare("UPDATE tickets SET used_at = NULL WHERE code = ?")->execute([$code]);
            }
        }
        header('Location: tickets.php' . (!empty($_GET['q']) ? '?q=' . urlencode($_GET['q']) : '')); exit;
    }

    $tickets = $db->query("SELECT * FROM tickets ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}

// Export CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="tickets-coco-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Code', 'Prénom', 'Nom', 'Email', 'Téléphone', 'Type', 'Quantité', 'Montant (€)', 'Acheté le', 'Utilisé le'], ';');
    $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v;
    foreach ($tickets as $t) {
        fputcsv($out, [$t['code'], $safe($t['prenom']), $safe($t['nom']), $safe($t['email']), $safe($t['telephone']),
            $LABELS[$t['ticket_type']] ?? $t['ticket_type'], $t['quantity'], number_format($t['amount'] / 100, 2, ',', ''), $t['created_at'], $t['used_at']], ';');
    }
    exit;
}

$q = trim($_GET['q'] ?? '');
$list = $q === '' ? $tickets : array_values(array_filter($tickets, function ($t) use ($q) {
    return stripos(implode(' ', [$t['code'], $t['prenom'], $t['nom'], $t['email'], $t['telephone']]), $q) !== false;
}));

$nb = count($tickets);
$places = array_sum(array_column($tickets, 'quantity'));
$revenu = array_sum(array_column($tickets, 'amount')) / 100;
$used = count(array_filter($tickets, fn($t) => !empty($t['used_at'])));
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Tickets – Admin Coco Italia Beach</title>
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Nunito',sans-serif;background:#f5e6c8;min-height:100vh;}
    .admin-nav{background:linear-gradient(135deg,#1a0800,#3d1500);padding:0 5%;min-height:64px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:8px;padding-bottom:8px}
    .admin-nav h1{font-family:'Bebas Neue',sans-serif;font-size:1.5rem;color:#ffb347;letter-spacing:2px;}
    .admin-nav a{color:rgba(255,255,255,.7);font-size:.82rem;font-weight:700;text-decoration:none;padding:8px 16px;border-radius:8px;border:1px solid rgba(255,255,255,.2)}
    .admin-nav a:hover{background:rgba(255,255,255,.1);color:#fff}
    .body{max-width:1200px;margin:0 auto;padding:2rem 5%}
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.5rem}
    .stat{background:linear-gradient(135deg,#f07b1d,#d4640a);color:#fff;border-radius:14px;padding:1.1rem;text-align:center}
    .stat b{display:block;font-family:'Bebas Neue',sans-serif;font-size:2.3rem;line-height:1;font-weight:400}
    .stat span{font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;opacity:.9}
    .card{background:#fff;border-radius:16px;padding:1.5rem;box-shadow:0 4px 20px rgba(61,26,0,.1)}
    .bar{display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1rem}
    .bar input{flex:1;min-width:200px;border:2px solid #e8d5b8;border-radius:10px;padding:10px 13px;background:#fdf6e3;color:#3d1a00;font-size:.92rem}
    .btn{display:inline-block;font-weight:800;font-size:.75rem;letter-spacing:.06em;text-transform:uppercase;padding:9px 14px;border-radius:8px;border:none;cursor:pointer;text-decoration:none;background:#f07b1d;color:#fff}
    .btn.o{background:transparent;color:#3d1a00;border:2px solid #e8d5b8}
    .btn.s{padding:6px 10px;font-size:.68rem}
    .wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:.85rem;min-width:820px}
    th{background:#3d1a00;color:#ffb347;text-align:left;padding:10px;font-size:.72rem;letter-spacing:.06em;text-transform:uppercase}
    td{padding:10px;border-bottom:1px solid #f0e4d0;color:#3d1a00;vertical-align:middle}
    .code{font-family:monospace;font-weight:800;letter-spacing:1px}
    .tag{display:inline-block;padding:3px 9px;border-radius:50px;font-size:.7rem;font-weight:800}
    .ok{background:#e6f9ee;color:#276749}.no{background:#fff3e0;color:#b45309}
  </style>
</head>
<body>
<?php $admin_active='tickets'; include __DIR__ . '/_nav.php'; ?>
<div class="body">
  <div class="stats">
    <div class="stat"><b><?= $nb ?></b><span>Commandes</span></div>
    <div class="stat" style="background:linear-gradient(135deg,#3d1a00,#7a3b00)"><b><?= (int)$places ?></b><span>Places vendues</span></div>
    <div class="stat" style="background:linear-gradient(135deg,#2f855a,#276749)"><b><?= (int)$used ?></b><span>Déjà scannés</span></div>
    <div class="stat" style="background:linear-gradient(135deg,#b7791f,#8a5a14)"><b><?= number_format($revenu, 2, ',', ' ') ?> €</b><span>Revenu</span></div>
  </div>
  <div class="card">
    <form class="bar" method="GET">
      <input type="text" name="q" value="<?= $h($q) ?>" placeholder="Rechercher : nom, email, téléphone, code…">
      <button class="btn" type="submit"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/></svg> Chercher</button>
      <a class="btn o" href="tickets.php">Réinitialiser</a>
      <a class="btn o" href="tickets.php?export=1"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/></svg> Export CSV</a>
    </form>
    <div class="wrap">
    <table>
      <tr><th>Code</th><th>Client</th><th>Contact</th><th>Billet</th><th>Qté</th><th>Montant</th><th>Acheté le</th><th>Statut</th><th></th></tr>
      <?php foreach ($list as $t): ?>
      <tr>
        <td class="code"><?= $h($t['code']) ?></td>
        <td><?= $h(trim($t['prenom'] . ' ' . $t['nom'])) ?></td>
        <td><?= $h($t['email']) ?><br><small><?= $h($t['telephone']) ?></small></td>
        <td><?= $h($LABELS[$t['ticket_type']] ?? $t['ticket_type']) ?></td>
        <td><?= (int)$t['quantity'] ?></td>
        <td><?= number_format($t['amount'] / 100, 2, ',', ' ') ?> €</td>
        <td><?= $h($t['created_at']) ?></td>
        <td><?php if ($t['used_at']): ?><span class="tag ok">✓ Utilisé</span><br><small><?= $h($t['used_at']) ?></small><?php else: ?><span class="tag no">En attente</span><?php endif; ?></td>
        <td>
          <form method="POST" style="margin:0" onsubmit="return confirm('Confirmer ?');">
            <input type="hidden" name="code" value="<?= $h($t['code']) ?>">
            <?php if ($t['used_at']): ?>
              <input type="hidden" name="action" value="reset"><button class="btn o s" type="submit"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M1 4v6h6"/><path d="M3.5 15a9 9 0 102.1-9.4L1 10"/></svg> Réactiver</button>
            <?php else: ?>
              <input type="hidden" name="action" value="mark_used"><button class="btn s" type="submit">✓ Valider</button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="9" style="text-align:center;padding:2rem;color:#7a5000">Aucun ticket trouvé.</td></tr><?php endif; ?>
    </table>
    </div>
  </div>
</div>
</body>
</html>
