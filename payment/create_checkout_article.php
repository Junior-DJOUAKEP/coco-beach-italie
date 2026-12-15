<?php
require_once '../config.php';
require_once __DIR__ . '/../includes/boutique_lib.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error' => 'Méthode non autorisée']); exit; }

$prenom = trim(mb_substr($_POST['prenom'] ?? '', 0, 60));
$nom    = trim(mb_substr($_POST['nom'] ?? '', 0, 60));
$email  = trim($_POST['email'] ?? '');
$tel    = trim(mb_substr($_POST['telephone'] ?? '', 0, 30));
$adr    = trim(mb_substr($_POST['adresse'] ?? '', 0, 300));
$qty    = max(1, min(10, (int)($_POST['quantity'] ?? 1)));
$taille = trim($_POST['taille'] ?? '');

if (!$prenom || !$nom || !$email) { echo json_encode(['error' => 'Veuillez remplir tous les champs obligatoires.']); exit; }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['error' => 'Email invalide.']); exit; }

// Le prix vient TOUJOURS de la base de données, jamais du navigateur
$db = boutique_db();
$q = $db->prepare('SELECT * FROM products WHERE id=? AND actif=1');
$q->execute([(int)($_POST['product_id'] ?? 0)]);
$p = $q->fetch(PDO::FETCH_ASSOC);
if (!$p)            { echo json_encode(['error' => 'Article introuvable.']); exit; }
if ($p['epuise'])   { echo json_encode(['error' => 'Cet article est épuisé.']); exit; }

$tailles = sizes_list($p['tailles']);
if ($tailles) {
    if (!in_array($taille, $tailles, true)) { echo json_encode(['error' => 'Veuillez choisir une taille.']); exit; }
} else { $taille = ''; }

$lib = __DIR__ . '/../vendor/stripe/stripe-php/init.php';
if (!file_exists($lib)) { echo json_encode(['error' => 'Paiement indisponible pour le moment.']); exit; }
require_once $lib;
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

$productData = [
    'name'        => $p['nom'] . ($taille ? " — Taille $taille" : ''),
    'description' => 'Article officiel Coco Italia Beach',
];
if (strpos(SITE_URL, 'https://') === 0 && $p['image']) {
    $productData['images'] = [SITE_URL . '/uploads/catalogue/' . $p['image']];
}

try {
    $session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'customer_email'       => $email,
        'line_items'           => [[
            'price_data' => ['currency' => 'eur', 'unit_amount' => (int)$p['prix'], 'product_data' => $productData],
            'quantity'   => $qty,
        ]],
        'mode'        => 'payment',
        'success_url' => SITE_URL . '/payment/success_article.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url'  => SITE_URL . '/pages/article.php?id=' . (int)$p['id'],
        'metadata'    => ['type' => 'article', 'product_id' => (int)$p['id'], 'taille' => $taille, 'quantity' => $qty],
        'locale'      => 'fr',
        'payment_intent_data' => ['description' => "Coco Italia Beach boutique — {$p['nom']} x$qty — $prenom $nom", 'receipt_email' => $email],
    ]);

    $db->prepare("INSERT INTO orders (session_id,product_id,product_nom,taille,quantity,amount,prenom,nom,email,telephone,adresse,statut,created_at)
                  VALUES (?,?,?,?,?,?,?,?,?,?,?,'pending',?)")
       ->execute([$session->id, (int)$p['id'], $p['nom'], $taille, $qty, (int)$p['prix'] * $qty, $prenom, $nom, $email, $tel, $adr, date('Y-m-d H:i:s')]);

    echo json_encode(['url' => $session->url]);
} catch (\Throwable $e) {
    @file_put_contents(__DIR__ . '/../logs/echecs.log', date('Y-m-d H:i:s') . ' | checkout article | ' . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
    echo json_encode(['error' => 'Le paiement n\'a pas pu démarrer. Réessayez dans un instant.']);
}
exit;
