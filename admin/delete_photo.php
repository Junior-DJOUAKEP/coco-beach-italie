<?php
require_once '../config.php';
require_once __DIR__ . '/galerie_lib.php';

$isRedirect = isset($_POST['redirect']);

function cib_finish(bool $ok, string $error, string $acte, string $okMsg): void {
    global $isRedirect;
    if (!$isRedirect) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($ok
            ? ['success' => true]
            : ['success' => false, 'error' => $error]);
        exit;
    }
    $back = $_POST['back'] ?? 'upload.php';
    if (!preg_match('/^(upload|manage|dashboard)\.php$/', $back)) $back = 'upload.php';
    if ($back === 'dashboard.php') {
        $url = 'dashboard.php?msg=' . urlencode($ok ? $okMsg : ('✕ ' . $error));
    } else {
        $url = $back . '?acte=' . urlencode($acte) . '&msg=' . urlencode($ok ? $okMsg : ('✕ ' . $error));
    }
    header('Location: ' . $url);
    exit;
}

if (empty($_SESSION['admin_logged_in'])) {
    if ($isRedirect) { header('Location: login.php'); exit; }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

$acte     = basename($_POST['acte'] ?? '');
$file     = basename($_POST['file'] ?? '');
$del_all  = isset($_POST['delete_all']);
$galerie  = __DIR__ . '/../uploads/galerie/';
$acte_dir = cib_safe_acte_dir($galerie, $acte);

if (!$acte_dir) {
    cib_finish(false, 'Dossier introuvable', $acte, '');
}

$allowed = ['jpg','jpeg','png','gif','webp'];

if ($del_all) {
    $deleted = 0;
    foreach (scandir($acte_dir) as $f) {
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed, true) && is_file($acte_dir . DIRECTORY_SEPARATOR . $f)) {
            if (@unlink($acte_dir . DIRECTORY_SEPARATOR . $f)) $deleted++;
        }
    }
    if (!$isRedirect) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'deleted' => $deleted]);
        exit;
    }
    cib_finish(true, '', $acte, '✓ ' . $deleted . ' photo(s) supprimée(s).');
}

if (!$file) {
    cib_finish(false, 'Fichier non spécifié', $acte, '');
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if (!in_array($ext, $allowed, true)) {
    cib_finish(false, 'Extension non autorisée', $acte, '');
}

$path = $acte_dir . DIRECTORY_SEPARATOR . $file;
if (!is_file($path)) {
    cib_finish(false, 'Fichier introuvable', $acte, '');
}

if (@unlink($path)) {
    cib_finish(true, '', $acte, '✓ Photo supprimée.');
}

cib_finish(false, 'Impossible de supprimer cette photo', $acte, '');
