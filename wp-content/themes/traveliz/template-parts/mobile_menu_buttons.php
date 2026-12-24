<?php
if ( ! function_exists( 'get_field' ) ) {
	return;
}

if ( ! function_exists( 'traveliz_mobile_menu_mode' ) ) {
	function traveliz_mobile_menu_mode( $value ) {
		$value = strtolower( trim( wp_strip_all_tags( (string) $value ) ) );
		return ( 'link' === $value ) ? 'link' : 'popup';
	}
}

$yellow_group = get_field( 'yellow_button_home', 'option' );
$green_group  = get_field( 'green_button_whatsapp_home', 'option' );

$whatsapp_title    = trim( wp_strip_all_tags( (string) get_field( 'mobile_menu_whatsapp_text', 'option' ) ) );
$whatsapp_subtitle = trim( wp_strip_all_tags( (string) get_field( 'mobile_menu_whatsapp_subtitle', 'option' ) ) );
$whatsapp_type     = get_field( 'mobile_menu_whatsapp_type', 'option' );
$whatsapp_link     = trim( (string) get_field( 'mobile_menu_whatsapp_link', 'option' ) );
$whatsapp_image    = get_field( 'mobile_menu_whatsapp_image', 'option' );

if ( '' === $whatsapp_title ) {
	$whatsapp_title = get_theme_translation( 'whatsapp_mobile_title' );
}
if ( '' === $whatsapp_subtitle ) {
	$whatsapp_subtitle = get_theme_translation( 'whatsapp_mobile_subtitle' );
}
if ( '' === trim( wp_strip_all_tags( (string) $whatsapp_type ) ) ) {
	$whatsapp_type = 'popup';
}
if ( '' === $whatsapp_link && is_array( $green_group ) ) {
	$whatsapp_link = trim( (string) ( $green_group['link_green_button_whatsapp'] ?? '' ) );
}
$whatsapp_mode = traveliz_mobile_menu_mode( $whatsapp_type );
if ( '' === $whatsapp_link ) {
	$whatsapp_link = '#';
}

$whatsapp_image_url = get_template_directory_uri() . '/img/Ellipse493.png';
$whatsapp_image_alt = '';
if ( is_array( $whatsapp_image ) && ! empty( $whatsapp_image['url'] ) ) {
	$whatsapp_image_url = $whatsapp_image['url'];
	$whatsapp_image_alt = isset( $whatsapp_image['alt'] ) ? (string) $whatsapp_image['alt'] : '';
}

$yellow_text = trim( wp_strip_all_tags( (string) get_field( 'mobile_menu_yellow_text', 'option' ) ) );
if ( '' === $yellow_text && is_array( $yellow_group ) ) {
	$yellow_text = trim( wp_strip_all_tags( (string) ( $yellow_group['yellow_button_text_home'] ?? '' ) ) );
}

$whatsapp_icon = '<svg width="32" height="32" viewBox="0 0 23 23" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M18.9797 3.24263C16.8881 1.15808 14.0992 0 11.1554 0C5.03544 0 0.0774672 4.94115 0.0774672 11.0404C0.0774672 12.9705 0.619747 14.9007 1.54937 16.522L0 22.2352L5.8876 20.6911C7.51443 21.5403 9.2962 22.0036 11.1554 22.0036C17.2754 22.0036 22.2334 17.0624 22.2334 10.9632C22.156 8.10658 21.0714 5.32718 18.9797 3.24263ZM16.5008 14.9779C16.2684 15.5955 15.1838 16.2132 14.6415 16.2904C14.1767 16.3676 13.557 16.3676 12.9372 16.2132C12.5499 16.0588 12.0076 15.9043 11.3879 15.5955C8.59899 14.4374 6.81722 11.658 6.66228 11.4264C6.50734 11.272 5.50026 9.95952 5.50026 8.56982C5.50026 7.18012 6.19747 6.56247 6.42987 6.25365C6.66228 5.94483 6.97215 5.94483 7.20456 5.94483C7.35949 5.94483 7.5919 5.94483 7.74683 5.94483C7.90177 5.94483 8.13418 5.86762 8.36658 6.40806C8.59899 6.9485 9.14126 8.3382 9.21873 8.41541C9.2962 8.56982 9.2962 8.72423 9.21873 8.87864C9.14126 9.03305 9.0638 9.18746 8.90886 9.34187C8.75392 9.49628 8.59899 9.7279 8.52152 9.80511C8.36658 9.95952 8.21165 10.1139 8.36658 10.3455C8.52152 10.6544 9.0638 11.5036 9.91595 12.2757C11.0005 13.2021 11.8527 13.511 12.1625 13.6654C12.4724 13.8198 12.6273 13.7426 12.7823 13.5882C12.9372 13.4338 13.4795 12.8161 13.6344 12.5073C13.7894 12.1985 14.0218 12.2757 14.2542 12.3529C14.4866 12.4301 15.881 13.1249 16.1134 13.2794C16.4233 13.4338 16.5782 13.511 16.6557 13.5882C16.7332 13.8198 16.7332 14.3602 16.5008 14.9779Z" fill="white"/></svg>';
$tap_icon      = get_template_directory_uri() . '/img/streamline.png';

$whatsapp_inner = $whatsapp_icon
	. '<span>' . esc_html( $whatsapp_title ) . '</span>'
	. '<div class="wrap-whatsapp-mobile">'
	. '<img class="img-whatsapp-mobile" src="' . esc_url( $whatsapp_image_url ) . '" alt="' . esc_attr( $whatsapp_image_alt ) . '">'
	. '<div class="img-wrap-whatsapp-mobile"><div class="fix-wrap-whatsapp-mobile">'
	. '<span class="whatsapp-mobile-title">' . esc_html( $whatsapp_title ) . '</span>'
	. '<span class="whatsapp-mobile-subtitle">' . esc_html( $whatsapp_subtitle ) . '</span>'
	. '</div></div></div>';
?>
<div class="what-will-happen-buttons mobile-menu-buttons">
	<?php if ( 'popup' === $whatsapp_mode ) : ?>
		<button type="button" data-source="whatsapp" class="btn-whatsapp modal-trigger_wt">
			<?php echo $whatsapp_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>
	<?php else : ?>
		<a href="<?php echo esc_url( $whatsapp_link ); ?>" class="btn-whatsapp">
			<?php echo $whatsapp_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	<?php endif; ?>

	<?php if ( '' !== $yellow_text ) : ?>
		<button type="button" data-source="general_request" class="btn-primary js-open-popup modal-trigger_wt">
			<img class="btn-primary-tap" src="<?php echo esc_url( $tap_icon ); ?>" alt="" width="27" height="27">
			<span><?php echo esc_html( $yellow_text ); ?></span>
		</button>
	<?php endif; ?>
</div>
