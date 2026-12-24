<?php
/**
 * Attractions slider: кнопка «Найти статью» в админке.
 *
 * У карточки слайдера поле Button link хранит URL статьи.
 * Кнопка ищет опубликованную запись или страницу и подставляет URL.
 * Текст для поиска: Card title этой карточки, если он пустой — «Заголовок блока».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Типы записей, среди которых идёт поиск.
 *
 * @return string[]
 */
function traveliz_attractions_find_article_post_types() {
	$types = array( 'post', 'page' );
	$types = apply_filters( 'traveliz_attractions_find_article_post_types', $types );
	if ( ! is_array( $types ) ) {
		return array( 'post', 'page' );
	}

	$clean = array();
	foreach ( $types as $type ) {
		$type = sanitize_key( (string) $type );
		if ( '' !== $type ) {
			$clean[] = $type;
		}
	}

	return $clean ? array_values( array_unique( $clean ) ) : array( 'post', 'page' );
}

/**
 * Обрезка пробелов и пунктуации без поломки иврита.
 * Обычный trim() в PHP режет строку по байтам и портит последнюю букву.
 *
 * @param string $text Исходная строка.
 * @return string
 */
function traveliz_attractions_trim_edges( $text ) {
	$text = preg_replace( '/^[\s.,;:!?־–—"\'«»]+|[\s.,;:!?־–—"\'«»]+$/u', '', (string) $text );
	return is_string( $text ) ? $text : '';
}

/**
 * Нормализация для сравнения: регистр, дефисы, гереш и пробелы не мешают совпадению.
 *
 * @param string $text Исходная строка.
 * @return string
 */
function traveliz_attractions_normalize_search_text( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = mb_strtolower( $text, 'UTF-8' );
	$text = str_replace(
		array( '־', '–', '—', '-', '‐', '‑', "'", '’', '׳', '"', '״', '“', '”' ),
		'',
		$text
	);
	$text = preg_replace( '/[^\p{L}\p{N}]+/u', '', $text );
	return is_string( $text ) ? $text : '';
}

/**
 * Достаёт ключи поиска из заголовка.
 *
 * @param string $title Заголовок карточки или блока.
 * @return string[]
 */
function traveliz_attractions_extract_search_keys( $title ) {
	$title = trim( html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $title ) {
		return array();
	}

	$keys = array();

	if ( preg_match_all( '/\(([^)]+)\)/u', $title, $matches ) ) {
		foreach ( $matches[1] as $inside ) {
			$inside = trim( (string) $inside );
			if ( '' !== $inside && preg_match( '/[A-Za-z]/', $inside ) ) {
				$keys[] = $inside;
			}
		}
	}

	$main = preg_replace( '/\([^)]*\)/u', ' ', $title );
	$main = is_string( $main ) ? $main : $title;

	$cut = preg_split( '/[:?？–—]/u', $main, 2 );
	if ( is_array( $cut ) && isset( $cut[0] ) ) {
		$main = $cut[0];
	}

	$main = traveliz_attractions_trim_edges( preg_replace( '/\s+/u', ' ', (string) $main ) );

	$prefixes = array(
		'האטרקציות המרכזיות של',
		'האטרקציות המרכזיות ב',
		'המקומות המרכזיים ב',
		'מקומות מיוחדים ב',
		'המדריך המלא ל',
		'מה כדאי לראות ב',
		'מה לראות ולנסות ב',
		'מה לא לפספס ב',
		'מה כדאי לראות',
		'האטרקציות של',
		'מה לראות ב',
		'מה לעשות ב',
		'מה רואים ב',
		'אטרקציות ב',
		'מדריך ל',
		'מה לראות',
	);
	usort(
		$prefixes,
		static function ( $a, $b ) {
			return mb_strlen( $b, 'UTF-8' ) - mb_strlen( $a, 'UTF-8' );
		}
	);

	$changed = true;
	while ( $changed ) {
		$changed = false;
		foreach ( $prefixes as $prefix ) {
			$length = mb_strlen( $prefix, 'UTF-8' );
			if ( mb_substr( $main, 0, $length, 'UTF-8' ) === $prefix ) {
				$main    = traveliz_attractions_trim_edges( mb_substr( $main, $length, null, 'UTF-8' ) );
				$changed = true;
				break;
			}
		}
	}

	$main = traveliz_attractions_trim_edges( preg_replace( '/\s+/u', ' ', $main ) );

	if ( '' !== $main ) {
		array_unshift( $keys, $main );
	}

	$unique = array();
	foreach ( $keys as $key ) {
		$key = traveliz_attractions_trim_edges( preg_replace( '/\s+/u', ' ', (string) $key ) );
		if ( mb_strlen( $key, 'UTF-8' ) < 2 ) {
			continue;
		}
		$norm = traveliz_attractions_normalize_search_text( $key );
		if ( '' === $norm || isset( $unique[ $norm ] ) ) {
			continue;
		}
		$unique[ $norm ] = $key;
	}

	return array_values( $unique );
}

