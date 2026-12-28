<?php
/**
 * Slider Attractions: кнопка Find page.
 *
 * Главная, Settings → Slider Attractions, репитер slider_atraction:
 * у слайда поле Link (link_attractions).
 *
 * Страница с блоком «Слайдер достопримечательностей»:
 * у карточки поле Button link.
 *
 * Кнопка берёт название слайда, ищет страницу тем же принципом весов,
 * что и слайдеры городов и регионов, и пишет URL только в пустое поле.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Поле Link в репитере главной slider_atraction.
 *
 * @param array $field Репитер.
 * @return array
 */
function traveliz_attractions_slider_add_link_subfield( $field ) {
	if ( empty( $field['sub_fields'] ) || ! is_array( $field['sub_fields'] ) ) {
		$field['sub_fields'] = array();
	}

	foreach ( $field['sub_fields'] as $sub ) {
		if ( isset( $sub['name'] ) && 'link_attractions' === $sub['name'] ) {
			return $field;
		}
	}

	$field['sub_fields'][] = array(
		'key'          => 'field_traveliz_attraction_slide_link',
		'label'        => 'Link',
		'name'         => 'link_attractions',
		'type'         => 'url',
		'parent'       => ! empty( $field['key'] ) ? $field['key'] : 'field_698da3607aa5e',
		'instructions' => 'Find page fills this only when the field is empty. A link you type yourself is kept.',
		'required'     => 0,
		'wrapper'      => array(
			'width' => '',
			'class' => '',
			'id'    => '',
		),
	);

	return $field;
}
add_filter( 'acf/load_field/name=slider_atraction', 'traveliz_attractions_slider_add_link_subfield' );
add_filter( 'acf/load_field/key=field_698da3607aa5e', 'traveliz_attractions_slider_add_link_subfield' );

/**
 * Нормализация строки для сравнения.
 *
 * @param string $text Исходный текст.
 * @return string
 */
function traveliz_attractions_slider_normalize( $text ) {
	if ( function_exists( 'traveliz_attractions_normalize_search_text' ) ) {
		return traveliz_attractions_normalize_search_text( $text );
	}

	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	return mb_strtolower( $text, 'UTF-8' );
}

/**
 * Сколько раз строка встречается в тексте.
 *
 * @param string $haystack Текст.
 * @param string $needle   Искомая строка.
 * @return int
 */
function traveliz_attractions_slider_mentions( $haystack, $needle ) {
	$haystack = (string) $haystack;
	$needle   = (string) $needle;
	$length   = mb_strlen( $needle, 'UTF-8' );
	if ( '' === $haystack || $length < 2 ) {
		return 0;
	}

	$count  = 0;
	$offset = 0;
	while ( false !== ( $pos = mb_strpos( $haystack, $needle, $offset, 'UTF-8' ) ) ) {
		$count++;
		$offset = $pos + $length;
		if ( $count >= 300 ) {
			break;
		}
	}

	return $count;
}

/**
 * Значимые слова названия достопримечательности.
 *
 * @param string $title Название слайда.
 * @return string[]
 */
function traveliz_attractions_slider_tokens( $title ) {
	$raw   = html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' );
	$plain = preg_replace( '/\([^)]*\)/u', ' ', $raw );
	$parts = preg_split( '/[\s\-־–—,.:;]+/u', (string) $plain );
	$stop  = array( 'מקדש', 'פארק', 'טירה', 'טירת', 'יפן', 'japan' );
	$tokens = array();

	if ( ! is_array( $parts ) ) {
		$parts = array();
	}

	if ( preg_match_all( '/\(([^)]+)\)/u', $raw, $english ) ) {
		foreach ( $english[1] as $inside ) {
			$english_parts = preg_split( '/[\s\-]+/u', (string) $inside );
			if ( is_array( $english_parts ) ) {
				$parts = array_merge( $parts, $english_parts );
			}
		}
	}

	foreach ( $parts as $part ) {
		$norm = traveliz_attractions_slider_normalize( $part );
		if ( mb_strlen( $norm, 'UTF-8' ) >= 4 && 'ו' === mb_substr( $norm, 0, 1, 'UTF-8' ) ) {
			$norm = mb_substr( $norm, 1, null, 'UTF-8' );
		}
		if ( mb_strlen( $norm, 'UTF-8' ) < 4 ) {
			continue;
		}
		if ( in_array( $norm, $stop, true ) ) {
			continue;
		}
		$tokens[ $norm ] = $norm;
	}

	return array_values( $tokens );
}

