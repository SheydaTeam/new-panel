<?php
/**
 * Include from a Client plugin after loading the framework.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Examples;

use Sheyda\Panel\Condition\PhpEvaluator;
use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

defined( 'ABSPATH' ) || exit;

/** A plugin-owned delivery address with an optional, explicitly evaluated Condition. */
final class PluginPanel {
	const OPTION = 'sheyda_example_delivery';
	const HELP   = 'sheyda_example_delivery_help';
	const BASE   = array(
		'active'    => true,
		'notify'    => false,
		'recipient' => '',
		'note'      => '',
	);

	/**
	 * Handle Register.
	 */
	public static function register(): void {
		$panel = new Panel(
			array(
				'name'       => 'plugin_delivery',
				'page_title' => __( 'Delivery settings', 'sheyda-panel' ),
				'logo'       => SHEYDA_URI . '/assets/img/sheyda.svg',
				'version'    => '1.0.0.0',
			)
		);
		if ( is_wp_error( Application::instance()->panel_manager()->register( $panel ) ) ) {
			return;
		}
		$section = $panel->add_section(
			array(
				'id'    => 'service',
				'label' => __( 'Service', 'sheyda-panel' ),
			)
		);
		$page    = $section->add_page(
			array(
				'type'            => 'custom',
				'id'              => 'delivery',
				'title'           => __( 'Delivery', 'sheyda-panel' ),
				'render_callback' => array( self::class, 'render' ),
				'save_callback'   => array( self::class, 'save' ),
			)
		);
		$part    = $page->add_part(
			array(
				'id'       => 'alerts',
				'icon'     => 'dashicons dashicons-email',
				'title'    => __( 'Notifications', 'sheyda-panel' ),
				'subtitle' => __( 'Choose a recipient for delivery alerts.', 'sheyda-panel' ),
				'toggle'   => true,
			)
		);
		$part->add_component(
			'switch',
			array(
				'id'    => 'notify',
				'label' => __( 'Send alerts', 'sheyda-panel' ),
			)
		);
		$part->add_component(
			'input',
			array(
				'id'         => 'recipient',
				'input_type' => 'email',
				'label'      => __( 'Recipient', 'sheyda-panel' ),
				'conditions' => array(
					'name'     => 'notify',
					'operator' => '===',
					'value'    => true,
				),
			)
		);
		$section->add_page(
			array(
				'type'            => 'custom',
				'id'              => 'help',
				'title'           => __( 'Help', 'sheyda-panel' ),
				'render_callback' => static function (): string {
					return '<label>' . esc_html__( 'Delivery instructions', 'sheyda-panel' ) . '<textarea name="sheyda_panel_submission[pages][help][instructions]">' .
						esc_textarea( get_option( self::HELP, '' ) ) . '</textarea></label>';
				},
				'save_callback'   => static function () {
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Shared AJAX transport authenticated the request.
					$raw = isset( $_POST['sheyda_panel_submission']['pages']['help']['instructions'] ) && is_string( $_POST['sheyda_panel_submission']['pages']['help']['instructions'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sheyda_panel_submission']['pages']['help']['instructions'] ) ) : null;
					if ( ! is_string( $raw ) ) {
						return new \WP_Error( 'invalid_instructions', __( 'Enter delivery instructions as text.', 'sheyda-panel' ) );
					}
					$text = $raw;
					return get_option( self::HELP, '' ) === $text || update_option( self::HELP, $text, false ) ? true : new \WP_Error( 'help_write_failed', __( 'Could not save the delivery instructions.', 'sheyda-panel' ) );
				},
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
		$values = get_option( self::OPTION, array() ) + self::BASE;
		$html   = '<label>' . esc_html__( 'Delivery note', 'sheyda-panel' ) . '<input name="sheyda_panel_submission[pages][delivery][note]" value="' . esc_attr( $values['note'] ) . '"></label>';
		$html  .= $panel->render_page_part(
			'alerts',
			static function () use ( $panel, $page, $context, $values ): string {
				$fields = '';
				foreach ( array( 'notify', 'recipient' ) as $id ) {
					$fields .= $panel->render_component( $page->get_component_definition( $id ), array( 'value' => $values[ $id ] ), $context );
				}
				return $fields;
			},
			array( 'value' => $values['active'] ),
			$context
		);
		return $html . '<label><input type="checkbox" name="sheyda_panel_submission[pages][delivery][restore]" value="1"> ' . esc_html__( 'Restore delivery defaults on Save', 'sheyda-panel' ) . '</label>';
	}

	/**
	 * Called only after the shared Panel request authenticates its user.
	 *
	 * @param mixed $panel Panel.
	 * @param mixed $page Page.
	 * @param mixed $context Context.
	 */
	public static function save( $panel, $page, $context ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Callback keeps the published Page save signature.
		$old = get_option( self::OPTION, array() ) + self::BASE;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Shared AJAX transport authenticated the request; the Panel engine validates Page fields.
		$raw = wp_unslash( $_POST['sheyda_panel_submission']['pages'][ $page->get_id() ] ?? array() );
		if ( '1' === ( $raw['restore'] ?? null ) ) {
			$next = self::BASE;
		} else {
			$note = $raw['note'] ?? '';
			if ( ! is_array( $raw ) || ! is_string( $note ) || ! in_array( $raw['_page_parts']['alerts'] ?? null, array( '0', '1' ), true ) ) {
				return new \WP_Error( 'invalid_delivery', __( 'Check the delivery settings.', 'sheyda-panel' ) );
			}
			$next           = $old;
			$next['note']   = sanitize_text_field( $note );
			$next['active'] = '1' === $raw['_page_parts']['alerts'];
			if ( $next['active'] ) {
				if ( ! in_array( $raw['notify'] ?? '0', array( '0', '1' ), true ) ) {
					return new \WP_Error( 'invalid_notify', __( 'Choose whether to send alerts.', 'sheyda-panel' ), array( 'component_id' => 'notify' ) );
				}
				$next['notify'] = '1' === ( $raw['notify'] ?? '0' );
				$state          = PhpEvaluator::get_component_state( $page->get_component_definition( 'recipient' )->get_args(), $next, array( 'page_value_tree' => true ) );
				if ( is_wp_error( $state ) ) {
					return $state;
				}
				if ( $state['editable'] ) {
					$email = $raw['recipient'] ?? '';
					if ( ! is_string( $email ) || ! is_email( $email ) ) {
						return new \WP_Error( 'invalid_recipient', __( 'Enter a valid recipient email address.', 'sheyda-panel' ), array( 'component_id' => 'recipient' ) );
					}
					$next['recipient'] = sanitize_email( $email );
				}
			}
		}
		return $old === $next || update_option( self::OPTION, $next, false ) ? true : new \WP_Error( 'delivery_write_failed', __( 'Could not save the delivery settings.', 'sheyda-panel' ) );
	}
}

add_action( 'init', array( PluginPanel::class, 'register' ) );
