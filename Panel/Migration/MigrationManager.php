<?php
namespace Sheyda\Panel\Panel\Migration;

use Sheyda\Panel\Panel\Update\UpdateManager;
use Sheyda\Panel\Panel\Storage\AutomaticOptionStorage;

class MigrationManager {

	private $update_manager;
	private $storage;
	private $notices = array();

	public function __construct( UpdateManager $update_manager, AutomaticOptionStorage $storage ) {
		$this->update_manager = $update_manager;
		$this->storage = $storage;
	}

	public function migrate( array $settings, $from_version, $target_version, array $context = array() ) {
		$from_version = (int) $from_version;
		$target_version = (int) $target_version;
		if ( $from_version === $target_version ) {
			return $settings;
		}
		if ( $target_version > $from_version ) {
			for ( $version = $from_version + 1; $version <= $target_version; $version++ ) {
				$available = $this->update_manager->get_migrations( $version - 1, $version );
				if ( empty( $available ) ) {
					$this->notices[] = 'Missing migration for schema version ' . $version . '.';
					return new \WP_Error( 'missing_migration', 'Missing required settings migration.', array( 'target_version' => $version ) );
				}
			}
		}
		$migrations = $this->update_manager->get_migrations( $from_version, $target_version );
		if ( empty( $migrations ) ) {
			$this->notices[] = 'No explicit migration transition is registered for schema downgrade.';
			return new \WP_Error( 'missing_migration_transition', 'No explicit migration transition is available.', array( 'from' => $from_version, 'target' => $target_version ) );
		}
		$copy = $settings;
		foreach ( $migrations as $migration ) {
			$callback_context = array_merge(
				$context,
				array(
					'from_schema_version' => $from_version,
					'target_schema_version' => $migration['target'],
				)
			);
			$result = call_user_func( $migration['callback'], $copy, $callback_context );
			if ( is_wp_error( $result ) ) {
				$this->notices[] = $result->get_error_message();
				return $result;
			}
			if ( ! is_array( $result ) ) {
				$this->notices[] = 'Migration did not return a settings array.';
				return new \WP_Error( 'invalid_migration_result', 'Migration did not return a settings array.' );
			}
			$copy = $result;
		}
		if ( ! isset( $copy['__sheyda_panel_meta'] ) || ! is_array( $copy['__sheyda_panel_meta'] ) ) {
			$copy['__sheyda_panel_meta'] = array();
		}
		$copy['__sheyda_panel_meta']['schema_version'] = $target_version;
		return $copy;
	}

	public function persist_migration( array $settings, $language = '' ) {
		return $this->storage->write( $settings, $language );
	}

	public function get_notices() {
		return $this->notices;
	}
}
