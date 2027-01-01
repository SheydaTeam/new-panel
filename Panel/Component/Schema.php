<?php
/**
 * Sheyda Panel Schema.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Component;

use Sheyda\Panel\Components\ComponentInterface;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Utils\Identity;

/** Validate Component registration arguments and resolve presentation for the current locale. */
final class Schema {
	const COMMON = array(
		'id'                  => 'string',
		'name'                => 'string',
		'title'               => 'string',
		'label'               => 'string',
		'subtitle'            => 'string',
		'description'         => 'string',
		'tooltip'             => 'string',
		'tooltip_icon'        => 'string',
		'tooltip_position'    => array( 'before_title', 'after_title', 'description' ),
		'default'             => 'any',
		'value'               => 'any',
		'classes'             => 'classes',
		'wrap_classes'        => 'classes',
		'custom_attrs'        => 'array',
		'disabled'            => 'boolean',
		'readonly'            => 'boolean',
		'conditions'          => 'array',
		'disabled_conditions' => 'array',
		'readonly_conditions' => 'array',
		'selector'            => 'selectors',
		'css'                 => 'array',
		'css_callback'        => 'callable',
		'sanitize_callback'   => 'callable',
		'validation_callback' => 'callable',
		'validation'          => 'array',
		'i18n'                => 'array',
		'lazy'                => 'boolean',
		'exportable'          => 'boolean',
		'importable'          => 'boolean',
		'searchable'          => 'boolean',
	);

	/**
	 * Handle Accepts.
	 *
	 * @param mixed $value Value.
	 * @param mixed $type Type.
	 */
	public static function accepts( $value, $type ): bool {
		if ( is_array( $type ) ) {
			return in_array( $value, $type, true );
		}
		switch ( $type ) {
			case 'any':
				return true;
			case 'none':
			case 'null':
				return null === $value;
			case 'selectors':
			case 'classes':
				return is_string( $value ) || ( is_array( $value ) && count( $value ) === count( array_filter( $value, 'is_string' ) ) );
			case 'number':
				return ( is_int( $value ) || is_float( $value ) ) && is_finite( $value );
			case 'integer':
				return is_int( $value );
			case 'string':
				return is_string( $value );
			case 'boolean':
				return is_bool( $value );
			case 'array':
				return is_array( $value );
			case 'object':
				return is_object( $value );
			case 'callable':
				return is_callable( $value );
		}
		return false;
	}

	/**
	 * Handle Sensitive.
	 *
	 * @param array $args Args.
	 */
	public static function sensitive( array $args ): bool {
		return 'password' === ( $args['input_type'] ?? '' ) || in_array( 'password', array_column( is_array( $args['items'] ?? null ) ? $args['items'] : array(), 'type' ), true ) || preg_match( '/password|secret|token|credential|(?:api|private)[_-]?key/i', ( $args['id'] ?? '' ) . ' ' . ( $args['name'] ?? '' ) );
	}

