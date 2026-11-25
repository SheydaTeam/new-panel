<?php
namespace Sheyda\Panel\Components;

class ValueValidation {

	public static function sanitize( ComponentInterface $component, $value, array $args, array $context = array() ) {
		if ( isset( $args['sanitize_callback'] ) && is_callable( $args['sanitize_callback'] ) ) {
			return call_user_func( $args['sanitize_callback'], $value, $args, $context );
		}
		return $component->sanitize( $value, $args, $context );
	}

	public static function validate( ComponentInterface $component, $value, array $args, array $context = array() ) {
		$required = isset( $args['validation']['required'] ) ? $args['validation']['required'] : false;
		if ( $required && ( null === $value || '' === $value || array() === $value ) ) {
			return new \WP_Error( 'required_field', 'This field is required.', array( 'reason' => 'required' ) );
		}
		$core = $component->validate( $value, $args, $context );
		if ( false === $core ) {
			return new \WP_Error( 'invalid_component_value', 'The submitted value is invalid.' );
		}
		if ( is_wp_error( $core ) ) {
			return $core;
		}
		if ( isset( $args['validation_callback'] ) && is_callable( $args['validation_callback'] ) ) {
			return call_user_func( $args['validation_callback'], $value, $args, $context );
		}
		return true;
	}
}
