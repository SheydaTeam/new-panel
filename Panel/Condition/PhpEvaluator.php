<?php
/**
 * Sheyda Panel PHP condition evaluator.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Condition;

/** TDD §11.7. The caller supplies the complete value tree and runtime context. */
final class PhpEvaluator {
	const CHANNELS = array(
		'conditions'          => 'visibility',
		'disabled_conditions' => 'disabled',
		'readonly_conditions' => 'readonly',
	);
	const UNARY    = array( 'empty', 'not_empty', 'is_null', 'is_set' );
	const BINARY   = array( '==', '!=', '===', '!==', '>', '>=', '<', '<=', 'contains', 'not_contains', 'in', 'not_in' );

	/**
	 * Handle Error.
	 *
	 * @param string $reason Reason.
	 * @param array  $context Context.
	 * @param array  $leaf Leaf.
	 */
	public static function error( string $reason, array $context, array $leaf = array() ): \WP_Error {
		$data           = array_intersect_key( $context, array_flip( array( 'page_id', 'component_id', 'component_path', 'condition_channel' ) ) );
		$data['reason'] = $reason;
		foreach ( array(
			'name'     => 'referenced_path',
			'operator' => 'operator',
		) as $key => $out ) {
			if ( isset( $leaf[ $key ] ) && is_string( $leaf[ $key ] ) ) {
				$data[ $out ] = $leaf[ $key ];
			}
		}
		$where = ! empty( $context['component_id'] ) ? ' (' . $context['component_id'] . ')' : '';
		return new \WP_Error( $reason, 'Invalid Component condition: ' . $reason . $where, $data );
	}

	/**
	 * Handle Numeric.
	 *
	 * @param mixed $value Value.
	 */
	private static function numeric( $value ): bool {
		return is_int( $value ) || is_float( $value ) || ( is_string( $value ) && preg_match( '/\A[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?\z/', trim( $value ) ) );
	}

	/**
	 * Check the operator, path and group structure without consulting any values.
	 *
	 * @param mixed $definition Expected array. Condition leaf or a nested AND/OR group.
	 * @return bool|\WP_Error True for a supported tree, otherwise a diagnostic.
	 */
	public static function validate_definition( $definition ) {
		return self::inspect( $definition, array() );
	}

	/**
	 * Handle Inspect.
	 *
	 * @param mixed $d D.
	 * @param array $ctx Ctx.
	 */
	private static function inspect( $d, array $ctx ) {
		if ( ! is_array( $d ) ) {
			return self::error( 'invalid_definition', $ctx );
		}
		if ( array_key_exists( 'relation', $d ) || array_key_exists( 'conditions', $d ) ) {
			if ( ! in_array( $d['relation'] ?? '', array( 'AND', 'OR' ), true ) || empty( $d['conditions'] ) || ! is_array( $d['conditions'] ) || ( array_key_exists( 'operator', $d ) || array_key_exists( 'name', $d ) ) ) {
				return self::error( 'invalid_group', $ctx );
			}
			foreach ( $d['conditions'] as $child ) {
				$valid = self::inspect( $child, $ctx );
				if ( true !== $valid ) {
					return $valid;
				}
			}
			return true;
		}
		$op = $d['operator'] ?? null;
		if ( ! Path::valid( $d['name'] ?? null ) ) {
			return self::error( 'invalid_path', $ctx, $d );
		}
		if ( ! in_array( $d['quantifier'] ?? 'any', array( 'any', 'all' ), true ) ) {
			return self::error( 'invalid_quantifier', $ctx, $d );
		}
		if ( in_array( $op, self::UNARY, true ) ) {
			return true;
		}
		if ( ! in_array( $op, self::BINARY, true ) ) {
			return self::error( 'invalid_operator', $ctx, $d );
		}
		if ( ! array_key_exists( 'value', $d ) || ( in_array( $op, array( 'in', 'not_in' ), true ) && ! is_array( $d['value'] ) ) ||
			( in_array( $op, array( '>', '>=', '<', '<=' ), true ) && ! self::numeric( $d['value'] ) ) ) {
			return self::error( 'invalid_operand', $ctx, $d );
		}
		return true;
	}

