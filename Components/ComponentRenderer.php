<?php
namespace Sheyda\Panel\Components;

use Sheyda\Panel\Core\Utils;

class ComponentRenderer {

	public static function dom_id( array $context ) {
		$parts = array();
		foreach ( array( 'panel_name', 'page_id', 'component_path', 'instance_id' ) as $key ) {
			if ( isset( $context[ $key ] ) ) {
				$parts[] = is_array( $context[ $key ] ) ? implode( '-', $context[ $key ] ) : $context[ $key ];
			}
		}
		$normalized_parts = array();
		foreach ( $parts as $part ) {
			$normalized_parts[] = preg_replace( '/[^A-Za-z0-9_-]+/', '-', (string) $part );
		}
		$base = 'sheyda-' . implode( '-', $normalized_parts );
		if ( '' === trim( $base, '-' ) ) {
			$base = 'sheyda-component-' . md5( wp_json_encode( $context ) );
		}
		return substr( $base, 0, 120 );
	}

	public static function html_name( array $context, array $args ) {
		if ( isset( $context['mode'] ) && 'standalone' === $context['mode'] ) {
			return isset( $args['name'] ) ? $args['name'] : ( isset( $args['id'] ) ? $args['id'] : '' );
		}
		if ( ! isset( $context['page_id'] ) ) {
			return isset( $args['name'] ) ? $args['name'] : ( isset( $args['id'] ) ? $args['id'] : '' );
		}
		$relative = isset( $args['name'] ) && '' !== $args['name']
			? $args['name']
			: ( isset( $args['id'] ) ? $args['id'] : '' );
		return 'sheyda_panel_submission[pages][' . $context['page_id'] . '][' . $relative . ']';
	}

	public static function wrapper( ComponentInterface $component, array $args, $value, array $context, $body ) {
		$dom_id = isset( $context['dom_id'] ) ? $context['dom_id'] : self::dom_id( $context );
		$title = isset( $args['label'] ) ? esc_html( $args['label'] ) : '';
		$subtitle = isset( $args['subtitle'] ) ? esc_html( $args['subtitle'] ) : '';
		$description = isset( $args['description'] ) ? esc_html( $args['description'] ) : '';
		$classes = 'shp_component-wrap ' . esc_attr( isset( $args['wrap_classes'] ) ? $args['wrap_classes'] : '' );
		$html = '<div id="' . esc_attr( $dom_id ) . '" class="' . $classes . '" data-component-type="' . esc_attr( $component->get_type() ) . '"';
		$html .= ' data-component-id="' . esc_attr( isset( $args['id'] ) ? $args['id'] : '' ) . '">';
		$html .= '<div class="shp_component-head">';
		$html .= '' !== $title ? '<div class="shp_component-title">' . $title . '</div>' : '';
		$html .= '' !== $subtitle ? '<div class="shp_component-subtitle">' . $subtitle . '</div>' : '';
		$html .= '</div><div class="shp_component-content">' . $body . '</div>';
		$html .= '' !== $description ? '<div class="shp_component-description">' . $description . '</div>' : '';
		$html .= '<div class="shp_component-error" aria-live="polite" hidden></div></div>';
		return $html;
	}
}
