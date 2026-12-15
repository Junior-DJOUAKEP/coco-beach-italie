<?php
require_once '../config.php';
require_once __DIR__ . '/../includes/boutique_lib.php';
if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
header('Cache-Control: no-store, no-cache, must-revalidate');

$db = boutique_db();
$msg = ''; $ok = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $msg = '❌ Session expirée, rechargez la page.'; $ok = false; }
    else {
        $a = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($a === 'delivered') {
            $db->prepare("UPDATE orders SET statut='delivered' WHERE id=? AND statut='paid'")->execute([$id]); $msg = '✅ Commande marquée comme remise/livrée.';
        } elseif ($a === 'undo') {
            $db->prepare("UPDATE orders SET statut='paid' WHERE id=? AND statut='delivered'")->execute([$id]); $msg = '✅ Commande remise à « payée ».';
        } elseif ($a === 'sync') {
            // Vérifie chez Stripe les commandes restées "en attente" (client parti avant la page de succès)
            $n = 0; $lib = __DIR__ . '/../vendor/stripe/stripe-php/init.php';
            if (file_exists($lib)) {
                require_once $lib;
                \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
                foreach ($db->query("SELECT session_id FROM orders WHERE statut='pending'")->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                    try {
                        $s = \Stripe\Checkout\Session::retrieve($sid);
                        if ($s->payment_status === 'paid' && shop_apply_paid($db, $sid)) $n++;
                    } catch (\Throwable $e) { /* session inconnue ou expirée */ }
                }
            }
            $msg = $n ? "✅ $n commande(s) payée(s) retrouvée(s)." : 'Aucune nouvelle commande payée trouvée.';
        }
    }
}

$orders = $db->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$paid = array_filter($orders, fn($o) => $o['statut'] !== 'pending');
$revenu = array_sum(array_column($paid, 'amount'));
$aRemettre = count(array_filter($orders, fn($o) => $o['statut'] === 'paid'));
$csrf = csrf_token();
$st = ['pending' => ['En attente de paiement', 'gr'], 'paid' => ['Payée — à remettre', 'no2'], 'delivered' => ['✔ Remise / livrée', 'ok2']];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Commandes – Admin Coco Italia Beach</title>
  <link rel="stylesheet" href="_style.css">
</head>
<body>
<?php $admin_active = 'commandes'; include __DIR__ . '/_nav.php'; ?>
<div class="body">
  <?php if ($msg): ?><div class="msg <?= $ok && strpos($msg, '❌') === false ? 'ok' : 'err' ?>"><?= h($msg) ?></div><?php endif; ?>
  <div class="card">
    <h2>📦 Commandes boutique</h2>
    <p style="color:#7a5000;margin-bottom:1rem;font-size:.9rem">
      <strong><?= count($paid) ?></strong> commande(s) payée(s) · <strong><?= $aRemettre ?></strong> à remettre · revenu : <strong><?= eur((int)$revenu) ?></strong>
    </p>
    <form method="POST" style="margin-bottom:1rem">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="sync">
      <button class="btn o" type="submit">🔄 Vérifier les paiements en attente</button>
    </form>
    <div class="wrap">
    <table>
      <tr><th>N°</th><th>Date</th><th>Article</th><th>Qté</th><th>Total</th><th>Client</th><th>Retrait / adresse</th><th>Statut</th><th></th></tr>
      <?php foreach ($orders as $o): [$lab, $cls] = $st[$o['statut']] ?? [$o['statut'], 'gr']; ?>
      <tr>
        <td><strong>#<?= (int)$o['id'] ?></strong></td>
        <td><?= h($o['created_at']) ?></td>
        <td><?= h($o['product_nom']) ?><?= $o['taille'] ? '<br><small>Taille ' . h($o['taille']) . '</small>' : '' ?></td>
        <td><?= (int)$o['quantity'] ?></td>
        <td><?= eur((int)$o['amount']) ?></td>
        <td><?= h($o['prenom'] . ' ' . $o['nom']) ?><br><small><?= h($o['email']) ?><br><?= h($o['telephone']) ?></small></td>
        <td><small><?= trim((string)$o['adresse']) !== '' ? nl2br(h($o['adresse'])) : 'Retrait à l\'événement' ?></small></td>
        <td><span class="tag <?= $cls ?>"><?= h($lab) ?></span></td>
        <td>
          <?php if ($o['statut'] === 'paid'): ?>
            <form method="POST" style="margin:0"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="action" value="delivered"><button class="btn" type="submit">✔ Remise</button></form>
          <?php elseif ($o['statut'] === 'delivered'): ?>
            <form method="POST" style="margin:0"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="action" value="undo"><button class="btn o" type="submit">↺</button></form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?><tr><td colspan="9" style="text-align:center;padding:2rem;color:#7a5000">Aucune commande pour le moment.</td></tr><?php endif; ?>
    </table>
    </div>
  </div>
</div>
</body>
</html>
