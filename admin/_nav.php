<?php
// Barre de navigation commune de l'espace admin. $admin_active = galerie|tickets|catalogue|commandes
$admin_active = $admin_active ?? '';
$items = [
    'galerie'   => ['dashboard.php',  '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg> Galerie'],
    'catalogue' => ['catalogue.php',  '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 01-8 0"/></svg> Catalogue'],
    'commandes' => ['commandes.php',  '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M21 16V8l-9-5-9 5v8l9 5z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/></svg> Commandes'],
    'tickets'   => ['tickets.php',    '<svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M3 9a2 2 0 010-0V6h18v3a2 2 0 000 6v3H3v-3a2 2 0 000-6z"/><path d="M13 6v12" stroke-dasharray="2 2"/></svg> Tickets'],
];
?>
<nav class="admin-nav">
  <h1><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/><path d="M9 12l2 2 4-4"/></svg> Admin – Coco Italia Beach</h1>
  <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
    <?php foreach ($items as $k => [$href, $label]): ?>
      <a href="<?= $href ?>"<?= $k === $admin_active ? ' style="background:rgba(255,255,255,0.15);color:#fff;"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
    <a href="../payment/scan.php"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg> Scanner</a>
    <a href="logout.php"><svg width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-.15em;flex:none"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg> Déconnexion</a>
  </div>
</nav>