/**
 * Вес страницы для названия достопримечательности.
 * Те же опоры, что у слайдера городов: точный заголовок, заголовок содержит название,
 * slug, число упоминаний и плотность. Для длинного названия карточки дополнительно
 * считаются значимые слова, иначе «פארק השלום של הירושימה» не находит страницу,
 * где в заголовке стоит «בהירושימה», а не «של הירושימה».
 *
 * @param array  $item  Страница из корпуса: id, title, slug, text.
 * @param string $title Название слайда.
 * @return int
 */
function traveliz_attractions_slider_score_page( array $item, $title ) {
	$needle  = traveliz_attractions_slider_normalize( $title );
	$title_n = traveliz_attractions_slider_normalize( $item['title'] );
	$slug_n  = traveliz_attractions_slider_normalize( rawurldecode( (string) $item['slug'] ) );
	$text_n  = traveliz_attractions_slider_normalize( $item['text'] );
	$tokens  = traveliz_attractions_slider_tokens( $title );
	$score   = 0;
	$title_hits    = 0;
	$best_mentions = 0;
	$full_mentions = 0;

	if ( '' !== $needle && $title_n === $needle ) {
		$score += 100000;
	} elseif ( '' !== $needle && '' !== $title_n && false !== mb_strpos( $title_n, $needle, 0, 'UTF-8' ) ) {
		$score += 20000;
	} elseif ( '' !== $title_n && '' !== $needle && mb_strlen( $title_n, 'UTF-8' ) >= 6 && false !== mb_strpos( $needle, $title_n, 0, 'UTF-8' ) ) {
		$score += 18000;
	}

	if ( '' !== $needle && '' !== $slug_n && false !== mb_strpos( $slug_n, $needle, 0, 'UTF-8' ) ) {
		$score += 15000;
	}

	$full_mentions = traveliz_attractions_slider_mentions( $text_n, $needle );
	if ( $full_mentions > 0 ) {
		$best_mentions = max( $best_mentions, $full_mentions );
		$length        = max( 40, mb_strlen( (string) $item['text'], 'UTF-8' ) );
		$score        += $full_mentions * 20;
		$score        += (int) round( ( $full_mentions * 10000 ) / $length );
	}

	foreach ( $tokens as $token ) {
		$in_title = '' !== $title_n && false !== mb_strpos( $title_n, $token, 0, 'UTF-8' );
		$in_slug  = '' !== $slug_n && false !== mb_strpos( $slug_n, $token, 0, 'UTF-8' );
		$mentions = traveliz_attractions_slider_mentions( $text_n, $token );
		$best_mentions = max( $best_mentions, $mentions );

		if ( $in_title ) {
			$title_hits++;
			$score += 20000;
		}
		if ( $in_slug ) {
			$score += 15000;
		}
		if ( $mentions > 0 ) {
			$length = max( 40, mb_strlen( (string) $item['text'], 'UTF-8' ) );
			$score += $mentions * 20;
			$score += (int) round( ( $mentions * 10000 ) / $length );
		}
	}

	if ( $tokens && $title_hits === count( $tokens ) ) {
		$score += 12000;
	}

	$strong = $title_hits > 0 || $full_mentions > 0 || $best_mentions >= 5;
	if ( ! $strong || $score < 1 ) {
		return 0;
	}

	return $score;
}

