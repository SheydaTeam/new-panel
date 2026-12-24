<?php
/**
 * Sheyda Panel Asset Manager.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Assets;

/** One request-wide catalog. Collection is separate from WordPress queue mutation. */
final class AssetManager {
	/**
	 * Stores the Records value.
	 *
	 * @var array
	 */
	private $records = array();
	/**
	 * Stores the Sources value.
	 *
	 * @var array
	 */
	private $sources = array();
	/**
	 * Stores the Aliases value.
	 *
	 * @var array
	 */
	private $aliases = array();
	/**
	 * Stores the Errors value.
	 *
	 * @var array
	 */
	private $errors = array();
	/**
	 * Stores the Scheduled value.
	 *
	 * @var bool
	 */
	private $scheduled = false;

	/**
	 * Handle Fail.
	 *
	 * @param string $reason Reason.
	 * @param string $handle Handle.
	 */
	private function fail( string $reason, string $handle ) {
		/* translators: %1$s: asset handle; %2$s: diagnostic code. */
		$error          = new \WP_Error( $reason, sprintf( __( 'Component asset %1$s: %2$s.', 'sheyda-panel' ), $handle, $reason ), array( 'handle' => $handle ) );
		$this->errors[] = $error;
		return $error;
	}

	/**
	 * Handle Local.
	 *
	 * @param string $source Source.
	 */
	private function local( string $source ): ?array {
		$base = trailingslashit( plugin_dir_url( SHEYDA_PANEL_FILE ) );
		$root = dirname( SHEYDA_PANEL_FILE );
		if ( 0 === strpos( $source, $base ) ) {
			$source = substr( $source, strlen( $base ) );
		} elseif ( 0 === strpos( $source, trailingslashit( content_url() ) ) ) {
			$base   = trailingslashit( content_url() );
			$root   = WP_CONTENT_DIR;
			$source = substr( $source, strlen( $base ) );
		}
		if ( ! preg_match( '~\A(?:[A-Za-z0-9_@.-]+/)*[A-Za-z0-9_.-]+\.(?:css|js)\z~i', $source ) || in_array( '..', explode( '/', $source ), true ) ) {
			return null;
		}
		$file = realpath( $root . '/' . $source );
		return $file && is_file( $file ) && 0 === strpos( $file, realpath( $root ) . DIRECTORY_SEPARATOR ) ? array( $file, $base . $source ) : null;
	}

	/**
	 * Merge local asset declarations into the request catalog and schedule footer processing.
	 *
	 * @param array $records Asset records with a handle, source, type, version and dependency handles.
	 * @return bool|\WP_Error True on success, or a diagnostic for an invalid declaration or source/version conflict.
	 */
	public function collect( array $records ) {
		foreach ( $records as $a ) {
			$handle = $a['handle'] ?? '';
			$type   = $a['type'] ?? '';
			if ( ! is_string( $handle ) || ! preg_match( '/\A[a-zA-Z0-9_-]+\z/', $handle ) || ! in_array( $type, array( 'script', 'style' ), true ) || ! array_key_exists( 'source', $a ) || ! is_string( $a['version'] ?? null ) || ! is_array( $a['dependencies'] ?? null ) ) {
				return $this->fail( 'invalid_asset', is_string( $handle ) ? $handle : '' );
			}
			foreach ( $a['dependencies'] as $dep ) {
				if ( ! is_string( $dep ) || ! preg_match( '/\A[a-zA-Z0-9_-]+\z/', $dep ) ) {
					return $this->fail( 'invalid_dependency', $handle );
				}
			}
			$core  = null === $a['source'];
			$local = $core ? array( $handle, null ) : ( is_string( $a['source'] ) ? $this->local( $a['source'] ) : null );
			if ( null === $local || ( ! $core && ! preg_match( 'script' === $type ? '/\.js\z/i' : '/\.css\z/i', $local[0] ) ) ) {
				return $this->fail( 'nonlocal_asset', $handle );
			}
			$key    = $type . ':' . $local[0];
			$owner  = $this->sources[ $key ] ?? $handle;
			$target = $this->aliases[ $handle ] ?? $handle;
			if ( isset( $this->records[ $target ] ) && $key !== $this->records[ $target ]['key'] ) {
				return $this->fail( 'asset_handle_conflict', $handle );
			}
			$this->sources[ $key ]    = $owner;
			$this->aliases[ $handle ] = $owner;
			$a['key']                 = $key;
			$a['source']              = $local[1];
			if ( isset( $this->records[ $owner ] ) ) {
				$existing = &$this->records[ $owner ];
				if ( version_compare( $a['version'], $existing['version'], '>' ) ) {
					$queue = 'style' === $type ? wp_styles() : wp_scripts();
					if ( in_array( $owner, $queue->done, true ) ) {
						return $this->fail( 'asset_already_printed', $owner );
					}
					$existing['version'] = $a['version'];
				}
				$existing['dependencies'] = array_values( array_unique( array_merge( $existing['dependencies'], $a['dependencies'] ) ) );
				unset( $existing );
			} else {
				$this->records[ $owner ] = $a;
			}
		}
		if ( $records && ! $this->scheduled ) {
			$this->scheduled = true;
			add_action( 'admin_footer', array( $this, 'flush' ), 0 );
			add_action( 'wp_footer', array( $this, 'flush' ), 1 );
		}
		return true;
	}

