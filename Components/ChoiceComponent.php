<?php
/**
 * Sheyda Panel Choice Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components;

use Sheyda\Panel\Components\Select\Providers;
use Sheyda\Panel\Core\Exceptions\RegistrationException;

/** Shared normalized choices for dropdowns and grouped controls. */
abstract class ChoiceComponent extends BuiltinComponent {
	/**
	 * Handle Choices.
	 *
	 * @param array $a A.
	 */
	public function choices( array $a ): array {
		$options = 'image_select' === static::TYPE ? ( $a['items'] ?? array() ) : Providers::options( $a );
		$list    = array();
		$walk    = static function ( $items, $group ) use ( &$walk, &$list ) {
			foreach ( $items as $key => $item ) {
				$item = is_array( $item ) ? $item : array( 'label' => $item );
				if ( isset( $item['options'] ) ) {
					if ( ! is_array( $item['options'] ) ) {
						throw new RegistrationException( 'Expected grouped options.' );
					}
					$walk( $item['options'], $item['label'] ?? $key );
					continue;
				}
				$item += array(
					'value' => $key,
					'label' => $key,
					'group' => $group,
				);
				if ( ! is_string( $item['value'] ) && ! is_int( $item['value'] ) ) {
					throw new RegistrationException( 'Invalid option value.' );
				}
				if ( ! is_scalar( $item['label'] ) || ! is_array( $item['custom_attrs'] ?? array() ) ) {
					throw new RegistrationException( 'Invalid option label or attributes.' );
				}
				$list[] = $item;
			}
		};
		$walk( $options, null );
		return $list;
	}

