<?php
/**
 * =============================================================================
 * City Slider: кнопка Find page
 * =============================================================================
 *
 * Где подключено:
 *   functions.php → require этого файла
 *   (ищите комментарий: «City Slider: кнопка Find page»).
 *
 * Зачем:
 *   В админке на странице настроек слайдера городов (Options → slider_2)
 *   у каждого ряда репитера slider_2 есть поле Link (link_2).
 *   Кнопка «Find page» берёт название города из title_2 слайда,
 *   ищет среди опубликованных страниц самую подходящую
 *   и подставляет её URL только в ПУСТОЕ поле Link.
 *   Уже заполненные ссылки (ручные или прошлый поиск) не перезаписывает.
 *
 * Откуда данные слайдера:
 *   ACF options, группа «Slider Сity», репитер field_698cabb63047d (имя slider_2).
 *   Подполя: img_2, title_2, text_2; link_2 добавляется кодом ниже, не в БД группы.
 *
 * На сайте ссылка используется в:
 *   template-parts/slider_city.php  → data-href на блоке + <a> на картинке
 *   js/cursor.js                    → клик по блоку читает data-href
 * =============================================================================
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ---------------------------------------------------------------------------
 * 1) Поле Link в ACF-репитере слайдера
 * ---------------------------------------------------------------------------
 *
 * Группа полей слайдера лежит в базе (пост ACF #472), не в PHP.
 * Поэтому новое подполе link_2 не правим в БД, а «впрыскиваем» при загрузке
 * репитера через фильтр acf/load_field по ключу репитера field_698cabb63047d.
 *
 * ACF при сохранении options всё равно запишет значения как
 * options_slider_2_{N}_link_2 — обычное поведение репитера.
 *
 * @param array $field Описание репитера slider_2 от ACF.
 * @return array       То же описание + подполе link_2, если его ещё нет.
 */
