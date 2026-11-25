<?php
namespace Sheyda\Panel;

abstract class AJAX {
	public $data = [];

	public function __construct( $action ) {
		return $this;
	}

	/**
	 * Automatically select the HTTP method
	 *
	 * @return array
	 */
	public function set_request_data() {
		$this->data = array_change_key_case( SHEYDA_DEV ? $_REQUEST : ( !empty( $_POST ) ? $_POST : $_GET ) );
		return $this;
	}

	/**
	 * Send result to response
	 *
	 * @param string $type Accepts: error | success
	 * @param mixed $data Your data
	 * @return void
	 */
	public function result( $type, $data = '', $response_code = null ) {
		if( $type == 'error' ) {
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
		return [
			'code'		=> 'security_error',
			'message'	=> __( "Security error", 'sheyda' ),
		];
	}

	/**
	 * Check nonce
	 *
	 * @param string $action The nonce action
	 * @param boolean $send_error Automatically send error in response or return boolean
	 * @return void|boolean
	 */
	public function check_nonce( $action, $send_error = true ) {
		$result = !empty( $this->data ) && !empty( $this->data['nonce'] ) && wp_verify_nonce( Utils::convert_chars( $this->data['nonce'] ), $action );
		if( $result ) {
			return true;
		} else {
			if( $send_error ) {
				$this->result( 'error', $this->nonce_error() );
			} else {
				return false;
			}
		}
	}

	/**
	 * Array of requires error
	 *
	 * @param array $requires List of requires
	 * @return array
	 */
	public function requires_error( $requires ) {
		$requires = array_map( function( $require ) {
			return str_replace( '_', ' ', $require );
		}, $requires );
		$requires = implode( ", ", $requires );
		return [
			'code'		=> 'invalid_requires',
			'message'	=> sprintf( __( '%s are required', 'sheyda' ), $requires ),
		];
	}

	/**
	 * Check data requires
	 *
	 * @param array[string] $requires List of required keys
	 * @param boolean $send_error Automatically send error in response or return boolean
	 * @return void|boolean
	 */
	public function check_requires( $requires, $send_error = true ) {
		if( empty( $requires ) || Utils::check_requires( $this->data, $requires ) ) {
			return true;
		} else {
			if( $send_error ) {
				$this->result( 'error', $this->requires_error( $requires ) );
			} else {
				return false;
			}
		}
	}
}

class AJAXFactory {
	/**
	 * An associative array to store instances of the Panel class, indexed by their unique names.
	 *
	 * @var array
	 */
	private static $actions = [];

	/**
	 * Register a new instance of the AJAX class with the provided arguments.
	 *
	 * @param array $args An array of arguments required to create a new Panel instance. Required keys in the $args array: 'class', 'name', 'page_title', and 'menu_title'.
	 * @return \Sheyda\AJAX|false Returns the newly created Panel instance if successful, or false if arguments are invalid.
	 */
	public static function register( $args ) {
		if( !wp_doing_ajax() ) return;
		if( !Utils::check_requires( $args, ['action', 'class'] ) ) return new \WP_Error( 'sheyda_add_ajax_error', __( 'Missing required in add ajax action', 'sheyda' ) );

		$default_action = [
			'action'		=> '',
			'class'			=> '',
			'guest'			=> true,
			'user'			=> true,
			'function'		=> '',
			'nonce'			=> '',
			'requires'		=> [],
		];
		$action = Utils::check_default( $args, $default_action );
		$action['action'] = strtolower( $action['action'] );
		
		$action['function'] = empty( $action['function'] ) ? $action['action'] : $action['function'];
		
		$ajax = new $args['class']( $action );
		$ajax->set_request_data();

		if( empty( $ajax->data['action'] ) || empty( self::$actions[$ajax->data['action']] ) ) return;

		Utils::show_errors();

		if( !empty( $action['nonce'] ) ) {
			$ajax->check_nonce( $action['nonce'] );
		}
		if( !empty( $action['requires'] ) ) {
			$ajax->check_requires( $action['requires'] );
		}
		
		if( $action['user'] ) {
			add_action( "wp_ajax_sheyda_{$action['action']}", [$ajax, $action['function']] );
		}
		if( $action['guest'] ) {
			add_action( "wp_ajax_nopriv_sheyda_{$action['action']}", [$ajax, $action['function']] );
		}

		$actions[$action['action']] = $ajax;
		return $ajax;
	}

	/**
	 * Unregister the Panel instance associated with the specified name.
	 *
	 * @param string $name The unique name of the Panel instance to unregister.
	 * @return bool Returns true if the instance was successfully unregistered,
	 *              or false if the instance with the specified name does not exist.
	 */
	public static function unregister( $name ) {
		if( isset( self::$actions[$name] ) ) unset( self::$actions[$name] );

		return !isset( self::$actions[$name] );
	}

	public static function get_actions() {
		return self::$actions;
	}
}