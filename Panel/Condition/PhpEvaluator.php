<?php
namespace Sheyda\Panel\Panel\Condition;

class PhpEvaluator {

	private static function is_error( $value ) {
		if ( function_exists( 'is_wp_error' ) ) {
			return is_wp_error( $value );
		}
		return $value instanceof \WP_Error;
	}

	public static function validate_definition( $definition ) {
		if ( ! is_array( $definition ) || empty( $definition ) ) {
			return new \WP_Error( 'invalid_condition', 'Condition definition must be a non-empty array.' );
		}
		if ( isset( $definition['relation'] ) ) {
			if ( ! in_array( $definition['relation'], array( 'AND', 'OR' ), true ) ) {
				return new \WP_Error( 'invalid_condition_relation', 'Condition relation must be AND or OR.' );
			}
			if ( ! isset( $definition['conditions'] ) || ! is_array( $definition['conditions'] ) || empty( $definition['conditions'] ) ) {
				return new \WP_Error( 'invalid_condition_group', 'Condition group must contain conditions.' );
			}
			foreach ( $definition['conditions'] as $condition ) {
				$result = self::validate_definition( $condition );
				if ( self::is_error( $result ) ) {
					return $result;
				}
			}
			return true;
		}
		if ( ! isset( $definition['name'], $definition['operator'] ) ) {
			return new \WP_Error( 'invalid_condition_leaf', 'Condition leaves require name and operator.' );
		}
		$operator = $definition['operator'];
		if ( ! in_array( $operator, array( '==', '!=', '===', '!==', '>', '>=', '<', '<=', 'contains', 'not_contains', 'in', 'not_in', 'empty', 'not_empty', 'is_null', 'is_set' ), true ) ) {
			return new \WP_Error( 'invalid_condition_operator', 'Unsupported Condition operator.' );
		}
		if ( in_array( $operator, array( 'in', 'not_in' ), true ) && ( ! array_key_exists( 'value', $definition ) || ! is_array( $definition['value'] ) ) ) {
			return new \WP_Error( 'invalid_condition_operand', 'The in/not_in operator requires an array.' );
		}
		if ( in_array( $operator, array( '>', '>=', '<', '<=' ), true ) && ! array_key_exists( 'value', $definition ) ) {
			return new \WP_Error( 'invalid_condition_operand', 'Relational operators require a numeric operand.' );
		}
		return true;
	}

	public static function get_dependencies( $definition, $context = array() ) {
		$valid = self::validate_definition( $definition );
		if ( self::is_error( $valid ) ) {
			return $valid;
		}
		$paths = array();
		$collect = function ( $node ) use ( &$collect, &$paths ) {
			if ( isset( $node['relation'] ) ) {
				foreach ( $node['conditions'] as $child ) {
					$collect( $child );
				}
				return;
			}
			if ( isset( $node['name'] ) ) {
				$paths[] = $node['name'];
			}
		};
		$collect( $definition );
		return array_values( array_unique( $paths ) );
	}

	public static function analyze_dependencies( array $component_definitions, $context = array() ) {
		$definitions = array();
		foreach ( $component_definitions as $id => $args ) {
			$definitions[ $id ] = $args;
		}
		return DependencyAnalyzer::analyze( $definitions );
	}

	public static function evaluate( $definition, array $values, array $context = array() ) {
		$valid = self::validate_definition( $definition );
		if ( self::is_error( $valid ) ) {
			return $valid;
		}
		if ( isset( $definition['relation'] ) ) {
			$results = array();
			foreach ( $definition['conditions'] as $condition ) {
				$result = self::evaluate( $condition, $values, $context );
				if ( self::is_error( $result ) ) {
					return $result;
				}
				$results[] = $result;
			}
			return 'AND' === $definition['relation'] ? ! in_array( false, $results, true ) : in_array( true, $results, true );
		}
		if ( false !== strpos( $definition['name'], '*' ) ) {
			$resolved = PathResolver::wildcard_values( $values, $definition['name'], $context );
			if ( empty( $resolved ) ) {
				return false;
			}
			$quantifier = isset( $definition['quantifier'] ) ? $definition['quantifier'] : 'any';
			if ( 'all' === $quantifier ) {
				foreach ( $resolved as $value ) {
					$result = self::evaluate_leaf( $definition, true, $value );
					if ( self::is_error( $result ) || false === $result ) {
						return $result;
					}
				}
				return true;
			}
			foreach ( $resolved as $value ) {
				$result = self::evaluate_leaf( $definition, true, $value );
				if ( true === $result ) {
					return true;
				}
				if ( self::is_error( $result ) ) {
					return $result;
				}
			}
			return false;
		}
		$result = PathResolver::resolve( $values, $definition['name'], $context );
		return self::evaluate_leaf( $definition, $result['exists'], $result['value'] );
	}

