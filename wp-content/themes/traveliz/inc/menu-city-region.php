<?php
/**
 * Fill the Cities and Regions menu items with pages of those templates.
 *
 * @package traveliz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Published pages that use one page template.
 *
 * @param string $template Template file name.
 * @return WP_Post[]
 */
function traveliz_get_template_pages( $template ) {
	$pages = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'meta_key'         => '_wp_page_template',
			'meta_value'       => $template,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => false,
		)
	);

	return is_array( $pages ) ? $pages : array();
}

/**
 * Menu item built from a page. It is not saved in the menu.
 *
 * @param WP_Post $page      Page.
 * @param int     $parent_id Parent menu item ID.
 * @param int     $order     Menu order.
 * @return object
 */
function traveliz_make_page_menu_item( $page, $parent_id, $order ) {
	$item                    = new stdClass();
	$item->ID                = 1000000 + (int) $page->ID;
	$item->db_id             = $item->ID;
	$item->menu_item_parent  = (string) $parent_id;
	$item->object_id         = (string) $page->ID;
	$item->object            = 'page';
	$item->type              = 'post_type';
	$item->type_label        = 'Page';
	$item->title             = $page->post_title;
	$item->url               = get_permalink( $page );
	$item->target            = '';
	$item->attr_title        = '';
	$item->description       = '';
	$item->classes           = array( 'menu-item', 'menu-item-type-post_type', 'menu-item-object-page' );
	$item->xfn               = '';
	$item->status            = '';
	$item->menu_order        = $order;
	$item->current           = false;
	$item->current_item_ancestor = false;
	$item->current_item_parent   = false;

	return $item;
}

/**
 * Attach city and region pages under the matching top menu items.
 *
 * @param array    $items Menu items.
 * @param stdClass $args  Menu arguments.
 * @return array
 */
function traveliz_attach_city_region_menu_items( $items, $args ) {
	if ( empty( $args->theme_location ) || 'top' !== $args->theme_location || ! is_array( $items ) ) {
		return $items;
	}

	$groups = array(
		'ערים'   => 'page-city.php',
		'אזורים' => 'page-region.php',
	);

	$children_by_parent = array();
	foreach ( $items as $item ) {
		$parent_id = (int) $item->menu_item_parent;
		if ( $parent_id > 0 ) {
			$children_by_parent[ $parent_id ][] = (int) $item->object_id;
		}
	}

	$next_order = 1;
	foreach ( $items as $item ) {
		$next_order = max( $next_order, (int) $item->menu_order + 1 );
	}

	$extra = array();
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent !== 0 ) {
			continue;
		}

		$title = isset( $item->title ) ? trim( wp_strip_all_tags( $item->title ) ) : '';
		if ( ! isset( $groups[ $title ] ) ) {
			continue;
		}

		$already = isset( $children_by_parent[ (int) $item->ID ] ) ? $children_by_parent[ (int) $item->ID ] : array();
		$added   = 0;

		foreach ( traveliz_get_template_pages( $groups[ $title ] ) as $page ) {
			if ( in_array( (int) $page->ID, $already, true ) ) {
				continue;
			}
			$extra[] = traveliz_make_page_menu_item( $page, (int) $item->ID, $next_order );
			$next_order++;
			$added++;
		}

		if ( $added > 0 || ! empty( $already ) ) {
			$item->classes   = is_array( $item->classes ) ? $item->classes : array();
			$item->classes[] = 'menu-item-has-children';
		}
	}

	if ( ! $extra ) {
		return $items;
	}

	return array_merge( array_values( $items ), $extra );
}
add_filter( 'wp_nav_menu_objects', 'traveliz_attach_city_region_menu_items', 10, 2 );
