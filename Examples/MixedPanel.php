<?php
/**
 * Include from a theme's functions.php after loading the framework's Init.php.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Examples;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/BrandInput.php';
require_once __DIR__ . '/ReadingDensity.php';

/** Register a mixed Automatic and Custom Page example for a theme Client. */
final class MixedPanel {
	/**
	 * Handle Register.
	 */
	public static function register(): void {
		$panel = new Panel(
			array(
				'name'           => 'theme_brand',
				'page_title'     => __( 'Brand settings', 'sheyda-panel' ),
				'menu_title'     => __( 'Brand', 'sheyda-panel' ),
				'options_name'   => 'theme_brand_settings',
				'version'        => '1.1.0',
				'schema_version' => 2,
				'default_page'   => 'appearance',
			)
		);
		if ( is_wp_error( Application::instance()->panel_manager()->register( $panel ) ) ) {
			return;
		}
		$panel->components()->extend( 'input', BrandInput::class );
		$panel->components()->register( 'reading_density', ReadingDensity::class );
		$brand      = $panel->add_section(
			array(
				'id'    => 'brand',
				'label' => __( 'Brand', 'sheyda-panel' ),
				'icon'	=> 'sheyda-icon-call-chat'
			)
		);
		$appearance = $brand->add_page(
			array(
				'id'    => 'appearance',
				'type'  => 'automatic',
				'title' => __( 'Appearance', 'sheyda-panel' ),
			)
		);
		$identity = $appearance->add_part(
			array(
				'id'       => 'identity',
				'icon'     => 'dashicons dashicons-admin-site',
				'title'    => __( 'Brand identity', 'sheyda-panel' ),
				'subtitle' => __( 'Set the brand name and reading density.', 'sheyda-panel' ),
				'toggle'   => true,
			)
		);
		$identity->add_component(
			'input',
			array(
				'id'      => 'brand_name',
				'label'   => __( 'Brand name', 'sheyda-panel' ),
				'default' => '',
			)
		);

		$identity->add_component(
			'reading_density',
			array(
				'id'      => 'density',
				'label'   => __( 'Reading density', 'sheyda-panel' ),
				'default' => 'comfortable',
			)
		);
		$colors = $appearance->add_part(
			array(
				'id'       => 'colors',
				'icon'     => 'dashicons dashicons-art',
				'title'    => __( 'Colors', 'sheyda-panel' ),
				'subtitle' => '',
				'toggle'   => true,
			)
		);
		$colors->add_component(
			'color',
			array(
				'id'       => 'accent',
				'label'    => __( 'Brand color', 'sheyda-panel' ),
				'selector' => '.brand',
				'css'      => array( 'color' => array( 'format' => 'color' ) ),
			)
		);
		$appearance->add_part(
			array(
				'id'         => 'logo',
				'icon'       => 'dashicons dashicons-format-image',
				'title'      => __( 'Logo', 'sheyda-panel' ),
				'subtitle'   => '',
				'toggle'     => true,
				'components' => array(
					array(
						'type'    => 'file_selector',
						'id'      => 'brand_logo',
						'label'   => __( 'Brand logo', 'sheyda-panel' ),
						'library' => 'image',
					),
				),
			)
		);
		$appearance->add_part(
			array(
				'id'         => 'backgrounds',
				'icon'       => 'dashicons dashicons-images-alt2',
				'title'      => __( 'Background images', 'sheyda-panel' ),
				'subtitle'   => '',
				'toggle'     => true,
				'components' => array(
					array(
						'type'     => 'file_selector',
						'id'       => 'background_images',
						'label'    => __( 'Select backgrounds', 'sheyda-panel' ),
						'library'  => 'image',
						'multiple' => true,
					),
				),
			)
		);
		$panel->add_migration(
			2,
			static function ( array $settings, array $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Migration callback keeps the published signature.
				if ( array_key_exists( 'old_name', $settings['appearance'] ?? array() ) ) {
					$settings['appearance']['brand_name'] = $settings['appearance']['brand_name'] ?? $settings['appearance']['old_name'];
					unset( $settings['appearance']['old_name'] );
				}
				return $settings;
			}
		);
		add_action( 'wp_enqueue_scripts', array( $panel->css(), 'enqueue' ) );

		$links = $brand->add_page(
			array(
				'id'    => 'links',
				'type'  => 'automatic',
				'title' => __( 'Links', 'sheyda-panel' ),
			)
		);
		$link_groups = $links->add_part(
			array(
				'id'       => 'link_groups',
				'icon'     => 'dashicons dashicons-admin-links',
				'title'    => __( 'Link groups', 'sheyda-panel' ),
				'subtitle' => '',
				'toggle'   => true,
			)
		);
		$link_groups->add_component(
			'repeater',
			array(
				'id'     => 'groups',
				'label'  => __( 'Link groups', 'sheyda-panel' ),
				'fields' => array(
					array(
						'type'   => 'repeater',
						'id'     => 'items',
						'label'  => __( 'Links', 'sheyda-panel' ),
						'fields' => array(
							array(
								'type'  => 'switch',
								'id'    => 'enabled',
								'label' => __( 'Enable link', 'sheyda-panel' ),
							),
							array(
								'type'       => 'input',
								'input_type' => 'url',
								'id'         => 'target',
								'label'      => __( 'Link URL', 'sheyda-panel' ),
								'conditions' => array(
									'name'     => '@sibling.enabled',
									'operator' => '===',
									'value'    => true,
								),
							),
						),
					),
				),
			)
		);

		$tools  = $panel->add_section(
			array(
				'id'    => 'tools',
				'label' => __( 'Tools', 'sheyda-panel' ),
			)
		);
		$client = $tools->add_page(
			array(
				'id'              => 'connection',
				'type'            => 'custom',
				'title'           => __( 'Connection', 'sheyda-panel' ),
				'render_callback' => array( self::class, 'render' ),
				'save_callback'   => array( self::class, 'save' ),
			)
		);
		$client->add_component(
			'input',
			array(
				'id'      => 'theme_brand_note',
				'label'   => __( 'Connection note', 'sheyda-panel' ),
				'default' => '',
			)
		);
		$part   = $client->add_part(
			array(
				'id'       => 'endpoint',
				'icon'     => 'dashicons dashicons-admin-links',
				'title'    => __( 'Endpoint', 'sheyda-panel' ),
				'subtitle' => __( 'Connection settings for this theme.', 'sheyda-panel' ),
				'toggle'   => true,
			)
		);
		$part->add_component(
			'input',
			array(
				'id'         => 'url',
				'input_type' => 'url',
				'label'      => __( 'Service URL', 'sheyda-panel' ),
			)
		);
	}

