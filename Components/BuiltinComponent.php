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
			$variants = array( $mapping );
			foreach ( $mapping['responsive'] ?? array() as $query => $variant ) {
				$variants[] = array( 'media_query' => $query ) + $variant + $mapping;
			}
			foreach ( $variants as $variant ) {
				$source = $variant['source'] ?? 'value';
				$item   = 'value' === $source ? $value : ( is_string( $source ) && is_array( $value ) ? ( \Sheyda\Panel\Condition\Path::matches( $value, explode( '.', $source ) )[0] ?? null ) : null );
				if ( null === $item || '' === $item ) {
					$item = $variant['fallback'] ?? null;
				}
				if ( isset( $variant['formatter'] ) ) {
					$item = $variant['formatter']( $item, $args, $context );
				}
				if ( ! is_scalar( $item ) || '' === $item ) {
					continue;
				}
				$format = $variant['format'] ?? 'raw';
				if ( 'url' === $format ) {
					if ( ! \Sheyda\Panel\Panel\Assets\CSSRules::url( $item ) ) {
						continue;
					}
					$item = 'url("' . $item . '")';
				} elseif ( 'number' === $format && ! is_numeric( $item ) || 'color' === $format && true !== ( new ColorPicker\ColorPickerComponent() )->validate( $item, array() ) || ! in_array( $format, array( 'number', 'color', 'raw' ), true ) ) {
					continue;
				}
				$unit = $variant['unit'] ?? ( is_numeric( $item ) ? ( $args['unit_type'] ?? '' ) : '' );
				if ( ! in_array( $unit, array( '', 'px', '%', 'em', 'rem', 'vh', 'vw' ), true ) || '' !== $unit && ! is_numeric( $item ) ) {
					continue;
				}
				$formatted = ( $variant['prefix'] ?? '' ) . ( is_bool( $item ) ? (int) $item : $item ) . $unit . ( $variant['suffix'] ?? '' );
				if ( ! \Sheyda\Panel\Panel\Assets\CSSRules::value( $property, $formatted ) ) {
					continue;
				}
				$media = $variant['media_query'] ?? null;
				foreach ( (array) ( $variant['selector'] ?? $args['selector'] ?? array() ) as $selector ) {
					$key                                        = $selector . '|' . $media;
					$rules[ $key ]['selector']                  = $selector;
					$rules[ $key ]['media_query']               = $media;
					$rules[ $key ]['declarations'][ $property ] = $formatted;
				}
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