	/**
	 * Return the canonical PHP value type produced/accepted by this Component.
	 *
	 * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
	 * @return string One of: string, integer, number, boolean, array, object, null, none.
	 */
	public function get_value_type( array $args = array() ): string {
		if ( ! empty( $args['multiple'] ) || ( 'checkbox' === static::TYPE && ! isset( $args['multiple'] ) ) ) {
			return 'array';
		}
		if ( 'button_set' === static::TYPE ) {
			return 'string';
		}
		$options = $args['_choices'] ?? $this->choices( $args );
		return $options && count( array_filter( array_column( $options, 'value' ), 'is_int' ) ) === count( $options ) ? 'integer' : 'string';
	}

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		$list = $args['_choices'] ?? $this->choices( $args );
		$type = $this->get_value_type( $args );
		if ( ( 'array' === $type ) !== is_array( $value ) ) {
			return $this->invalid();
		}
		$result = array();
		foreach ( is_array( $value ) ? $value : array( $value ) as $input ) {
			if ( ! is_string( $input ) && ! is_int( $input ) ) {
				return $this->invalid();
			}
			$found    = false;
			$declared = false;
			foreach ( $list as $item ) {
				if ( (string) $input === (string) $item['value'] ) {
					$declared = true;
					if ( ! empty( $item['disabled'] ) ) {
						break;
					}
					$result[] = 'string' === $type ? (string) $item['value'] : $item['value'];
					$found    = true;
					break;
				}
			}
			if ( ! $found && ! $declared && ! empty( $args['ajax'] ) && empty( $args['data'] ) && in_array( $type, array( 'array', 'string' ), true ) && sanitize_text_field( (string) $input ) === (string) $input ) {
				$result[] = (string) $input;
				$found    = true;
			}
			if ( ! $found ) {
				return $this->invalid( 'unknown_choice' );
			}
		}
		return 'array' === $type ? array_values( array_unique( $result, SORT_REGULAR ) ) : $result[0];
	}

	/**
	 * Validate a sanitized value. Return true when valid, otherwise WP_Error.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		return $this->sanitize( $value, $args, $context ) === $value ? true : $this->invalid();
	}

	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $context = array() ): string {
		$list = $args['_choices'] ?? $this->choices( $args );
		if ( ! empty( $args['ajax'] ) && empty( $args['data'] ) ) {
			$known = array_map( 'strval', array_column( $list, 'value' ) );
			foreach ( (array) $value as $option ) {
				if ( is_scalar( $option ) && ! in_array( (string) $option, $known, true ) ) {
					$list[] = array(
						'label' => (string) $option,
						'value' => $option,
						'group' => null,
					);
				}
			}
		}
		$select   = 'select' === static::TYPE;
		$skin     = 'radio' === static::TYPE ? 'radiobtn' : static::TYPE;
		$multiple = 'array' === $this->get_value_type( $args );
		$name     = isset( $context['html_name'] ) ? $context['html_name'] . ( $multiple ? '[]' : '' ) : null;
		$html     = $select ? '<select' . Html::control(
			$args,
			$context,
			array(
				'multiple' => $multiple,
				'required' => ! empty( $context['state']['required'] ),
				'name'     => $name,
				'class'    => 'sheyda-select',
			)
		) . '>' : '';
		$group    = null;
		foreach ( $list as $index => $item ) {
			$selected = null === $value ? ! empty( $item['selected'] ) || ! empty( $item['checked'] ) : in_array( (string) $item['value'], array_map( 'strval', (array) $value ), true );
			if ( $group !== $item['group'] ) {
				$html .= null !== $group ? ( $select ? '</optgroup>' : '</fieldset>' ) : '';
				$group = $item['group'];
				if ( null !== $group ) {
					$html .= $select ? '<optgroup label="' . esc_attr( $group ) . '">' : '<fieldset><legend>' . esc_html( $group ) . '</legend>';
				}
			}
			$attrs = array(
				'value'                => $item['value'],
				'disabled'             => ! empty( $item['disabled'] ) || ( ! $select && $context['state']['disabled'] ),
				'data-option-disabled' => ! empty( $item['disabled'] ),
				'class'                => 'shp_' . $skin . ' ' . implode( ' ', (array) ( $item['classes'] ?? array() ) ),
			) + Html::custom( $item['custom_attrs'] ?? array() );
			if ( isset( $item['id'] ) && is_string( $item['id'] ) ) {
				$attrs['id'] = $context['dom_id'] . '-option-' . bin2hex( $item['id'] );
			}
			if ( $select ) {
				$html .= '<option' . Html::attrs( $attrs + array( 'selected' => $selected ) ) . '>' . esc_html( $item['label'] ) . '</option>';
				continue;
			}
			$attrs += array(
				'id'      => $context['dom_id'] . ( $index ? '-option-' . $index : '' ),
				'name'    => $name,
				'type'    => $multiple ? 'checkbox' : 'radio',
				'checked' => $selected,
			);
			$icon   = empty( $item['icon'] ) ? '' : '<i aria-hidden="true" class="' . esc_attr( $item['icon'] ) . '"></i>';
			$text   = '<span class="shp_' . $skin . '-text">' . esc_html( $item['label'] ) . '</span>';
			$html  .= '<label class="shp_' . $skin . '-wrap"><input' . Html::control( $args, $context, $attrs ) . '>';
			if ( 'image_select' === static::TYPE ) {
				$html .= '<img src="' . esc_url( $item['url'] ?? '' ) . '" alt="' . esc_attr( $item['alt'] ?? '' ) . '" title="' . esc_attr( $item['title'] ?? '' ) . '">';
			}
			$html .= ( 'end' === ( $item['icon_align'] ?? '' ) ? $text . $icon : $icon . $text ) . esc_html( $item['subtitle'] ?? '' ) . '</label>';
		}
		if ( null !== $group ) {
			$html .= $select ? '</optgroup>' : '</fieldset>';
		}
		return '<div class="shp_' . static::TYPE . '-container" data-orientation="' . esc_attr( $args['orientation'] ?? 'vertical' ) . '"' . ( isset( $args['columns'] ) ? ' style="display:grid;grid-template-columns:repeat(' . max( 1, $args['columns'] ) . ',1fr)"' : '' ) . '>' . $html . ( $select ? '</select>' : '' ) . '</div>';
	}
}