	/**
	 * Render the Markup.
	 *
	 * @param mixed $panel Panel.
	 * @param mixed $page Page.
	 * @param mixed $context Context.
	 */
	public static function render( $panel, $page, $context ): string {
		$saved = get_option( 'theme_brand_connection', array() );
		$saved = is_array( $saved ) ? $saved : array();
		$html  = $panel->render_component(
			$page->get_component_definition( 'theme_brand_note' ),
			array( 'value' => $saved['note'] ?? '' ),
			$context
		);
		return $html . $panel->render_page_part(
			'endpoint',
			static function () use ( $panel, $page, $saved ) {
				return $panel->render_component( $page->get_component_definition( 'url' ), array( 'value' => $saved['url'] ?? '' ) );
			},
			array( 'value' => $saved['enabled'] ?? false ),
			$context
		);
	}

	/**
	 * Handle Save.
	 *
	 * @param mixed $panel Panel.
	 * @param mixed $page Page.
	 * @param mixed $context Context.
	 */
	public static function save( $panel, $page, $context ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Callback keeps the published Page save signature.
		// The shared AJAX handler has already authenticated the user and the Panel.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Shared AJAX transport authenticated the request; the Panel engine validates Page fields.
		$raw = wp_unslash( $_POST['sheyda_panel_submission']['pages'][ $page->get_id() ] ?? array() );
		$raw = is_array( $raw ) ? $raw : array();
		$note = ! array_key_exists( 'theme_brand_note', $raw ) ? '' : ( is_string( $raw['theme_brand_note'] ) ? sanitize_text_field( $raw['theme_brand_note'] ) : null );
		if ( ! is_string( $note ) || ! in_array( $raw['_page_parts']['endpoint'] ?? null, array( '0', '1' ), true ) ) {
			return new \WP_Error( 'invalid_connection', __( 'Check the connection settings.', 'sheyda-panel' ) );
		}
		$previous = get_option( 'theme_brand_connection', array() );
		$next     = array(
			'enabled' => '1' === $raw['_page_parts']['endpoint'],
			'note'    => $note,
			'url'     => $previous['url'] ?? '',
		);
		if ( $next['enabled'] ) {
			$url = $raw['url'] ?? '';
			if ( ! is_string( $url ) || ! wp_http_validate_url( $url ) ) {
				return new \WP_Error(
					'invalid_url',
					__( 'Enter a valid service URL.', 'sheyda-panel' ),
					array(
						'component_id' => 'url',
						'reason'       => 'invalid_url',
					)
				);
			}
			$next['url'] = esc_url_raw( $url );
		}
		if ( $next === $previous || update_option( 'theme_brand_connection', $next, false ) ) {
			return true;
		}
		return new \WP_Error( 'connection_write_failed', __( 'WordPress could not save the connection.', 'sheyda-panel' ) );
	}
}
add_action( 'init', array( MixedPanel::class, 'register' ) );
