<?php
/**
 * Register WordPress AJAX actions and dispatch requests to their configured handlers.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel;

/** Register WordPress AJAX actions and dispatch requests to their configured handlers. */
abstract class AJAX {
	/**
	 * Stores the Data value.
	 *
	 * @var array
	 */
	public $data = array();

	/**
	 * Construct the instance.
	 *
	 * @param mixed $action Action.
	 */
	public function __construct( $action ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature is part of the public AJAX constructor API.
		unset( $action );
	}

	/**
	 * Automatically select the HTTP method
	 *
	 * @return array
	 */
	public function set_request_data() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Handlers validate their nonce through check_nonce().
		$this->data = array_change_key_case( SHEYDA_DEV ? $_REQUEST : ( ! empty( $_POST ) ? $_POST : $_GET ) );
		return $this;
	}

	/**
	 * Send result to response
	 *
	 * @param string $type Accepts: error | success.
	 * @param mixed  $data Your data.
	 * @param mixed  $response_code Response code.
	 * @return void
	 */
	public function result( $type, $data = '', $response_code = null ) {
		if ( 'error' === $type ) {
			wp_send_json_error( $data, $response_code );
		} else {
			wp_send_json_success( $data, $response_code );
		}
		die;
	}

	/**
	 * Array of nonce error
	 *
	 * @return array
	 */
	public function nonce_error() {
		return array(
			'code'    => 'security_error',
			'message' => __( 'Security error', 'sheyda-panel' ),
		);
	}

	/**
	 * Check nonce
	 *
	 * @param string  $action The nonce action.
	 * @param boolean $send_error Automatically send error in response or return boolean.
	 * @return void|boolean
	 */
	public function check_nonce( $action, $send_error = true ) {
		$result = ! empty( $this->data ) && is_string( $this->data['nonce'] ?? null ) && wp_verify_nonce( Utils::convert_chars( $this->data['nonce'] ), $action );
		if ( $result ) {
			return true;
		} elseif ( $send_error ) {
				$this->result( 'error', $this->nonce_error() );
		} else {
			return false;
		}
	}

	/**
	 * Array of requires error
	 *
	 * @param array $requires List of requires.
	 * @return array
	 */
	public function requires_error( $requires ) {
		$requires = array_map(
			function ( $key ) {
				return str_replace( '_', ' ', $key );
			},
			$requires
		);
		$requires = implode( ', ', $requires );
		return array(
			'code'    => 'invalid_requires',
			/* translators: %s: required request fields. */
			'message' => sprintf( __( '%s are required', 'sheyda-panel' ), $requires ),
		);
	}

	/**
	 * Check data requires
	 *
	 * @param array[string] $requires List of required keys.
	 * @param boolean       $send_error Automatically send error in response or return boolean.
	 * @return void|boolean
	 */
	public function check_requires( $requires, $send_error = true ) {
		if ( empty( $requires ) || Utils::check_requires( $this->data, $requires ) ) {
			return true;
		} elseif ( $send_error ) {
				$this->result( 'error', $this->requires_error( $requires ) );
		} else {
			return false;
		}
	}
}

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound -- Preserve the existing public AJAX module.
/**
 * Ajaxfactory implementation.
 */
class AJAXFactory {
	/**
	 * Active AJAX handlers keyed by action.
	 *
	 * @var array
	 */
	private static $actions = array();

	/**
	 * Register a handler during an AJAX request. Repeated registration returns its original instance.
	 *
	 * @param array $args Required action and handler class, optional method, nonce, user/guest and required keys.
	 * @return AJAX|\WP_Error|null Registered handler, registration error or null outside an AJAX request.
	 */
	public static function register( $args ) {
		if ( ! wp_doing_ajax() ) {
			return;
		}
		if ( ! is_array( $args ) || ! is_string( $args['action'] ?? null ) || '' === $args['action'] || ! is_string( $args['class'] ?? null ) || ! is_subclass_of( $args['class'], AJAX::class ) ) {
			return new \WP_Error( 'sheyda_add_ajax_error', __( 'Missing required in add ajax action', 'sheyda-panel' ) );
		}

		$default_action   = array(
			'action'   => '',
			'class'    => '',
			'guest'    => true,
			'user'     => true,
			'function' => '',
			'nonce'    => '',
			'requires' => array(),
		);
		$action           = Utils::check_default( $args, $default_action );
		$action['action'] = strtolower( $action['action'] );

		$action['function'] = empty( $action['function'] ) ? $action['action'] : $action['function'];

		$name = $action['action'];
		if ( isset( self::$actions[ $name ] ) ) {
			return self::$actions[ $name ];
		}
		$ajax = new $args['class']( $action );
		if ( ! $ajax instanceof AJAX || ! is_callable( array( $ajax, $action['function'] ) ) ) {
			return new \WP_Error( 'sheyda_invalid_action', __( 'Invalid AJAX handler.', 'sheyda-panel' ) );
		}
		$dispatch                 = static function () use ( $ajax, $action ) {
			$ajax->set_request_data();
			if ( ! empty( $action['nonce'] ) ) {
				$ajax->check_nonce( $action['nonce'] );
			}
			if ( ! empty( $action['requires'] ) ) {
				$ajax->check_requires( $action['requires'] );
			}
			call_user_func( array( $ajax, $action['function'] ) );
		};
		self::$actions[ $name ]   = $ajax;
		self::$callbacks[ $name ] = $dispatch;
		if ( $action['user'] ) {
			add_action( 'wp_ajax_sheyda_' . $name, $dispatch );
		}
		if ( $action['guest'] ) {
			add_action( 'wp_ajax_nopriv_sheyda_' . $name, $dispatch );
		}
		return $ajax;
	}

	/**
	 * Stores the Callbacks value.
	 *
	 * @var array
	 */
	private static $callbacks = array();

	/**
	 * Handle Unregister.
	 *
	 * @param mixed $name Name.
	 */
	public static function unregister( $name ) {
		if ( isset( self::$callbacks[ $name ] ) ) {
			remove_action( 'wp_ajax_sheyda_' . $name, self::$callbacks[ $name ] );
			remove_action( 'wp_ajax_nopriv_sheyda_' . $name, self::$callbacks[ $name ] );
			unset( self::$callbacks[ $name ], self::$actions[ $name ] );
		}
		return ! isset( self::$actions[ $name ] );
	}

	/**
	 * Return the Actions.
	 */
	public static function get_actions() {
		return self::$actions;
	}
}
// phpcs:enable Generic.Files.OneObjectStructurePerFile.MultipleFound
