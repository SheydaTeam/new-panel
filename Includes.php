<?php
/**
 * Legacy explicit loader.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel;

/** Load the legacy framework entry points on explicit Client request. */
class Includes {
	/**
	 * Load the original helper and AJAX classes for existing clients. Safe to repeat.
	 */
	public static function main(): void {
		require_once __DIR__ . '/Utils.php';
		require_once __DIR__ . '/Utils/Users.php';
		require_once __DIR__ . '/AJAX.php';
	}
}
