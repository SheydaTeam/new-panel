<?php
namespace Sheyda\Panel\Panel\Assets;

class AssetManager {

	private $assets = array();
	private $source_handles = array();
	private $conflicts = array();

	public function add( array $asset ) {
		foreach ( array( 'handle', 'source', 'type' ) as $key ) {
			if ( ! isset( $asset[ $key ] ) ) {
				return new \WP_Error( 'invalid_asset', 'Asset requires handle, source, and type.' );
			}
		}
		$handle = $asset['handle'];
		$source = $asset['source'];
		$version = isset( $asset['version'] ) ? $asset['version'] : null;
		if ( isset( $this->assets[ $handle ] ) ) {
			$existing = $this->assets[ $handle ];
			if ( $existing['source'] !== $source ) {
				$this->conflicts[] = array( 'handle' => $handle, 'sources' => array( $existing['source'], $source ) );
				return new \WP_Error( 'asset_handle_conflict', 'A handle is registered to different sources.' );
			}
			if ( null !== $version && null !== $existing['version'] && version_compare( $version, $existing['version'], '>' ) ) {
				$this->assets[ $handle ]['version'] = $version;
			}
			return true;
		}
		if ( isset( $this->source_handles[ $source ] ) && $this->source_handles[ $source ] !== $handle ) {
			$this->assets[ $handle ] = array_merge( $asset, array( 'alias_of' => $this->source_handles[ $source ] ) );
			return true;
		}
		$this->source_handles[ $source ] = $handle;
		$this->assets[ $handle ] = array_merge(
			array( 'dependencies' => array(), 'in_footer' => true, 'version' => null ),
			$asset
		);
		return true;
	}

	public function get_assets() {
		return $this->assets;
	}

	public function get_conflicts() {
		return $this->conflicts;
	}

	public function enqueue() {
		foreach ( $this->assets as $handle => $asset ) {
			if ( isset( $asset['alias_of'] ) ) {
				continue;
			}
			if ( 'script' === $asset['type'] ) {
				wp_enqueue_script( $handle, $asset['source'], $asset['dependencies'], $asset['version'], $asset['in_footer'] );
			} elseif ( 'style' === $asset['type'] ) {
				wp_enqueue_style( $handle, $asset['source'], $asset['dependencies'], $asset['version'] );
			}
		}
	}
}
