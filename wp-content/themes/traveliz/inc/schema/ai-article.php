<?php
/**
 * Tourist article Schema.org import, ChatGPT export, and review date.
 *
 * @package traveliz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TRAVELIZ_AI_SCHEMA_META', '_traveliz_ai_schema_json' );
define( 'TRAVELIZ_AI_REVIEWED_META', '_traveliz_article_reviewed' );

/**
 * Service templates that are not tourist articles.
 *
 * @return string[]
 */
function traveliz_ai_service_templates() {
	return array(
		'front-page.php',
		'page-about_us.php',
		'page-contact.php',
		'page-reviews.php',
		'page-lending.php',
		'page-test.php',
	);
}

/**
 * Whether the page is a tourist article.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function traveliz_ai_is_tourist_article( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 || get_post_type( $post_id ) !== 'page' ) {
		return false;
	}
	if ( (int) get_option( 'page_on_front' ) === $post_id ) {
		return false;
	}

	$template = (string) get_page_template_slug( $post_id );
	if ( in_array( $template, traveliz_ai_service_templates(), true ) ) {
		return false;
	}

	$title = trim( wp_strip_all_tags( get_the_title( $post_id ) ) );
	$slug  = (string) get_post_field( 'post_name', $post_id );
	$service_titles = array( 'מפת האתר', 'מלונות ביפן' );
	if ( in_array( $title, $service_titles, true ) ) {
		return false;
	}
	if ( false !== strpos( $slug, 'sitemap' ) || false !== strpos( $slug, 'calculator' ) ) {
		return false;
	}

	return true;
}

/**
 * Saved imported schema array, or null.
 *
 * @param int $post_id Post ID.
 * @return array|null
 */
function traveliz_ai_get_saved_schema( $post_id ) {
	$raw = get_post_meta( (int) $post_id, TRAVELIZ_AI_SCHEMA_META, true );
	if ( ! is_string( $raw ) || trim( $raw ) === '' ) {
		return null;
	}
	$data = json_decode( $raw, true );
	return is_array( $data ) ? $data : null;
}

/**
 * Whether the page currently uses the imported schema.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function traveliz_ai_page_has_schema( $post_id ) {
	return traveliz_ai_is_tourist_article( $post_id ) && null !== traveliz_ai_get_saved_schema( $post_id );
}

/**
 * Review date source: saved review time, otherwise page modified time.
 *
 * @param int $post_id Post ID.
 * @return string MySQL datetime in site timezone, or empty.
 */
function traveliz_ai_reviewed_mysql( $post_id ) {
	$saved = get_post_meta( (int) $post_id, TRAVELIZ_AI_REVIEWED_META, true );
	if ( is_string( $saved ) && preg_match( '/^\d{4}-\d{2}-\d{2}/', $saved ) ) {
		return $saved;
	}
	$modified = get_post_modified_time( 'Y-m-d H:i:s', false, $post_id );
	return is_string( $modified ) ? $modified : '';
}

/**
 * Review date as Y-m-d.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function traveliz_ai_reviewed_date( $post_id ) {
	$mysql = traveliz_ai_reviewed_mysql( $post_id );
	return $mysql !== '' ? substr( $mysql, 0, 10 ) : '';
}

/**
 * Print the review date once, only on tourist articles.
 */
function traveliz_ai_render_reviewed_date() {
	if ( ! is_singular( 'page' ) ) {
		return;
	}
	$post_id = (int) get_queried_object_id();
	if ( ! traveliz_ai_is_tourist_article( $post_id ) ) {
		return;
	}
	if ( ! empty( $GLOBALS['traveliz_ai_date_printed'] ) ) {
		return;
	}

	$iso = traveliz_ai_reviewed_date( $post_id );
	if ( $iso === '' ) {
		return;
	}
	$display = date_i18n( 'd.m.Y', strtotime( $iso . ' 00:00:00' ) );
	$GLOBALS['traveliz_ai_date_printed'] = true;

	echo '<div class="container article-reviewed-date-wrap"><p class="article-reviewed-date"><time datetime="' . esc_attr( $iso ) . '">' . esc_html( $display ) . '</time></p></div>';
}

/**
 * Update review date when a tourist article is saved.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function traveliz_ai_touch_reviewed_date( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! $post || $post->post_type !== 'page' || ! traveliz_ai_is_tourist_article( $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, TRAVELIZ_AI_REVIEWED_META, current_time( 'mysql' ) );
}
add_action( 'save_post_page', 'traveliz_ai_touch_reviewed_date', 20, 2 );

/**
 * Front styles for the review date.
 */
