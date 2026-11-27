/* Glass Bookmarks live search. Created by Dulal Das. */
(function () {
	'use strict';
	document.addEventListener('input', function (e) {
		var el = e.target;
		if (!el.classList || !el.classList.contains('gbm-search')) { return; }
		var v = el.value.toLowerCase();
		el.parentNode.querySelectorAll('.gbm-card').forEach(function (c) {
			c.style.display = c.textContent.toLowerCase().indexOf(v) > -1 ? '' : 'none';
		});
	});
})();
