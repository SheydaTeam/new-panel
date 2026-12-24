<?php
/**
 * Optional Client-owned notice endpoints, independent of the Panel Save.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\AJAX;

use Sheyda\Panel\AJAX;
use Sheyda\Panel\AJAXFactory;

defined( 'ABSPATH' ) || exit;

/**
 * Notices implementation.
 */
class Notices extends AJAX {
	/**
	 * The Client may define SHEYDA_URL as its trusted notices service URL.
	 *
	 * @param string $path Path.
	 */
	private function request( string $path ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			$this->result( 'error', $this->nonce_error(), 403 );
		}
		if ( ! defined( 'SHEYDA_URL' ) || ! is_string( SHEYDA_URL ) ) {
			$this->result( 'error', __( 'Configure the notices service URL.', 'sheyda-panel' ) );
		}
		$response = wp_safe_remote_get( trailingslashit( SHEYDA_URL ) . $path, array( 'timeout' => 10 ) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			$this->result( 'error', __( 'The notices service is unavailable.', 'sheyda-panel' ) );
		}
		return wp_remote_retrieve_body( $response );
	}

	/**
	 * Return the Notices.
	 */
	public function get_notices(): void {
		$messages = json_decode( $this->request( 'api/sheyda/v2/messages' ) );
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			$this->result( 'error', __( 'The notices service returned an invalid response.', 'sheyda-panel' ) );
		}
		$this->result( 'success', $messages );
	}

	/**
	 * Handle Dismiss notice.
	 */
	public function dismiss_notice(): void {
		$id = $this->data['id'] ?? null;
		if ( ! current_user_can( 'read' ) || ! is_string( $id ) || ! ctype_digit( $id ) || 0 === absint( $id ) ) {
			$this->result( 'error', __( 'Choose a valid notice.', 'sheyda-panel' ), 400 );
		}
		$key  = 'sheyda_panel_dismissed_notice_' . absint( $id );
		$user = get_current_user_id();
		if ( '1' !== get_user_meta( $user, $key, true ) && false === update_user_meta( $user, $key, '1' ) ) {
			$this->result( 'error', __( 'The notice could not be dismissed.', 'sheyda-panel' ) );
		}
		$this->result( 'success', array( 'dismissed' => absint( $id ) ) );
	}

	/**
	 * Handle Test.
	 */
	public function test(): void {
		$this->request( 'test.html' );
		$this->result( 'success', __( 'The notices service is available.', 'sheyda-panel' ) );
	}
}

foreach ( array( 'get_notices', 'dismiss_notice', 'test' ) as $method ) {
	AJAXFactory::register(
		array(
			'action'   => $method,
			'class'    => Notices::class,
			'function' => $method,
			'guest'    => false,
			'nonce'    => 'dismiss_notice' === $method ? 'sheyda_dismiss_notices' : 'sheyda_read_notices',
			'requires' => 'dismiss_notice' === $method ? array( 'id' ) : array(),
		)
	);
}
