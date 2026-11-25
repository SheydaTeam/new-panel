<?php
namespace Sheyda\Panel\Panel\Condition;

class DependencyAnalyzer {

	private static function is_error( $value ) {
		if ( function_exists( 'is_wp_error' ) ) {
			return is_wp_error( $value );
		}
		return $value instanceof \WP_Error;
	}

	public static function analyze( array $definitions ) {
		$nodes = array();
		$edges = array();
		foreach ( $definitions as $id => $args ) {
			$nodes[ $id ] = $args;
			$dependencies = array();
			foreach ( array( 'conditions', 'disabled_conditions', 'readonly_conditions' ) as $channel ) {
				if ( isset( $args[ $channel ] ) && is_array( $args[ $channel ] ) && ! empty( $args[ $channel ] ) ) {
					$channel_dependencies = PhpEvaluator::get_dependencies( $args[ $channel ], array() );
					if ( self::is_error( $channel_dependencies ) ) {
						return $channel_dependencies;
					}
					$dependencies = array_merge( $dependencies, $channel_dependencies );
				}
			}
			$edges[ $id ] = array_values( array_unique( $dependencies ) );
		}
		$ordered = array();
		$visiting = array();
		$visited = array();
		$visit = function ( $node ) use ( &$visit, &$edges, &$ordered, &$visited, &$visiting ) {
			if ( isset( $visited[ $node ] ) ) {
				return true;
			}
			if ( isset( $visiting[ $node ] ) ) {
				return new \WP_Error( 'circular_condition_dependency', 'Circular Condition dependency detected.', array( 'cycle' => $node ) );
			}
			$visiting[ $node ] = true;
			foreach ( $edges[ $node ] as $dependency ) {
				if ( isset( $edges[ $dependency ] ) ) {
					$result = $visit( $dependency );
					if ( self::is_error( $result ) ) {
						return $result;
					}
				}
			}
			unset( $visiting[ $node ] );
			$visited[ $node ] = true;
			$ordered[] = $node;
			return true;
		};
		foreach ( array_keys( $nodes ) as $node ) {
			$result = $visit( $node );
			if ( self::is_error( $result ) ) {
				return $result;
			}
		}
		return array( 'valid' => true, 'order' => $ordered, 'dependencies' => $edges, 'cycles' => array() );
	}
}
