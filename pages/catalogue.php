<?php
require_once '../config.php';
require_once __DIR__ . '/../includes/boutique_lib.php';
$current_page = 'catalogue';
$page_title   = 'Catalogue – Articles officiels';
$products = boutique_db()->query('SELECT * FROM products WHERE actif=1 ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
include '../includes/header.php';
?>
<style>
.cat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:24px;max-width:1150px;margin:0 auto}
.cat-card{background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 6px 24px rgba(61,31,10,.12);text-decoration:none;color:inherit;display:flex;flex-direction:column;transition:transform .2s,box-shadow .2s;position:relative}
.cat-card:hover{transform:translateY(-4px);box-shadow:0 12px 32px rgba(244,124,32,.25)}
.cat-card img{width:100%;aspect-ratio:1/1;object-fit:cover;background:#f3e6d0}
.cat-body{padding:16px 18px 20px;display:flex;flex-direction:column;gap:6px}
.cat-body h3{font-family:'Bebas Neue',cursive;font-size:24px;letter-spacing:1px;color:var(--brown-dark);font-weight:400}
.cat-body p{font-size:13px;color:var(--text-gray);line-height:1.5}
.cat-price{font-weight:800;font-size:20px;color:var(--orange-dark)}
.cat-badge{position:absolute;top:12px;left:12px;background:#3D1F0A;color:#fff;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:5px 12px;border-radius:50px}
</style>
<section class="page-hero">
  <div class="page-hero-bg"></div><div class="page-hero-overlay"></div>
  <div class="page-hero-content">
    <h1>CATALOGUE</h1>
    <p>Les articles officiels Coco Italia Beach <i class=ico-shirt></i></p>
  </div>
</section>
<section class="section" style="background:var(--cream);padding:3rem 5% 4rem">
  <?php if (!$products): ?>
    <div style="text-align:center;max-width:500px;margin:2rem auto">
      <div style="font-size:5rem;margin-bottom:1rem">🛍️</div>
      <h3 style="font-family:'Bebas Neue',cursive;font-size:30px;color:var(--brown);letter-spacing:2px;margin-bottom:10px">BIENTÔT DISPONIBLE</h3>
      <p style="color:#7a5000;line-height:1.8">Nos articles officiels (t-shirts, polos, casquettes…) arrivent très bientôt. Revenez nous voir !</p>
    </div>
  <?php else: ?>
  <div class="cat-grid">
    <?php foreach ($products as $p): ?>
    <a class="cat-card" href="article.php?id=<?= (int)$p['id'] ?>">
      <?php if ($p['epuise']): ?><span class="cat-badge">Épuisé</span><?php endif; ?>
      <?php if ($p['image']): ?><img src="../uploads/catalogue/<?= h($p['image']) ?>" alt="<?= h($p['nom']) ?>" loading="lazy"><?php endif; ?>
      <div class="cat-body">
        <h3><?= h($p['nom']) ?></h3>
        <?php if ($p['description']): ?><p><?= h(mb_strimwidth($p['description'], 0, 90, '…')) ?></p><?php endif; ?>
        <div class="cat-price"><?= eur((int)$p['prix']) ?></div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php include '../includes/footer.php'; ?>