	/**
	 * Inspect the deduplicated request catalog before rendering debug or consumer output.
	 *
	 * @return array Asset records keyed by the selected WordPress handle.
	 */
	public function records(): array {
		return $this->records;
	}
	/**
	 * Retrieve previously detected asset configuration errors in discovery order.
	 *
	 * @return array List of WP_Error objects scoped to this request.
	 */
	public function diagnostics(): array {
		return $this->errors;
	}

	/**
	 * Verify the actual registered source and dependencies, including core alias handles.
	 *
	 * @param mixed  $queue Queue.
	 * @param string $handle Handle.
	 * @param array  $stack Stack.
	 */
	private function registered_local( $queue, string $handle, array $stack = array() ): bool {
		if ( isset( $stack[ $handle ] ) || ! isset( $queue->registered[ $handle ] ) ) {
			return false;
		}
		$stack[ $handle ] = true;
		$record           = $queue->registered[ $handle ];
		if ( $record->src ) {
			$path     = $record->src;
			$core_url = trailingslashit( includes_url() );
			if ( 0 === strpos( $path, $core_url ) ) {
				$path = '/' . WPINC . '/' . substr( $path, strlen( $core_url ) );
			}
			$core_file = null;
			if ( 0 === strpos( $path, '/' . WPINC . '/' ) || 0 === strpos( $path, '/wp-admin/' ) ) {
				$core_file = ! in_array( '..', explode( '/', $path ), true ) && is_file( ABSPATH . ltrim( $path, '/' ) );
			}
			if ( ! $core_file && ! $this->local( $path ) ) {
				return false;
			}
		}
		foreach ( $record->deps as $dependency ) {
			if ( ! $this->registered_local( $queue, $dependency, $stack ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Validate dependency order and local origins, then enqueue through the matching WordPress queue.
	 *
	 * @return bool|\WP_Error True on success, or a conflict, dependency or printed-version diagnostic.
	 */
	public function enqueue() {
		$visiting = array();
		$ordered  = array();
		$visit    = function ( $handle ) use ( &$visit, &$visiting, &$ordered ) {
			if ( isset( $visiting[ $handle ] ) ) {
				return $this->fail( 'asset_dependency_cycle', $handle );
			}
			if ( isset( $ordered[ $handle ] ) ) {
				return true;
			}
			$a                   = $this->records[ $handle ];
			$q                   = 'style' === $a['type'] ? wp_styles() : wp_scripts();
			$visiting[ $handle ] = true;
			$deps                = array();
			$dependencies        = $a['dependencies'];
			if ( null !== $a['source'] && isset( $q->registered[ $handle ] ) ) {
				$registered = $q->registered[ $handle ];
				if ( $registered->src !== $a['source'] ) {
					return $this->fail( 'asset_handle_conflict', $handle );
				}
				// The existing WordPress registration may bring additional dependencies.
				$dependencies = array_unique( array_merge( $registered->deps, $dependencies ) );
			}
			foreach ( $dependencies as $name ) {
				$dep = $this->aliases[ $name ] ?? $name;
				if ( isset( $this->records[ $dep ] ) ) {
					if ( $this->records[ $dep ]['type'] !== $a['type'] ) {
						return $this->fail( 'asset_dependency_type', $dep );
					}
					$valid = $visit( $dep );
					if ( true !== $valid ) {
						return $valid;
					}
				} elseif ( ! $this->registered_local( $q, $dep ) ) {
					return $this->fail( 'unknown_asset_dependency', $name );
				}
				$deps[] = $dep;
			}
			unset( $visiting[ $handle ] );
			$ordered[ $handle ] = $deps;
			return true;
		};
		foreach ( array_keys( $this->records ) as $handle ) {
			$valid = $visit( $handle );
			if ( true !== $valid ) {
				return $valid;
			}
		}
		foreach ( $ordered as $handle => $deps ) {
			$a = $this->records[ $handle ];
			$q = 'style' === $a['type'] ? wp_styles() : wp_scripts();
			if ( null === $a['source'] ) {
				if ( 'media-editor' === $handle ) {
					wp_enqueue_media();
				}
				if ( 'editor' === $handle ) {
					wp_enqueue_editor();
				}
				if ( ! $this->registered_local( $q, $handle ) ) {
					return $this->fail( 'unknown_core_asset', $handle );
				}
			} elseif ( isset( $q->registered[ $handle ] ) ) {
				$registered = $q->registered[ $handle ];
				if ( in_array( $handle, $q->done, true ) && version_compare( $a['version'], (string) $registered->ver, '>' ) ) {
					return $this->fail( 'asset_already_printed', $handle );
				}
				if ( ! in_array( $handle, $q->done, true ) ) {
					if ( version_compare( $a['version'], (string) $registered->ver, '>' ) ) {
						$registered->ver = $a['version'];
					}
					$registered->deps = array_values( array_unique( $deps ) );
				}
			} elseif ( 'style' === $a['type'] ) {
				wp_register_style( $handle, $a['source'], $deps, $a['version'] );
			} else {
				wp_register_script( $handle, $a['source'], $deps, $a['version'], true );
			}
			$q->enqueue( $handle );
		}
		return true;
	}

	/**
	 * Enqueue the collected resources and print late styles in the current footer.
	 *
	 * @return void
	 */
	public function flush(): void {
		$result = $this->enqueue();
		if ( is_wp_error( $result ) ) {
			if ( is_admin() && current_user_can( 'manage_options' ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
			}
			return;
		}
		$styles = array_keys(
			array_filter(
				$this->records,
				static function ( $a ) {
					return 'style' === $a['type'];
				}
			)
		);
		if ( $styles ) {
			wp_print_styles( $styles );
		}
	}
}
