<?php
/**
 * Sheyda Panel Inspector.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Debug;

use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Condition\PhpEvaluator;
use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Component\Definition;
use Sheyda\Panel\Panel\Component\Schema;
use Sheyda\Panel\Panel\Panel;

/** On-demand diagnostic metadata. Client values, callback bodies and raw errors stay private. */
final class Inspector {
	/**
	 * Inspect one registered Page. An explicit Automatic tree enables state and CSS inspection.
	 *
	 * @param Panel      $panel Panel.
	 * @param string     $page_id Page id.
	 * @param array|null $values Values.
	 * @return array|\WP_Error Report or an access/lookup error.
	 */
	public static function page( Panel $panel, string $page_id, ?array $values = null ) {
		$dev_mode = defined( 'SHEYDA_DEV' ) ? (bool) constant( 'SHEYDA_DEV' ) : false;
		if ( ! $dev_mode || ! current_user_can( $panel->get_args()['menu_capability'] ) ) {
			return new \WP_Error( 'debug_unavailable', __( 'Panel inspection is unavailable.', 'sheyda-panel' ) );
		}
		$page = $panel->get_page( $page_id );
		if ( ! $page ) {
			return new \WP_Error( 'unknown_page', __( 'Unknown Page.', 'sheyda-panel' ) );
		}
		$app    = Application::instance();
		$engine = $panel->component_engine();
		$ctx    = $panel->storage()->context();
		$ctx   += array(
			'page_id'         => $page_id,
			'mode'            => $page->get_type(),
			'locale'          => $ctx['language'],
			'parts'           => $page->part_settings(),
			'page_value_tree' => true,
		);
		$defs   = $page->get_component_definitions();
		$graph  = PhpEvaluator::analyze_dependencies( $defs, $ctx );
		if ( is_wp_error( $graph ) ) {
			$graph = array( 'error' => $graph->get_error_code() ) + array_intersect_key(
				(array) $graph->get_error_data(),
				array_flip( array( 'component_id', 'component_path', 'cycles' ) )
			);
		}
		$report = array(
			'panel'               => $panel->get_name(),
			'registered'          => $app->panel_manager()->get( $panel->get_name() ) === $panel,
			'section'             => $page->get_section()->get_id(),
			'page'                => $page_id,
			'mode'                => $page->get_type(),
			'types'               => $panel->components()->all(),
			'fields'              => array(),
			'graph'               => $graph,
			'registration_issues' => count( $page->field_notices() ) + count( $panel->notices()[ $page_id ] ?? array() ),
			'assets'              => array(),
			'asset_errors'        => array(),
			'css_publish_failed'  => (bool) $panel->css()->diagnostic( $ctx['language'] ),
		);
		foreach ( $app->assets()->records() as $handle => $asset ) {
			$report['assets'][ $handle ] = array_intersect_key( $asset, array_flip( array( 'type', 'version', 'dependencies' ) ) );
		}
		foreach ( $app->assets()->diagnostics() as $error ) {
			$report['asset_errors'][] = $error->get_error_code();
		}
		$nodes = DependencyAnalyzer::nodes( $defs );
		foreach ( is_array( $nodes ) ? $nodes : array() as $path => $node ) {
			$record = $node['args'];
			$type   = $record['type'];
			if ( ! $panel->components()->has( $type ) ) {
				$report['fields'][ $path ] = array(
					'type'  => $type,
					'error' => 'unknown_component_type',
				);
				continue;
			}
			$schema                    = $engine->component( $type )->get_schema() + Schema::COMMON;
			$report['fields'][ $path ] = array(
				'type'      => $type,
				'arguments' => array_keys( array_intersect_key( Definition::arguments( $record ), $schema ) ),
				'schema'    => array_map(
					static function ( $rule ) {
						$type = $rule['type'] ?? $rule;
						return is_array( $type ) ? 'enum' : $type;
					},
					$schema
				),
			);
		}
		if ( null !== $values && 'automatic' === $page->get_type() && ! isset( $graph['error'] ) ) {
			try {
				$effective        = $engine->effective_values( $defs, $values, $ctx );
				$states           = PhpEvaluator::get_components_states( $defs, $effective, $ctx );
				$rules            = $panel->css()->inspect_page( $page_id, $effective, $ctx );
				$report['states'] = is_wp_error( $states ) ? array( 'error' => $states->get_error_code() ) : $states;
				$report['rules']  = is_wp_error( $rules ) ? array( 'error' => $rules->get_error_code() ) : $rules;
			} catch ( \Throwable $error ) {
				$report['inspection_error'] = 'invalid_component_configuration';
			}
		}
		return $report;
	}
}
