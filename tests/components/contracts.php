<?php
/** Additional Component, Condition, Page ownership and Asset Manager regression cases. */
namespace Sheyda\Panel\Tests\Components;

use Sheyda\Panel\Condition\PhpEvaluator;
use Sheyda\Panel\Panel\Assets\AssetManager;
use Sheyda\Panel\Panel\Assets\Libraries;

final class Contracts {
	public static function run( $panel, $ctx ): void {
		$engine = $panel->component_engine();
		$check  = array( Acceptance::class, 'check' );
		$types  = array(
			array( 'switch', array( 'state' => 'always_on' ), '0', true ),
			array( 'input', array( 'input_type' => 'numeric' ), '2.5', 2.5 ),
			array( 'input', array( 'input_type' => 'price' ), '0', 0.0 ),
			array( 'input', array( 'input_type' => 'password' ), '  "A<B>  ', '  "A<B>  ' ),
			array(
				'select',
				array(
					'multiple' => true,
					'ajax'     => array( 'action' => 'sheyda_test_choices' ),
				),
				array( 'first', 'second' ),
				array( 'first', 'second' ),
			),
			array(
				'select',
				array(
					'multiple' => true,
					'options'  => array( 4 => 'four' ),
				),
				array( '4' ),
				array( 4 ),
			),
			array(
				'checkbox',
				array(
					'multiple' => false,
					'options'  => array( 4 => 'four' ),
				),
				'4',
				4,
			),
			array(
				'button_set',
				array(
					'multiple' => true,
					'options'  => array( 'k' => 'choice' ),
				),
				array( 'k' ),
				array( 'k' ),
			),
			array(
				'slider',
				array(
					'range' => true,
					'step'  => 0.1,
				),
				array( '1.1', '2' ),
				array( 1.1, 2.0 ),
			),
			array( 'spinner', array( 'step' => 0.5 ), '2.5', 2.5 ),
		);
		foreach ( $types as list( $type, $args, $raw, $expected ) ) {
			$a         = $engine->normalize( $type, array( 'id' => 'value' ) + $args, 'en_US' );
			$component = $engine->component( $type );
			$check( $expected === $component->sanitize( $raw, $a ) && true === $component->validate( $expected, $a ), $type . ' variant' );
		}
		$invalid = array(
			array( 'datetime_picker', array(), '2026-02-30' ),
			array(
				'date_range',
				array(),
				array(
					'start' => '2026-03-01',
					'end'   => '2026-01-01',
				),
			),
			array(
				'date_range',
				array( 'min_date' => '2026-02-01' ),
				array(
					'start' => '2026-01-30',
					'end'   => '2026-02-01',
				),
			),
			array( 'input', array( 'input_type' => 'email' ), 'invalid' ),
			array( 'input', array( 'max_length' => 1 ), 'wide' ),
			array(
				'slider',
				array(
					'min' => 0,
					'max' => 3,
				),
				42,
			),
			array( 'spinner', array( 'step' => 2 ), 1 ),
			array( 'file_selector', array(), 999999 ),
			array( 'multi_text', array( 'max' => 1 ), array( 'a', 'b' ) ),
			array( 'ace_editor', array( 'language' => 'json' ), '{' ),
			array( 'text_editor', array(), '<script>bad</script>' ),
			array( 'color', array(), 'url(remote)' ),
			array( 'select', array( 'options' => array( 'x' => array( 'disabled' => true ) ) ), 'x' ),
		);
		foreach ( $invalid as list( $type, $args, $v ) ) {
			$a = $engine->normalize( $type, array( 'id' => 'value' ) + $args, 'en_US' );
			$check( is_wp_error( $engine->component( $type )->validate( $v, $a ) ), $type . ' invalid value' );
		}
		$protected_rows = array(
			array(
				'id'       => 'rows',
				'type'     => 'repeater',
				'readonly' => true,
			),
		);
		$stored_rows    = array( 'rows' => array( 'stable' => array() ) );
		$check( $stored_rows === $engine->process_submission( $protected_rows, array( 'rows' => 'invalid' ), $stored_rows, $ctx ), 'ignore malformed attempted replacement of a protected Repeater' );
		$scope  = $engine->definitions();
		$before = $scope->register(
			'input',
			array(
				'id'    => 'one',
				'label' => 'First',
			)
		);
		$scope->modify( 'one', array( 'label' => 'Updated' ) );
		$check( 'First' === $before->get_args()['label'] && 'Updated' === $scope->get( 'one' )->get_args()['label'], 'isolated definition modification' );
		$scope->replace( 'one', 'textarea', array() );
		$check( 'textarea' === $scope->get( 'one' )->get_type(), 'explicit replacement' );
		$scope->remove( 'one' );
		$check( array() === $scope->all(), 'definition removal' );
		$definition = $engine->define(
			'notice',
			array(
				'id'   => 'demo',
				'type' => 'warning',
				'text' => 'original',
			)
		);
		$check( false !== strpos( $panel->render_component( $definition, array( 'text' => 'changed' ), $ctx ), 'changed' ) && 'original' === $definition->get_args()['text'], 'immutable runtime override' );
		$check( false !== strpos( $engine->render_many( array( $definition ), $ctx ), 'shp_notice-warning' ), 'registered presentation subtype retained' );
		$inputs = array(
			array(
				'id'   => 'dup',
				'type' => 'input',
			),
			array(
				'id'   => 'dup',
				'type' => 'input',
			),
			array( 'type' => 'divider' ),
			array(
				'id'   => 'valid',
				'type' => 'input',
			),
		);
		$html   = $engine->render_many( $inputs, $ctx );
		$check( 1 === substr_count( $html, 'data-sheyda-component=' ) && false !== strpos( $html, 'Duplicate Component ID at dup' ) && false !== strpos( $html, 'Missing or invalid Component ID' ), 'keep unrelated field and diagnose both invalid registrations' );
		$check( is_wp_error( $engine->process_submission( $inputs, array(), array(), $ctx ) ), 'reject ambiguous save' );
		$custom = array(
			'mode'    => 'custom',
			'page_id' => 'a',
		);
		$args   = array(
			'id'      => 'name',
			'value'   => 'client',
			'default' => 'fallback',
		);
		$html   = $engine->render( 'input', $args, array( 'values' => array( 'name' => 'ignore' ) ) + $custom );
		preg_match( '/<label for="([^"]+)"/', $html, $match );
		$check( false !== strpos( $html, 'value="client"' ) && false === strpos( $engine->render( 'input', $args, array( 'page_id' => 'b' ) + $custom ), $match[1] ), 'Custom explicit value and Page-safe IDs' );
		$check(
			false !== strpos(
				$engine->render(
					'image',
					array(
						'id'           => 'img',
						'url'          => 'javascript:bad',
						'custom_attrs' => array( 'onclick' => 'unsafe' ),
					),
					$ctx
				),
				'data-sheyda-component'
			) && false === strpos(
				$engine->render(
					'image',
					array(
						'id'  => 'img',
						'url' => 'javascript:bad',
					),
					$ctx
				),
				'src="javascript:'
			),
			'image protocol validation'
		);
		$log      = array();
		$callback = static function ( $v, $a, $c ) use ( &$log ) {
			$log[] = array( $a['id'], $c['page_id'], $v );
			return strtoupper( $v );
		};
		$validate = static function ( $v ) use ( &$log ) {
			$log[] = $v;
			return 'ABC' === $v;
		};
		$defs     = array(
			array(
				'id'                  => 'a',
				'type'                => 'input',
				'sanitize_callback'   => $callback,
				'validation_callback' => $validate,
			),
		);
		$check( array( 'a' => 'ABC' ) === $engine->process_submission( $defs, array( 'a' => 'abc' ), array(), $ctx ) && array( array( 'a', 'page', 'abc' ), 'ABC' ) === $log, 'sanitize then validate callback arguments' );
		$bad = $engine->process_submission( $defs, array( 'a' => 'bad' ), array(), $ctx );
		$check( is_wp_error( $bad ) && 'a' === $bad->get_error_data()['field_path'] && 'page' === $bad->get_error_data()['page_id'], 'structured per-component validation error' );
		$defs[0]['sanitize_callback'] = static function () {
			return new \WP_Error( 'refused', 'Cannot use value.' );
		};
		$defs[]                       = array(
			'id'                => 'b',
			'type'              => 'input',
			'conditions'        => array(
				'name'     => 'a',
				'operator' => '===',
				'value'    => 'new',
			),
			'sanitize_callback' => $callback,
		);
		$log                          = array();
		$bad                          = $engine->process_submission(
			$defs,
			array(
				'a' => 'new',
				'b' => 'try',
			),
			array( 'a' => 'old' ),
			$ctx
		);
		$check( 'refused' === $bad->get_error_code() && empty( $log ), 'invalid controller never unlocks dependent' );
		$defs     = array(
			array(
				'type'    => 'input',
				'id'      => 'own',
				'part_id' => 'advanced',
				'default' => 'default',
				'value'   => 'initial',
			),
			array(
				'type' => 'switch',
				'id'   => 'gate',
			),
		);
		$parts    = array(
			'parts' => array(
				'advanced'   => array(
					'condition'       => array(
						'name'     => 'gate',
						'operator' => '===',
						'value'    => true,
					),
					'default_enabled' => true,
				),
				'empty_part' => array(),
			),
		) + $ctx;
		$incoming = array(
			'own'         => 'forged',
			'gate'        => '0',
			'_page_parts' => array(
				'advanced'   => '0',
				'empty_part' => '0',
			),
		);
		$result   = $engine->process_submission( $defs, $incoming, array(), $parts );
		$check( true === $result['_page_parts']['advanced'] && false === $result['_page_parts']['empty_part'] && 'default' === $result['own'], 'hidden Part retains toggle and declared default' );
		$incoming['gate'] = '1';
		$result           = $engine->process_submission( $defs, $incoming, array( 'own' => null ), $parts );
		$check( false === $result['_page_parts']['advanced'] && array_key_exists( 'own', $result ) && null === $result['own'], 'visible Part Toggle off protects exact null' );
		$defs = array(
			array(
				'type' => 'multi_text',
				'id'   => 'tags',
			),
		);
		$check( array( 'tags' => array() ) === $engine->process_submission( $defs, array( 'tags' => '' ), array( 'tags' => array( 'old' ) ), $ctx ), 'clear all multiple choices' );
		foreach ( json_decode( file_get_contents( __DIR__ . '/states.json' ), true ) as $f ) {
			$check( array_values( PhpEvaluator::get_component_state( $f['args'], $f['values'], $f['context'] ) ) === $f['result'], 'three state channels parity' );
		}
		$nodes   = array(
			array(
				'type' => 'switch',
				'id'   => 'gate',
			),
			array(
				'type'       => 'input',
				'id'         => 'child',
				'conditions' => array(
					'name'     => '@sibling.gate',
					'operator' => '===',
					'value'    => true,
				),
			),
		);
		$row_ctx = array(
			'repeater' => array(
				'path' => array( 'rows' ),
				'uuid' => 'opaque',
			),
		);
		$states  = PhpEvaluator::get_components_states( $nodes, array( 'gate' => true ), $row_ctx );
		$check( $states['rows.opaque.child']['editable'], 'pure batch API with only one row and UUID context' );
		$nodes[0]['readonly_conditions'] = array(
			'name'     => '@current.child',
			'operator' => 'is_set',
		);
		$cycle                           = PhpEvaluator::analyze_dependencies(
			array(
				array(
					'id'     => 'rows',
					'type'   => 'repeater',
					'fields' => $nodes,
				),
			)
		);
		$check( 'circular_condition_dependency' === $cycle->get_error_code() && in_array( 'rows.*.child', $cycle->get_error_data()['paths'], true ), 'nested wildcard cycle' );
		$asset   = Libraries::asset( 'test-core-local', 'assets/js/backend/rows.js', 'script', '1' );
		$manager = new AssetManager();
		$manager->collect( array( $asset ) );
		$error = $manager->collect( array( array( 'source' => 'assets/js/backend/widgets.js' ) + $asset ) );
		$check( 'asset_handle_conflict' === $error->get_error_code(), 'one handle two sources' );
		$manager->collect( array( array( 'handle' => 'another-handle' ) + $asset, Libraries::asset( 'test-dependent', 'assets/js/backend/widgets.js', 'script', '1', array( 'another-handle' ) ) ) );
		$check( true === $manager->enqueue() && array( 'test-core-local' ) === wp_scripts()->registered['test-dependent']->deps, 'alias dependency resolved in WP' );
		wp_scripts()->done[] = 'test-core-local';
		$check( 'asset_already_printed' === $manager->collect( array( array( 'version' => '2' ) + $asset ) )->get_error_code(), 'printed older version diagnosed' );
		wp_register_style( 'fixture-remote', 'https://example.org/remote.css' );
		$manager = new AssetManager();
		$manager->collect( array( Libraries::asset( 'fixture-remote', null, 'style', '' ) ) );
		$check( is_wp_error( $manager->enqueue() ), 'reject remote pre-registered handle' );
		$spinner = $engine->component( 'spinner' );
		$mapping = array(
			'selector'  => '.card',
			'css'       => array( 'width' => array( 'source' => 'value' ) ),
			'unit_type' => 'px',
			'default'   => 9,
		);
		$check( '0px' === $spinner->get_css_rules( 0, $mapping )[0]['declarations']['width'] && '9px' === $spinner->get_css_rules( null, $mapping )[0]['declarations']['width'], 'owning Component CSS units and falsy value' );
	}
}
