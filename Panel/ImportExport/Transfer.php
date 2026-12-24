<?php
/**
 * Sheyda Panel Transfer.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\ImportExport;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Utils\Identity;

/** Preview and apply use the same projection. A signed receipt binds consent to the exact outcome. */
final class Transfer {
	const LIMIT = 2097152;
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 */
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}
	/**
	 * Handle Hook.
	 *
	 * @param string $name Name.
	 */
	private function hook( string $name ): string {
		return 'sheyda/panel/' . $this->panel->get_name() . '/transfer/' . $name;
	}
	/**
	 * Handle Metadata.
	 *
	 * @param string $language Language.
	 */
	private function metadata( string $language ): array {
		global $wp_version;
		$a = $this->panel->get_args();
		return array(
			'format'            => 'sheyda-panel-export',
			'format_version'    => 1,
			'exported_at'       => gmdate( 'c' ),
			'panel_name'        => $this->panel->get_name(),
			'panel_version'     => $a['version'],
			'schema_version'    => $a['schema_version'],
			'framework_version' => SHEYDA_PANEL_VERSION,
			'language'          => $language,
			'source_site'       => home_url(),
			'wordpress_version' => $wp_version,
			'php_version'       => PHP_VERSION,
		);
	}
	/**
	 * Handle State.
	 *
	 * @param Scope $scope Scope.
	 * @param array $ctx Ctx.
	 */
	private function state( Scope $scope, array $ctx ) {
		if ( ! $scope->pages() ) {
			return array(
				'exists' => false,
				'values' => array(),
			);
		}
		$store = $this->panel->storage();
		return $store->prepare( $store->raw_snapshot( $ctx['language'] ), $ctx );
	}
	/**
	 * Export and backup are read-only, including when the destination needs a schema upgrade.
	 *
	 * @param array $selection Selection.
	 * @param bool  $defaults Defaults.
	 * @param bool  $backup Backup.
	 * @throws \UnexpectedValueException When the operation fails.
	 */
	public function export( array $selection = array(), bool $defaults = false, bool $backup = false ) {
		try {
			$scope = new Scope( $this->panel, $backup ? array() : $selection );
			$store = $this->panel->storage();
			$ctx   = $store->context();
			$state = $this->state( $scope, $ctx );
			if ( is_wp_error( $state ) ) {
				return $state;
			}
			$projection = new Projection( $this->panel, $scope, $ctx, 'export' );
			$settings   = $projection->project( $state['values'] );
			$doc        = array(
				'metadata' => $this->metadata( $ctx['language'] ),
				'settings' => (object) array_map(
					static function ( $page ) {
						return (object) $page;
					},
					$settings
				),
			);
			if ( $defaults ) {
				$snapshot                       = new Projection( $this->panel, $scope, $ctx, 'defaults' );
				$doc['component_defaults']      = (object) array_map(
					static function ( $page ) {
						return (object) $page;
					},
					$snapshot->project( $state['values'] )
				);
				$projection->report['warnings'] = array_merge( $projection->report['warnings'], $snapshot->report['warnings'] );
			}
			$extensions = apply_filters( $this->hook( 'export' ), array(), $backup ? array( 'scope' => 'panel' ) : $selection, $ctx + array( 'backup' => $backup ) );
			if ( ! is_array( $extensions ) ) {
				throw new \UnexpectedValueException( 'Invalid extension export.' );
			}
			if ( $extensions ) {
				$doc['extensions'] = (object) $extensions;
			}
			$json = wp_json_encode( $doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION );
			if ( false === $json || strlen( $json ) > self::LIMIT ) {
				throw new \UnexpectedValueException( 'Export exceeds the supported file size.' );
			}
			return array(
				'filename' => $this->panel->get_name() . ( $backup ? '-backup-' : '-' ) . $ctx['language'] . '.json',
				'json'     => $json,
				'skipped'  => $projection->report['skipped'],
				'warnings' => array_values( array_unique( $projection->report['warnings'] ) ),
			);
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'export_failed', __( 'Could not export this settings scope. Check the selection, extension and file size.', 'sheyda-panel' ) );
		}
	}
	/**
	 * Handle Decode.
	 *
	 * @param string $json Json.
	 * @param string $filename Filename.
	 */
	private function decode( string $json, string $filename ) {
		if ( strlen( $json ) > self::LIMIT ) {
			return new \WP_Error( 'import_size', __( 'Select a JSON export of at most 2 MiB.', 'sheyda-panel' ) );
		}
		$shape = json_decode( $json, false, 64 );
		if ( ! is_object( $shape->metadata ?? null ) || ! is_object( $shape->settings ?? null ) ) {
			return new \WP_Error( 'import_structure', __( 'Expected a JSON export with metadata and a settings object.', 'sheyda-panel' ) );
		}
		foreach ( array( 'settings', 'component_defaults' ) as $key ) {
			if ( property_exists( $shape, $key ) && ! is_object( $shape->$key ) ) {
				return new \WP_Error( 'import_structure', __( 'Invalid settings or defaults structure.', 'sheyda-panel' ) );
			}
			foreach ( $shape->$key ?? array() as $id => $page ) {
				if ( ! Identity::is_valid( (string) $id ) || '__sheyda_panel_meta' === $id || ! is_object( $page ) ) {
					return new \WP_Error( 'import_structure', __( 'Invalid Page structure or reserved metadata in settings.', 'sheyda-panel' ) );
				}
			}
		}
		if ( property_exists( $shape, 'extensions' ) && ! is_object( $shape->extensions ) ) {
			return new \WP_Error( 'import_structure', __( 'Invalid extension payload.', 'sheyda-panel' ) );
		}
		$doc = json_decode( $json, true, 64, JSON_BIGINT_AS_STRING );
		$m   = $doc['metadata'];
		foreach ( array( 'exported_at', 'panel_name', 'panel_version', 'framework_version', 'language', 'source_site', 'wordpress_version', 'php_version' ) as $key ) {
			if ( ! isset( $m[ $key ] ) || ! is_string( $m[ $key ] ) || strlen( $m[ $key ] ) > 2048 || ( '' === $m[ $key ] && 'panel_version' !== $key ) ) {
				return new \WP_Error( 'import_metadata', __( 'Missing or invalid export metadata.', 'sheyda-panel' ) );
			}
		}
		if ( 'sheyda-panel-export' !== ( $m['format'] ?? '' ) || 1 !== ( $m['format_version'] ?? null ) || ! is_int( $m['schema_version'] ?? null ) || $m['schema_version'] < 0 ||
			! preg_match( '/\A\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)\z/', $m['exported_at'] ) || date_parse( $m['exported_at'] )['error_count'] || date_parse( $m['exported_at'] )['warning_count'] ||
			! preg_match( '~\Ahttps?://~i', $m['source_site'] ) || ! filter_var( $m['source_site'], FILTER_VALIDATE_URL ) ) {
			return new \WP_Error( 'import_format', __( 'Unsupported export format or invalid identity metadata.', 'sheyda-panel' ) );
		}
		if ( $m['panel_name'] !== $this->panel->get_name() ) {
			return new \WP_Error( 'import_panel', __( 'This file belongs to another Panel. Select an export for this Panel.', 'sheyda-panel' ) );
		}
		if ( ! Identity::is_valid( $m['language'] ) || ! preg_match( '/-' . preg_quote( $m['language'], '/' ) . '\.json\z/', $filename ) ) {
			return new \WP_Error( 'import_language', __( 'The filename locale must match the language in the export.', 'sheyda-panel' ) );
		}
		return $doc;
	}
	/**
	 * Project an import onto the current Automatic definitions and issue a confirmation receipt.
	 *
	 * @param string $json Export document supplied by the caller.
	 * @param string $filename Original JSON filename including its locale.
	 * @param array  $options Selected scopes, default handling and optional URL-conversion settings.
	 * @return array|\WP_Error Applied/skipped paths, warnings, conversions and receipt, or a fatal validation error. The settings Option remains untouched.
	 */
	public function preview( string $json, string $filename, array $options = array() ) {
		return $this->run( $json, $filename, $options, null );
	}
	/**
	 * Recheck a confirmed import against the current site, language, settings and selection.
	 *
	 * @param string $json Original export document used for preview.
	 * @param string $filename Original filename used for preview.
	 * @param array  $options Confirmed transfer options including any URL conversion consent.
	 * @param string $receipt Receipt for this preview and user.
	 * @return array|\WP_Error Application report or rejection. Successful Automatic changes commit through the Panel writer.
	 */
	public function apply( string $json, string $filename, array $options, string $receipt ) {
		if ( ! $this->panel->automatic_pages() ) {
			return $this->run( $json, $filename, $options, $receipt );
		}
		return $this->panel->storage()->locked(
			function () use ( $json, $filename, $options, $receipt ) {
				return $this->run( $json, $filename, $options, $receipt );
			}
		);
	}
	/**
	 * Handle Run.
	 *
	 * @param string      $json Json.
	 * @param string      $filename Filename.
	 * @param array       $options Options.
	 * @param string|null $receipt Receipt.
	 */
	private function run( string $json, string $filename, array $options, ?string $receipt ) {
		try {
			$doc = $this->decode( $json, $filename );
			if ( is_wp_error( $doc ) ) {
				return $doc;
			}
			$store                  = $this->panel->storage();
			$ctx                    = $store->context();
			$m                      = $doc['metadata'];
			$ctx['source_metadata'] = $m;
			$ctx['locale']          = $ctx['language'];
			if ( ( isset( $options['target_language'] ) || $ctx['language'] !== $m['language'] ) && ( $options['target_language'] ?? null ) !== $ctx['language'] ) {
				return new \WP_Error( 'choose_language', __( 'Explicitly select the current editing language to import a different locale.', 'sheyda-panel' ) );
			}
			$scope = new Scope( $this->panel, $options['selection'] ?? array() );
			$state = $this->state( $scope, $ctx );
			if ( is_wp_error( $state ) ) {
				return $state;
			}
			$payload = $doc['settings'];
			if ( true === ( $options['defaults'] ?? false ) ) {
				// Defaults are selected in place of saved values for the corresponding Component.
				$payload = $this->overlay_defaults( $payload, $doc['component_defaults'] ?? array() );
			}
			// Custom payloads have a separate extension boundary and never enter migration callbacks.
			$custom  = array_diff_key( $this->panel->get_pages(), $this->panel->automatic_pages() );
			$payload = array_diff_key( $payload, $custom );
			$payload = $scope->pages() ? $this->panel->migrations()->transform( $payload, $m['schema_version'], $ctx, true ) : array();
			if ( is_wp_error( $payload ) ) {
				return $payload;
			}
			$converter        = true === ( $options['convert'] ?? false ) ? new UrlConverter( $options['from'] ?? '', $options['to'] ?? '' ) : null;
			$projection       = new Projection( $this->panel, $scope, $ctx, 'import', $converter );
			$next             = $projection->project( $payload, $state['values'] );
			$report           = $projection->report;
			$report['source'] = $m;
			$report['target'] = array(
				'language'          => $ctx['language'],
				'schema_version'    => $this->panel->get_args()['schema_version'],
				'panel_version'     => $this->panel->get_args()['version'],
				'framework_version' => SHEYDA_PANEL_VERSION,
			);
			if ( version_compare( $m['framework_version'], SHEYDA_PANEL_VERSION, '>' ) ) {
				$report['warnings'][] = __( 'The export uses a newer framework. Only compatible settings can be imported.', 'sheyda-panel' );
			}
			$accepted   = ! empty( $report['applied'] );
			$extensions = array();
			foreach ( $doc['extensions'] ?? array() as $id => $data ) {
				$hook = $this->hook( 'extension/' . $id );
				if ( ! Identity::is_valid( (string) $id ) || ! has_filter( $hook . '/prepare' ) || ! has_action( $hook . '/apply' ) ) {
					$report['skipped'][] = array(
						'path'   => array( 'extensions', $id ),
						'reason' => __( 'Client extension unavailable.', 'sheyda-panel' ),
					);
					continue;
				}
				$plan = apply_filters( $hook . '/prepare', $data, $options['selection'] ?? array(), $ctx );
				if ( is_wp_error( $plan ) ) {
					return new \WP_Error( 'extension_failed', __( 'A Client extension rejected the import.', 'sheyda-panel' ) );
				}
				$extensions[ $id ]   = $plan;
				$report['applied'][] = array(
					'path'         => array( 'extensions', $id ),
					'client_owned' => true,
				);
			}
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Deterministic HMAC input; never unserialized.
			$signature = hash_hmac( 'sha256', serialize( array( $json, $filename, $options, $state, $next, $extensions, $ctx['site_id'], $ctx['user_id'], $ctx['language'] ) ), wp_salt( 'nonce' ) );
			if ( null === $receipt ) {
				$report['receipt'] = $signature;
				return $report;
			}
			if ( ! hash_equals( $signature, $receipt ) ) {
				return new \WP_Error( 'preview_changed', __( 'The preview or destination settings changed. Preview the import again.', 'sheyda-panel' ) );
			}
			if ( $accepted && ( $next !== $state['values'] || ! $state['exists'] || isset( $state['original'] ) ) ) {
				$ok = $store->write( $state, $next, $ctx, $scope->pages() );
				if ( is_wp_error( $ok ) ) {
					return $ok;
				}
			}
			foreach ( $extensions as $id => $plan ) {
				try {
					do_action( $this->hook( 'extension/' . $id . '/apply' ), $plan, $ctx );
				} catch ( \Throwable $error ) {
					/* translators: %s: Client extension ID. */
					$report['warnings'][] = sprintf( __( 'Client extension %s could not complete its independent import.', 'sheyda-panel' ), $id );
				}
			}
			return $report;
		} catch ( \InvalidArgumentException $error ) {
			return new \WP_Error( 'invalid_import_options', __( 'Check the selected Automatic scope and URL conversion settings.', 'sheyda-panel' ) );
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'import_failed', __( 'Import failed during preparation. Check the file structure and registered adapters.', 'sheyda-panel' ) );
		}
	}
	/**
	 * Handle Overlay defaults.
	 *
	 * @param array $settings Settings.
	 * @param array $defaults Defaults.
	 */
	private function overlay_defaults( array $settings, array $defaults ): array {
		foreach ( $defaults as $id => $values ) {
			$page = $this->panel->get_page( (string) $id );
			if ( $page && 'automatic' === $page->get_type() ) {
				$settings[ $id ] = $this->overlay_fields( $settings[ $id ] ?? array(), $values, $page->get_component_definitions() );
			}
		}
		return $settings;
	}
	/**
	 * Handle Overlay fields.
	 *
	 * @param array $saved Saved.
	 * @param array $defaults Defaults.
	 * @param array $defs Defs.
	 */
	private function overlay_fields( array $saved, array $defaults, array $defs ): array {
		foreach ( $defs as $field ) {
			$id = $field['id'];
			if ( ! is_array( $defaults[ $id ] ?? null ) || ! is_array( $saved[ $id ] ?? null ) ) {
				continue;
			}
			if ( 'repeater' === $field['type'] ) {
				foreach ( $defaults[ $id ] as $uuid => $row ) {
					if ( is_array( $row ) && is_array( $saved[ $id ][ $uuid ] ?? null ) ) {
						$defaults[ $id ][ $uuid ] = $this->overlay_fields( $saved[ $id ][ $uuid ], $row, $field['fields'] );
					}
				}
			} elseif ( 'tab' === $field['type'] ) {
				$children = array();
				foreach ( $field['tabs'] as $tab ) {
					$children = array_merge( $children, $tab['fields'] ?? array() );
				}
				$defaults[ $id ] = $this->overlay_fields( $saved[ $id ], $defaults[ $id ], $children );
			}
		}
		return array_replace( $saved, $defaults );
	}
}
