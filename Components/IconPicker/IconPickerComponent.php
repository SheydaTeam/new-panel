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
		'file_url'           => 'string',
		'enqueue_frontend'   => 'boolean',
		'library'            => 'array',
		'select_button_text' => 'string',
		'change_button_text' => 'string',
		'remove_button_text' => 'string',
		'popup_title'        => 'string',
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
		$id       = $context['dom_id'];
		$value    = (string) $value;
		$selected = '' !== $value;
		$locked   = ! empty( $context['state']['disabled'] ) || ! empty( $context['state']['readonly'] );
		$select   = $args['select_button_text'] ?? __( 'Select icon', 'sheyda-panel' );
		$change   = $args['change_button_text'] ?? __( 'Change icon', 'sheyda-panel' );
		$title    = $args['popup_title'] ?? ( '' !== $args['label'] ? $args['label'] : $select );

		// Associate the field label with the visible button, keeping the form value separate.
		$html  = '<div class="shp_icon-picker-wrap"><input' . Html::control(
			$args,
			$context,
			array(
				'id'    => $id . '-value',
				'type'  => 'hidden',
				'class' => 'shp_icon_picker-input',
				'value' => $value,
			)
		) . '>';
		$html .= ButtonComponent::control(
			$selected ? $change : $select,
			array(
				'id'                 => $id,
				'class'              => 'shp_icon-picker-add-button shp_button primary',
				'data-sheyda-action' => 'icon-open',
				'data-select-text'   => $select,
				'data-change-text'   => $change,
				'aria-haspopup'      => 'dialog',
				'aria-controls'      => $id . '-popup',
				'aria-describedby'   => $id . '-error',
				'disabled'           => $locked,
			),
			$selected ? array( 'start' => 'shp_button-icon shp_button-icon-start ' . $value ) : array()
		);
		$html .= ButtonComponent::control(
			$args['remove_button_text'] ?? __( 'Remove icon', 'sheyda-panel' ),
			array(
				'class'              => 'shp_icon-picker-remove-button shp_button borderless',
				'data-sheyda-action' => 'icon-clear',
				'disabled'           => $locked,
				'hidden'             => ! $selected,
			),
			array( 'start' => 'shp_button-icon shp_button-icon-start sheyda-icon-trash-bin-minimalistic' )
		);
		return $html . $this->popup( $id, $title, $args['library'] ?? array(), $value ) . '</div>';
	}

	/** Render a named icon-only control with a tooltip. */
	private function icon_button( string $label, string $icon, array $attrs ): string {
		return ButtonComponent::control(
			'',
			$attrs + array(
				'class'      => 'shp_button borderless icon_only',
				'aria-label' => $label,
				'title'      => $label,
			),
			array(
				'start'      => $icon,
				'text_class' => '',
			)
		);
	}

	/** Render the searchable library inside the browser's modal focus boundary. */
	private function popup( string $id, string $title, array $library, string $value ): string {
		$html  = '<dialog class="shp_icon-picker-popup" id="' . esc_attr( $id . '-popup' ) . '" aria-label="' . esc_attr( $title ) . '">';
		$html .= '<div class="shp_icon-picker-popup-wrap"><div class="shp_icon-picker-popup-header">';
		$html .= '<span class="shp_icon-picker-popup-header-title">' . esc_html( $title ) . '</span>';
		$html .= '<div class="shp_searchbox-wrap shp_icon-picker-popup-header-searchbox-wrap">';
		$html .= '<input type="text" class="shp_searchbox-input" autocomplete="off" autofocus aria-label="' . esc_attr__( 'Search icons', 'sheyda-panel' ) . '" placeholder="' . esc_attr__( 'Search icons…', 'sheyda-panel' ) . '">';
		$html .= '<i class="shp_searchbox-icon sheyda-icon-minimalistic-magnifer" aria-hidden="true"></i></div>';
		$html .= '<div class="shp_icon-picker-popup-header-icon-wrap">';
		$html .= $this->icon_button(
			__( 'Full screen', 'sheyda-panel' ),
			'shp_icon-picker-popup-header-icon sheyda-icon-full-screen',
			array(
				'data-sheyda-action' => 'icon-fullscreen',
				'aria-pressed'       => 'false',
			)
		);
		$html .= $this->icon_button(
			__( 'Close', 'sheyda-panel' ),
			'shp_icon-picker-popup-header-icon sheyda-icon-cross',
			array( 'data-sheyda-action' => 'icon-close' )
		);
		$html .= '</div></div><div class="shp_icon-picker-popup-body">';
		$html .= $this->groups( $id, $library, $value );
		return $html . '</div></div><div class="shp_overlay" data-sheyda-action="icon-close" aria-hidden="true"></div></dialog>';
	}

	/** Pair each category button with its section, even when labels repeat. */
	private function groups( string $id, array $library, string $value ): string {
		$labels   = array();
		$sections = '';
		$active   = null;
		foreach ( $library as $name => $group ) {
			if ( empty( $group['icons'] ) ) {
				continue;
			}
			$section            = $id . '-group-' . count( $labels );
			$labels[ $section ] = $group['label'] ?? ( is_string( $name ) ? $name : __( 'Icons', 'sheyda-panel' ) );
			$sections          .= '<div class="shp_icon-picker-popup-body-content-section" id="' . esc_attr( $section ) . '">';
			$sections          .= '<div class="shp_icon-picker-popup-body-content-section-title">' . esc_html( $labels[ $section ] ) . '</div>';
			$sections          .= '<div class="shp_icon-picker-popup-body-content-section-item-wrap">';
			foreach ( $group['icons'] as $key => $label ) {
				$icon = is_string( $key ) ? $key : $label;
				if ( ! is_string( $key ) || '' === $label ) {
					$label = ucwords( str_replace( array( '-', '_' ), ' ', $icon ) );
				}
				$selected = $icon === $value && '' !== $value;
				if ( $selected && null === $active ) {
					$active = $section;
				}
				$sections .= $this->icon_button(
					$label,
					'shp_icon-picker-popup-body-content-section-item ' . $icon . ( $selected ? ' selected' : '' ),
					array(
						'class'            => 'shp_icon-picker-option',
						'data-sheyda-icon' => $icon,
						'aria-pressed'     => $selected ? 'true' : 'false',
					)
				);
			}
			$sections .= '</div></div>';
		}
		$menu   = '<div class="shp_icon-picker-popup-body-menu">';
		$active = $active ?? array_key_first( $labels );
		foreach ( $labels as $section => $label ) {
			$menu .= ButtonComponent::control(
				$label,
				array(
					'class'              => 'shp_icon-picker-popup-body-menu-item' . ( $active === $section ? ' selected' : '' ),
					'data-sheyda-action' => 'icon-category',
					'aria-controls'      => $section,
					'aria-current'       => $active === $section ? 'true' : 'false',
				),
				array( 'text_class' => '' )
			);
		}
		$empty = '<p role="status"' . ( $labels ? ' hidden' : '' ) . '>' . esc_html__( 'No icons found.', 'sheyda-panel' ) . '</p>';
		return $menu . '</div><div class="shp_icon-picker-popup-body-content-wrap">' . $sections . $empty . '</div>';
	}
}