/**
 * Страница заметно связана со словом: слово есть в заголовке, slug
 * или встречается в тексте не меньше трёх раз.
 *
 * @param array  $item  Страница корпуса.
 * @param string $token Слово поиска.
 * @return bool
 */
function traveliz_attractions_slider_page_has_token( array $item, $token ) {
	$title_n = traveliz_attractions_slider_normalize( $item['title'] );
	$slug_n  = traveliz_attractions_slider_normalize( rawurldecode( (string) $item['slug'] ) );
	$text_n  = traveliz_attractions_slider_normalize( $item['text'] );

	if ( '' !== $title_n && false !== mb_strpos( $title_n, $token, 0, 'UTF-8' ) ) {
		return true;
	}
	if ( '' !== $slug_n && false !== mb_strpos( $slug_n, $token, 0, 'UTF-8' ) ) {
		return true;
	}

	return traveliz_attractions_slider_mentions( $text_n, $token ) >= 3;
}

/**
 * Слова, по которым страница обязана совпасть.
 * Общие слова вроде street не требуем. Слово требуется только если
 * на сайте есть страница, где оно реально встречается.
 *
 * @param string $title   Название слайда.
 * @param array  $corpus  Страницы поиска.
 * @param int[]  $exclude Исключённые ID.
 * @return string[]
 */
function traveliz_attractions_slider_required_tokens( $title, array $corpus, array $exclude ) {
	$generic  = array( 'רחוב', 'shopping', 'street', 'garden', 'japan' );
	$required = array();

	foreach ( traveliz_attractions_slider_tokens( $title ) as $token ) {
		if ( in_array( $token, $generic, true ) ) {
			continue;
		}
		foreach ( $corpus as $item ) {
			if ( in_array( (int) $item['id'], $exclude, true ) ) {
				continue;
			}
			if ( traveliz_attractions_slider_page_has_token( $item, $token ) ) {
				$required[] = $token;
				break;
			}
		}
	}

	return $required;
}

/**
 * URL лучшей страницы для названия слайда.
 *
 * @param string $title       Название достопримечательности.
 * @param int[]  $exclude_ids Страницы, которые нельзя выбирать, например текущая.
 * @return string
 */
function traveliz_attractions_slider_find_url( $title, $exclude_ids = array() ) {
	$title = trim( wp_strip_all_tags( (string) $title ) );
	if ( mb_strlen( traveliz_attractions_slider_normalize( $title ), 'UTF-8' ) < 2 ) {
		return '';
	}
	if ( ! function_exists( 'traveliz_city_slider_search_corpus' ) ) {
		return '';
	}

	$exclude = array();
	foreach ( (array) $exclude_ids as $exclude_id ) {
		$exclude_id = (int) $exclude_id;
		if ( $exclude_id > 0 ) {
			$exclude[] = $exclude_id;
		}
	}
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id > 0 ) {
		$exclude[] = $front_id;
	}

	$corpus   = traveliz_city_slider_search_corpus();
	$tokens   = traveliz_attractions_slider_tokens( $title );
	$required = traveliz_attractions_slider_required_tokens( $title, $corpus, $exclude );
	if ( $tokens && ! $required ) {
		return '';
	}

	$best_id    = 0;
	$best_score = 0;
	foreach ( $corpus as $item ) {
		if ( in_array( (int) $item['id'], $exclude, true ) ) {
			continue;
		}
		$eligible = true;
		foreach ( $required as $token ) {
			if ( ! traveliz_attractions_slider_page_has_token( $item, $token ) ) {
				$eligible = false;
				break;
			}
		}
		if ( ! $eligible ) {
			continue;
		}
		$score = traveliz_attractions_slider_score_page( $item, $title );
		if ( $score > $best_score ) {
			$best_score = $score;
			$best_id    = (int) $item['id'];
		} elseif ( $score === $best_score && $score > 0 && (int) $item['id'] < $best_id ) {
			$best_id = (int) $item['id'];
		}
	}

	if ( $best_id < 1 || $best_score < 1 ) {
		return '';
	}

	$url = get_permalink( $best_id );
	return is_string( $url ) ? $url : '';
}

