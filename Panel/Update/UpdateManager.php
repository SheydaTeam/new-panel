<?php
namespace Sheyda\Panel\Panel\Update;

class UpdateManager {

	private $migrations = array();
	private $diagnostics = array();

	public function add_migration( $target_version, $callback ) {
		$target_version = (int) $target_version;
		if ( $target_version < 1 || ! is_callable( $callback ) ) {
			$this->diagnostics[] = 'Invalid migration registration.';
			return false;
		}
		$this->migrations[ $target_version ][] = $callback;
		ksort( $this->migrations );
		return true;
	}

	public function get_migrations( $from_version, $to_version ) {
		$migrations = array();
		$from_version = (int) $from_version;
		$to_version = (int) $to_version;
		if ( $to_version < $from_version ) {
			foreach ( $this->migrations as $target_version => $callbacks ) {
				if ( $target_version <= $from_version && $target_version > $to_version ) {
					foreach ( $callbacks as $callback ) {
						$migrations[] = array( 'target' => $target_version, 'callback' => $callback );
					}
				}
			}
			$migrations = array_reverse( $migrations );
			return $migrations;
		}
		foreach ( $this->migrations as $target_version => $callbacks ) {
			if ( $target_version > $from_version && $target_version <= $to_version ) {
				foreach ( $callbacks as $callback ) {
					$migrations[] = array( 'target' => $target_version, 'callback' => $callback );
				}
			}
		}
		return $migrations;
	}

	public function get_diagnostics() {
		return $this->diagnostics;
	}
}
