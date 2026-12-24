<?php
/**
 * Отдельные настройки кнопок мобильного меню.
 */

if ( ! function_exists( 'acf_add_local_field_group' ) ) {
	return;
}

add_action(
	'acf/init',
	function() {
		if ( function_exists( 'acf_add_options_sub_page' ) ) {
			acf_add_options_sub_page(
				array(
					'page_title'  => 'Мобильное меню',
					'menu_title'  => 'Мобильное меню',
					'parent_slug' => 'settings',
					'menu_slug'   => 'mobile-menu',
					'capability'  => 'edit_posts',
					'redirect'    => false,
				)
			);
		}

		acf_add_local_field_group(
			array(
				'key'    => 'group_mobile_menu_buttons',
				'title'  => 'Кнопки мобильного меню',
				'fields' => array(
					array(
						'key'   => 'field_mobile_menu_whatsapp_tab',
						'label' => 'WhatsApp',
						'name'  => '',
						'type'  => 'tab',
					),
					array(
						'key'   => 'field_mobile_menu_whatsapp_text',
						'label' => 'Первая строка',
						'name'  => 'mobile_menu_whatsapp_text',
						'type'  => 'text',
					),
					array(
						'key'   => 'field_mobile_menu_whatsapp_subtitle',
						'label' => 'Вторая строка',
						'name'  => 'mobile_menu_whatsapp_subtitle',
						'type'  => 'text',
					),
					array(
						'key'           => 'field_mobile_menu_whatsapp_image',
						'label'         => 'Картинка',
						'name'          => 'mobile_menu_whatsapp_image',
						'type'          => 'image',
						'return_format' => 'array',
						'preview_size'  => 'thumbnail',
						'library'       => 'all',
					),
					array(
						'key'           => 'field_mobile_menu_whatsapp_type',
						'label'         => 'WhatsApp: pop-up или ссылка',
						'name'          => 'mobile_menu_whatsapp_type',
						'type'          => 'radio',
						'choices'       => array(
							'popup' => 'Pop-up',
							'link'  => 'Обычная ссылка',
						),
						'default_value' => 'popup',
						'layout'        => 'horizontal',
					),
					array(
						'key'   => 'field_mobile_menu_whatsapp_link',
						'label' => 'Ссылка WhatsApp',
						'name'  => 'mobile_menu_whatsapp_link',
						'type'  => 'text',
					),
					array(
						'key'   => 'field_mobile_menu_yellow_tab',
						'label' => 'Жёлтая кнопка',
						'name'  => '',
						'type'  => 'tab',
					),
					array(
						'key'   => 'field_mobile_menu_yellow_text',
						'label' => 'Надпись на кнопке',
						'name'  => 'mobile_menu_yellow_text',
						'type'  => 'text',
					),
				),
				'location' => array(
					array(
						array(
							'param'    => 'options_page',
							'operator' => '==',
							'value'    => 'mobile-menu',
						),
					),
				),
				'position'              => 'normal',
				'style'                 => 'default',
				'label_placement'       => 'top',
				'instruction_placement' => 'label',
			)
		);
	}
);
