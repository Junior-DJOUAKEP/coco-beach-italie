<?php
require_once '../config.php';
require_once __DIR__ . '/../includes/boutique_lib.php';
$q = boutique_db()->prepare('SELECT * FROM products WHERE id=? AND actif=1');
$q->execute([(int)($_GET['id'] ?? 0)]);
$p = $q->fetch(PDO::FETCH_ASSOC);
if (!$p) { header('Location: catalogue.php'); exit; }
$current_page = 'catalogue';
$page_title   = $p['nom'];
$tailles = sizes_list($p['tailles']);
include '../includes/header.php';
?>
<style>
.art-wrap{max-width:1000px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:36px;align-items:start}
.art-img{width:100%;border-radius:20px;box-shadow:0 8px 32px rgba(61,31,10,.18);background:#f3e6d0}
.art-box{background:#fff;border-radius:20px;padding:28px;box-shadow:0 6px 24px rgba(61,31,10,.1)}
.art-box h1{font-family:'Bebas Neue',cursive;font-size:42px;letter-spacing:1px;color:var(--brown-dark);font-weight:400;line-height:1.1}
.art-price{font-size:28px;font-weight:800;color:var(--orange-dark);margin:6px 0 14px}
.art-box label{display:block;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--brown-dark);margin:12px 0 5px}
.art-box input,.art-box select,.art-box textarea{width:100%;padding:11px 13px;border:2px solid #eadbc0;border-radius:10px;font-family:inherit;font-size:15px;background:#fdf6e9;color:var(--text-dark)}
.art-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.art-btn{margin-top:18px;width:100%;background:var(--orange);color:#fff;font-weight:800;font-size:15px;letter-spacing:.08em;text-transform:uppercase;padding:15px;border:none;border-radius:50px;cursor:pointer}
.art-btn:hover{background:var(--orange-dark)}.art-btn:disabled{background:#aaa;cursor:wait}
.art-err{background:#fff5f5;border:2px solid #fc8181;color:#c53030;border-radius:10px;padding:10px 14px;font-size:14px;font-weight:700;margin-top:14px;display:none}
.sizes{display:flex;flex-wrap:wrap;gap:8px}
.sizes input{position:absolute;opacity:0;width:0}
.sizes span{display:inline-block;min-width:46px;text-align:center;padding:9px 14px;border:2px solid #eadbc0;border-radius:10px;font-weight:700;cursor:pointer;background:#fdf6e9}
.sizes input:checked+span{background:var(--orange);border-color:var(--orange);color:#fff}
@media(max-width:800px){.art-wrap{grid-template-columns:1fr}.art-2{grid-template-columns:1fr}}
</style>
<section class="section" style="background:var(--cream);padding:110px 5% 4rem">
  <p style="max-width:1000px;margin:0 auto 18px"><a href="catalogue.php" style="color:var(--orange-dark);font-weight:700;text-decoration:none">← Retour au catalogue</a></p>
  <div class="art-wrap">
    <?php if ($p['image']): ?><img class="art-img" src="../uploads/catalogue/<?= h($p['image']) ?>" alt="<?= h($p['nom']) ?>"><?php endif; ?>
    <div class="art-box">
      <h1><?= h($p['nom']) ?></h1>
      <div class="art-price" id="unit" data-price="<?= (int)$p['prix'] ?>"><?= eur((int)$p['prix']) ?></div>
      <?php if ($p['description']): ?><p style="color:var(--text-gray);line-height:1.7"><?= nl2br(h($p['description'])) ?></p><?php endif; ?>

      <?php if ($p['epuise']): ?>
        <div style="margin-top:20px;background:#fff3e0;color:#b45309;font-weight:800;padding:14px;border-radius:12px;text-align:center">⛔ Cet article est actuellement épuisé.</div>
      <?php else: ?>
      <form id="orderForm" autocomplete="on">
        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <?php if ($tailles): ?>
          <label>Taille *</label>
          <div class="sizes">
            <?php foreach ($tailles as $i => $t): ?>
              <label style="margin:0;text-transform:none"><input type="radio" name="taille" value="<?= h($t) ?>" <?= $i === 0 ? 'checked' : '' ?>><span><?= h($t) ?></span></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <label>Quantité</label>
        <select name="quantity" id="qty"><?php for ($i = 1; $i <= 10; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select>
        <div class="art-2">
          <div><label>Prénom *</label><input type="text" name="prenom" required maxlength="60" autocomplete="given-name"></div>
          <div><label>Nom *</label><input type="text" name="nom" required maxlength="60" autocomplete="family-name"></div>
        </div>
        <div class="art-2">
          <div><label>Email *</label><input type="email" name="email" required maxlength="120" autocomplete="email"></div>
          <div><label>Téléphone</label><input type="tel" name="telephone" maxlength="30" autocomplete="tel"></div>
        </div>
        <label>Adresse de livraison <small style="text-transform:none;font-weight:400">(laisser vide = retrait sur place à l'événement)</small></label>
        <textarea name="adresse" rows="2" maxlength="300"></textarea>
        <button class="art-btn" id="payBtn" type="submit">💳 Payer <span id="total"><?= eur((int)$p['prix']) ?></span></button>
        <div class="art-err" id="err"></div>
        <p style="text-align:center;font-size:12px;color:var(--text-gray);margin-top:12px">Paiement sécurisé par <strong>Stripe</strong> 🔒</p>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>
<script>
(function(){
  var f=document.getElementById('orderForm'); if(!f) return;
  var unit=parseInt(document.getElementById('unit').dataset.price,10);
  var qty=document.getElementById('qty'), total=document.getElementById('total');
  qty.addEventListener('change',function(){
    total.textContent=((unit*qty.value)/100).toLocaleString('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2})+' €';
  });
  f.addEventListener('submit',function(e){
    e.preventDefault();
    var b=document.getElementById('payBtn'), err=document.getElementById('err');
    err.style.display='none'; b.disabled=true;
    fetch('../payment/create_checkout_article.php',{method:'POST',body:new FormData(f)})
      .then(function(r){return r.json();})
      .then(function(d){ if(d.url){ location.href=d.url; } else { throw new Error(d.error||'Erreur'); } })
      .catch(function(x){ err.textContent=x.message||'Erreur de connexion.'; err.style.display='block'; b.disabled=false; });
  });
})();
</script>
<?php include '../includes/footer.php'; ?>
