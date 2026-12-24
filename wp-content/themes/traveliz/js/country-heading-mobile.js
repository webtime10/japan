(function () {
	var mq = window.matchMedia('(max-width: 950px)');
	var pendingClass = 'country-heading-pending';

	function markPending() {
		if (mq.matches) {
			document.documentElement.classList.add(pendingClass);
		}
	}

	function placeHeadings() {
		try {
			var mobile = mq.matches;
			var rows = document.querySelectorAll('.short-text-and-video .into-text-and-1');

			for (var i = 0; i < rows.length; i++) {
				var row = rows[i];
				var photo = row.querySelector(':scope > .photo-container-1');
				var text = row.querySelector(':scope > .text-end');
				if (!photo || !text) {
					continue;
				}

				var heading = row.querySelector(':scope > h2') || text.querySelector(':scope > h2');
				if (!heading) {
					continue;
				}

				if (mobile) {
					if (heading.parentElement !== row || heading.nextElementSibling !== photo) {
						row.insertBefore(heading, photo);
					}
				} else if (heading.parentElement !== text || text.firstElementChild !== heading) {
					text.insertBefore(heading, text.firstChild);
				}
			}
		} finally {
			document.documentElement.classList.remove(pendingClass);
		}
	}

	function start() {
		placeHeadings();
		window.setTimeout(function () {
			document.documentElement.classList.remove(pendingClass);
		}, 1500);
	}

	markPending();

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}

	if (typeof mq.addEventListener === 'function') {
		mq.addEventListener('change', placeHeadings);
	} else if (typeof mq.addListener === 'function') {
		mq.addListener(placeHeadings);
	}
})();
