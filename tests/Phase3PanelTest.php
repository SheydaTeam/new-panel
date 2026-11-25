<?php

require_once dirname( __DIR__ ) . '/Libs/vendor/autoload.php';

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public $data;
		public function __construct( $code = '', $message = '', $data = array() ) {
			$this->code = $code;
			$this->message = $message;
			$this->data = $data;
		}
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof \WP_Error;
	}
}
foreach ( array(
	'esc_html' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'esc_attr' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'esc_html__' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'esc_attr__' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'esc_url' => function ( $value ) { return (string) $value; },
	'esc_textarea' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'sanitize_text_field' => function ( $value ) { return trim( (string) $value ); },
	'wp_json_encode' => function ( $value ) { return json_encode( $value ); },
	'__' => function ( $value ) { return $value; },
) as $function => $callback ) {
	if ( ! function_exists( $function ) ) {
		$GLOBALS['__sheyda_phase3_' . $function] = $callback;
		eval( 'function ' . $function . '( $a = null, $b = null, $c = null, $d = null ) { return call_user_func_array( $GLOBALS["__sheyda_phase3_' . $function . '"], func_get_args() ); }' );
	}
}

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Storage\AutomaticOptionStorage;

function phase3_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$application = Application::instance();
$application->init();

$panel = new Panel(
	array(
		'name' => 'phase3_test',
		'page_title' => 'Phase 3',
		'menu_title' => 'Phase 3',
		'menu_slug' => 'phase3-test',
		'menu_capability' => 'manage_options',
		'options_name' => 'phase3_test',
	)
);
$general = $panel->add_section( array( 'id' => 'general', 'label' => 'General' ) );
$automatic = $general->add_page(
	array(
		'id' => 'settings',
		'type' => 'automatic',
		'title' => 'Automatic',
	)
);
$automatic->add_component( 'switch', array( 'id' => 'enabled', 'label' => 'Enabled', 'default' => false ) );

$custom_page = $general->add_page(
	array(
		'id' => 'custom',
		'type' => 'custom',
		'title' => 'Custom',
		'render_callback' => function () { return '<div>Custom inner HTML</div>'; },
		'save_callback' => function ( $panel, $page, $context ) {
			return isset( $context['raw_custom_accepted'] ) ? true : new WP_Error(
				'invalid_custom',
				'Custom callback rejected the request.',
				array( 'page_id' => 'custom', 'component_id' => 'api_key', 'reason' => 'custom_validation_failed' )
			);
		},
	)
);

$registration = $application->panel_manager()->register( $panel );
phase3_assert( $registration === $panel, 'Mixed Panel registration failed.' );

$storage = new AutomaticOptionStorage( 'phase3_test' );
phase3_assert(
	$storage->language_option_name( 'fa_IR' ) === 'phase3_test_fa_IR',
	'Language-specific Option name is incorrect.'
);

$html = $panel->render();
phase3_assert( substr_count( $html, '<form ' ) === 1, 'Panel did not render exactly one form.' );
phase3_assert( strpos( $html, 'name="sheyda_panel_submission[pages][settings][__page_present]"' ) !== false, 'Automatic presence marker missing.' );
phase3_assert( strpos( $html, 'Custom inner HTML' ) !== false, 'Custom render callback was not invoked.' );
phase3_assert(
	substr_count( $html, '<form ' ) === 1 && substr_count( $html, '</form>' ) === 1,
	'Panel form structure is malformed.'
);

$result = $panel->submission_processor()->submit(
	array(
		'settings' => array(
			'__page_present' => '1',
			'enabled' => '1',
		),
		'custom' => array(
			'__page_present' => '1',
			'api_key' => 'must-not-enter-component-engine',
		),
	),
	array(
		'language' => '',
		'raw_custom_accepted' => true,
	)
);

phase3_assert( isset( $result['pages']['settings'] ) && $result['pages']['settings']['status'] === 'saved', 'Automatic Page did not save.' );
phase3_assert( isset( $result['pages']['custom'] ) && $result['pages']['custom']['status'] === 'saved', 'Custom callback was not dispatched.' );
phase3_assert( $result['success'] === true, 'Mixed submission should succeed.' );

$partial_result = $panel->submission_processor()->submit(
	array(
		'settings' => array(
			'__page_present' => '1',
			'enabled' => '1',
		),
		'custom' => array(
			'__page_present' => '1',
			'api_key' => 'must-not-enter-component-engine',
		),
	),
	array( 'language' => '' )
);
phase3_assert( $partial_result['partial'] === true, 'Mixed success/failure did not report partial success.' );
phase3_assert( $partial_result['pages']['custom']['status'] === 'failed', 'Custom callback failure was not reported.' );

$search = $panel->search()->search( 'enabled' );
phase3_assert( is_array( $search ), 'Panel search did not return an array.' );

echo "Phase 3 panel/processor tests passed\n";
