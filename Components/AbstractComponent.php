<?php
/**
 * Sheyda Panel Abstract Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components;

/** Optional behavior shared by all Components. Field types supply their own value handling. */
abstract class AbstractComponent implements ComponentInterface {
	/**
	 * Return default values for the Component's arguments, not the field's saved value.
	 *
	 * @return array
	 */
	public function get_defaults(): array {
		return array();
	}

	/**
	 * Return the Component schema: supported arguments, data types and constraints.
	 *
	 * @return array
	 */
	public function get_schema(): array {
		return array();
	}

	/**
	 * Return the canonical PHP value type produced/accepted by this Component.
	 *
	 * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
	 * @return string One of: string, integer, number, boolean, array, object, null, none.
	 */
	public function get_value_type( array $args = array() ): string {
		return 'none';
	}

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( 'none' === $this->get_value_type( $args ) ) {
			return null;
		}
		return new \WP_Error( 'sheyda_panel_missing_sanitizer', __( 'This Component requires a value sanitizer.', 'sheyda-panel' ) );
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
		if ( 'none' === $this->get_value_type( $args ) && null === $value ) {
			return true;
		}
		return new \WP_Error( 'sheyda_panel_unsupported_value', __( 'This Component cannot accept this value.', 'sheyda-panel' ) );
	}

	/**
	 * Declare local assets needed when this Component is rendered in a Panel/admin page.
	 *
	 * @param array $context Runtime context.
	 * @return array Asset definitions.
	 */
	public function get_assets( array $context = array() ): array {
		return array();
	}

	/**
	 * Declare local frontend assets. Only Icon Picker may enqueue frontend icon assets;
	 * all other built-in Components must return an empty array.
	 *
	 * @param array $context Runtime context.
	 * @return array Asset definitions.
	 */
	public function get_frontend_assets( array $context = array() ): array {
		return array();
	}

	/**
	 * Return data attributes needed by the Component's JavaScript behavior.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime context.
	 * @return array
	 */
	public function get_data_attributes( array $args, $value, array $context = array() ): array {
		return array();
	}

	/**
	 * Return normalized CSS rules generated from this Component's value and arguments.
	 * Array/structured values must be interpreted here by the owning Component class.
	 *
	 * @param mixed $value Resolved Component value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/language/site context.
	 * @return array
	 */
	public function get_css_rules( $value, array $args, array $context = array() ): array {
		return array();
	}
}