/**
 * AJAX: titles[] → urls[].
 */
function traveliz_attractions_slider_find_pages_ajax() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
	}
	check_ajax_referer( 'traveliz_attractions_slider_find_page', 'nonce' );

	$titles = isset( $_POST['titles'] ) ? wp_unslash( $_POST['titles'] ) : array();
	if ( ! is_array( $titles ) ) {
		$titles = array();
	}

	$exclude_id = isset( $_POST['exclude_id'] ) ? (int) $_POST['exclude_id'] : 0;
	$exclude    = $exclude_id > 0 ? array( $exclude_id ) : array();

	$urls = array();
	foreach ( $titles as $title ) {
		$urls[] = esc_url_raw( traveliz_attractions_slider_find_url( is_string( $title ) ? $title : '', $exclude ) );
	}

	wp_send_json_success( array( 'urls' => $urls ) );
}
add_action( 'wp_ajax_traveliz_attractions_slider_find_pages', 'traveliz_attractions_slider_find_pages_ajax' );

/**
 * Общий JS кнопки Find page.
 *
 * @param string $box_selector Селектор блока, над которым ставится кнопка.
 * @param string $title_selector Поле названия внутри ряда.
 * @param string $link_selector  Поле ссылки внутри ряда.
 * @param string $row_selector   Ряд репитера.
 * @return string
 */