function traveliz_ai_enqueue_front_assets() {
	if ( ! is_singular( 'page' ) || ! traveliz_ai_is_tourist_article( get_queried_object_id() ) ) {
		return;
	}
	$path = get_template_directory() . '/css/article-reviewed-date.css';
	wp_enqueue_style(
		'traveliz-article-reviewed-date',
		get_template_directory_uri() . '/css/article-reviewed-date.css',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1'
	);
}
add_action( 'wp_enqueue_scripts', 'traveliz_ai_enqueue_front_assets', 1000 );

/**
 * Default ChatGPT prompts.
 *
 * @return array{1:string,2:string}
 */
function traveliz_ai_default_prompts() {
	$prompt_1 = <<<PROMPT
Прочитай файл статьи. Верни только один JSON без markdown и без пояснений.
Не собирай полный Schema.org и не пиши @graph.

Структура JSON:
{
  "page_type": "Article | TouristTrip | Place",
  "article_meta": {
    "headline": "",
    "description": "",
    "language": "",
    "primary_country_en": "",
    "primary_region_en": ""
  },
  "main_entity": {
    "schema_types": [],
    "name_local": "",
    "name_en": "",
    "description": "",
    "parent_location_en": "",
    "coordinates": { "lat": null, "lng": null },
    "official_website": null,
    "wikidata_url": null,
    "is_accessible_for_free": null,
    "ticket_price": { "adult": null, "child": null, "currency": null },
    "opening_hours": null
  },
  "attributes": {
    "car_required": null,
    "public_transport_available": null,
    "suitable_for_children": null,
    "recommended_child_age": null,
    "stroller_friendly": null,
    "wheelchair_accessible": null,
    "difficulty_level": null,
    "recommended_duration_value": null,
    "recommended_duration_unit": null,
    "best_season": null,
    "rainy_day_suitable": null,
    "advance_booking_required": null,
    "estimated_budget_level": null
  },
  "mentioned_places": [
    {
      "name_local": "",
      "name_en": "",
      "schema_types": [],
      "short_description": ""
    }
  ],
  "itinerary_days": [],
  "faq": [
    { "question": "", "answer": "" }
  ]
}

Правила:
- Только факты из статьи. Нет данных — null.
- Нельзя добавлять место, цену, часы работы или факт, которого нет в статье.
- Общеизвестная география разрешена: страна, регион, координаты, Wikidata.
- Тексты и name_local на языке статьи. name_en, primary_country_en, primary_region_en на английском.
- У каждого места в mentioned_places своё короткое описание.
- Родительскую страну и регионы включить в mentioned_places.
- Если статья не маршрут по дням, itinerary_days = [].
- page_type: Place — страница про место. TouristTrip — маршрут на N дней. Иначе Article.
- Пустые блоки схемы остаются пустыми. Не выдумывать FAQ, места и атрибуты.

Допустимые значения attributes:
- car_required: "Да" | "Нет" | "Рекомендуется" | "Частично" | null
- public_transport_available: "Высокая доступность" | "Ограниченно" | "Нет" | null
- suitable_for_children: "Да" | "Нет" | "С ограничениями" | null
- recommended_child_age: "Любой" | "3+" | "6+" | "12+" | null
- stroller_friendly: "Да" | "Нет" | "Частично" | null
- wheelchair_accessible: "Да" | "Нет" | "Частично" | null
- difficulty_level: "Легкий" | "Средний" | "Сложный" | null
- recommended_duration_unit: "дней" | "часов" | null
- rainy_day_suitable: "Да" | "Нет" | null
- advance_booking_required: "Да" | "Нет" | null
- estimated_budget_level: "Бесплатно" | "Бюджетно" | "Средний" | "Высокий" | null

car_required заполнять только если статья прямо говорит, нужна ли машина.
PROMPT;

	$prompt_2 = <<<PROMPT
Проверь JSON из предыдущего ответа.
Верни только исправленный JSON, без markdown и без пояснений.
Убери любой факт, место, цену, часы работы, FAQ или атрибут, которых нет в статье.
Оставь null там, где данных нет.
Не добавляй @graph и не собирай полный Schema.org.
Сохрани ту же структуру JSON.
PROMPT;

	return array(
		1 => $prompt_1,
		2 => $prompt_2,
	);
}

/**
 * Saved prompt text.
 *
 * @param int $number Prompt number.
 * @return string
 */
