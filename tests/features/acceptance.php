<?php
/**
 * Phase 4 integration tests on native WordPress Options, cache and uploads.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Features;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Migration\MigrationException;
use Sheyda\Panel\Panel\ImportExport\UrlConverter;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 );
}
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
define( 'WP_ADMIN', true );
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/admin.php';
$count         = 0;
$check         = static function ( $ok, $label ) use ( &$count ) {
	if ( ! $ok ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
		throw new \RuntimeException( $label );
	}
	++$count;
};
$make          = static function ( array $overrides = array() ) {
	return new Panel(
		$overrides + array(
			'name'           => 'Transfer_A',
			'version'        => '1.5',
			'schema_version' => 3,
			'options_name'   => 'sheyda_feature_a',
		)
	);
};
$p             = $make();
$section       = $p->add_section(
	array(
		'id'    => 'main',
		'label' => 'Main',
	)
);
$settings_page = $section->add_page(
	array(
		'type'  => 'automatic',
		'id'    => 'general',
		'title' => 'General',
	)
);
$other         = $section->add_page(
	array(
		'type'            => 'custom',
		'id'              => 'client',
		'title'           => 'Client',
		'render_callback' => static function () {
			return '';
		},
	)
);
$part          = $settings_page->add_part(
	array(
		'id'       => 'brand',
		'title'    => 'Brand',
		'subtitle' => '',
		'icon'     => 'star',
		'toggle'   => true,
	)
);
$part->add_component(
	'input',
	array(
		'id'      => 'title',
		'default' => 'Base',
		'name'    => 'my_title',
		'label'   => 'Title',
		'i18n'    => array(
			'de_DE' => array(
				'label' => 'Titel',
				'id'    => 'wrong',
			),
		),
	)
);
$settings_page->add_component(
	'input',
	array(
		'id'         => 'password',
		'input_type' => 'password',
	)
);
$settings_page->add_component( 'input', array( 'id' => 'api_key' ) );
$settings_page->add_component(
	'input',
	array(
		'id'         => 'send_secret',
		'input_type' => 'password',
		'exportable' => true,
	)
);
$settings_page->add_component( 'input', array( 'id' => 'unmapped' ) );
$settings_page->add_component(
	'input',
	array(
		'id'         => 'mail',
		'input_type' => 'email',
	)
);
$settings_page->add_component(
	'repeater',
	array(
		'id'     => 'links',
		'fields' => array(
			array(
				'type' => 'input',
				'id'   => 'url',
			),
			array(
				'type' => 'input',
				'id'   => 'row_secret',
			),
		),
	)
);
$settings_page->add_component(
	'color',
	array(
		'id'       => 'brand_color',
		'selector' => '.card',
		'default'  => '#123',
		'css'      => array( 'color' => array( 'format' => 'color' ) ),
	)
);
$settings_page->add_component(
	'spinner',
	array(
		'id'       => 'width',
		'selector' => '.card',
		'default'  => 8,
		'css'      => array(
			'width' => array(
				'unit'       => 'px',
				'responsive' => array( '(max-width:600px)' => array( 'unit' => '%' ) ),
			),
		),
	)
);
$settings_page->add_component(
	'switch',
	array(
		'id'       => 'visible',
		'selector' => '.card',
		'css'      => array( 'opacity' => array() ),
	)
);
$settings_page->add_component(
	'multi_text',
	array(
		'id'       => 'dims',
		'selector' => '.card',
		'css'      => array(
			'margin-inline-start' => array(
				'source' => '0',
				'unit'   => 'em',
			),
		),
	)
);
$bad_css = false;
$settings_page->add_component(
	'input',
	array(
		'id'           => 'accent',
		'selector'     => '.card',
		'css'          => array( 'color' => array() ),
		'css_callback' => static function ( $v, $a, $ctx, $base ) use ( &$bad_css ) {
			if ( $bad_css ) {
				return new \WP_Error( 'fixture_error' );
			}
			if ( 'accent' !== $ctx['component_id'] || $base[0]['declarations']['color'] !== $v ) {
				throw new \LogicException();
			}
			return $base;
		},
	)
);
$settings_page->add_component(
	'input',
	array(
		'id'       => 'empty',
		'selector' => '.unused',
		'css'      => array( 'color' => array() ),
	)
);
$settings_page->add_component(
	'input',
	array(
		'id'       => 'confidential_note',
		'name'     => 'private_key',
		'selector' => '.card',
		'css'      => array( 'color' => array() ),
	)
);
$store = $p->storage();
$key   = $p->get_args()['options_name'];
$base  = array(
	'general'             => array( 'old' => 'old title' ),
	'__sheyda_panel_meta' => array( 'schema_version' => 1 ),
);
$check( null === $p->css()->current() && ! $store->snapshot( 'en_US' )['exists'] && false === get_option( $key ), 'fresh load creates no output' );
update_option( $key, $base );
$migration_order = array();
$writes          = 0;
add_action(
	'update_option_' . $key,
	static function () use ( &$writes ) {
		++$writes;
	}
);
$step2 = static function ( $v, $ctx ) use ( &$migration_order ) {
	$migration_order[]     = $ctx['target_schema_version'];
	$v['general']['title'] = $v['general']['old'];
	unset( $v['general']['old'] );
	return $v;
};
$p->add_migration( 2, $step2 );
try {
	$store->snapshot( 'en_US' );
	$check( false, 'missing migration accepted' );
} catch ( MigrationException $ex ) {
	$check( 0 === $writes && get_option( $key ) === $base && false !== strpos( $ex->getMessage(), '2 to 3' ), 'missing step rollback' );
}
$fail = true;
$p->add_migration(
	3,
	static function ( $v, $ctx ) use ( &$fail, &$migration_order ) {
		$migration_order[] = $ctx['target_schema_version'];
		if ( $fail ) {
			return new \WP_Error( 'bad', 'private diagnostic' );
		}
		$v['general']['width'] = 15;
		return $v;
	}
);
try {
	$store->snapshot( 'en_US' );
	$check( false, 'failed migration accepted' );
} catch ( MigrationException $ex ) {
	$check( 0 === $writes && get_option( $key ) === $base && false === strpos( $ex->getMessage(), 'private' ), 'failure retains original and protects diagnostic' );
}
$fail = false;
$deny = static function ( $proposed, $old ) {
	return $old;
};
add_filter( 'pre_update_option_' . $key, $deny, 10, 2 );
try {
	$store->snapshot( 'en_US' );
	$check( false, 'failed write accepted' );
} catch ( MigrationException $ex ) {
	$check( 0 === $writes && get_option( $key ) === $base, 'failed final write rollback' );
}
remove_filter( 'pre_update_option_' . $key, $deny );
$state = $store->snapshot( 'en_US' )['values'];
$check( 1 === $writes && array( 2, 3 ) === array_slice( $migration_order, -2 ) && ! isset( $state['general']['old'] ) && 'old title' === $state['general']['title'], 'retry sequential and one write' );
$meta = $state['__sheyda_panel_meta'];
$check( 3 === $meta['schema_version'] && '1.5' === $meta['panel_version'] && SHEYDA_PANEL_VERSION === $meta['framework_version'], 'distinct versions' );
$check( $state === $make( array( 'version' => '8' ) )->storage()->snapshot( 'en_US' )['values'] && 1 === $writes, 'equal schema with changed software does nothing' );
$older = $make( array( 'schema_version' => 1 ) );
try {
	$older->storage()->snapshot( 'en_US' );
	$check( false, 'implicit downgrade' );
} catch ( MigrationException $e ) {
	$check( false !== strpos( $e->getMessage(), 'newer' ) && 1 === $writes, 'explicit reverse required' );
}
$file_hook = 'sheyda/panel/Transfer_A/update/transition';
$missing   = static function ( $step, $from, $to ) {
	return array(
		'from' => $from,
		'to'   => $to,
		'file' => __DIR__ . '/absent.php',
	);
};
add_filter( $file_hook, $missing, 10, 3 );
try {
	$older->storage()->snapshot( 'en_US' );
	$check( false, 'missing file' );
} catch ( MigrationException $e ) {
	$check( get_option( $key ) === $state, 'missing selected file keeps Option' );
}
remove_filter( $file_hook, $missing );
// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Reverse migration fixture keeps the published callback signature.
$reverse = static function ( $step, $from, $to ) {
	return array(
		'from' => 3,
		'to'   => 1,
		'file' => __DIR__ . '/migration.php',
	);
};
add_filter( $file_hook, $reverse, 10, 3 );
$check( 'reverse' === $older->storage()->snapshot( 'en_US' )['values']['general']['title'] && 2 === $writes, 'explicit reverse file applied once' );
remove_filter( $file_hook, $reverse );
$uuid1            = wp_generate_uuid4();
$uuid2            = wp_generate_uuid4();
$data             = array(
	'title'       => 'Current',
	'width'       => 0,
	'visible'     => false,
	'brand_color' => '',
	'dims'        => array( '2' ),
	'accent'      => '#def',
	'password'    => 'HIDDEN_ONE',
	'api_key'     => 'HIDDEN_TWO',
	'send_secret' => 'ALLOW_THIS',
	'mail'        => 'hello@example.com',
	'links'       => array(
		$uuid2 => array(
			'url'        => 'https://old.example/shop/a?item=1#top',
			'row_secret' => 'HIDDEN_ROW',
		),
		$uuid1 => array( 'url' => 'https://old.example.test/shop/a' ),
	),
	'_page_parts' => array( 'brand' => false ),
);
$state['general'] = $data + array( 'confidential_note' => 'ProtectedFixtureColor' );
update_option( $key, $state );
$gold = '.card{color:#def;width:0px;opacity:0;margin-inline-start:2em}@media (max-width:600px){.card{width:0%}}';
$check( $p->css()->compile( $state, $store->context() ) === $gold, 'CSS golden (owner, override, arrays, zero, false and media)' );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the generated local CSS fixture file.
$check( true === $p->css()->regenerate() && file_get_contents( $p->css()->current()['path'] ) === $gold, 'atomic generated file contents' );
$css_file = $p->css()->current();
$check( 'panel-Transfer_A.min.css' === basename( $css_file['path'] ) && hash( 'sha256', $gold ) === $css_file['hash'], 'default filename and cache version' );
$bad_css = true;
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the generated local CSS fixture file.
$check( is_wp_error( $p->css()->regenerate() ) && file_get_contents( $css_file['path'] ) === $gold && $p->css()->diagnostic( 'en_US' ), 'callback failure retains last file and diagnoses' );
$bad_css = false;
$empty   = $make(
	array(
		'name'         => 'EmptyCSS',
		'options_name' => 'empty_css_test',
	)
);
$check( true === $empty->css()->regenerate() && null === $empty->css()->current(), 'explicit empty output leaves no asset' );
$p->css()->enqueue();
$check( wp_style_is( 'sheyda-panel-generated-Transfer_A' ), 'explicit frontend enqueue' );
$x    = $p->transfer();
$file = $x->export( array(), true );
$doc  = json_decode( $file['json'], true );
$check( 'Transfer_A-en_US.json' === $file['filename'] && 11 === count( $doc['metadata'] ) && PHP_VERSION === $doc['metadata']['php_version'] && home_url() === $doc['metadata']['source_site'], 'metadata and filename' );
$check( array( 'general' ) === array_keys( $doc['settings'] ) && array( $uuid2, $uuid1 ) === array_keys( $doc['settings']['general']['links'] ) && false === strpos( $file['json'], 'HIDDEN_' ), 'Automatic projection, UUID order and sensitive exclusions' );
$check( false !== strpos( $file['json'], 'ALLOW_THIS' ) && $file['warnings'] && 'Base' === $doc['component_defaults']['general']['title'] && 'Current' === $doc['settings']['general']['title'], 'sensitive opt-in warning and separate defaults' );
foreach ( array(
	array(
		'scope' => 'section',
		'id'    => 'main',
	),
	array(
		'scope'   => 'page',
		'page_id' => 'general',
	),
	array(
		'scope'   => 'part',
		'page_id' => 'general',
		'id'      => 'brand',
	),
	array(
		'scope'   => 'component',
		'page_id' => 'general',
		'id'      => 'url',
	),
) as $scope ) {
	$sub = json_decode( $x->export( $scope )['json'], true )['settings']['general'];
	$check( 'part' === $scope['scope'] ? array( 'title', '_page_parts' ) === array_keys( $sub ) : ( 'component' === $scope['scope'] ? array( 'links' ) === array_keys( $sub ) : isset( $sub['title'], $sub['links'] ) ), 'export ' . $scope['scope'] );
}
$backup = $x->export( array(), false, true );
$check( 'Transfer_A-backup-en_US.json' === $backup['filename'] && 11 === count( json_decode( $backup['json'], true )['metadata'] ), 'backup metadata' );
$doc['metadata']['framework_version']   = '999.0';
$doc['settings']['general']['obsolete'] = true;
$doc['settings']['general']['mail']     = 'invalid';
$doc['settings']['removed_page']        = array( 'something' => 1 );
$doc['settings']['client']              = array( 'custom' => 'Custom input' );
$doc['settings']['general']['title']    = 'Imported';
$json                                   = wp_json_encode( $doc );
$name                                   = $file['filename'];
$start                                  = $writes;
$transfer_preview                       = $x->preview( $json, $name );
$check( 4 === count( $transfer_preview['skipped'] ) && $transfer_preview['warnings'] && false === strpos( wp_json_encode( $transfer_preview ), 'ALLOW_THIS' ) && $writes === $start, 'compatibility preview is read-only and redacted' );
$check( array( 'general', 'obsolete' ) === $transfer_preview['skipped'][2]['path'] && array() === $transfer_preview['conversions'], 'exact unsupported paths, URL converter off' );
$options  = array(
	'convert' => true,
	'from'    => 'https://old.example/shop',
	'to'      => 'https://new.example/blog',
);
$preview2 = $x->preview( $json, $name, $options );
$check( 1 === count( $preview2['conversions'] ) && 'https://new.example/blog/a?item=1#top' === $preview2['conversions'][0]['to'], 'URL preview with exact authority and nested row' );
$check( is_wp_error( $x->apply( $json, $name, $options, $transfer_preview['receipt'] ) ) && $writes === $start, 'conversion requires confirmation of matching preview' );
$result = $x->apply( $json, $name, $options, $preview2['receipt'] );
$now    = get_option( $key )['general'];
$check( ! is_wp_error( $result ) && $start + 1 === $writes && 'Imported' === $now['title'] && $now['mail'] === $data['mail'] && ! isset( $now['obsolete'] ), 'one compatible write, missing and incompatible values skipped' );
$check( $now['links'][ $uuid2 ]['url'] === $preview2['conversions'][0]['to'] && 'HIDDEN_ROW' === $now['links'][ $uuid2 ]['row_secret'] && array_keys( $now['links'] ) === array_keys( $data['links'] ), 'row IDs/order and excluded nested data survive' );
$check( is_wp_error( $x->apply( $json, $name, $options, $preview2['receipt'] ) ), 'stale preview rejected' );
$opts             = array(
	'defaults'  => true,
	'selection' => array(
		'scope'   => 'component',
		'id'      => 'title',
		'page_id' => 'general',
	),
);
$transfer_preview = $x->preview( $json, $name, $opts );
$check( ! is_wp_error( $x->apply( $json, $name, $opts, $transfer_preview['receipt'] ) ) && 'Base' === get_option( $key )['general']['title'] && get_option( $key )['general']['links'] === $now['links'], 'selective defaults apply, other values unchanged' );
$original = get_option( $key );
foreach ( array( array( '{', $name ), array( str_repeat( 'x', 2097153 ), $name ), array( $json, 'mismatch-de_DE.json' ), array( str_replace( 'sheyda-panel-export', 'other-format', $json ), $name ), array( str_replace( '"panel_name":"Transfer_A"', '"panel_name":"other"', $json ), $name ) ) as $invalid ) {
	$check( is_wp_error( $x->apply( $invalid[0], $invalid[1], array(), 'bad' ) ) && get_option( $key ) === $original, 'fatal input rollback' );
}
$check(
	is_wp_error(
		$x->preview(
			$json,
			$name,
			array(
				'convert' => true,
				'to'      => 'x',
				'from'    => 'invalid url',
			)
		)
	),
	'invalid conversion fails closed'
);
$transfer_preview = $x->preview( $json, $name );
add_filter( 'pre_update_option_' . $key, $deny, 10, 2 );
$check( is_wp_error( $x->apply( $json, $name, array(), $transfer_preview['receipt'] ) ) && get_option( $key ) === $original, 'failed confirmed Option write preserves old values' );
remove_filter( 'pre_update_option_' . $key, $deny );

$code    = static function () {
	return 'fa';
};
$default = static function () {
	return 'en';
};
$info    = static function () {
	return array(
		'en' => array( 'default_locale' => 'en_US' ),
		'fa' => array( 'default_locale' => 'fa_IR' ),
	);
};
add_filter( 'wpml_current_language', $code );
add_filter( 'wpml_default_language', $default );
add_filter( 'wpml_active_languages', $info, 10, 2 );
$check(
	array(
		'default' => 'en_US',
		'current' => 'fa_IR',
	) === $store->languages() && false !== strpos( $store->ajax_url(), 'lang=fa' ),
	'WPML locale and AJAX language'
);
$check( ! $store->snapshot( 'fa_IR' )['exists'] && $p->css()->current() === $css_file, 'whole language Option and file fallback' );
$check( is_wp_error( $x->preview( $json, $name ) ), 'cross-language selection must be explicit' );
$langopts         = array( 'target_language' => 'fa_IR' ) + $opts;
$transfer_preview = $x->preview( $json, $name, $langopts );
$check( 'fa_IR' === $transfer_preview['target']['language'] && false === get_option( $key . '_fa_IR' ), 'language preview cannot initialize' );
$x->apply( $json, $name, $langopts, $transfer_preview['receipt'] );
$fa = get_option( $key . '_fa_IR' );
$check( 'fa_IR' === $fa['__sheyda_panel_meta']['language'] && $fa['general']['links'] === $original['general']['links'] && get_option( $key ) === $original, 'first confirmed import copies effective fallback and isolates locale' );
$check( true === $p->css()->regenerate() && 'panel-Transfer_A-fa_IR.min.css' === basename( $p->css()->current()['path'] ) && is_file( $css_file['path'] ), 'locale-specific CSS asset' );
unset( $fa['general']['links'] );
update_option( $key . '_fa_IR', $fa );
$check( ! isset( $store->snapshot( 'fa_IR' )['values']['general']['links'] ), 'initialized language does not inherit missing keys' );
remove_filter( 'wpml_current_language', $code );
remove_filter( 'wpml_default_language', $default );
remove_filter( 'wpml_active_languages', $info );
require __DIR__ . '/edges.php';
Edges::run( $check );
require __DIR__ . '/polylang.php';
$check(
	array(
		'default' => 'en_US',
		'current' => 'de_DE',
	) === $store->languages() && false !== strpos( $store->ajax_url(), 'lang=de' ),
	'Polylang independently resolves locale and transport'
);
$def  = $settings_page->get_component_definition( 'title' );
$html = $p->render_component(
	$def,
	array(),
	array(
		'page_id'  => 'general',
		'mode'     => 'custom',
		'language' => 'de_DE',
	)
);
$check( false !== strpos( $html, '>Titel</label>' ) && false !== strpos( $html, '[my_title]' ) && 'title' === $def->get_args()['id'], 'locale override preserves name and ID' );
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI test report.
echo "Additional features: $count WordPress assertions passed\n";
