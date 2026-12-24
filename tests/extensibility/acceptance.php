<?php
/**
 * Exercise independent consumers, debug metadata and Client examples in a disposable site.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Extensibility;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Debug\Inspector;
use Sheyda\Panel\Examples\BrandInput;
use Sheyda\Panel\Examples\PluginPanel;
use Sheyda\Panel\Examples\PostCredit;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 );
}
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
define( 'WP_ADMIN', true );
define( 'SHEYDA_PANEL_TEST_I18N', true );
if ( 'debug-off' === ( $argv[2] ?? '' ) ) {
	define( 'SHEYDA_DEV', false );
}
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
$count        = 0;
$check        = static function ( $ok, string $message ) use ( &$count ) {
	if ( ! $ok ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
		throw new \RuntimeException( $message );
	}
	++$count;
};
$app          = Application::instance();
$theme        = $app->panel_manager()->get( 'theme_brand' );
$plugin_panel = $app->panel_manager()->get( 'plugin_delivery' );
$check( $theme && $plugin_panel, 'Both normal plugin and theme lifecycles registered their Panel' );
$check( 'Translated brand settings' === $theme->get_args()['page_title'], 'Theme Panel registration uses the active WordPress translation catalog at init' );
if ( ! SHEYDA_DEV ) {
	$check( 'debug_unavailable' === Inspector::page( $theme, 'appearance' )->get_error_code(), 'Disabled inspector rejects administrator access' );
	echo "Phase 5: debug-disabled administrator check passed\n";
	exit;
}
$option_io = array();
$spy       = static function ( $value, $name ) use ( &$option_io ) {
	if ( preg_match( '/^(theme_brand_settings|sheyda_test_mixed)(_|$)/', $name ) ) {
		$option_io[] = $name;
	}
	return $value;
};
foreach ( array( 'theme_brand_settings', 'sheyda_test_mixed' ) as $option_name ) {
	add_filter( 'pre_option_' . $option_name, $spy, 10, 2 );
}
get_option( 'theme_brand_settings' );
$check( array( 'theme_brand_settings' ) === $option_io, 'Panel Option read spy observes native WordPress reads' );
$option_io = array();
foreach ( array( 'added_option', 'updated_option', 'deleted_option' ) as $event_hook ) {
	add_action(
		$event_hook,
		static function ( $name ) use ( &$option_io ) {
			if ( preg_match( '/^(theme_brand_settings|sheyda_test_mixed)(_|$)/', $name ) ) {
				$option_io[] = $name;
			}
		}
	);
}
$single = $app->component_engine()->render(
	'input',
	array(
		'id'    => 'standalone',
		'name'  => 'profile[name]',
		'value' => 'Caller',
	)
);
$check( false !== strpos( $single, 'name="profile[name]"' ) && false !== strpos( $single, 'value="Caller"' ), 'Standalone name and value' );
$form  = $app->form( 'first' );
$other = $app->form( 'second' );
try {
	$app->form( 'invalid.id' );
	$check( false, 'Invalid Form identity accepted' );
} catch ( RegistrationException $error ) {
	$check( true, 'Invalid Form rejected' );
}
$form->components()->extend( 'input', BrandInput::class );
$check( $form->components()->resolve( 'input' ) === BrandInput::class && $other->components()->resolve( 'input' ) === $app->components()->resolve( 'input' ) && $other->components()->resolve( 'input' ) !== BrandInput::class, 'Form-local extension isolation' );
$check( $theme->components()->resolve( 'input' ) === BrandInput::class && $plugin_panel->components()->resolve( 'input' ) !== BrandInput::class, 'Panel-local extension isolation' );
$fields = $form->fields();
$fields->register(
	'switch',
	array(
		'id'      => 'deliver',
		'default' => true,
	)
);
$fields->register(
	'input',
	array(
		'id'         => 'address',
		'input_type' => 'email',
		'name'       => 'client[email]',
		'value'      => 'field@example.org',
		'conditions' => array(
			'name'     => 'deliver',
			'operator' => '===',
			'value'    => true,
		),
	)
);
$fields->register(
	'input',
	array(
		'id'         => 'zero',
		'input_type' => 'number',
		'default'    => 12,
	)
);
$fields->register(
	'input',
	array(
		'id'      => 'blank',
		'default' => 'fallback',
	)
);
$fields->register(
	'input',
	array(
		'id'      => 'nil',
		'default' => 'fallback',
	)
);
$values = array(
	'deliver' => false,
	'address' => 'kept@example.org',
	'zero'    => 0,
	'blank'   => '',
	'nil'     => null,
);
$html   = $form->render( $values );
$check( false !== strpos( $html, 'name="client[email]"' ) && false !== strpos( $html, 'theme-brand-input' ) && false !== strpos( $html, 'value="kept@example.org"' ) && false === strpos( $html, 'value="field@example.org"' ), 'Caller tree precedes field values and uses local renderer' );
$check( false !== strpos( $html, 'value="0"' ) && false === strpos( $html, 'value="fallback"' ) && false === strpos( $html, '<form' ), 'Falsy caller values and inner controls' );
preg_match_all( '/<div [^>]*data-sheyda-component="([^"]+)"[^>]*>/', $html, $wrappers, PREG_SET_ORDER );
$hidden = false;
foreach ( $wrappers as $wrapper ) {
	$meta = json_decode( html_entity_decode( $wrapper[1], ENT_QUOTES, 'UTF-8' ), true );
	if ( array( 'address' ) === $meta['path'] ) {
		$hidden = (bool) preg_match( '/\shidden(?:\s|>)/', $wrapper[0] );
	}
}
$check( $hidden, 'Standalone Condition hides the initial control' );
$other->fields()->register( 'input', array( 'id' => 'address' ) );
preg_match_all( '/\sid="([^"]+)"/', $html, $ids );
preg_match_all( '/\sid="([^"]+)"/', $other->render(), $other_ids );
$check( $ids[1] && $other_ids[1] && ! array_intersect( $ids[1], $other_ids[1] ), 'Different Form instances have distinct DOM IDs' );
$check(
	$form->process(
		array(
			'deliver' => '0',
			'client'  => array( 'email' => 'invalid' ),
		),
		$values
	) === $values,
	'Protected field and missing falsy values are preserved'
);
$result = $form->process(
	array(
		'deliver' => '1',
		'client'  => array( 'email' => 'reader@example.org' ),
	),
	$values
);
$check( true === $result['deliver'] && 'reader@example.org' === $result['address'] && ! isset( $result['client'] ), 'Accepted controller and name to logical path mapping' );
$invalid = $form->process(
	array(
		'deliver' => '1',
		'client'  => array( 'email' => 'invalid' ),
	),
	$values
);
$check( is_wp_error( $invalid ) && 'address' === $invalid->get_error_data()['field_path'], 'Structured validation failure' );
$check( is_wp_error( $form->process( array( 'foreign' => 1 ) ) ), 'Unknown submitted controls rejected' );
$other->fields()->modify( 'address', array( 'label' => 'New title' ) );
$check( false !== strpos( $other->render(), '>New title</label>' ), 'Modified Form definition renders in its own scope' );
$other->fields()->remove( 'address' );
$check( '' === $other->render() && null === $other->fields()->get( 'address' ), 'Removal affects only the consuming Form' );
$asset = array(
	'id'               => 'icons',
	'file_url'         => 'assets/css/components.min.css',
	'enqueue_frontend' => true,
);
$other->fields()->register( 'icon_picker', $asset );
$other->render();
$before = $app->assets()->records();
$app->component_engine()->render( 'icon_picker', $asset );
$check( 1 === count( $before ) && $app->assets()->records() === $before, 'Form and standalone renderer collect the same opted-in asset exactly once' );
$check( $form->fields() === $fields && 0 === count( $app->form( 'first' )->fields()->all() ), 'Repeat factory call starts with an empty definition list' );

$fixture_post_id = wp_insert_post(
	array(
		'post_title'  => 'Fixture',
		'post_status' => 'draft',
	)
);
$fixture_post    = get_post( $fixture_post_id );
do_action( 'add_meta_boxes_post', $fixture_post );
ob_start();
do_meta_boxes( 'post', 'advanced', $fixture_post );
$box = ob_get_clean();
$check( false !== strpos( $box, 'name="sheyda_panel_example_credit[byline]"' ) && false !== strpos( $box, 'name="sheyda_panel_credit_nonce"' ), 'Native Meta Box rendered the Form and bound nonce' );
$_POST['sheyda_panel_example_credit'] = array( 'byline' => wp_slash( "<b>O'Reilly</b>" ) );
$_POST['sheyda_panel_credit_nonce']   = 'bad';
do_action( 'save_post_post', $fixture_post_id, $fixture_post, true );
$check( ! metadata_exists( 'post', $fixture_post_id, PostCredit::META ), 'Invalid nonce rejected' );
wp_set_current_user( 0 );
$_POST['sheyda_panel_credit_nonce'] = wp_create_nonce( 'sheyda-panel-credit-' . $fixture_post_id );
do_action( 'save_post_post', $fixture_post_id, $fixture_post, true );
$check( ! metadata_exists( 'post', $fixture_post_id, PostCredit::META ), 'Unauthenticated save rejected' );
wp_set_current_user( 1 );
$_POST['sheyda_panel_credit_nonce'] = wp_create_nonce( 'sheyda-panel-credit-' . $fixture_post_id );
do_action( 'save_post_post', $fixture_post_id, $fixture_post, true );
$check( "O'Reilly" === get_post_meta( $fixture_post_id, PostCredit::META, true ), 'Meta Box stored the sanitized unslashed value on its post' );
$check( array() === $option_io, 'Standalone, Form and Meta Box had zero Panel settings reads or writes' );
foreach ( array( 'theme_brand_settings', 'sheyda_test_mixed' ) as $option_name ) {
	remove_filter( 'pre_option_' . $option_name, $spy );
}

$check( 'unknown_page' === Inspector::page( $theme, 'absent' )->get_error_code(), 'Inspector rejects unknown Page' );
wp_set_current_user( 0 );
$check( 'debug_unavailable' === Inspector::page( $theme, 'appearance' )->get_error_code(), 'Inspector requires the Panel capability' );
wp_set_current_user( 1 );
$theme->get_page( 'appearance' )->add_component(
	'input',
	array(
		'id'         => 'api_token',
		'input_type' => 'password',
		'default'    => 'credential-default',
	)
);
$report = Inspector::page(
	$theme,
	'appearance',
	array(
		'accent'    => '#112233',
		'api_token' => 'credential-submitted',
	)
);
$check( $report['registered'] && BrandInput::class === $report['types']['input'] && 'enum' === $report['fields']['api_token']['schema']['input_type'], 'Reads effective registry and schema' );
$check(
	array(
		array(
			'responsive' => false,
			'properties' => array( 'color' ),
		),
	) === $report['rules'] && true === $report['states']['accent']['editable'],
	'Computed CSS and Condition metadata'
);
$check( ! preg_match( '/credential-default|credential-submitted|112233|\.brand/', wp_json_encode( $report ) ), 'No secret value, CSS selector or CSS value in report' );
$check( ! isset( Inspector::page( $theme, 'connection', array( 'url' => 'private' ) )['states'] ) && ! isset( Inspector::page( $theme, 'appearance' )['rules'] ), 'Custom and metadata-only reports do not evaluate a value tree' );
$outer  = wp_generate_uuid4();
$inner  = wp_generate_uuid4();
$rows   = array(
	'groups' => array(
		$outer => array(
			'items' => array(
				$inner => array(
					'enabled' => false,
					'target'  => '',
				),
			),
		),
	),
);
$report = Inspector::page( $theme, 'links', $rows );
$check( in_array( 'groups.*.items.*.enabled', $report['graph']['dependencies']['groups.*.items.*.target'], true ) && ! $report['states'][ "groups.$outer.items.$inner.target" ]['visible'], 'Nested Repeater graph and row-specific state' );
$app->assets()->collect( array( array( 'handle' => 'invalid' ) ) );
$check( in_array( 'invalid_asset', Inspector::page( $theme, 'links' )['asset_errors'], true ), 'Asset diagnostics' );

$cycle = $theme->get_section( 'tools' )->add_page(
	array(
		'id'    => 'cycle',
		'title' => 'Cycle',
		'type'  => 'automatic',
	)
);
foreach ( array(
	'first'  => 'second',
	'second' => 'first',
) as $reference_id => $ref ) {
	$cycle->add_component(
		'switch',
		array(
			'id'         => $reference_id,
			'conditions' => array(
				'name'     => $ref,
				'operator' => '===',
				'value'    => true,
			),
		)
	);
}
$cycle_graph = Inspector::page( $theme, 'cycle', array() )['graph'];
$check( 'circular_condition_dependency' === $cycle_graph['error'] && array( 'first', 'second', 'first' ) === $cycle_graph['cycles'][0], 'Inspector identifies the complete dependency cycle' );

ob_start();
$plugin_panel->render();
$view = ob_get_clean();
$check( false !== strpos( $view, 'name="sheyda_panel_submission[pages][delivery][note]"' ) && false !== strpos( $view, 'data-part="alerts"' ) && 1 === substr_count( $view, '<form ' ) && false !== strpos( $view, 'sheyda_panel_submission[pages][help][instructions]' ), 'Custom plugin Page, native controls, placed Part and Help Page' );
$save   = static function ( $notify, $recipient, $restore = false ) use ( $plugin_panel ) {
	$raw = array(
		'__page_present' => '1',
		'_page_parts'    => array( 'alerts' => '1' ),
		'notify'         => $notify,
		'recipient'      => $recipient,
		'note'           => 'Example',
		'restore'        => $restore ? '1' : '0',
	);
	$_POST['sheyda_panel_submission']['pages']['delivery'] = wp_slash( $raw );
	$help = array(
		'__page_present' => '1',
		'instructions'   => 'Deliver before noon',
	);
	$_POST['sheyda_panel_submission']['pages']['help'] = wp_slash( $help );
	return $plugin_panel->submission_processor()->submit(
		array(
			'delivery' => $raw,
			'help'     => $help,
		)
	);
};
$report = $save( '1', 'editor@example.org' );
$check( $report['success'] && 'saved' === $report['pages']['help']['status'] && 'Deliver before noon' === get_option( PluginPanel::HELP ) && 'editor@example.org' === get_option( PluginPanel::OPTION )['recipient'], 'Client save and HTML-only Page' );
$report = $save( '1', 'bad' );
$check( ! $report['success'] && 'recipient' === $report['pages']['delivery']['errors'][0]['field_path'], 'Client-owned errors map to recipient' );
$report = $save( '0', 'ignored@example.org' );
$check( $report['success'] && 'editor@example.org' === get_option( PluginPanel::OPTION )['recipient'], 'Explicit Custom evaluation preserves inactive value' );
$report = $save( '0', '', true );
$check( $report['success'] && PluginPanel::BASE === get_option( PluginPanel::OPTION ), 'Client-owned Reset' );
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI test report.
echo "Phase 5: $count checks passed\n";
