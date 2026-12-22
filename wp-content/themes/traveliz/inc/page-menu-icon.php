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
	$icon_id = traveliz_get_page_menu_icon_id( $post_id );
	if ( ! $icon_id ) {
		return '';
	}

	$src = wp_get_attachment_image_src( $icon_id, 'thumbnail' );
	if ( ! $src || empty( $src[0] ) ) {
		$src = wp_get_attachment_image_src( $icon_id, 'full' );
	}
	if ( ! $src || empty( $src[0] ) ) {
		return '';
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
