<?php
namespace Sheyda\Panel\Panel\Search;

use Sheyda\Panel\Panel\Panel;

class PanelSearch {

	private $panel;
	private $providers = array();

	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}

	public function add_provider( $callback ) {
		if ( is_callable( $callback ) ) {
			$this->providers[] = $callback;
		}
	}

	public function search( $query ) {
		$query = trim( (string) $query );
		if ( '' === $query ) {
			return array();
		}
		$matches = array();
		foreach ( $this->panel->get_sections() as $section ) {
			$section_args = $section->get_args();
			foreach ( $section->get_pages() as $page ) {
				$page_args = $page->get_args();
				$page_match = array_filter(
					array( isset( $page_args['title'] ) ? $page_args['title'] : '', isset( $page_args['label'] ) ? $page_args['label'] : '' ),
					function ( $text ) use ( $query ) {
						return stripos( (string) $text, $query ) !== false;
					}
				);
				if ( ! empty( $page_match ) ) {
					$matches[] = array(
						'path' => array( $section->get_id(), $page->get_id() ),
						'label' => $page->get_title(),
						'type' => 'page',
						'visible' => true,
					);
				}
				foreach ( $page->get_parts() as $part ) {
					$part_args = $part->get_args();
					if ( stripos( isset( $part_args['title'] ) ? $part_args['title'] : '', $query ) !== false ||
						stripos( isset( $part_args['subtitle'] ) ? $part_args['subtitle'] : '', $query ) !== false ) {
						$matches[] = array(
							'path' => array( $section->get_id(), $page->get_id(), $part->get_id() ),
							'label' => $part_args['title'],
							'type' => 'page_part',
							'visible' => true,
						);
					}
				}
				foreach ( $page->get_component_definitions() as $component_id => $definition ) {
					$args = $definition->get_args();
					if ( isset( $args['searchable'] ) && false === $args['searchable'] ) {
						continue;
					}
					if ( isset( $args['input_type'] ) && 'password' === $args['input_type'] ) {
						continue;
					}
					$text = implode( ' ', array(
						isset( $args['label'] ) ? $args['label'] : '',
						isset( $args['subtitle'] ) ? $args['subtitle'] : '',
						isset( $args['description'] ) ? $args['description'] : '',
						isset( $args['tooltip'] ) ? $args['tooltip'] : '',
					) );
					if ( stripos( $text, $query ) !== false ) {
						$matches[] = array(
							'path' => array( $section->get_id(), $page->get_id(), $component_id ),
							'label' => isset( $args['label'] ) ? $args['label'] : $component_id,
							'type' => 'component',
							'visible' => true,
						);
					}
				}
			}
		}
		foreach ( $this->providers as $provider ) {
			$provided = call_user_func( $provider, $query, $this->panel );
			if ( is_array( $provided ) ) {
				$matches = array_merge( $matches, $provided );
			}
		}
		return $matches;
	}
}
