<?php
/**
 * Page menu icon. Shown in the menu instead of the featured image.
 *
 * @package traveliz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Attachment ID stored on the page.
 *
 * @param int $post_id Page ID.
 * @return int
 */
function traveliz_get_page_menu_icon_id( $post_id ) {
	return (int) get_post_meta( (int) $post_id, '_traveliz_page_menu_icon', true );
}

/**
 * Menu icon markup, or an empty string when the page has no icon.
 *
 * @param int    $post_id Page ID.
 * @param string $class   Image class.
 * @return string
 */
function traveliz_get_page_menu_icon_html( $post_id, $class ) {
	return traveliz_get_attachment_icon_html( traveliz_get_page_menu_icon_id( $post_id ), $class );
}

/**
 * Attachment ID stored on the menu item.
 *
 * @param int $menu_item_id Menu item ID.
 * @return int
 */
function traveliz_get_menu_item_icon_id( $menu_item_id ) {
	return (int) get_post_meta( (int) $menu_item_id, '_traveliz_menu_item_icon', true );
}

/**
 * Attachment ID of the picture shown inside the open mega menu.
 *
 * @param int $menu_item_id Menu item ID.
 * @return int
 */
function traveliz_get_menu_item_mega_image_id( $menu_item_id ) {
	return (int) get_post_meta( (int) $menu_item_id, '_traveliz_menu_item_mega_image', true );
}

/**
 * URL of the mega menu picture.
 *
 * @param int $menu_item_id Menu item ID.
 * @return string
 */
function traveliz_get_menu_item_mega_image_url( $menu_item_id ) {
	$image_id = traveliz_get_menu_item_mega_image_id( $menu_item_id );
	if ( ! $image_id ) {
		return '';
	}

	$src = wp_get_attachment_image_src( $image_id, 'large' );
	if ( $src && ! empty( $src[0] ) ) {
		return (string) $src[0];
	}

	$url = wp_get_attachment_url( $image_id );
	return $url ? (string) $url : '';
}

/**
 * Icon HTML for a menu item. The menu item picture wins over the page icon.
 *
 * @param WP_Post $item  Menu item.
 * @param string  $class Image class.
 * @return string
 */
function traveliz_get_nav_item_icon_html( $item, $class ) {
	$icon_id = traveliz_get_menu_item_icon_id( $item->ID );
	if ( ! $icon_id && ! empty( $item->object ) && 'page' === $item->object && ! empty( $item->object_id ) ) {
		$icon_id = traveliz_get_page_menu_icon_id( $item->object_id );
	}

	return traveliz_get_attachment_icon_html( $icon_id, $class );
}

/**
 * Image tag for an attachment, or an empty string.
 *
 * @param int    $icon_id Attachment ID.
 * @param string $class   Image class.
 * @return string
 */
function traveliz_get_attachment_icon_html( $icon_id, $class ) {
	$icon_id = (int) $icon_id;
	if ( ! $icon_id ) {
		return '';
	}

	$src = wp_get_attachment_image_src( $icon_id, 'thumbnail' );
	if ( ! $src || empty( $src[0] ) ) {
		$src = wp_get_attachment_image_src( $icon_id, 'full' );
	}
	if ( ! $src || empty( $src[0] ) ) {
		$url = wp_get_attachment_url( $icon_id );
		if ( ! $url ) {
			return '';
		}
		$src = array( $url );
	}

	return '<img src="' . esc_url( $src[0] ) . '" alt="" class="' . esc_attr( $class ) . '">';
}

/**
 * Box sits under the featured image. That box is registered after add_meta_boxes.
 */
function traveliz_register_page_menu_icon_box() {
	$screen = get_current_screen();
	if ( ! $screen || 'page' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}

	add_meta_box(
		'traveliz_page_menu_icon',
		'Иконка для страниц',
		'traveliz_render_page_menu_icon_box',
		'page',
		'side',
		'low'
	);
}
add_action( 'admin_head', 'traveliz_register_page_menu_icon_box' );

/**
 * @param WP_Post $post Page.
 */
