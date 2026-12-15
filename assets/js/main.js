// =============================================
// COCO ITALIA BEACH — Main JS (corrigé)
// =============================================

document.addEventListener('DOMContentLoaded', function () {

  // ---- NAVBAR SCROLL ----
  const navbar = document.getElementById('navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 50);
    });
  }

  // ---- HAMBURGER MENU (une seule instance) ----
  const hamburger = document.getElementById('hamburger');
  const navLinks  = document.getElementById('nav-links');
  const overlay   = document.getElementById('nav-overlay');

  function openMenu()  {
    hamburger.classList.add('open');
    navLinks.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
    hamburger.setAttribute('aria-expanded', 'true');
  }
  function closeMenu() {
    hamburger.classList.remove('open');
    navLinks.classList.remove('open');
    overlay.classList.remove('open');
    document.body.style.overflow = '';
    hamburger.setAttribute('aria-expanded', 'false');
  }
  function toggleMenu() {
    navLinks.classList.contains('open') ? closeMenu() : openMenu();
  }

  if (hamburger) hamburger.addEventListener('click', toggleMenu);
  if (overlay)   overlay.addEventListener('click', closeMenu);

  // Fermer sur clic d'un lien
  if (navLinks) {
    navLinks.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', closeMenu);
    });
  }

  // Fermer avec Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeMenu();
  });

  // ---- ANIMATIONS SCROLL ----
  const animEls = document.querySelectorAll(
    '.info-card,.ticket-card,.dj-card,.lot-card,.concept-card,.info-box,.contact-info-item'
  );
  if ('IntersectionObserver' in window && animEls.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.style.opacity = '1';
          e.target.style.transform = 'translateY(0)';
          io.unobserve(e.target);
        }
      });
    }, { threshold: 0.1 });
    animEls.forEach((el, i) => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(24px)';
      el.style.transition = `opacity 0.5s ease ${i*0.07}s, transform 0.5s ease ${i*0.07}s`;
      io.observe(el);
    });
  }

  // ---- MODAL PAIEMENT ----
  window.openPaymentModal = function(type, price, label) {
    const modal = document.getElementById('payment-modal');
    if (!modal) return;
    document.getElementById('modal-ticket-type').textContent  = label;
    document.getElementById('modal-ticket-price').textContent = price + '€';
    document.getElementById('hidden-ticket-type').value       = type;
    document.getElementById('hidden-ticket-price').value      = price;
    document.getElementById('hidden-ticket-price-unit').value = price;
    document.getElementById('qty-value').textContent          = '1';
    document.getElementById('qty-hidden').value               = '1';
    document.getElementById('qty-total').textContent          = 'Total : ' + price + '€';
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  };

  window.closePaymentModal = function() {
    const modal = document.getElementById('payment-modal');
    if (modal) modal.classList.remove('open');
    document.body.style.overflow = '';
  };

  const payModal = document.getElementById('payment-modal');
  if (payModal) {
    payModal.addEventListener('click', e => { if (e.target === payModal) closePaymentModal(); });
  }

  // ---- QUANTITÉ ----
  window.changeQty = function(delta) {
    const display = document.getElementById('qty-value');
    const hidden  = document.getElementById('qty-hidden');
    const unit    = parseInt(document.getElementById('hidden-ticket-price-unit')?.value || 10);
    if (!display) return;
    let qty = Math.min(10, Math.max(1, parseInt(display.textContent) + delta));
    display.textContent = qty;
    if (hidden) hidden.value = qty;
    document.getElementById('hidden-ticket-price').value = unit * qty;
    document.getElementById('qty-total').textContent = 'Total : ' + (unit * qty) + '€';
  };

  // ---- FORMULAIRE PAIEMENT ----
  const payForm = document.getElementById('payment-form');
  if (payForm) {
    payForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const btn = document.getElementById('pay-btn');
      const err = document.getElementById('payment-errors');
      if (err) err.style.display = 'none';
      btn.disabled = true;
      btn.innerHTML = '<div class="spinner"></div>&nbsp;Redirection vers Stripe...';

      const data = new FormData(payForm);
      data.set('quantity', document.getElementById('qty-value').textContent);

      // Chemin relatif dynamique
      const base = document.querySelector('meta[name="base-url"]')?.content || '';
      fetch(base + 'payment/create_checkout.php', { method: 'POST', body: data })
        .then(r => r.json())
        .then(res => {
          if (res.url) { window.location.href = res.url; }
          else {
            if (err) { err.textContent = res.error || 'Erreur paiement.'; err.style.display = 'block'; }
            btn.disabled = false;
            btn.innerHTML = '<i class=ico-lock></i> Payer en toute sécurité';
          }
        })
        .catch(() => {
          if (err) { err.textContent = 'Erreur réseau. Réessayez.'; err.style.display = 'block'; }
          btn.disabled = false;
          btn.innerHTML = '<i class=ico-lock></i> Payer en toute sécurité';
        });
    });
  }

  // ---- FORMULAIRE CONTACT ----
  const contactForm = document.getElementById('contact-form');
  if (contactForm) {
    contactForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const btn  = contactForm.querySelector('.btn-submit');
      const ok   = document.getElementById('contact-success');
      const err  = document.getElementById('contact-error');
      btn.disabled = true;
      btn.innerHTML = '<div class="spinner"></div>&nbsp;Envoi en cours...';

      fetch('contact_send.php', { method: 'POST', body: new FormData(contactForm) })
        .then(r => r.json())
        .then(res => {
          if (res.success) { ok.classList.add('show'); err.classList.remove('show'); contactForm.reset(); }
          else { err.textContent = res.message||'Erreur.'; err.classList.add('show'); ok.classList.remove('show'); }
        })
        .catch(() => { err.textContent='Erreur réseau.'; err.classList.add('show'); })
        .finally(() => { btn.disabled=false; btn.innerHTML='<i class=ico-envelope></i> Envoyer le message'; });
    });
  }

  // ---- SMOOTH SCROLL ----
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
      const t = document.querySelector(this.getAttribute('href'));
      if (t) { e.preventDefault(); t.scrollIntoView({ behavior:'smooth', block:'start' }); }
    });
  });

});
