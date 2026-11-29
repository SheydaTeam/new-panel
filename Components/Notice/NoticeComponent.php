<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\Notice;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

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

	public function render( array $args, $value, array $context = array() ): string {
		$html = '<div class="shp_notice shp_notice-' . esc_attr( $args['type'] ) . '"><div class="shp_notice-content-wrap"><div class="shp_notice-title-wrap"><i class="' . esc_attr( $args['icon'] ?? '' ) . '"></i><span class="shp_notice-title">' . esc_html( $args['label'] ) . '</span></div><div class="shp_notice-text">' . wp_kses_post( $args['text'] ?? '' ) . '</div></div><div class="shp_notice-button-wrap">';
		foreach ( $args['buttons'] ?? array() as $button ) {
			$html .= $context['render_child']( 'button', $button );
		}
		return $html . ( $args['close'] ? Html::button( 'close', __( 'Close', 'sheyda' ), $args['close_icon'] ?? '' ) : '' ) . '</div></div>';
	}
}
