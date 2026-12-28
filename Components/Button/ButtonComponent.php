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

	/** Render an action handled by the component event dispatcher. */
	public static function action( string $action, string $label, string $classes = 'shp_button secondary' ): string {
		return self::control(
			$label,
			array(
				'data-sheyda-action' => $action,
				'class'              => $classes,
			)
		);
	}

	/**
	 * Render a framework control without registering a setting. Attribute names
	 * are framework-owned; callers must filter user attributes with Html::custom().
	 * Structural controls can supply their own classes and omit the label wrapper.
	 */
	public static function control( string $label, array $attrs = array(), array $parts = array() ): string {
		$tag = 'link' === ( $attrs['role'] ?? '' ) ? 'a' : 'button';
		if ( 'button' === $tag ) {
			$attrs += array( 'type' => 'button' );
		}
		$attrs += array( 'class' => 'shp_button secondary' );
		$text   = esc_html( $label );
		$class  = $parts['text_class'] ?? 'shp_button-text';
		if ( '' !== $class ) {
			$text = '<span class="' . esc_attr( $class ) . '">' . $text . '</span>';
		}
		foreach ( array( 'start', 'end' ) as $position ) {
			if ( isset( $parts[ $position ] ) ) {
				$icon = '<i aria-hidden="true" class="' . esc_attr( $parts[ $position ] ) . '"></i>';
				$text = 'start' === $position ? $icon . $text : $text . $icon;
			}
		}
		return '<' . $tag . Html::attrs( $attrs ) . '>' . $text . '</' . $tag . '>';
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
		$disabled = 'disable' === $args['state'] || $args['loading'] || $context['state']['disabled'];
		$link     = 'link' === $args['type'];
		$url      = $link ? esc_url_raw( $args['url'] ?? '' ) : null;
		$locked   = $disabled || ! empty( $context['state']['readonly'] );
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
		return self::control(
			'' !== $args['label'] ? $args['label'] : $args['id'],
			$attrs + Html::custom( $args['custom_attrs'] ?? array() ),
			array( $args['icon_position'] => 'sheyda-panel-icon-' . $args['icon_position'] . ' ' . ( $args['icon'] ?? '' ) )
		);
	}
}