function traveliz_ai_get_prompt( $number ) {
	$defaults = traveliz_ai_default_prompts();
	$saved    = get_option( 'traveliz_ai_prompt_' . (int) $number, '' );
	if ( is_string( $saved ) && trim( $saved ) !== '' ) {
		return $saved;
	}
	return isset( $defaults[ $number ] ) ? $defaults[ $number ] : '';
}

/**
 * Admin menu for prompt editing.
 */
function traveliz_ai_admin_menu() {
	add_options_page(
		'Промпты Schema.org',
		'Промпты Schema.org',
		'manage_options',
		'traveliz-schema-prompts',
		'traveliz_ai_render_prompts_page'
	);
}
add_action( 'admin_menu', 'traveliz_ai_admin_menu' );

/**
 * Render prompt editor.
 */
function traveliz_ai_render_prompts_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_POST['traveliz_ai_prompts_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['traveliz_ai_prompts_nonce'] ) ), 'traveliz_ai_prompts' ) ) {
		update_option( 'traveliz_ai_prompt_1', isset( $_POST['traveliz_ai_prompt_1'] ) ? wp_unslash( $_POST['traveliz_ai_prompt_1'] ) : '', false );
		update_option( 'traveliz_ai_prompt_2', isset( $_POST['traveliz_ai_prompt_2'] ) ? wp_unslash( $_POST['traveliz_ai_prompt_2'] ) : '', false );
		echo '<div class="updated"><p>Промпты сохранены.</p></div>';
	}
	?>
	<div class="wrap">
		<h1>Промпты Schema.org</h1>
		<form method="post">
			<?php wp_nonce_field( 'traveliz_ai_prompts', 'traveliz_ai_prompts_nonce' ); ?>
			<h2>Первый промпт</h2>
			<textarea name="traveliz_ai_prompt_1" rows="18" style="width:100%;font-family:monospace;"><?php echo esc_textarea( traveliz_ai_get_prompt( 1 ) ); ?></textarea>
			<h2>Промпт проверки</h2>
			<textarea name="traveliz_ai_prompt_2" rows="10" style="width:100%;font-family:monospace;"><?php echo esc_textarea( traveliz_ai_get_prompt( 2 ) ); ?></textarea>
			<?php submit_button( 'Сохранить' ); ?>
		</form>
	</div>
	<?php
}

/**
 * ChatGPT button in the WordPress admin bar.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function traveliz_ai_admin_bar( $bar ) {
	if ( ! is_admin_bar_showing() || ! is_singular( 'page' ) ) {
		return;
	}
	$post_id = (int) get_queried_object_id();
	if ( ! traveliz_ai_is_tourist_article( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'traveliz-chatgpt',
			'title' => 'ChatGPT',
			'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=traveliz_chatgpt_zip&post_id=' . $post_id ), 'traveliz_chatgpt_zip_' . $post_id ),
		)
	);
}
add_action( 'admin_bar_menu', 'traveliz_ai_admin_bar', 80 );

/**
 * Also show the ChatGPT button while editing a tourist article.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function traveliz_ai_admin_bar_editor( $bar ) {
	if ( ! is_admin() ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->base !== 'post' || $screen->post_type !== 'page' ) {
		return;
	}
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	if ( ! traveliz_ai_is_tourist_article( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'traveliz-chatgpt',
			'title' => 'ChatGPT',
			'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=traveliz_chatgpt_zip&post_id=' . $post_id ), 'traveliz_chatgpt_zip_' . $post_id ),
		)
	);
}
add_action( 'admin_bar_menu', 'traveliz_ai_admin_bar_editor', 80 );

/**
 * Collect article text for the ChatGPT export.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function traveliz_ai_article_export_text( $post_id ) {
	$lines   = array();
	$lines[] = 'PAGE_ID: ' . (int) $post_id;
	$lines[] = 'TITLE: ' . traveliz_schema_clean_text( get_the_title( $post_id ) );
	$lines[] = 'URL: ' . get_permalink( $post_id );

	$ancestors = array_reverse( get_post_ancestors( $post_id ) );
	$names     = array();
	foreach ( $ancestors as $ancestor_id ) {
		$names[] = traveliz_schema_clean_text( get_the_title( $ancestor_id ) );
	}
	$lines[] = 'ANCESTORS: ' . implode( ' > ', $names );
	$lines[] = '';

	$content = traveliz_schema_clean_text( get_post_field( 'post_content', $post_id ) );
	if ( $content !== '' ) {
		$lines[] = $content;
		$lines[] = '';
	}

	$rows = get_field( 's_flexibol_constructor', $post_id );
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$chunks = array();
			traveliz_ai_collect_export_text( $row, $chunks );
			$chunks = array_values( array_unique( array_filter( $chunks ) ) );
			if ( $chunks ) {
				$lines[] = implode( "\n", $chunks );
				$lines[] = '';
			}
		}
	}

	return implode( "\n", $lines );
}

/**
 * Collect visible text and skip buttons, links, and media keys.
 *
 * @param mixed $value Value.
 * @param array $out   Collected strings.
 * @param string $key  Current key.
 */
