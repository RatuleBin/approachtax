/* Approach Tax theme: mobile menu, header dropdown panels, FAQ accordion. No dependencies. */
(function () {
  'use strict';

  var header = document.querySelector('.ap-header');

  /* ---------- Mobile menu ---------- */
  var menuBtn = document.querySelector('[data-ap-menu]');
  var mobileNav = document.getElementById('ap-mobile-nav');
  function setMenu(open) {
    if (!menuBtn || !mobileNav) return;
    mobileNav.classList.toggle('hidden', !open);
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    var o = menuBtn.querySelector('[data-ap-menu-open]');
    var c = menuBtn.querySelector('[data-ap-menu-close]');
    if (o) o.classList.toggle('hidden', open);
    if (c) c.classList.toggle('hidden', !open);
  }
  if (menuBtn && mobileNav) {
    menuBtn.addEventListener('click', function () {
      setMenu(mobileNav.classList.contains('hidden'));
    });
    mobileNav.addEventListener('click', function (e) {
      if (e.target.closest('a')) setMenu(false);
    });
  }

  /* ---------- Dropdown panels (account / cart) ---------- */
  var overlay = document.querySelector('[data-ap-overlay]');
  var panels = document.querySelectorAll('[data-ap-panel-body]');
  var triggers = document.querySelectorAll('[data-ap-panel]');
  var current = null;

  function closePanels() {
    current = null;
    panels.forEach(function (p) { p.classList.add('hidden'); });
    if (overlay) overlay.classList.add('hidden');
    triggers.forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
  }
  function openPanel(name) {
    closePanels();
    current = name;
    panels.forEach(function (p) {
      if (p.getAttribute('data-ap-panel-body') === name) p.classList.remove('hidden');
    });
    if (overlay) overlay.classList.remove('hidden');
    triggers.forEach(function (t) {
      if (t.getAttribute('data-ap-panel') === name) t.setAttribute('aria-expanded', 'true');
    });
  }
  triggers.forEach(function (t) {
    t.addEventListener('click', function () {
      var name = t.getAttribute('data-ap-panel');
      if (current === name) { closePanels(); return; }
      setMenu(false);
      openPanel(name);
    });
  });
  if (overlay) overlay.addEventListener('click', closePanels);
  document.querySelectorAll('[data-ap-close]').forEach(function (el) {
    el.addEventListener('click', closePanels);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closePanels(); setMenu(false); }
  });

  /* ---------- FAQ accordion ---------- */
  var faqButtons = document.querySelectorAll('[data-ap-faq]');
  function setFaq(btn, open) {
    var wrap = btn.parentElement;
    var body = wrap.querySelector('[data-ap-faq-body]');
    var icon = btn.querySelector('[data-ap-faq-icon]');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (body) body.classList.toggle('hidden', !open);
    if (icon) {
      icon.classList.toggle('rotate-180', open);
      icon.classList.toggle('bg-[#050D36]', open);
      icon.classList.toggle('text-white', open);
    }
  }
  faqButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var willOpen = btn.getAttribute('aria-expanded') !== 'true';
      faqButtons.forEach(function (b) { setFaq(b, false); });
      if (willOpen) setFaq(btn, true);
    });
  });


  /* ---------- Google reviews carousel ---------- */
  document.querySelectorAll('[data-grw]').forEach(function (w) {
    var track = w.querySelector('[data-grw-track]');
    if (!track) return;
    var prev = w.querySelector('[data-grw-prev]');
    var next = w.querySelector('[data-grw-next]');
    var nav = w.querySelector('.grw-nav');

    function step(dir) {
      var card = track.querySelector('.grw-card');
      var gap = parseFloat(getComputedStyle(track).columnGap) || 18;
      var by = card ? card.getBoundingClientRect().width + gap : track.clientWidth * 0.8;
      track.scrollBy({ left: dir * by, behavior: 'smooth' });
    }

    // Long reviews used to be cut off mid-sentence by -webkit-line-clamp with no way to read the
    // rest. Only clamp when the text really overflows, and always pair the clamp with a toggle.
    track.querySelectorAll('.grw-text').forEach(function (p) {
      // Measure the natural height first: scrollHeight is unreliable under -webkit-line-clamp in
      // some engines (it can just report the clipped box), but comparing the two heights is exact.
      var natural = p.getBoundingClientRect().height;
      p.classList.add('is-clamped');
      if (p.getBoundingClientRect().height >= natural - 2) {
        p.classList.remove('is-clamped'); // fits already: no clamp, no needless button
        return;
      }

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'grw-more';
      btn.setAttribute('aria-expanded', 'false');
      btn.textContent = 'Read more';
      btn.addEventListener('click', function () {
        var collapsed = p.classList.toggle('is-clamped');
        btn.setAttribute('aria-expanded', String(!collapsed));
        btn.textContent = collapsed ? 'Read more' : 'Show less';
        // Expanding a card changes the track height; re-evaluate the arrows afterwards.
        requestAnimationFrame(sync);
      });
      p.insertAdjacentElement('afterend', btn);
    });

    // With one or two reviews every card already fits, so the arrows did nothing when clicked.
    // Hide them (and the whole nav row) unless there is actually something to scroll.
    function sync() {
      var overflow = track.scrollWidth - track.clientWidth > 4;
      if (nav) nav.hidden = !overflow;
      if (!overflow) return;
      var left = track.scrollLeft;
      var max = track.scrollWidth - track.clientWidth;
      if (prev) prev.disabled = left <= 2;
      if (next) next.disabled = left >= max - 2;
    }

    if (prev) prev.addEventListener('click', function () { step(-1); });
    if (next) next.addEventListener('click', function () { step(1); });

    track.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', sync);
    // Web fonts / images can change the width after load, so re-check once the page settles.
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(sync); }
    sync();
  });

  /* ---------- Programs: "Load more" reveals the older cards, 3 at a time ---------- */
  document.querySelectorAll('[data-prog-more]').forEach(function (btn) {
    var section = btn.closest('section');
    var count = btn.querySelector('[data-prog-count]');
    function hiddenCards() { return section.querySelectorAll('.prog[data-prog-extra][hidden]'); }
    btn.addEventListener('click', function () {
      var step = parseInt(btn.getAttribute('data-prog-step'), 10) || 3;
      var cards = hiddenCards();
      for (var i = 0; i < step && i < cards.length; i++) {
        cards[i].hidden = false;
        cards[i].classList.add('prog--in');
      }
      var left = hiddenCards().length;
      if (!left) { btn.parentNode.hidden = true; }
      else if (count) { count.textContent = '(' + left + ')'; }
    });
  });

  /* ---------- Contact form: report how long it was open (basic bot check, works on cached pages) ---------- */
  var contactForm = document.querySelector('form[data-ap-contact]');
  if (contactForm) {
    var openedAt = Date.now();
    contactForm.addEventListener('submit', function () {
      var f = contactForm.elements['human'];
      if (f) f.value = Math.round((Date.now() - openedAt) / 1000);
    });
  }

  /* Keep the sticky header below the WordPress admin bar on small screens (46px bar). */
  if (header && document.body.classList.contains('admin-bar')) {
    header.style.scrollMarginTop = '0';
  }
})();
