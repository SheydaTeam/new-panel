<?php

require_once dirname( __DIR__ ) . '/Libs/vendor/autoload.php';

foreach ( array(
	'esc_html' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'esc_attr' => function ( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); },
	'sanitize_text_field' => function ( $value ) { return trim( (string) $value ); },
) as $function => $callback ) {
	if ( ! function_exists( $function ) ) {
		$GLOBALS['__sheyda_phase5_' . $function] = $callback;
		eval( 'function ' . $function . '( $a = null, $b = null ) { return call_user_func_array( $GLOBALS["__sheyda_phase5_' . $function . '"], func_get_args() ); }' );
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
	function is_wp_error( $thing ) { return $thing instanceof \WP_Error; }
}

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Form\Form;
use Sheyda\Panel\Components\ComponentRegistry;
use Sheyda\Panel\Components\InputComponent;
use Sheyda\Panel\Components\SwitchComponent;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Debug\DebugDiagnostics;
use Sheyda\Panel\Documentation\DocumentationGenerator;
use Sheyda\Panel\DynamicTags\DynamicTagRegistry;
use Sheyda\Panel\MetaBox\MetaBoxExtension;

function phase5_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$application = Application::instance();
$application->init();

$standalone_engine = $application->component_engine();
$standalone_html = $standalone_engine->render(
	'input',
	array(
		'id' => 'standalone_title',
		'name' => 'standalone_title',
		'label' => 'Standalone',
		'value' => 'No Panel Option',
	),
	array( 'mode' => 'standalone' )
);
phase5_assert( strpos( $standalone_html, 'No Panel Option' ) !== false, 'Standalone Component rendering failed.' );

$registry = new ComponentRegistry();
$registry->register( 'input', InputComponent::class );
$registry->register( 'switch', SwitchComponent::class );
$form = new Form( $registry );
$form->add_component( 'input', array( 'id' => 'title', 'label' => 'Title', 'default' => '' ) );
$form->add_component( 'switch', array( 'id' => 'enabled', 'label' => 'Enabled', 'default' => false ) );
$form_html = $form->render( array( 'title' => 'Form value', 'enabled' => true ) );
phase5_assert( strpos( $form_html, 'Form value' ) !== false, 'Form foundation did not render a registered Component.' );
$processed = $form->process( array( 'title' => 'Saved', 'enabled' => '1' ) );
phase5_assert( $processed['success'] === true, 'Form processing did not reuse validation contracts.' );
phase5_assert( $processed['values']['enabled'] === true, 'Form switch value was not normalized.' );

$application->extensions()->register(
	'test_extension',
	function ( $value ) {
		return 'extended:' . $value;
	}
);
phase5_assert(
	'extended:application' === $application->extensions()->invoke( 'test_extension', array( 'application' ) ),
	'Extension registry invocation failed.'
);
$dynamic_tags = new DynamicTagRegistry();
$dynamic_tags->register( 'site_name', function () { return 'Example'; } );
phase5_assert( 'Example' === $dynamic_tags->invoke( 'site_name' ), 'Dynamic Tag foundation failed.' );

$metabox = new MetaBoxExtension();
$context = $metabox->create_context( 42 );
phase5_assert( 42 === $context['post_id'] && 'metabox' === $context['mode'], 'Meta Box foundation context failed.' );

$panel = new Panel(
	array(
		'name' => 'phase5_test',
		'page_title' => 'Phase 5',
		'menu_title' => 'Phase 5',
		'menu_slug' => 'phase5-test',
	)
);
$section = $panel->add_section( array( 'id' => 'general', 'label' => 'General' ) );
$page = $section->add_page( array( 'id' => 'settings', 'type' => 'automatic', 'title' => 'Settings' ) );
$page->add_component( 'input', array( 'id' => 'title', 'label' => 'Title', 'default' => '' ) );

$diagnostics = DebugDiagnostics::panel( $panel );
phase5_assert( 'phase5_test' === $diagnostics['panel'], 'Debug Panel diagnostics failed.' );
$component_diagnostics = DebugDiagnostics::component( 'input', $application->component_registry() );
phase5_assert( $component_diagnostics['registered'] === true, 'Debug Component diagnostics failed.' );

$documentation = DocumentationGenerator::panel( $panel );
phase5_assert( strpos( $documentation, '# phase5_test' ) === 0, 'Documentation generator failed.' );

echo "Phase 5 extensibility tests passed\n";
