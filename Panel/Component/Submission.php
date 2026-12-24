<?php
/**
 * Sheyda Panel Submission.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Component;

use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Condition\Path;
use Sheyda\Panel\Condition\PhpEvaluator;
use Sheyda\Panel\Core\Exceptions\RegistrationException;

/** Per-Page calculation against trusted definitions. Owns no persistence. */
final class Submission {
	/**
	 * Stores the Engine value.
	 *
	 * @var mixed
	 */
	private $engine;
	/**
	 * Construct the instance.
	 *
	 * @param ComponentEngine $engine Engine.
	 */
	public function __construct( ComponentEngine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Handle Error.
	 *
	 * @param string $code Code.
	 * @param array  $ctx Ctx.
	 * @param string $message Message.
	 */
	private function error( string $code, array $ctx, string $message = '' ): \WP_Error {
		$data               = array_intersect_key( $ctx, array_flip( array( 'page_id', 'component_id', 'component_path' ) ) );
		$data['reason']     = $code;
		$data['field_path'] = implode( '.', $ctx['component_path'] ?? array() );
		return new \WP_Error( $code, '' !== $message ? $message : __( 'Invalid Component submission.', 'sheyda-panel' ), $data );
	}

	/**
	 * Consume a declared relative HTML name. Empty enclosing maps are pruned.
	 *
	 * @param array $tree Tree.
	 * @param array $parts Parts.
	 * @param mixed $exists Exists.
	 */
	private static function take( array &$tree, array $parts, &$exists ) {
		$key    = array_shift( $parts );
		$exists = array_key_exists( $key, $tree );
		if ( ! $exists ) {
			return null;
		}
		if ( ! $parts ) {
			$value = $tree[ $key ];
			unset( $tree[ $key ] );
			return $value;
		}
		if ( ! is_array( $tree[ $key ] ) ) {
			$exists = false;
			return null;
		}
		$value = self::take( $tree[ $key ], $parts, $exists );
		if ( array() === $tree[ $key ] ) {
			unset( $tree[ $key ] );
		}
		return $value;
	}

	/**
	 * Handle Extract.
	 *
	 * @param array $defs Defs.
	 * @param array $input Input.
	 * @param array $orders Orders.
	 * @param array $ctx Ctx.
	 */
	private function extract( array $defs, array $input, array $orders, array $ctx ) {
		$data = array();
		foreach ( $defs as $field ) {
			$id    = $field['id'];
			$path  = array_merge( $ctx['component_path'] ?? array(), array( $id ) );
			$child = array_merge(
				$ctx,
				array(
					'component_path' => $path,
					'component_id'   => $id,
				)
			);
			$name  = ComponentEngine::name_parts( $field );
			$raw   = self::take( $input, $name, $exists );
			$order = self::take( $orders, $name, $has_order );
			if ( $exists || $has_order ) {
				$data[ $id ] = $this->extract_field( $field, $raw, $exists, $order, $has_order, $child );
				if ( is_wp_error( $data[ $id ] ) && 'unregistered_field_path' === $data[ $id ]->get_error_code() ) {
					return $data[ $id ]; }
			}
		}
		return $input || $orders ? $this->error( 'unregistered_field_path', $ctx ) : $data;
	}

	/**
	 * Delay structural value errors until the owning field's authoritative state is known.
	 *
	 * @param array $field Field.
	 * @param mixed $raw Raw.
	 * @param bool  $exists Exists.
	 * @param mixed $order Order.
	 * @param bool  $has_order Has order.
	 * @param array $child Child.
	 */
	private function extract_field( array $field, $raw, bool $exists, $order, bool $has_order, array $child ) {
		if ( 'repeater' === $field['type'] ) {
			if ( $exists && ! is_array( $raw ) ) {
				return $this->error( 'invalid_rows', $child );
			}
			$raw = $raw ?? array();
			// The order payload is a parallel tree. Its reserved item is never a row identifier.
			if ( $has_order && ( ! is_array( $order ) || ! is_string( $order['order'] ?? null ) || ! is_array( $order['rows'] ?? array() ) || array_diff_key(
				$order,
				array(
					'order' => true,
					'rows'  => true,
				)
			) ) ) {
				return $this->error( 'invalid_row_order', $child );
			}
			$ordered = $has_order ? json_decode( $order['order'] ) : array_keys( $raw );
			if ( ! is_array( $ordered ) || count( array_filter( $ordered, 'is_scalar' ) ) !== count( $ordered ) || count( array_unique( $ordered, SORT_STRING ) ) !== count( $ordered ) || array_diff( array_keys( $order['rows'] ?? array() ), $ordered ) || array_diff( array_keys( $raw ), $ordered ) ) {
				return $this->error( 'invalid_row_order', $child );
			}
			$rows = array();
			foreach ( $ordered as $uuid ) {
				if ( ! is_string( $uuid ) && ! is_int( $uuid ) ) {
					return $this->error( 'invalid_row_structure', $child );
				}
				$row = $raw[ $uuid ] ?? array();
				if ( ! is_array( $row ) ) {
					return $this->error( 'invalid_row_structure', $child );
				}
				$row_ctx                     = $child;
				$row_ctx['component_path'][] = $uuid;
				if ( ! is_array( $order['rows'][ $uuid ] ?? array() ) ) {
					return $this->error( 'invalid_row_order', $child );
				}
				$rows[ $uuid ] = $this->extract( $field['fields'] ?? array(), $row, $order['rows'][ $uuid ] ?? array(), $row_ctx );
				if ( is_wp_error( $rows[ $uuid ] ) ) {
					return $rows[ $uuid ];
				}
			}
			return $rows;
		} elseif ( 'tab' === $field['type'] && ( $exists || $has_order ) ) {
			$children = array();
			foreach ( $field['tabs'] as $tab ) {
				$children = array_merge( $children, $tab['fields'] ?? array() );
			}
			if ( $exists && ! is_array( $raw ) ) {
				return $this->error( 'invalid_tab', $child );
			}
			if ( $has_order && ! is_array( $order ) ) {
				return $this->error( 'invalid_row_order', $child );
			}
			return $this->extract( $children, $raw ?? array(), $order ?? array(), $child );
		} elseif ( $has_order ) {
			return $this->error( 'invalid_row_order', $child );
		}
		return $raw;
	}

	/**
	 * Handle Toggle.
	 *
	 * @param string $id Id.
	 * @param array  $part Part.
	 * @param array  $values Values.
	 * @param array  $submitted Submitted.
	 * @param array  $ctx Ctx.
	 */
	private function toggle( string $id, array $part, array &$values, array &$submitted, array $ctx ) {
		$visible = isset( $part['condition'] ) ? PhpEvaluator::evaluate( $part['condition'], $values, $ctx ) : true;
		if ( is_wp_error( $visible ) ) {
			return $visible;
		}
		if ( ! array_key_exists( $id, $values['_page_parts'] ?? array() ) ) {
			$values['_page_parts'][ $id ] = $part['default_enabled'] ?? true;
		}
		if ( $visible && array_key_exists( $id, $submitted ) ) {
			if ( ! in_array( $submitted[ $id ], array( '0', '1', 0, 1, true, false ), true ) ) {
				return $this->error( 'invalid_part_toggle', $ctx );
			}
			$values['_page_parts'][ $id ] = (bool) $submitted[ $id ];
		}
		unset( $submitted[ $id ] );
		return true;
	}

	/**
	 * Handle Process.
	 *
	 * @param array $defs Defs.
	 * @param array $submitted Submitted.
	 * @param array $previous Previous.
	 * @param array $ctx Ctx.
	 */
	public function process( array $defs, array $submitted, array $previous, array $ctx ) {
		try {
			$ctx['page_value_tree'] = true;
			list( $defs, $issues )  = ( new Definitions( $this->engine, $ctx['locale'] ?? $ctx['language'] ?? get_locale() ) )->prepare( $defs );
			if ( $issues ) {
				return $this->error( 'invalid_definition', $ctx, implode( ' ', $issues ) );
			}
			$graph = PhpEvaluator::analyze_dependencies( $defs, $ctx );
			if ( is_wp_error( $graph ) ) {
				return $graph;
			}
			$nodes   = DependencyAnalyzer::nodes( $defs, $ctx );
			$values  = $this->engine->effective_values( $defs, $previous, $ctx );
			$orders  = $submitted['__sheyda_panel_order'] ?? array();
			$toggles = $submitted['_page_parts'] ?? array();
			unset( $submitted['_page_parts'], $submitted['__sheyda_panel_order'] );
			if ( ! is_array( $orders ) || ! is_array( $toggles ) || array_diff_key( $toggles, $ctx['parts'] ?? array() ) ) {
				return $this->error( 'invalid_page_structure', $ctx );
			}
			$raw = $this->extract( $defs, $submitted, $orders, $ctx );
			if ( is_wp_error( $raw ) ) {
				return $raw;
			}
			$pending_parts = $ctx['parts'] ?? array();
			$states        = array();
			$errors        = new \WP_Error();
			foreach ( $graph['order'] as $key ) {
				$node       = $nodes[ $key ];
				$definition = $node['args'];
				$type       = $definition['type'];
				$definition = Definition::arguments( $definition );
				$c          = $this->engine->component( $type );
				$a          = $this->engine->normalize( $type, $definition, $ctx['locale'] ?? get_locale() );
				$part       = $node['args']['part_id'] ?? null;
				if ( null !== $part && isset( $pending_parts[ $part ] ) ) {
					$valid = $this->toggle( $part, $pending_parts[ $part ], $values, $toggles, $ctx );
					if ( is_wp_error( $valid ) ) {
						return $valid;
					}
					unset( $pending_parts[ $part ] );
				}
				foreach ( DependencyAnalyzer::instances( $node['path'], $values, $ctx ) as $instance ) {
					$path  = $instance['component_path'];
					$state = DependencyAnalyzer::state( $node, $instance, $values, $states );
					if ( is_wp_error( $state ) ) {
						return $state;
					}
					$states[ implode( '.', $path ) ] = $state;
					$incoming                        = Path::matches( $raw, $path );
					$value_type                      = $c->get_value_type( $a );
					if ( 'none' === $value_type ) {
						continue;
					}
					if ( $state['protected'] ) {
						$parent_path = implode( '.', array_slice( $path, 0, $node['parent'] ? count( explode( '.', $node['parent'] ) ) : 0 ) );
						if ( ! empty( $states[ $parent_path ]['protected'] ) ) {
							continue;
						}
						$stored = Path::matches( $previous, $path );
						if ( $stored ) {
							Path::put( $values, $path, $stored[0] );
						} elseif ( array_key_exists( 'value', $a ) ) {
							$defaults = $a;
							unset( $defaults['value'] );
							Path::put( $values, $path, ComponentEngine::fallback( $defaults, $value_type ) );
						}
							continue;
					}
					if ( ! $incoming ) {
						continue;
					}
					$input = $incoming[0];
					if ( is_wp_error( $input ) ) {
						$errors->merge_from( $input );
						continue; }
					if ( '' === $input && 'array' === $value_type && in_array( $type, array( 'multi_text', 'select', 'checkbox', 'button_set', 'file_selector' ), true ) ) {
						$input = array();
					}
					$value = $this->accepted_value( $c, $input, $a, $instance );
					if ( is_wp_error( $value ) ) {
						$errors->merge_from( $value );
						continue;
					}
					if ( in_array( $type, array( 'repeater', 'tab' ), true ) && isset( $a['sanitize_callback'] ) ) {
						Path::put( $raw, $path, $value ); }
					if ( 'repeater' === $type ) {
						$old  = Path::matches( $values, $path )[0] ?? array();
						$rows = array();
						foreach ( $value as $uuid => $row ) {
							$rows[ $uuid ] = $old[ $uuid ] ?? $this->engine->effective_values( $a['fields'], array(), $instance );
						}
						$value = $rows;
					}
					if ( 'tab' !== $type ) {
						Path::put( $values, $path, $value );
					}
				}
			}
			foreach ( $pending_parts as $id => $part ) {
				$valid = $this->toggle( (string) $id, $part, $values, $toggles, $ctx );
				if ( is_wp_error( $valid ) ) {
					return $valid;
				}
			}
			return $errors->has_errors() ? $errors : $values;
		} catch ( RegistrationException $error ) {
			return $this->error( 'invalid_definition', $ctx, $error->getMessage() );
		}
	}

	/**
	 * Validate one registered value identically for form and JSON input.
	 *
	 * @param mixed $c C.
	 * @param mixed $input Input.
	 * @param array $a A.
	 * @param array $instance Instance.
	 */
	public function accepted_value( $c, $input, array $a, array $instance ) {
		try {
			$value = isset( $a['sanitize_callback'] ) ? call_user_func( $a['sanitize_callback'], $input, $a, $instance ) : $c->sanitize( $input, $a, $instance );
			$valid = is_wp_error( $value ) ? $value : $c->validate( $value, $a, $instance );
			if ( true === $valid ) {
				$valid = Schema::accepts( $value, $c->get_value_type( $a ) ) && self::rules( $value, $a['validation'] ?? array() );
			}
			if ( true === $valid && isset( $a['validation_callback'] ) ) {
				$valid = call_user_func( $a['validation_callback'], $value, $a, $instance );
			}
		} catch ( \Throwable $ex ) {
			$valid = false;
		}
		if ( true === $valid ) {
			return $value;
		}
		if ( Schema::sensitive( $a ) ) {
			return $this->error( 'validation_failed', $instance, __( 'Check the value of this protected field.', 'sheyda-panel' ) );
		}
		return $this->error( is_wp_error( $valid ) ? $valid->get_error_code() : 'validation_failed', $instance, is_wp_error( $valid ) ? $valid->get_error_message() : '' );
	}

	/**
	 * Handle Rules.
	 *
	 * @param mixed $value Value.
	 * @param array $rules Rules.
	 */
	private static function rules( $value, array $rules ): bool {
		foreach ( $rules as $name => $limit ) {
			if ( false === $limit ) {
				continue;
			}
			switch ( $name ) {
				case 'required':
					$valid = null !== $value && '' !== $value && array() !== $value;
					break;
				case 'numeric':
					$valid = is_numeric( $value );
					break;
				case 'integer':
					$valid = is_int( $value );
					break;
				case 'string':
					$valid = is_string( $value );
					break;
				case 'url':
					$valid = '' === $value || ( is_string( $value ) && wp_http_validate_url( $value ) );
					break;
				case 'email':
					$valid = '' === $value || ( is_string( $value ) && is_email( $value ) );
					break;
				case 'min':
					$valid = is_numeric( $value ) && $value >= $limit;
					break;
				case 'max':
					$valid = is_numeric( $value ) && $value <= $limit;
					break;
				case 'min_length':
				case 'max_length':
					$len   = is_string( $value ) ? preg_match_all( '/./us', $value ) : -1;
					$valid = $len >= 0 && ( 'min_length' === $name ? $len >= $limit : $len <= $limit );
					break;
				case 'allowed_values':
					$valid = is_array( $limit ) && in_array( $value, $limit, true );
					break;
				default:
					$valid = false;
			}
			if ( ! $valid ) {
				return false;
			}
		}
		return true;
	}
}
