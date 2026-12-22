<?php
require_once '../config.php';
require_once __DIR__ . '/../includes/boutique_lib.php';
require_once __DIR__ . '/../vendor/autoload.php';

$current_page = 'catalogue';
$page_title   = 'Commande confirmée';
$sid = (string)($_GET['session_id'] ?? '');
$order = null; $paid = false;

if (preg_match('/^cs_[A-Za-z0-9_]+$/', $sid)) {
    $db = boutique_db();
    $q = $db->prepare('SELECT * FROM orders WHERE session_id=?');
    $q->execute([$sid]);
    $order = $q->fetch(PDO::FETCH_ASSOC);
    if ($order) {
        try {
            \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
            $s = \Stripe\Checkout\Session::retrieve($sid);
            if ($s->payment_status === 'paid' && (int)$s->amount_total === (int)$order['amount']) {
                $paid = true;
                shop_apply_paid($db, $sid); // idempotent : mails envoyés une seule fois
            }
        } catch (\Throwable $e) {
            @file_put_contents(__DIR__ . '/../logs/echecs.log', date('Y-m-d H:i:s') . ' | success article | ' . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
        }
    }
}
include '../includes/header.php';
?>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--cream);padding:100px 24px 40px">
  <div style="max-width:560px;width:100%;text-align:center">
  <?php if ($order && $paid): ?>
    <div style="width:80px;height:80px;background:#D1FAE5;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:40px;margin:0 auto 24px">✅</div>
    <h1 style="font-family:'Bebas Neue',cursive;font-size:46px;color:var(--brown-dark);margin-bottom:8px">COMMANDE CONFIRMÉE !</h1>
    <p style="color:var(--text-gray);margin-bottom:28px">Merci <?= h($order['prenom']) ?> 🌴 Un email de confirmation vous a été envoyé (pensez aux spams).</p>
    <div style="background:#fff;border-radius:20px;padding:28px;box-shadow:0 4px 16px rgba(0,0,0,.08);text-align:left">
      <?php foreach ([
        ['Commande n°', '#' . (int)$order['id']],
        ['Article', h($order['product_nom'])],
        ['Taille', $order['taille'] ? h($order['taille']) : '—'],
        ['Quantité', (int)$order['quantity']],
        ['Total payé', eur((int)$order['amount'])],
        ['Remise', trim((string)$order['adresse']) !== '' ? 'Livraison' : 'Retrait sur place à l\'événement'],
      ] as $r): ?>
      <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(0,0,0,.06);font-size:14px">
        <span style="color:var(--text-gray)"><?= $r[0] ?></span><strong style="color:var(--brown-dark)"><?= $r[1] ?></strong>
      </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div style="font-size:60px;margin-bottom:16px">⏳</div>
    <h1 style="font-family:'Bebas Neue',cursive;font-size:40px;color:var(--brown-dark);margin-bottom:10px">PAIEMENT EN COURS DE VÉRIFICATION</h1>
    <p style="color:var(--text-gray)">Nous n'avons pas encore pu confirmer votre paiement. Si vous avez bien payé, vous recevrez un email sous peu ; sinon, contactez-nous.</p>
  <?php endif; ?>
    <p style="margin-top:28px"><a href="../pages/catalogue.php" style="background:var(--orange);color:#fff;font-weight:800;padding:13px 28px;border-radius:50px;text-decoration:none">← Retour au catalogue</a></p>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
