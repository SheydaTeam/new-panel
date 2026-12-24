<?php
/**
 * Sheyda Panel Reset.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Storage;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Component\ComponentEngine;
use Sheyda\Panel\Panel\Component\Definition;
use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Condition\Path;

/** Reset uses the registered scope, never the browser's proposed values. */
final class Reset {
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 */
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}
	/**
	 * Handle Invalid.
	 */
	private function invalid() {
		return new \WP_Error( 'invalid_reset_scope', __( 'Choose a registered Automatic reset target.', 'sheyda-panel' ) );
	}
	/**
	 * Build typed defaults recursively. Every materialized Repeater row gets a new key.
	 *
	 * @param array $field Field.
	 * @param array $overrides Overrides.
	 */
	private function default_for( array $field, array $overrides ): array {
		$type       = $field['type'];
		$engine     = $this->panel->component_engine();
		$a          = $engine->normalize( $type, Definition::arguments( $field ), get_locale() );
		$value_type = $engine->component( $type )->get_value_type( $a );
		if ( 'none' === $value_type ) {
			return array();
		}
		$initial = ComponentEngine::fallback( $a, $value_type );
		unset( $a['value'] );
		$id        = $a['id'];
		$specified = array_key_exists( $id, $overrides );
		$value     = $specified ? $overrides[ $id ] : ComponentEngine::fallback( $a, $value_type );
		if ( 'repeater' === $type ) {
			$rows = array();
			foreach ( (array) ( $specified ? $value : ( $a['default'] ?? array() ) ) as $row ) {
				$rows[ wp_generate_uuid4() ] = $this->children( $a['fields'], (array) $row );
			}
			return array(
				'store' => true,
				'value' => $rows,
			);
		}
		if ( 'tab' === $type ) {
			$children = array();
			foreach ( $a['tabs'] as $tab ) {
				$children += $this->children( $tab['fields'] ?? array(), (array) $value );
			}
			$initial_tree = $engine->effective_values( array( $field ), array(), array() );
			return array(
				'store' => $children !== $initial_tree[ $id ],
				'value' => $children,
			);
		}
		return array(
			'store' => $initial !== $value,
			'value' => $value,
		);
	}
	/**
	 * Handle Children.
	 *
	 * @param array $fields Fields.
	 * @param array $row Row.
	 */
	private function children( array $fields, array $row ): array {
		$result = array();
		foreach ( $fields as $field ) {
			$default = $this->default_for( $field, $row );
			if ( $default ) {
				$result[ $field['id'] ] = $default['value'];
			}
		}
		return $result;
	}
	/**
	 * Handle Run.
	 *
	 * @param array $target Target.
	 */
	public function run( array $target ) {
		$scope = $target['scope'] ?? '';
		if ( ! in_array( $scope, array( 'panel', 'section', 'page', 'part', 'component' ), true ) ) {
			return $this->invalid();
		}
		$pages = $this->panel->get_pages();
		if ( 'section' === $scope ) {
			$section = $this->panel->get_section( $target['id'] ?? '' );
			if ( ! $section ) {
				return $this->invalid();
			}
			$pages = $section->get_pages();
		} elseif ( 'panel' !== $scope ) {
			$page = $this->panel->get_page( $target['page_id'] ?? '' );
			if ( ! $page || 'automatic' !== $page->get_type() ) {
				return $this->invalid();
			}
			$pages = array( $page->get_id() => $page );
		}
		$pages = array_filter(
			$pages,
			static function ( $page ) {
				return 'automatic' === $page->get_type();
			}
		);
		if ( ! $pages ) {
			return true;
		}
		$storage = $this->panel->storage();
		$ctx     = $storage->context();
		return $storage->locked(
			function () use ( $pages, $scope, $target, $storage, $ctx ) {
				$snapshot = $storage->prepare( $storage->raw_snapshot( $ctx['language'] ), $ctx );
				if ( is_wp_error( $snapshot ) ) {
					return $snapshot;
				}
				$next   = $snapshot['values'];
				$prefix = 'sheyda/panel/' . $this->panel->get_name() . '/reset/';
				do_action( $prefix . 'before', $this->panel, $target, $ctx );
				foreach ( $pages as $id => $page ) {
						$defs      = $page->get_component_definitions();
						$values    = $next[ $id ] ?? array();
						$target_id = $target['id'] ?? '';
					if ( 'component' === $scope ) {
						$nodes = DependencyAnalyzer::nodes( $defs, array() );
						$found = false;
						foreach ( $nodes as $node ) {
							if ( $node['args']['id'] !== $target_id ) {
								continue;
							}
							$effective = $this->panel->component_engine()->effective_values( $defs, $values, $ctx );
							foreach ( DependencyAnalyzer::instances( $node['path'], $effective, array() ) as $instance ) {
								$path = $instance['component_path'];
								if ( isset( $target['path'] ) && $path !== $target['path'] ) {
									continue;
								}
								$found   = true;
								$default = $this->default_for( $node['args'], array() );
								if ( ! $default ) {
									return $this->invalid();
								}
								if ( count( $path ) > 1 && ! array_key_exists( $path[0], $values ) ) {
									$values[ $path[0] ] = $effective[ $path[0] ];
								}
								if ( $default['store'] ) {
									Path::put( $values, $path, $default['value'] );
								} elseif ( Path::matches( $values, $path ) ) {
									$leaf   = array_pop( $path );
									$parent = &$values;
									foreach ( $path as $segment ) {
										$parent = &$parent[ $segment ];
									}
									unset( $parent[ $leaf ], $parent );
								}
							}
						}
						if ( ! $found ) {
							return $this->invalid();
						}
					} else {
						if ( 'part' === $scope ) {
							if ( ! $page->get_part( $target_id ) ) {
								return $this->invalid();
							}
							unset( $values['_page_parts'][ $target_id ] );
							if ( empty( $values['_page_parts'] ) ) {
								unset( $values['_page_parts'] );
							}
						} else {
							$values = array();
						}
						foreach ( $defs as $field ) {
							if ( 'part' === $scope && ( $field['part_id'] ?? null ) !== $target_id ) {
								continue;
							}
							$default = $this->default_for( $field, array() );
							unset( $values[ $field['id'] ] );
							if ( ! empty( $default['store'] ) ) {
								$values[ $field['id'] ] = $default['value'];
							}
						}
					}
					if ( $values ) {
						$next[ $id ] = $values;
					} else {
						unset( $next[ $id ] );
					}
				}
				$ok = $storage->write( $snapshot, $next, $ctx, $pages );
				if ( true === $ok ) {
					do_action( $prefix . 'after', $this->panel, $target, $ctx );
				}
				return $ok;
			}
		);
	}
}
