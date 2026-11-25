<?php
namespace Sheyda\Panel\Debug;

use Sheyda\Panel\Components\ComponentRegistry;
use Sheyda\Panel\Panel\Panel;

class DebugDiagnostics {

	public static function panel( Panel $panel ) {
		$sections = array();
		foreach ( $panel->get_sections() as $section ) {
			$pages = array();
			foreach ( $section->get_pages() as $page ) {
				$components = array();
				foreach ( $page->get_component_definitions() as $component_id => $definition ) {
					$components[] = array(
						'id' => $component_id,
						'args' => $definition->get_args(),
					);
				}
				$pages[] = array(
					'id' => $page->get_id(),
					'type' => $page->get_type(),
					'components' => $components,
				);
			}
			$sections[] = array(
				'id' => $section->get_id(),
				'args' => $section->get_args(),
				'pages' => $pages,
			);
		}
		return array(
			'panel' => $panel->get_name(),
			'args' => $panel->get_args(),
			'sections' => $sections,
		);
	}

	public static function registry( ComponentRegistry $registry ) {
		return $registry->get_registered_types();
	}

	public static function component( $type, ComponentRegistry $registry ) {
		$class = $registry->resolve( $type );
		if ( null === $class ) {
			return array( 'registered' => false );
		}
		$instance = new $class();
		return array(
			'registered' => true,
			'class' => $class,
			'value_type' => $instance->get_value_type(),
			'database_schema' => $instance->get_schema(),
			'defaults' => $instance->get_defaults(),
		);
	}
}
