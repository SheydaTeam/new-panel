<?php
namespace Sheyda\Panel\Panel\Submission;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Storage\AutomaticOptionStorage;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class PanelSubmissionProcessor {

	private $panel;

	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}

	public function submit( array $submitted_pages, array $context = array() ) {
		$pages = array();
		$all_success = true;
		$partial = false;
		$has_success = false;
		$has_failure = false;
		$automatic_changes = array();

		$args = $this->panel->get_args();
		$language = isset( $context['language'] ) ? $context['language'] : '';
		$storage = new AutomaticOptionStorage( isset( $args['options_name'] ) ? $args['options_name'] : '' );
		$previous = $storage->read( $language );

		foreach ( $this->get_all_pages() as $page_id => $page ) {
			$presence = isset( $submitted_pages[ $page_id ] ) && is_array( $submitted_pages[ $page_id ] )
				&& isset( $submitted_pages[ $page_id ]['__page_present'] );
			if ( ! $presence ) {
				$has_success = true;
				$pages[ $page_id ] = array(
					'type' => $page->get_type(),
					'success' => true,
					'status' => 'skipped',
					'errors' => array(),
				);
				continue;
			}

			$submitted = $submitted_pages[ $page_id ];
			unset( $submitted['__page_present'] );

			if ( 'automatic' === $page->get_type() ) {
				$result = $this->process_automatic_page( $page, $submitted, $previous, $context );
				if ( is_wp_error( $result ) ) {
					$has_failure = true;
					$pages[ $page_id ] = array(
						'type' => 'automatic',
						'success' => false,
						'status' => 'failed',
						'errors' => $this->normalize_wp_error( $result ),
					);
					$all_success = false;
					continue;
				}
				$automatic_changes[ $page_id ] = $result['values'];
				$has_success = true;
				$pages[ $page_id ] = array(
					'type' => 'automatic',
					'success' => true,
					'status' => $result['changed'] ? 'saved' : 'unchanged',
					'errors' => array(),
				);
				continue;
			}

			$callback = isset( $page->get_args()['save_callback'] ) ? $page->get_args()['save_callback'] : null;
			if ( null === $callback ) {
				$has_success = true;
				$pages[ $page_id ] = array(
					'type' => 'custom',
					'success' => true,
					'status' => 'skipped',
					'errors' => array(),
				);
				continue;
			}
			if ( ! is_callable( $callback ) ) {
				$has_failure = true;
				$pages[ $page_id ] = array(
					'type' => 'custom',
					'success' => false,
					'status' => 'failed',
					'errors' => array( array( 'code' => 'invalid_save_callback', 'message' => 'Custom Page save callback is not callable.', 'reason' => 'invalid_save_callback' ) ),
				);
				$all_success = false;
				continue;
			}
			$callback_result = call_user_func( $callback, $this->panel, $page, $context );
			if ( true === $callback_result ) {
				$has_success = true;
				$pages[ $page_id ] = array(
					'type' => 'custom',
					'success' => true,
					'status' => 'saved',
					'errors' => array(),
				);
			} elseif ( is_wp_error( $callback_result ) ) {
				$has_failure = true;
				$pages[ $page_id ] = array(
					'type' => 'custom',
					'success' => false,
					'status' => 'failed',
					'errors' => $this->normalize_wp_error( $callback_result ),
				);
				$all_success = false;
			} else {
				$has_failure = true;
				$pages[ $page_id ] = array(
					'type' => 'custom',
					'success' => false,
					'status' => 'failed',
					'errors' => array( array( 'code' => 'invalid_save_callback_result', 'message' => 'Custom Page save callback returned an invalid result.', 'reason' => 'invalid_save_callback_result' ) ),
				);
				$all_success = false;
			}
		}

		if ( ! empty( $automatic_changes ) ) {
			$next = $previous;
			foreach ( $automatic_changes as $page_id => $values ) {
				$next[ $page_id ] = $values;
			}
			if ( $next !== $previous && '' !== $storage->get_option_name() ) {
				$storage->write( $next, $language );
			}
		}

		$partial = $has_success && $has_failure;

		return array(
			'success' => $all_success,
			'partial' => $partial,
			'pages' => $pages,
		);
	}

	private function get_all_pages() {
		$pages = array();
		foreach ( $this->panel->get_sections() as $section ) {
			foreach ( $section->get_pages() as $page_id => $page ) {
				$pages[ $page_id ] = $page;
			}
		}
		return $pages;
	}

	private function process_automatic_page( $page, array $submitted, array $previous, array $context ) {
		$page_id = $page->get_id();
		$previous_page = isset( $previous[ $page_id ] ) && is_array( $previous[ $page_id ] ) ? $previous[ $page_id ] : array();
		$next = $previous_page;
		$errors = array();

		foreach ( $page->get_component_definitions() as $component_id => $definition ) {
			$args = $definition->get_args();
			$class = $this->panel->components()->resolve( $args['type'] );
			if ( null === $class ) {
				continue;
			}
			$component = new $class();
			$exists = array_key_exists( $component_id, $submitted );
			if ( ! $exists ) {
				continue;
			}
			$raw = $submitted[ $component_id ];
			$value = call_user_func_array( array( $component, 'sanitize' ), array( $raw, $args, $context ) );
			if ( is_wp_error( $value ) ) {
				$errors[] = $this->normalize_wp_error( $value, $component_id );
				continue;
			}
			$valid = call_user_func_array( array( $component, 'validate' ), array( $value, $args, $context ) );
			if ( true !== $valid ) {
				if ( is_wp_error( $valid ) ) {
					$errors[] = $this->normalize_wp_error( $valid, $component_id );
				} else {
					$errors[] = array(
						'code' => 'invalid_component_value',
						'message' => 'The submitted value is invalid.',
						'component_id' => $component_id,
						'field_path' => $page_id . '.' . $component_id,
						'reason' => 'invalid_component_value',
					);
				}
				continue;
			}
			$next[ $component_id ] = $value;
		}

		if ( ! empty( $errors ) ) {
			if ( function_exists( 'wp_create_nonce' ) ) {
				// WP_Error is canonical; expose details for the caller below.
			}
			return new \WP_Error( 'automatic_page_validation_failed', 'Automatic Page validation failed.', array( 'errors' => $errors ) );
		}
		return array(
			'values' => $next,
			'changed' => $next !== $previous_page,
		);
	}

	private function normalize_wp_error( $error, $component_id = '' ) {
		if ( ! is_wp_error( $error ) ) {
			return array();
		}
		$data = method_exists( $error, 'get_error_data' ) ? $error->get_error_data() : array();
		if ( ! is_array( $data ) ) {
			$data = array();
		}
		if ( isset( $data['errors'] ) && is_array( $data['errors'] ) ) {
			return $data['errors'];
		}
		return array(
			array(
				'code' => $error->get_error_code(),
				'message' => $error->get_error_message(),
				'component_id' => isset( $data['component_id'] ) ? $data['component_id'] : $component_id,
				'field_path' => isset( $data['field_path'] ) ? $data['field_path'] : ( isset( $data['component_id'] ) ? $data['component_id'] : $component_id ),
				'reason' => isset( $data['reason'] ) ? $data['reason'] : $error->get_error_code(),
			),
		);
	}
}
