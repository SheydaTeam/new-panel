<?php
/**
 * Include from a Client plugin to add an author credit to the native post editor.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Examples;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Form\FormEngine;

defined( 'ABSPATH' ) || exit;

/** Store a validated standalone field on the edited post. */
final class PostCredit {
	const META = '_sheyda_panel_example_credit';

	/**
	 * Handle Form.
	 *
	 * @param int $post_id Post id.
	 */
	private static function form( int $post_id ): FormEngine {
		$form = Application::instance()->form( 'post-credit-' . $post_id );
		$form->fields()->register(
			'input',
			array(
				'id'    => 'byline',
				'name'  => 'sheyda_panel_example_credit[byline]',
				'label' => __( 'Credit line', 'sheyda-panel' ),
			)
		);
		return $form;
	}

	/**
	 * Handle Register.
	 */
	public static function register(): void {
		add_meta_box( 'sheyda-panel-post-credit', __( 'Contributor', 'sheyda-panel' ), array( self::class, 'render' ), 'post' );
	}

	/**
	 * Render the Markup.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function render( \WP_Post $post ): void {
		wp_nonce_field( 'sheyda-panel-credit-' . $post->ID, 'sheyda_panel_credit_nonce', false );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared Form markup escapes its field values.
		echo self::form( $post->ID )->render( array( 'byline' => get_post_meta( $post->ID, self::META, true ) ) );
	}

	/**
	 * Handle Save.
	 *
	 * @param int $post_id Post id.
	 */
	public static function save( int $post_id ): void {
		$nonce = isset( $_POST['sheyda_panel_credit_nonce'] ) && is_string( $_POST['sheyda_panel_credit_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['sheyda_panel_credit_nonce'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Form engine validates and sanitizes each posted field.
		$input = isset( $_POST['sheyda_panel_example_credit'] ) ? wp_unslash( $_POST['sheyda_panel_example_credit'] ) : null;
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! is_string( $nonce ) || ! is_array( $input ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ||
			! wp_verify_nonce( $nonce, 'sheyda-panel-credit-' . $post_id ) ) {
			return;
		}
		$previous = array( 'byline' => get_post_meta( $post_id, self::META, true ) );
		$result   = self::form( $post_id )->process( array( 'sheyda_panel_example_credit' => $input ), $previous );
		if ( ! is_wp_error( $result ) && $previous !== $result ) {
			update_post_meta( $post_id, self::META, wp_slash( $result['byline'] ) );
		}
	}
}

add_action( 'add_meta_boxes_post', array( PostCredit::class, 'register' ) );
add_action( 'save_post_post', array( PostCredit::class, 'save' ) );
