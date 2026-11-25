<?php
namespace Sheyda\Panel\Components;

class ValueResolver {

	public static function resolve( array $args, array $context = array() ) {
		if ( array_key_exists( 'saved', $context ) && array_key_exists( 'saved_exists', $context ) && $context['saved_exists'] ) {
			return $context['saved'];
		}
		if ( array_key_exists( 'value', $args ) && null !== $args['value'] ) {
			return $args['value'];
		}
		if ( array_key_exists( 'default', $args ) && null !== $args['default'] ) {
			return $args['default'];
		}
		return null;
	}

	public static function resolve_with_saved( array $args, $saved, $saved_exists ) {
		if ( $saved_exists ) {
			return $saved;
		}
		if ( array_key_exists( 'value', $args ) && null !== $args['value'] ) {
			return $args['value'];
		}
		if ( array_key_exists( 'default', $args ) ) {
			return $args['default'];
		}
		return null;
	}

	public static function i18n( array $args, $locale ) {
		$override = isset( $args['i18n'][ $locale ] ) && is_array( $args['i18n'][ $locale ] )
			? $args['i18n'][ $locale ]
			: array();
		foreach ( array( 'label', 'subtitle', 'description', 'tooltip', 'placeholder' ) as $key ) {
			if ( isset( $override[ $key ] ) ) {
				$args[ $key ] = $override[ $key ];
			}
		}
		return $args;
	}
}
