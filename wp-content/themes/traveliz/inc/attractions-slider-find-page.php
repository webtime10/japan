<?php
/**
 * Slider Attractions: кнопка Find page для репитера slider_atraction.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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

function traveliz_attractions_slider_tokens( $title ) {
	$title = html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' );
	$parts = preg_split( '/[\s\-־–—,:;]+/u', $title );
	$tokens = array();
	if ( ! is_array( $parts ) ) {
		return $tokens;
	}

	foreach ( $parts as $part ) {
		$norm = function_exists( 'traveliz_attractions_normalize_search_text' )
			? traveliz_attractions_normalize_search_text( $part )
			: mb_strtolower( $part, 'UTF-8' );
		if ( mb_strlen( $norm, 'UTF-8' ) < 4 ) {
			continue;
		}
		$tokens[ $norm ] = $norm;
	}

	return array_values( $tokens );
}

function traveliz_attractions_slider_find_url( $title ) {
	$title  = trim( wp_strip_all_tags( (string) $title ) );
	$needle = function_exists( 'traveliz_attractions_normalize_search_text' )
		? traveliz_attractions_normalize_search_text( $title )
		: mb_strtolower( $title, 'UTF-8' );
	if ( mb_strlen( $needle, 'UTF-8' ) < 2 ) {
		return '';
	}

	$tokens = traveliz_attractions_slider_tokens( $title );
	$posts  = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'suppress_filters'       => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$best_id    = 0;
	$best_score = 0;
	foreach ( $posts as $post ) {
		$page_title = function_exists( 'traveliz_attractions_normalize_search_text' )
			? traveliz_attractions_normalize_search_text( $post->post_title )
			: mb_strtolower( wp_strip_all_tags( $post->post_title ), 'UTF-8' );
		$slug = function_exists( 'traveliz_attractions_normalize_search_text' )
			? traveliz_attractions_normalize_search_text( rawurldecode( (string) $post->post_name ) )
			: (string) $post->post_name;
		$score = 0;

		if ( $page_title === $needle ) {
			$score = 100000;
		} elseif ( '' !== $page_title && mb_strlen( $needle, 'UTF-8' ) >= 6 && false !== mb_strpos( $page_title, $needle, 0, 'UTF-8' ) ) {
			$score = 20000 + mb_strlen( $needle, 'UTF-8' );
		} elseif ( '' !== $page_title && mb_strlen( $page_title, 'UTF-8' ) >= 6 && false !== mb_strpos( $needle, $page_title, 0, 'UTF-8' ) ) {
			$score = 15000 + mb_strlen( $page_title, 'UTF-8' );
		}

		if ( '' !== $slug && false !== mb_strpos( $slug, $needle, 0, 'UTF-8' ) ) {
			$score = max( $score, 12000 );
		}

		$hits = 0;
		foreach ( $tokens as $token ) {
			if ( '' !== $page_title && false !== mb_strpos( $page_title, $token, 0, 'UTF-8' ) ) {
				$hits++;
			}
		}
		if ( $hits >= 2 ) {
			$score = max( $score, 5000 + ( $hits * 200 ) );
		}

		if ( $score > $best_score ) {
			$best_score = $score;
			$best_id    = (int) $post->ID;
		} elseif ( $score === $best_score && $score > 0 && (int) $post->ID < $best_id ) {
			$best_id = (int) $post->ID;
		}
	}

	if ( $best_id < 1 || $best_score < 5000 ) {
		return '';
	}

	$url = get_permalink( $best_id );
	return is_string( $url ) ? $url : '';
}

function traveliz_attractions_slider_find_pages_ajax() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
	}
	check_ajax_referer( 'traveliz_attractions_slider_find_page', 'nonce' );

	$titles = isset( $_POST['titles'] ) ? wp_unslash( $_POST['titles'] ) : array();
	if ( ! is_array( $titles ) ) {
		$titles = array();
	}

	$urls = array();
	foreach ( $titles as $title ) {
		$urls[] = esc_url_raw( traveliz_attractions_slider_find_url( is_string( $title ) ? $title : '' ) );
	}

	wp_send_json_success( array( 'urls' => $urls ) );
}
add_action( 'wp_ajax_traveliz_attractions_slider_find_pages', 'traveliz_attractions_slider_find_pages_ajax' );

function traveliz_attractions_slider_find_page_assets( $hook ) {
	unset( $hook );
	if ( ! isset( $_GET['page'] ) || 'slider_attractions' !== $_GET['page'] ) {
		return;
	}

	$js = <<<'JS'
(function () {
	function findBox() {
		return document.querySelector('.acf-field[data-name="slider_atraction"]')
			|| document.querySelector('.acf-field[data-key="field_698da3607aa5e"]');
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
			if (!window.travelizAttractionsSliderFind) {
				note.textContent = 'Script config missing.';
				return;
			}
			var jobs = [];
			box.querySelectorAll('.acf-row:not(.acf-clone)').forEach(function (row) {
				var titleInput = row.querySelector('.acf-field[data-name="title_attractions"] input');
				var linkInput = row.querySelector('.acf-field[data-name="link_attractions"] input');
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

	wp_register_script( 'traveliz-attractions-slider-find-page', false, $deps, '1.0.0', true );
	wp_enqueue_script( 'traveliz-attractions-slider-find-page' );
	wp_localize_script(
		'traveliz-attractions-slider-find-page',
		'travelizAttractionsSliderFind',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'traveliz_attractions_slider_find_page' ),
		)
	);
	wp_add_inline_script( 'traveliz-attractions-slider-find-page', $js );
}
add_action( 'admin_enqueue_scripts', 'traveliz_attractions_slider_find_page_assets' );
