<?php
// Détection automatique du chemin de base — marche en local ET en prod
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$root_dir = str_replace('\\', '/', realpath(__DIR__));
$doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? __DIR__));
$rel      = ltrim(str_replace($doc_root, '', $root_dir), '/');
define('SITE_URL', rtrim($protocol . '://' . $host . ($rel ? '/' . $rel : ''), '/'));

// Profondeur relative (pour CSS/JS depuis sous-dossiers)
$current = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$depth   = substr_count(str_replace($root_dir, '', $current), '/') - 1;
define('ROOT_REL', str_repeat('../', max(0, $depth)));

// Chargement des variables d'environnement depuis .env
$env_file = __DIR__ . '/.env';
if (file_exists($env_file)) {
    foreach (file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val);
    }
}

define('STRIPE_PUBLIC_KEY',     $_ENV['STRIPE_PUBLIC_KEY']     ?? '');
define('STRIPE_SECRET_KEY',     $_ENV['STRIPE_SECRET_KEY']     ?? '');
define('STRIPE_WEBHOOK_SECRET', $_ENV['STRIPE_WEBHOOK_SECRET'] ?? '');

define('ADMIN_EMAIL',    $_ENV['ADMIN_EMAIL']    ?? '');
define('TICKET_SECRET',  $_ENV['TICKET_SECRET']  ?? '');   // obligatoire : chaîne aléatoire longue
define('SCAN_PASSWORD',  $_ENV['SCAN_PASSWORD']  ?? '');   // vide = accès scan désactivé
define('ADMIN_PASSWORD', $_ENV['ADMIN_PASSWORD'] ?? '');   // vide = espace admin désactivé

define('MAIL_HOST',      $_ENV['MAIL_HOST']      ?? '');
define('MAIL_PORT',      (int)($_ENV['MAIL_PORT'] ?? 465));
define('MAIL_USERNAME',  $_ENV['MAIL_USERNAME']  ?? '');
define('MAIL_PASSWORD',  $_ENV['MAIL_PASSWORD']  ?? '');
define('MAIL_FROM',      $_ENV['MAIL_FROM']      ?? '');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'Coco Italia Beach');
define('PRICE_JOURNEE',  1000);
define('PRICE_FULL_DAY', 2000);
define('PRICE_SOIREE', 1500);

if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Europe/Paris');
