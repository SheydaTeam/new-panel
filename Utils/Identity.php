<?php
/**
 * Rules for stable framework identity tokens (TDD §6.5).
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Utils;

/** Rules for stable framework identity tokens (TDD §6.5). */
final class Identity {
	/**
	 * Check the original token without changing its case or characters.
	 *
	 * @param mixed $value Proposed identifier.
	 * @return bool Whether it is a non-empty ASCII path token.
	 */
	public static function is_valid( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/\A[A-Za-z0-9_-]+\z/', $value );
	}
}