function traveliz_ai_collect_export_text( $value, array &$out, $key = '' ) {
	$skip = array( 'acf_fc_layout', 'ID', 'id', 'url', 'sizes', 'button', 'btn', 'link', 'image', 'img', 'icon', 'photo', 'video' );
	$key_l = strtolower( (string) $key );
	foreach ( $skip as $needle ) {
		if ( $key_l === $needle || false !== strpos( $key_l, 'button' ) || false !== strpos( $key_l, 'image' ) ) {
			return;
		}
	}

	if ( is_scalar( $value ) ) {
		$text = traveliz_schema_clean_text( $value );
		if ( $text !== '' && ! preg_match( '#^https?://#i', $text ) ) {
			$out[] = $text;
		}
		return;
	}
	if ( ! is_array( $value ) ) {
		return;
	}
	foreach ( $value as $child_key => $child ) {
		traveliz_ai_collect_export_text( $child, $out, (string) $child_key );
	}
}

/**
 * Download ZIP with article text and both prompts.
 */
function traveliz_ai_download_zip() {
	$post_id = isset( $_GET['post_id'] ) ? (int) $_GET['post_id'] : 0;
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ! traveliz_ai_is_tourist_article( $post_id ) ) {
		wp_die( 'Недостаточно прав.' );
	}
	check_admin_referer( 'traveliz_chatgpt_zip_' . $post_id );

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( 'ZipArchive недоступен.' );
	}

	$tmp = wp_tempnam( 'traveliz-chatgpt-' . $post_id . '.zip' );
	$zip = new ZipArchive();
	if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
		wp_die( 'Не удалось создать ZIP.' );
	}
	$zip->addFromString( '1-article-' . $post_id . '.txt', traveliz_ai_article_export_text( $post_id ) );
	$zip->addFromString( '2-prompt-1.txt', traveliz_ai_get_prompt( 1 ) );
	$zip->addFromString( '3-prompt-2.txt', traveliz_ai_get_prompt( 2 ) );
	$zip->close();

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="chatgpt-article-' . $post_id . '.zip"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp );
	unlink( $tmp );
	exit;
}
add_action( 'admin_post_traveliz_chatgpt_zip', 'traveliz_ai_download_zip' );

/**
 * Register the Schema.org metabox on tourist articles.
 */
function traveliz_ai_add_metabox() {
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	if ( ! $post_id || ! traveliz_ai_is_tourist_article( $post_id ) ) {
		return;
	}
	add_meta_box(
		'traveliz-schema-ai',
		'Schema.org / AI',
		'traveliz_ai_render_metabox',
		'page',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_page', 'traveliz_ai_add_metabox' );

/**
 * Keep the Schema.org box open.
 *
 * @param mixed $closed Closed box ids.
 * @return mixed
 */
function traveliz_ai_keep_metabox_open( $closed ) {
	if ( ! is_array( $closed ) ) {
		return $closed;
	}
	return array_values( array_diff( $closed, array( 'traveliz-schema-ai' ) ) );
}
add_filter( 'get_user_option_closedpostboxes_page', 'traveliz_ai_keep_metabox_open' );

/**
 * Metabox markup.
 *
 * @param WP_Post $post Post.
 */
function traveliz_ai_render_metabox( $post ) {
	$saved  = get_post_meta( $post->ID, TRAVELIZ_AI_SCHEMA_META, true );
	$status = ( is_string( $saved ) && trim( $saved ) !== '' ) ? 'Схема сохранена.' : 'Схема ещё не импортирована.';
	wp_nonce_field( 'traveliz_schema_ai_save', 'traveliz_schema_ai_nonce' );
	?>
	<p>
		<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=traveliz_chatgpt_zip&post_id=' . (int) $post->ID ), 'traveliz_chatgpt_zip_' . (int) $post->ID ) ); ?>">Скачать статью с промптами</a>
		<button type="button" class="button button-primary" id="traveliz-schema-ai-import">Импортировать</button>
	</p>
	<textarea id="traveliz-schema-ai-json" name="traveliz_schema_ai_json" rows="14" style="width:100%;font-family:monospace;"><?php echo esc_textarea( is_string( $saved ) ? $saved : '' ); ?></textarea>
	<p id="traveliz-schema-ai-status"><?php echo esc_html( $status ); ?></p>
	<p>Чтобы удалить схему и её содержимое, выделите JSON в поле, нажмите Delete и затем „Импортировать“ или „Сохранить“.</p>
	<?php
}

/**
 * Admin assets for the Schema.org box.
 *
 * @param string $hook Current admin page.
 */
function traveliz_ai_admin_assets( $hook ) {
	if ( $hook !== 'post.php' && $hook !== 'post-new.php' ) {
		return;
	}
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	if ( ! traveliz_ai_is_tourist_article( $post_id ) ) {
		return;
	}
	$path = get_template_directory() . '/js/schema-ai-admin.js';
	wp_enqueue_script(
		'traveliz-schema-ai-admin',
		get_template_directory_uri() . '/js/schema-ai-admin.js',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1',
		true
	);
	$order = get_user_option( 'meta-box-order_page' );
	$user_ordered = false;
	if ( is_array( $order ) ) {
		foreach ( $order as $column ) {
			if ( is_string( $column ) && false !== strpos( $column, 'traveliz-schema-ai' ) ) {
				$user_ordered = true;
				break;
			}
		}
	}
	wp_localize_script(
		'traveliz-schema-ai-admin',
		'travelizSchemaAi',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'traveliz_schema_ai_import' ),
			'postId'      => $post_id,
			'userOrdered' => $user_ordered,
		)
	);
}
add_action( 'admin_enqueue_scripts', 'traveliz_ai_admin_assets' );

