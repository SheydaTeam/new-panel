<?php
/**
 * Sheyda Panel Dependency Analyzer.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Condition;

use Sheyda\Panel\Utils\Identity;

/** Index structural definitions once, expanding wildcards only against runtime rows. */
final class DependencyAnalyzer {
	/**
	 * Handle Nodes.
	 *
	 * @param array $definitions Definitions.
	 * @param array $context Context.
	 */
	public static function nodes( array $definitions, array $context = array() ) {
		$nodes  = array();
		$ids    = array();
		$prefix = isset( $context['repeater'] ) ? array_merge( $context['repeater']['path'], array( $context['repeater']['uuid'] ) ) : array();
		$error  = self::index( $definitions, $context, $prefix, '', array(), $nodes, $ids );
		return null !== $error ? $error : $nodes;
	}

	/**
	 * Handle Index.
	 *
	 * @param array  $fields Fields.
	 * @param array  $ctx Ctx.
	 * @param array  $prefix Prefix.
	 * @param string $parent_path Parent path.
	 * @param array  $guards Guards.
	 * @param array  $nodes Nodes.
	 * @param array  $ids Ids.
	 */
	private static function index( array $fields, array $ctx, array $prefix, string $parent_path, array $guards, array &$nodes, array &$ids ) {
		foreach ( $fields as $key => $args ) {
			if ( $args instanceof \Sheyda\Panel\Panel\Component\Definition ) {
				$args = $args->record();
			}
			$id = is_array( $args ) ? ( $args['id'] ?? ( is_string( $key ) ? $key : null ) ) : null;
			if ( ! Identity::is_valid( $id ) || in_array( $id, array( '_page_parts', '__page_present', '__sheyda_panel_order', '__sheyda_panel_meta' ), true ) || isset( $ids[ $id ] ) ) {
				return PhpEvaluator::error( isset( $ids[ is_scalar( $id ) ? $id : '' ] ) ? 'duplicate_component_id' : 'invalid_component_id', array_merge( $ctx, array( 'component_id' => is_string( $id ) ? $id : '' ) ) );
			}
			$ids[ $id ]            = true;
			$args['id']            = $id;
			$path                  = array_merge( $prefix, array( $id ) );
			$name                  = implode( '.', $path );
			$ctx['component_path'] = $path;
			$ctx['component_id']   = $id;
			$nodes[ $name ]        = array(
				'args'    => $args,
				'path'    => $path,
				'parent'  => $parent_path,
				'context' => $ctx,
				'guards'  => $guards,
			);
			$type                  = $args['type'] ?? '';
			if ( ! is_array( $args['fields'] ?? array() ) || ! is_array( $args['tabs'] ?? array() ) || ( ! is_array( $args['buttons'] ?? array() ) && 'notice' === $type ) ) {
				return PhpEvaluator::error( 'invalid_nested_definition', $ctx );
			}
			if ( 'repeater' === $type ) {
				$error = self::index( $args['fields'] ?? array(), Path::row( $ctx, $path, '*' ), array_merge( $path, array( '*' ) ), $name, array(), $nodes, $ids );
				if ( $error ) {
					return $error;
				}
			}
			foreach ( $args['tabs'] ?? array() as $tab ) {
				if ( ! is_array( $tab ) || ! is_array( $tab['fields'] ?? array() ) ) {
					return PhpEvaluator::error( 'invalid_nested_definition', $ctx );
				}
				$guard = array( 'disabled' => ! empty( $tab['disabled'] ) );
				foreach ( array(
					'condition'          => 'conditions',
					'disabled_condition' => 'disabled_conditions',
				) as $from => $to ) {
					if ( isset( $tab[ $from ] ) ) {
						$guard[ $to ] = $tab[ $from ];
					}
				}
				$error = self::index( $tab['fields'] ?? array(), $ctx, $path, $name, $guard, $nodes, $ids );
				if ( $error ) {
					return $error;
				}
			}
			if ( 'notice' === $type ) {
				$buttons = array();
				foreach ( $args['buttons'] ?? array() as $button ) {
					if ( ! is_array( $button ) ) {
						return PhpEvaluator::error( 'invalid_nested_definition', $ctx );
					}
					$buttons[] = array( 'type' => 'button' ) + $button;
				}
				$error = self::index( $buttons, $ctx, $path, $name, array(), $nodes, $ids );
				if ( $error ) {
					return $error;
				}
			}
		}
		return null;
	}

