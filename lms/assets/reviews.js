/* Approach Courses: Reviews. Plain JavaScript, no build step.
 * - Public reviews (stars, text, photos, video) under each course: in the [approach_courses] grid,
 *   and wherever [approach_reviews course="slug"] is used.
 * - Paid students can write one review per course (also from a floating button on their dashboard). */
(function () {
	'use strict';

	var C = window.ApproachReviews;
	if (!C) { return; }
	var T = C.i18n || {};

	/* ------------------------------------------------------------ helpers */
	function h(tag, props, kids) {
		var n = document.createElement(tag);
		if (props) {
			Object.keys(props).forEach(function (k) {
				var v = props[k];
				if (v === null || v === undefined || v === false) { return; }
				if (k === 'class') { n.className = v; }
				else if (k === 'text') { n.textContent = v; }
				else if (k.slice(0, 2) === 'on') { n.addEventListener(k.slice(2), v); }
				else { n.setAttribute(k, v === true ? '' : v); }
			});
		}
		(kids || []).forEach(function (c) {
			if (c === null || c === undefined || c === false) { return; }
			n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
		});
		return n;
	}

	function fmt(s) {
		var args = Array.prototype.slice.call(arguments, 1), i = 0;
		return String(s).replace(/%d/g, function () { return args[i++]; });
	}

	// Static, trusted SVG strings only (never user content).
	var ICONS = {
		star: '<path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9 6.8 19.7l1-5.9-4.3-4.1 5.9-.8L12 3.5Z"/>',
		image: '<rect x="3" y="4.5" width="18" height="15" rx="2.5"/><circle cx="9" cy="10" r="1.6"/><path d="m21 16-5-5-8 8.5"/>',
		video: '<rect x="3" y="6" width="13" height="12" rx="2.5"/><path d="m16 10.5 5-3v9l-5-3"/>',
		upload: '<path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M4 16v2.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V16"/>',
		close: '<path d="M6 6l12 12M18 6 6 18"/>',
		trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a1.5 1.5 0 0 0 1.5 1.4h7A1.5 1.5 0 0 0 17 19l1-7M9 7V4.5h6V7"/>',
		prev: '<path d="m15 5-7 7 7 7"/>',
		next: '<path d="m9 5 7 7-7 7"/>',
		check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>'
	};
	function icon(name, size) {
		var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
		s.setAttribute('viewBox', '0 0 24 24');
		s.setAttribute('width', size || 18);
		s.setAttribute('height', size || 18);
		s.setAttribute('fill', 'none');
		s.setAttribute('stroke', 'currentColor');
		s.setAttribute('stroke-width', '2');
		s.setAttribute('stroke-linecap', 'round');
		s.setAttribute('stroke-linejoin', 'round');
		s.setAttribute('aria-hidden', 'true');
		s.innerHTML = ICONS[name] || ''; // eslint-disable-line no-unsanitized/property
		return s;
	}

	function apiUrl(path, params) {
		var url = C.rest + path;
		if (params) {
			var qs = Object.keys(params).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
			url += (url.indexOf('?') === -1 ? '?' : '&') + qs;
		}
		return url;
	}

	function request(method, path, params, form, onProgress) {
		return new Promise(function (resolve, reject) {
			var x = new XMLHttpRequest();
			x.open(method, apiUrl(path, params));
			// Guests may be on a cached page whose nonce has expired: only signed-in people send one.
			if (C.loggedIn && C.nonce) { x.setRequestHeader('X-WP-Nonce', C.nonce); }
			x.setRequestHeader('Accept', 'application/json');
			if (onProgress && x.upload) {
				x.upload.onprogress = function (e) { if (e.lengthComputable) { onProgress(e.loaded / e.total); } };
			}
			x.onload = function () {
				var d = null;
				try { d = JSON.parse(x.responseText); } catch (e) { /* not JSON */ }
				if (x.status >= 200 && x.status < 300) { resolve(d || {}); }
				else { reject(new Error((d && d.message) || T.error)); }
			};
			x.onerror = function () { reject(new Error(T.error)); };
			x.send(form || null);
		});
	}

	function ago(iso) {
		var d = new Date(iso);
		if (isNaN(d.getTime())) { return ''; }
		var s = Math.max(0, (Date.now() - d.getTime()) / 1000);
		if (s < 60) { return T.justNow; }
		var m = Math.floor(s / 60), hr = Math.floor(m / 60), day = Math.floor(hr / 24);
		if (window.Intl && Intl.RelativeTimeFormat) {
			var rtf = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: 'auto' });
			if (m < 60) { return rtf.format(-m, 'minute'); }
			if (hr < 24) { return rtf.format(-hr, 'hour'); }
			if (day < 30) { return rtf.format(-day, 'day'); }
		}
		return d.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
	}

	function stars(value) {
		var v = Math.max(0, Math.min(5, Number(value) || 0));
		return h('span', {
			class: 'apr-stars', role: 'img', style: '--apr-p:' + (v / 5 * 100).toFixed(1) + '%',
			'aria-label': fmt(T.starLabel, Math.round(v * 10) / 10)
		}, ['\u2605\u2605\u2605\u2605\u2605']);
	}

	function videoNode(v) {
		if (!v || !v.src) { return null; }
		if (v.kind === 'iframe') {
			if (!/^https:\/\/(www\.youtube-nocookie\.com|player\.vimeo\.com)\//.test(v.src)) { return null; }
			return h('div', { class: 'apr-video apr-video-embed' }, [
				h('iframe', {
					src: v.src, title: 'Video', loading: 'lazy', allowfullscreen: true,
					allow: 'accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen',
					referrerpolicy: 'strict-origin-when-cross-origin'
				})
			]);
		}
		if (!/^https?:\/\//.test(v.src)) { return null; }
		return h('div', { class: 'apr-video' }, [
			h('video', { src: v.src, controls: true, preload: 'metadata', playsinline: true, controlsList: 'nodownload' })
		]);
	}

	/* ----------------------------------------------------------- lightbox */
	function openLightbox(urls, start) {
		var i = start || 0, last = document.activeElement;
		var img = h('img', { class: 'apr-lb-img', alt: T.photoOf });
		var prev = h('button', { type: 'button', class: 'apr-lb-btn apr-lb-prev', 'aria-label': '\u2039', onclick: function (e) { e.stopPropagation(); go(-1); } }, [icon('prev', 24)]);
		var next = h('button', { type: 'button', class: 'apr-lb-btn apr-lb-next', 'aria-label': '\u203a', onclick: function (e) { e.stopPropagation(); go(1); } }, [icon('next', 24)]);
		var close = h('button', { type: 'button', class: 'apr-lb-btn apr-lb-close', 'aria-label': T.close, onclick: shut }, [icon('close', 22)]);
		var box = h('div', { class: 'apr-lightbox', role: 'dialog', 'aria-modal': 'true', 'aria-label': T.photoOf, onclick: function (e) { if (e.target !== img) { shut(); } } }, [img, urls.length > 1 ? prev : null, urls.length > 1 ? next : null, close]);
		function show() { img.src = urls[i]; }
		function go(d) { i = (i + d + urls.length) % urls.length; show(); }
		function onKey(e) {
			if (e.key === 'Escape') { e.stopPropagation(); shut(); }
			else if (e.key === 'ArrowLeft' && urls.length > 1) { go(-1); }
			else if (e.key === 'ArrowRight' && urls.length > 1) { go(1); }
		}
		function shut() {
			document.removeEventListener('keydown', onKey, true);
			if (box.parentNode) { box.parentNode.removeChild(box); }
			if (last && last.focus) { last.focus(); }
		}
		document.addEventListener('keydown', onKey, true);
		show();
		document.body.appendChild(box);
		close.focus();
	}

	/* -------------------------------------------------------- star picker */
	function starPicker() {
		var value = 0;
		var btns = [];
		var wrap = h('div', { class: 'apr-starpick', role: 'radiogroup', 'aria-label': T.yourRating });
		function set(v, focus) {
			value = v;
			btns.forEach(function (b, idx) {
				var on = idx < v;
				b.classList.toggle('apr-on', on);
				b.setAttribute('aria-checked', idx + 1 === v ? 'true' : 'false');
				b.tabIndex = (v ? idx + 1 === v : idx === 0) ? 0 : -1;
			});
			if (focus && btns[v - 1]) { btns[v - 1].focus(); }
		}
		for (var i = 1; i <= 5; i++) {
			(function (n) {
				var b = h('button', {
					type: 'button', class: 'apr-starbtn', role: 'radio', 'aria-checked': 'false',
					'aria-label': fmt(T.starLabel, n), tabindex: n === 1 ? '0' : '-1',
					onclick: function () { set(n); },
					onkeydown: function (e) {
						if (e.key === 'ArrowRight' || e.key === 'ArrowUp') { e.preventDefault(); set(Math.min(5, (value || 0) + 1), true); }
						else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') { e.preventDefault(); set(Math.max(1, (value || 2) - 1), true); }
					}
				}, [icon('star', 30)]);
				btns.push(b);
				wrap.appendChild(b);
			})(i);
		}
		return { node: wrap, value: function () { return value; }, reset: function () { set(0); } };
	}

	/* ------------------------------------------------------------ composer */
	function buildComposer(slug, onPosted) {
		var mode = null;       // null | 'link' | 'file'  (video)
		var video = null;      // File
		var photos = [];       // [{file, url}]
		var IMG_OK = /^image\/(jpeg|png|webp|gif)$/;

		var picker = starPicker();
		var text = h('textarea', { class: 'apr-textarea', rows: 4, maxlength: 2000, placeholder: T.placeholder, 'aria-label': T.writeReview });
		var link = h('input', { type: 'url', class: 'apr-input', placeholder: T.linkPlaceholder, 'aria-label': T.linkPlaceholder });
		var vpick = h('input', { type: 'file', class: 'apr-file', accept: 'video/mp4,video/webm,video/quicktime,.mp4,.m4v,.mov,.webm' });
		var ppick = h('input', { type: 'file', class: 'apr-file', accept: 'image/jpeg,image/png,image/webp,image/gif', multiple: true });
		var vname = h('span', { class: 'apr-filename' });
		var vclear = h('button', { type: 'button', class: 'apr-link', hidden: true, text: T.remove, onclick: function () { setVideo(null); } });
		var vchoose = h('button', { type: 'button', class: 'apr-btn apr-btn-ghost apr-btn-sm', text: T.chooseFile, onclick: function () { vpick.click(); } });
		var linkPane = h('div', { class: 'apr-pane', hidden: true }, [link]);
		var filePane = h('div', { class: 'apr-pane', hidden: true }, [h('div', { class: 'apr-filerow' }, [vchoose, vname, vclear]), h('p', { class: 'apr-hint', text: fmt(T.fileLimit, C.maxMb) }), vpick]);
		var thumbs = h('div', { class: 'apr-thumbs', hidden: true });
		var photoHint = h('p', { class: 'apr-hint', hidden: true, text: fmt(T.photoLimit, C.maxImgMb) });
		var bar = h('div', { class: 'apr-progress', hidden: true }, [h('span')]);
		var err = h('p', { class: 'apr-error', role: 'alert', hidden: true });
		var submit = h('button', { type: 'submit', class: 'apr-btn', text: T.submit });

		var photoChip = h('button', { type: 'button', class: 'apr-chip', onclick: function () { ppick.click(); } }, [icon('image', 16), T.addPhotos]);
		var linkChip = h('button', { type: 'button', class: 'apr-chip', 'aria-pressed': 'false', onclick: function () { setMode(mode === 'link' ? null : 'link'); } }, [icon('video', 16), T.videoLink]);
		var fileChip = h('button', { type: 'button', class: 'apr-chip', 'aria-pressed': 'false', onclick: function () { setMode(mode === 'file' ? null : 'file'); } }, [icon('upload', 16), T.videoUpload]);

		function showErr(msg) { err.hidden = !msg; err.textContent = msg || ''; }

		function setVideo(f) {
			video = f;
			vname.textContent = f ? f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB)' : '';
			vclear.hidden = !f;
			if (!f) { vpick.value = ''; }
		}
		function setMode(m) {
			mode = m;
			linkPane.hidden = m !== 'link';
			filePane.hidden = m !== 'file';
			linkChip.setAttribute('aria-pressed', m === 'link');
			fileChip.setAttribute('aria-pressed', m === 'file');
			linkChip.classList.toggle('apr-on', m === 'link');
			fileChip.classList.toggle('apr-on', m === 'file');
			if (m !== 'link') { link.value = ''; }
			if (m !== 'file') { setVideo(null); }
			if (m === 'link') { link.focus(); }
		}
		vpick.addEventListener('change', function () {
			var f = vpick.files && vpick.files[0];
			if (!f) { return; }
			if (f.size > C.maxMb * 1048576) { showErr(fmt(T.tooBig, C.maxMb)); vpick.value = ''; return; }
			showErr('');
			setVideo(f);
		});

		function drawThumbs() {
			thumbs.textContent = '';
			thumbs.hidden = !photos.length;
			photoHint.hidden = !photos.length;
			photos.forEach(function (p, idx) {
				thumbs.appendChild(h('div', { class: 'apr-thumb' }, [
					h('img', { src: p.url, alt: '' }),
					h('button', { type: 'button', class: 'apr-thumb-x', 'aria-label': T.remove, onclick: function () {
						URL.revokeObjectURL(p.url);
						photos.splice(idx, 1);
						drawThumbs();
					} }, [icon('close', 14)])
				]));
			});
			photoChip.classList.toggle('apr-on', photos.length > 0);
		}
		ppick.addEventListener('change', function () {
			var list = Array.prototype.slice.call(ppick.files || []);
			ppick.value = '';
			showErr('');
			list.forEach(function (f) {
				if (photos.length >= 4) { showErr(T.tooMany); return; }
				if (!IMG_OK.test(f.type) && !/\.(jpe?g|png|webp|gif)$/i.test(f.name)) { showErr(T.notImage); return; }
				if (f.size > C.maxImgMb * 1048576) { showErr(fmt(T.tooBig, C.maxImgMb)); return; }
				photos.push({ file: f, url: URL.createObjectURL(f) });
			});
			drawThumbs();
		});

		var form = h('form', { class: 'apr-composer', novalidate: true, onsubmit: function (e) {
			e.preventDefault();
			var rating = picker.value();
			var body = text.value.trim();
			var url = mode === 'link' ? link.value.trim() : '';
			if (!rating) { showErr(T.needRating); return; }
			if (!body && !url && !video && !photos.length) { showErr(T.needContent); return; }
			showErr('');

			var fd = new FormData();
			fd.append('course', slug);
			fd.append('rating', rating);
			fd.append('body', body);
			if (url) { fd.append('video_url', url); }
			if (video) { fd.append('video', video); }
			photos.forEach(function (p, idx) { fd.append('image' + idx, p.file); });

			submit.disabled = true; submit.textContent = T.posting;
			if (video || photos.length) { bar.hidden = false; bar.firstChild.style.width = '0%'; }
			request('POST', 'reviews', null, fd, function (p) { bar.firstChild.style.width = Math.round(p * 100) + '%'; }).then(function (data) {
				bar.hidden = true;
				photos.forEach(function (p) { URL.revokeObjectURL(p.url); });
				onPosted(data.item);
			}).catch(function (e2) {
				submit.disabled = false; submit.textContent = T.submit;
				bar.hidden = true;
				showErr(e2.message || T.error);
			});
		} }, [
			h('p', { class: 'apr-label', text: T.yourRating }),
			picker.node,
			text,
			h('div', { class: 'apr-actions' }, [h('div', { class: 'apr-chips' }, [photoChip, linkChip, fileChip]), submit]),
			ppick, thumbs, photoHint, linkPane, filePane, bar, err
		]);
		return form;
	}

	/* -------------------------------------------------------------- board */
	function Board(root, slug, opts) {
		opts = opts || {};
		var state = { page: 1, loading: false };
		var summaryBox = h('div', { class: 'apr-summary' });
		var actionBox = h('div', { class: 'apr-actionbox' });
		var status = h('p', { class: 'apr-status', role: 'status' });
		var feed = h('div', { class: 'apr-feed', 'aria-live': 'polite' });
		var more = h('button', { type: 'button', class: 'apr-more', hidden: true, text: T.loadMore, onclick: function () { state.page += 1; load(false); } });

		root.classList.add('apr-board');
		root.textContent = '';
		if (opts.split) {
			// Popup layout: rating summary on the left, reviews on the right.
			root.classList.add('apr-split');
			root.appendChild(h('aside', { class: 'apr-col-aside' }, [summaryBox]));
			root.appendChild(h('div', { class: 'apr-col-main' }, [status, actionBox, feed, more]));
		} else {
			root.appendChild(summaryBox);
			root.appendChild(status);
			root.appendChild(actionBox);
			root.appendChild(feed);
			root.appendChild(more);
		}

		var flashTimer = null;
		function flash(msg) {
			status.textContent = msg;
			clearTimeout(flashTimer);
			flashTimer = setTimeout(function () { status.textContent = ''; }, 7000);
		}

		function renderSummary(s) {
			summaryBox.textContent = '';
			if (!s || !s.count) {
				summaryBox.appendChild(h('p', { class: 'apr-nosum', text: T.empty }));
				return;
			}
			var left = h('div', { class: 'apr-sum-left' }, [
				h('div', { class: 'apr-avg', text: Number(s.avg).toFixed(1) }),
				stars(s.avg),
				h('div', { class: 'apr-count', text: s.count === 1 ? T.basedOnOne : fmt(T.basedOn, s.count) })
			]);
			var rows = h('div', { class: 'apr-dist' });
			for (var n = 5; n >= 1; n--) {
				var c = (s.dist && s.dist[n]) || 0;
				rows.appendChild(h('div', { class: 'apr-dist-row' }, [
					h('span', { class: 'apr-dist-n', text: String(n) }),
					h('span', { class: 'apr-dist-bar' }, [h('span', { style: 'width:' + (s.count ? (c / s.count * 100).toFixed(1) : 0) + '%' })]),
					h('span', { class: 'apr-dist-c', text: String(c) })
				]));
			}
			summaryBox.appendChild(left);
			summaryBox.appendChild(rows);
		}

		function renderAction(v) {
			actionBox.textContent = '';
			if (!v) { return; }
			if (v.canReview) {
				var composer = null;
				var toggle = h('button', { type: 'button', class: 'apr-btn', 'aria-expanded': 'false', onclick: function () {
					if (!composer) {
						// First click: build the form and leave it open.
						composer = buildComposer(slug, function () {
							flash(T.thanks);
							load(true);
						});
						actionBox.appendChild(composer);
						toggle.setAttribute('aria-expanded', 'true');
						composer.querySelector('textarea').focus();
						return;
					}
					composer.hidden = !composer.hidden;
					toggle.setAttribute('aria-expanded', composer.hidden ? 'false' : 'true');
					if (!composer.hidden) { composer.querySelector('textarea').focus(); }
				} }, [icon('star', 16), T.writeReview]);
				actionBox.appendChild(h('div', { class: 'apr-cta' }, [toggle, h('span', { class: 'apr-cta-note', text: T.verified + ' \u2713' })]));
				if (opts.openComposer) { toggle.click(); }
			} else if (v.hasReviewed) {
				actionBox.appendChild(h('p', { class: 'apr-note apr-note-ok' }, [icon('check', 16), T.alreadyDone]));
			} else if (!v.loggedIn) {
				actionBox.appendChild(h('p', { class: 'apr-note' }, [T.guestNote + ' ', h('a', { href: C.loginUrl, text: T.signIn })]));
			} else {
				actionBox.appendChild(h('p', { class: 'apr-note', text: T.notBought }));
			}
		}

		function reviewNode(item) {
			var node = h('article', { class: 'apr-review' + (item.featured ? ' apr-featured' : '') });
			node.appendChild(h('div', { class: 'apr-top' }, [
				h('span', { class: 'apr-avatar', 'aria-hidden': 'true', text: item.author.initials }),
				h('div', { class: 'apr-who' }, [
					h('span', { class: 'apr-name' }, [
						h('strong', { text: item.author.name }),
						h('span', { class: 'apr-verified', title: T.verified }, [icon('check', 12), T.verified]),
						item.featured ? h('span', { class: 'apr-badge', text: T.featured }) : null
					]),
					h('span', { class: 'apr-meta' }, [
						stars(item.rating),
						h('time', { class: 'apr-time', datetime: item.time, title: new Date(item.time).toLocaleString(), text: ago(item.time) })
					])
				]),
				item.canDelete ? h('button', { type: 'button', class: 'apr-iconbtn apr-danger', title: T.delete, 'aria-label': T.delete, onclick: function () { del(item, node); } }, [icon('trash', 16)]) : null
			]));
			if (item.pending) { node.appendChild(h('p', { class: 'apr-pending', text: T.pending })); }
			if (item.body) { node.appendChild(h('p', { class: 'apr-body', text: item.body })); }
			if (item.images && item.images.length) {
				var grid = h('div', { class: 'apr-imgs apr-imgs-' + item.images.length });
				item.images.forEach(function (u, idx) {
					grid.appendChild(h('button', { type: 'button', class: 'apr-imgbtn', 'aria-label': T.photoOf, onclick: function () { openLightbox(item.images, idx); } }, [
						h('img', { src: u, alt: T.photoOf, loading: 'lazy' })
					]));
				});
				node.appendChild(grid);
			}
			var vid = videoNode(item.video);
			if (vid) { node.appendChild(vid); }
			return node;
		}

		function del(item, node) {
			if (!window.confirm(T.confirmDelete)) { return; }
			node.classList.add('apr-busy');
			request('DELETE', 'reviews/' + item.id).then(function () {
				load(true);
			}).catch(function (e) {
				node.classList.remove('apr-busy');
				flash(e.message || T.error);
			});
		}

		function load(reset) {
			if (state.loading) { return; }
			if (reset) { state.page = 1; }
			state.loading = true;
			more.hidden = true;
			if (reset && !feed.children.length) { feed.appendChild(h('p', { class: 'apr-empty', text: T.loading })); }
			request('GET', 'reviews', { course: slug, page: state.page }).then(function (data) {
				state.loading = false;
				if (reset) {
					feed.textContent = '';
					renderSummary(data.summary);
					renderAction(data.viewer);
				}
				(data.items || []).forEach(function (it) { feed.appendChild(reviewNode(it)); });
				if (!feed.children.length) {
					feed.appendChild(h('p', { class: 'apr-empty', text: data.viewer && data.viewer.canReview ? T.emptyCta : T.empty }));
				}
				more.hidden = !data.hasMore;
			}).catch(function (e) {
				state.loading = false;
				if (reset) { feed.textContent = ''; }
				feed.appendChild(h('p', { class: 'apr-error', role: 'alert', text: e.message || T.error }));
			});
		}

		load(true);
		return { reload: function () { load(true); } };
	}

	/* ------------------------------------------------ reviews popup (course cards) */
	var modal = null;

	function closeModal(instant) {
		if (!modal) { return; }
		var m = modal;
		modal = null;
		document.removeEventListener('keydown', m.onKey, true);
		document.documentElement.classList.remove('apr-lock');
		m.overlay.classList.remove('apr-open');
		function remove() { if (m.overlay.parentNode) { m.overlay.parentNode.removeChild(m.overlay); } }
		if (instant === true) { remove(); } else { setTimeout(remove, 180); }
		if (instant !== true && m.last && m.last.focus) { m.last.focus(); }
	}

	function openModal(slug, title, trigger) {
		closeModal(true);
		var body = h('div', { class: 'apr-modal-body' });
		var closeBtn = h('button', { type: 'button', class: 'apr-iconbtn apr-modal-x', title: T.close, 'aria-label': T.close, onclick: closeModal }, [icon('close', 20)]);
		var dialog = h('div', { class: 'apr-modal', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'apr-modal-title', tabindex: '-1' }, [
			h('div', { class: 'apr-modal-head' }, [
				h('div', { class: 'apr-modal-headtext' }, [
					h('p', { class: 'apr-eyebrow', text: T.studentReviews }),
					h('h2', { class: 'apr-modal-title', id: 'apr-modal-title', text: title || T.reviewsFor })
				]),
				closeBtn
			]),
			body
		]);
		var overlay = h('div', { class: 'apr-modal-overlay', onmousedown: function (e) { if (e.target === overlay) { closeModal(); } } }, [dialog]);

		function onKey(e) {
			if (document.querySelector('.apr-lightbox')) { return; } // the photo viewer handles its own keys
			if (e.key === 'Escape') { e.stopPropagation(); closeModal(); return; }
			if (e.key !== 'Tab') { return; }
			var f = dialog.querySelectorAll('a[href],button:not([disabled]),textarea,input:not([type=hidden]),select,[tabindex]:not([tabindex="-1"])');
			var vis = Array.prototype.filter.call(f, function (n) { return n.offsetParent !== null; });
			if (!vis.length) { return; }
			var first = vis[0], last = vis[vis.length - 1];
			if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}

		modal = { overlay: overlay, onKey: onKey, last: trigger || document.activeElement };
		document.addEventListener('keydown', onKey, true);
		document.body.appendChild(overlay);
		document.documentElement.classList.add('apr-lock');
		requestAnimationFrame(function () { overlay.classList.add('apr-open'); });
		dialog.focus();
		Board(body, slug, { split: true });
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('[data-apr-reviews]');
		if (!btn) { return; }
		e.preventDefault();
		var title = btn.getAttribute('data-apr-title') || '';
		if (!title) {
			var card = btn.closest('article,.apl-card');
			var heading = card && card.querySelector('h3');
			title = heading ? heading.textContent : '';
		}
		openModal(btn.getAttribute('data-apr-reviews'), title, btn);
	});

	/* ------------------------------------------- floating button (dashboard) */
	function currentSlugFromHash() {
		var m = /^#\/([^\/?#]+)/.exec(window.location.hash || '');
		return m ? decodeURIComponent(m[1]) : '';
	}

	function mountFloating() {
		var courses = C.courses || [];
		if (!courses.length) { return; }
		var lastFocus = null;

		var body = h('div', { class: 'apr-panel-body' });
		var closeBtn = h('button', { type: 'button', class: 'apr-iconbtn', title: T.close, 'aria-label': T.close, onclick: close }, [icon('close', 20)]);
		var panel = h('div', { class: 'apr-panel', role: 'dialog', 'aria-modal': 'true', 'aria-label': T.reviewCourse, tabindex: '-1' }, [
			h('div', { class: 'apr-panel-head' }, [h('h2', { class: 'apr-title', text: T.reviewCourse }), closeBtn]),
			body
		]);
		var overlay = h('div', { class: 'apr-overlay', hidden: true, onclick: function (e) { if (e.target === overlay) { close(); } } }, [panel]);
		var fab = h('button', { type: 'button', class: 'apr-fab', 'aria-haspopup': 'dialog', onclick: open }, [icon('star', 20), h('span', { text: T.reviewCourse })]);

		function build() {
			body.textContent = '';
			var want = currentSlugFromHash();
			var pick = null;
			courses.forEach(function (c) { if (c.slug === want) { pick = c; } });
			if (!pick) { courses.forEach(function (c) { if (!pick && !c.reviewed) { pick = c; } }); }
			if (!pick) { pick = courses[0]; }

			var mount = h('div', { class: 'apr-panel-board' });
			if (courses.length > 1) {
				var sel = h('select', { class: 'apr-input apr-select', 'aria-label': T.chooseCourse, onchange: function () { Board(mount, sel.value, { openComposer: true }); } });
				courses.forEach(function (c) {
					sel.appendChild(h('option', { value: c.slug, text: c.title, selected: c.slug === pick.slug }));
				});
				body.appendChild(h('label', { class: 'apr-selectwrap' }, [h('span', { class: 'apr-label', text: T.chooseCourse }), sel]));
			} else {
				body.appendChild(h('p', { class: 'apr-course-name', text: pick.title }));
			}
			body.appendChild(mount);
			Board(mount, pick.slug, { openComposer: true });
		}

		function onKey(e) {
			if (e.key === 'Escape') { e.stopPropagation(); close(); return; }
			if (e.key !== 'Tab') { return; }
			var f = panel.querySelectorAll('a[href],button:not([disabled]),textarea,input:not([type=hidden]),select,[tabindex]:not([tabindex="-1"])');
			var vis = Array.prototype.filter.call(f, function (n) { return n.offsetParent !== null; });
			if (!vis.length) { return; }
			var first = vis[0], last = vis[vis.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}

		function open() {
			lastFocus = document.activeElement;
			build();
			overlay.hidden = false;
			document.documentElement.classList.add('apr-lock');
			document.addEventListener('keydown', onKey, true);
			requestAnimationFrame(function () { overlay.classList.add('apr-open'); panel.focus(); });
		}
		function close() {
			overlay.classList.remove('apr-open');
			document.documentElement.classList.remove('apr-lock');
			document.removeEventListener('keydown', onKey, true);
			setTimeout(function () { overlay.hidden = true; }, 200);
			if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
		}

		document.body.appendChild(fab);
		document.body.appendChild(overlay);
	}

	/* ------------------------------------------------------ shortcode mounts */
	function mountPages() {
		Array.prototype.forEach.call(document.querySelectorAll('.apr-mount[data-apr-course]'), function (n) {
			if (n.getAttribute('data-apr-ready')) { return; }
			n.setAttribute('data-apr-ready', '1');
			var slug = n.getAttribute('data-apr-course');
			n.appendChild(h('h2', { class: 'apr-title apr-title-page', text: T.studentReviews }));
			var inner = h('div');
			n.appendChild(inner);
			Board(inner, slug);
		});
	}

	function start() {
		if (C.floating) { mountFloating(); }
		mountPages();
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); }
	else { start(); }
})();
