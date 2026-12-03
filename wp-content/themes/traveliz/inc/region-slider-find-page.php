<?php
/**
 * =============================================================================
 * Region Slider: кнопка Find page
 * =============================================================================
 *
 * Где подключено:
 *   functions.php → require этого файла
 *   (ищите комментарий: «Region Slider: кнопка Find page»).
 *
 * Зачем:
 *   В админке Options → Slider Region (page=slider_1)
 *   у каждого ряда репитера slider_11 есть поле Link (link_1).
 *   Кнопка «Find page» берёт название региона из title_1,
 *   ищет страницу тем же алгоритмом, что и слайдер городов
 *   (см. traveliz_city_slider_find_url в city-slider-find-page.php),
 *   и пишет URL только в ПУСТОЕ поле Link.
 *
 * Откуда данные слайдера:
 *   ACF options, группа «Slider Our Experience» (#468),
 *   репитер field_698ca0c86393b (имя slider_11).
 *   Подполя: img_1, title_1, text_1; link_1 добавляется кодом ниже.
 *
 * На сайте:
 *   template-parts/slider_our_experience.php → data-href + <a> на картинке
 *   js/cursor.js → клик по .region .carousel-block[data-href]
 *
 * Важно: этот файл подключается ПОСЛЕ city-slider-find-page.php,
 * чтобы были доступны traveliz_city_slider_find_url() и корпус поиска.
 * =============================================================================
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ---------------------------------------------------------------------------
 * 1) Поле Link в репитере регионов slider_11
 * ---------------------------------------------------------------------------
 *
 * Группа в БД (#468), не в PHP — подполе link_1 впрыскиваем при load_field.
 * Сохраняется как options_slider_11_{N}_link_1.
 *
 * @param array $field Репитер slider_11.
 * @return array
 */
function traveliz_region_slider_add_link_subfield( $field ) {
	if ( empty( $field['sub_fields'] ) || ! is_array( $field['sub_fields'] ) ) {
		$field['sub_fields'] = array();
	}

	foreach ( $field['sub_fields'] as $sub ) {
		if ( isset( $sub['name'] ) && 'link_1' === $sub['name'] ) {
			return $field;
		}
	}

	$parent_key = ! empty( $field['key'] ) ? $field['key'] : 'field_698ca0c86393b';
	$field['sub_fields'][] = array(
		'key'          => 'field_traveliz_region_slide_link',
		'label'        => 'Link',
		'name'         => 'link_1',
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
add_filter( 'acf/load_field/name=slider_11', 'traveliz_region_slider_add_link_subfield' );
add_filter( 'acf/load_field/key=field_698ca0c86393b', 'traveliz_region_slider_add_link_subfield' );

/**
 * ---------------------------------------------------------------------------
 * 2) AJAX — те же titles[] → urls[], поиск через city-хелпер
 * ---------------------------------------------------------------------------
 *
 * action = traveliz_region_slider_find_pages
 * nonce  = traveliz_region_slider_find_page
 */
function traveliz_region_slider_find_pages_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
	}
	check_ajax_referer( 'traveliz_region_slider_find_page', 'nonce' );

	if ( ! function_exists( 'traveliz_city_slider_find_url' ) ) {
		wp_send_json_error( array( 'message' => 'Search helper missing' ), 500 );
	}

	$titles = isset( $_POST['titles'] ) ? wp_unslash( $_POST['titles'] ) : array();
	if ( ! is_array( $titles ) ) {
		$titles = array();
	}

	$urls = array();
	foreach ( $titles as $title ) {
		$urls[] = esc_url_raw( traveliz_city_slider_find_url( is_string( $title ) ? $title : '' ) );
	}

	wp_send_json_success( array( 'urls' => $urls ) );
}
add_action( 'wp_ajax_traveliz_region_slider_find_pages', 'traveliz_region_slider_find_pages_ajax' );

/**
 * ---------------------------------------------------------------------------
 * 3) Кнопка Find page на экране Slider Region (page=slider_1)
 * ---------------------------------------------------------------------------
 *
 * Репитер в DOM: data-key="field_698ca0c86393b"
 * Ряды: title_1 → link_1 (только пустые).
 */
function traveliz_region_slider_find_page_assets( $hook ) {
	unset( $hook );
	if ( ! isset( $_GET['page'] ) || 'slider_1' !== $_GET['page'] ) {
		return;
	}

	$js = <<<'JS'
(function () {
	function findBox() {
		return document.querySelector('.acf-field[data-name="slider_11"]')
			|| document.querySelector('.acf-field[data-key="field_698ca0c86393b"]');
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
			if (!window.travelizRegionSliderFind) {
				note.textContent = 'Script config missing.';
				return;
			}
			var jobs = [];
			box.querySelectorAll('.acf-row:not(.acf-clone)').forEach(function (row) {
				var titleInput = row.querySelector('.acf-field[data-name="title_1"] input');
				var linkInput = row.querySelector('.acf-field[data-name="link_1"] input');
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
			body.set('action', 'traveliz_region_slider_find_pages');
			body.set('nonce', window.travelizRegionSliderFind.nonce);
			jobs.forEach(function (job) {
				body.append('titles[]', job.title);
			});

			fetch(window.travelizRegionSliderFind.ajaxUrl, {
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

	wp_register_script( 'traveliz-region-slider-find-page', false, $deps, '1.0.1', true );
	wp_enqueue_script( 'traveliz-region-slider-find-page' );
	wp_localize_script(
		'traveliz-region-slider-find-page',
		'travelizRegionSliderFind',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'traveliz_region_slider_find_page' ),
		)
	);
	wp_add_inline_script( 'traveliz-region-slider-find-page', $js );
}
add_action( 'admin_enqueue_scripts', 'traveliz_region_slider_find_page_assets' );
