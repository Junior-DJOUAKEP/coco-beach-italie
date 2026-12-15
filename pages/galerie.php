<?php
require_once '../config.php';
header('Cache-Control: no-store, no-cache, must-revalidate');
$current_page = 'galerie';
$page_title   = 'Galerie – Souvenirs des éditions passées';

// Lire les actes depuis le dossier uploads/galerie/
$galerie_path = __DIR__ . '/../uploads/galerie/';
$actes = [];

if (is_dir($galerie_path)) {
    $dirs = scandir($galerie_path);
    foreach ($dirs as $dir) {
        if ($dir === '.' || $dir === '..') continue;
        $full_path = $galerie_path . $dir;
        if (!is_dir($full_path)) continue;

        // Lire les infos de l'acte depuis acte_info.json si existe
        $info_file = $full_path . '/acte_info.json';
        $info = ['titre' => $dir, 'date' => '', 'description' => ''];
        if (file_exists($info_file)) {
            $info = json_decode(file_get_contents($info_file), true) ?? $info;
        }

        // Lister les images
        $images = [];
        $allowed = ['jpg','jpeg','png','gif','webp'];
        foreach (scandir($full_path) as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $images[] = $file;
            }
        }

        if (!empty($images)) {
            $actes[$dir] = ['info' => $info, 'images' => $images];
        }
    }
    // Trier par nom de dossier (acte_01, acte_02...)
    ksort($actes);
    $actes = array_reverse($actes); // Plus récent en premier
}

include '../includes/header.php';
?>

<section class="page-hero">
  <div class="page-hero-bg"></div>
  <div class="page-hero-overlay"></div>
  <div class="page-hero-content">
    <h1>GALERIE</h1>
    <p>Revivez les meilleurs moments de chaque édition <i class=ico-camera></i></p>
  </div>
</section>

<!-- INTRO -->
<section class="section" style="background:var(--cream);padding-bottom:1rem;">
  <div class="container" style="text-align:center;">
    <div style="display:inline-flex;align-items:center;gap:10px;background:var(--orange);color:white;font-weight:800;font-size:0.82rem;letter-spacing:0.1em;text-transform:uppercase;padding:8px 20px;border-radius:50px;margin-bottom:1.2rem;">
      <i class=ico-camera></i> Souvenirs
    </div>
    <h2 style="font-family:var(--font-title,sans-serif);font-size:2.2rem;color:var(--brown);letter-spacing:2px;margin-bottom:0.5rem;">NOS ÉDITIONS</h2>
    <p style="color:#7a5000;font-size:0.95rem;max-width:600px;margin:0 auto;">
      Retrouvez ici les photos de toutes les éditions de Coco Italia Beach — de l'Acte I jusqu'à aujourd'hui.
    </p>
  </div>
</section>

<?php if (empty($actes)): ?>
<!-- Aucun acte encore -->
<section class="section" style="background:var(--cream);text-align:center;padding:5rem 5%;">
  <div style="max-width:500px;margin:0 auto;">
    <div style="font-size:5rem;margin-bottom:1.5rem;"><i class=ico-camera></i></div>
    <h3 style="font-family:var(--font-title,sans-serif);font-size:1.8rem;color:var(--brown);letter-spacing:2px;margin-bottom:1rem;">BIENTÔT DISPONIBLE</h3>
    <p style="color:#7a5000;line-height:1.8;">
      Les photos de nos éditions passées seront disponibles ici très prochainement.<br>
      Revenez après l'événement du <strong>25 Juillet 2026</strong> !
    </p>
    <div style="margin-top:2rem;">
      <a href="billetterie.php" style="display:inline-flex;align-items:center;gap:8px;background:var(--orange);color:white;font-weight:900;font-size:0.9rem;padding:13px 28px;border-radius:50px;text-decoration:none;">
        <i class=ico-ticket></i> Réserver ma place
      </a>
    </div>
  </div>
</section>

<?php else: ?>

<!-- NAVIGATION PAR ACTE -->
<section class="section" style="background:white;padding:1.5rem 5%;">
  <div class="container">
    <div style="display:flex;gap:0.8rem;flex-wrap:wrap;justify-content:center;">
      <?php foreach ($actes as $slug => $acte): ?>
      <a href="#<?php echo htmlspecialchars($slug); ?>"
         style="display:inline-flex;align-items:center;gap:6px;background:var(--sand);border:2px solid #e8d5b8;color:var(--brown);font-weight:800;font-size:0.82rem;padding:8px 18px;border-radius:50px;text-decoration:none;transition:all 0.2s;"
         onmouseover="this.style.borderColor='var(--orange)';this.style.color='var(--orange)'"
         onmouseout="this.style.borderColor='#e8d5b8';this.style.color='var(--brown)'">
        <i class=ico-beach></i> <?php echo htmlspecialchars($acte['info']['titre']); ?>
        <span style="background:var(--orange);color:white;font-size:0.7rem;padding:2px 8px;border-radius:50px;">
          <?php echo count($acte['images']); ?> photos
        </span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ACTES -->
