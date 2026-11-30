/* Approach Courses: enroll modal + Stripe Checkout redirect + notices. No dependencies. */
(function () {
  'use strict';
  var cfg = window.ApproachLMS;
  if (!cfg) return;
  var t = cfg.i18n;
  var root = document.getElementById('apl-root');
  if (!root) return;

  /* ---------- toast notices (?approach_notice=...) ---------- */
  function toast(msg, kind) {
    var el = document.createElement('div');
    el.className = 'apl-toast apl-toast-' + (kind || 'info');
    el.setAttribute('role', 'status');
    el.textContent = msg;
    root.appendChild(el);
    setTimeout(function () { el.classList.add('apl-toast-out'); }, 7000);
    setTimeout(function () { el.remove(); }, 7600);
  }
  try {
    var params = new URLSearchParams(window.location.search);
    var n = params.get('approach_notice');
    if (n && t[n]) {
      toast(t[n], (n === 'paid' || n === 'demo') ? 'ok' : 'info');
      params.delete('approach_notice');
      var qs = params.toString();
      history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
    }
  } catch (e) { /* ignore */ }

  /* ---------- API ---------- */
  function checkout(payload) {
    // Guests get a cached copy of the page, whose nonce may be expired: sending it would be rejected (403).
    var headers = { 'Content-Type': 'application/json' };
    if (cfg.loggedIn && cfg.nonce) headers['X-WP-Nonce'] = cfg.nonce;
    return fetch(cfg.rest + 'checkout', {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      body: JSON.stringify(payload)
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) { return { ok: r.ok, data: data }; });
    });
  }

  function go(courseId, extra, onError, onDone) {
    var payload = Object.assign({ course: courseId, return_url: window.location.href.split('#')[0] }, extra || {});
    checkout(payload).then(function (res) {
      if (res.ok && res.data.url) { window.location.href = res.data.url; return; }
      if (res.data && res.data.redirect) { window.location.href = res.data.redirect; return; }
      onError(res.data || {});
      if (onDone) onDone();
    }).catch(function () { onError({ message: t.error }); if (onDone) onDone(); });
  }

  /* ---------- modal ---------- */
  var lastFocus = null;
  function closeModal() {
    var m = document.getElementById('apl-modal');
    if (m) m.remove();
    document.documentElement.classList.remove('apl-lock');
    if (lastFocus) lastFocus.focus();
  }

  function field(id, label, type, required, value) {
    var wrap = document.createElement('label');
    wrap.className = 'apl-field';
    var span = document.createElement('span'); span.textContent = label;
    var input = document.createElement('input');
    input.type = type; input.id = id; input.name = id; input.required = !!required;
    if (value) input.value = value;
    input.autocomplete = id === 'apl-email' ? 'email' : id === 'apl-name' ? 'name' : id === 'apl-phone' ? 'tel' : 'off';
    wrap.appendChild(span); wrap.appendChild(input);
    return wrap;
  }

  function openModal(courseId, title) {
    closeModal();
    lastFocus = document.activeElement;
    var overlay = document.createElement('div');
    overlay.id = 'apl-modal'; overlay.className = 'apl-overlay';
    overlay.setAttribute('role', 'dialog'); overlay.setAttribute('aria-modal', 'true'); overlay.setAttribute('aria-labelledby', 'apl-title');
    var card = document.createElement('div'); card.className = 'apl-modal';

    var close = document.createElement('button');
    close.type = 'button'; close.className = 'apl-close'; close.setAttribute('aria-label', t.close); close.innerHTML = '&times;';
    close.addEventListener('click', closeModal);

    var h = document.createElement('h2'); h.id = 'apl-title'; h.textContent = t.title + ' ' + title;
    var form = document.createElement('form'); form.noValidate = false;
    form.appendChild(field('apl-name', t.name, 'text', true));
    form.appendChild(field('apl-email', t.email, 'email', true));
    form.appendChild(field('apl-phone', t.phone, 'tel', false));
    var err = document.createElement('p'); err.className = 'apl-error'; err.setAttribute('role', 'alert'); err.hidden = true;
    var btn = document.createElement('button'); btn.type = 'submit'; btn.className = 'apl-btn apl-btn-block'; btn.textContent = cfg.demo ? t.demoContinue : t.continue;
    var note = document.createElement('p'); note.className = 'apl-note'; note.textContent = cfg.demo ? t.demoNote : t.note;
    form.appendChild(err); form.appendChild(btn); form.appendChild(note);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      err.hidden = true; btn.disabled = true; btn.textContent = t.working;
      go(courseId, {
        name: form.elements['apl-name'].value.trim(),
        email: form.elements['apl-email'].value.trim(),
        phone: form.elements['apl-phone'].value.trim()
      }, function (data) {
        err.textContent = data.message || t.error;
        if (data.login) {
          var a = document.createElement('a'); a.href = data.login; a.textContent = ' ' + t.signin;
          err.appendChild(a);
        }
        err.hidden = false;
      }, function () { btn.disabled = false; btn.textContent = cfg.demo ? t.demoContinue : t.continue; });
    });

    card.appendChild(close); card.appendChild(h); card.appendChild(form);
    overlay.appendChild(card);
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) closeModal(); });
    document.body.appendChild(overlay);
    document.documentElement.classList.add('apl-lock');
    form.elements['apl-name'].focus();
  }

  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  /* ---------- triggers ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-approach-enroll]');
    if (!btn) return;
    e.preventDefault();
    var id = btn.getAttribute('data-approach-enroll');
    var title = btn.getAttribute('data-approach-title') || '';
    if (cfg.loggedIn) {
      // Signed-in students skip the form.
      var original = btn.innerHTML;
      btn.disabled = true; btn.setAttribute('aria-busy', 'true');
      go(id, {}, function (data) { toast(data.message || t.error, 'error'); }, function () { btn.disabled = false; btn.removeAttribute('aria-busy'); btn.innerHTML = original; });
    } else {
      openModal(id, title);
    }
  });
})();
