<?php
namespace Sheyda\Panel\Tests;

require_once dirname( __DIR__ ) . '/Libs/vendor/autoload.php';

use Sheyda\Panel\Components\AbstractComponent;
use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Core\Hooks;
use Sheyda\Panel\Core\Exceptions\DuplicateRegistrationException;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;
use Sheyda\Panel\Panel\Panel;

class TestTextComponent extends AbstractComponent {

	public function get_type(): string {
		return 'text';
	}

	public function render( array $args, $value, array $context = array() ): string {
		return '<input value="' . (string) $value . '">';
	}
}

class TestExtendedTextComponent extends TestTextComponent {}

function assert_true( $condition, $message ) {
	if ( ! $condition ) {
		throw new \RuntimeException( $message );
	}
}

function run_phase1_tests() {
	$application = Application::instance();
	$first = $application->init();
	assert_true( $application->is_initialized(), 'Application did not initialize.' );
	assert_true( $application->init() === $first, 'Application initialization was not idempotent.' );

	$registry = $application->component_registry();
	$registry->register( 'text', TestTextComponent::class );
	assert_true( $registry->resolve( 'text' ) === TestTextComponent::class, 'Global Registry lookup failed.' );

	$panel_a = new Panel(
		array(
			'name' => 'test_panel',
			'page_title' => 'Test',
			'menu_title' => 'Test',
			'menu_slug' => 'test-panel',
		)
	);
	$panel_a->components()->extend( 'text', TestExtendedTextComponent::class );
	assert_true(
		$panel_a->components()->resolve( 'text') === TestExtendedTextComponent::class,
		'Panel-local override did not take precedence.'
	);
	assert_true(
		$registry->resolve( 'text' ) === TestTextComponent::class,
		'Panel-local override mutated the global registry.'
	);

	$panel_b = new Panel(
		array(
			'name' => 'test_panel',
			'page_title' => 'Duplicate',
			'menu_title' => 'Duplicate',
			'menu_slug' => 'test-panel-duplicate',
		)
	);
	$result = $application->panel_manager()->register( $panel_a );
	assert_true( $result === $panel_a, 'First Panel registration failed.' );
	$result = $application->panel_manager()->register( $panel_b );
	assert_true( false === $result, 'Duplicate Panel name was silently accepted.' );
	assert_true(
		$application->panel_manager()->get( 'test_panel' ) === $panel_a,
		'Duplicate registration replaced the original Panel.'
	);
	assert_true(
		count( $application->panel_manager()->get_duplicate_conflicts() ) === 1,
		'Duplicate Panel conflict was not recorded.'
	);

	$section = $panel_a->add_section(
		array(
			'id' => 'general',
			'label' => 'General',
		)
	);
	$page = $section->add_page(
		array(
			'id' => 'settings',
			'type' => 'automatic',
			'title' => 'Settings',
		)
	);
	$definition = $page->add_component(
		'text',
		array(
			'id' => 'title',
			'label' => 'Title',
		)
	);
	assert_true( $definition->get_id() === 'title', 'Page Component registration failed.' );

	try {
		$page->add_component( 'text', array( 'id' => 'title', 'label' => 'Duplicate' ) );
		throw new \RuntimeException( 'Duplicate Component id was silently accepted.' );
	} catch ( InvalidArgumentException $exception ) {
		assert_true( false !== strpos( $exception->getMessage(), 'Duplicate Component id' ), 'Duplicate Component error is unclear.' );
	}

	$renderer = $application->renderer();
	$template = dirname( __DIR__ ) . '/Drafts/component-base.html';
	$html = $renderer->render( $template, array() );
	assert_true( false !== strpos( $html, 'shp_component-wrap' ), 'Template renderer failed.' );

	$hooks = Hooks::instance();
	assert_true( $hooks === $application->hooks(), 'Hooks singleton was not shared.' );
	assert_true( $hooks->apply_filters( 'sheyda/panel/test_filter', 'original' ) === 'original', 'Hook filter wrapper did not preserve value.' );

	echo "Phase 1 core tests passed\n";
}

run_phase1_tests();
