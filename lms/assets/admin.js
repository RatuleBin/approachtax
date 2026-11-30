/* Approach Courses: curriculum builder (modules > lessons > sections / quiz). No dependencies. */
(function () {
  'use strict';
  var root = document.getElementById('approach-builder');
  var field = document.getElementById('approach_curriculum_json');
  if (!root || !field) return;

  var TYPES = [['video', 'Video'], ['pdf', 'PDF'], ['document', 'Document / reading'], ['download', 'Download']];
  var KINDS = [['lesson', 'Lesson'], ['check', 'Knowledge check (quiz required)'], ['final', 'Final exam']];

  function uid(p) { return p + Math.random().toString(36).slice(2, 10); }
  function parse() { try { var d = JSON.parse(field.value || '[]'); return Array.isArray(d) ? d : []; } catch (e) { return []; } }

  var state = parse();
  var openLessons = {}; // lesson id -> bool (UI only)

  /* ---------- tiny DOM helper ---------- */
  function h(tag, attrs, children) {
    var el = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      var v = attrs[k];
      if (k === 'class') el.className = v;
      else if (k === 'text') el.textContent = v;
      else if (k.indexOf('on') === 0) el.addEventListener(k.slice(2), v);
      else if (v !== false && v != null) el.setAttribute(k, v === true ? '' : v);
    });
    (children || []).forEach(function (c) { if (c) el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return el;
  }

  function save() { field.value = JSON.stringify(state); }

  function input(label, value, onChange, opts) {
    opts = opts || {};
    var el = opts.multiline
      ? h('textarea', { rows: opts.rows || 4, placeholder: opts.placeholder || '' })
      : h('input', { type: opts.type || 'text', placeholder: opts.placeholder || '' });
    el.value = value == null ? '' : value;
    if (opts.min != null) el.min = opts.min;
    el.addEventListener('input', function () { onChange(opts.type === 'number' ? Number(el.value) : el.value); save(); });
    return h('label', { class: 'ab-field' + (opts.wide ? ' ab-wide' : '') }, [h('span', { text: label }), el]);
  }

  function select(label, options, value, onChange) {
    var el = h('select', {}, options.map(function (o) { return h('option', { value: o[0], text: o[1] }); }));
    el.value = value;
    el.addEventListener('change', function () { onChange(el.value); save(); render(); });
    return h('label', { class: 'ab-field' }, [h('span', { text: label }), el]);
  }

  function mediaField(label, value, onChange, mediaType) {
    var el = h('input', { type: 'url', placeholder: 'https://…' });
    el.value = value || '';
    el.addEventListener('input', function () { onChange(el.value); save(); });
    var btn = h('button', { type: 'button', class: 'button', text: 'Choose from library', onclick: function () {
      if (!window.wp || !wp.media) return;
      var frame = wp.media({ title: label, multiple: false, library: mediaType ? { type: mediaType } : {} });
      frame.on('select', function () { var a = frame.state().get('selection').first().toJSON(); el.value = a.url; onChange(a.url); save(); });
      frame.open();
    } });
    return h('label', { class: 'ab-field ab-wide' }, [h('span', { text: label }), h('div', { class: 'ab-row' }, [el, btn])]);
  }


  /* ---------- private PDF upload + privacy hints ---------- */
  function privateFileField(lesson) {
    var url = lesson.fileUrl || '';
    var ext = (url.split(/[?#]/)[0].split('.').pop() || '').toLowerCase();
    var isPpt = ['ppt', 'pptx', 'pps', 'ppsx'].indexOf(ext) !== -1;
    var isModernPpt = ext === 'pptx' || ext === 'ppsx';
    var isPrivate = url.indexOf('/approach-private/') !== -1;
    var status = h('span', { class: 'description', text: '' });
    // .pptx / .ppsx are drawn by the browser (always available); older .ppt / .pps need LibreOffice on the server.
    var canConvert = !!(window.ApproachAdmin && ApproachAdmin.canConvertSlides);
    var accept = 'application/pdf,.pdf,.pptx,.ppsx' + (canConvert ? ',.ppt,.pps' : '');
    var input = h('input', { type: 'file', accept: accept, style: 'display:none' });
    var btn = h('button', { type: 'button', class: 'button button-primary', text: 'Upload private PDF or PowerPoint', onclick: function () { input.click(); } });
    input.addEventListener('change', function () {
      var f = input.files && input.files[0]; if (!f) return;
      if (!window.ApproachAdmin) { status.textContent = 'Please reload the page and try again.'; return; }
      var fext = (f.name.split('.').pop() || '').toLowerCase();
      status.textContent = (fext === 'ppt' || fext === 'pps') ? 'Converting slides to a private PDF… this can take a minute.' : 'Uploading…'; btn.disabled = true;
      var fd = new FormData(); fd.append('file', f);
      fetch(ApproachAdmin.rest + 'private-upload', { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': ApproachAdmin.nonce }, body: fd })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          btn.disabled = false;
          if (!res.ok) { status.textContent = (res.j && res.j.message) || 'Upload failed.'; return; }
          lesson.fileUrl = res.j.url; lesson.allowDownload = false; save(); render();
        })
        .catch(function () { btn.disabled = false; status.textContent = 'Upload failed. Please try again.'; });
    });
    var kids = [btn, input, ' ', status];
    var box = h('div', { class: 'ab-field ab-wide' }, [
      h('span', { text: 'Private file (students can view it but never download it)' }),
      h('div', { class: 'ab-row' }, kids)
    ]);
    var note = null, red = false;
    if (url && !lesson.allowDownload) {
      if (isModernPpt) {
        note = isPrivate
          ? 'Private PowerPoint: stored in a locked folder and shown slide by slide in the student dashboard, only to signed-in students who own this course. Fonts the student\'s device does not have are substituted, and animations, SmartArt and embedded video are not shown. If a slide looks wrong, upload a PDF export instead.'
          : 'PowerPoint link: the server fetches it and shows it slide by slide in the private viewer. Students never get the .pptx address. The link must be a direct file address (Dropbox needs ?dl=1; share pages and sign-in links fail). Uploading the file with the button above is the most reliable and keeps the original out of the public media library.';
      } else if (isPpt) {
        red = !canConvert;
        note = canConvert
          ? 'Older PowerPoint (.ppt): it is converted to a private PDF the first time a student opens the lesson. Saving it as .pptx and uploading that is faster and more reliable.'
          : 'Older PowerPoint files (.ppt / .pps) cannot be shown. In PowerPoint use File > Save As > .pptx (or File > Export > PDF) and upload that with the button above. Until then students will not see this file.';
      } else if (/^https?:\/\/([a-z0-9-]+\.)?canva\.(com|link)\//i.test(url)) {
        note = 'Canva link: shown in the student dashboard through Canva\'s own embed. In Canva use Share > "Anyone with the link can view" so students can see it.';
      } else if (/^https?:\/\/(drive|docs)\.google\.com\//i.test(url)) {
        note = 'Google link: shown in the student dashboard through Google\'s preview. In Google use Share > "Anyone with the link" (Viewer) so students can see it.';
      } else if (ext === 'pdf' && !isPrivate && url.indexOf('/wp-content/uploads/') !== -1) note = 'This PDF is in the public media library, so anyone who knows its address could open it. Upload it again with the button above for full privacy.';
      else if (isPrivate) note = 'Private PDF: stored in a locked folder and only shown to signed-in students who own this course.';
    }
    if (note) box.appendChild(h('p', { class: 'description', style: red ? 'color:#b32d2e' : '', text: note }));
    return box;
  }

  function move(arr, i, d) {
    var j = i + d; if (j < 0 || j >= arr.length) return;
    var t = arr[i]; arr[i] = arr[j]; arr[j] = t; save(); render();
  }
  function iconBtn(text, title, fn, danger) {
    return h('button', { type: 'button', class: 'ab-icon' + (danger ? ' ab-danger' : ''), title: title, 'aria-label': title, text: text, onclick: fn });
  }

  /* ---------- sections ---------- */
  function sectionEditor(lesson, s, si) {
    return h('div', { class: 'ab-box' }, [
      h('div', { class: 'ab-box-head' }, [h('strong', { text: 'Section ' + (si + 1) }), h('span', { class: 'ab-actions' }, [
        iconBtn('↑', 'Move up', function () { move(lesson.sections, si, -1); }),
        iconBtn('↓', 'Move down', function () { move(lesson.sections, si, 1); }),
        iconBtn('✕', 'Remove section', function () { lesson.sections.splice(si, 1); save(); render(); }, true)
      ])]),
      input('Section title', s.title, function (v) { s.title = v; }, { wide: true }),
      input('Text (leave a blank line between paragraphs)', (s.paragraphs || []).join('\n\n'), function (v) {
        s.paragraphs = v.split(/\n\s*\n/).map(function (x) { return x.trim(); }).filter(Boolean);
      }, { multiline: true, rows: 6, wide: true }),
      input('Key takeaways (one per line, optional)', (s.points || []).join('\n'), function (v) {
        s.points = v.split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
      }, { multiline: true, rows: 3, wide: true })
    ]);
  }

  /* ---------- quiz ---------- */
  function questionEditor(lesson, q, qi) {
    q.answers = q.answers || ['', ''];
    var list = h('div', { class: 'ab-answers' }, q.answers.map(function (a, ai) {
      var radio = h('input', { type: 'radio', name: 'correct-' + lesson.id + '-' + qi, title: 'Correct answer' });
      radio.checked = (q.correct || 0) === ai;
      radio.addEventListener('change', function () { q.correct = ai; save(); });
      var txt = h('input', { type: 'text', placeholder: 'Answer ' + (ai + 1) });
      txt.value = a;
      txt.addEventListener('input', function () { q.answers[ai] = txt.value; save(); });
      return h('div', { class: 'ab-answer' }, [radio, txt, iconBtn('✕', 'Remove answer', function () {
        if (q.answers.length <= 2) return;
        q.answers.splice(ai, 1);
        if ((q.correct || 0) >= q.answers.length) q.correct = 0;
        save(); render();
      }, true)]);
    }));
    return h('div', { class: 'ab-box' }, [
      h('div', { class: 'ab-box-head' }, [h('strong', { text: 'Question ' + (qi + 1) }), h('span', { class: 'ab-actions' }, [
        iconBtn('✕', 'Remove question', function () { lesson.quiz.splice(qi, 1); save(); render(); }, true)
      ])]),
      input('Question', q.question, function (v) { q.question = v; }, { wide: true }),
      h('p', { class: 'description', text: 'Answers: select the radio button next to the correct one.' }),
      list,
      h('button', { type: 'button', class: 'button', text: '+ Add answer', onclick: function () { if (q.answers.length < 6) { q.answers.push(''); save(); render(); } } }),
      input('Hint (optional): a nudge students can reveal before answering', q.hint, function (v) { q.hint = v; }, { multiline: true, rows: 2, wide: true }),
      input('Explanation (optional): shown after the student submits, explains the correct answer', q.explanation, function (v) { q.explanation = v; }, { multiline: true, rows: 3, wide: true })
    ]);
  }

  /* ---------- lesson ---------- */
  function lessonEditor(mod, lesson, li) {
    lesson.sections = lesson.sections || [];
    lesson.quiz = lesson.quiz || [];
    var isOpen = !!openLessons[lesson.id];
    var kindLabel = (KINDS.filter(function (k) { return k[0] === lesson.kind; })[0] || KINDS[0])[1].split(' (')[0];

    var head = h('div', { class: 'ab-lesson-head' }, [
      h('button', { type: 'button', class: 'ab-toggle', onclick: function () { openLessons[lesson.id] = !isOpen; render(); } }, [
        h('span', { class: 'ab-caret', text: isOpen ? '▾' : '▸' }),
        h('strong', { text: lesson.title || 'Untitled lesson' }),
        h('span', { class: 'ab-pill', text: kindLabel }),
        h('span', { class: 'ab-pill ab-pill-gray', text: (lesson.minutes || 0) + ' min' })
      ]),
      h('span', { class: 'ab-actions' }, [
        iconBtn('↑', 'Move up', function () { move(mod.lessons, li, -1); }),
        iconBtn('↓', 'Move down', function () { move(mod.lessons, li, 1); }),
        iconBtn('✕', 'Delete lesson', function () { if (confirm('Delete this lesson?')) { mod.lessons.splice(li, 1); save(); render(); } }, true)
      ])
    ]);

    var wrap = h('div', { class: 'ab-lesson' }, [head]);
    if (!isOpen) return wrap;

    var body = h('div', { class: 'ab-lesson-body' }, [
      h('div', { class: 'ab-grid' }, [
        input('Lesson title', lesson.title, function (v) { lesson.title = v; }, { wide: true }),
        select('Type', TYPES, lesson.type || 'document', function (v) { lesson.type = v; }),
        select('Counts as', KINDS, lesson.kind || 'lesson', function (v) { lesson.kind = v; }),
        input('Required study minutes', lesson.minutes, function (v) { lesson.minutes = v; }, { type: 'number', min: 0 }),
        input('Short label (e.g. 08:42 or PDF · 4 pages)', lesson.meta, function (v) { lesson.meta = v; })
      ]),
      mediaField('Video link (YouTube, Vimeo, Google Drive or a video file URL)', lesson.videoUrl, function (v) { lesson.videoUrl = v; }, 'video'),
      mediaField('File link (paste a Canva, Google Docs / Slides / Drive, PDF or PowerPoint link and it is previewed for students. Uploading below keeps the file fully private)', lesson.fileUrl, function (v) { lesson.fileUrl = v; }),
      privateFileField(lesson),
      (function () {
        var cb = h('input', { type: 'checkbox' }); cb.checked = !!lesson.allowDownload;
        cb.addEventListener('change', function () { lesson.allowDownload = cb.checked; save(); render(); });
        return h('label', { class: 'ab-check' }, [cb, ' Let students download the file (otherwise it stays private: preview only, no download)']);
      })(),
      h('h4', { text: 'Lesson text sections' }),
      h('div', {}, lesson.sections.map(function (s, si) { return sectionEditor(lesson, s, si); })),
      h('button', { type: 'button', class: 'button', text: '+ Add section', onclick: function () { lesson.sections.push({ title: '', paragraphs: [], points: [] }); save(); render(); } }),
      h('h4', { text: lesson.kind === 'final' ? 'Final exam questions' : 'Quiz questions' }),
      h('p', { class: 'description', text: 'Students pass with a score of 80% or higher. Hints and explanations are optional.' }),
      h('p', { class: 'description', text: lesson.kind === 'lesson' ? 'Optional for normal lessons. Required for knowledge checks and final exams. Students must answer every question correctly.' : 'Students must answer every question correctly to pass.' }),
      h('div', {}, lesson.quiz.map(function (q, qi) { return questionEditor(lesson, q, qi); })),
      h('button', { type: 'button', class: 'button', text: '+ Add question', onclick: function () { lesson.quiz.push({ question: '', answers: ['', ''], correct: 0, hint: '', explanation: '' }); save(); render(); } })
    ]);
    wrap.appendChild(body);
    return wrap;
  }

  /* ---------- module ---------- */
  function moduleEditor(mod, mi) {
    mod.lessons = mod.lessons || [];
    var box = h('section', { class: 'ab-module' }, [
      h('div', { class: 'ab-module-head' }, [
        h('span', { class: 'ab-num', text: String(mi + 1).padStart(2, '0') }),
        h('div', { class: 'ab-module-fields' }, [
          input('Module title', mod.title, function (v) { mod.title = v; }),
          input('Short description', mod.description, function (v) { mod.description = v; })
        ]),
        h('span', { class: 'ab-actions' }, [
          iconBtn('↑', 'Move module up', function () { move(state, mi, -1); }),
          iconBtn('↓', 'Move module down', function () { move(state, mi, 1); }),
          iconBtn('✕', 'Delete module', function () { if (confirm('Delete this module and all its lessons?')) { state.splice(mi, 1); save(); render(); } }, true)
        ])
      ]),
      h('div', { class: 'ab-lessons' }, mod.lessons.map(function (l, li) { return lessonEditor(mod, l, li); })),
      h('button', { type: 'button', class: 'button', text: '+ Add lesson', onclick: function () {
        var l = { id: uid('l'), title: '', type: 'document', kind: 'lesson', meta: '', minutes: 20, videoUrl: '', fileUrl: '', allowDownload: false, sections: [], quiz: [] };
        mod.lessons.push(l); openLessons[l.id] = true; save(); render();
      } })
    ]);
    return box;
  }

  function render() {
    // Give every module and lesson a stable id.
    state.forEach(function (m) { if (!m.id) m.id = uid('m'); (m.lessons || []).forEach(function (l) { if (!l.id) l.id = uid('l'); }); });
    root.innerHTML = '';
    if (!state.length) root.appendChild(h('p', { class: 'ab-empty', text: 'No modules yet. Add your first module to start building the course.' }));
    state.forEach(function (m, i) { root.appendChild(moduleEditor(m, i)); });
    root.appendChild(h('button', { type: 'button', class: 'button button-primary', text: '+ Add module', onclick: function () {
      state.push({ id: uid('m'), title: '', description: '', lessons: [] }); save(); render();
    } }));
    save();
  }

  render();
  // Make sure the latest state is in the hidden field when the form is submitted.
  var form = field.closest('form');
  if (form) form.addEventListener('submit', save);
})();