/**
 * Normalize and store imported JSON. Empty input deletes the schema.
 *
 * @param int    $post_id Post ID.
 * @param string $raw     Raw JSON or empty string.
 * @return array{ok:bool,message:string,json:string}
 */
function traveliz_ai_store_schema( $post_id, $raw ) {
	$raw = trim( (string) $raw );
	if ( $raw === '' ) {
		delete_post_meta( $post_id, TRAVELIZ_AI_SCHEMA_META );
		return array(
			'ok'      => true,
			'message' => 'Схема удалена.',
			'json'    => '',
		);
	}

	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return array(
			'ok'      => false,
			'message' => 'JSON не разобран.',
			'json'    => $raw,
		);
	}
	$type = isset( $data['page_type'] ) ? (string) $data['page_type'] : '';
	if ( ! in_array( $type, array( 'Article', 'TouristTrip', 'Place' ), true ) ) {
		return array(
			'ok'      => false,
			'message' => 'В JSON нужен page_type: Article, TouristTrip или Place.',
			'json'    => $raw,
		);
	}

	$pretty = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
	update_post_meta( $post_id, TRAVELIZ_AI_SCHEMA_META, $pretty );
	return array(
		'ok'      => true,
		'message' => 'Схема сохранена.',
		'json'    => $pretty,
	);
}

/**
 * Save schema from the page editor.
 *
 * @param int $post_id Post ID.
 */
