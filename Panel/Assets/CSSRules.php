<?php
/**
 * Sheyda Panel CSS rules.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Assets;

/** Validate complete rule records, coalesce by media and selector in registration order. */
final class CSSRules {
	/**
	 * Stores the Scopes value.
	 *
	 * @var array
	 */
	private $scopes = array();

	/**
	 * Handle Value.
	 *
	 * @param string $property Property.
	 * @param string $value Value.
	 */
	public static function value( string $property, string $value ): bool {
		if ( ! preg_match( '/\A(?:--[\w-]+|[a-z][a-z0-9-]*)\z/', $property ) || '' === trim( $value ) ||
			preg_match( '~[;{}<>\\\\\x00-\x1f]|/\*|(?:expression|image-set)\s*\(~i', $value ) ) {
			return false;
		}
		if ( false !== stripos( $value, 'url(' ) ) {
			if ( ! preg_match( '~\Aurl\("([^"\s()]+)"\)\z~i', $value, $match ) || ! self::url( $match[1] ) ) {
				return false;
			}
		} elseif ( ! preg_match( '~\A[\w .%#+*/,()\x27"-]+\z~u', $value ) ) {
			return false;
		}
		// Older supported WordPress releases omit logical spacing and opacity from KSES.
		if ( preg_match( '/\A(margin|padding)-(?:inline|block)-(?:start|end)\z/', $property, $matches ) ) {
			$property = $matches[1] . '-left';
		}
		if ( 'opacity' === $property ) {
			return (bool) preg_match( '/\A(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)%?\z/', $value ) || '' !== safecss_filter_attr( $property . ':' . $value );
		}
		return '' !== safecss_filter_attr( $property . ':' . $value );
	}

	/**
	 * Handle Url.
	 *
	 * @param mixed $value Value.
	 */
	public static function url( $value ): bool {
		return is_string( $value ) && preg_match( '~\Ahttps?://~i', $value ) && (bool) wp_parse_url( $value, PHP_URL_HOST ) &&
			! preg_match( '~[\s"\x27()<>;{}\\\\]~', $value ) && esc_url_raw( $value, array( 'http', 'https' ) ) === $value;
	}

	/**
	 * Handle Spacing.
	 *
	 * @param string $text Text.
	 * @param bool   $media Media.
	 */
	private static function spacing( string $text, bool $media ): string {
		// Preserve quoted attribute values and descendant combinators.
		$tokens = preg_split( '/("[^"]*"|\x27[^\x27]*\x27)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $tokens as $index => $token ) {
			if ( 0 === $index % 2 ) {
				$tokens[ $index ] = preg_replace( $media ? '/\s*([:,])\s*/' : '/\s*([>,+~])\s*/', '$1', preg_replace( '/\s+/', ' ', $token ) );
			}
		}
		return trim( implode( '', $tokens ) );
	}

	/**
	 * Handle Add.
	 *
	 * @param array $rules Rules.
	 * @throws \UnexpectedValueException When the operation fails.
	 */
	public function add( array $rules ): void {
		foreach ( $rules as $rule ) {
			$selector = $rule['selector'] ?? null;
			$media    = $rule['media_query'] ?? '';
			if ( ! is_string( $selector ) || ! preg_match( '~\A[ a-zA-Z0-9_#.,:>+\~*()\[\]="\x27|-]+\z~', $selector ) || '' === trim( $selector ) ||
				! is_string( $media ) || ! preg_match( '/\A[ a-z0-9():.,%\/-]*\z/i', $media ) || ! is_array( $rule['declarations'] ?? null ) ) {
				throw new \UnexpectedValueException( 'Invalid CSS rule.' );
			}
			foreach ( $rule['declarations'] as $property => $value ) {
				if ( ! is_string( $property ) || ! is_scalar( $value ) || ! self::value( $property, (string) $value ) ) {
					throw new \UnexpectedValueException( 'Invalid CSS declaration.' );
				}
				$this->scopes[ self::spacing( $media, true ) ][ self::spacing( $selector, false ) ][ $property ] = trim( (string) $value );
			}
		}
	}

	/**
	 * Handle Stylesheet.
	 */
	public function stylesheet(): string {
		$output = '';
		foreach ( $this->scopes as $media => $rules ) {
			$block = '';
			foreach ( $rules as $selector => $declarations ) {
				$items = array();
				foreach ( $declarations as $property => $value ) {
					$items[] = $property . ':' . $value;
				}
				$block .= $selector . '{' . implode( ';', $items ) . '}';
			}
			$output .= '' === $media ? $block : '@media ' . $media . '{' . $block . '}';
		}
		return $output;
	}

	/**
	 * Describe each merged rule without exposing selectors, media expressions or setting values.
	 */
	public function describe(): array {
		$rules = array();
		foreach ( $this->scopes as $media => $selectors ) {
			foreach ( $selectors as $declarations ) {
				$rules[] = array(
					'responsive' => '' !== $media,
					'properties' => array_map(
						static function ( $name ) {
							return 0 === strpos( $name, '--' ) ? '--*' : $name;
						},
						array_keys( $declarations )
					),
				);
			}
		}
		return $rules;
	}
}
