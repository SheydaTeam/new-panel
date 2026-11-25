<?php
namespace Sheyda\Panel\Components;

use Sheyda\Panel\Core\Utils;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class Schema {

	public static function normalize( ComponentInterface $component, array $args ) {
		$defaults = $component->get_defaults();
		$schema = $component->get_schema();
		foreach ( $args as $key => $value ) {
			if ( ! isset( $schema[ $key ] ) && ! in_array( $key, array_keys( $defaults ), true ) ) {
				throw new InvalidArgumentException( 'Unknown Component argument: ' . $key );
			}
		}
		$normalized = array_merge( $defaults, $args );
		if ( isset( $normalized['id'] ) && '' !== $normalized['id'] && ! Utils::is_path_id( $normalized['id'] ) ) {
			throw new InvalidArgumentException( 'Component id must match ^[A-Za-z0-9_-]+$.' );
		}
		foreach ( $schema as $key => $rules ) {
			if ( isset( $rules['required'] ) && $rules['required'] && ! array_key_exists( $key, $normalized ) ) {
				throw new InvalidArgumentException( 'Missing required Component argument: ' . $key );
			}
			if ( array_key_exists( $key, $args ) && isset( $rules['type'] ) ) {
				if ( ! self::matches_type( $args[ $key ], $rules['type'] ) ) {
					throw new InvalidArgumentException( 'Invalid type for Component argument: ' . $key );
				}
			}
		}
		if ( isset( $normalized['i18n'] ) && isset( $normalized['i18n']['current_locale'] ) ) {
			unset( $normalized['i18n']['current_locale'] );
		}
		return $normalized;
	}

	public static function matches_type( $value, $type ) {
		switch ( $type ) {
			case 'string': return is_string( $value );
			case 'integer': return is_int( $value );
			case 'number': return is_int( $value ) || is_float( $value );
			case 'boolean': return is_bool( $value );
			case 'array': return is_array( $value );
			case 'object': return is_object( $value );
			case 'null': return null === $value;
			case 'any': return true;
			default: return true;
		}
	}
}