<?php foreach ($actes as $slug => $acte): ?>
<section id="<?php echo htmlspecialchars($slug); ?>" class="section" style="background:<?php echo (array_key_first($actes) === $slug) ? 'var(--sand)' : 'white'; ?>;padding:3rem 5%;">
  <div class="container">

    <!-- Header de l'acte -->
    <div style="margin-bottom:2rem;">
      <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
        <h2 style="font-family:var(--font-title,sans-serif);font-size:2.5rem;color:var(--brown);letter-spacing:3px;margin:0;">
          <?php echo htmlspecialchars($acte['info']['titre']); ?>
        </h2>
        <?php if ($acte['info']['date']): ?>
        <span style="background:var(--orange);color:white;font-weight:800;font-size:0.78rem;letter-spacing:0.08em;padding:5px 14px;border-radius:50px;">
          <i class=ico-calendar></i> <?php echo htmlspecialchars($acte['info']['date']); ?>
        </span>
        <?php endif; ?>
        <span style="background:var(--sand);border:2px solid #e8d5b8;color:var(--brown);font-weight:700;font-size:0.78rem;padding:5px 14px;border-radius:50px;">
          <?php echo count($acte['images']); ?> photos
        </span>
      </div>
      <?php if ($acte['info']['description']): ?>
      <p style="color:#7a5000;font-size:0.92rem;margin-top:0.8rem;line-height:1.7;">
        <?php echo htmlspecialchars($acte['info']['description']); ?>
      </p>
      <?php endif; ?>
      <div style="width:60px;height:4px;background:var(--orange);border-radius:2px;margin-top:1rem;"></div>
    </div>

    <!-- Grille photos -->
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;">
      <?php foreach ($acte['images'] as $img): ?>
      <?php
        $img_url = ROOT_REL . 'uploads/galerie/' . urlencode($slug) . '/' . urlencode($img);
      ?>
      <div class="galerie-item"
           onclick="openLightbox('<?php echo htmlspecialchars(addslashes($img_url)); ?>', '<?php echo htmlspecialchars(addslashes($acte['info']['titre'])); ?>')"
           style="aspect-ratio:1;border-radius:12px;overflow:hidden;cursor:pointer;position:relative;background:#f0e4d0;box-shadow:0 4px 16px rgba(61,26,0,0.1);transition:transform 0.2s,box-shadow 0.2s;"
           onmouseover="this.style.transform='scale(1.03)';this.style.boxShadow='0 8px 28px rgba(61,26,0,0.2)'"
           onmouseout="this.style.transform='scale(1)';this.style.boxShadow='0 4px 16px rgba(61,26,0,0.1)'">
        <img src="<?php echo $img_url; ?>"
             alt="<?php echo htmlspecialchars($acte['info']['titre']); ?>"
             style="width:100%;height:100%;object-fit:cover;display:block;"
             loading="lazy">
        <div style="position:absolute;inset:0;background:rgba(0,0,0,0);transition:background 0.2s;display:flex;align-items:center;justify-content:center;"
             onmouseover="this.style.background='rgba(240,123,29,0.3)'"
             onmouseout="this.style.background='rgba(0,0,0,0)'">
          <span style="font-size:2rem;opacity:0;transition:opacity 0.2s;" class="zoom-icon"><i class=ico-search></i></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>
<?php endforeach; ?>
<?php endif; ?>

<!-- LIGHTBOX -->
<div id="lightbox" onclick="closeLightbox()"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.92);z-index:9999;align-items:center;justify-content:center;padding:20px;">
  <button onclick="closeLightbox()" style="position:absolute;top:20px;right:24px;background:rgba(255,255,255,0.15);border:none;color:white;font-size:2rem;width:48px;height:48px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;z-index:10000;">✕</button>
  <div style="max-width:90vw;max-height:90vh;text-align:center;" onclick="event.stopPropagation()">
    <img id="lightbox-img" src="" alt="" style="max-width:100%;max-height:80vh;border-radius:12px;box-shadow:0 8px 48px rgba(0,0,0,0.5);">
    <div id="lightbox-caption" style="color:rgba(255,255,255,0.8);margin-top:12px;font-size:0.9rem;font-weight:600;letter-spacing:2px;text-transform:uppercase;"></div>
  </div>
</div>

<!-- <div class="cta-strip">
  <h2>Rejoignez l'aventure !</h2>
  <p><i class=ico-beach></i> Coco Italia Beach · 25 Juillet 2026 · Parma <i class=ico-beach></i></p>
  <a href="billetterie.php" class="btn-cta"><i class=ico-ticket></i> Réserver ma place</a>
</div> -->

<div class="cta-banner">
  <h2>Rejoignez l'aventure !</h2>
  <p><i class=ico-beach></i> Coco Italia Beach · 25 Juillet 2026 · Parma <i class=ico-beach></i></p>
  <a href="billetterie.php" class="btn btn-white"><i class=ico-ticket></i> Réserver ma place</a>
</div>

<script>
function openLightbox(src, caption) {
  document.getElementById('lightbox-img').src = src;
  document.getElementById('lightbox-caption').textContent = caption;
  const lb = document.getElementById('lightbox');
  lb.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closeLightbox() {
  document.getElementById('lightbox').style.display = 'none';
  document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });
</script>

<?php include '../includes/footer.php'; ?>
