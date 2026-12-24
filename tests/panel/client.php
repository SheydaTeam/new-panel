<?php
/**
 * Real mixed client installed only in the disposable test site.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Panel;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) || ! SHEYDA_PANEL_TEST_SITE ) {
	return;
}
add_action(
	'plugins_loaded',
	static function () {
		if ( wp_doing_ajax() ) {
			require_once WP_PLUGIN_DIR . '/sheyda-panel/Examples/AjaxRequestExample.php';
		}
		$p = new Panel(
			array(
				'name'         => 'Mixed',
				'menu_slug'    => 'mixed-test',
				'options_name' => 'sheyda_test_mixed',
				'default_page' => 'general',
				'admin_bar'    => true,
			)
		);
		Application::instance()->panel_manager()->register( $p );
		$main    = $p->add_section(
			array(
				'id'    => 'main',
				'label' => 'Main',
			)
		);
		$general = $main->add_page(
			array(
				'id'    => 'general',
				'title' => 'General settings',
				'type'  => 'automatic',
			)
		);
		$general->add_component(
			'switch',
			array(
				'id'      => 'on',
				'label'   => 'Expose details',
				'default' => false,
			)
		);
		$general->add_component(
			'input',
			array(
				'id'       => 'title',
				'label'    => 'Brand label',
				'default'  => 'Original',
				'value'    => 'First use',
				'selector' => '.brand',
				'css'      => array( 'color' => array() ),
			)
		);
		$part = $general->add_part(
			array(
				'id'        => 'group',
				'title'     => 'Identity',
				'icon'      => 'dashicons-admin-site',
				'subtitle'  => 'Group subtitle',
				'toggle'    => true,
				'condition' => array(
					'name'     => 'on',
					'operator' => '===',
					'value'    => true,
				),
			)
		);
		$part->add_component(
			'input',
			array(
				'id'      => 'color',
				'label'   => 'Accent detail',
				'default' => 'blue',
			)
		);
		$general->add_component(
			'repeater',
			array(
				'id'         => 'rows',
				'min'        => 0,
				'init_empty' => true,
				'default'    => array( array( 'child' => 'seed' ) ),
				'fields'     => array(
					array(
						'type'  => 'input',
						'id'    => 'child',
						'label' => 'Row title',
					),
				),
			)
		);
		$general->add_component(
			'input',
			array(
				'id'         => 'password',
				'input_type' => 'password',
				'label'      => 'Credential',
				'value'      => 'never-index-this',
			)
		);
		$other   = $p->add_section(
			array(
				'id'        => 'other',
				'label'     => 'Details',
				'condition' => array(
					'name'     => '@page.general.on',
					'operator' => '===',
					'value'    => true,
				),
			)
		);
		$details = $other->add_page(
			array(
				'id'    => 'details',
				'type'  => 'automatic',
				'title' => 'Detail settings',
			)
		);
		$details->add_component(
			'input',
			array(
				'id'      => 'title',
				'label'   => 'Other title',
				'default' => 'Other',
			)
		);
		$details->add_component(
			'input',
			array(
				'id'         => 'email',
				'input_type' => 'email',
				'label'      => 'Email address',
			)
		);
		$custom = $other->add_page(
			array(
				'id'              => 'custom',
				'type'            => 'custom',
				'title'           => 'Client layout',
				'render_callback' => static function ( $panel, $page ) {
					return '<label>Client note<input id="client-note" name="client_note"></label>' . $panel->render_page_part(
						'client_group',
						static function () use ( $panel, $page ) {
							return $panel->render_component( $page->get_component_definition( 'title' ), array( 'value' => get_option( 'sheyda_test_client', 'Client value' ) ) );
						},
						array( 'value' => true )
					);
				},
				'save_callback'   => static function ( $panel, $page, $ctx ) {
					if ( isset( $ctx['values'] ) || isset( $ctx['submitted'] ) || isset( $ctx['previous'] ) ) {
						throw new \LogicException( 'Custom context leaked.' );
					}
					// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Test callback reproduces an authenticated AJAX request fixture.
					$raw = $_POST['client_note'] ?? '';
					if ( 'throw' === $raw ) {
						throw new \RuntimeException( '/private/never-show-secret' );
					}
					if ( 'false' === $raw ) {
						return false;
					}
					if ( 'reject' === $raw ) {
						return new \WP_Error(
							'client_error',
							'Client validation failed.',
							array(
								'component_id' => 'title',
								'reason'       => 'invalid_title',
							)
						);
					}
					update_option( 'sheyda_test_client', sanitize_text_field( wp_unslash( $raw ) ) );
					return true;
				},
			)
		);
		$group  = $custom->add_part(
			array(
				'id'       => 'client_group',
				'title'    => 'Client group',
				'icon'     => 'dashicons-admin-site',
				'subtitle' => '',
				'toggle'   => true,
			)
		);
		$group->add_component(
			'input',
			array(
				'id'                => 'title',
				'label'             => 'Client title',
				'sanitize_callback' => static function () {
					throw new \LogicException( 'Custom submitted tree was processed.' );
				},
			)
		);
		$main->add_page(
			array(
				'id'              => 'about',
				'type'            => 'custom',
				'title'           => 'About',
				'render_callback' => static function () {
					return '<p>About the client</p>';
				},
			)
		);
		add_filter(
			'sheyda/panel/Mixed/search/entries',
			static function () {
				return array(
					array(
						'target_id' => 'client-note',
						'label'     => 'Provided note label',
					),
				);
			}
		);
	}
);