	/**
	 * Handle Analyze.
	 *
	 * @param array $definitions Definitions.
	 * @param array $context Context.
	 */
	public static function analyze( array $definitions, array $context ) {
		$nodes = self::nodes( $definitions, $context );
		if ( is_wp_error( $nodes ) ) {
			return $nodes;
		}
		$edges = array();
		foreach ( $nodes as $path => $node ) {
			$deps = '' === $node['parent'] ? array() : array( $node['parent'] );
			$part = $context['parts'][ $node['args']['part_id'] ?? '' ] ?? array();
			foreach ( array( $node['args'], $node['guards'], isset( $part['condition'] ) ? array( 'conditions' => $part['condition'] ) : array() ) as $args ) {
				foreach ( PhpEvaluator::CHANNELS as $key => $channel ) {
					if ( ! array_key_exists( $key, $args ) ) {
						continue;
					}
					$ctx  = array_merge( $node['context'], array( 'condition_channel' => $channel ) );
					$refs = PhpEvaluator::get_dependencies( $args[ $key ], $ctx );
					if ( is_wp_error( $refs ) ) {
						return $refs;
					}
					foreach ( $refs as $ref ) {
						if ( ! isset( $nodes[ $ref ] ) ) {
							// A concrete Repeater UUID addresses the same registered wildcard definition.
							foreach ( $nodes as $pattern => $candidate ) {
								$segments = explode( '.', $ref );
								if ( count( $segments ) !== count( $candidate['path'] ) ) {
									continue;
								}
								foreach ( $candidate['path'] as $i => $segment ) {
									if ( '*' !== $segment && $segments[ $i ] !== $segment ) {
										continue 2;
									}
								}
								$ref = $pattern;
								break;
							}
						}
						if ( ! isset( $nodes[ $ref ] ) ) {
							return PhpEvaluator::error( 'unknown_component_path', $ctx, array( 'name' => $ref ) );
						}
						$deps[] = $ref;
					}
				}
			}
			$edges[ $path ] = array_values( array_unique( $deps ) );
		}
		$order = array();
		$stack = array();
		$visit = static function ( $path ) use ( &$visit, &$stack, &$order, $edges, $nodes ) {
			if ( isset( $stack[ $path ] ) ) {
				$cycle   = array_slice( array_keys( $stack ), $stack[ $path ] );
				$cycle[] = $path;
				return new \WP_Error(
					'circular_condition_dependency',
					'Circular Component condition: ' . implode( ' → ', $cycle ),
					array_merge(
						array_intersect_key( $nodes[ $path ]['context'], array_flip( array( 'page_id', 'component_id', 'component_path' ) ) ),
						array(
							'reason' => 'circular_condition_dependency',
							'cycles' => array( $cycle ),
							'paths'  => array_values( array_unique( $cycle ) ),
						)
					)
				);
			}
			if ( ! isset( $order[ $path ] ) ) {
				$stack[ $path ] = count( $stack );
				foreach ( $edges[ $path ] as $dependency ) {
					$error = $visit( $dependency );
					if ( $error ) {
						return $error;
					}
				}
				unset( $stack[ $path ] );
				$order[ $path ] = true;
			}
			return null;
		};
		foreach ( array_keys( $nodes ) as $path ) {
			$error = $visit( $path );
			if ( $error ) {
				return $error;
			}
		}
		return array(
			'valid'        => true,
			'order'        => array_keys( $order ),
			'dependencies' => $edges,
			'cycles'       => array(),
		);
	}

	/**
	 * Handle Instances.
	 *
	 * @param array $pattern Pattern.
	 * @param array $values Values.
	 * @param array $ctx Ctx.
	 * @param array $path Path.
	 */
	public static function instances( array $pattern, array $values, array $ctx, array $path = array() ): \Generator {
		if ( ! $pattern ) {
			$ctx['component_path'] = $path;
			$ctx['component_id']   = end( $path );
			yield $ctx;
			return;
		}
		$key = array_shift( $pattern );
		if ( '*' !== $key ) {
			yield from self::instances( $pattern, $values, $ctx, array_merge( $path, array( $key ) ) );
			return;
		}
		$rows = Path::matches( $values, $path )[0] ?? array();
		foreach ( is_array( $rows ) ? array_keys( $rows ) : array() as $uuid ) {
			yield from self::instances( $pattern, $values, Path::row( $ctx, $path, $uuid ), array_merge( $path, array( $uuid ) ) );
		}
	}

	/**
	 * Handle State.
	 *
	 * @param array $node Node.
	 * @param array $ctx Ctx.
	 * @param array $values Values.
	 * @param array $states States.
	 */
	public static function state( array $node, array $ctx, array $values, array $states ) {
		$path = $ctx['component_path'];
		if ( '' !== $node['parent'] ) {
			$parent_path            = implode( '.', array_slice( $path, 0, count( explode( '.', $node['parent'] ) ) ) );
			$ctx['inherited_state'] = $states[ $parent_path ] ?? array();
		}
		$part_id = $node['args']['part_id'] ?? '';
		if ( isset( $ctx['parts'][ $part_id ] ) ) {
			$part                  = $ctx['parts'][ $part_id ];
			$inherited             = $ctx['inherited_state'] ?? array();
			$inherited['disabled'] = ! empty( $inherited['disabled'] ) || ! ( $values['_page_parts'][ $part_id ] ?? ( $part['default_enabled'] ?? true ) );
			if ( isset( $part['condition'] ) ) {
				$visible = PhpEvaluator::evaluate( $part['condition'], $values, $ctx );
				if ( is_wp_error( $visible ) ) {
					return $visible;
				}
				$inherited['visible'] = ( $inherited['visible'] ?? true ) && $visible;
			}
			$ctx['inherited_state'] = $inherited;
		}
		if ( $node['guards'] ) {
			$guard = PhpEvaluator::get_component_state( $node['guards'], $values, $ctx );
			if ( is_wp_error( $guard ) ) {
				return $guard;
			}
			$ctx['inherited_state'] = $guard;
		}
		return PhpEvaluator::get_component_state( $node['args'], $values, $ctx );
	}

	/**
	 * Handle States.
	 *
	 * @param array $definitions Definitions.
	 * @param array $values Values.
	 * @param array $context Context.
	 */
	public static function states( array $definitions, array $values, array $context ) {
		$graph = self::analyze( $definitions, $context );
		if ( is_wp_error( $graph ) ) {
			return $graph;
		}
		$nodes  = self::nodes( $definitions, $context );
		$states = array();
		foreach ( $graph['order'] as $key ) {
			foreach ( self::instances( $nodes[ $key ]['path'], $values, $context ) as $ctx ) {
				$state = self::state( $nodes[ $key ], $ctx, $values, $states );
				if ( is_wp_error( $state ) ) {
					return $state;
				}
				$states[ implode( '.', $ctx['component_path'] ) ] = $state;
			}
		}
		return $states;
	}
}
