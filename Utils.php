<?php
/**
 * WordPress-specific Whitebox configuration for Sheyda Clients.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel;

use MJ\Whitebox\Utils as WhiteboxUtils;

/** Supply the runtime debug flag and asset version to inherited helpers. */
class Utils extends WhiteboxUtils {
	/**
	 * Stores the Dev mode value.
	 *
	 * @var bool Overrides the named property read by Whitebox.
	 */
	protected static bool $DEV_MODE = SHEYDA_DEV; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.PropertyNotSnakeCase -- Inherited Whitebox API.
	/**
	 * Stores the Version value.
	 *
	 * @var string Framework resource version.
	 */
	protected static string $version = SHEYDA_VERSION;
}
