<?php
namespace Sheyda\Panel\Core;

class Hooks {

	private static $instance = null;

	private function __construct() {}

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function do_action( $hook, $args = array() ) {
		if ( function_exists( 'do_action' ) ) {
			return call_user_func_array( 'do_action', array_merge( array( $hook ), $args ) );
		}
		return null;
	}

	public function apply_filters( $hook, $value, $args = array() ) {
		if ( function_exists( 'apply_filters' ) ) {
			return call_user_func_array( 'apply_filters', array_merge( array( $hook, $value ), $args ) );
		}
		return $value;
	}

	public function action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		if ( function_exists( 'add_action' ) ) {
			add_action( $hook, $callback, $priority, $accepted_args );
		}
	}

	public function filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		if ( function_exists( 'add_filter' ) ) {
			add_filter( $hook, $callback, $priority, $accepted_args );
		}
	}
}
