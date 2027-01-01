<?php
/**
 * Export a real, read-only WordPress admin fixture into the disposable test site.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Components;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 );
}
define( 'WP_ADMIN', true );
define( 'CONCATENATE_SCRIPTS', false );
$_SERVER['HTTP_HOST']       = 'example.test';
$_SERVER['REQUEST_URI']     = '/wp-admin/';
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 Chrome/130.0 Safari/537.36';
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/admin.php';
set_current_screen( 'toplevel_page_test' );
$engine = ( new Panel( array( 'name' => 'Fixture' ) ) )->component_engine();
$fields = array(
	array(
		'id'   => 'lock_rows',
		'type' => 'switch',
	),
	array(
		'id'   => 'separator',
		'type' => 'divider',
	),
	array(
		'id'         => 'divider_dependent',
		'type'       => 'input',
		'conditions' => array(
			'name'     => 'separator',
			'operator' => 'is_set',
		),
	),
	array(
		'id'                  => 'rows',
		'type'                => 'repeater',
		'disabled_conditions' => array(
			'name'     => 'lock_rows',
			'operator' => '===',
			'value'    => true,
		),
		'init_empty'          => true,
		'fields'              => array(
			array(
				'id'   => 'enabled',
				'type' => 'switch',
			),
			array(
				'id'              => 'editor',
				'type'            => 'text_editor',
				'default'         => 'draft',
				'conditions'      => array(
					'name'     => '@current.enabled',
					'operator' => '===',
					'value'    => true,
				),
				'editor_settings' => array(
					'quicktags'     => true,
					'tinymce'       => false,
					'media_buttons' => false,
					'textarea_rows' => 6,
				),
			),
			array(
				'id'              => 'rich',
				'type'            => 'text_editor',
				'conditions'      => array(
					'name'     => '@current.enabled',
					'operator' => '===',
					'value'    => true,
				),
				'editor_settings' => array(
					'media_buttons' => false,
					'quicktags'     => true,
					'tinymce'       => array( 'toolbar1' => 'bold,italic' ),
				),
			),
			array(
				'id'         => 'children',
				'type'       => 'repeater',
				'init_empty' => true,
				'fields'     => array(
					array(
						'id'   => 'label',
						'type' => 'input',
					),
				),
			),
		),
	),
	array(
		'id'   => 'sections',
		'type' => 'tab',
		'tabs' => array(
			'first'  => array( 'fields' => array() ),
			'second' => array(
				'fields' => array(
					array(
						'id'       => 'code',
						'type'     => 'ace_editor',
						'language' => 'css',
					),
					array(
						'id'   => 'range',
						'type' => 'date_range',
					),
					array(
						'id'    => 'slider',
						'type'  => 'slider',
						'value' => 2,
					),
					array(
						'id'    => 'spinner',
						'type'  => 'spinner',
						'value' => 0,
						'min'   => 0,
						'max'   => 2,
						'step'  => 2,
					),
					array(
						'id'       => 'files',
						'type'     => 'file_selector',
						'dropzone' => true,
					),
					array(
						'id'   => 'picker',
						'type' => 'datetime_picker',
					),
					array(
						'id'   => 'color',
						'type' => 'color',
					),
					array(
						'id'      => 'choices',
						'type'    => 'select',
						'options' => array( 'a' => 'A' ),
					),
				),
			),
		),
	),
);
$html   = $engine->render_many(
	$fields,
	array(
		'mode'    => 'custom',
		'page_id' => 'custom',
	)
);
$locked = array(
	'name'     => 'lock_actions',
	'operator' => '===',
	'value'    => true,
);
$html  .= $engine->render_many(
	array(
		array(
			'id'      => 'icons',
			'type'    => 'icon_picker',
			'label'   => 'Choose icon',
			'library' => array(
				array(
					'label' => 'Local icons',
					'icons' => array( 'sheyda-icon-cup-star' => 'Award' ),
				),
				array(
					'label' => 'Navigation',
					'icons' => array( 'dashicons dashicons-admin-home' => 'Home', 'dashicons-arrow-left' ),
				),
			),
		),
		array(
			'id'                  => 'saved_icon',
			'type'                => 'icon_picker',
			'popup_title'         => 'Choose <badge>',
			'select_button_text'  => 'Pick badge',
			'change_button_text'  => 'Edit badge',
			'remove_button_text'  => 'Clear badge',
			'default'             => 'sheyda-icon-shop',
			'library'             => array( 'Stores' => array( 'icons' => array( 'sheyda-icon-shop' ) ) ),
			'disabled_conditions' => $locked,
		),
		array(
			'id'       => 'readonly_icon',
			'type'     => 'icon_picker',
			'readonly' => true,
			'default'  => 'sheyda-icon-shop',
			'library'  => array( array( 'icons' => array( 'sheyda-icon-shop' ) ) ),
		),
		array(
			'id'    => 'contacts',
			'type'  => 'multi_text',
			'label' => 'Contact points',
			'items' => array( array( 'type' => 'email' ), array( 'type' => 'tel' ) ),
			'min'   => 1,
			'max'   => 2,
		),
		array(
			'id'          => 'masked_heading',
			'type'        => 'repeater',
			'title_field' => '{{{ pin }}}{{{ caption }}}{{{ unknown }}}',
			'value'       => array(
				'row' => array(
					'pin'     => 'private-fixture',
					'caption' => 'Public caption',
					'unknown' => 'unregistered-fixture',
				),
			),
			'fields'      => array(
				array(
					'id'         => 'pin',
					'type'       => 'input',
					'input_type' => 'password',
				),
				array(
					'id'   => 'caption',
					'type' => 'input',
				),
				array(
					'id'      => 'badge',
					'type'    => 'icon_picker',
					'library' => array( 'Badges' => array( 'icons' => array( 'sheyda-icon-cup-star' ) ) ),
				),
			),
		),
		array(
			'id'      => 'lock_actions',
			'type'    => 'switch',
			'default' => true,
		),
		array(
			'id'                  => 'action_link',
			'type'                => 'button',
			'args'                => array( 'type' => 'link' ),
			'url'                 => '#target',
			'disabled_conditions' => $locked,
		),
		array(
			'id'                  => 'action_choice',
			'type'                => 'select',
			'disabled_conditions' => $locked,
			'options'             => array(
				'available' => 'Available',
				'fixed'     => array(
					'label'    => 'Fixed',
					'disabled' => true,
				),
			),
		),
	),
	array(
		'mode'    => 'automatic',
		'page_id' => 'automatic',
	)
);
ob_start();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Browser fixture markup.
echo '<!doctype html><html><head><meta charset="utf-8"><title>Component acceptance</title></head><body><form id="form"><section id="page" hidden>' . $html . '</section></form><pre id="out"></pre>';
do_action( 'admin_footer', '' );
do_action( 'admin_print_footer_scripts' );
// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript, WordPress.Security.EscapeOutput.OutputNotEscaped -- Outputs collected admin footer scripts into the browser fixture.
echo '<script src="/fixture.js"></script></body></html>';
$markup = str_replace( array( 'http://example.test', 'http:\/\/example.test' ), '', ob_get_clean() );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writes a local browser fixture file.
file_put_contents( $argv[1] . '/fixture.html', $markup );
