/* Approach Courses: simple "course features" list editor. Saves one feature per line. */
(function () {
  'use strict';
  var root = document.getElementById('approach-features');
  if (!root) return;
  var list = root.querySelector('.apl-feat__list');
  var store = root.querySelector('textarea');
  var dragged = null;

  function sync() {
    var vals = [].slice.call(list.children).map(function (li) {
      return { title: li.querySelector('.apl-feat__input').value.trim(), desc: li.querySelector('.apl-feat__desc').value.trim() };
    }).filter(function (f) { return f.title; });
    store.value = JSON.stringify(vals);
  }

  function row(value, focus, desc) {
    var li = document.createElement('li');
    li.className = 'apl-feat__row';
    li.draggable = false;
    li.innerHTML = '<span class="apl-feat__grip" title="Drag to reorder">&#8942;&#8942;</span>' +
      '<span class="apl-feat__tick">&#10003;</span>' +
      '<span class="apl-feat__fields"><input type="text" class="apl-feat__input" placeholder="Feature, e.g. Lifetime access">' +
      '<input type="text" class="apl-feat__desc" placeholder="Short description (optional)"></span>' +
      '<button type="button" class="apl-feat__del" aria-label="Remove">&times;</button>';
    var input = li.querySelector('input');
    input.value = value || '';
    var desc_ = li.querySelector('.apl-feat__desc');
    desc_.value = desc || '';
    desc_.addEventListener('input', sync);
    desc_.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var n = row('', true); li.after(n); n.querySelector('input').focus(); } });
    input.addEventListener('input', sync);
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); desc_.focus(); }
      else if (e.key === 'Backspace' && !input.value && !desc_.value && list.children.length > 1) {
        e.preventDefault();
        var prev = li.previousElementSibling || li.nextElementSibling;
        li.remove(); sync();
        if (prev) prev.querySelector('input').focus();
      }
    });
    input.addEventListener('paste', function (e) {
      var t = (e.clipboardData || window.clipboardData).getData('text');
      if (t.indexOf('\n') === -1) return;
      e.preventDefault();
      var parts = t.split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean);
      if (!parts.length) return;
      input.value = parts.shift();
      var after = li;
      parts.forEach(function (p) { var n = row(p); after.after(n); after = n; });
      sync();
    });
    li.querySelector('.apl-feat__del').addEventListener('click', function () {
      li.remove();
      if (!list.children.length) row('');
      sync();
    });
    var grip = li.querySelector('.apl-feat__grip');
    grip.addEventListener('mousedown', function () { li.draggable = true; });
    li.addEventListener('dragstart', function (e) { dragged = li; li.classList.add('is-drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} });
    li.addEventListener('dragend', function () { li.draggable = false; li.classList.remove('is-drag'); dragged = null; sync(); });
    li.addEventListener('dragover', function (e) {
      if (!dragged || dragged === li) return;
      e.preventDefault();
      var r = li.getBoundingClientRect();
      list.insertBefore(dragged, e.clientY < r.top + r.height / 2 ? li : li.nextSibling);
    });
    list.appendChild(li);
    if (focus) input.focus();
    return li;
  }

  // keep new rows in the right spot when inserted with after()
  var initial = [];
  try { var d = JSON.parse(store.value || '[]'); if (Array.isArray(d)) initial = d; } catch (e) {}
  if (!initial.length) row(''); else initial.forEach(function (f) { row(f.title, false, f.desc); });

  root.querySelector('.apl-feat__add').addEventListener('click', function () { row('', true); });
  // make sure the latest values are stored when the form is submitted
  var form = root.closest('form');
  if (form) form.addEventListener('submit', sync);
})();
