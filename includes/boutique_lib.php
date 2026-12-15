<?php
/**
 * Boutique / Catalogue — fonctions partagées (SQLite : logs/boutique.db)
 */
require_once __DIR__ . '/../config.php';

const CATALOGUE_UPLOAD_DIR = __DIR__ . '/../uploads/catalogue/';

function boutique_db(): PDO
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $db = new PDO('sqlite:' . $dir . '/boutique.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        description TEXT,
        prix INTEGER NOT NULL,
        tailles TEXT DEFAULT '',
        image TEXT DEFAULT '',
        actif INTEGER DEFAULT 1,
        epuise INTEGER DEFAULT 0,
        created_at TEXT NOT NULL
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        session_id TEXT UNIQUE NOT NULL,
        product_id INTEGER,
        product_nom TEXT,
        taille TEXT DEFAULT '',
        quantity INTEGER,
        amount INTEGER,
        prenom TEXT, nom TEXT, email TEXT, telephone TEXT, adresse TEXT,
        statut TEXT DEFAULT 'pending',
        created_at TEXT NOT NULL,
        paid_at TEXT
    )");
    return $db;
}

function eur(int $cents): string { return number_format($cents / 100, 2, ',', ' ') . ' €'; }
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_ok(): bool
{
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
}

/** "25" / "25,50" / "25.5" → centimes (ou null si invalide) */
function parse_price(string $s): ?int
{
    $s = str_replace([' ', '€', ','], ['', '', '.'], trim($s));
    if (!is_numeric($s)) return null;
    $c = (int)round(((float)$s) * 100);
    return ($c >= 50 && $c <= 1000000) ? $c : null; // min 0,50 € (limite Stripe)
}

function clean_sizes(string $s): string
{
    $out = [];
    foreach (explode(',', $s) as $t) {
        $t = trim(mb_substr(strip_tags($t), 0, 12));
        if ($t !== '' && !in_array($t, $out, true)) $out[] = $t;
        if (count($out) >= 12) break;
    }
    return implode(',', $out);
}
function sizes_list(?string $s): array { return $s === null || $s === '' ? [] : explode(',', $s); }

/**
 * Enregistre une photo d'article (jpg/png/webp, 6 Mo max), redimensionnée à 1200px.
 * Retourne [true, nomFichier] ou [false, messageErreur].
 */
