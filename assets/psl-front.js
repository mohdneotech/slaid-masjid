/* Slaid Utama Masjid — stand-alone slider for [slaid_masjid]. No dependencies.
 * Fade transition, autoplay (paused on hover/focus and for prefers-reduced-motion), dots, arrows, swipe, pause button,
 * keyboard (left/right while focused inside), inactive slides hidden from screen readers and tab order. */
(function () {
	'use strict';
	document.querySelectorAll('.psl-hero').forEach(function (root) {
		var items = Array.prototype.slice.call(root.querySelectorAll('.psl-item'));
		var dots = Array.prototype.slice.call(root.querySelectorAll('.psl-dot'));
		if (items.length < 2) { return; }
		var cur = 0, timer = null, hover = false;
		var interval = parseInt(root.getAttribute('data-psl-interval'), 10) || 7000;
		var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var paused = reduce;
		var pauseBtn = root.querySelector('.psl-pause');

		function focusables(el) { return el.querySelectorAll('a, button, input, select, textarea, [tabindex]'); }
		function show(i) {
			cur = (i + items.length) % items.length;
			items.forEach(function (it, k) {
				var on = k === cur;
				it.classList.toggle('is-active', on);
				if (on) { it.removeAttribute('aria-hidden'); } else { it.setAttribute('aria-hidden', 'true'); }
				Array.prototype.forEach.call(focusables(it), function (a) { if (on) { a.removeAttribute('tabindex'); } else { a.setAttribute('tabindex', '-1'); } });
			});
			dots.forEach(function (d, k) { d.classList.toggle('is-active', k === cur); if (k === cur) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); } });
		}
		function stop() { if (timer) { clearInterval(timer); timer = null; } }
		function start() { stop(); if (!paused && !hover) { timer = setInterval(function () { show(cur + 1); }, interval); } }
		function paint() {
			if (!pauseBtn) { return; }
			pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
			pauseBtn.setAttribute('aria-label', paused ? 'Main slaid' : 'Jeda slaid');
			pauseBtn.innerHTML = '<i class="fa-solid ' + (paused ? 'fa-play' : 'fa-pause') + '" aria-hidden="true"></i>';
		}

		var prev = root.querySelector('.psl-prev'), next = root.querySelector('.psl-next');
		if (prev) { prev.addEventListener('click', function () { show(cur - 1); start(); }); }
		if (next) { next.addEventListener('click', function () { show(cur + 1); start(); }); }
		dots.forEach(function (d) { d.addEventListener('click', function () { show(parseInt(d.getAttribute('data-psl-to'), 10)); start(); }); });
		if (pauseBtn) { pauseBtn.addEventListener('click', function () { paused = !paused; paint(); start(); }); }

		root.addEventListener('mouseenter', function () { hover = true; stop(); });
		root.addEventListener('mouseleave', function () { hover = false; start(); });
		root.addEventListener('focusin', function () { hover = true; stop(); });
		root.addEventListener('focusout', function (e) { if (!root.contains(e.relatedTarget)) { hover = false; start(); } });
		root.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { show(cur - 1); } else if (e.key === 'ArrowRight') { show(cur + 1); }
		});

		// swipe
		var x0 = null, y0 = null;
		root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
		root.addEventListener('touchend', function (e) {
			if (x0 === null) { return; }
			var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
			if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) { show(cur + (dx < 0 ? 1 : -1)); start(); }
			x0 = y0 = null;
		}, { passive: true });

		document.addEventListener('visibilitychange', function () { if (document.hidden) { stop(); } else { start(); } });

		show(0); paint(); start();
	});
})();
