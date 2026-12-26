<?php
/**
 * Exercise production APIs and native Options in a disposable WP request.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Panel;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Examples\ReadingDensity;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Storage\Reset;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 ); }
define( 'WP_ADMIN', true );
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 ); }
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/admin.php';
set_current_screen( 'toplevel_page_mixed-test' );
$count   = 0;
$check   = static function ( $ok, $message ) use ( &$count ) {
	if ( ! $ok ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
		throw new \RuntimeException( $message ); }
	++$count;
};
$p       = Application::instance()->panel_manager()->get( 'Mixed' );
$general = $p->get_page( 'general' );
$check( $p->get_section( 'main' )->get_page( 'general' ) === $general && null === $p->get_section( 'other' )->get_page( 'general' ), 'Page ownership' );
$check( 'child' === $general->get_component_definition( 'child' )->get_args()['id'] && null === $general->get_component_definition( 'absent' ), 'nested lookup' );
$option_reads = 0;
$count_read   = static function ( $pre ) use ( &$option_reads ) {
	++$option_reads;
	return $pre;
};
add_filter( 'pre_option_sheyda_test_mixed', $count_read );
ob_start();
$p->render();
$html = ob_get_clean();
remove_filter( 'pre_option_sheyda_test_mixed', $count_read );
$check( 1 === $option_reads, 'one Automatic settings read while rendering all mixed Pages' );
$check( 1 === substr_count( $html, '<form ' ) && 1 === substr_count( $html, 'type="submit"' ) && 1 === substr_count( $html, 'name="nonce"' ), 'one form, nonce, Save' );
$check( 4 === substr_count( $html, '[__page_present]' ) && false !== strpos( $html, 'name="client_note"' ) && false !== strpos( $html, 'Client value' ), 'all Page markers and custom content' );
$check( 1 === substr_count( $html, 'data-type="transfer"' ) && 1 === substr_count( $html, 'data-destination="@transfer"' ) && 4 === count( $p->get_pages() ), 'one built-in transfer destination outside registered settings' );
preg_match_all( '/\sid="([^"]+)"/', $html, $ids );
$check( count( $ids[1] ) === count( array_unique( $ids[1] ) ), 'unique document IDs' );
$check( false === get_option( 'sheyda_test_mixed' ), 'render does not initialize settings' );
$writes = 0;
$css    = 0;
foreach ( array( 'add_option_sheyda_test_mixed', 'update_option_sheyda_test_mixed' ) as $hook ) {
	add_action(
		$hook,
		static function () use ( &$writes ) {
			++$writes;
		}
	);
}
add_action(
	'sheyda/panel/Mixed/css/changed',
	static function () use ( &$css ) {
		++$css;
	}
);
$processor            = $p->submission_processor();
$marker               = array( '__page_present' => '1' );
$payload              = array(
	'general' => $marker + array(
		'title'       => 'Brand',
		'on'          => '0',
		'_page_parts' => array( 'group' => '0' ),
		'color'       => 'override',
	),
	'custom'  => $marker + array( 'arbitrary_unknown' => array( 1, 2 ) ),
	'details' => $marker + array( 'email' => 'bad' ),
	'about'   => $marker,
);
$_POST['client_note'] = wp_slash( "client's edit" );
$report               = $processor->submit( $payload );
$check( ! $report['success'] && $report['partial'] && 4 === count( $report['pages'] ), 'partial success' );
$check(
	array( 'saved', 'failed', 'saved', 'skipped' ) === array_map(
		static function ( $id ) use ( $report ) {
			return $report['pages'][ $id ]['status'];
		},
		array( 'general', 'details', 'custom', 'about' )
	),
	'independent results'
);
$check( 'email' === $report['pages']['details']['errors'][0]['field_path'], 'field error path' );
$stored = get_option( 'sheyda_test_mixed' );
$check( 1 === $writes && 1 === $css && ! isset( $stored['custom'] ) && ! isset( $stored['details'] ) && 'Brand' === $stored['general']['title'], 'single Option write and scoped CSS invalidation' );
$check( true === $stored['general']['_page_parts']['group'] && 'blue' === $stored['general']['color'], 'hidden Part protects Toggle and children' );
$check( "client's edit" === get_option( 'sheyda_test_client' ), 'Client controls raw value handling' );
$check( $stored['__sheyda_panel_meta']['language_initialized'], 'language initialized' );
$report = $processor->submit( array( 'general' => $payload['general'] ) );
$check( 'unchanged' === $report['pages']['general']['status'] && 'skipped' === $report['pages']['custom']['status'] && 1 === $writes && 1 === $css, 'unchanged and unsubmitted' );
foreach ( array(
	'false'  => 'invalid_callback_result',
	'throw'  => 'callback_failed',
	'reject' => 'client_error',
) as $raw => $code ) {
	$_POST['client_note'] = $raw;
	$r                    = $processor->submit( array( 'custom' => $marker ) );
	$check( $code === $r['pages']['custom']['errors'][0]['code'] && false === strpos( wp_json_encode( $r ), 'never-show-secret' ), 'callback failure ' . $code );
}
$check( is_wp_error( $processor->submit( array( 'absent' => $marker ) ) ) && is_wp_error( $processor->submit( array( 'custom' => array() ) ) ), 'reject forged Pages/markers' );
$payload['general']['on']    = '1';
$payload['details']['email'] = 'valid@example.org';
$before                      = $writes;
$report                      = $processor->submit(
	array_intersect_key(
		$payload,
		array(
			'general' => 1,
			'details' => 1,
		)
	)
);
$stored                      = get_option( 'sheyda_test_mixed' );
$check( $report['success'] && $writes === $before + 1 && false === $stored['general']['_page_parts']['group'] && 'blue' === $stored['general']['color'] && 1 === $css, 'two accepted Pages, one write, off Toggle protects child' );
$reset    = new Reset( $p );
$old_keys = array_keys( $stored['general']['rows'] );
$check(
	true === $reset->run(
		array(
			'scope'   => 'component',
			'page_id' => 'general',
			'id'      => 'rows',
		)
	),
	'reset Repeater'
);
$rows = get_option( 'sheyda_test_mixed' )['general']['rows'];
$check( count( $rows ) === 1 && array_keys( $rows ) !== $old_keys && wp_is_uuid( key( $rows ), 4 ) && 'seed' === current( $rows )['child'], 'fresh default row UUID and values' );
$check(
	true === $reset->run(
		array(
			'scope'   => 'component',
			'page_id' => 'general',
			'id'      => 'title',
		)
	) && 'Original' === get_option( 'sheyda_test_mixed' )['general']['title'],
	'Reset default outranks initial value'
);
$check(
	true === $reset->run(
		array(
			'scope'   => 'part',
			'page_id' => 'general',
			'id'      => 'group',
		)
	) && ! isset( get_option( 'sheyda_test_mixed' )['general']['_page_parts']['group'] ),
	'Part reset restores Toggle'
);
$check(
	true === $reset->run(
		array(
			'scope' => 'section',
			'id'    => 'other',
		)
	) && ! isset( get_option( 'sheyda_test_mixed' )['details'] ) && get_option( 'sheyda_test_client' ) === "client's edit",
	'Section resets only Automatic Pages'
);
$check(
	is_wp_error(
		$reset->run(
			array(
				'scope'   => 'page',
				'page_id' => 'custom',
			)
		)
	),
	'Custom reset stays outside framework'
);
$check(
	true === $reset->run(
		array(
			'scope'   => 'page',
			'page_id' => 'general',
		)
	) && true === $reset->run( array( 'scope' => 'panel' ) ),
	'Page and Panel Reset'
);
$general->add_component( 'divider', array( 'id' => 'duplicate' ) );
$general->get_part( 'group' )->add_component( 'input', array( 'id' => 'duplicate' ) );
$general->add_component( 'divider', array() );
$check( null === $general->get_component_definition( 'duplicate' ) && $general->get_component_definition( 'title' ) && count( $p->notices()['general'] ) >= 2, 'duplicate/missing Components scoped to affected Page' );
ob_start();
$p->render();
$html = ob_get_clean();
$check( substr_count( $html, 'Duplicate Component ID' ) >= 2, 'notices at Panel and Page' );
$uuids          = array( wp_generate_uuid4(), wp_generate_uuid4() );
$reverse        = array_reverse( $uuids );
$round_trip     = $processor->submit(
	array(
		'general' => $marker + array(
			'rows'                 => array(
				$uuids[0] => array( 'child' => 'first' ),
				$uuids[1] => array( 'child' => 'second' ),
			),
			'__sheyda_panel_order' => array( 'rows' => array( 'order' => wp_json_encode( $reverse ) ) ),
		),
	)
);
$persisted_rows = get_option( 'sheyda_test_mixed' )['general']['rows'];
$check( $round_trip['success'] && array_keys( $persisted_rows ) === $reverse && 'first' === $persisted_rows[ $uuids[0] ]['child'], 'submitted row identity and sort order survive Option round trip' );
$ambiguous = $processor->submit( array( 'general' => $marker + array( 'duplicate' => 'ambiguous' ) ) );
$check( 'failed' === $ambiguous['pages']['general']['status'] && get_option( 'sheyda_test_mixed' )['general']['rows'] === $persisted_rows, 'forged ambiguous field fails its Page and preserves the accepted sibling data' );
$file     = $p->transfer()->export();
$document = json_decode( $file['json'], true );
$check( ! isset( $document['settings']['general']['duplicate'] ) && ! isset( get_option( 'sheyda_test_mixed' )['general']['duplicate'] ), 'ambiguous Page and Part field excluded from save and export' );
$document['settings']['general']['duplicate'] = 'ignore';
$document['settings']['general']['title']     = 'Valid sibling';
$json             = wp_json_encode( $document );
$transfer_preview = $p->transfer()->preview( $json, $file['filename'] );
$applied          = $p->transfer()->apply( $json, $file['filename'], array(), $transfer_preview['receipt'] );
$after            = get_option( 'sheyda_test_mixed' )['general'];
$check( ! is_wp_error( $applied ) && in_array( array( 'general', 'duplicate' ), array_column( $transfer_preview['skipped'], 'path' ), true ) && ! isset( $after['duplicate'] ) && 'Valid sibling' === $after['title'], 'ambiguous field skipped in preview and apply while valid sibling persists' );
$custom_only = new Panel(
	array(
		'name'         => 'CustomOnly',
		'options_name' => 'sheyda_test_custom_only',
	)
);
$only        = $custom_only->add_section(
	array(
		'id'    => 's',
		'label' => 'Section',
	)
);
$only->add_page(
	array(
		'id'              => 'only',
		'type'            => 'custom',
		'title'           => 'Only',
		'render_callback' => static function () {
			return '<form>bad</form>';
		},
	)
);
ob_start();
$custom_only->render();
$html = ob_get_clean();
$check( 1 === substr_count( $html, '<form' ) && false !== strpos( $html, 'could not render' ), 'nested Client form rejected' );
$check( false === strpos( $html, '@transfer' ), 'Custom-only Panel without transfer support omits the page and link' );
add_filter( 'sheyda/panel/CustomOnly/transfer/export', '__return_empty_array' );
ob_start();
$custom_only->render();
$extended = ob_get_clean();
remove_filter( 'sheyda/panel/CustomOnly/transfer/export', '__return_empty_array' );
$check( false !== strpos( $extended, 'data-type="transfer"' ) && false !== strpos( $extended, 'data-destination="@transfer"' ), 'Custom export extension enables transfer navigation' );
$r = $custom_only->submission_processor()->submit( array( 'only' => $marker ) );
$check( 'skipped' === $r['pages']['only']['status'], 'Custom-only Panel needs no Option' );
$example = Application::instance()->panel_manager()->get( 'theme_brand' );
ob_start();
$example->render();
$example_html = ob_get_clean();
$appearance = $example->get_page( 'appearance' );
$check( array( 'identity', 'colors', 'logo', 'backgrounds' ) === array_keys( $appearance->get_parts() ), 'Appearance keeps the registration order of all Page Parts' );
$check(
	array(
		'brand_name'        => 'identity',
		'density'           => 'identity',
		'accent'            => 'colors',
		'brand_logo'        => 'logo',
		'background_images' => 'backgrounds',
	) === array_column( $appearance->get_component_definitions(), 'part_id', 'id' ),
	'Inline and fluent Components belong to their respective Parts'
);
foreach ( array( 'identity' => 'Reading density', 'colors' => 'Brand color', 'logo' => 'Brand logo', 'backgrounds' => 'Select backgrounds' ) as $part_id => $label ) {
	$check( preg_match( '~<section\b[^>]*data-part="' . $part_id . '"[^>]*>(.*?)</section>~s', $example_html, $part_html ) && false !== strpos( $part_html[1], $label ), 'Render the expected control inside ' . $part_id );
}
$check( 2 === count( $example->get_sections() ) && false !== strpos( $example_html, 'name="sheyda_panel_submission[pages][connection][theme_brand_note]"' ) && false !== strpos( $example_html, 'data-part="endpoint"' ), 'real mixed theme example renders during its normal lifecycle' );
$check( ReadingDensity::class === $example->components()->resolve( 'reading_density' ) && ! $p->components()->has( 'reading_density' ), 'Custom reading density type is registered only in the theme Panel' );
$check( preg_match( '~<div class="shp_select-container"[^>]*><select\b([^>]*name="sheyda_panel_submission\[pages\]\[appearance\]\[density\]"[^>]*)>(.*?)</select></div>~s', $example_html, $density_select ) && false !== strpos( $density_select[1], 'class="sheyda-select"' ), 'Reading density uses the Panel Select container and named control' );
$check( 3 === substr_count( $density_select[2], '<option ' ) && preg_match( '~<option value="comfortable"[^>]*class="shp_select\s*"[^>]* selected\b~', $density_select[2] ), 'Reading density renders three Panel options with the declared default selected' );
$connection = $marker + array(
	'_page_parts'      => array( 'endpoint' => '0' ),
	'theme_brand_note' => 'Theme text',
);
$_POST['sheyda_panel_submission']['pages']['connection'] = $connection;
$example_report = $example->submission_processor()->submit(
	array(
		'appearance' => $marker + array(
			'brand_name'  => 'Display',
			'density'     => ' SPACIOUS ',
			'_page_parts' => array( 'identity' => '1', 'colors' => '0' ),
			'accent'      => '#123456',
		),
		'connection' => $connection,
	)
);
$check( $example_report['success'] && 'Display' === get_option( 'theme_brand_settings' )['appearance']['brand_name'] && 'Theme text' === get_option( 'theme_brand_connection' )['note'], 'example round-trip with two storage owners' );
$check( 'spacious' === get_option( 'theme_brand_settings' )['appearance']['density'], 'Automatic Page saves the canonical density key' );
$saved_appearance = get_option( 'theme_brand_settings' )['appearance'];
$check( $saved_appearance['_page_parts']['identity'] && ! $saved_appearance['_page_parts']['colors'] && '#123456' !== ( $saved_appearance['accent'] ?? null ), 'Disabled colors ignore submitted changes while identity saves independently' );
foreach ( array(
	'invalid_density'      => 'unknown',
	'invalid_density_type' => array( 'compact' ),
) as $error_code => $invalid_density ) {
	$result      = $example->submission_processor()->submit( array( 'appearance' => $marker + array( 'density' => $invalid_density ) ) );
	$field_error = $result['pages']['appearance']['errors'][0];
	$check( ! $result['success'] && $error_code === $field_error['code'] && 'density' === $field_error['field_path'] && 'spacious' === get_option( 'theme_brand_settings' )['appearance']['density'], 'Invalid density reports the field error and preserves the saved value' );
}

$override = static function ( $root, $name, $panel ) use ( $example ) {
	return $example === $panel && 'automatic-page' === $name ? __DIR__ . '/templates' : $root;
};
add_filter( 'sheyda/panel/theme_brand/template_root', $override, 10, 3 );
ob_start();
$example->render();
$overridden = ob_get_clean();
remove_filter( 'sheyda/panel/theme_brand/template_root', $override );
$check( false !== strpos( $overridden, 'data-client-template' ) && false !== strpos( $overridden, 'value="Display"' ) && false !== strpos( $overridden, 'theme_brand_note' ), 'override receives prepared content' );

$keep   = get_option( 'sheyda_test_mixed' );
$refuse = static function ( $next, $previous ) {
	return $previous;
};
add_filter( 'pre_update_option_sheyda_test_mixed', $refuse, 10, 2 );
$_POST['client_note'] = 'independent write';
$rejected             = $processor->submit(
	array(
		'details' => $marker + array( 'email' => 'new@example.org' ),
		'general' => $marker,
		'custom'  => $marker,
	)
);
remove_filter( 'pre_update_option_sheyda_test_mixed', $refuse );
$check( 'unchanged' === $rejected['pages']['general']['status'], 'unchanged persisted Page succeeds when a different write fails' );
$check( $rejected['partial'] && 'option_write_failed' === $rejected['pages']['details']['errors'][0]['code'] && 'saved' === $rejected['pages']['custom']['status'] && get_option( 'sheyda_test_mixed' ) === $keep && 'independent write' === get_option( 'sheyda_test_client' ), 'WordPress write failure and independent callback' );
$processor->submit( array( 'details' => $marker + array( 'email' => 'keep@example.org' ) ) );
$previous = get_option( 'sheyda_test_mixed' );
$rejected = $processor->submit( array( 'details' => $marker + array( 'email' => 'bad' ) ) );
$check( 'failed' === $rejected['pages']['details']['status'] && get_option( 'sheyda_test_mixed' ) === $previous, 'failed Page retains existing values' );

$language = static function () {
	return 'fa_IR';
};
add_filter( 'wpml_current_language', $language );
$snapshot = $p->storage()->snapshot( $p->storage()->languages()['current'] );
$check( ! $snapshot['exists'] && $previous === $snapshot['values'] && false === get_option( 'sheyda_test_mixed_fa_IR' ), 'language fallback read creates no Option' );
$ok    = $reset->run(
	array(
		'scope'   => 'component',
		'page_id' => 'details',
		'id'      => 'email',
	)
);
$local = get_option( 'sheyda_test_mixed_fa_IR' );
$check( true === $ok && ! isset( $local['details']['email'] ) && $local['general'] === $previous['general'] && 'fa_IR' === $local['__sheyda_panel_meta']['language'] && get_option( 'sheyda_test_mixed' ) === $previous, 'first scoped Reset initializes independent language and retains other settings' );
$ok = $reset->run( array( 'scope' => 'panel' ) );
$check( true === $ok && ! isset( $p->storage()->snapshot( 'fa_IR' )['values']['details']['email'] ) && get_option( 'sheyda_test_mixed' ) === $previous, 'whole alternate-language Reset remains independent' );
remove_filter( 'wpml_current_language', $language );

$general->add_component(
	'input',
	array(
		'id'      => 'same_default',
		'default' => 'same',
		'value'   => 'same',
	)
);
$display = $general->add_component(
	'divider',
	array(
		'id'    => 'visual',
		'value' => 'unused',
	)
);
$general->add_component(
	'repeater',
	array(
		'id'     => 'empty_rows',
		'min'    => 2,
		'fields' => array(
			array(
				'id'   => 'element',
				'type' => 'input',
			),
		),
	)
);
$general->add_component(
	'repeater',
	array(
		'id'      => 'outer',
		'fields'  => array(
			array(
				'id'     => 'inner',
				'type'   => 'repeater',
				'fields' => array(
					array(
						'id'   => 'leaf',
						'type' => 'input',
					),
				),
			),
		),
		'default' => array( array( 'inner' => array( array( 'leaf' => 'nested' ) ) ) ),
	)
);
$ok    = $reset->run(
	array(
		'scope'   => 'page',
		'page_id' => 'general',
	)
);
$first = get_option( 'sheyda_test_mixed' )['general'];
$check( ! is_wp_error( $display ) && ! array_key_exists( 'visual', $first ), 'display-only fields never acquire a stored Reset value' );
$check( true === $ok && array() === $first['empty_rows'], 'Reset preserves empty Repeater below min' );
$ok     = $reset->run(
	array(
		'scope'   => 'component',
		'page_id' => 'general',
		'id'      => 'outer',
	)
);
$second = get_option( 'sheyda_test_mixed' )['general']['outer'];
$inner  = current( $second )['inner'];
$check( true === $ok && wp_is_uuid( key( $second ), 4 ) && wp_is_uuid( key( $inner ), 4 ) && key( $second ) !== key( $first['outer'] ) && key( $inner ) !== key( current( $first['outer'] )['inner'] ) && 'nested' === current( $inner )['leaf'], 'nested default rows receive new persistent UUIDs' );
$check( ! array_key_exists( 'same_default', $first ), 'Reset removes redundant initial value equal to default' );
$reset_path = array( 'outer', key( $second ), 'inner', key( $inner ), 'leaf' );
$ok         = $reset->run(
	array(
		'scope'   => 'component',
		'page_id' => 'general',
		'id'      => 'leaf',
		'path'    => $reset_path,
	)
);
$stored_row = get_option( 'sheyda_test_mixed' )['general']['outer'][ $reset_path[1] ]['inner'][ $reset_path[3] ];
$check( true === $ok && ! array_key_exists( 'leaf', $stored_row ), 'individual nested Reset removes the leaf and preserves both row identities' );
$check( null === $p->get_page( array() ) && null === $general->get_part( array() ) && null === $p->get_section( false ), 'invalid lookup shapes' );
$check(
	is_wp_error( $p->add_section( array( 'label' => 'Missing ID' ) ) ) && is_wp_error(
		$only->add_page(
			array(
				'id'    => 'bad.id',
				'type'  => 'automatic',
				'title' => 'Bad',
			)
		)
	) && is_wp_error( $general->add_part( array( 'id' => 'bad_part' ) ) ),
	'registration errors at Section, Page and Part levels'
);

$layout = $only->add_page(
	array(
		'id'              => 'layout',
		'type'            => 'custom',
		'title'           => 'Layout',
		'render_callback' => static function ( $panel ) {
			$render = static function () use ( $panel ) {
				return $panel->render_component(
					'input',
					array(
						'id'    => 'twice',
						'value' => 'once',
					)
				);
			};
			$part = static function () use ( $panel ) {
				return $panel->render_page_part(
					'placed',
					static function () {
						return 'only-once';
					},
					array( 'value' => true )
				);
			};
			return $render() . $render() . $part() . $part();
		},
	)
);
$layout->add_part(
	array(
		'id'       => 'placed',
		'title'    => 'Placed',
		'subtitle' => '',
		'icon'     => 'dashicons-admin-site',
		'toggle'   => true,
	)
);
ob_start();
$custom_only->render();
$placed = ob_get_clean();
$check( 1 === substr_count( $placed, 'value="once"' ) && 1 === substr_count( $placed, 'only-once' ) && 2 === substr_count( $placed, 'Duplicate Component placement' ) && 2 === substr_count( $placed, 'Duplicate Page Part placement' ), 'duplicate placements excluded and explained at both levels' );

$only->add_page(
	array(
		'id'              => 'bad_submit',
		'type'            => 'custom',
		'title'           => 'Bad submit',
		'render_callback' => static function () {
			return '<button>Independent Save</button>';
		},
	)
);
ob_start();
$custom_only->render();
$invalid_html = ob_get_clean();
$check( false === strpos( $invalid_html, 'Independent Save' ) && preg_match( '/name="[^"]+\[bad_submit\]\[__page_present\]" value="1"\s+disabled/', $invalid_html ), 'invalid Client submit control cannot participate in shared form' );

require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
$bar = new \WP_Admin_Bar();
$p->admin_bar( $bar );
$check( null !== $bar->get_node( 'sheyda-panel-Mixed' ), 'admin bar enabled for capable user' );
wp_set_current_user( 0 );
$bar = new \WP_Admin_Bar();
$p->admin_bar( $bar );
$check( ! $bar->get_node( 'sheyda-panel-Mixed' ), 'admin bar capability enforced' );
wp_set_current_user( 1 );
$submenu_panel = new Panel(
	array(
		'name'        => 'Submenu',
		'menu_parent' => 'options-general.php',
	)
);
$submenu_panel->register_menu();
$check( in_array( 'submenu', array_column( $GLOBALS['submenu']['options-general.php'], 2 ), true ), 'register under configured WordPress parent' );
add_filter( 'wp_doing_ajax', '__return_true' );
\Sheyda\Panel\Panel\Ajax\PanelActions::register();
$check( has_action( 'wp_ajax_sheyda_panel_save' ) && ! has_action( 'wp_ajax_nopriv_sheyda_panel_save' ) && \Sheyda\Panel\AJAXFactory::unregister( 'panel_save' ) && ! has_action( 'wp_ajax_sheyda_panel_save' ), 'factory registers authenticated hook and removes it' );
remove_filter( 'wp_doing_ajax', '__return_true' );

$general->add_component(
	'input',
	array(
		'id'                  => 'memo',
		'input_type'          => 'password',
		'validation_callback' => static function ( $value ) {
			return new \WP_Error( $value, $value );
		},
	)
);
$protected    = $processor->submit( array( 'general' => $marker + array( 'memo' => 'PrivateFixtureValue' ) ) );
$field_errors = array_column( $protected['pages']['general']['errors'], null, 'field_path' );
$check( 'validation_failed' === ( $field_errors['memo']['code'] ?? null ) && false === strpos( wp_json_encode( $protected ), 'PrivateFixtureValue' ), 'protected input error redacts callback code and message at a neutral logical path' );

$client_calls = 0;
$opaque       = $only->add_page(
	array(
		'id'              => 'opaque',
		'type'            => 'custom',
		'title'           => 'Opaque',
		'render_callback' => static function () {
			return '';
		},
		'save_callback'   => static function () {
			return new \WP_Error(
				'ClientPrivateFixture',
				'ClientPrivateFixture',
				array(
					'component_id' => 'memo',
					'reason'       => 'ClientPrivateFixture',
				)
			);
		},
	)
);
$trap         = static function () use ( &$client_calls ) {
	++$client_calls;
	return false;
};
$opaque->add_component(
	'input',
	array(
		'id'                  => 'memo',
		'input_type'          => 'password',
		'sanitize_callback'   => $trap,
		'validation_callback' => $trap,
	)
);
$raw = array(
	'memo'         => 'ClientPrivateFixture',
	'unregistered' => array( 'owned' => 'by Client' ),
);
$r   = $custom_only->submission_processor()->submit( array( 'opaque' => $marker + $raw ) );
$check( 'failed' === $r['pages']['opaque']['status'] && 'memo' === $r['pages']['opaque']['errors'][0]['field_path'] && false === strpos( wp_json_encode( $r ), 'ClientPrivateFixture' ), 'Custom error for registered protected Component uses a safe reason and code' );
$check( 0 === $client_calls && false === get_option( $custom_only->get_args()['options_name'] ), 'Custom values bypass framework sanitizer, validator and Option' );

delete_option( 'sheyda_test_mixed' );
delete_option( 'sheyda_test_client' );
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI test report.
echo "Panel Engine: $count WordPress assertions passed\n";
