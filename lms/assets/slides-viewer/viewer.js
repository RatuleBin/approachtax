/**
 * Private slide viewer. Runs inside an iframe in the student dashboard.
 *
 * The PowerPoint is requested from /wp-json/approach/v1/file (signed-in + enrolled students only), kept in memory
 * and drawn slide by slide with the bundled pptx-preview library. No third-party viewer, no file address, no
 * download button. The dashboard page (same origin) supplies the REST address and nonce through window.ApproachWP.
 */
(function () {
	'use strict';

	var RENDER_W = 1280; // slides are laid out at this width, then scaled to fit the frame
	var params = new URLSearchParams(window.location.search);
	var course = params.get('course') || '';
	var lesson = params.get('lesson') || '';

	function $(id) { return document.getElementById(id); }
	var prevBtn = $('prev'), nextBtn = $('next'), fsBtn = $('fs'), count = $('count');
	var area = $('area'), holder = $('holder'), stage = $('stage'), msg = $('msg');

	var cfg = {};
	try {
		if (window.parent && window.parent !== window && window.parent.ApproachWP) { cfg = window.parent.ApproachWP; }
	} catch (e) { /* cross-origin parent: no config */ }

	var previewer = null, total = 0, index = 0, slideH = 0, drawToken = 0;

	function generic() { return 'This material could not be loaded. Please refresh the page and try again.'; }

	function fail(adminText) {
		msg.textContent = cfg.isAdmin && adminText ? 'Admin note: ' + adminText : generic();
		msg.hidden = false;
		holder.style.display = 'none';
		count.textContent = 'Could not load';
		prevBtn.disabled = true;
		nextBtn.disabled = true;
	}

	/* Scale the laid-out slide so the whole slide is visible in the frame. */
	function fit() {
		if (!slideH) { return; }
		var cs = window.getComputedStyle(area);
		var w = area.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
		var h = area.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
		var s = Math.max(0.05, Math.min(w / RENDER_W, h / slideH));
		stage.style.width = RENDER_W + 'px';
		stage.style.height = slideH + 'px';
		stage.style.transform = 'scale(' + s + ')';
		holder.style.width = Math.floor(RENDER_W * s) + 'px';
		holder.style.height = Math.floor(slideH * s) + 'px';
	}

	/* A drawn slide that has no content at all is the "white slide" students see: draw it again (images, fonts and
	   charts sometimes are not ready the first time, or the frame was hidden/zero-sized while drawing). */
	function hasContent() {
		var w = stage.querySelector('.pptx-preview-slide-wrapper');
		return !!(w && w.querySelector('.slide-wrapper > *, .slide-layout-wrapper > *, .slide-master-wrapper > *'));
	}

	function draw(i) {
		try { previewer.renderSingleSlide(i); } catch (e) { if (window.console) { console.warn('slide draw failed', e); } }
	}

	function show(i, retry) {
		index = Math.max(0, Math.min(total - 1, i));
		var token = ++drawToken;
		draw(index);
		count.textContent = 'Slide ' + (index + 1) + ' of ' + total;
		prevBtn.disabled = index <= 0;
		nextBtn.disabled = index >= total - 1;
		fit();
		if (!retry) {
			/* Once fonts and pictures have arrived, draw the same slide once more if it came out empty. */
			var ready = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();
			ready.then(function () {
				if (token !== drawToken) { return; }
				var imgs = Array.prototype.slice.call(stage.querySelectorAll('img')).filter(function (im) { return !im.complete; });
				return Promise.all(imgs.map(function (im) { return new Promise(function (r) { im.addEventListener('load', r); im.addEventListener('error', r); }); }));
			}).then(function () {
				if (token !== drawToken) { return; }
				if (!hasContent()) { show(index, true); }
			});
		}
	}

	function go(d) { if (previewer && total) { show(index + d); } }

	/* ------------------------------------------------------------ load */
	function start() {
		if (!window.pptxPreview || !window.pptxPreview.init) { fail('the slide viewer files (plugin assets/slides-viewer) could not be loaded. Re-upload the plugin.'); return; }
		if (!cfg.rest || !course || !lesson) { fail('the viewer was opened outside the student dashboard.'); return; }

		var url = cfg.rest + 'file?format=pptx&course=' + encodeURIComponent(course) + '&lesson=' + encodeURIComponent(lesson);
		fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-WP-Nonce': cfg.nonce } })
			.then(function (res) {
				if (!res.ok) {
					return res.json().catch(function () { return {}; }).then(function (j) {
						var e = new Error((j && j.message) || 'http');
						e.http = true;
						throw e;
					});
				}
				return res.arrayBuffer();
			})
			.then(function (buf) {
				previewer = window.pptxPreview.init(stage, { width: RENDER_W });
				return previewer.load(buf);
			})
			.then(function (pptx) {
				total = previewer.slideCount || 0;
				if (!total || !pptx || !pptx.width) { throw new Error('no slides found'); }
				slideH = pptx.height * (RENDER_W / pptx.width);
				holder.classList.add('ready');
				show(0);
			})
			.catch(function (err) {
				var m = err && err.message ? err.message : '';
				fail(err && err.http
					? (m === 'http' ? 'the server refused the file request (not signed in, not enrolled, or lesson not found).' : m)
					: 'this PowerPoint could not be displayed (' + (m || 'unknown error') + '). Re-save it as .pptx, or upload a PDF export instead.');
			});
	}

	/* ------------------------------------------------------- controls */
	prevBtn.addEventListener('click', function () { go(-1); });
	nextBtn.addEventListener('click', function () { go(1); });

	document.addEventListener('keydown', function (e) {
		var k = e.key;
		if (k === 'ArrowRight' || k === 'ArrowDown' || k === 'PageDown' || k === ' ') { go(1); e.preventDefault(); }
		else if (k === 'ArrowLeft' || k === 'ArrowUp' || k === 'PageUp') { go(-1); e.preventDefault(); }
		else if (k === 'Home') { go(-index); e.preventDefault(); }
		else if (k === 'End') { go(total); e.preventDefault(); }
		else if ((e.ctrlKey || e.metaKey) && (k === 's' || k === 'p' || k === 'S' || k === 'P')) { e.preventDefault(); }
	});

	var touchX = null;
	area.addEventListener('touchstart', function (e) { touchX = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
	area.addEventListener('touchend', function (e) {
		if (touchX === null || !e.changedTouches.length) { return; }
		var dx = e.changedTouches[0].clientX - touchX;
		touchX = null;
		if (Math.abs(dx) > 50) { go(dx < 0 ? 1 : -1); }
	}, { passive: true });

	if (document.fullscreenEnabled) {
		fsBtn.hidden = false;
		fsBtn.addEventListener('click', function () {
			if (document.fullscreenElement) { document.exitFullscreen(); }
			else { document.documentElement.requestFullscreen().catch(function () {}); }
		});
		document.addEventListener('fullscreenchange', function () {
			fsBtn.textContent = document.fullscreenElement ? 'Exit full screen' : 'Full screen';
			fit();
		});
	}

	var raf = 0;
	var lastW = 0;
	function refit() {
		cancelAnimationFrame(raf);
		raf = requestAnimationFrame(function () {
			var w = area.clientWidth;
			fit();
			if (previewer && total && lastW < 2 && w >= 2) { show(index, true); } // frame was hidden while the slide was drawn
			lastW = w;
		});
	}
	document.addEventListener('visibilitychange', function () { if (!document.hidden && previewer && total) { show(index, true); } });
	if (window.ResizeObserver) { new ResizeObserver(refit).observe(area); }
	window.addEventListener('resize', refit);

	/* Same protections as the private PDF viewer: no right-click menu, selecting or dragging. */
	['contextmenu', 'selectstart', 'dragstart', 'copy', 'cut'].forEach(function (ev) {
		document.addEventListener(ev, function (e) { e.preventDefault(); });
	});

	start();
})();
