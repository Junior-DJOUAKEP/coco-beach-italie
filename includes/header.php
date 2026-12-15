<?php
$_root_dir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$_cur_file = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$_cur_dir  = dirname($_cur_file);
$_depth    = ($_cur_dir !== $_root_dir) ? 1 : 0;
$R         = str_repeat('../', $_depth);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title).' — ' : '' ?>Coco Italia Beach · Parma 2026</title>
    <meta name="description" content="Grand événement Coco Italia Beach le 25 juillet 2026 à Parma. Music, Karaoké, Braises, Chicha.">
    
    <link rel="icon" type="image/x-icon"    href="<?= $R ?>favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= $R ?>favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= $R ?>favicon-16x16.png">
    <link rel="manifest" href="<?= $R ?>site.webmanifest">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;500;600;700;800&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
    <meta name="base-url" content="<?= $R ?>">
    <link rel="stylesheet" href="<?= $R ?>assets/css/main.css?v=20261215">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<nav class="navbar" id="navbar">
  <div class="nav-container">

    <!-- LOGO -->
    <a href="<?= $R ?>index.php" class="nav-logo">
      <img src="<?= $R ?>assets/img/beach-logo.jpeg"
           alt="Coco Italia Beach"
           class="logo-img">
    </a>

    <!-- HAMBURGER — mobile uniquement -->
    <button class="hamburger" id="hamburger" aria-label="Ouvrir le menu">
      <span></span><span></span><span></span>
    </button>

    <!-- LIENS NAV -->
    <ul class="nav-links" id="nav-links">
      <li><a href="<?= $R ?>index.php"             class="<?= ($current_page??'')==='home'        ?'active':'' ?>">Accueil</a></li>
      <li><a href="<?= $R ?>pages/apropos.php"     class="<?= ($current_page??'')==='apropos'     ?'active':'' ?>">À Propos</a></li>
      <li><a href="<?= $R ?>pages/billetterie.php" class="<?= ($current_page??'')==='billetterie' ?'active':'' ?>">Billetterie</a></li>
      <li><a href="<?= $R ?>pages/infos.php"       class="<?= ($current_page??'')==='infos'       ?'active':'' ?>">Infos Pratiques</a></li>
      <li><a href="<?= $R ?>pages/contact.php"     class="<?= ($current_page??'')==='contact'     ?'active':'' ?>">Contact</a></li>
      <li><a href="<?= $R ?>pages/galerie.php"     class="<?= ($current_page??'')==='galerie'     ?'active':'' ?>">Galerie</a></li>
      <li><a href="<?= $R ?>pages/catalogue.php"   class="<?= ($current_page??'')==='catalogue'   ?'active':'' ?>">Catalogue</a></li>
      <!-- Bouton visible UNIQUEMENT dans le menu mobile -->
      <li class="nav-mobile-only">
        <a href="<?= $R ?>pages/billetterie.php" class="btn-mobile-ticket"><i class=ico-ticket></i> Acheter un billet</a>
      </li>
    </ul>

    <!-- BOUTON desktop — 1 SEUL -->
    <a href="<?= $R ?>pages/billetterie.php" class="btn-nav-ticket">
      <i class=ico-ticket></i> Acheter un billet
    </a>

  </div>
</nav>

<!-- Overlay sombre derrière le menu mobile -->
<div class="nav-overlay" id="nav-overlay"></div>
