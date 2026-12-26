<?php
/**
 * Sheyda Panel Html.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components;

/** Escaping boundary for framework-owned controls. Custom attributes are allowlisted. */
final class Html {
	/**
	 * Handle Attrs.
	 *
	 * @param array $attributes Attributes.
	 */
	public static function attrs( array $attributes ): string {
		$html = '';
		foreach ( $attributes as $key => $value ) {
			if ( false === $value || null === $value || ! preg_match( '/\A[a-z][a-z0-9:_-]*\z/i', $key ) ) {
				continue;
			}
			$html .= ' ' . $key . ( true === $value ? '' : '="' . esc_attr( is_array( $value ) ? implode( ' ', $value ) : (string) $value ) . '"' );
		}
		return $html;
	}

	/**
	 * Handle Custom.
	 *
	 * @param array $attrs Attrs.
	 */
	public static function custom( array $attrs ): array {
		return array_filter(
			$attrs,
			static function ( $k ) {
				return is_string( $k ) && preg_match( '/\A(?:aria-[a-z-]+|data-(?!sheyda)[a-z0-9_-]+|title|dir|lang|spellcheck|inputmode)\z/', $k );
			},
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Handle Control.
	 *
	 * @param array $a A.
	 * @param array $ctx Ctx.
	 * @param array $extra Extra.
	 */
	public static function control( array $a, array $ctx, array $extra = array() ): string {
		if ( ! empty( $extra['class'] ) && ! empty( $a['classes'] ) ) {
			$extra['class'] = implode( ' ', array_unique( array_filter( preg_split( '/\s+/', implode( ' ', (array) $extra['class'] ) . ' ' . implode( ' ', (array) $a['classes'] ) ) ) ) );
		}
		return self::attrs(
			$extra + array(
				'id'                => $ctx['dom_id'],
				'name'              => $ctx['html_name'],
				'data-sheyda-input' => true,
				'aria-describedby'  => isset( $ctx['html_name'] ) ? $ctx['dom_id'] . '-error' : null,
				'aria-label'        => '' !== $a['label'] ? $a['label'] : $a['id'],
				'disabled'          => ! empty( $ctx['state']['disabled'] ),
				'readonly'          => ! empty( $ctx['state']['readonly'] ),
				'class'             => $a['classes'] ?? null,
			) + self::custom( $a['custom_attrs'] ?? array() )
		);
	}

	/**
	 * Handle Button.
	 *
	 * @param string $action Action.
	 * @param string $label Label.
	 * @param string $classes Classes.
	 */
	public static function button( string $action, string $label, string $classes = '' ): string {
		return '<button type="button"' . self::attrs(
			array(
				'data-sheyda-action' => $action,
				'class'              => $classes,
			)
		) . '>' . esc_html( $label ) . '</button>';
	}
}