	/**
	 * Resolve the value paths referenced by a Condition in the caller's row or navigation scope.
	 *
	 * @param mixed $definition Expected array. Single Condition or group.
	 * @param mixed $context Expected array. Optional Page, Repeater and navigation context.
	 * @return array|\WP_Error Referenced logical paths, or a malformed definition/path diagnostic.
	 */
	public static function get_dependencies( $definition, $context = array() ) {
		if ( ! is_array( $context ) ) {
			return self::error( 'invalid_context', array() );
		}
		$valid = self::inspect( $definition, $context );
		if ( true !== $valid ) {
			return $valid;
		}
		if ( isset( $definition['name'] ) ) {
			$parts = Path::segments( $definition['name'], $context );
			return null === $parts ? self::error( 'invalid_scope', $context, $definition ) : array( implode( '.', $parts ) );
		}
		$paths = array();
		foreach ( $definition['conditions'] as $child ) {
			$deps = self::get_dependencies( $child, $context );
			if ( is_wp_error( $deps ) ) {
				return $deps;
			}
			$paths = array_merge( $paths, $deps );
		}
		return array_values( array_unique( $paths ) );
	}

	/**
	 * Evaluate a Condition against the supplied value tree without reading storage or the request.
	 *
	 * @param mixed $definition Expected array. Condition leaf or group.
	 * @param mixed $values Expected array. Caller-supplied canonical field values.
	 * @param mixed $context Expected array. Optional information for relative and cross-Page navigation paths.
	 * @return bool|\WP_Error Condition result, or a path, type or definition error.
	 */
	public static function evaluate( $definition, $values, $context = array() ) {
		if ( ! is_array( $context ) || ! is_array( $values ) ) {
			return self::error( 'invalid_context', array() );
		}
		$valid = self::inspect( $definition, $context );
		return true === $valid ? self::tree( $definition, $values, $context ) : $valid;
	}

	/**
	 * Handle Tree.
	 *
	 * @param array $d D.
	 * @param array $values Values.
	 * @param array $ctx Ctx.
	 */
	private static function tree( array $d, array $values, array $ctx ) {
		$results = array();
		if ( isset( $d['relation'] ) ) {
			foreach ( $d['conditions'] as $child ) {
				$result = self::tree( $child, $values, $ctx );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$results[] = $result;
			}
			return 'AND' === $d['relation'] ? ! in_array( false, $results, true ) : in_array( true, $results, true );
		}
		$parts = Path::segments( $d['name'], $ctx );
		if ( null === $parts ) {
			return self::error( 'invalid_scope', $ctx, $d );
		}
		if ( isset( $ctx['repeater'] ) && empty( $ctx['page_value_tree'] ) && ! array_key_exists( $ctx['repeater']['path'][0], $values ) && preg_match( '/^@(current|sibling)\./', $d['name'] ) ) {
			$parts = array_slice( explode( '.', $d['name'] ), 1 );
		}
		foreach ( Path::matches( $values, $parts ) as $actual ) {
			$result = self::compare( $actual, $d['operator'], $d['value'] ?? null );
			if ( null === $result ) {
				return self::error( 'invalid_operand', $ctx, $d );
			}
			$results[] = $result;
		}
		return $results && ( 'all' === ( $d['quantifier'] ?? 'any' ) ? ! in_array( false, $results, true ) : in_array( true, $results, true ) );
	}

	/**
	 * Handle Equal.
	 *
	 * @param mixed $a A.
	 * @param mixed $b B.
	 * @param bool  $strict Strict.
	 */
	private static function equal( $a, $b, bool $strict ): bool {
		if ( is_array( $a ) && is_array( $b ) ) {
			if ( count( $a ) !== count( $b ) || array_diff_key( $a, $b ) ) {
				return false;
			}
			foreach ( $a as $key => $v ) {
				if ( ! self::equal( $v, $b[ $key ], $strict ) ) {
					return false;
				}
			}
			return true;
		}
		if ( self::numeric( $a ) && self::numeric( $b ) && ( ! $strict || ( ! is_string( $a ) && ! is_string( $b ) ) ) ) {
			return (float) $a === (float) $b;
		}
		return $a === $b;
	}

