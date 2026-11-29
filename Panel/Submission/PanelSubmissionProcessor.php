<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Panel\Submission;

use Sheyda\Panel\Core\Hooks;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Storage\OptionStorage;
use Sheyda\Panel\Utils\Identity;

/** Coordinates already authenticated submissions. Custom callbacks receive metadata only. */
final class PanelSubmissionProcessor {
	private $panel;
	private $storage;
	public function __construct( Panel $panel, OptionStorage $storage ) {
		$this->panel   = $panel;
		$this->storage = $storage;
	}
	private function result( $page, string $status, $error = null ): array {
		$errors = array();
		if ( is_wp_error( $error ) ) {
			foreach ( $error->get_error_codes() as $code ) {
				$records = $error->get_all_error_data( $code );
				foreach ( $error->get_error_messages( $code ) as $i => $message ) {
					$data    = is_array( $records[ $i ] ?? null ) ? $records[ $i ] : array();
					$details = array(
						'page_id' => $page->get_id(),
						'code'    => sanitize_key( $code ),
						'message' => wp_strip_all_tags( $message ),
					);
					if ( preg_match( '~(?:Stack trace:|SQLSTATE\[|Fatal error:|(?:^|[\s(])/(?:[\w.-]+/)+|[A-Z]:[\\\\/])~i', $message ) ) {
						$details['message'] = __( 'The Page could not be saved.', 'sheyda' );
					}
					foreach ( array( 'component_id', 'condition_channel', 'reason' ) as $key ) {
						if ( Identity::is_valid( $data[ $key ] ?? null ) ) {
							$details[ $key ] = $data[ $key ];
						}
					}
					$path = $data['component_path'] ?? $data['field_path'] ?? ( $details['component_id'] ?? null );
					if ( is_string( $path ) ) {
						$path = explode( '.', $path );
					}
					if ( $path && is_array( $path ) && count( array_filter( $path, array( Identity::class, 'is_valid' ) ) ) === count( $path ) ) {
						$details['component_path'] = array_values( $path );
						$details['field_path']     = implode( '.', $path );
					}
					if ( preg_match( '/password|secret|token|credential|api[_-]?key|private[_-]?key/i', $details['field_path'] ?? '' ) ) {
						$details['message'] = __( 'Check the value of this protected field.', 'sheyda' );
					}
					$errors[] = $details;
				}
			}
		}
		return array(
			'type'    => $page->get_type(),
			'success' => 'failed' !== $status,
			'status'  => $status,
			'errors'  => $errors,
		);
	}
	public function submit( array $submitted_pages, array $context = array() ) {
		$pages = $this->panel->get_pages();
		if ( ( isset( $context['panel'] ) && $this->panel->get_name() !== $context['panel'] ) || array_diff_key( $submitted_pages, $pages ) ) {
			return new \WP_Error( 'invalid_submission', __( 'The submission contains an unknown Panel or Page.', 'sheyda' ) );
		}
		foreach ( $submitted_pages as $payload ) {
			if ( ! is_array( $payload ) || '1' !== ( $payload['__page_present'] ?? null ) ) {
				return new \WP_Error( 'invalid_presence', __( 'A Page presence marker is missing or invalid.', 'sheyda' ) );
			}
		}
		$slashed   = ! empty( $context['wp_slashed'] );
		$context   = $this->storage->context();
		$results   = array();
		$automatic = array();
		foreach ( $pages as $id => $page ) {
			$results[ $id ] = $this->result( $page, 'skipped' );
			if ( isset( $submitted_pages[ $id ] ) && 'automatic' === $page->get_type() ) {
				$automatic[ $id ] = $page;
			}
		}
		$prefix = 'sheyda/panel/' . $this->panel->get_name() . '/';
		do_action( $prefix . 'save/before', $this->panel, $context );
		if ( $automatic ) {
			$initialized = false;
			try {
				$ok = $this->storage->locked(
					function () use ( $automatic, &$results, &$initialized, $context, $slashed, $submitted_pages, $prefix ) {
						$snapshot = $this->storage->prepare( $this->storage->raw_snapshot( $context['language'] ), $context );
						if ( is_wp_error( $snapshot ) ) {
							return $snapshot;
						}
						$initialized = $snapshot['exists'] && ! isset( $snapshot['original'] );
						$next        = $snapshot['values'];
						$accepted    = array();
						foreach ( $automatic as $id => $page ) {
							$ctx = array(
								'page_id' => $page->get_id(),
								'mode'    => 'automatic',
								'parts'   => $page->part_settings(),
							) + $context;
							try {
								do_action( $prefix . 'page/' . $id . '/save/before', $page, $this->panel, $ctx );
								$input = $submitted_pages[ $id ];
								unset( $input['__page_present'] );
								$old    = $next[ $id ] ?? array();
								$values = $this->panel->component_engine()->process_submission( $page->get_component_definitions(), $slashed ? wp_unslash( $input ) : $input, $old, $ctx );
							} catch ( \Throwable $exception ) {
								$values = new \WP_Error( 'processing_failed', __( 'The Automatic Page could not be processed.', 'sheyda' ) );
							}
							if ( is_wp_error( $values ) ) {
								$results[ $id ] = $this->result( $page, 'failed', $values );
							} else {
								$accepted[ $id ] = $page;
								$results[ $id ]  = $this->result( $page, $old === $values ? 'unchanged' : 'saved' );
								if ( $values !== $old ) {
									$next[ $id ] = $values;
								}
							}
						}
						return $accepted ? $this->storage->write( $snapshot, $next, $context, $accepted ) : true;
					}
				);
			} catch ( \Throwable $exception ) {
				$ok = new \WP_Error( 'storage_failed', __( 'WordPress could not complete the settings update.', 'sheyda' ) );
			}
			if ( is_wp_error( $ok ) ) {
				foreach ( $automatic as $id => $page ) {
					if ( $results[ $id ]['success'] && ! ( $initialized && 'unchanged' === $results[ $id ]['status'] ) ) {
						$results[ $id ] = $this->result( $page, 'failed', $ok );
					}
				}
			}
		}
		foreach ( $pages as $id => $page ) {
			$ctx      = array(
				'page_id' => $page->get_id(),
				'mode'    => $page->get_type(),
			) + $context;
			$callback = $page->get_args()['save_callback'] ?? null;
			if ( 'custom' === $page->get_type() && isset( $submitted_pages[ $id ] ) && $callback ) {
				$level = ob_get_level();
				ob_start();
				try {
					do_action( $prefix . 'page/' . $id . '/save/before', $page, $this->panel, $ctx );
					$value = $callback( $this->panel, $page, $ctx );
					if ( true !== $value && ! is_wp_error( $value ) ) {
						$value = new \WP_Error( 'invalid_callback_result', __( 'The Custom save callback must return true or WP_Error.', 'sheyda' ) );
					}
				} catch ( \Throwable $exception ) {
					$value = new \WP_Error( 'callback_failed', __( 'The Custom save callback could not complete.', 'sheyda' ) );
				} finally {
					while ( ob_get_level() > $level ) {
						ob_end_clean();
					}
				}
				$results[ $id ] = $this->result( $page, true === $value ? 'saved' : 'failed', $value );
			}
			do_action( $prefix . 'page/' . $id . '/save/' . ( $results[ $id ]['success'] ? 'after' : 'failed' ), $page, $results[ $id ], $ctx );
		}
		$passed = count( array_filter( array_column( $results, 'success' ) ) );
		Hooks::save_after( $this->panel, $results, $context );
		return array(
			'success' => count( $pages ) === $passed,
			'partial' => 0 < $passed && count( $pages ) > $passed,
			'pages'   => $results,
		);
	}
}
