(function () {
	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function placeBox() {
		var cfg = window.travelizSchemaAi || {};
		var box = document.getElementById('traveliz-schema-ai');
		if (!box || cfg.userOrdered) {
			return;
		}
		var importer = document.getElementById('my-acf-ai-importer-box');
		if (importer && importer.parentNode) {
			importer.parentNode.insertBefore(box, importer.nextSibling);
			return;
		}
		var editor = document.getElementById('postdivrich') || document.getElementById('postdiv');
		if (editor && editor.parentNode) {
			editor.parentNode.insertBefore(box, editor.nextSibling);
		}
	}

	function setStatus(text, isError) {
		var status = document.getElementById('traveliz-schema-ai-status');
		if (!status) {
			return;
		}
		status.textContent = text;
		status.style.color = isError ? '#b32d2e' : '#1d2327';
	}

	ready(function () {
		placeBox();
		var tries = 0;
		var timer = window.setInterval(function () {
			placeBox();
			tries += 1;
			if (tries >= 10 || document.getElementById('my-acf-ai-importer-box')) {
				window.clearInterval(timer);
				placeBox();
			}
		}, 200);

		var button = document.getElementById('traveliz-schema-ai-import');
		if (!button) {
			return;
		}
		button.addEventListener('click', function () {
			var cfg = window.travelizSchemaAi || {};
			var field = document.getElementById('traveliz-schema-ai-json');
			var body = new FormData();
			body.append('action', 'traveliz_schema_ai_import');
			body.append('nonce', cfg.nonce || '');
			body.append('post_id', String(cfg.postId || ''));
			body.append('json', field ? field.value : '');
			button.disabled = true;
			fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (res) { return res.json(); })
				.then(function (data) {
					button.disabled = false;
					if (!data || !data.success) {
						setStatus((data && data.data && data.data.message) || 'Не удалось импортировать JSON.', true);
						return;
					}
					if (field && typeof data.data.json === 'string') {
						field.value = data.data.json;
					}
					setStatus(data.data.message || 'Схема сохранена.', false);
				})
				.catch(function () {
					button.disabled = false;
					setStatus('Не удалось импортировать JSON.', true);
				});
		});
	});
})();
