/* Pencarian melayang: buka/tutup, tutup saat klik di luar atau tekan Esc, dan tetap di dalam layar. */
(function () {
	'use strict';
	var wrap = document.querySelector('.ak-sd');
	if (!wrap) return;
	var btn = wrap.querySelector('.ak-sd__btn'), pop = wrap.querySelector('.ak-sd__pop'), input = pop.querySelector('input[type="search"]');

	function place() {
		pop.style.setProperty('--ak-shift', '0px');
		var r = pop.getBoundingClientRect(), vw = document.documentElement.clientWidth, pad = 10, shift = 0;
		if (r.right > vw - pad) shift = r.right - (vw - pad);
		if (r.left - shift < pad) shift = r.left - pad;
		pop.style.setProperty('--ak-shift', (-shift) + 'px');
	}
	function open() { pop.hidden = false; btn.setAttribute('aria-expanded', 'true'); wrap.classList.add('is-open'); place(); setTimeout(function () { input.focus(); }, 30); }
	function close() { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); wrap.classList.remove('is-open'); }
	btn.addEventListener('click', function (e) { e.stopPropagation(); pop.hidden ? open() : close(); });
	document.addEventListener('click', function (e) { if (!pop.hidden && !wrap.contains(e.target)) close(); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { close(); btn.focus(); } });
	window.addEventListener('resize', function () { if (!pop.hidden) place(); });
})();