function traveliz_attractions_slider_find_page_js( $box_selector, $title_selector, $link_selector, $row_selector ) {
	$box_selector   = wp_json_encode( $box_selector );
	$title_selector = wp_json_encode( $title_selector );
	$link_selector  = wp_json_encode( $link_selector );
	$row_selector   = wp_json_encode( $row_selector );

	return <<<JS
(function () {
	var boxSelector = {$box_selector};
	var titleSelector = {$title_selector};
	var linkSelector = {$link_selector};
	var rowSelector = {$row_selector};

	function boxes() {
		return Array.prototype.slice.call(document.querySelectorAll(boxSelector));
	}

	function mount(box) {
		if (!box || box.dataset.findPageReady === '1') {
			return;
		}
		box.dataset.findPageReady = '1';

		var bar = document.createElement('p');
		bar.className = 'traveliz-find-page-bar';
		bar.style.margin = '12px 0';
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'button button-primary';
		btn.textContent = 'Find page';
		var note = document.createElement('span');
		note.style.marginLeft = '12px';
		bar.appendChild(btn);
		bar.appendChild(note);
		box.parentNode.insertBefore(bar, box);

		btn.addEventListener('click', function () {
			if (!window.travelizAttractionsSliderFind) {
				note.textContent = 'Script config missing.';
				return;
			}
			var jobs = [];
			box.querySelectorAll(rowSelector).forEach(function (row) {
				if (row.classList.contains('acf-clone') || row.closest('.acf-clone')) {
					return;
				}
				var titleInput = row.querySelector(titleSelector);
				var linkInput = row.querySelector(linkSelector);
				if (!titleInput || !linkInput) {
					return;
				}
				if (linkInput.value.trim() !== '') {
					return;
				}
				var title = titleInput.value.trim();
				if (!title) {
					return;
				}
				jobs.push({ title: title, input: linkInput });
			});

			if (!jobs.length) {
				note.textContent = 'No empty link fields.';
				return;
			}

			btn.disabled = true;
			note.textContent = 'Searching…';

			var body = new URLSearchParams();
			body.set('action', 'traveliz_attractions_slider_find_pages');
			body.set('nonce', window.travelizAttractionsSliderFind.nonce);
			body.set('exclude_id', String(window.travelizAttractionsSliderFind.postId || 0));
			jobs.forEach(function (job) {
				body.append('titles[]', job.title);
			});

			fetch(window.travelizAttractionsSliderFind.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (response) { return response.json(); })
				.then(function (payload) {
					var urls = payload && payload.success && payload.data ? payload.data.urls : [];
					var filled = 0;
					var missed = [];
					jobs.forEach(function (job, index) {
						if (job.input.value.trim() !== '') {
							return;
						}
						var url = urls[index] || '';
						if (!url) {
							missed.push(job.title);
							return;
						}
						job.input.value = url;
						job.input.dispatchEvent(new Event('change', { bubbles: true }));
						job.input.dispatchEvent(new Event('input', { bubbles: true }));
						filled++;
					});
					var message = 'Filled ' + filled + ' empty field' + (filled === 1 ? '' : 's') + '.';
					if (missed.length) {
						message += ' Not found: ' + missed.join(', ') + '.';
					}
					note.textContent = message;
				})
				.catch(function () {
					note.textContent = 'Search failed.';
				})
				.finally(function () {
					btn.disabled = false;
				});
		});
	}

	function boot() {
		var found = boxes();
		found.forEach(mount);
		return found.length > 0;
	}

	function start() {
		if (boot()) {
			return;
		}
		var tries = 0;
		var timer = setInterval(function () {
			tries++;
			if (boot() || tries >= 40) {
				clearInterval(timer);
			}
		}, 250);
	}

	if (window.acf && typeof window.acf.addAction === 'function') {
		window.acf.addAction('ready', start);
		window.acf.addAction('append', start);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
JS;
}

/**
 * Подключает кнопку и конфиг поиска.
 *
 * @param string $handle Handle скрипта.
 * @param string $js     Код.
 * @param int    $post_id Текущая страница, 0 для экрана настроек.
 */
function traveliz_attractions_slider_enqueue_find_page( $handle, $js, $post_id ) {
	$deps = array( 'jquery' );
	if ( wp_script_is( 'acf-input', 'registered' ) || wp_script_is( 'acf-input', 'enqueued' ) ) {
		$deps[] = 'acf-input';
	}

	wp_register_script( $handle, false, $deps, '1.1.0', true );
	wp_enqueue_script( $handle );
	wp_localize_script(
		$handle,
		'travelizAttractionsSliderFind',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'traveliz_attractions_slider_find_page' ),
			'postId'  => (int) $post_id,
		)
	);
	wp_add_inline_script( $handle, $js );
}

/**
 * Кнопка на экране Settings → Slider Attractions.
 *
 * @param string $hook Текущий экран.
 */
function traveliz_attractions_slider_find_page_assets( $hook ) {
	unset( $hook );
	if ( ! isset( $_GET['page'] ) || 'slider_attractions' !== $_GET['page'] ) {
		return;
	}

	$js = traveliz_attractions_slider_find_page_js(
		'.acf-field[data-name="slider_atraction"], .acf-field[data-key="field_698da3607aa5e"]',
		'.acf-field[data-name="title_attractions"] input',
		'.acf-field[data-name="link_attractions"] input',
		'.acf-row'
	);
	traveliz_attractions_slider_enqueue_find_page( 'traveliz-attractions-slider-find-page', $js, 0 );
}
add_action( 'admin_enqueue_scripts', 'traveliz_attractions_slider_find_page_assets' );

/**
 * Кнопка в блоке слайдера достопримечательностей на странице.
 *
 * @param string $hook Текущий экран.
 */
function traveliz_attractions_flex_find_page_assets( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	$js      = traveliz_attractions_slider_find_page_js(
		'.layout[data-layout="s_flexibol_attractions_slider"] .acf-field[data-name="s_flexibol_attractions_items"]',
		'.acf-field[data-name="s_flexibol_attractions_card_title"] input',
		'.acf-field[data-name="s_flexibol_attractions_button_link"] input',
		'.acf-row'
	);
	traveliz_attractions_slider_enqueue_find_page( 'traveliz-attractions-flex-find-page', $js, $post_id );
}
add_action( 'admin_enqueue_scripts', 'traveliz_attractions_flex_find_page_assets' );
