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

	public static function register(): void {
		add_meta_box( 'sheyda-panel-post-credit', __( 'Contributor', 'sheyda-panel' ), array( self::class, 'render' ), 'post' );
	}

	public static function render( \WP_Post $post ): void {
		wp_nonce_field( 'sheyda-panel-credit-' . $post->ID, 'sheyda_panel_credit_nonce', false );
		echo self::form( $post->ID )->render( array( 'byline' => get_post_meta( $post->ID, self::META, true ) ) );
	}

	public static function save( int $post_id ): void {
		$nonce = $_POST['sheyda_panel_credit_nonce'] ?? null;
		$input = $_POST['sheyda_panel_example_credit'] ?? null;
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! is_string( $nonce ) || ! is_array( $input ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ||
			! wp_verify_nonce( wp_unslash( $nonce ), 'sheyda-panel-credit-' . $post_id ) ) {
			return;
		}
		$previous = array( 'byline' => get_post_meta( $post_id, self::META, true ) );
		$result   = self::form( $post_id )->process( array( 'sheyda_panel_example_credit' => wp_unslash( $input ) ), $previous );
		if ( ! is_wp_error( $result ) && $previous !== $result ) {
			update_post_meta( $post_id, self::META, wp_slash( $result['byline'] ) );
		}
	}
}

add_action( 'add_meta_boxes_post', array( PostCredit::class, 'register' ) );
add_action( 'save_post_post', array( PostCredit::class, 'save' ) );
