<?php
/**
 * Sheyda Panel Icon Picker Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\IconPicker;

use Sheyda\Panel\Components\Button\ButtonComponent;
use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Select an icon from registered groups and request its optional local frontend stylesheet. */
class IconPickerComponent extends BuiltinComponent {
	protected const TYPE     = 'icon_picker';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'file_url'         => 'string',
		'enqueue_frontend' => 'boolean',
		'library'          => 'array',
	);
	protected const DEFAULTS = array( 'enqueue_frontend' => false );

	/**
	 * Declare local frontend assets. Only Icon Picker may enqueue frontend icon assets;
	 * all other built-in Components must return an empty array.
	 *
	 * @param array $context Runtime context.
	 * @return array Asset definitions.
	 */
	public function get_frontend_assets( array $context = array() ): array {
		return ! empty( $context['args']['enqueue_frontend'] ) ? $this->get_assets( $context ) : array();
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
		if ( '' === $value ) {
			return true;
		}
		foreach ( $args['library'] ?? array() as $group ) {
			foreach ( $group['icons'] as $key => $label ) {
				if ( ( is_string( $key ) ? $key : $label ) === $value ) {
					return true;
				}
			}
		}
		return $this->invalid();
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
		$html = '<input' . Html::control(
			$args,
			$context,
			array(
				'type'  => 'hidden',
				'class' => 'shp_icon_picker-input',
				'value' => $value,
			)
		) . '><i data-sheyda-icon-preview aria-hidden="true" class="' . esc_attr( (string) $value ) . '"></i>' . ButtonComponent::action( 'icon-open', __( 'Select icon', 'sheyda-panel' ), 'shp_button primary select-icon' ) . ButtonComponent::action( 'icon-clear', __( 'Remove icon', 'sheyda-panel' ), 'shp_button secondary remove-icon' ) . '<dialog aria-label="' . esc_attr( '' !== $args['label'] ? $args['label'] : $args['id'] ) . '">';
		foreach ( $args['library'] ?? array() as $group ) {
			$html .= '<fieldset><legend>' . esc_html( $group['label'] ?? '' ) . '</legend>';
			foreach ( $group['icons'] as $key => $label ) {
				$icon = is_string( $key ) ? $key : $label;
				if ( ! is_string( $key ) ) {
					$label = ucwords( str_replace( array( '-', '_' ), ' ', $icon ) );
				}
				$html .= ButtonComponent::control( $label, array( 'data-sheyda-icon' => $icon ), array( 'start' => $icon ) );
			}
			$html .= '</fieldset>';
		}
		return $html . ButtonComponent::action( 'icon-close', __( 'Close', 'sheyda-panel' ) ) . '</dialog>';
	}
}
