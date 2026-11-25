<?php
namespace Sheyda\Panel\Panel\Ajax;

use Sheyda\Panel\AJAX;
use Sheyda\Panel\Core\Application;

class PanelSaveController extends AJAX {

	public function save() {
		$request = isset( $this->data['sheyda_panel_submission'] ) && is_array( $this->data['sheyda_panel_submission'] )
			? $this->data['sheyda_panel_submission']
			: array();
		$panel_name = isset( $request['panel'] ) ? sanitize_text_field( $request['panel'] ) : '';
		$pages = isset( $request['pages'] ) && is_array( $request['pages'] ) ? $request['pages'] : array();
		$nonce = isset( $this->data['sheyda_panel_nonce'] ) ? $this->data['sheyda_panel_nonce'] : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'sheyda_panel_save_' . $panel_name ) ) {
			$this->result( 'error', array(
				'code' => 'security_error',
				'message' => __( 'Security validation failed.', 'sheyda' ),
			) );
		}
		$panel = Application::instance()->panel_manager()->get( $panel_name );
		if ( null === $panel ) {
			$this->result( 'error', array(
				'code' => 'unknown_panel',
				'message' => __( 'The requested Panel is not registered.', 'sheyda' ),
			) );
		}
		if ( ! current_user_can( $panel->get_menu_capability() ) ) {
			$this->result( 'error', array(
				'code' => 'insufficient_capability',
				'message' => __( 'You do not have permission to save this Panel.', 'sheyda' ),
			) );
		}
		$result = $panel->submission_processor()->submit(
			$pages,
			array(
				'panel' => $panel_name,
				'user_id' => get_current_user_id(),
				'site_id' => get_current_blog_id(),
				'language' => determine_locale(),
				'request' => $request,
			)
		);
		$this->result( $result['success'] ? 'success' : 'error', $result );
	}
}
