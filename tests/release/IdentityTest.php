<?php
/**
 * Unit checks for the identifiers shared by registration, storage, and Conditions.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Release;

use PHPUnit\Framework\TestCase;
use Sheyda\Panel\Utils\Identity;

/** Keep logical tokens distinct from path syntax and PHP scalar coercions. */
final class IdentityTest extends TestCase {
	/**
	 * IDs must retain their case and may include digits, underscores and hyphens.
	 */
	public function test_valid_tokens(): void {
		foreach ( array( '0', 'My_Field-2', 'row' ) as $token ) {
			self::assertTrue( Identity::is_valid( $token ) );
		}
	}

	/**
	 * A missing or structured path cannot double as a single logical ID.
	 */
	public function test_non_tokens(): void {
		foreach ( array( '', 0, null, false, array(), 'a.b', 'a[b]', '@current', 'a/b', "a\n" ) as $input ) {
			self::assertFalse( Identity::is_valid( $input ) );
		}
	}
}
