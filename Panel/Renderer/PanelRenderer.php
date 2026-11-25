<?php
namespace Sheyda\Panel\Panel\Renderer;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Storage\AutomaticOptionStorage;

class PanelRenderer {

	private $panel;

	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}

	public function render_sidebar() {
		$html = '<nav class="sheyda-panel-sidebar" aria-label="' . esc_attr__( 'Panel navigation', 'sheyda' ) . '"><div class="shp_menu-wrap">';
		foreach ( $this->panel->get_sections() as $section ) {
			$args = $section->get_args();
			$html .= '<div class="shp_menu-item" data-section-id="' . esc_attr( $section->get_id() ) . '">';
			$html .= '<div class="shp_menu-item-title-wrap"><span class="shp_menu-item-title">' . esc_html( isset( $args['label'] ) ? $args['label'] : $section->get_id() ) . '</span></div>';
			$html .= '<div class="shp_menu-item-sub-wrap">';
			foreach ( $section->get_pages() as $page ) {
				$page_args = $page->get_args();
				$html .= '<button type="button" class="shp_menu-item-sub-item" data-page-id="' . esc_attr( $page->get_id() ) . '">';
				$html .= '<span class="shp_menu-item-sub-item-title">' . esc_html( $page->get_title() ) . '</span></button>';
			}
			$html .= '</div></div>';
		}
		$html .= '</div></nav>';
		return $html;
	}

	public function render_page_part( $part, $content_callback, $args = array(), $context = array() ) {
		$part_args = $part->get_args();
		$checked = isset( $args['value'] ) && false !== $args['value'] && '0' !== (string) $args['value'] && 0 !== $args['value'];
		$page_id = isset( $context['page_id'] ) ? $context['page_id'] : '';
		$name = 'sheyda_panel_submission[pages][' . $page_id . '][_page_parts][' . $part->get_id() . ']';
		$content = is_callable( $content_callback ) ? call_user_func( $content_callback ) : '';
		$html = '<div class="shp_page_part" data-page-part-id="' . esc_attr( $part->get_id() ) . '">';
		$html .= '<div class="shp_page_part-head"><div class="shp_page_part-head-info"><span class="shp_page_part-head-title">' . esc_html( $part_args['title'] ) . '</span>';
		$html .= '<span class="shp_page_part-head-subtitle">' . esc_html( $part_args['subtitle'] ) . '</span></div>';
		$html .= '<div class="shp_page_part-head-status"><label class="shp_switch"><input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
		$html .= '<input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . ( $checked ? ' checked' : '' ) . '><div></div></label></div></div>';
		$html .= '<div class="shp_page_part-body">' . $content . '</div></div>';
		return $html;
	}

	public function render() {
		$args = $this->panel->get_args();
		$nonce_action = 'sheyda_panel_save_' . $this->panel->get_name();
		$nonce = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( $nonce_action ) : '';
		$html = '<div class="sheyda-panel" data-panel-name="' . esc_attr( $this->panel->get_name() ) . '">';
		$html .= '<form class="sheyda-panel-form" method="post" novalidate>';
		$html .= '<input type="hidden" name="sheyda_panel_nonce" value="' . esc_attr( $nonce ) . '">';
		$html .= '<input type="hidden" name="sheyda_panel_submission[panel]" value="' . esc_attr( $this->panel->get_name() ) . '">';
		$html .= '<input type="hidden" name="action" value="sheyda_panel_save">';
		$html .= '<div class="shp_container">';
		$html .= '<aside>' . $this->render_sidebar() . '</aside><main class="shp_content">';

		$storage = new AutomaticOptionStorage( isset( $args['options_name'] ) ? $args['options_name'] : '' );
		$values = $storage->read( function_exists( 'determine_locale' ) ? determine_locale() : '' );

		foreach ( $this->panel->get_sections() as $section ) {
			foreach ( $section->get_pages() as $page ) {
				$page_args = $page->get_args();
				$html .= '<section class="shp_page" data-page-id="' . esc_attr( $page->get_id() ) . '" data-page-type="' . esc_attr( $page->get_type() ) . '">';
				$html .= '<input type="hidden" name="sheyda_panel_submission[pages][' . esc_attr( $page->get_id() ) . '][__page_present]" value="1">';
				$html .= '<h2>' . esc_html( $page->get_title() ) . '</h2>';
				if ( 'custom' === $page->get_type() ) {
					if ( isset( $page_args['render_callback'] ) && is_callable( $page_args['render_callback'] ) ) {
						$custom = call_user_func( $page_args['render_callback'], $this->panel, $page, array( 'mode' => 'custom' ) );
						$html .= is_string( $custom ) ? $custom : '';
					}
				} else {
					$page_values = isset( $values[ $page->get_id() ] ) && is_array( $values[ $page->get_id() ] ) ? $values[ $page->get_id() ] : array();
					foreach ( $page->get_parts() as $part ) {
						$part_args = $part->get_args();
						$part_value = isset( $page_values['_page_parts'][ $part->get_id() ] ) ? $page_values['_page_parts'][ $part->get_id() ] : ( isset( $part_args['default_enabled'] ) ? $part_args['default_enabled'] : true );
						$part_html = '';
						foreach ( $page->get_component_definitions() as $component_id => $definition ) {
							if ( $definition->get_part() && $definition->get_part()->get_id() === $part->get_id() ) {
								$component_args = $definition->get_args();
								$saved_exists = array_key_exists( $component_id, $page_values );
								$context = array(
									'mode' => 'automatic',
									'panel_name' => $this->panel->get_name(),
									'page_id' => $page->get_id(),
									'component_path' => array( $component_id ),
									'saved' => $saved_exists ? $page_values[ $component_id ] : null,
									'saved_exists' => $saved_exists,
								);
								$part_html .= $this->panel->render_component( $definition, array(), $context );
							}
						}
						$html .= $this->render_page_part( $part, function () use ( $part_html ) { return $part_html; }, array( 'value' => $part_value ), array( 'page_id' => $page->get_id() ) );
					}
					foreach ( $page->get_component_definitions() as $component_id => $definition ) {
						if ( null === $definition->get_part() ) {
							$saved_exists = array_key_exists( $component_id, $page_values );
							$context = array(
								'mode' => 'automatic',
								'panel_name' => $this->panel->get_name(),
								'page_id' => $page->get_id(),
								'component_path' => array( $component_id ),
								'saved' => $saved_exists ? $page_values[ $component_id ] : null,
								'saved_exists' => $saved_exists,
							);
							$html .= $this->panel->render_component( $definition, array(), $context );
						}
					}
				}
				$html .= '</section>';
			}
		}
		$html .= '<div class="sheyda-panel-actions"><button type="submit" class="button button-primary">' . esc_html__( 'Save', 'sheyda' ) . '</button></div>';
		$html .= '</main></div></form></div>';
		return $html;
	}
}
