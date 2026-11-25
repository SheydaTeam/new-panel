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
	function is_wp_error( $thing ) { return $thing instanceof \WP_Error; }
}

$GLOBALS['__sheyda_test_options'] = array();
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $name, $default = false ) {
		return array_key_exists( $name, $GLOBALS['__sheyda_test_options'] ) ? $GLOBALS['__sheyda_test_options'][ $name ] : $default;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $name, $value, $autoload = false ) {
		$GLOBALS['__sheyda_test_options'][ $name ] = $value;
		return true;
	}
}

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Update\UpdateManager;
use Sheyda\Panel\Panel\Migration\MigrationManager;
use Sheyda\Panel\Panel\Storage\AutomaticOptionStorage;
use Sheyda\Panel\Panel\CSS\CssCompiler;
use Sheyda\Panel\Panel\CSS\CssAssetStorage;
use Sheyda\Panel\Panel\Localization\LocaleManager;

function phase4_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$application = Application::instance();
$application->init();
$panel = new Panel(
	array(
		'name' => 'phase4_test',
		'page_title' => 'Phase 4',
		'menu_title' => 'Phase 4',
		'menu_slug' => 'phase4-test',
		'menu_capability' => 'manage_options',
		'options_name' => 'phase4_test',
		'schema_version' => 2,
	)
);
$section = $panel->add_section( array( 'id' => 'general', 'label' => 'General' ) );
$page = $section->add_page( array( 'id' => 'settings', 'type' => 'automatic', 'title' => 'Settings' ) );
$page->add_component( 'input', array( 'id' => 'title', 'label' => 'Title', 'default' => 'Default title' ) );
$page->add_component( 'color', array( 'id' => 'primary', 'label' => 'Primary', 'default' => '#2271b1' ) );

$panel->add_migration(
	2,
	function ( $settings, $context ) {
		if ( isset( $settings['general']['old_title'] ) ) {
			$settings['general']['title'] = $settings['general']['old_title'];
			unset( $settings['general']['old_title'] );
		}
		return $settings;
	}
);

$storage = new AutomaticOptionStorage( 'phase4_test' );
$update = new UpdateManager();
$update->add_migration(
	2,
	function ( $settings, $context ) {
		$settings['migrated'] = true;
		return $settings;
	}
);
$migration = new MigrationManager( $update, $storage );
$migrated = $migration->migrate( array( 'old' => true ), 1, 2, array( 'panel_name' => 'phase4_test' ) );
phase4_assert( is_array( $migrated ) && true === $migrated['migrated'], 'Older schema migration failed.' );
phase4_assert( (int) $migrated['__sheyda_panel_meta']['schema_version'] === 2, 'Migration metadata was not updated.' );

$missing = $migration->migrate( array( 'old' => true ), 1, 3 );
phase4_assert( is_wp_error( $missing ), 'Missing migration was not reported.' );

$newer = $migration->migrate( array( 'old' => true ), 3, 2 );
phase4_assert( is_wp_error( $newer ), 'Newer-to-target schema without explicit migration was not rejected.' );

$storage->write( array( 'general' => array( 'title' => 'Fallback' ) ), '' );
$fallback = $storage->read( 'fa_IR' );
phase4_assert( isset( $fallback['general']['title'] ) && 'Fallback' === $fallback['general']['title'], 'Default-language fallback failed.' );

$storage->initialize_language( 'fa_IR', array( 'general' => array( 'title' => 'Fallback' ) ) );
$fa = $storage->read_initialized( 'fa_IR' );
phase4_assert( is_array( $fa ), 'Language initialization did not create an independent Option.' );

$css_storage = new CssAssetStorage( sys_get_temp_dir() . '/sheyda-phase4', 'https://example.test/uploads' );
$css_compiler = new CssCompiler( $css_storage );
$css = $css_compiler->compile(
	array(
		array(
			'selector' => '.example',
			'media_query' => null,
			'declarations' => array( 'color' => '#111111' ),
		),
		array(
			'selector' => '.example',
			'media_query' => null,
			'declarations' => array( 'margin-inline-start' => '12px' ),
		),
	)
);
phase4_assert( '.example{color:#111111;margin-inline-start:12px}' === $css, 'CSS aggregation/minification failed.' );
$empty_css = $css_compiler->compile( array() );
phase4_assert( '' === $empty_css, 'Empty CSS compilation did not remain empty.' );
$css_path = $css_storage->write( 'phase4_test', $css, 'fa_IR', 7 );
phase4_assert( is_string( $css_path ) && file_exists( $css_path ), 'CSS Asset Storage did not write an isolated file.' );

$export = $panel->import_export()->export_data( 'panel', '' );
phase4_assert( 'sheyda-panel-export' === $export['metadata']['format'], 'Export metadata format is incorrect.' );
$valid_payload = array(
	'metadata' => $export['metadata'],
	'settings' => array(
		'missing_page' => array( 'title' => 'Imported' ),
	),
);
$preview = $panel->import_export()->preview( $valid_payload );
phase4_assert( isset( $preview['skipped'][0]['reason'] ) && 'missing_page' === $preview['skipped'][0]['reason'], 'Missing Page was not reported safely.' );

$invalid = $panel->import_export()->validate_import( array( 'metadata' => array(), 'settings' => array() ) );
phase4_assert( is_wp_error( $invalid ), 'Invalid Import structure was not rejected.' );

$missing_component_payload = array(
	'metadata' => $export['metadata'],
	'settings' => array(
		'settings' => array(
			'missing_component' => 'value',
		),
	),
);
$missing_component_preview = $panel->import_export()->preview( $missing_component_payload );
phase4_assert(
	isset( $missing_component_preview['skipped'][0]['reason'] ) &&
	'missing_component' === $missing_component_preview['skipped'][0]['reason'],
	'Missing Component was not reported safely.'
);

$url_preview = $panel->import_export()->preview_url_conversion(
	array( 'settings' => array( 'title' => 'https://old.example.test/page' ) ),
	'https://old.example.test',
	'https://new.example.test'
);
phase4_assert(
	'https://new.example.test/page' === $url_preview['settings']['title'],
	'URL conversion preview did not replace the eligible URL.'
);

$backup = $storage->read( '' );
$apply_result = $panel->import_export()->apply(
	array(
		'metadata' => $export['metadata'],
		'settings' => array(),
	)
);
phase4_assert( is_array( $apply_result ) && isset( $apply_result['backup'] ), 'Import backup metadata was not retained.' );

$roundtrip = json_decode( $panel->import_export()->export_json( 'panel', '' ), true );
phase4_assert( is_array( $roundtrip ) && isset( $roundtrip['metadata'], $roundtrip['settings'] ), 'Export JSON roundtrip failed.' );

$locale = LocaleManager::locale_for_filename( 'fa-IR' );
phase4_assert( 'fa_IR' === $locale, 'Locale filename normalization failed.' );

echo "Phase 4 migration/CSS/import tests passed\n";
