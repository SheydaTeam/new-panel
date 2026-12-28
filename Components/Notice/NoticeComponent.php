<?php
/**
 * Sheyda Panel Notice Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Notice;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Button\ButtonComponent;

/** Display a notice with optional actions and dismissal. */
class NoticeComponent extends BuiltinComponent {
	protected const TYPE     = 'notice';
	protected const VALUE    = 'none';
	protected const SCHEMA   = array(
		'text'       => 'string',
		'close'      => 'boolean',
		'close_icon' => 'string',
		'icon'       => 'string',
		'type'       => array( 'success', 'warning', 'info', 'error' ),
		'buttons'    => 'array',
	);
	protected const DEFAULTS = array(
		'type'  => 'info',
		'close' => false,
	);

	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $context = array() ): string {
		$html = '<div class="shp_notice shp_notice-' . esc_attr( $args['type'] ) . '"><div class="shp_notice-content-wrap"><div class="shp_notice-title-wrap"><i class="' . esc_attr( $args['icon'] ?? '' ) . '"></i><span class="shp_notice-title">' . esc_html( $args['label'] ) . '</span></div><div class="shp_notice-text">' . wp_kses_post( $args['text'] ?? '' ) . '</div></div><div class="shp_notice-button-wrap">';
		foreach ( $args['buttons'] ?? array() as $button ) {
			$html .= $context['render_child']( 'button', $button );
		}
		if ( $args['close'] ) {
			$html .= ButtonComponent::control(
				__( 'Close', 'sheyda-panel' ),
				array( 'data-sheyda-action' => 'close' ),
				array( 'start' => $args['close_icon'] ?? '' )
			);
		}
		return $html . '</div></div>';
	}
}
