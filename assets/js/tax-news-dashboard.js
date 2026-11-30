/*
 * Student dashboard: adds a "Tax News" link (with a count of new posts) to the top bar and
 * "Latest IRS updates" + "Next IRS deadline" cards under the welcome banner.
 * The dashboard is a compiled app, so this script adds the pieces after it has drawn itself.
 */
(function () {
  'use strict';
  var cfg = window.ApproachNews || {};
  var data = null;
  var failed = false;
  var root = document.getElementById('approach-dashboard');
  if (!root || !cfg.rest) return;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function load() {
    fetch(cfg.rest + 'dashboard', { credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce, 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
      .then(function (j) { data = j; mount(); })
      .catch(function () { failed = true; });
  }

  function findHero() {
    var ps = root.querySelectorAll('main section p');
    for (var i = 0; i < ps.length; i++) {
      if (ps[i].textContent.trim() === 'Student dashboard') return ps[i].closest('section');
    }
    return null;
  }

  function linkHtml() {
    var n = data.unread > 0 ? '<span class="tnd-count" aria-label="' + data.unread + ' new">' + (data.unread > 9 ? '9+' : data.unread) + '</span>' : '';
    return 'Tax News' + n;
  }

  function widgetsHtml() {
    var items = (data.latest || []).map(function (p) {
      return '<li class="' + (p.unread ? 'is-new' : '') + '"><span class="tnd-dot" aria-hidden="true"></span><div>' +
        '<a href="' + esc(p.url) + '">' + esc(p.title) + '</a><small>' + esc(p.date) + ' · IRS News &amp; Updates</small></div></li>';
    }).join('');
    var latest = '<section class="tnd-card tnd-card--latest" aria-labelledby="tnd-latest"><div class="tnd-head"><h2 id="tnd-latest">Latest IRS updates</h2>' +
      '<a href="' + esc(data.url) + '">See all Tax News →</a></div>' +
      (items ? '<ul>' + items + '</ul>' : '<p class="tnd-empty">No IRS updates yet. Check back soon.</p>') + '</section>';

    var deadline = '';
    if (data.next) {
      var then = (data.then || []).map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('');
      deadline = '<section class="tnd-card tnd-card--next" aria-labelledby="tnd-next"><h2 id="tnd-next">Next IRS deadline</h2>' +
        '<p class="tnd-big">' + esc(data.next.month) + ' ' + esc(data.next.day) + '</p>' +
        '<p class="tnd-what">' + esc(data.next.label) + '</p>' +
        (then ? '<div class="tnd-then"><small>Then:</small><ul>' + then + '</ul></div>' : '') +
        '<p class="tnd-fine">Always confirm dates on IRS.gov.</p></section>';
    }
    return '<div class="tnd-wrap">' + latest + deadline + '</div>';
  }

  function mount() {
    if (!data) return;
    var main = root.querySelector('main');
    if (!main) return;

    // Top bar link
    var bar = main.querySelector('header > div > div');
    if (bar && !bar.querySelector('.tnd-link')) {
      var a = document.createElement('a');
      a.className = 'tnd-link';
      a.href = data.url;
      a.innerHTML = linkHtml();
      bar.insertBefore(a, bar.firstChild);
    }

    // Widgets under the welcome banner (only on the main dashboard view)
    var hero = findHero();
    var existing = root.querySelector('.tnd-section');
    if (hero && !existing) {
      var s = document.createElement('section');
      s.className = 'tnd-section';
      s.innerHTML = widgetsHtml();
      hero.parentNode.insertBefore(s, hero.nextSibling);
    } else if (!hero && existing) {
      existing.parentNode.removeChild(existing);
    }
  }

  var pending = false;
  new MutationObserver(function () {
    if (!data || pending) return;
    pending = true;
    (window.requestAnimationFrame || setTimeout)(function () { pending = false; mount(); });
  }).observe(root, { childList: true, subtree: true });

  load();
})();
