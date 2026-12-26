<?php
/**
 * Sheyda Panel Button Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Button;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Display a configured action button or link without storing a setting. */
class ButtonComponent extends BuiltinComponent {
	protected const TYPE     = 'button';
	protected const VALUE    = 'none';
	protected const SCHEMA   = array(
		'type'          => array( 'link', 'primary', 'secondary', 'delete' ),
		'url'           => 'string',
		'state'         => array( 'enable', 'disable' ),
		'style'         => array( 'normal', 'circle' ),
		'loading'       => 'boolean',
		'icon'          => 'string',
		'icon_position' => array( 'start', 'end' ),
	);
	protected const DEFAULTS = array(
		'type'          => 'primary',
		'state'         => 'enable',
		'style'         => 'normal',
		'loading'       => false,
		'icon_position' => 'start',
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
		$disabled = 'disable' === $args['state'] || $args['loading'] || $context['state']['disabled'];
		$link     = 'link' === $args['type'];
		$url      = $link ? esc_url_raw( $args['url'] ?? '' ) : null;
		$locked   = $disabled || ! empty( $context['state']['readonly'] );
		$tag      = $link ? 'a' : 'button';
		$icon     = '<i aria-hidden="true" class="sheyda-panel-icon-' . esc_attr( $args['icon_position'] ) . ' ' . esc_attr( $args['icon'] ?? '' ) . '"></i>';
		$text     = '<span class="shp_button-text">' . esc_html( '' !== $args['label'] ? $args['label'] : $args['id'] ) . '</span>';
		$attrs    = array(
			'id'                   => $context['dom_id'],
			'type'                 => $link ? null : 'button',
			'hidden'               => ! empty( $context['state']['hidden'] ),
			'href'                 => $link && ! $locked && '' !== $url ? $url : null,
			'data-sheyda-link'     => $url,
			'role'                 => $link ? 'link' : null,
			'aria-disabled'        => $link && $locked ? 'true' : null,
			'disabled'             => ! $link && $disabled,
			'data-option-disabled' => 'disable' === $args['state'] || $args['loading'],
			'class'                => 'shp_button ' . $args['type'] . ' ' . $args['style'],
			'aria-busy'            => $args['loading'] ? 'true' : null,
		);
		return '<' . $tag . Html::attrs( $attrs + Html::custom( $args['custom_attrs'] ?? array() ) ) . '>' . ( 'start' === $args['icon_position'] ? $icon . $text : $text . $icon ) . '</' . $tag . '>';
	}
}
