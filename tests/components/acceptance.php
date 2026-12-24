<?php
/**
 * Component acceptance on the runner's disposable WordPress site.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Components;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Components\Catalog;
use Sheyda\Panel\Components\Select\Providers;
use Sheyda\Panel\Condition\PhpEvaluator;
use Sheyda\Panel\Panel\Assets\AssetManager;
use Sheyda\Panel\Panel\Assets\Libraries;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Component\Schema;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 );
}
define( 'WP_ADMIN', true );
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/contracts.php';
require_once __DIR__ . '/providers.php';
set_current_screen( 'toplevel_page_test' );

/**
 * Acceptance implementation.
 */
final class Acceptance {
	/**
	 * Stores the Count value.
	 *
	 * @var int
	 */
	private static $count = 0;
	/**
	 * Handle Check.
	 *
	 * @param mixed  $ok Ok.
	 * @param string $label Label.
	 * @throws \RuntimeException When the operation fails.
	 */
	public static function check( $ok, string $label ): void {
		if ( ! $ok ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
			throw new \RuntimeException( 'FAIL: ' . $label );
		}
		++self::$count;
	}
	/**
	 * Handle Run.
	 *
	 * @param Panel $panel Panel.
	 */
	public static function run( Panel $panel ): void {
		$engine  = $panel->component_engine();
		$ctx     = array(
			'page_id' => 'page',
			'mode'    => 'automatic',
		);
		$choices = array(
			'options' => array(
				7 => 'Seven',
				2 => 'Two',
			),
		);
		$upload  = wp_upload_bits( 'component-fixture.txt', null, 'Fixture' );
		$file    = wp_insert_attachment(
			array(
				'post_mime_type' => 'text/plain',
				'post_title'     => 'File',
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		$date    = array(
			'start' => '2026-01-01',
			'end'   => '2026-01-31',
		);
		$cases   = array(
			'ace_editor'      => array( array(), 'string', 'const x = 1;', 'const x = 1;' ),
			'button'          => array( array( 'type' => 'primary' ), 'none', 'attempt', null ),
			'button_set'      => array( $choices, 'string', '2', '2' ),
			'checkbox'        => array( $choices, 'array', array( '7' ), array( 7 ) ),
			'color'           => array( array(), 'string', '#abc', '#abc' ),
			'date_range'      => array( array(), 'array', $date, $date ),
			'datetime_picker' => array( array(), 'string', '2024-02-29', '2024-02-29' ),
			'divider'         => array( array(), 'none', 'attempt', null ),
			'file_selector'   => array( array(), 'integer', (string) $file, $file ),
			'icon_picker'     => array( array( 'library' => array( array( 'icons' => array( 'star' => 'Star' ) ) ) ), 'string', 'star', 'star' ),
			'image'           => array( array(), 'none', 'attempt', null ),
			'image_select'    => array(
				array(
					'items' => array(
						array(
							'value' => 'one',
							'label' => 'First',
						),
					),
				),
				'string',
				'one',
				'one',
			),
			'input'           => array( array(), 'string', ' <b>hello</b> ', 'hello' ),
			'multi_text'      => array( array(), 'array', array( ' foo ' ), array( 'foo' ) ),
			'notice'          => array(
				array(
					'buttons' => array(
						array(
							'id'   => 'dismiss',
							'type' => 'secondary',
						),
					),
				),
				'none',
				null,
				null,
			),
			'radio'           => array( $choices, 'integer', '7', 7 ),
			'repeater'        => array( array(), 'array', array( 'opaque' => array() ), array( 'opaque' => array() ) ),
			'select'          => array( $choices, 'integer', '7', 7 ),
			'slider'          => array( array(), 'number', '0', 0.0 ),
			'spinner'         => array( array(), 'integer', '3', 3 ),
			'switch'          => array( array(), 'boolean', '0', false ),
			'tab'             => array(
				array(
					'tabs' => array(
						'one' => array(
							'fields' => array(
								array(
									'id'   => 'child',
									'type' => 'input',
								),
							),
						),
					),
				),
				'array',
				array( 'child' => 'ok' ),
				array( 'child' => 'ok' ),
			),
			'text_editor'     => array( array( 'editor_settings' => array( 'media_buttons' => false ) ), 'string', '<p>Text</p>', '<p>Text</p>' ),
			'textarea'        => array( array(), 'string', " hello\nworld ", "hello\nworld" ),
		);
		self::check( count( $cases ) === count( array_unique( Catalog::TYPES ) ), 'complete canonical catalog' );
		foreach ( $cases as $type => list( $args, $expected_type, $input, $expected ) ) {
			$args['id'] = $type;
			$c          = $engine->component( $type );
			$a          = $engine->normalize( $type, $args, 'en_US' );
			self::check( $type === $c->get_type(), $type . ' registry' );
			self::check( $expected_type === $c->get_value_type( $a ), $type . ' value type' );
			self::check(
				! array_diff_key( $c->get_defaults(), $a ) && ! array_diff_key(
					$a,
					$c->get_schema() + Schema::COMMON + array(
						'_choices'          => true,
						'_child_value_type' => true,
					)
				),
				$type . ' schema and defaults'
			);
			self::check( $c->sanitize( $input, $a ) === $expected, $type . ' sanitize' );
			self::check( true === $c->validate( $expected, $a ), $type . ' validate' );
			$html = $panel->render_component( $type, $args + array( 'value' => $expected ), $ctx );
			self::check( false !== strpos( $html, 'data-sheyda-component' ) && false !== strpos( $html, 'shp_component-error' ) && false === strpos( $html, 'sheyda-panel-component-notice' ), $type . ' real rendered field' );
			self::check( false !== strpos( $panel->render_component( $type, $args + array( 'undeclared_key' => true ), $ctx ), 'role="alert"' ), $type . ' rejects undeclared argument' );
		}
		foreach ( array( false, 0, '', null ) as $v ) {
			$defs = array(
				array(
					'type'     => 'input',
					'id'       => 'saved',
					'readonly' => true,
					'default'  => 'fallback',
				),
			);
			self::check( array( 'saved' => $v ) === $engine->process_submission( $defs, array( 'saved' => 'replace' ), array( 'saved' => $v ), $ctx ), 'preserve existing falsy value' );
			self::check( array( 'saved' => 'fallback' ) === $engine->process_submission( $defs, array(), array(), $ctx ), 'preserve declared default' );
		}
		check_providers( $engine );
		foreach ( Providers::BUILTINS as $provider ) {
			$opts = $engine->normalize(
				'select',
				array(
					'id'        => 'select',
					'data'      => $provider,
					'options'   => array( 'ignored-sentinel' => 'Ignore' ),
					'data_args' => 'callback' === $provider ? array(
						'callback' => static function () {
							return array( 'x' => 'Test' );
						},
					) : array(),
				),
				'en_US'
			);
			self::check( ! in_array( 'ignored-sentinel', array_column( $opts['_choices'], 'value' ), true ), $provider . ' overrides static options' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local test fixture file.
		$fixtures = json_decode( file_get_contents( __DIR__ . '/conditions.json' ), true );
		foreach ( $fixtures as $f ) {
			$result = PhpEvaluator::evaluate( $f['definition'], $f['values'], $f['context'] );
			self::check( ( is_wp_error( $result ) ? $result->get_error_code() : $result ) === $f['expect'], 'PHP parity ' . $f['case'] );
		}
		$defs = array(
			array(
				'type'       => 'input',
				'id'         => 'dependent',
				'conditions' => array(
					'name'     => 'enabled',
					'operator' => '===',
					'value'    => true,
				),
			),
			array(
				'type' => 'switch',
				'id'   => 'enabled',
			),
		);
		self::check( array( 'enabled', 'dependent' ) === PhpEvaluator::analyze_dependencies( $defs )['order'], 'dependency order' );
		$existing = array(
			'enabled'   => false,
			'dependent' => 'old',
		);
		self::check(
			array(
				'enabled'   => true,
				'dependent' => 'new',
			) === $engine->process_submission(
				$defs,
				array(
					'enabled'   => '1',
					'dependent' => 'new',
				),
				$existing,
				$ctx
			),
			'accepted controller affects sibling'
		);
		self::check( $existing === $engine->process_submission( $defs, array( 'dependent' => 'forged' ), $existing, $ctx ), 'hidden preserved' );
		$defs[1]['readonly_conditions'] = array(
			'name'     => 'dependent',
			'operator' => 'is_set',
		);
		$cycle                          = PhpEvaluator::analyze_dependencies( $defs, $ctx );
		self::check( is_wp_error( $cycle ) && 'circular_condition_dependency' === $cycle->get_error_code() && count( $cycle->get_error_data()['cycles'][0] ) === 3, 'closed cycle diagnostics' );
		$uuid     = '06affb32-7721-489e-bc47-380c73c894c0';
		$outer    = array(
			'type'   => 'repeater',
			'id'     => 'rules',
			'fields' => array(
				array(
					'type' => 'switch',
					'id'   => 'on',
				),
				array(
					'type'       => 'input',
					'id'         => 'url',
					'name'       => 'client[url]',
					'conditions' => array(
						'name'     => '@sibling.on',
						'operator' => '===',
						'value'    => true,
					),
				),
				array(
					'type'   => 'repeater',
					'id'     => 'kids',
					'fields' => array(
						array(
							'id'   => 'note',
							'type' => 'input',
						),
					),
				),
			),
		);
		$previous = array(
			'rules' => array(
				$uuid => array(
					'on'   => false,
					'url'  => 'protected',
					'kids' => array(),
				),
			),
		);
		$input    = array(
			'rules'                => array(
				$uuid           => array(
					'on'     => '0',
					'client' => array( 'url' => 'changed' ),
				),
				'opaque-second' => array(
					'on'     => '1',
					'client' => array( 'url' => 'ok' ),
					'kids'   => array( 'nest' => array( 'note' => 'nested' ) ),
				),
			),
			'__sheyda_panel_order' => array( 'rules' => array( 'order' => wp_json_encode( array( 'opaque-second', $uuid ) ) ) ),
		);
		$result   = $engine->process_submission( array( $outer ), $input, $previous, $ctx );
		self::check( ! is_wp_error( $result ) && array_keys( $result['rules'] ) === array( 'opaque-second', $uuid ) && 'protected' === $result['rules'][ $uuid ]['url'] && 'nested' === $result['rules']['opaque-second']['kids']['nest']['note'], 'nested UUID/order/name/protection round trip' );
		$html = $engine->render_many( array( $outer ), array( 'values' => $result ) + $ctx );
		self::check( false !== strpos( $html, 'sheyda_panel_submission[pages][page][rules][' . $uuid . '][client][url]' ), 'generated nested relative name' );
		self::check( is_wp_error( $engine->process_submission( array(), array( 'forged' => 7 ), array(), $ctx ) ), 'reject unknown paths' );
		self::check( is_wp_error( $engine->process_submission( array(), array(), array(), array( 'mode' => 'custom' ) ) ), 'custom Page owns submission' );
		foreach ( array( array(), array( 'id' => 'a.b' ), array( 'id' => '_page_parts' ) ) as $invalid ) {
			self::check( false !== strpos( $engine->render( 'input', $invalid, $ctx ), 'role="alert"' ), 'reject invalid identity' );
		}
		$a = $engine->normalize(
			'select',
			array(
				'id'      => 'field',
				'options' => array( 'saved' => 'Original' ),
				'i18n'    => array(
					'fa' => array(
						'id'      => 'other',
						'options' => array( 'saved' => 'Translated' ),
					),
				),
			),
			'fa'
		);
		self::check( 'field' === $a['id'] && 'saved' === $a['_choices'][0]['value'] && 'Translated' === $a['_choices'][0]['label'], 'i18n cannot change identity' );
		$assets = new AssetManager();
		$local  = Libraries::runtime()[1];
		self::check( true === $assets->collect( array( $local, array( 'version' => '99' ) + $local, array( 'handle' => 'second' ) + $local ) ) && 1 === count( $assets->records() ) && '99' === $assets->records()[ $local['handle'] ]['version'], 'physical deduplication, latest version' );
		self::check( is_wp_error( $assets->collect( array( array( 'source' => 'https://example.org/a.js' ) + $local ) ) ), 'remote asset rejected' );
		$assets = new AssetManager();
		$assets->collect( array( array( 'dependencies' => array( $local['handle'] ) ) + $local ) );
		self::check( 'asset_dependency_cycle' === $assets->enqueue()->get_error_code(), 'asset cycle detection' );
		self::check( true === Application::instance()->assets()->enqueue(), 'real WP component asset registration' );
		Contracts::run( $panel, $ctx );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI test report.
		printf( "Component Engine: %d assertions passed, %d types, %d shared fixtures (PHP %s, WP %s)\n", self::$count, count( $cases ), count( $fixtures ), PHP_VERSION, get_bloginfo( 'version' ) );
	}
}
Acceptance::run( new Panel( array( 'name' => 'Acceptance' ) ) );
