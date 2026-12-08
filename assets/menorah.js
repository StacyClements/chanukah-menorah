/* Chanukah Menorah: works out tonight's candles from the visitor's own clock. Tiny, dependency-free. */
(function () {
	'use strict';
	var KEY = 'cmnrHidden';

	function dayNumber(y, m, d) { return Math.round(Date.UTC(y, m, d) / 864e5); }

	function parseDay(s) {
		var p = String(s).split('-');
		return p.length === 3 ? dayNumber(+p[0], +p[1] - 1, +p[2]) : NaN;
	}

	// Same rules as cmnr_night_on() in PHP, using the visitor's local date and time.
	function nightFor(cfg, now) {
		if (cfg.force >= 0) { return Math.min(8, cfg.force); }
		var today = dayNumber(now.getFullYear(), now.getMonth(), now.getDate());
		var mins = now.getHours() * 60 + now.getMinutes();
		var evening = cfg.timing !== 'date' && mins < cfg.switch;
		for (var i = 0; i < cfg.starts.length; i++) {
			var n = today - parseDay(cfg.starts[i]) + (evening ? 0 : 1);
			if (n >= 1 && n <= 8) { return n; }
		}
		return 0;
	}

	function setOrder(g, order) {
		g.setAttribute('class', g.getAttribute('class').replace(/\s*\b(is-lit|is-empty|cmnr-o\d)\b/g, '') + (order === '' ? '' : ' ' + order));
	}

	// Light the shammash, then candles newest (leftmost) first. Slots count from the right.
	function apply(el, cfg, night) {
		var lit = night > 0;
		Array.prototype.forEach.call(el.querySelectorAll('.cmnr__slot'), function (g) {
			var slot = g.getAttribute('data-slot');
			if (!lit) { setOrder(g, ''); return; }
			if (slot === 's') { setOrder(g, 'is-lit cmnr-o0'); return; }
			var k = parseInt(slot, 10);
			setOrder(g, k <= night ? 'is-lit cmnr-o' + (night - k + 1) : 'is-empty');
		});
		el.classList.toggle('is-unlit', !lit);
		for (var i = 1; i <= 8; i++) { el.classList.toggle('cmnr--n' + i, i === night); }
		el.classList.toggle('is-off', !lit && cfg.outside === 'hide' && !el.classList.contains('cmnr--preview'));
		var art = el.querySelector('.cmnr__art');
		if (art) { art.setAttribute('aria-label', lit ? String(cfg.label).replace('%d', night) : cfg.unlit); }
		var cap = el.querySelector('.cmnr__night');
		if (cap) { cap.textContent = lit ? String(cfg.caption).replace('%d', night) : ''; }
		el.setAttribute('data-night', String(night));
	}

	// The corner and the banner each remember their own ×, so hiding one keeps the other.
	function hiddenThisVisit(which) {
		try { return window.sessionStorage.getItem(KEY + '-' + which) === '1'; } catch (e) { return false; }
	}

	function setup(el) {
		var cfg;
		try { cfg = JSON.parse(el.getAttribute('data-cmnr')); } catch (e) { return; }
		if (!cfg || !cfg.starts) { return; }

		// Banner printed in the footer (theme without wp_body_open): move it to the top.
		if (el.classList.contains('cmnr--banner') && document.body && el.parentNode === document.body && document.body.firstChild !== el) {
			document.body.insertBefore(el, document.body.firstChild);
		}
		var which = el.getAttribute('data-cmnr-closable') === 'banner' ? 'banner' : 'corner';
		if (el.hasAttribute('data-cmnr-closable') && hiddenThisVisit(which)) {
			el.classList.add('is-hidden');
			return;
		}
		var close = el.querySelector('.cmnr__close');
		if (close) {
			close.addEventListener('click', function () {
				el.classList.add('is-hidden');
				try { window.sessionStorage.setItem(KEY + '-' + which, '1'); } catch (e) {}
			});
		}

		// Click (or Enter/Space) on the menorah: play the placing and lighting again.
		var replay = el.querySelector('.cmnr__replay');
		if (replay) {
			replay.addEventListener('click', function () {
				if (el.classList.contains('is-unlit')) { return; }
				el.classList.add('is-replay');
				void el.offsetWidth; // Let the browser drop the animations so they start over.
				el.classList.remove('is-replay');
			});
		}

		var night = nightFor(cfg, new Date());
		if (String(night) !== el.getAttribute('data-night')) { apply(el, cfg, night); }
		el._cmnr = { cfg: cfg, apply: function (n) { apply(el, cfg, n); } };

		// If the page stays open past the evening switch (or midnight), catch up once a minute.
		if (cfg.force < 0) {
			setInterval(function () {
				var n = nightFor(cfg, new Date());
				if (String(n) !== el.getAttribute('data-night')) { apply(el, cfg, n); }
			}, 60000);
		}
	}

	Array.prototype.forEach.call(document.querySelectorAll('.cmnr[data-cmnr]'), setup);
}());