	private static function evaluate_leaf( array $definition, $exists, $value ) {
		$operator = $definition['operator'];
		if ( 'is_set' === $operator ) {
			return $exists;
		}
		if ( ! $exists ) {
			return false;
		}
		if ( 'is_null' === $operator ) {
			return null === $value;
		}
		if ( 'empty' === $operator ) {
			return null === $value || '' === $value || ( is_string( $value ) && '' === trim( $value ) ) || ( is_array( $value ) && empty( $value ) );
		}
		if ( 'not_empty' === $operator ) {
			return !( null === $value || '' === $value || ( is_string( $value ) && '' === trim( $value ) ) || ( is_array( $value ) && empty( $value ) ) );
		}
		if ( ! array_key_exists( 'value', $definition ) ) {
			return false;
		}
		$expected = $definition['value'];
		if ( '==' === $operator || '!=' === $operator ) {
			$result = self::normalized_scalar_equal( $value, $expected );
			return '!=' === $operator ? ! $result : $result;
		}
		if ( '===' === $operator || '!==' === $operator ) {
			$result = self::strict_equal( $value, $expected );
			return '!==' === $operator ? ! $result : $result;
		}
		if ( in_array( $operator, array( '>', '>=', '<', '<=' ), true ) ) {
			if ( ! is_numeric( $value ) || ! is_numeric( $expected ) ) {
				return new \WP_Error( 'invalid_condition_operand', 'Relational operands must be numeric.' );
			}
			$a = (float) $value;
			$b = (float) $expected;
			if ( '>' === $operator ) return $a > $b;
			if ( '>=' === $operator ) return $a >= $b;
			if ( '<' === $operator ) return $a < $b;
			return $a <= $b;
		}
		if ( 'contains' === $operator || 'not_contains' === $operator ) {
			if ( is_string( $value ) && is_string( $expected ) ) {
				$result = false !== strpos( $value, $expected );
			} elseif ( is_array( $value ) ) {
				$result = in_array( $expected, $value, true );
			} else {
				$result = false;
			}
			return 'not_contains' === $operator ? ! $result : $result;
		}
		if ( 'in' === $operator || 'not_in' === $operator ) {
			$result = in_array( $value, $expected, true );
			return 'not_in' === $operator ? ! $result : $result;
		}
		return false;
	}

	private static function strict_equal( $a, $b ) {
		return gettype( $a ) === gettype( $b ) && $a === $b;
	}

	private static function normalized_scalar_equal( $a, $b ) {
		if ( is_bool( $a ) || is_bool( $b ) ) {
			return is_bool( $a ) && is_bool( $b ) && $a === $b;
		}
		if ( is_numeric( $a ) && is_numeric( $b ) ) {
			return (float) $a === (float) $b;
		}
		if ( is_string( $a ) && is_string( $b ) ) {
			return $a === $b;
		}
		if ( null === $a || null === $b ) {
			return null === $a && null === $b;
		}
		return self::strict_equal( $a, $b );
	}

	public static function get_component_state( $component_args, array $values, array $context = array() ) {
		$inherited = isset( $context['inherited_state'] ) ? $context['inherited_state'] : array();
		$visible = ! isset( $inherited['visible'] ) || true === $inherited['visible'];
		if ( isset( $component_args['conditions'] ) && ! empty( $component_args['conditions'] ) ) {
			$result = self::evaluate( $component_args['conditions'], $values, $context );
			if ( self::is_error( $result ) ) return $result;
			$visible = $visible && $result;
		}
		$disabled = ! empty( $component_args['disabled'] ) || ! empty( $inherited['disabled'] );
		if ( isset( $component_args['disabled_conditions'] ) && ! empty( $component_args['disabled_conditions'] ) ) {
			$result = self::evaluate( $component_args['disabled_conditions'], $values, $context );
			if ( self::is_error( $result ) ) return $result;
			$disabled = $disabled || $result;
		}
		$readonly = ! empty( $component_args['readonly'] ) || ! empty( $inherited['readonly'] );
		if ( isset( $component_args['readonly_conditions'] ) && ! empty( $component_args['readonly_conditions'] ) ) {
			$result = self::evaluate( $component_args['readonly_conditions'], $values, $context );
			if ( self::is_error( $result ) ) return $result;
			$readonly = $readonly || $result;
		}
		$editable = $visible && ! $disabled && ! $readonly;
		return array( 'visible' => $visible, 'disabled' => $disabled, 'readonly' => $readonly, 'editable' => $editable, 'protected' => ! $editable );
	}

	public static function get_components_states( array $component_definitions, array $values, array $context = array() ) {
		$states = array();
		foreach ( $component_definitions as $id => $args ) {
			$item_context = $context;
			$item_context['component_id'] = $id;
			$item_context['component_path'] = isset( $context['component_path'] ) ? array_merge( $context['component_path'], array( $id ) ) : array( $id );
			$states[ $id ] = self::get_component_state( $args, $values, $item_context );
			if ( self::is_error( $states[ $id ] ) ) return $states[ $id ];
		}
		return $states;
	}
}
