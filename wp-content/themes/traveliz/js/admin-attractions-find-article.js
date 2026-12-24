(function ($) {
	'use strict';

	function layoutOf($el) {
		return $el.closest('.layout[data-layout="s_flexibol_attractions_slider"]');
	}

	function blockTitle($button) {
		var $layout = layoutOf($button);
		return $.trim($layout.find('.acf-field[data-name="s_flexibol_attractions_title"] input').first().val() || '');
	}

	function searchTitle($button) {
		var $field = $button.closest('.acf-field');
		if ($field.is('[data-name="s_flexibol_attractions_article_url"]')) {
			return blockTitle($button);
		}
		var $row = $button.closest('.acf-row');
		var cardTitle = '';
		if ($row.length && !$row.hasClass('acf-clone')) {
			cardTitle = $.trim($row.find('.acf-field[data-name="s_flexibol_attractions_card_title"] input').first().val() || '');
		}
		return cardTitle || blockTitle($button);
	}

	function targetInput($button) {
		return $button.closest('.acf-field').find('input[type="text"], input[type="url"]').first();
	}

	function setStatus($wrap, text) {
		$wrap.find('.traveliz-find-article-status').text(text || '');
		$wrap.find('.traveliz-find-article-list').remove();
	}

	function applyMatch($input, match) {
		$input.val(match.url).trigger('change').trigger('input');
	}

	function showChoices($wrap, $input, matches) {
		$wrap.find('.traveliz-find-article-list').remove();
		var $list = $('<ul class="traveliz-find-article-list"></ul>');
		matches.forEach(function (match) {
			var $item = $('<li></li>');
			var $choice = $('<button type="button" class="button"></button>');
			$choice.text(match.title + ' — ' + match.url);
			$choice.on('click', function () {
				applyMatch($input, match);
				setStatus($wrap, 'Найдено: ' + match.title);
			});
			$item.append($choice);
			$list.append($item);
		});
		$wrap.append($list);
	}

	function mountButton($field) {
		if (!$field.length || $field.data('travelizFindReady') === 1) {
			return;
		}
		if ($field.closest('.acf-clone').length) {
			return;
		}
		if (!layoutOf($field).length) {
			return;
		}

		$field.data('travelizFindReady', 1);
		var $wrap = $('<div class="traveliz-find-article-wrap"></div>');
		var $button = $('<button type="button" class="button traveliz-find-article">Найти статью</button>');
		var $status = $('<div class="traveliz-find-article-status" aria-live="polite"></div>');
		$wrap.append($button).append($status);
		$field.find('.acf-input').first().append($wrap);
	}

	function mountAll(context) {
		var $root = context ? $(context) : $(document);
		var selector = '.acf-field[data-name="s_flexibol_attractions_button_link"], .acf-field[data-name="s_flexibol_attractions_article_url"]';
		$root.find(selector).each(function () {
			mountButton($(this));
		});
		if ($root.is(selector)) {
			mountButton($root);
		}
	}

	$(document).on('click', '.traveliz-find-article', function () {
		var $button = $(this);
		var $wrap = $button.closest('.traveliz-find-article-wrap');
		var $input = targetInput($button);
		var title = searchTitle($button);
		var config = window.travelizAttractionsFindArticle || {};

		if (!$input.length) {
			setStatus($wrap, 'Поле ссылки не найдено');
			return;
		}
		if (!title) {
			setStatus($wrap, 'Сначала заполните заголовок');
			return;
		}
		if (!config.ajaxUrl || !config.nonce) {
			setStatus($wrap, 'Не удалось запустить поиск');
			return;
		}

		$button.prop('disabled', true);
		setStatus($wrap, 'Ищу...');

		$.post(config.ajaxUrl, {
			action: 'traveliz_attractions_find_article',
			nonce: config.nonce,
			title: title
		})
			.done(function (payload) {
				var matches = payload && payload.success && payload.data && payload.data.matches ? payload.data.matches : [];
				if (!matches.length) {
					setStatus($wrap, 'Ничего не найдено');
					return;
				}
				if (matches.length === 1) {
					applyMatch($input, matches[0]);
					setStatus($wrap, 'Найдено: ' + matches[0].title);
					return;
				}
				setStatus($wrap, 'Найдено несколько вариантов');
				showChoices($wrap, $input, matches);
			})
			.fail(function () {
				setStatus($wrap, 'Ошибка поиска');
			})
			.always(function () {
				$button.prop('disabled', false);
			});
	});

	$(function () {
		mountAll(document);
	});

	if (window.acf && typeof window.acf.addAction === 'function') {
		window.acf.addAction('ready', function () {
			mountAll(document);
		});
		window.acf.addAction('append', function ($el) {
			mountAll($el);
		});
		window.acf.addAction('show', function ($el) {
			mountAll($el);
		});
	}
})(jQuery);