	/**
	 * Handle Normalize.
	 *
	 * @param ComponentInterface $component Component.
	 * @param array              $args Args.
	 * @param string             $locale Locale.
	 * @throws RegistrationException When the operation fails.
	 */
	public static function normalize( ComponentInterface $component, array $args, string $locale ): array {
		$schema = $component->get_schema() + self::COMMON;
		if ( ! Identity::is_valid( $args['id'] ?? null ) || in_array( $args['id'], array( '_page_parts', '__page_present', '__sheyda_panel_meta', '__sheyda_panel_order' ), true ) ) {
			throw new RegistrationException( 'A unique, path-safe Component ID is required.' );
		}
		if ( isset( $args['name'] ) && ( ! is_string( $args['name'] ) || ! preg_match( '/\A[A-Za-z0-9_-]+(?:\[[A-Za-z0-9_-]+\])*\z/', $args['name'] ) || preg_match( '/\A(?:sheyda_panel_submission|_page_parts|__page_present|__sheyda_panel_order)(?:\[|$)/', $args['name'] ) ) ) {
			throw new RegistrationException( 'Expected a relative field name.' );
		}
		$args += $component->get_defaults();
		$args += array(
			'exportable' => ! self::sensitive( $args ),
			'importable' => true,
			'searchable' => true,
		);
		foreach ( $args as $key => $value ) {
			$rule = $schema[ $key ] ?? null;
			if ( null === $rule || ! self::accepts( $value, $rule['type'] ?? $rule ) ) {
				throw new RegistrationException( 'Unknown or invalid argument for ' . esc_html( $component->get_type() ) . ': ' . esc_html( $key ) );
			}
		}
		foreach ( $schema as $key => $rule ) {
			if ( is_array( $rule ) && ! empty( $rule['required'] ) && ! array_key_exists( $key, $args ) ) {
				throw new RegistrationException( 'Missing Component argument: ' . esc_html( $key ) );
			}
		}
		if ( ! is_array( $args['i18n'][ $locale ] ?? array() ) ) {
			throw new RegistrationException( 'Expected a locale presentation map.' );
		}
		foreach ( array( 'min', 'max', 'step', 'columns', 'max_file_upload', 'max_size', 'rows' ) as $key ) {
			if ( ! isset( $args[ $key ] ) ) {
				continue;
			}
			if ( ( in_array( $key, array( 'step', 'columns', 'rows' ), true ) && $args[ $key ] <= 0 ) ||
				( in_array( $key, array( 'max_file_upload', 'max_size' ), true ) && $args[ $key ] < 0 ) ||
				( in_array( $component->get_type(), array( 'multi_text', 'repeater' ), true ) && in_array( $key, array( 'min', 'max' ), true ) && $args[ $key ] < 0 ) ) {
				throw new RegistrationException( 'Invalid Component limit: ' . esc_html( $key ) );
			}
		}
		if ( isset( $args['min'], $args['max'] ) && $args['min'] > $args['max'] ) {
			throw new RegistrationException( 'Minimum exceeds maximum.' );
		}
		if ( 'slider' === $component->get_type() && ! in_array( (float) $args['resolution'], array( 1.0, 0.1, 0.01, 0.001, 0.0001, 0.00001 ), true ) ) {
			$args['resolution'] = 1;
		}
		if ( 'icon_picker' === $component->get_type() ) {
			foreach ( $args['library'] ?? array() as $group ) {
				if ( ! is_array( $group['icons'] ?? null ) || count( $group['icons'] ) !== count( array_filter( $group['icons'], 'is_string' ) ) ) {
					throw new RegistrationException( 'Expected an icon group containing named icons.' );
				}
			}
		}
		if ( 'repeater' === $component->get_type() ) {
			foreach ( array( 'default', 'value' ) as $key ) {
				if ( isset( $args[ $key ] ) && ( ! is_array( $args[ $key ] ) || count( $args[ $key ] ) !== count( array_filter( $args[ $key ], 'is_array' ) ) ) ) {
					throw new RegistrationException( 'Expected Repeater rows.' );
				}
			}
		}
		$args          = self::translate( $args, $args['i18n'][ $locale ] ?? array() );
		$args['label'] = $args['label'] ?? ( $args['title'] ?? '' );
		if ( self::sensitive( $args ) ) {
			$args['searchable'] = false;
		}
		return $args;
	}

	/**
	 * Handle Translate.
	 *
	 * @param array $args Args.
	 * @param array $overrides Overrides.
	 */
	private static function translate( array $args, array $overrides ): array {
		foreach ( array( 'title', 'label', 'subtitle', 'description', 'tooltip', 'placeholder', 'start_placeholder', 'end_placeholder', 'alt', 'text', 'start_text', 'end_text', 'add_button_text', 'select_button_text', 'change_button_text', 'remove_button_text', 'popup_title', 'title_field', 'unit_label' ) as $key ) {
			if ( isset( $overrides[ $key ] ) && is_string( $overrides[ $key ] ) ) {
				$args[ $key ] = $overrides[ $key ];
			}
		}
		foreach ( array( 'options', 'fields', 'buttons', 'items', 'tabs', 'library' ) as $group ) {
			if ( ! is_array( $args[ $group ] ?? null ) || ! is_array( $overrides[ $group ] ?? null ) ) {
				continue;
			}
			foreach ( $args[ $group ] as $key => $original ) {
				$translation = $overrides[ $group ][ $key ] ?? null;
				if ( is_array( $original ) && is_array( $translation ) ) {
					$args[ $group ][ $key ] = self::translate( $original, $translation );
				} elseif ( 'options' === $group && is_string( $translation ) && is_scalar( $original ) ) {
					$args[ $group ][ $key ] = $translation;
				}
			}
		}
		return $args;
	}
}