	/**
	 * Handle Compare.
	 *
	 * @param mixed  $a A.
	 * @param string $op Op.
	 * @param mixed  $b B.
	 */
	private static function compare( $a, string $op, $b ): ?bool {
		switch ( $op ) {
			case 'is_set':
				return true;
			case 'is_null':
				return null === $a;
			case 'empty':
			case 'not_empty':
				$empty = null === $a || array() === $a || ( is_string( $a ) && preg_match( '/\A\s*\z/u', $a ) );
				return 'empty' === $op ? $empty : ! $empty;
			case '==':
			case '===':
			case '!=':
			case '!==':
				$equal = self::equal( $a, $b, in_array( $op, array( '===', '!==' ), true ) );
				return '!' === $op[0] ? ! $equal : $equal;
			case 'contains':
			case 'not_contains':
				if ( is_string( $a ) && is_string( $b ) ) {
					$found = '' === $b || false !== strpos( $a, $b );
					return 'contains' === $op ? $found : ! $found;
				}
				if ( ! is_array( $a ) ) {
					return null;
				}
				return self::compare( $b, 'contains' === $op ? 'in' : 'not_in', $a );
			case 'in':
			case 'not_in':
				foreach ( $b as $member ) {
					if ( self::equal( $a, $member, true ) ) {
						return 'in' === $op;
					}
				}
				return 'not_in' === $op;
		}
		if ( ! self::numeric( $a ) || ! self::numeric( $b ) ) {
			return null;
		}
		$a = (float) $a;
		$b = (float) $b;
		switch ( $op ) {
			case '>':
				return $a > $b;
			case '<':
				return $a < $b;
			case '>=':
				return $a >= $b;
			default:
				return $a <= $b;
		}
	}

	/**
	 * Resolve visibility, disabled and read-only state with inherited availability.
	 *
	 * @param mixed $component_args Expected array. Registered attributes and optional Condition channels.
	 * @param mixed $values Expected array. Caller-supplied canonical field values.
	 * @param mixed $context Expected array. Optional inherited state and runtime Page/row context.
	 * @return array|\WP_Error Effective visible, disabled, readonly, editable and protected flags or a structured error.
	 */
	public static function get_component_state( $component_args, $values, $context = array() ) {
		if ( ! is_array( $component_args ) || ! is_array( $values ) || ! is_array( $context ) ) {
			return self::error( 'invalid_context', array() );
		}
		$inherited = $context['inherited_state'] ?? array();
		$state     = array(
			'visible'  => $inherited['visible'] ?? true,
			'disabled' => ! empty( $inherited['disabled'] ) || ! empty( $component_args['disabled'] ),
			'readonly' => ! empty( $inherited['readonly'] ) || ! empty( $component_args['readonly'] ),
		);
		foreach ( self::CHANNELS as $key => $channel ) {
			if ( ! array_key_exists( $key, $component_args ) ) {
				continue;
			}
			$context['condition_channel'] = $channel;
			$match                        = self::evaluate( $component_args[ $key ], $values, $context );
			if ( is_wp_error( $match ) ) {
				return $match;
			}
			if ( 'visibility' === $channel ) {
				$state['visible'] = $state['visible'] && $match;
			} else {
				$state[ $channel ] = $state[ $channel ] || $match;
			}
		}
		$state['editable']  = $state['visible'] && ! $state['disabled'] && ! $state['readonly'];
		$state['protected'] = ! $state['editable'];
		return $state;
	}

	/**
	 * Compute the dependency ordering of a registered field tree before evaluating values.
	 *
	 * @param mixed $component_definitions Expected array. Registered Component definitions, including nested children.
	 * @param mixed $context Expected array. Optional Page and container definitions.
	 * @return array|\WP_Error Dependency analysis or a diagnostic for an unresolved reference or cycle.
	 */
	public static function analyze_dependencies( $component_definitions, $context = array() ) {
		if ( ! is_array( $component_definitions ) || ! is_array( $context ) ) {
			return self::error( 'invalid_context', array() );
		}
		return DependencyAnalyzer::analyze( $component_definitions, $context );
	}

	/**
	 * Evaluate a tree of Component states in dependency order using the caller's values.
	 *
	 * @param mixed $component_definitions Expected array. Registered definition tree.
	 * @param mixed $values Expected array. Canonical values with persistent Repeater keys.
	 * @param mixed $context Expected array. Optional scope for row-relative paths and Page Parts.
	 * @return array|\WP_Error Availability indexed by logical instance path or a structured evaluation error.
	 */
	public static function get_components_states( $component_definitions, $values, $context = array() ) {
		if ( ! is_array( $component_definitions ) || ! is_array( $context ) || ! is_array( $values ) ) {
			return self::error( 'invalid_context', array() );
		}
		return DependencyAnalyzer::states( $component_definitions, $values, $context );
	}
}
