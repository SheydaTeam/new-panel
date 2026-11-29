<?php
/**
 * Sheyda Panel Switch Control Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\SwitchControl;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Represent a two-state control as a Boolean setting. */
class SwitchControlComponent extends BuiltinComponent {
	protected const TYPE     = 'switch';
	protected const VALUE    = 'boolean';
	protected const SCHEMA   = array(
		'start_text' => 'string',
		'end_text'   => 'string',
		'state'      => array( 'on', 'off', 'always_on' ),
	);
	protected const DEFAULTS = array( 'state' => 'off' );

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( 'always_on' === ( $args['state'] ?? '' ) || in_array( $value, array( true, 1, '1' ), true ) ) {
			return true;
		}
		return in_array( $value, array( false, 0, '0' ), true ) ? false : $this->invalid();
	}

	/**
	 * Validate a sanitized value. Return true when valid, otherwise WP_Error.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		return is_bool( $value ) && ( 'always_on' !== ( $args['state'] ?? '' ) || $value ) ? true : $this->invalid();
	}

	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $context = array() ): string {
		$always = 'always_on' === $args['state'];
		return '<div class="shp_switch"><span>' . esc_html( $args['start_text'] ?? '' ) . '</span><label><input type="hidden"' .
			Html::attrs(
				array(
					'name'  => $context['html_name'],
					'value' => $always ? '1' : '0',
				)
			) . '><input' .
			Html::control(
				$args,
				$context,
				array(
					'type'     => 'checkbox',
					'checked'  => $always || ( $value ?? ( 'on' === $args['state'] ) ),
					'value'    => '1',
					'disabled' => $always || $context['state']['disabled'],
				)
			) .
			'><div></div></label><span>' . esc_html( $args['end_text'] ?? '' ) . '</span></div>';
	}
}
