/* Panel keranjang dari kanan: buka saat ikon keranjang diklik, tutup dengan X, klik latar, atau Esc. */
(function () {
	'use strict';
	var panel = document.getElementById('ak-cartpanel');
	if (!panel) return;
	var box = panel.querySelector('.ak-cartpanel__box'), lastFocus = null;

	function open() {
		lastFocus = document.activeElement;
		panel.hidden = false; panel.setAttribute('aria-hidden', 'false');
		requestAnimationFrame(function () { panel.classList.add('is-open'); });
		document.documentElement.classList.add('ak-cart-open');
		setTimeout(function () { box.focus(); }, 30);
	}
	function close() {
		panel.classList.remove('is-open'); panel.setAttribute('aria-hidden', 'true');
		document.documentElement.classList.remove('ak-cart-open');
		setTimeout(function () { if (!panel.classList.contains('is-open')) panel.hidden = true; }, 320);
		if (lastFocus && lastFocus.focus) lastFocus.focus();
	}
	document.addEventListener('click', function (e) {
		var link = e.target.closest('.ct-header-cart a.ct-cart-item, [data-id="cart"] a.ct-cart-item');
		if (link) { e.preventDefault(); e.stopPropagation(); open(); return; }
		var akun = e.target.closest('a.ct-account-item[href*="account-modal"], a.ct-header-account[href*="account-modal"]');
		if (akun) { e.preventDefault(); e.stopPropagation(); window.location.href = (window.AK_AKUN_URL || '/my-account/'); return; }
		if (e.target.closest('[data-ak-close]')) close();
	}, true);
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panel.classList.contains('is-open')) close(); });
	/* setelah produk ditambahkan (AJAX), buka panel agar pengunjung melihat keranjangnya */
	if (window.jQuery) window.jQuery(document.body).on('added_to_cart', function () { if (!panel.classList.contains('is-open')) open(); });
})();
