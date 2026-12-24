<?php
/**
 * Sheyda Panel Migration Manager.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Migration;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Update\Update;

/** Pure settings transformation. The Option owner commits only a complete result. */
final class MigrationManager {
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Stores the Update value.
	 *
	 * @var mixed
	 */
	private $update;

	/**
	 * Construct the instance.
	 *
	 * @param Panel  $panel Panel.
	 * @param Update $update Update.
	 */
	public function __construct( Panel $panel, Update $update ) {
		$this->panel  = $panel;
		$this->update = $update;
	}

	/**
	 * Handle Transform.
	 *
	 * @param array $values Values.
	 * @param int   $source Source.
	 * @param array $context Context.
	 * @param bool  $import Import.
	 */
	public function transform( array $values, int $source, array $context, bool $import = false ) {
		$target = $this->panel->get_args()['schema_version'];
		// Bound work for corrupt metadata and untrusted import versions.
		if ( $source < 0 || $target - $source > 10000 ) {
			return new \WP_Error( 'invalid_schema', __( 'Invalid settings schema range.', 'sheyda-panel' ) );
		}
		for ( $from = $source; $from !== $target; $from = $to ) {
			$to     = $from > $target ? $target : $from + 1;
			$result = null;
			try {
				$callback = $this->update->transition( $from, $to );
				// A transfer is a projection onto registered fields, even for a newer source.
				if ( null === $callback && $import ) {
					continue;
				}
				if ( ! $callback ) {
					/* translators: 1: source schema version, 2: destination schema version. */
					$message = $from > $to ? __( 'Stored schema %1$d is newer than schema %2$d. Install an explicit reverse migration.', 'sheyda-panel' ) : __( 'Install the missing settings migration from schema %1$d to %2$d.', 'sheyda-panel' );
					return new \WP_Error( 'missing_migration', sprintf( $message, $from, $to ) );
				}
				$result = $callback(
					$values,
					array(
						'source_schema_version' => $from,
						'target_schema_version' => $to,
					) + $context
				);
			} catch ( \Throwable $error ) {
				// Callback messages can contain credentials or private file paths.
				$result = null;
			}
			if ( is_array( $result ) && count( array_filter( $result, 'is_array' ) ) === count( $result ) ) {
				$values = $result;
				continue;
			}
			/* translators: 1: source schema version, 2: destination schema version. */
			return new \WP_Error( 'migration_failed', sprintf( __( 'Settings migration from schema %1$d to %2$d failed. Check the registered transition and retry.', 'sheyda-panel' ), $from, $to ) );
		}
		return $values;
	}
}
