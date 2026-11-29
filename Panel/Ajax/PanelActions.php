<?php
/**
 * Sheyda Panel Panel Actions.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Ajax;

use Sheyda\Panel\AJAX;
use Sheyda\Panel\AJAXFactory;
use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Storage\Reset;

/** The HTTP trust boundary shared by Save and Reset. */
final class PanelActions extends AJAX {
	public static function register(): void {
		foreach ( array( 'save', 'reset', 'export', 'import_preview', 'import_apply' ) as $operation ) {
			AJAXFactory::register(
				array(
					'action'   => 'panel_' . $operation,
					'class'    => self::class,
					'function' => $operation,
					'guest'    => false,
				)
			);
		}
	}
	private function authorized_panel() {
		$envelope = $_POST['sheyda_panel_submission'] ?? null;
		$panel    = Application::instance()->panel_manager()->get( $envelope['panel'] ?? null );
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! $panel || ! current_user_can( $panel->get_args()['menu_capability'] ) || ! is_string( $_POST['nonce'] ?? null ) ||
			! wp_verify_nonce( wp_unslash( $_POST['nonce'] ), 'sheyda-panel-' . $panel->get_name() . '-' . $panel->storage()->languages()['current'] ) ) {
			$this->result( 'error', $this->nonce_error(), 403 );
		}
		return $panel;
	}
	public function save(): void {
		$panel = $this->authorized_panel();
		$pages = $_POST['sheyda_panel_submission']['pages'] ?? null;
		if ( ! is_array( $pages ) || '1' !== ( $_POST['sheyda_panel_complete'] ?? '' ) ) {
			$this->result(
				'error',
				array(
					'code'    => 'invalid_form',
					'message' => __( 'The Panel form is incomplete. Reload it and try again.', 'sheyda-panel' ),
				),
				400
			);
		}
		$result = $panel->submission_processor()->submit( $pages, array( 'wp_slashed' => true ) );
		if ( is_wp_error( $result ) ) {
			$this->result(
				'error',
				array(
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				),
				400
			);
		}
		// Page IDs may be numeric strings, including zero. Keep a JSON map in all cases.
		$result['pages'] = (object) $result['pages'];
		$this->result( $result['success'] ? 'success' : 'error', $result );
	}
	private function transfer_options(): array {
		$json    = $_POST['options'] ?? '{}';
		$options = is_string( $json ) ? json_decode( wp_unslash( $json ), true, 16 ) : null;
		if ( ! is_array( $options ) ) {
			$this->transfer_result( new \WP_Error( 'invalid_options', __( 'Invalid transfer options.', 'sheyda-panel' ) ) );
		}
		return $options;
	}
	private function transfer_result( $result ): void {
		if ( is_wp_error( $result ) ) {
			$error = array(
				'code'    => $result->get_error_code(),
				'message' => $result->get_error_message(),
			);
			$this->result( 'error', $error + array( 'errors' => array( $error ) ), 400 );
		}
		$this->result( 'success', $result );
	}
	public function export(): void {
		$panel = $this->authorized_panel();
		$o     = $this->transfer_options();
		if ( ! is_array( $o['selection'] ?? array() ) ) {
			$this->transfer_result( new \WP_Error( 'invalid_scope', __( 'Invalid export selection.', 'sheyda-panel' ) ) );
		}
		$this->transfer_result( $panel->transfer()->export( $o['selection'] ?? array(), true === ( $o['defaults'] ?? false ), true === ( $o['backup'] ?? false ) ) );
	}
	private function import_file( bool $apply ): void {
		$panel   = $this->authorized_panel();
		$options = $this->transfer_options();
		$file    = $_FILES['file'] ?? array();
		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $file['name'] ?? null ) || ! is_string( $file['tmp_name'] ?? null ) ||
			! is_uploaded_file( $file['tmp_name'] ) || filesize( $file['tmp_name'] ) > \Sheyda\Panel\Panel\ImportExport\Transfer::LIMIT ) {
			$this->transfer_result( new \WP_Error( 'invalid_file', __( 'Choose a JSON file of at most 2 MiB.', 'sheyda-panel' ) ) );
		}
		$json    = file_get_contents( $file['tmp_name'] );
		$name    = wp_basename( $file['name'] );
		$receipt = $_POST['receipt'] ?? '';
		$result  = $apply ? $panel->transfer()->apply( $json, $name, $options, is_string( $receipt ) ? $receipt : '' ) : $panel->transfer()->preview( $json, $name, $options );
		$this->transfer_result( $result );
	}
	public function import_preview(): void {
		$this->import_file( false );
	}
	public function import_apply(): void {
		$this->import_file( true );
	}
	public function reset(): void {
		$panel  = $this->authorized_panel();
		$target = $_POST['sheyda_panel_reset'] ?? null;
		try {
			$ok = is_array( $target ) ? ( new Reset( $panel ) )->run( wp_unslash( $target ) ) : false;
		} catch ( \Throwable $exception ) {
			$ok = false;
		}
		if ( true !== $ok ) {
			$this->result(
				'error',
				array(
					'code'    => 'reset_failed',
					'message' => is_wp_error( $ok ) ? $ok->get_error_message() : __( 'The settings could not be reset.', 'sheyda-panel' ),
				),
				400
			);
		}
		$this->result( 'success', array( 'message' => __( 'Settings reset.', 'sheyda-panel' ) ) );
	}
}
