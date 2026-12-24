(function () {
	function placeButton() {
		var root = document.getElementById('ea11y-root');
		if (!root || !root.shadowRoot) {
			return;
		}

		var btn = root.shadowRoot.querySelector('.ea11y-widget-open-button');
		if (!btn) {
			return;
		}

		if (btn.style.getPropertyValue('left') === '24px' && btn.style.getPropertyValue('right') === 'auto') {
			return;
		}

		btn.style.setProperty('right', 'auto', 'important');
		btn.style.setProperty('left', '24px', 'important');
	}

	function watch() {
		placeButton();

		var root = document.getElementById('ea11y-root');
		if (!root || !root.shadowRoot || root.shadowRoot.__travelizA11yLeft) {
			return;
		}

		root.shadowRoot.__travelizA11yLeft = true;
		new MutationObserver(placeButton).observe(root.shadowRoot, {
			attributes: true,
			childList: true,
			subtree: true,
			attributeFilter: ['style', 'class']
		});
	}

	watch();
	document.addEventListener('DOMContentLoaded', watch);
	window.addEventListener('load', watch);
	setTimeout(watch, 400);
	setTimeout(watch, 1200);
})();
