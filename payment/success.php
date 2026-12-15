<?php
require_once '../config.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/lib/process_ticket.php';

$current_page = '';
$page_title   = 'Paiement réussi';
$order      = $_SESSION['pending_order'] ?? null;
$session_id = $_GET['session_id'] ?? null;
$ticket_code = null;
$process_error = null;

if ($session_id) {
    try {
        \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
        $stripe_session = \Stripe\Checkout\Session::retrieve($session_id);

        if ($stripe_session->payment_status === 'paid') {
            $metadata = $stripe_session->metadata;

            $ticket_data = [
                'session_id'  => $session_id,
                'prenom'      => $metadata->prenom      ?? ($order['prenom']      ?? ''),
                'nom'         => $metadata->nom          ?? ($order['nom']          ?? ''),
                'email'       => $stripe_session->customer_email ?? ($order['email'] ?? ''),
                'telephone'   => $metadata->telephone   ?? ($order['telephone']   ?? ''),
                'ticket_type' => $metadata->ticket_type ?? ($order['ticket_type'] ?? 'journee'),
                'quantity'    => (int)($metadata->quantity ?? ($order['quantity'] ?? 1)),
                'amount'      => $stripe_session->amount_total,
            ];

            // Enrich $order pour l'affichage
            $order = array_merge($order ?? [], $ticket_data);

            $ticket_code = process_confirmed_payment($ticket_data);
        }
    } catch (\Exception $e) {
        $process_error = $e->getMessage();
    }
}

unset($_SESSION['pending_order']);
include '../includes/header.php';
?>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--cream);padding:100px 24px 40px">
  <div style="max-width:560px;width:100%;text-align:center">
    <div style="width:80px;height:80px;background:#D1FAE5;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:40px;margin:0 auto 24px;box-shadow:0 8px 24px rgba(34,197,94,0.3)">✅</div>
    <h1 style="font-family:'Bebas Neue',cursive;font-size:48px;color:var(--brown-dark);margin-bottom:8px">PAIEMENT RÉUSSI !</h1>
    <p style="font-size:18px;color:var(--text-gray);margin-bottom:32px">Merci pour votre réservation <i class=ico-beach></i></p>

    <?php if ($order): ?>
    <div style="background:#fff;border-radius:20px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,0.08);margin-bottom:32px;text-align:left">
      <h3 style="font-family:'Bebas Neue',cursive;font-size:24px;color:var(--brown-dark);margin-bottom:20px;text-align:center"><i class=ico-clipboard></i> RÉCAPITULATIF</h3>
      <?php
      $rows = [
        ['Nom',          htmlspecialchars(($order['prenom']??'').' '.($order['nom']??''))],
        ['Email',        htmlspecialchars($order['email']??'')],
        ['Billet', (function() use ($order) { $t = $order['ticket_type'] ?? ''; if ($t === 'full') return 'Entrée Toute la Journée'; if ($t === 'vip') return 'Accès Soirée'; return 'Entrée Journée'; })()],
        ['Quantité',     ($order['quantity']??1).' billet(s)'],
        ['Total payé',   (($order['amount']??0)/100).'€'],
        ['Événement',    '25 juillet 2026 — Parma'],
      ];
      foreach($rows as $row): ?>
      <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(0,0,0,0.06);font-size:14px">
        <span style="color:var(--text-gray)"><?= $row[0] ?></span>
        <strong style="color:var(--brown-dark)"><?= $row[1] ?></strong>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($ticket_code): ?>
    <div style="background:linear-gradient(135deg,var(--brown-dark),var(--brown));border-radius:20px;padding:28px;margin-bottom:24px">
      <div style="font-size:32px;margin-bottom:12px"><i class=ico-ticket></i></div>
      <h3 style="font-family:'Bebas Neue',cursive;font-size:24px;color:#fff;margin-bottom:12px">VOTRE CODE D'ENTRÉE</h3>
      <div style="background:rgba(255,255,255,0.15);border-radius:12px;padding:16px;font-size:28px;font-weight:900;letter-spacing:6px;color:#fff;font-family:monospace;margin-bottom:12px"><?= htmlspecialchars($ticket_code) ?></div>
      <p style="color:rgba(255,255,255,0.7);font-size:13px">Votre billet PDF a également été envoyé par email.<br>
      <strong style="color:var(--orange-light)">Pensez à vérifier vos spams.</strong></p>
    </div>
    <?php else: ?>
    <div style="background:linear-gradient(135deg,var(--brown-dark),var(--brown));border-radius:20px;padding:28px;margin-bottom:24px">
      <div style="font-size:32px;margin-bottom:12px"><i class=ico-envelope></i></div>
      <h3 style="font-family:'Bebas Neue',cursive;font-size:24px;color:#fff;margin-bottom:8px">VOTRE BILLET PAR EMAIL</h3>
      <p style="color:rgba(255,255,255,0.7);font-size:14px;line-height:1.7">
        Votre billet PDF sera envoyé par email sous peu.<br>
        <strong style="color:var(--orange-light)">Pensez à vérifier vos spams.</strong>
      </p>
    </div>
    <?php endif; ?>

    <div style="background:#FFF9F0;border:2px solid rgba(244,124,32,0.2);border-radius:16px;padding:20px;margin-bottom:32px">
      <div style="font-size:24px;margin-bottom:8px"><i class=ico-location></i></div>
      <strong style="color:var(--brown-dark)">Strada Traversetolo 349A, Parma</strong><br>
      <span style="font-size:13px;color:var(--text-gray)">Samedi 25 juillet 2026 · Ouverture 10h00</span>
    </div>

    <div style="display:flex;gap:16px;flex-wrap:wrap;justify-content:center">
      <a href="<?= $R ?>index.php" class="btn btn-outline">← Retour à l'accueil</a>
      <a href="<?= $R ?>pages/infos.php" class="btn btn-primary"><i class=ico-clipboard></i> Infos pratiques</a>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