function traveliz_render_page_menu_icon_box( $post ) {
	$icon_id = traveliz_get_page_menu_icon_id( $post->ID );
	wp_nonce_field( 'traveliz_page_menu_icon', 'traveliz_page_menu_icon_nonce' );
	?>
	<div id="traveliz-page-menu-icon-preview">
		<?php
		if ( $icon_id ) {
			echo wp_get_attachment_image( $icon_id, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</div>
	<p class="hide-if-no-js">
		<a href="#" class="button" id="traveliz-page-menu-icon-set"><?php echo $icon_id ? 'Заменить иконку' : 'Выбрать иконку'; ?></a>
		<a href="#" id="traveliz-page-menu-icon-remove" <?php echo $icon_id ? '' : 'style="display:none"'; ?>>Удалить иконку</a>
	</p>
	<input type="hidden" id="traveliz-page-menu-icon-id" name="traveliz_page_menu_icon" value="<?php echo esc_attr( (string) $icon_id ); ?>">
	<p class="description">Эта иконка выводится в меню.</p>
	<style>
		#traveliz-page-menu-icon-preview img { max-width: 100%; height: auto; display: block; }
		#traveliz-page-menu-icon-remove { margin-left: 8px; color: #b32d2e; text-decoration: underline; }
	</style>
	<?php
}

/**
 * @param int $post_id Page ID.
 */
function traveliz_save_page_menu_icon( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['traveliz_page_menu_icon_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['traveliz_page_menu_icon_nonce'] ) ), 'traveliz_page_menu_icon' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}

	$icon_id = isset( $_POST['traveliz_page_menu_icon'] ) ? (int) $_POST['traveliz_page_menu_icon'] : 0;
	if ( $icon_id > 0 && wp_attachment_is_image( $icon_id ) ) {
		update_post_meta( $post_id, '_traveliz_page_menu_icon', $icon_id );
		return;
	}

	delete_post_meta( $post_id, '_traveliz_page_menu_icon' );
}
add_action( 'save_post_page', 'traveliz_save_page_menu_icon' );

/**
 * Media picker on the page edit screen.
 *
 * @param string $hook Admin page hook.
 */
function traveliz_page_menu_icon_assets( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || 'page' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script( 'jquery' );
	wp_add_inline_script(
		'jquery',
		"(function ($) {\n"
		. "\tfunction placeBox() {\n"
		. "\t\tvar box = $('#traveliz_page_menu_icon');\n"
		. "\t\tvar thumb = $('#postimagediv');\n"
		. "\t\tif (box.length && thumb.length) {\n"
		. "\t\t\tbox.insertAfter(thumb);\n"
		. "\t\t}\n"
		. "\t}\n"
		. "\t$(placeBox);\n"
		. "\tvar frame;\n"
		. "\t$(document).on('click', '#traveliz-page-menu-icon-set', function (e) {\n"
		. "\t\te.preventDefault();\n"
		. "\t\tif (frame) { frame.open(); return; }\n"
		. "\t\tframe = wp.media({ title: 'Иконка для страниц', button: { text: 'Выбрать' }, multiple: false, library: { type: 'image' } });\n"
		. "\t\tframe.on('select', function () {\n"
		. "\t\t\tvar att = frame.state().get('selection').first().toJSON();\n"
		. "\t\t\t$('#traveliz-page-menu-icon-id').val(att.id);\n"
		. "\t\t\tvar url = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;\n"
		. "\t\t\t$('#traveliz-page-menu-icon-preview').html('<img src=\"' + url + '\" alt=\"\">');\n"
		. "\t\t\t$('#traveliz-page-menu-icon-set').text('Заменить иконку');\n"
		. "\t\t\t$('#traveliz-page-menu-icon-remove').show();\n"
		. "\t\t});\n"
		. "\t\tframe.open();\n"
		. "\t});\n"
		. "\t$(document).on('click', '#traveliz-page-menu-icon-remove', function (e) {\n"
		. "\t\te.preventDefault();\n"
		. "\t\t$('#traveliz-page-menu-icon-id').val('');\n"
		. "\t\t$('#traveliz-page-menu-icon-preview').empty();\n"
		. "\t\t$('#traveliz-page-menu-icon-set').text('Выбрать иконку');\n"
		. "\t\t$(this).hide();\n"
		. "\t});\n"
		. "})(jQuery);\n"
	);
}
add_action( 'admin_enqueue_scripts', 'traveliz_page_menu_icon_assets' );

/**
 * Picture field inside a menu item.
 *
 * @param int     $item_id Menu item ID.
 * @param WP_Post $item    Menu item.
 */
function traveliz_render_menu_item_icon_field( $item_id, $item ) {
	$item_id = (int) $item_id;
	$icon_id = traveliz_get_menu_item_icon_id( $item_id );
	?>
	<p class="description description-wide traveliz-menu-item-icon-field">
		<span class="traveliz-menu-item-icon-label">Картинка</span>
		<span class="traveliz-menu-item-icon-preview" data-item="<?php echo esc_attr( (string) $item_id ); ?>">
			<?php
			if ( $icon_id ) {
				echo traveliz_get_attachment_icon_html( $icon_id, 'traveliz-menu-item-icon-image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</span>
		<a href="#" class="button traveliz-menu-item-icon-set" data-item="<?php echo esc_attr( (string) $item_id ); ?>"><?php echo $icon_id ? 'Заменить картинку' : 'Выбрать картинку'; ?></a>
		<a href="#" class="traveliz-menu-item-icon-remove" data-item="<?php echo esc_attr( (string) $item_id ); ?>" <?php echo $icon_id ? '' : 'style="display:none"'; ?>>Удалить</a>
		<input type="hidden" class="traveliz-menu-item-icon-id" name="traveliz_menu_item_icon[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( (string) $icon_id ); ?>">
		<?php wp_nonce_field( 'traveliz_menu_item_icon_' . $item_id, 'traveliz_menu_item_icon_nonce[' . $item_id . ']', false ); ?>
	</p>
	<?php
	traveliz_render_menu_item_mega_image_field( $item_id, $item );
}
add_action( 'wp_nav_menu_item_custom_fields', 'traveliz_render_menu_item_icon_field', 10, 2 );

/**
 * Mega menu picture field. It sits under the small menu item picture.
 *
 * @param int     $item_id Menu item ID.
 * @param WP_Post $item    Menu item.
 */
function traveliz_render_menu_item_mega_image_field( $item_id, $item ) {
	$item_id = (int) $item_id;
	if ( ! empty( $item->menu_item_parent ) ) {
		return;
	}

	$image_id = traveliz_get_menu_item_mega_image_id( $item_id );
	?>
	<p class="description description-wide traveliz-menu-item-mega-field">
		<span class="traveliz-menu-item-mega-label">Фото в выпадающем меню</span>
		<span class="traveliz-menu-item-mega-preview" data-item="<?php echo esc_attr( (string) $item_id ); ?>">
			<?php
			if ( $image_id ) {
				echo traveliz_get_attachment_icon_html( $image_id, 'traveliz-menu-item-mega-image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</span>
		<a href="#" class="button traveliz-menu-item-mega-set" data-item="<?php echo esc_attr( (string) $item_id ); ?>"><?php echo $image_id ? 'Заменить фото' : 'Выбрать фото'; ?></a>
		<a href="#" class="traveliz-menu-item-mega-remove" data-item="<?php echo esc_attr( (string) $item_id ); ?>" <?php echo $image_id ? '' : 'style="display:none"'; ?>>Удалить</a>
		<input type="hidden" class="traveliz-menu-item-mega-id" name="traveliz_menu_item_mega_image[<?php echo esc_attr( (string) $item_id ); ?>]" value="<?php echo esc_attr( (string) $image_id ); ?>">
		<?php wp_nonce_field( 'traveliz_menu_item_mega_image_' . $item_id, 'traveliz_menu_item_mega_image_nonce[' . $item_id . ']', false ); ?>
	</p>
	<?php
}

/**
 * Save the picture chosen on the menu item.
 *
 * @param int $menu_id         Menu ID.
 * @param int $menu_item_db_id Menu item ID.
 */
function traveliz_save_menu_item_icon( $menu_id, $menu_item_db_id ) {
	$menu_item_db_id = (int) $menu_item_db_id;
	if ( $menu_item_db_id <= 0 || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$nonce = isset( $_POST['traveliz_menu_item_icon_nonce'][ $menu_item_db_id ] ) ? sanitize_text_field( wp_unslash( $_POST['traveliz_menu_item_icon_nonce'][ $menu_item_db_id ] ) ) : '';
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'traveliz_menu_item_icon_' . $menu_item_db_id ) ) {
		return;
	}

	$icon_id = isset( $_POST['traveliz_menu_item_icon'][ $menu_item_db_id ] ) ? (int) $_POST['traveliz_menu_item_icon'][ $menu_item_db_id ] : 0;
	if ( $icon_id > 0 && wp_attachment_is_image( $icon_id ) ) {
		update_post_meta( $menu_item_db_id, '_traveliz_menu_item_icon', $icon_id );
		return;
	}

	delete_post_meta( $menu_item_db_id, '_traveliz_menu_item_icon' );
}
add_action( 'wp_update_nav_menu_item', 'traveliz_save_menu_item_icon', 10, 2 );

/**
 * Save the mega menu picture chosen on the menu item.
 *
 * @param int $menu_id         Menu ID.
 * @param int $menu_item_db_id Menu item ID.
 */
function traveliz_save_menu_item_mega_image( $menu_id, $menu_item_db_id ) {
	$menu_item_db_id = (int) $menu_item_db_id;
	if ( $menu_item_db_id <= 0 || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$nonce = isset( $_POST['traveliz_menu_item_mega_image_nonce'][ $menu_item_db_id ] ) ? sanitize_text_field( wp_unslash( $_POST['traveliz_menu_item_mega_image_nonce'][ $menu_item_db_id ] ) ) : '';
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'traveliz_menu_item_mega_image_' . $menu_item_db_id ) ) {
		return;
	}

	$image_id = isset( $_POST['traveliz_menu_item_mega_image'][ $menu_item_db_id ] ) ? (int) $_POST['traveliz_menu_item_mega_image'][ $menu_item_db_id ] : 0;
	if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
		update_post_meta( $menu_item_db_id, '_traveliz_menu_item_mega_image', $image_id );
		return;
	}

	delete_post_meta( $menu_item_db_id, '_traveliz_menu_item_mega_image' );
}
add_action( 'wp_update_nav_menu_item', 'traveliz_save_menu_item_mega_image', 10, 2 );

/**
 * Media picker on the menu screen.
 *
 * @param string $hook Admin page hook.
 */
function traveliz_menu_item_icon_assets( $hook ) {
	if ( 'nav-menus.php' !== $hook ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script( 'jquery' );
	wp_add_inline_style(
		'wp-admin',
		'.traveliz-menu-item-icon-field{margin-top:8px;}'
		. '.traveliz-menu-item-icon-label{display:block;margin-bottom:6px;}'
		. '.traveliz-menu-item-icon-preview img{display:block;max-width:48px;height:auto;margin:0 0 8px;}'
		. '.traveliz-menu-item-icon-remove{margin-left:8px;color:#b32d2e;}'
		. '.traveliz-menu-item-mega-field{margin-top:12px;}'
		. '.traveliz-menu-item-mega-label{display:block;margin-bottom:6px;}'
		. '.traveliz-menu-item-mega-preview img{display:block;max-width:64px;max-height:64px;width:auto;height:auto;margin:0 0 8px;}'
		. '.traveliz-menu-item-mega-remove{margin-left:8px;color:#b32d2e;}'
	);
	wp_add_inline_script(
		'jquery',
		"(function ($) {\n"
		. "\tfunction placeFields() {\n"
		. "\t\t$('.traveliz-menu-item-icon-field').each(function () {\n"
		. "\t\t\tvar field = $(this);\n"
		. "\t\t\tvar title = field.closest('.menu-item-settings').find('.field-title');\n"
		. "\t\t\tif (title.length) { field.insertAfter(title); }\n"
		. "\t\t});\n"
		. "\t\t$('.traveliz-menu-item-mega-field').each(function () {\n"
		. "\t\t\tvar field = $(this);\n"
		. "\t\t\tvar icon = field.closest('.menu-item-settings').find('.traveliz-menu-item-icon-field');\n"
		. "\t\t\tif (icon.length) { field.insertAfter(icon); }\n"
		. "\t\t});\n"
		. "\t}\n"
		. "\t$(placeFields);\n"
		. "\t$(document).on('menu-item-added', placeFields);\n"
		. "\tvar frames = {};\n"
		. "\tvar megaFrames = {};\n"
		. "\t$(document).on('click', '.traveliz-menu-item-icon-set', function (e) {\n"
		. "\t\te.preventDefault();\n"
		. "\t\tvar id = String($(this).data('item'));\n"
		. "\t\tvar button = $(this);\n"
		. "\t\tif (frames[id]) { frames[id].open(); return; }\n"
		. "\t\tframes[id] = wp.media({ title: 'Картинка пункта меню', button: { text: 'Выбрать' }, multiple: false, library: { type: 'image' } });\n"
		. "\t\tframes[id].on('select', function () {\n"
		. "\t\t\tvar att = frames[id].state().get('selection').first().toJSON();\n"
		. "\t\t\tvar box = button.closest('.traveliz-menu-item-icon-field');\n"
		. "\t\t\tvar url = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;\n"
		. "\t\t\tbox.find('.traveliz-menu-item-icon-id').val(att.id);\n"
		. "\t\t\tbox.find('.traveliz-menu-item-icon-preview').html('<img src=\"' + url + '\" alt=\"\">');\n"
		. "\t\t\tbutton.text('Заменить картинку');\n"
		. "\t\t\tbox.find('.traveliz-menu-item-icon-remove').show();\n"
		. "\t\t});\n"
		. "\t\tframes[id].open();\n"
		. "\t});\n"
		. "\t$(document).on('click', '.traveliz-menu-item-icon-remove', function (e) {\n"
		. "\t\te.preventDefault();\n"
		. "\t\tvar box = $(this).closest('.traveliz-menu-item-icon-field');\n"
		. "\t\tbox.find('.traveliz-menu-item-icon-id').val('');\n"
		. "\t\tbox.find('.traveliz-menu-item-icon-preview').empty();\n"
		. "\t\tbox.find('.traveliz-menu-item-icon-set').text('Выбрать картинку');\n"
		. "\t\t$(this).hide();\n"
		. "\t});\n"
		. "\t$(document).on('click', '.traveliz-menu-item-mega-set', function (e) {\n"
		. "\t\te.preventDefault();\n"
		. "\t\tvar id = String($(this).data('item'));\n"
		. "\t\tvar button = $(this);\n"
		. "\t\tif (megaFrames[id]) { megaFrames[id].open(); return; }\n"
		. "\t\tmegaFrames[id] = wp.media({ title: 'Фото в выпадающем меню', button: { text: 'Выбрать' }, multiple: false, library: { type: 'image' } });\n"
		. "\t\tmegaFrames[id].on('select', function () {\n"
		. "\t\t\tvar att = megaFrames[id].state().get('selection').first().toJSON();\n"
		. "\t\t\tvar box = button.closest('.traveliz-menu-item-mega-field');\n"
		. "\t\t\tvar url = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;\n"
		. "\t\t\tbox.find('.traveliz-menu-item-mega-id').val(att.id);\n"
		. "\t\t\tbox.find('.traveliz-menu-item-mega-preview').html('<img src=\"' + url + '\" alt=\"\">');\n"
		. "\t\t\tbutton.text('Заменить фото');\n"
		. "\t\t\tbox.find('.traveliz-menu-item-mega-remove').show();\n"
		. "\t\t});\n"
		. "\t\tmegaFrames[id].open();\n"
		. "\t});\n"
		. "\t$(document).on('click', '.traveliz-menu-item-mega-remove', function (e) {\n"
		. "\t\te.preventDefault();\n"
		. "\t\tvar box = $(this).closest('.traveliz-menu-item-mega-field');\n"
		. "\t\tbox.find('.traveliz-menu-item-mega-id').val('');\n"
		. "\t\tbox.find('.traveliz-menu-item-mega-preview').empty();\n"
		. "\t\tbox.find('.traveliz-menu-item-mega-set').text('Выбрать фото');\n"
		. "\t\t$(this).hide();\n"
		. "\t});\n"
		. "})(jQuery);\n"
	);
}
add_action( 'admin_enqueue_scripts', 'traveliz_menu_item_icon_assets' );
