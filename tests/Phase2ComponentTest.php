<?php

require_once dirname( __DIR__ ) . '/Libs/vendor/autoload.php';

foreach ( array(
	'esc_html' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'esc_attr' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'esc_url' => function ( $value ) { return (string) $value; },
	'esc_textarea' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'sanitize_text_field' => function ( $value ) { return trim( (string) $value ); },
	'sanitize_hex_color' => function ( $value ) { return preg_match( '/^#[0-9a-fA-F]{3,8}$/', (string) $value ) ? (string) $value : false; },
	'absint' => function ( $value ) { return abs( (int) $value ); },
	'wp_json_encode' => function ( $value ) { return json_encode( $value ); },
	'__' => function ( $value ) { return $value; },
) as $function => $callback ) {
	if ( ! function_exists( $function ) ) {
		$GLOBALS['__sheyda_test_' . $function] = $callback;
		eval( 'function ' . $function . '( $a = null, $b = null, $c = null, $d = null ) { return call_user_func_array( $GLOBALS["__sheyda_test_' . $function . '"], func_get_args() ); }' );
	}
}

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
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof \WP_Error;
	}
}

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Components\SwitchComponent;
use Sheyda\Panel\Components\InputComponent;
use Sheyda\Panel\Components\Schema;
use Sheyda\Panel\Components\ValueResolver;
use Sheyda\Panel\Components\RepeaterUuid;
use Sheyda\Panel\Panel\Condition\PhpEvaluator;

function sheyda_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new \RuntimeException( $message );
	}
}

$application = Application::instance();
$application->init();
$registry = $application->component_registry();

$expected = array(
	'button', 'switch', 'toggle', 'input', 'select', 'multi_text', 'color',
	'checkbox', 'radio', 'textarea', 'button_set', 'datetime_picker', 'date_range',
	'notice', 'slider', 'spinner', 'image', 'image_select', 'file_selector',
	'repeater', 'tab', 'ace_editor', 'icon_picker', 'divider', 'text_editor'
);
foreach ( $expected as $type ) {
	sheyda_assert( $registry->has( $type ), 'Missing built-in Component: ' . $type );
}

$switch = new SwitchComponent();
sheyda_assert( $switch->get_value_type() === 'boolean', 'Switch type is not boolean.' );
sheyda_assert( $switch->sanitize( '1', array() ) === true, 'Switch did not sanitize true.' );
sheyda_assert( $switch->sanitize( '0', array() ) === false, 'Switch did not sanitize false.' );

$uuid = RepeaterUuid::generate();
sheyda_assert( preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid ) === 1, 'Repeater UUIDv4 is invalid.' );
$rows = RepeaterUuid::normalize_rows(
	array(
		'550e8400-e29b-41d4-a716-446655440000' => array( 'title' => 'One' ),
		'7c9e6679-7425-40de-944b-e07fc1f90ae7' => array( 'title' => 'Two' ),
	)
);
sheyda_assert( array_keys( $rows ) === array(
	'550e8400-e29b-41d4-a716-446655440000',
	'7c9e6679-7425-40de-944b-e07fc1f90ae7',
), 'Repeater UUID row order changed.' );

$args = Schema::normalize( new InputComponent(), array( 'id' => 'title', 'input_type' => 'text', 'default' => 'Default' ) );
sheyda_assert( ValueResolver::resolve_with_saved( $args, false, true ) === false, 'False saved value was lost.' );
sheyda_assert( ValueResolver::resolve_with_saved( $args, 0, true ) === 0, 'Zero saved value was lost.' );
sheyda_assert( ValueResolver::resolve_with_saved( $args, '', true ) === '', 'Empty string saved value was lost.' );
sheyda_assert( ValueResolver::resolve_with_saved( $args, null, false ) === 'Default', 'Explicit default did not resolve.' );

$fixtures = json_decode( file_get_contents( dirname( __DIR__ ) . '/tests/fixtures/conditions.json' ), true );
foreach ( $fixtures as $fixture ) {
	$result = PhpEvaluator::evaluate( $fixture['definition'], $fixture['values'] );
	sheyda_assert( $result === $fixture['expected'], 'PHP fixture failed: ' . $fixture['name'] );
}

$cycle = PhpEvaluator::analyze_dependencies(
	array(
		'a' => array( 'conditions' => array( 'name' => 'b', 'operator' => 'is_set' ) ),
		'b' => array( 'conditions' => array( 'name' => 'a', 'operator' => 'is_set' ) ),
	)
);
sheyda_assert( is_wp_error( $cycle ), 'Circular dependency was not detected.' );

echo "Phase 2 component/condition tests passed\n";
