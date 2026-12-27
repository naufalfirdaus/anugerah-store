/* Slider tanpa pustaka, berputar tanpa ujung (infinite):
 * - banner utama: otomatis tiap 6 detik, titik, panah
 * - baris produk/kategori: panah, geser jari/trackpad
 * Cara kerja: slide asli diapit klon di kedua sisi; setelah geseran selesai di area klon,
 * posisi dilompatkan (tanpa animasi) ke slide asli yang sama, jadi pengguna tidak pernah menabrak ujung. */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var PREV = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>';
	var NEXT = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>';

	function btn(cls, label, svg) {
		var b = document.createElement('button');
		b.type = 'button'; b.className = 'ak-sl__nav ' + cls; b.setAttribute('aria-label', label); b.innerHTML = svg;
		return b;
	}
	function wrap(track, extra) {
		var box = document.createElement('div');
		box.className = 'ak-sl ' + (extra || '');
		track.parentNode.insertBefore(box, track); box.appendChild(track);
		track.classList.add('ak-sl__track');
		return box;
	}
	function clone(el) {
		var c = el.cloneNode(true);
		c.setAttribute('aria-hidden', 'true'); c.inert = true; c.classList.add('ak-sl__clone');
		c.querySelectorAll('[id]').forEach(function (n) { n.removeAttribute('id'); });
		return c;
	}
	/* pindah posisi tanpa animasi dan tanpa memicu snap */
	function jump(track, left) {
		track.style.scrollSnapType = 'none'; track.style.scrollBehavior = 'auto';
		track.scrollLeft = left;
		requestAnimationFrame(function () { requestAnimationFrame(function () { track.style.scrollSnapType = ''; track.style.scrollBehavior = ''; }); });
	}
	function onScrollEnd(el, fn) {
		if ('onscrollend' in window) { el.addEventListener('scrollend', fn); return; }
		var t; el.addEventListener('scroll', function () { clearTimeout(t); t = setTimeout(fn, 140); }, { passive: true });
	}
	var smooth = function () { return reduce ? 'auto' : 'smooth'; };

	/* ---------- baris produk / kategori ---------- */
	function rowSlider(track) {
		var box = wrap(track, 'ak-sl--row');
		var reals = Array.prototype.slice.call(track.children), N = reals.length, K = Math.min(4, N);
		var prev = btn('ak-sl__prev', 'Sebelumnya', PREV), next = btn('ak-sl__next', 'Berikutnya', NEXT);
		box.appendChild(prev); box.appendChild(next);
		track.setAttribute('tabindex', '0');

		function unit() {
			/* jarak antar kartu dengan presisi desimal (offsetWidth dibulatkan sehingga batas klon meleset) */
			if (reals.length > 1) { var d = reals[1].getBoundingClientRect().left - reals[0].getBoundingClientRect().left; if (d > 0) return d; }
			var gap = parseFloat(getComputedStyle(track).columnGap) || 0; return reals[0].getBoundingClientRect().width + gap;
		}
		function perView() { return Math.max(1, Math.round(track.clientWidth / unit())); }

		if (N <= 4) { /* terlalu sedikit untuk diputar: panah hanya bila perlu */
			var upd = function () {
				var max = track.scrollWidth - track.clientWidth - 2;
				box.classList.toggle('ak-sl--static', max <= 0);
				prev.disabled = track.scrollLeft <= 2; next.disabled = track.scrollLeft >= max;
			};
			prev.addEventListener('click', function () { track.scrollBy({ left: -perView() * unit(), behavior: smooth() }); });
			next.addEventListener('click', function () { track.scrollBy({ left: perView() * unit(), behavior: smooth() }); });
			track.addEventListener('scroll', function () { requestAnimationFrame(upd); }, { passive: true });
			window.addEventListener('resize', upd); upd(); return;
		}

		reals.slice(-K).forEach(function (el) { track.insertBefore(clone(el), reals[0]); });
		reals.slice(0, K).forEach(function (el) { track.appendChild(clone(el)); });

		function normalize() {
			var u = unit(), s = K * u, L = N * u, x = track.scrollLeft;
			if (x < s - 3) jump(track, x + L); else if (x >= s + L - 3) jump(track, x - L);
		}
		onScrollEnd(track, normalize);
		prev.addEventListener('click', function () { track.scrollBy({ left: -perView() * unit(), behavior: smooth() }); });
		next.addEventListener('click', function () { track.scrollBy({ left: perView() * unit(), behavior: smooth() }); });
		window.addEventListener('resize', function () { jump(track, K * unit()); });
		jump(track, K * unit());
	}

	/* ---------- banner utama ---------- */
	function heroSlider() {
		var first = document.querySelector('.ak-banner');
		if (!first) return;
		var slides = [], n = first;
		while (n && n.classList && n.classList.contains('ak-banner')) { slides.push(n); n = n.nextElementSibling; }
		var N = slides.length;
		if (N < 2) return;

		var box = document.createElement('div');
		box.className = 'ak-sl ak-sl--hero';
		box.setAttribute('role', 'region'); box.setAttribute('aria-roledescription', 'carousel'); box.setAttribute('aria-label', 'Banner utama');
		var track = document.createElement('div'); track.className = 'ak-sl__track';
		first.parentNode.insertBefore(box, first); box.appendChild(track);
		slides.forEach(function (s, i) {
			s.classList.add('ak-slide'); s.setAttribute('role', 'group'); s.setAttribute('aria-roledescription', 'slide');
			s.setAttribute('aria-label', (i + 1) + ' dari ' + N); track.appendChild(s);
		});
		track.insertBefore(clone(slides[N - 1]), slides[0]);   /* p = 0 : klon slide terakhir */
		track.appendChild(clone(slides[0]));                   /* p = N + 1 : klon slide pertama */

		var prev = btn('ak-sl__prev', 'Banner sebelumnya', PREV), next = btn('ak-sl__next', 'Banner berikutnya', NEXT);
		var dots = document.createElement('div'); dots.className = 'ak-sl__dots';
		for (var i = 0; i < N; i++) (function (r) {
			var d = document.createElement('button'); d.type = 'button'; d.className = 'ak-sl__dot'; d.setAttribute('aria-label', 'Ke banner ' + (r + 1));
			d.addEventListener('click', function () { toPos(r + 1); restart(); }); dots.appendChild(d);
		})(i);
		box.appendChild(prev); box.appendChild(next); box.appendChild(dots);

		function w() { return Math.max(1, track.clientWidth); }
		function pos() { return Math.round(track.scrollLeft / w()); }
		function toPos(p) { track.scrollTo({ left: p * w(), behavior: smooth() }); }
		function mark() {
			var r = ((pos() - 1) % N + N) % N, k = dots.children;
			for (var j = 0; j < k.length; j++) { k[j].classList.toggle('is-active', j === r); k[j].setAttribute('aria-current', j === r ? 'true' : 'false'); }
		}
		track.addEventListener('scroll', function () { requestAnimationFrame(mark); }, { passive: true });
		onScrollEnd(track, function () {
			var p = pos();
			if (p <= 0) jump(track, N * w()); else if (p >= N + 1) jump(track, w());
			mark();
		});
		prev.addEventListener('click', function () { toPos(pos() - 1); restart(); });
		next.addEventListener('click', function () { toPos(pos() + 1); restart(); });
		window.addEventListener('resize', function () { jump(track, Math.min(Math.max(pos(), 1), N) * w()); });

		var timer = null;
		function stop() { if (timer) { clearInterval(timer); timer = null; } }
		function start() { if (reduce || timer) return; timer = setInterval(function () { toPos(pos() + 1); }, 6000); }
		function restart() { stop(); start(); }
		box.addEventListener('mouseenter', stop); box.addEventListener('mouseleave', start);
		box.addEventListener('focusin', stop); box.addEventListener('focusout', start);
		document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
		jump(track, w()); mark(); start();
	}

	function init() {
		heroSlider();
		document.querySelectorAll('.ak-slide-me ul.products, .ak-slide-me.ak-cats').forEach(rowSlider);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