function traveliz_ai_save_metabox( $post_id ) {
	if ( ! isset( $_POST['traveliz_schema_ai_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['traveliz_schema_ai_nonce'] ) ), 'traveliz_schema_ai_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ! traveliz_ai_is_tourist_article( $post_id ) ) {
		return;
	}
	$raw = isset( $_POST['traveliz_schema_ai_json'] ) ? wp_unslash( $_POST['traveliz_schema_ai_json'] ) : '';
	traveliz_ai_store_schema( $post_id, $raw );
}
add_action( 'save_post_page', 'traveliz_ai_save_metabox', 30 );

/**
 * AJAX import.
 */
function traveliz_ai_ajax_import() {
	$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	check_ajax_referer( 'traveliz_schema_ai_import', 'nonce' );
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ! traveliz_ai_is_tourist_article( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Недостаточно прав.' ) );
	}
	$raw    = isset( $_POST['json'] ) ? wp_unslash( $_POST['json'] ) : '';
	$result = traveliz_ai_store_schema( $post_id, $raw );
	if ( empty( $result['ok'] ) ) {
		wp_send_json_error( array( 'message' => $result['message'] ) );
	}
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_traveliz_schema_ai_import', 'traveliz_ai_ajax_import' );

/**
 * Drop empty schema values.
 *
 * @param mixed $value Value.
 * @return mixed
 */
function traveliz_ai_clean_schema_value( $value ) {
	if ( is_array( $value ) ) {
		$clean = array();
		foreach ( $value as $key => $item ) {
			$item = traveliz_ai_clean_schema_value( $item );
			if ( null === $item || '' === $item || array() === $item ) {
				continue;
			}
			$clean[ $key ] = $item;
		}
		return $clean;
	}
	if ( is_string( $value ) ) {
		$value = trim( $value );
		return $value === '' ? null : $value;
	}
	return $value;
}

/**
 * Expert data for a tourist article.
 *
 * @param int $post_id Post ID.
 * @return array{name:string,role:string,image:string,url:string,description:string}
 */
function traveliz_ai_get_expert( $post_id ) {
	$expert = array(
		'name'        => '',
		'role'        => '',
		'image'       => '',
		'url'         => home_url( '/' ),
		'description' => '',
	);

	$sources = array( (int) $post_id );
	$about   = get_page_by_path( 'אודותינו' );
	if ( ! $about ) {
		$about_id = 677;
	} else {
		$about_id = (int) $about->ID;
	}
	$sources[] = $about_id;

	foreach ( $sources as $source_id ) {
		$rows = get_field( 's_flexibol_constructor', $source_id );
		if ( ! is_array( $rows ) ) {
			continue;
		}
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ( $row['acf_fc_layout'] ?? '' ) !== 's_flexibol_expert' ) {
				continue;
			}
			$name = traveliz_schema_clean_text( $row['s_flexibol_expert_name'] ?? '' );
			if ( $name === '' ) {
				continue;
			}
			$expert['name']        = $name;
			$expert['role']        = traveliz_schema_clean_text( $row['s_flexibol_expert_role'] ?? '' );
			$expert['description'] = traveliz_schema_clean_text( $row['s_flexibol_expert_body'] ?? '' );
			$photo                 = $row['s_flexibol_expert_photo'] ?? '';
			if ( is_array( $photo ) && ! empty( $photo['url'] ) ) {
				$expert['image'] = (string) $photo['url'];
			} elseif ( is_numeric( $photo ) ) {
				$expert['image'] = (string) wp_get_attachment_image_url( (int) $photo, 'full' );
			} elseif ( is_string( $photo ) ) {
				$expert['image'] = $photo;
			}
			$expert['url'] = get_permalink( $about_id ) ? get_permalink( $about_id ) : home_url( '/' );
			return $expert;
		}
	}

	return $expert;
}

/**
 * Article image URL.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function traveliz_ai_article_image( $post_id ) {
	$thumb = get_the_post_thumbnail_url( $post_id, 'full' );
	if ( $thumb ) {
		return $thumb;
	}
	$header = get_field( 'header_background', $post_id );
	if ( is_array( $header ) && ! empty( $header['url'] ) ) {
		return (string) $header['url'];
	}
	if ( is_numeric( $header ) ) {
		return (string) wp_get_attachment_image_url( (int) $header, 'full' );
	}
	return is_string( $header ) ? $header : '';
}

/**
 * Build breadcrumb node.
 *
 * @param int    $post_id  Post ID.
 * @param string $page_url Page URL.
 * @return array
 */
function traveliz_ai_breadcrumb_node( $post_id, $page_url ) {
	$items   = array();
	$items[] = array(
		'@type'    => 'ListItem',
		'position' => 1,
		'name'     => 'Home',
		'item'     => home_url( '/' ),
	);
	$position  = 2;
	$ancestors = array_reverse( get_post_ancestors( $post_id ) );
	foreach ( $ancestors as $ancestor_id ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $position,
			'name'     => traveliz_schema_clean_text( get_the_title( $ancestor_id ) ),
			'item'     => get_permalink( $ancestor_id ),
		);
		$position++;
	}
	$items[] = array(
		'@type'    => 'ListItem',
		'position' => $position,
		'name'     => traveliz_schema_clean_text( get_the_title( $post_id ) ),
		'item'     => $page_url,
	);

	return array(
		'@type'           => 'BreadcrumbList',
		'@id'             => $page_url . '#breadcrumb',
		'itemListElement' => $items,
	);
}

/**
 * Build the new JSON-LD graph from saved article JSON.
 *
 * @param int $post_id Post ID.
 * @return array|null
 */