/**
 * Варианты строки для SQL LIKE: исходный ключ и ключ без дефиса/гереша.
 *
 * @param string $key Ключ поиска.
 * @return string[]
 */
function traveliz_attractions_search_like_variants( $key ) {
	$key      = trim( (string) $key );
	$variants = array( $key );
	$plain    = str_replace( array( '-', '־', '–', '—', "'", '’', '׳' ), '', $key );
	$plain    = trim( preg_replace( '/\s+/u', ' ', $plain ) );
	if ( '' !== $plain && $plain !== $key ) {
		$variants[] = $plain;
	}

	$parts = preg_split( '/[\s\-־–—]+/u', $key );
	if ( is_array( $parts ) ) {
		foreach ( $parts as $part ) {
			$part = traveliz_attractions_trim_edges( $part );
			if ( mb_strlen( traveliz_attractions_normalize_search_text( $part ), 'UTF-8' ) >= 5 ) {
				$variants[] = $part;
			}
		}
	}

	return array_values( array_unique( array_filter( $variants ) ) );
}

/**
 * Оценка совпадения страницы с ключами.
 *
 * @param array    $post Запись: title, slug, content.
 * @param string[] $keys Ключи поиска.
 * @return int
 */
function traveliz_attractions_score_match( array $post, array $keys ) {
	$title_n   = traveliz_attractions_normalize_search_text( $post['title'] );
	$slug_n    = traveliz_attractions_normalize_search_text( rawurldecode( (string) $post['slug'] ) );
	$content_n = traveliz_attractions_normalize_search_text( $post['content'] );
	$score     = 0;

	foreach ( $keys as $key ) {
		$key_n = traveliz_attractions_normalize_search_text( $key );
		if ( '' === $key_n ) {
			continue;
		}

		if ( $title_n === $key_n ) {
			$score = max( $score, 100000 );
			continue;
		}
		if ( '' !== $title_n && false !== mb_strpos( $title_n, $key_n, 0, 'UTF-8' ) ) {
			$score = max( $score, 20000 + mb_strlen( $key_n, 'UTF-8' ) );
		} elseif ( '' !== $title_n && mb_strlen( $title_n, 'UTF-8' ) >= 3 && false !== mb_strpos( $key_n, $title_n, 0, 'UTF-8' ) ) {
			$score = max( $score, 15000 + mb_strlen( $title_n, 'UTF-8' ) );
		}

		if ( '' !== $slug_n && false !== mb_strpos( $slug_n, $key_n, 0, 'UTF-8' ) ) {
			$score = max( $score, 12000 );
		}

		if ( '' !== $content_n && false !== mb_strpos( $content_n, $key_n, 0, 'UTF-8' ) ) {
			$score = max( $score, 1000 );
		}

		$parts = preg_split( '/[\s\-־–—]+/u', $key );
		if ( ! is_array( $parts ) ) {
			continue;
		}
		foreach ( $parts as $part ) {
			$part_n = traveliz_attractions_normalize_search_text( $part );
			$part_len = mb_strlen( $part_n, 'UTF-8' );
			if ( $part_len < 5 ) {
				continue;
			}
			if ( '' !== $title_n && false !== mb_strpos( $title_n, $part_n, 0, 'UTF-8' ) ) {
				$score = max( $score, 4000 + ( $part_len * 100 ) );
			} elseif ( '' !== $content_n && false !== mb_strpos( $content_n, $part_n, 0, 'UTF-8' ) ) {
				$score = max( $score, 1000 + $part_len );
			}
		}
	}

	return $score;
}

/**
 * Ищет до 8 совпадений.
 *
 * @param string $title Заголовок для поиска.
 * @return array<int, array{id:int,title:string,url:string,post_type:string}>
 */
