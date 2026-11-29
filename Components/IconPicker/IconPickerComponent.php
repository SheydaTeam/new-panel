<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\IconPicker;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

class IconPickerComponent extends BuiltinComponent {
	protected const TYPE     = 'icon_picker';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'file_url'         => 'string',
		'enqueue_frontend' => 'boolean',
		'library'          => 'array',
	);
	protected const DEFAULTS = array( 'enqueue_frontend' => false );

	public function get_frontend_assets( array $context = array() ): array {
		return ! empty( $context['args']['enqueue_frontend'] ) ? $this->get_assets( $context ) : array();
	}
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
	public function render( array $args, $value, array $context = array() ): string {
		$html = '<input' . Html::control(
			$args,
			$context,
			array(
				'type'  => 'hidden',
				'class' => 'shp_icon_picker-input',
				'value' => $value,
			)
		) . '><i data-sheyda-icon-preview aria-hidden="true" class="' . esc_attr( (string) $value ) . '"></i>' . Html::button( 'icon-open', __( 'Select icon', 'sheyda' ), 'shp_button primary select-icon' ) . Html::button( 'icon-clear', __( 'Remove icon', 'sheyda' ), 'shp_button secondary remove-icon' ) . '<dialog aria-label="' . esc_attr( '' !== $args['label'] ? $args['label'] : $args['id'] ) . '">';
		foreach ( $args['library'] ?? array() as $group ) {
			$html .= '<fieldset><legend>' . esc_html( $group['label'] ?? '' ) . '</legend>';
			foreach ( $group['icons'] as $key => $label ) {
				$icon = is_string( $key ) ? $key : $label;
				if ( ! is_string( $key ) ) {
					$label = ucwords( str_replace( array( '-', '_' ), ' ', $icon ) );
				}
				$html .= '<button type="button" data-sheyda-icon="' . esc_attr( $icon ) . '"><i class="' . esc_attr( $icon ) . '"></i>' . esc_html( $label ) . '</button>';
			}
			$html .= '</fieldset>';
		}
		return $html . Html::button( 'icon-close', __( 'Close', 'sheyda' ) ) . '</dialog>';
	}
}