function save_article_image(array $f): array
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [true, ''];
    if ($f['error'] !== UPLOAD_ERR_OK) return [false, "Échec de l'envoi de la photo (fichier trop lourd ?)."];
    if ($f['size'] > 6 * 1024 * 1024) return [false, 'Photo trop lourde (6 Mo maximum).'];
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) return [false, 'Format non accepté : utilisez JPG, PNG ou WEBP.'];
    $ext = $types[$info[2]];
    if (!is_dir(CATALOGUE_UPLOAD_DIR) && !mkdir(CATALOGUE_UPLOAD_DIR, 0755, true)) return [false, "Impossible de créer le dossier uploads/catalogue."];
    if (!is_writable(CATALOGUE_UPLOAD_DIR)) return [false, 'Le dossier uploads/catalogue n\'est pas modifiable (droits 755 requis).'];
    $name = 'art_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = CATALOGUE_UPLOAD_DIR . $name;

    // Redimensionnement + ré-encodage (allège la page et neutralise tout contenu caché)
    $create = ['jpg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'webp' => 'imagecreatefromwebp'][$ext];
    // Garde-fou mémoire : on ne décode l'image que si le serveur a assez de mémoire (évite un plantage PHP)
    @ini_set('memory_limit', '256M');
    $lim = ini_get('memory_limit');
    $limB = (int)$lim;
    if (preg_match('/([KMG])$/i', (string)$lim, $um)) { $limB *= ['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper($um[1])]; }
    $need = (int)$info[0] * (int)$info[1] * 5;
    $memOk = ($limB <= 0) || ($need + memory_get_usage() + 8 * 1048576 < $limB);
    if ($memOk && function_exists($create) && function_exists('imagecreatetruecolor')) {
        $src = @$create($f['tmp_name']);
        if ($src) {
            $w = imagesx($src); $hgt = imagesy($src); $max = 1200;
            if (max($w, $hgt) > $max) {
                $r = $max / max($w, $hgt);
                $nw = (int)round($w * $r); $nh = (int)round($hgt * $r);
                $dst = imagecreatetruecolor($nw, $nh);
                if ($ext !== 'jpg') { imagealphablending($dst, false); imagesavealpha($dst, true); }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hgt);
                imagedestroy($src); $src = $dst;
            }
            $ok = $ext === 'jpg' ? imagejpeg($src, $dest, 85) : ($ext === 'png' ? imagepng($src, $dest, 6) : imagewebp($src, $dest, 85));
            imagedestroy($src);
            if ($ok) return [true, $name];
        }
    }
    if (move_uploaded_file($f['tmp_name'], $dest)) return [true, $name];
    return [false, "Impossible d'enregistrer la photo."];
}

function delete_article_image(?string $name): void
{
    if ($name && preg_match('/^art_[a-f0-9]{16}\.(jpg|png|webp)$/', $name)) @unlink(CATALOGUE_UPLOAD_DIR . $name);
}

function shop_mail(string $to, string $toName, string $subject, string $body): bool
{
    try {
        require_once __DIR__ . '/../vendor/autoload.php';
        $m = new \PHPMailer\PHPMailer\PHPMailer(true);
        $m->isSMTP();
        $m->Host = MAIL_HOST; $m->SMTPAuth = true;
        $m->Username = MAIL_USERNAME; $m->Password = MAIL_PASSWORD;
        $m->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $m->Port = MAIL_PORT; $m->CharSet = 'UTF-8';
        $m->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $m->addAddress($to, $toName);
        if (ADMIN_EMAIL) $m->addReplyTo(ADMIN_EMAIL);
        $m->Subject = $subject; $m->Body = $body;
        $m->send();
        return true;
    } catch (\Throwable $e) {
        @file_put_contents(__DIR__ . '/../logs/echecs.log', date('Y-m-d H:i:s') . ' | mail boutique | ' . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
        return false;
    }
}

/**
 * Marque une commande comme payée (une seule fois) et envoie les emails.
 * Retourne true si la commande vient de passer à "payée".
 */
function shop_apply_paid(PDO $db, string $session_id): bool
{
    $st = $db->prepare("UPDATE orders SET statut='paid', paid_at=? WHERE session_id=? AND statut='pending'");
    $st->execute([date('Y-m-d H:i:s'), $session_id]);
    if ($st->rowCount() !== 1) return false;

    $q = $db->prepare("SELECT * FROM orders WHERE session_id=?");
    $q->execute([$session_id]);
    $o = $q->fetch(PDO::FETCH_ASSOC);
    if (!$o) return true;

    $ligne = $o['product_nom'] . ($o['taille'] ? ' (taille ' . $o['taille'] . ')' : '') . ' x' . $o['quantity'];
    $retrait = trim((string)$o['adresse']) !== '' ? "Livraison : " . $o['adresse'] : "Retrait sur place lors de l'événement (25 juillet 2026, Parma)";
    shop_mail($o['email'], $o['prenom'] . ' ' . $o['nom'], 'Votre commande Coco Italia Beach #' . $o['id'],
        "Bonjour {$o['prenom']} {$o['nom']},\n\nMerci pour votre commande, le paiement est confirme !\n\n"
        . "Commande n° {$o['id']}\nArticle  : $ligne\nTotal    : " . eur((int)$o['amount']) . "\n$retrait\n\n"
        . "Nous vous recontacterons si besoin.\n\nL'equipe Coco Italia Beach");
    if (ADMIN_EMAIL) {
        shop_mail(ADMIN_EMAIL, 'Admin', 'Nouvelle commande boutique #' . $o['id'],
            "Nouvelle commande payee\n\nN° {$o['id']}\nArticle : $ligne\nTotal : " . eur((int)$o['amount'])
            . "\nClient : {$o['prenom']} {$o['nom']}\nEmail : {$o['email']}\nTel : {$o['telephone']}\n$retrait\n");
    }
    return true;
}
