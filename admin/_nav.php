<?php
// Barre de navigation commune de l'espace admin. $admin_active = galerie|tickets|catalogue|commandes
$admin_active = $admin_active ?? '';
$items = [
    'galerie'   => ['dashboard.php',  '🖼️ Galerie'],
    'catalogue' => ['catalogue.php',  '🛍️ Catalogue'],
    'commandes' => ['commandes.php',  '📦 Commandes'],
    'tickets'   => ['tickets.php',    '🎟️ Tickets'],
];
?>
<nav class="admin-nav">
  <h1>🌴 Admin – Coco Italia Beach</h1>
  <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
    <?php foreach ($items as $k => [$href, $label]): ?>
      <a href="<?= $href ?>"<?= $k === $admin_active ? ' style="background:rgba(255,255,255,0.15);color:#fff;"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
    <a href="../payment/scan.php">📷 Scanner</a>
    <a href="logout.php">🚪 Déconnexion</a>
  </div>
</nav>
