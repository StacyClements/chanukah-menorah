/* Chanukah Menorah settings page: switch the preview between nights. */
(function () {
	'use strict';
	var wrap = document.getElementById('cmnr-preview');
	var pick = document.getElementById('cmnr-preview-night');
	var again = document.getElementById('cmnr-preview-replay');
	if (!wrap || !pick) { return; }
	function el() { return wrap.querySelector('.cmnr'); }
	function show(n) {
		var m = el();
		if (m && m._cmnr) { m._cmnr.apply(n); }
	}
	pick.addEventListener('change', function () { show(parseInt(pick.value, 10) || 0); });
	if (again) {
		again.addEventListener('click', function () {
			// Re-insert the menorah so the CSS lighting animation plays from the start.
			var m = el();
			if (!m) { return; }
			var parent = m.parentNode, next = m.nextSibling;
			parent.removeChild(m);
			void parent.offsetWidth;
			parent.insertBefore(m, next);
		});
	}
}());