function traveliz_ai_build_graph( $post_id ) {
	$data = traveliz_ai_get_saved_schema( $post_id );
	if ( ! $data ) {
		return null;
	}

	$page_url = traveliz_schema_canonical_url( get_permalink( $post_id ) );
	$home     = traveliz_schema_canonical_url( home_url( '/' ) );
	$expert   = traveliz_ai_get_expert( $post_id );
	$meta     = isset( $data['article_meta'] ) && is_array( $data['article_meta'] ) ? $data['article_meta'] : array();
	$entity   = isset( $data['main_entity'] ) && is_array( $data['main_entity'] ) ? $data['main_entity'] : array();
	$type     = isset( $data['page_type'] ) ? (string) $data['page_type'] : 'Article';

	$published = get_post_time( 'c', true, $post_id );
	$reviewed  = traveliz_ai_reviewed_date( $post_id );
	$language  = ! empty( $meta['language'] ) ? (string) $meta['language'] : 'he';
	$headline  = ! empty( $meta['headline'] ) ? (string) $meta['headline'] : traveliz_schema_clean_text( get_the_title( $post_id ) );
	$desc      = ! empty( $meta['description'] ) ? (string) $meta['description'] : '';
	$image     = traveliz_ai_article_image( $post_id );

	$org_id     = $home . '#organization';
	$site_id    = $home . '#website';
	$person_id  = $home . '#person';
	$article_id = $page_url . '#article';
	$webpage_id = $page_url . '#webpage';

	$graph   = array();
	$graph[] = traveliz_ai_clean_schema_value(
		array(
			'@type' => array( 'Organization', 'TravelAgency' ),
			'@id'   => $org_id,
			'name'  => get_bloginfo( 'name' ),
			'url'   => $home,
		)
	);
	$graph[] = array(
		'@type'     => 'WebSite',
		'@id'       => $site_id,
		'url'       => $home,
		'name'      => get_bloginfo( 'name' ),
		'publisher' => array( '@id' => $org_id ),
	);
	$graph[] = traveliz_ai_clean_schema_value(
		array(
			'@type'       => 'Person',
			'@id'         => $person_id,
			'name'        => $expert['name'],
			'jobTitle'    => $expert['role'],
			'description' => $expert['description'],
			'image'       => $expert['image'],
			'url'         => $expert['url'],
		)
	);
	$graph[] = traveliz_ai_breadcrumb_node( $post_id, $page_url );

	$main_id = $article_id;
	if ( in_array( $type, array( 'Place', 'TouristTrip' ), true ) ) {
		$schema_types = array();
		if ( ! empty( $entity['schema_types'] ) && is_array( $entity['schema_types'] ) ) {
			foreach ( $entity['schema_types'] as $schema_type ) {
				$schema_type = trim( (string) $schema_type );
				if ( $schema_type !== '' ) {
					$schema_types[] = $schema_type;
				}
			}
		}
		if ( ! $schema_types ) {
			$schema_types[] = $type === 'TouristTrip' ? 'TouristTrip' : 'Place';
		}
		$main_id   = $page_url . ( $type === 'TouristTrip' ? '#trip' : '#place' );
		$main_node = array(
			'@type'       => count( $schema_types ) === 1 ? $schema_types[0] : $schema_types,
			'@id'         => $main_id,
			'name'        => $entity['name_local'] ?? ( $entity['name_en'] ?? '' ),
			'alternateName' => $entity['name_en'] ?? '',
			'description' => $entity['description'] ?? '',
			'url'         => $page_url,
		);
		if ( ! empty( $entity['coordinates']['lat'] ) && ! empty( $entity['coordinates']['lng'] ) ) {
			$main_node['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $entity['coordinates']['lat'],
				'longitude' => $entity['coordinates']['lng'],
			);
		}
		if ( ! empty( $entity['official_website'] ) ) {
			$main_node['sameAs'] = $entity['official_website'];
		}
		if ( ! empty( $entity['wikidata_url'] ) ) {
			$same = isset( $main_node['sameAs'] ) ? (array) $main_node['sameAs'] : array();
			$same[] = $entity['wikidata_url'];
			$main_node['sameAs'] = $same;
		}
		if ( array_key_exists( 'is_accessible_for_free', $entity ) && null !== $entity['is_accessible_for_free'] && '' !== $entity['is_accessible_for_free'] ) {
			$main_node['isAccessibleForFree'] = (bool) $entity['is_accessible_for_free'];
		}
		if ( ! empty( $entity['opening_hours'] ) ) {
			$main_node['openingHours'] = $entity['opening_hours'];
		}
		if ( $type === 'TouristTrip' && ! empty( $data['itinerary_days'] ) && is_array( $data['itinerary_days'] ) ) {
			$main_node['itinerary'] = $data['itinerary_days'];
		}
		$graph[] = traveliz_ai_clean_schema_value( $main_node );
	}

	$mentions = array();
	if ( ! empty( $data['mentioned_places'] ) && is_array( $data['mentioned_places'] ) ) {
		foreach ( $data['mentioned_places'] as $index => $place ) {
			if ( ! is_array( $place ) ) {
				continue;
			}
			$name = traveliz_schema_clean_text( $place['name_local'] ?? '' );
			if ( $name === '' ) {
				$name = traveliz_schema_clean_text( $place['name_en'] ?? '' );
			}
			if ( $name === '' ) {
				continue;
			}
			$place_id = $page_url . '#mentioned-' . ( $index + 1 );
			$types    = array( 'Place' );
			if ( ! empty( $place['schema_types'] ) && is_array( $place['schema_types'] ) ) {
				$types = array_values( array_filter( array_map( 'strval', $place['schema_types'] ) ) );
				if ( ! $types ) {
					$types = array( 'Place' );
				}
			}
			$graph[]    = traveliz_ai_clean_schema_value(
				array(
					'@type'         => count( $types ) === 1 ? $types[0] : $types,
					'@id'           => $place_id,
					'name'          => $name,
					'alternateName' => $place['name_en'] ?? '',
					'description'   => $place['short_description'] ?? '',
				)
			);
			$mentions[] = array( '@id' => $place_id );
		}
	}

	$about = array();
	if ( $main_id !== $article_id ) {
		$about[] = array( '@id' => $main_id );
	}

	$article = array(
		'@type'         => 'Article',
		'@id'           => $article_id,
		'headline'      => $headline,
		'description'   => $desc,
		'url'           => $page_url,
		'image'         => $image,
		'inLanguage'    => $language,
		'author'        => array( '@id' => $person_id ),
		'publisher'     => array( '@id' => $org_id ),
		'datePublished' => $published,
		'dateModified'  => $reviewed,
		'mainEntityOfPage' => array( '@id' => $webpage_id ),
	);
	if ( $about ) {
		$article['about'] = $about;
	}
	if ( $mentions ) {
		$article['mentions'] = $mentions;
	}
	$graph[] = traveliz_ai_clean_schema_value( $article );

	$webpage = array(
		'@type'         => 'WebPage',
		'@id'           => $webpage_id,
		'url'           => $page_url,
		'name'          => $headline,
		'description'   => $desc,
		'inLanguage'    => $language,
		'isPartOf'      => array( '@id' => $site_id ),
		'datePublished' => $published,
		'dateModified'  => $reviewed,
		'lastReviewed'  => $reviewed,
		'reviewedBy'    => array( '@id' => $person_id ),
		'breadcrumb'    => array( '@id' => $page_url . '#breadcrumb' ),
		'mainEntity'    => array( '@id' => $main_id ),
	);
	$graph[] = traveliz_ai_clean_schema_value( $webpage );

	$faq_items = array();
	if ( ! empty( $data['faq'] ) && is_array( $data['faq'] ) ) {
		foreach ( $data['faq'] as $faq ) {
			if ( ! is_array( $faq ) ) {
				continue;
			}
			$question = traveliz_schema_clean_text( $faq['question'] ?? '' );
			$answer   = traveliz_schema_clean_text( $faq['answer'] ?? '' );
			if ( $question === '' || $answer === '' ) {
				continue;
			}
			$faq_items[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}
	}
	if ( $faq_items ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => $page_url . '#faq',
			'mainEntity' => $faq_items,
		);
	}

	return array(
		'@context' => 'https://schema.org',
		'@graph'   => array_values( array_filter( $graph ) ),
	);
}

/**
 * Print imported schema.
 */
function traveliz_ai_output_schema() {
	if ( ! is_singular( 'page' ) ) {
		return;
	}
	$post_id = (int) get_queried_object_id();
	if ( ! traveliz_ai_page_has_schema( $post_id ) ) {
		return;
	}
	$schema = traveliz_ai_build_graph( $post_id );
	if ( ! $schema ) {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . '</script>';
}
add_action( 'wp_head', 'traveliz_ai_output_schema', 100 );

/**
 * After import, keep only the new Schema.org block on that article.
 *
 * @param bool $disabled Whether AIOSEO schema is disabled.
 * @return bool
 */
function traveliz_ai_disable_old_plugin_schema( $disabled ) {
	if ( is_singular( 'page' ) && traveliz_ai_page_has_schema( get_queried_object_id() ) ) {
		return true;
	}
	return $disabled;
}
add_filter( 'aioseo_schema_disable', 'traveliz_ai_disable_old_plugin_schema' );
