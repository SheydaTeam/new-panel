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
	/**
	 * Handle Register.
	 */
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
	/**
	 * Handle Authorized panel.
	 */
	private function authorized_panel() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Raw authenticated envelope; panel identity and nonce are validated below and in the shared transport.
		$envelope = $_POST['sheyda_panel_submission'] ?? null;
		$panel    = Application::instance()->panel_manager()->get( $envelope['panel'] ?? null );
		$method   = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		$nonce    = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( 'POST' !== $method || ! $panel || ! current_user_can( $panel->get_args()['menu_capability'] ) || '' === $nonce ||
			! wp_verify_nonce( $nonce, 'sheyda-panel-' . $panel->get_name() . '-' . $panel->storage()->languages()['current'] ) ) {
			$this->result( 'error', $this->nonce_error(), 403 );
		}
		return $panel;
	}
	/**
	 * Handle Save.
	 */
	public function save(): void {
		$panel = $this->authorized_panel();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Request authenticated by authorized_panel(); slashed Page data is validated by the submission processor.
		$pages = $_POST['sheyda_panel_submission']['pages'] ?? null;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Request authenticated by authorized_panel(); scalar form marker is validated by the submission processor.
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
	/**
	 * Handle Transfer options.
	 */
	private function transfer_options(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request authenticated by authorized_panel(); JSON transfer options are validated by Transfer.
		$json    = wp_unslash( $_POST['options'] ?? '{}' );
		$options = is_string( $json ) ? json_decode( $json, true, 16 ) : null;
		if ( ! is_array( $options ) ) {
			$this->transfer_result( new \WP_Error( 'invalid_options', __( 'Invalid transfer options.', 'sheyda-panel' ) ) );
		}
		return $options;
	}
	/**
	 * Handle Transfer result.
	 *
	 * @param mixed $result Result.
	 */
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
	/**
	 * Handle Export.
	 */
	public function export(): void {
		$panel = $this->authorized_panel();
		$o     = $this->transfer_options();
		if ( ! is_array( $o['selection'] ?? array() ) ) {
			$this->transfer_result( new \WP_Error( 'invalid_scope', __( 'Invalid export selection.', 'sheyda-panel' ) ) );
		}
		$this->transfer_result( $panel->transfer()->export( $o['selection'] ?? array(), true === ( $o['defaults'] ?? false ), true === ( $o['backup'] ?? false ) ) );
	}
	/**
	 * Handle Import file.
	 *
	 * @param bool $apply Apply.
	 */
	private function import_file( bool $apply ): void {
		$panel   = $this->authorized_panel();
		$options = $this->transfer_options();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request authenticated by authorized_panel(); uploaded file is validated with is_uploaded_file() and size limit below.
		$file = $_FILES['file'] ?? array();
		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $file['name'] ?? null ) || ! is_string( $file['tmp_name'] ?? null ) ||
			! is_uploaded_file( $file['tmp_name'] ) || filesize( $file['tmp_name'] ) > \Sheyda\Panel\Panel\ImportExport\Transfer::LIMIT ) {
			$this->transfer_result( new \WP_Error( 'invalid_file', __( 'Choose a JSON file of at most 2 MiB.', 'sheyda-panel' ) ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the validated uploaded temporary file.
		$json = file_get_contents( $file['tmp_name'] );
		$name = wp_basename( $file['name'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request authenticated by authorized_panel(); opaque receipt is validated by Transfer::apply().
		$receipt = isset( $_POST['receipt'] ) && is_string( $_POST['receipt'] ) ? sanitize_text_field( wp_unslash( $_POST['receipt'] ) ) : '';
		$result  = $apply ? $panel->transfer()->apply( $json, $name, $options, $receipt ) : $panel->transfer()->preview( $json, $name, $options );
		$this->transfer_result( $result );
	}
	/**
	 * Handle Import preview.
	 */
	public function import_preview(): void {
		$this->import_file( false );
	}
	/**
	 * Handle Import apply.
	 */
	public function import_apply(): void {
		$this->import_file( true );
	}
	/**
	 * Handle Reset.
	 */
	public function reset(): void {
		$panel = $this->authorized_panel();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request authenticated by authorized_panel(); Reset validates the selected scope.
		$target = isset( $_POST['sheyda_panel_reset'] ) ? wp_unslash( $_POST['sheyda_panel_reset'] ) : null;
		try {
			$ok = is_array( $target ) ? ( new Reset( $panel ) )->run( $target ) : false;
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
