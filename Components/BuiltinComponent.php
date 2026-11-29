<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components;

use Sheyda\Panel\Panel\Component\Schema;
use Sheyda\Panel\Panel\Assets\Libraries;

/** Concrete types declare their schema and override value handling where needed. */
abstract class BuiltinComponent extends AbstractComponent {
	protected const TYPE     = '';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array();
	protected const DEFAULTS = array();

	public function get_type(): string {
		return static::TYPE;
	}
	public function get_defaults(): array {
		return static::DEFAULTS;
	}
	public function get_schema(): array {
		return static::SCHEMA;
	}
	public function get_value_type( array $args = array() ): string {
		return static::VALUE;
	}

	public function get_assets( array $context = array() ): array {
		return Libraries::for_component( static::TYPE, $context['args'] ?? array() );
	}

	/** Produce per-instance rule records for the CSS compiler (TDD §§14.2–14.4). */
	public function get_css_rules( $value, array $args, array $context = array() ): array {
		if ( 'none' === $this->get_value_type( $args ) || empty( $args['css'] ) || 'password' === ( $args['input_type'] ?? '' ) ) {
			return array();
		}
		if ( null === $value || '' === $value || array() === $value ) {
			$value = $args['default'] ?? null;
		}
		$rules = array();
		foreach ( $args['css'] as $property => $mapping ) {
			if ( ! is_array( $mapping ) || ! preg_match( '/\A[a-z][a-z0-9-]*\z/', $property ) ) {
				continue;
			}
			$source = $mapping['source'] ?? 'value';
			$item   = $value;
			if ( 'value' !== $source ) {
				if ( ! is_string( $source ) || ! is_array( $value ) ) {
					continue;
				}
				$item = \Sheyda\Panel\Condition\Path::matches( $value, explode( '.', $source ) )[0] ?? null;
			}
			if ( ! is_scalar( $item ) || '' === $item ) {
				continue;
			}
			$unit = $mapping['unit'] ?? ( is_numeric( $item ) ? ( $args['unit_type'] ?? '' ) : '' );
			if ( ! in_array( $unit, array( '', 'px', '%', 'em', 'rem', 'vh', 'vw' ), true ) ) {
				continue;
			}
			$formatted = ( $mapping['prefix'] ?? '' ) . ( is_bool( $item ) ? (int) $item : $item ) . $unit . ( $mapping['suffix'] ?? '' );
			if ( ! preg_match( '/\A[\w\s#.%(),+\/-]+\z/u', $formatted ) || preg_match( '/(?:url|expression)\s*\(/i', $formatted ) || '' === safecss_filter_attr( $property . ':' . $formatted ) ) {
				continue;
			}
			$media = $mapping['media_query'] ?? null;
			if ( null !== $media && ( ! is_string( $media ) || ! preg_match( '/\A[ a-z0-9():.%-]+\z/i', $media ) ) ) {
				continue;
			}
			foreach ( (array) ( $mapping['selector'] ?? $args['selector'] ?? array() ) as $selector ) {
				if ( ! is_string( $selector ) || ! preg_match( '/\A[ a-zA-Z0-9_#.,:>+~*()\[\]="\'-]+\z/', $selector ) ) {
					continue;
				}
				$key                                        = $selector . '|' . $media;
				$rules[ $key ]['selector']                  = $selector;
				$rules[ $key ]['media_query']               = $media;
				$rules[ $key ]['declarations'][ $property ] = $formatted;
			}
		}
		return array_values( $rules );
	}

	protected function invalid( string $reason = 'invalid_value' ): \WP_Error {
		/* translators: %s: registered Component type. */
		return new \WP_Error( $reason, sprintf( __( 'Invalid value for %s.', 'sheyda' ), static::TYPE ) );
	}

	public function sanitize( $value, array $args, array $context = array() ) {
		switch ( $this->get_value_type( $args ) ) {
			case 'none':
				return null;
			case 'string':
				return is_string( $value ) ? sanitize_text_field( $value ) : $this->invalid();
			case 'integer':
				return false !== filter_var( $value, FILTER_VALIDATE_INT ) && ! is_bool( $value ) ? (int) $value : $this->invalid();
			case 'number':
				return is_numeric( $value ) && is_finite( (float) $value ) ? (float) $value : $this->invalid();
			case 'array':
				return is_array( $value ) ? $value : $this->invalid();
		}
		return $this->invalid();
	}

	public function validate( $value, array $args, array $context = array() ) {
		return Schema::accepts( $value, $this->get_value_type( $args ) ) ? true : $this->invalid();
	}
}
