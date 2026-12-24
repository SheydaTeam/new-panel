<?php
/**
 * Nested defaults, explicit extensions, selective import and asset failure boundaries.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Features;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Assets\AssetStorage;
use Sheyda\Panel\Panel\ImportExport\UrlConverter;

/**
 * Edges implementation.
 */
final class Edges {
	/**
	 * Handle Run.
	 *
	 * @param callable $check Check.
	 */
	public static function run( callable $check ): void {
		$args    = array(
			'name'           => 'Edges',
			'options_name'   => 'sheyda_edges',
			'schema_version' => 2,
		);
		$p       = new Panel( $args );
		$section = $p->add_section(
			array(
				'id'    => 's',
				'label' => 'S',
			)
		);
		$page    = $section->add_page(
			array(
				'id'    => 'pg',
				'type'  => 'automatic',
				'title' => 'Page',
			)
		);
		$page->add_component( 'input', array( 'id' => 'title' ) );
		$page->add_component( 'input', array( 'id' => 'other' ) );
		$page->add_component(
			'input',
			array(
				'id'      => 'nullable',
				'default' => null,
			)
		);
		$page->add_component(
			'repeater',
			array(
				'id'     => 'rows',
				'fields' => array(
					array(
						'type'    => 'input',
						'id'      => 'first',
						'default' => 'row default',
					),
					array(
						'type' => 'input',
						'id'   => 'second',
					),
				),
			)
		);
		$uuid  = wp_generate_uuid4();
		$state = array(
			'pg'                  => array(
				'title' => 'stay',
				'other' => 'old',
				'rows'  => array(
					$uuid => array(
						'first'  => 'saved',
						'second' => 'also saved',
					),
				),
			),
			'__sheyda_panel_meta' => array( 'schema_version' => 2 ),
		);
		update_option( 'sheyda_edges', $state );
		$x    = $p->transfer();
		$file = $x->export( array(), true );
		$doc  = json_decode( $file['json'], true );
		$check( array_key_exists( 'nullable', $doc['component_defaults']['pg'] ) && null === $doc['component_defaults']['pg']['nullable'], 'explicit null default survives export' );
		$check( array( $uuid => array( 'first' => 'row default' ) ) === $doc['component_defaults']['pg']['rows'], 'row defaults use existing keys, omit saved siblings' );
		$doc['settings']['pg']['rows'][ $uuid ]['second'] = 'file sibling';
		$doc['settings']['pg']['title']                   = 'new title';
		$doc['settings']['pg']['other']                   = 'new other';
		$json = wp_json_encode( $doc );
		$o    = array(
			'defaults'  => true,
			'selection' => array(
				array(
					'scope'   => 'component',
					'page_id' => 'pg',
					'id'      => 'rows',
				),
				array(
					'scope'   => 'component',
					'page_id' => 'pg',
					'id'      => 'other',
				),
			),
		);
		$run  = static function ( $json, $options = array() ) use ( $x, $file ) {
			$plan = $x->preview( $json, $file['filename'], $options );
			return is_wp_error( $plan ) ? $plan : $x->apply( $json, $file['filename'], $options, $plan['receipt'] );
		};
		$check( ! is_wp_error( $run( $json, $o ) ), 'multiple scopes confirmed together' );
		$next = get_option( 'sheyda_edges' )['pg'];
		$check(
			'stay' === $next['title'] && 'new other' === $next['other'] && array(
				'first'  => 'row default',
				'second' => 'file sibling',
			) === $next['rows'][ $uuid ],
			'unselected field preserved, saved sibling and imported defaults merged'
		);
		$fail = true;
		$p->add_migration(
			2,
			// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Migration fixture keeps the published callback signature.
			static function ( $v, $ctx ) use ( &$fail ) {
				if ( $fail ) {
					return false; }
				$v['pg']['title'] = $v['pg']['legacy'];
				unset( $v['pg']['legacy'] );
				return $v;
			}
		);
		$doc['metadata']['schema_version'] = 1;
		$doc['settings']['pg']             = array( 'legacy' => array( 'text' => 'adapted' ) );
		$json                              = wp_json_encode( $doc );
		$check( is_wp_error( $run( $json ) ) && get_option( 'sheyda_edges' )['pg'] === $next, 'fatal import migration preserves Option' );
		$fail = false;
		add_filter(
			'sheyda/panel/Edges/import/adapt',
			static function ( $value, $args ) {
				return 'title' === $args['id'] && is_array( $value ) ? $value['text'] : $value;
			},
			10,
			2
		);
		$prepared = $x->preview( $json, $file['filename'] );
		$check( 'adapted' === $prepared['applied'][0]['value'] && get_option( 'sheyda_edges' )['pg'] === $next, 'preview runs file migration then per-instance adapter without writes' );
		$check( ! is_wp_error( $run( $json ) ) && 'adapted' === get_option( 'sheyda_edges' )['pg']['title'], 'changed Component accepted after adapter' );
		$applied = 0;
		add_filter(
			'sheyda/panel/Edges/transfer/export',
			static function ( $extensions, $selection, $ctx ) {
				return array( 'client' => ! empty( $ctx['backup'] ) ? 'backup' : 'custom' );
			},
			10,
			3
		);
		add_filter( 'sheyda/panel/Edges/transfer/extension/client/prepare', 'strtoupper' );
		add_action(
			'sheyda/panel/Edges/transfer/extension/client/apply',
			static function ( $plan ) use ( &$applied ) {
				$applied += 'BACKUP' === $plan ? 1 : 0;
			}
		);
		$b       = $x->export( array(), false, true );
		$preview = $x->preview( $b['json'], $b['filename'] );
		$check( ! is_wp_error( $preview ) && 0 === $applied && 'backup' === json_decode( $b['json'], true )['extensions']['client'], 'extension backup and pure preparation' );
		$x->apply( $b['json'], $b['filename'], array(), $preview['receipt'] );
		$check( 1 === $applied && ! isset( get_option( 'sheyda_edges' )['extensions'] ), 'only Client persists extension data' );
		$css = new AssetStorage( $p );
		$css->store( '.test{color:red}', 'en_US' );
		$original = $p->css()->current();
		$key      = 'pre_update_option_sheyda_panel_css_' . hash( 'sha256', 'Edges' );
		$refuse   = static function ( $value, $old ) {
			return $old;
		};
		add_filter( $key, $refuse, 10, 2 );
		try {
			$css->store( '.test{color:blue}', 'en_US' );
			$check( false, 'CSS index failure must abort publication' );
		} catch ( \RuntimeException $error ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the generated local CSS fixture file.
			$check( '.test{color:red}' === file_get_contents( $original['path'] ) && $p->css()->current() === $original, 'index rejection restores prior bytes and cache hash' );
		}
		remove_filter( $key, $refuse );
		$new = new AssetStorage(
			new Panel(
				array(
					'css_path'     => 'theme/output',
					'css_filename' => 'brand',
				) + $args
			)
		);
		$new->store( '.test{color:green}', 'en_US' );
		$current = $p->css()->current();
		$check( ! is_file( $original['path'] ) && 'brand.min.css' === basename( $current['path'] ), 'custom location cleans obsolete owned file' );
		$bad = new AssetStorage( new Panel( array( 'css_path' => '../outside' ) + $args ) );
		try {
			$bad->store( '.test{color:red}', 'en_US' );
			$check( false, 'invalid CSS path' );
		} catch ( \RuntimeException $error ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the generated local CSS fixture file.
			$check( is_file( $current['path'] ) && '.test{color:green}' === file_get_contents( $current['path'] ), 'invalid output path preserves last valid file' );
		}
		$new->store( '', 'en_US' );
		$check( null === $p->css()->current() && ! is_file( $current['path'] ), 'empty stylesheet removes obsolete file' );
		$convert = new UrlConverter( 'old.example/shop', 'new.example/store' );
		$check( 'http://new.example/store/x?q=1' === $convert->convert( 'http://old.example/shop/x?q=1' ) && 'https://old.example/shopping' === $convert->convert( 'https://old.example/shopping' ), 'domain conversion preserves scheme and path boundaries' );
		$GLOBALS['wp_locale']->text_direction = 'rtl';
		ob_start();
		$p->render();
		$rtl                                  = ob_get_clean();
		$GLOBALS['wp_locale']->text_direction = 'ltr';
		$check( false !== strpos( $rtl, 'dir="rtl"' ), 'renderer follows native WordPress direction' );
		$engine     = $p->component_engine();
		$base       = array(
			'id'    => 'translated',
			'title' => 'Title',
			'i18n'  => array( 'de_DE' => array( 'title' => 'Titel' ) ),
		);
		$definition = $engine->define( 'input', array( 'label' => 'Base label' ) + $base, 'de_DE' );
		$check( 'Base label' === $definition->get_args()['label'], 'translated title preserves a separately declared base label' );
		$definition = $engine->define( 'input', $base, 'en_US' );
		$check( 'Titel' === $engine->normalize( 'input', $definition->base_args(), 'de_DE' )['label'], 'implicit label follows the render locale title' );
		$store    = $p->storage();
		$legacy   = array( 'pg' => array( 'legacy' => 'old' ) );
		$prepared = $store->prepare( array( 'values' => $legacy ), $store->context() );
		$check( 'old' === $prepared['values']['pg']['title'] && 2 === $prepared['values']['__sheyda_panel_meta']['schema_version'], 'unversioned existing settings migrate from schema one' );
		$check( is_wp_error( $store->prepare( array( 'values' => array( '__sheyda_panel_meta' => array() ) ), $store->context() ) ), 'malformed existing schema fails closed' );
		$page->add_component(
			'color',
			array(
				'id'       => 'accent',
				'default'  => '#def',
				'selector' => '.edge',
				'css'      => array( 'color' => array( 'format' => 'color' ) ),
			)
		);
		update_option( 'sheyda_edges', $legacy );
		$store->snapshot( 'en_US' );
		$check( null === $p->css()->current(), 'unrelated schema migration cannot create the first stylesheet from defaults' );
		$custom_panel = new Panel( array( 'name' => 'ClientOnly' ) );
		$custom       = $custom_panel->add_section(
			array(
				'id'    => 'client',
				'label' => 'Client',
			)
		);
		$custom->add_page(
			array(
				'id'              => 'client_data',
				'title'           => 'Client data',
				'type'            => 'custom',
				'render_callback' => '__return_empty_string',
			)
		);
		$export  = $custom_panel->transfer()->export();
		$preview = $custom_panel->transfer()->preview( $export['json'], $export['filename'] );
		$check( '{}' === wp_json_encode( json_decode( $export['json'] )->settings ) && array( 'client_data' ) === $preview['skipped'][0]['path'] && ! is_wp_error( $custom_panel->transfer()->apply( $export['json'], $export['filename'], array(), $preview['receipt'] ) ), 'Custom-only Panel transfers need no Automatic Option' );
	}
}
