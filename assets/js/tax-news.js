/* Approach Tax: Tax News. Newsletter sign-up, "Load more", copy link, article view count, "seen" marker. No dependencies. */
(function () {
  'use strict';
  var cfg = window.ApproachNews || {};
  var t = cfg.i18n || {};
  var opened = Date.now();

  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Accept': 'application/json' };
    if (opts.body) headers['Content-Type'] = 'application/json';
    if (cfg.nonce) headers['X-WP-Nonce'] = cfg.nonce;
    return fetch(cfg.rest + path, {
      method: opts.method || 'GET',
      headers: headers,
      credentials: 'same-origin',
      body: opts.body ? JSON.stringify(opts.body) : undefined
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; });
    });
  }

  /* ---------- Newsletter forms ---------- */
  document.querySelectorAll('[data-tn-subscribe]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = form.querySelector('.tn-subscribe__msg');
      var btn = form.querySelector('button[type=submit]');
      var email = form.elements.email.value.trim();
      function say(text, bad) {
        msg.textContent = text;
        msg.classList.toggle('is-error', !!bad);
      }
      if (!email || email.indexOf('@') < 1) { say('Please enter a valid email address.', true); form.elements.email.focus(); return; }
      btn.disabled = true;
      say(t.loading || 'Loading…');
      api('news/subscribe', {
        method: 'POST',
        body: {
          email: email,
          website: form.elements.website ? form.elements.website.value : '',
          source: form.getAttribute('data-source') || '',
          human: Math.round((Date.now() - opened) / 1000)
        }
      }).then(function (j) {
        btn.disabled = false;
        var ok = j && j.ok;
        say(j && j.message ? j.message : (t.error || 'Something went wrong.'), !ok);
        if (ok) form.elements.email.value = '';
      }).catch(function () {
        btn.disabled = false;
        say(t.error || 'Something went wrong. Please try again.', true);
      });
    });
  });

  /* ---------- Load more ---------- */
  var more = document.querySelector('[data-tn-more]');
  var grid = document.querySelector('[data-tn-grid]');
  var count = document.querySelector('[data-tn-count]');
  if (more && grid) {
    more.addEventListener('click', function () {
      var page = parseInt(more.getAttribute('data-page'), 10) || 2;
      var label = more.textContent;
      more.disabled = true;
      more.textContent = t.loading || 'Loading…';
      var qs = 'news-cards?page=' + page + (cfg.ncat ? '&ncat=' + encodeURIComponent(cfg.ncat) : '') + (cfg.q ? '&tn=' + encodeURIComponent(cfg.q) : '');
      api(qs).then(function (j) {
        if (j.html) {
          var tmp = document.createElement('div');
          tmp.innerHTML = j.html;
          var first = null;
          while (tmp.firstElementChild) {
            var el = tmp.firstElementChild;
            if (!first) first = el;
            grid.appendChild(el);
          }
          if (first) { var a = first.querySelector('a'); if (a) a.focus({ preventScroll: true }); }
        }
        if (count && t.showing) count.textContent = t.showing.replace('%d', grid.children.length);
        more.disabled = false;
        more.textContent = label;
        more.setAttribute('data-page', page + 1);
        if (!j.more) more.parentNode.removeChild(more);
      }).catch(function () {
        more.disabled = false;
        more.textContent = label;
      });
    });
  }

  /* ---------- Copy link ---------- */
  document.querySelectorAll('[data-tn-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var url = b.getAttribute('data-tn-copy');
      var done = function () {
        var old = b.textContent;
        b.textContent = t.copied || 'Link copied';
        setTimeout(function () { b.textContent = old; }, 1800);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(done, function () { window.prompt('Copy this link', url); });
      } else {
        window.prompt('Copy this link', url);
      }
    });
  });

  /* ---------- Article view count (once per visitor per browser session) ---------- */
  if (cfg.postId) {
    try {
      var key = 'tn-viewed-' + cfg.postId;
      if (!sessionStorage.getItem(key)) {
        sessionStorage.setItem(key, '1');
        api('news/view', { method: 'POST', body: { id: cfg.postId } });
      }
    } catch (e) { /* private mode: skip counting */ }
  }

  /* ---------- Signed-in student opened Tax News: clear the dashboard "new" count ---------- */
  if (cfg.loggedIn && cfg.onNews && cfg.nonce) {
    api('news/seen', { method: 'POST', body: {} });
  }
})();
