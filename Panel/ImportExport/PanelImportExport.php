<?php
namespace Sheyda\Panel\Panel\ImportExport;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Storage\AutomaticOptionStorage;

class PanelImportExport {

	private $panel;
	private $format_version = 1;

	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}

	public function export_data( $scope = 'panel', $language = '' ) {
		$args = $this->panel->get_args();
		$storage = new AutomaticOptionStorage( isset( $args['options_name'] ) ? $args['options_name'] : '' );
		$settings = $storage->read( $language );
		$metadata = array(
			'format' => 'sheyda-panel-export',
			'format_version' => $this->format_version,
			'exported_at' => gmdate( 'c' ),
			'panel_name' => $this->panel->get_name(),
			'panel_version' => isset( $args['version'] ) ? $args['version'] : '',
			'schema_version' => isset( $args['schema_version'] ) ? (int) $args['schema_version'] : 1,
			'framework_version' => defined( 'SHEYDA_VERSION' ) ? SHEYDA_VERSION : '1.0.0',
			'language' => $language,
			'source_site' => function_exists( 'home_url' ) ? home_url( '/' ) : '',
			'wordpress_version' => function_exists( 'get_bloginfo' ) ? get_bloginfo( 'version' ) : '',
			'php_version' => phpversion(),
		);
		if ( 'panel' !== $scope ) {
			$scope_settings = array();
			$scope_id = is_array( $scope ) && isset( $scope['page_id'] ) ? $scope['page_id'] : ( is_string( $scope ) ? $scope : '' );
			if ( '' !== $scope_id && isset( $settings[ $scope_id ] ) ) {
				$scope_settings[ $scope_id ] = $settings[ $scope_id ];
			}
			$settings = $scope_settings;
		}
		return array(
			'metadata' => $metadata,
			'settings' => $settings,
		);
	}

	public function export_json( $scope = 'panel', $language = '' ) {
		return json_encode( $this->export_data( $scope, $language ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	public function validate_import( $payload ) {
		if ( ! is_array( $payload ) ) {
			return new \WP_Error( 'invalid_import_json', 'Import payload must be a JSON object.' );
		}
		if ( ! isset( $payload['metadata'], $payload['settings'] ) ) {
			return new \WP_Error( 'invalid_import_structure', 'Import metadata and settings are required.' );
		}
		$metadata = $payload['metadata'];
		if ( ! is_array( $metadata ) || ! isset( $metadata['format'], $metadata['format_version'] ) ) {
			return new \WP_Error( 'invalid_import_metadata', 'Import metadata is invalid.' );
		}
		if ( 'sheyda-panel-export' !== $metadata['format'] ) {
			return new \WP_Error( 'invalid_import_format', 'The import format is not supported.' );
		}
		if ( (int) $metadata['format_version'] !== $this->format_version ) {
			return new \WP_Error( 'unsupported_import_format_version', 'The import format version is incompatible.' );
		}
		if ( isset( $metadata['panel_name'] ) && $metadata['panel_name'] !== $this->panel->get_name() ) {
			return new \WP_Error( 'panel_identity_mismatch', 'The import belongs to a different Panel.' );
		}
		if ( ! is_array( $payload['settings'] ) ) {
			return new \WP_Error( 'invalid_import_settings', 'Import settings must be an object.' );
		}
		return true;
	}

	public function preview( $payload, $target_language = '', $url_conversion = null ) {
		$valid = $this->validate_import( $payload );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		$settings = $payload['settings'];
		$applied = array();
		$skipped = array();
		$warnings = array();
		foreach ( $settings as $page_id => $page_values ) {
			$page = $this->panel->get_page( $page_id );
			if ( null === $page || 'automatic' !== $page->get_type() ) {
				$skipped[] = array(
					'path' => $page_id,
					'reason' => null === $page ? 'missing_page' : 'custom_page_excluded',
				);
				continue;
			}
			if ( ! is_array( $page_values ) ) {
				$skipped[] = array( 'path' => $page_id, 'reason' => 'invalid_page_values' );
				continue;
			}
			$supported_values = array();
			foreach ( $page_values as $component_id => $value ) {
				if ( '_page_parts' === $component_id ) {
					$supported_values[ $component_id ] = $value;
					continue;
				}
				if ( null === $page->get_component_definition( $component_id ) ) {
					$skipped[] = array(
						'path' => $page_id . '.' . $component_id,
						'reason' => 'missing_component',
					);
					continue;
				}
				$supported_values[ $component_id ] = $value;
			}
			if ( is_array( $url_conversion ) && isset( $url_conversion['enabled'], $url_conversion['from'], $url_conversion['to'] ) && true === $url_conversion['enabled'] ) {
				$supported_values = $this->convert_urls( $supported_values, $url_conversion['from'], $url_conversion['to'] );
			}
			$applied[ $page_id ] = $supported_values;
		}
		if ( isset( $payload['metadata']['language'] ) && '' !== $target_language && $payload['metadata']['language'] !== $target_language ) {
			$warnings[] = array( 'reason' => 'target_language_changed', 'source' => $payload['metadata']['language'], 'target' => $target_language );
		}
		return array(
			'applied' => $applied,
			'skipped' => $skipped,
			'warnings' => $warnings,
		);
	}

	public function apply( $payload, $target_language = '', $url_conversion = null ) {
		$preview = $this->preview( $payload, $target_language, $url_conversion );
		if ( is_wp_error( $preview ) ) {
			return $preview;
		}
		$args = $this->panel->get_args();
		$storage = new AutomaticOptionStorage( isset( $args['options_name'] ) ? $args['options_name'] : '' );
		$backup = $storage->read( $target_language );
		$result = $storage->write( $preview['applied'], $target_language );
		if ( false === $result ) {
			return new \WP_Error( 'import_write_failed', 'The import could not be written atomically.' );
		}
		return array(
			'applied' => $preview['applied'],
			'skipped' => $preview['skipped'],
			'warnings' => $preview['warnings'],
			'backup' => $backup,
		);
	}

	public function preview_url_conversion( array $settings, $from, $to ) {
		return $this->convert_urls( $settings, $from, $to );
	}

	private function convert_urls( $value, $from, $to ) {
		if ( '' === (string) $from || '' === (string) $to || ! is_array( $value ) ) {
			return $value;
		}
		array_walk_recursive(
			$value,
			function ( &$item ) use ( $from, $to ) {
				if ( is_string( $item ) && filter_var( $item, FILTER_VALIDATE_URL ) ) {
					$item = str_replace( $from, $to, $item );
				}
			}
		);
		return $value;
	}
}