function traveliz_city_slider_add_link_subfield( $field ) {
	// Защита: у репитера должен быть массив sub_fields.
	if ( empty( $field['sub_fields'] ) || ! is_array( $field['sub_fields'] ) ) {
		$field['sub_fields'] = array();
	}

	// Уже добавили раньше (повторный load_field) — ничего не дублируем.
	foreach ( $field['sub_fields'] as $sub ) {
		if ( isset( $sub['name'] ) && 'link_2' === $sub['name'] ) {
			return $field;
		}
	}

	// Новое подполе: URL страницы города для этого слайда.
	// parent берём из реального ключа репитера на этом сайте (на проде он может отличаться).
	$parent_key = ! empty( $field['key'] ) ? $field['key'] : 'field_698cabb63047d';
	$field['sub_fields'][] = array(
		'key'          => 'field_traveliz_city_slide_link', // свой ключ, не из БД
		'label'        => 'Link',
		'name'         => 'link_2',                         // get_sub_field( 'link_2' ) на фронте
		'type'         => 'url',
		'parent'       => $parent_key,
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
// По имени — чтобы работало на хостинге, где другой field key, чем локально.
add_filter( 'acf/load_field/name=slider_2', 'traveliz_city_slider_add_link_subfield' );
add_filter( 'acf/load_field/key=field_698cabb63047d', 'traveliz_city_slider_add_link_subfield' );

/**
 * ---------------------------------------------------------------------------
 * 2) Корпус поиска — все страницы, по которым ищем город
 * ---------------------------------------------------------------------------
 *
 * Один раз за запрос собирает список опубликованных page (+ cities, если CPT есть).
 * Для каждой страницы:
 *   id    — ID поста
 *   title — заголовок (без HTML)
 *   slug  — ЧПУ (post_name)
 *   text  — текст для подсчёта упоминаний:
 *           post_content + excerpt + значения ACF/meta без служебных ключей (_*)
 *
 * suppress_filters = true: Polylang не отрезает страницы других языков,
 * чтобы «Kyoto» могло найти ивритскую страницу Киото, если она релевантнее.
 *
 * static $corpus — кэш внутри одного AJAX/PHP-запроса (не между запросами).
 *
 * @return array<int, array{id:int,title:string,slug:string,text:string}>
 */
function traveliz_city_slider_search_corpus() {
	static $corpus = null;
	if ( null !== $corpus ) {
		return $corpus;
	}

	// База поиска: обычные страницы WordPress.
	$post_types = array( 'page' );
	// Если на сайте зарегистрирован CPT «cities» — тоже ищем по нему.
	if ( post_type_exists( 'cities' ) ) {
		$post_types[] = 'cities';
	}

	// Только ID — мета потом одним SQL, без лишних кэшей терминов.
	$ids = get_posts(
		array(
			'post_type'              => $post_types,
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'suppress_filters'       => true, // не режем по языку Polylang
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$corpus = array();
	if ( empty( $ids ) ) {
		return $corpus;
	}

	/*
	 * ACF flexible и прочие поля лежат в postmeta, не только в post_content.
	 * Берём все meta_value без ключей, начинающихся с «_» (это служебные
	 * ключи WordPress/ACF вроде _edit_lock, _field_key …).
	 * Склеиваем текст по post_id — потом считаем вхождения названия города.
	 */
	$meta_text = array();
	global $wpdb;
	$id_sql = implode( ',', array_map( 'intval', $ids ) );
	$meta_rows = $wpdb->get_results(
		"SELECT post_id, meta_value FROM {$wpdb->postmeta}
		WHERE post_id IN ({$id_sql})
		AND meta_key NOT LIKE '\_%'
		AND meta_value <> ''",
		ARRAY_A
	);
	if ( is_array( $meta_rows ) ) {
		foreach ( $meta_rows as $meta_row ) {
			$post_id = (int) $meta_row['post_id'];
			$value   = $meta_row['meta_value'];
			if ( ! is_string( $value ) || '' === $value ) {
				continue;
			}
			if ( ! isset( $meta_text[ $post_id ] ) ) {
				$meta_text[ $post_id ] = '';
			}
			$meta_text[ $post_id ] .= ' ' . $value;
		}
	}

	// Собираем итоговые строки корпуса.
	foreach ( $ids as $post_id ) {
		$post_id = (int) $post_id;
		$post    = get_post( $post_id );
		if ( ! $post ) {
			continue;
		}
		// Контент редактора + краткое описание.
		$body = wp_strip_all_tags( (string) $post->post_content . ' ' . (string) $post->post_excerpt );
		// + значения ACF/meta этой страницы.
		if ( isset( $meta_text[ $post_id ] ) ) {
			$body .= ' ' . wp_strip_all_tags( $meta_text[ $post_id ] );
		}
		$corpus[] = array(
			'id'    => $post_id,
			'title' => html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES, 'UTF-8' ),
			'slug'  => (string) $post->post_name,
			'text'  => $body,
		);
	}

	return $corpus;
}

/**
 * ---------------------------------------------------------------------------
 * 3) Сколько раз название города встречается в тексте
 * ---------------------------------------------------------------------------
 *
 * Регистр не важен (mb_strtolower). Считаем простые вхождения подстроки,
 * не «целые слова» — так работают иврит/японские имена без пробелов как в EN.
 * Потолок 300 — защита от бесконечного цикла на странных данных.
 *
 * @param string $haystack Текст страницы (контент + meta).
 * @param string $needle   Название города из title_2 слайда.
 * @return int             Число вхождений.
 */
function traveliz_city_slider_mention_count( $haystack, $needle ) {
	$haystack = mb_strtolower( (string) $haystack, 'UTF-8' );
	$needle   = mb_strtolower( (string) $needle, 'UTF-8' );
	if ( '' === $needle || '' === $haystack ) {
		return 0;
	}

	$count  = 0;
	$offset = 0;
	$length = mb_strlen( $needle, 'UTF-8' );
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
 * ---------------------------------------------------------------------------
 * 4) Оценка «насколько эта страница про этот город»
 * ---------------------------------------------------------------------------
 *
 * Чем выше score — тем лучше кандидат. Важные совпадения бьют частоту:
 *
 *   +100000  заголовок страницы ТОЧНО равен названию города
 *            (страница «Киото» всегда важнее статьи, где Киото мелькает)
 *   +20000   название города ВХОДИТ в заголовок («Гид по Киото»)
 *   +15000   slug (ЧПУ) содержит sanitize_title(города)
 *   + mentions*20           сырое число упоминаний в тексте/meta
 *   + (mentions*10000)/len  «плотность»: много упоминаний в коротком тексте
 *                           лучше, чем одно упоминание в огромной портянке
 *
 * Итог: не «просто где чаще слово», а «чья страница больше про этот город».
 * Несуществующих URL не бывает — только реальные get_permalink().
 * Ошибка возможна другая: найдётся «не та» страница с высоким весом —
 * тогда ссылку вручную правят в Link; повторный Find page её не затрёт.
 *
 * @param array  $item   Одна запись из корпуса (id, title, slug, text).
 * @param string $needle Название города со слайда.
 * @return int           Суммарный балл (≥ 0).
 */
function traveliz_city_slider_score_page( array $item, $needle ) {
	$title_l  = mb_strtolower( $item['title'], 'UTF-8' );
	$needle_l = mb_strtolower( $needle, 'UTF-8' );
	$score    = 0;

	// 1. Заголовок важнее всего.
	if ( $title_l === $needle_l ) {
		$score += 100000;
	} elseif ( false !== mb_strpos( $title_l, $needle_l, 0, 'UTF-8' ) ) {
		$score += 20000;
	}

	// 2. Совпадение в URL-slug (латиница/транслит через sanitize_title).
	$slug_needle = sanitize_title( $needle );
	if ( '' !== $slug_needle && false !== strpos( $item['slug'], $slug_needle ) ) {
		$score += 15000;
	}

	// 3. Упоминания в теле + плотность.
	$mentions = traveliz_city_slider_mention_count( $item['text'], $needle );
	if ( $mentions > 0 ) {
		$length = max( 40, mb_strlen( $item['text'], 'UTF-8' ) );
		$score += $mentions * 20;
		$score += (int) round( ( $mentions * 10000 ) / $length );
	}

	return $score;
}

/**
 * ---------------------------------------------------------------------------
 * 5) Лучший URL для одного названия города
 * ---------------------------------------------------------------------------
 *
 * Прогоняет весь корпус, оставляет страницу с максимальным score.
 * Пустая строка = ничего не нашли (или title короче 2 символов).
 *
 * @param string $title Значение title_2 слайда.
 * @return string       Permalink или ''.
 */
function traveliz_city_slider_find_url( $title ) {
	$needle = trim( wp_strip_all_tags( (string) $title ) );
	if ( mb_strlen( $needle, 'UTF-8' ) < 2 ) {
		return '';
	}

	$best_id    = 0;
	$best_score = 0;
	foreach ( traveliz_city_slider_search_corpus() as $item ) {
		$score = traveliz_city_slider_score_page( $item, $needle );
		if ( $score > $best_score ) {
			$best_score = $score;
			$best_id    = $item['id'];
		}
	}

	// score < 1 → ни заголовок, ни текст не дали совпадений.
	if ( $best_id < 1 || $best_score < 1 ) {
		return '';
	}

	$url = get_permalink( $best_id );
	return is_string( $url ) ? $url : '';
}

/**
 * ---------------------------------------------------------------------------
 * 6) AJAX-обработчик кнопки Find page
 * ---------------------------------------------------------------------------
 *
 * Вызывается из админки: POST admin-ajax.php
 *   action = traveliz_city_slider_find_pages
 *   nonce  = traveliz_city_slider_find_page
 *   titles[] = массив названий городов (только у пустых Link)
 *
 * Ответ JSON:
 *   { success: true, data: { urls: [ '...', '', '...' ] } }
 * Индексы urls совпадают с порядком titles[] — фронт кладёт URL в те же input.
 *
 * Доступ: только manage_options (админ).
 * Хук wp_ajax_* без nopriv — с фронта сайта не вызвать.
 */
function traveliz_city_slider_find_pages_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
	}
	check_ajax_referer( 'traveliz_city_slider_find_page', 'nonce' );

	$titles = isset( $_POST['titles'] ) ? wp_unslash( $_POST['titles'] ) : array();
	if ( ! is_array( $titles ) ) {
		$titles = array();
	}

	$urls = array();
	foreach ( $titles as $title ) {
		// esc_url_raw — чистый URL в JSON; в input его потом ставит JS.
		$urls[] = esc_url_raw( traveliz_city_slider_find_url( is_string( $title ) ? $title : '' ) );
	}

	wp_send_json_success( array( 'urls' => $urls ) );
}
add_action( 'wp_ajax_traveliz_city_slider_find_pages', 'traveliz_city_slider_find_pages_ajax' );

/**
 * ---------------------------------------------------------------------------
 * 7) Кнопка и JS только на экране настроек слайдера (page=slider_2)
 * ---------------------------------------------------------------------------
 *
 * admin_enqueue_scripts: если в URL ?page=slider_2 — грузим inline-скрипт.
 * Скрипт:
 *   - находит репитер ACF по data-key="field_698cabb63047d"
 *   - вставляет над ним кнопку «Find page»
 *   - по клику обходит ряды .acf-row (не .acf-clone — шаблон ACF)
 *   - берёт title_2; если link_2 уже не пустой — ряд пропускает
 *   - шлёт titles[] на AJAX, полученные urls пишет в пустые input
 *   - dispatchEvent('change') — чтобы ACF пометил поле изменённым
 *
 * Важно: ссылки попадают только в форму на экране.
 * Чтобы сохранить в БД, админ должен нажать Update на странице options.
 *
 * wp_localize_script печатает объект travelizCitySliderFind ДО inline-кода,
 * поэтому в JS уже есть ajaxUrl и nonce.
 *
 * @param string $hook Служебный hook текущей admin-страницы (не используем).
 */
function traveliz_city_slider_find_page_assets( $hook ) {
	unset( $hook );
	// Только options-страница слайдера городов, не весь wp-admin.
	if ( ! isset( $_GET['page'] ) || 'slider_2' !== $_GET['page'] ) {
		return;
	}

	/*
	 * Inline JS (без отдельного .js файла).
	 * Логика только для админки: кнопка + заполнение пустых Link.
	 */
	$js = <<<'JS'
(function () {
	function findBox() {
		// Сначала по имени (стабильно на любом хостинге), потом по локальному key.
		return document.querySelector('.acf-field[data-name="slider_2"]')
			|| document.querySelector('.acf-field[data-key="field_698cabb63047d"]');
	}

	function boot() {
		var box = findBox();
		if (!box || box.dataset.findPageReady === '1') {
			return !!box;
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
			if (!window.travelizCitySliderFind) {
				note.textContent = 'Script config missing.';
				return;
			}
			var jobs = [];
			box.querySelectorAll('.acf-row:not(.acf-clone)').forEach(function (row) {
				var titleInput = row.querySelector('.acf-field[data-name="title_2"] input');
				var linkInput = row.querySelector('.acf-field[data-name="link_2"] input');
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
			body.set('action', 'traveliz_city_slider_find_pages');
			body.set('nonce', window.travelizCitySliderFind.nonce);
			jobs.forEach(function (job) {
				body.append('titles[]', job.title);
			});

			fetch(window.travelizCitySliderFind.ajaxUrl, {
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
		return true;
	}

	function start() {
		if (boot()) {
			return;
		}
		// ACF иногда рисует поля чуть позже — пробуем ещё.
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
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
JS;

	$deps = array( 'jquery' );
	if ( wp_script_is( 'acf-input', 'registered' ) || wp_script_is( 'acf-input', 'enqueued' ) ) {
		$deps[] = 'acf-input';
	}

	wp_register_script( 'traveliz-city-slider-find-page', false, $deps, '1.0.1', true );
	wp_enqueue_script( 'traveliz-city-slider-find-page' );
	wp_localize_script(
		'traveliz-city-slider-find-page',
		'travelizCitySliderFind',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'traveliz_city_slider_find_page' ),
		)
	);
	wp_add_inline_script( 'traveliz-city-slider-find-page', $js );
}
add_action( 'admin_enqueue_scripts', 'traveliz_city_slider_find_page_assets' );