function traveliz_attractions_find_articles( $title ) {
	$keys = traveliz_attractions_extract_search_keys( $title );
	if ( empty( $keys ) ) {
		return array();
	}

	$post_types = traveliz_attractions_find_article_post_types();
	global $wpdb;

	$type_placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
	$candidates        = array();

	foreach ( $keys as $key ) {
		foreach ( traveliz_attractions_search_like_variants( $key ) as $variant ) {
			$like   = '%' . $wpdb->esc_like( $variant ) . '%';
			$params = array_merge( $post_types, array( $like, $like, $like ) );
			$sql    = $wpdb->prepare(
				"SELECT ID, post_title, post_name, post_type, post_content
				FROM {$wpdb->posts}
				WHERE post_status = 'publish'
				AND post_type IN ({$type_placeholders})
				AND (post_title LIKE %s OR post_name LIKE %s OR post_content LIKE %s)
				LIMIT 40",
				$params
			);
			$rows = $wpdb->get_results( $sql, ARRAY_A );
			if ( ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $row ) {
				$candidates[ (int) $row['ID'] ] = $row;
			}
		}
	}

	$scored = array();
	foreach ( $candidates as $row ) {
		$score = traveliz_attractions_score_match(
			array(
				'title'   => (string) $row['post_title'],
				'slug'    => (string) $row['post_name'],
				'content' => wp_strip_all_tags( (string) $row['post_content'] ),
			),
			$keys
		);
		if ( $score < 1000 ) {
			continue;
		}
		$scored[] = array(
			'id'        => (int) $row['ID'],
			'title'     => html_entity_decode( wp_strip_all_tags( (string) $row['post_title'] ), ENT_QUOTES, 'UTF-8' ),
			'url'       => get_permalink( (int) $row['ID'] ),
			'post_type' => (string) $row['post_type'],
			'score'     => $score,
		);
	}

	usort(
		$scored,
		static function ( $a, $b ) {
			if ( $a['score'] === $b['score'] ) {
				return $a['id'] - $b['id'];
			}
			return $b['score'] - $a['score'];
		}
	);

	if ( ! empty( $scored ) ) {
		$best  = (int) $scored[0]['score'];
		$floor = $best >= 15000 ? 15000 : 4000;
		$scored = array_values(
			array_filter(
				$scored,
				static function ( $item ) use ( $floor ) {
					return (int) $item['score'] >= $floor;
				}
			)
		);
	}

	$matches = array();
	foreach ( array_slice( $scored, 0, 8 ) as $item ) {
		$url = is_string( $item['url'] ) ? $item['url'] : '';
		if ( '' === $url ) {
			continue;
		}
		$matches[] = array(
			'id'        => $item['id'],
			'title'     => $item['title'],
			'url'       => $url,
			'post_type' => $item['post_type'],
		);
	}

	return $matches;
}

/**
 * AJAX: поиск статьи по заголовку.
 */
function traveliz_attractions_find_article_ajax() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
	}
	check_ajax_referer( 'traveliz_attractions_find_article', 'nonce' );

	$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	wp_send_json_success(
		array(
			'matches' => traveliz_attractions_find_articles( $title ),
			'keys'    => traveliz_attractions_extract_search_keys( $title ),
		)
	);
}
add_action( 'wp_ajax_traveliz_attractions_find_article', 'traveliz_attractions_find_article_ajax' );

/**
 * Скрипт только на экране редактирования записи.
 *
 * @param string $hook Текущий admin hook.
 */
function traveliz_attractions_find_article_assets( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$script_path = get_template_directory() . '/js/admin-attractions-find-article.js';
	$script_ver  = file_exists( $script_path ) ? (string) filemtime( $script_path ) : '1.0.0';

	wp_enqueue_script(
		'traveliz-attractions-find-article',
		get_template_directory_uri() . '/js/admin-attractions-find-article.js',
		array( 'jquery' ),
		$script_ver,
		true
	);
	wp_localize_script(
		'traveliz-attractions-find-article',
		'travelizAttractionsFindArticle',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'traveliz_attractions_find_article' ),
		)
	);

	wp_register_style( 'traveliz-attractions-find-article', false, array(), $script_ver );
	wp_enqueue_style( 'traveliz-attractions-find-article' );
	wp_add_inline_style(
		'traveliz-attractions-find-article',
		'.traveliz-find-article-wrap{margin-top:6px}.traveliz-find-article-status{margin-top:6px;font-size:12px;line-height:1.4}.traveliz-find-article-list{margin:6px 0 0;padding:0;list-style:none}.traveliz-find-article-list button{display:block;width:100%;text-align:right;margin:0 0 4px;padding:4px 8px;cursor:pointer;background:#fff;border:1px solid #c3c4c7;border-radius:3px}.traveliz-find-article-list button:hover{border-color:#2271b1}'
	);
}
add_action( 'admin_enqueue_scripts', 'traveliz_attractions_find_article_assets' );

