<?php
namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Core\Utils;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;
use Sheyda\Panel\Components\ComponentRegistry;
use Sheyda\Panel\Components\ComponentEngine;
use Sheyda\Panel\Panel\Submission\PanelSubmissionProcessor;
use Sheyda\Panel\Panel\Renderer\PanelRenderer;
use Sheyda\Panel\Panel\Search\PanelSearch;
use Sheyda\Panel\Panel\Storage\AutomaticOptionStorage;
use Sheyda\Panel\Panel\Update\UpdateManager;
use Sheyda\Panel\Panel\Migration\MigrationManager;
use Sheyda\Panel\Panel\CSS\CssCompiler;
use Sheyda\Panel\Panel\CSS\CssAssetStorage;
use Sheyda\Panel\Panel\ImportExport\PanelImportExport;

class Panel {

	private $args;
	private $sections = array();
	private $components;
	private $submission_processor;
	private $search;
	private $renderer;
	private $update_manager;
	private $migration_manager;
	private $css_compiler;
	private $import_export;

	public function __construct( array $args ) {
		foreach ( array( 'name', 'page_title', 'menu_title', 'menu_slug' ) as $required ) {
			if ( ! isset( $args[ $required ] ) || '' === $args[ $required ] ) {
				throw new InvalidArgumentException( 'Missing required Panel argument: ' . $required );
			}
		}
		if ( ! Utils::is_path_id( $args['name'] ) ) {
			throw new InvalidArgumentException( 'Panel name must match ^[A-Za-z0-9_-]+$.' );
		}
		$this->args = array_merge(
			array(
				'menu_parent' => '',
				'menu_icon' => '',
				'menu_position' => null,
				'menu_capability' => 'manage_options',
				'admin_bar' => false,
				'default_page' => '',
				'sidebar' => true,
				'options_name' => '',
				'version' => '',
				'schema_version' => 1,
			),
			$args
		);
		$application = \Sheyda\Panel\Core\Application::instance();
		$application->init();
		$global_registry = $application->component_registry();
		$this->components = new ComponentManager( $global_registry );
		$this->submission_processor = new PanelSubmissionProcessor( $this );
		$this->renderer = new PanelRenderer( $this );
		$this->search = new PanelSearch( $this );
		$this->update_manager = new UpdateManager();
		$option_name = isset( $this->args['options_name'] ) ? $this->args['options_name'] : '';
		$this->migration_manager = new MigrationManager( $this->update_manager, new AutomaticOptionStorage( $option_name ) );
		$this->css_compiler = new CssCompiler( new CssAssetStorage() );
		$this->import_export = new PanelImportExport( $this );
	}

	public function get_name() {
		return $this->args['name'];
	}

	public function get_args() {
		return $this->args;
	}

	public function get_menu_capability() {
		return $this->args['menu_capability'];
	}

	public function components() {
		return $this->components;
	}

	public function component_engine() {
		return new ComponentEngine( $this->components );
	}

	public function submission_processor() {
		return $this->submission_processor;
	}

	public function search() {
		return $this->search;
	}

	public function renderer() {
		return $this->renderer;
	}

	public function render() {
		return $this->renderer->render();
	}

	public function render_sidebar( $args = array() ) {
		return $this->renderer->render_sidebar();
	}

	public function render_page_part( $part_or_id, $content_callback, $args = array(), $context = array() ) {
		$part = is_object( $part_or_id ) ? $part_or_id : null;
		if ( null === $part && isset( $context['page_id'] ) ) {
			$page = $this->get_page( $context['page_id'] );
			$part = null !== $page ? $page->get_part( $part_or_id ) : null;
		}
		if ( null === $part ) {
			throw new InvalidArgumentException( 'Unknown Page Part.' );
		}
		return $this->renderer->render_page_part( $part, $content_callback, $args, $context );
	}

	public function reset( $scope = array() ) {
		$scope = is_array( $scope ) ? $scope : array();
		$args = $this->get_args();
		$storage = new AutomaticOptionStorage( isset( $args['options_name'] ) ? $args['options_name'] : '' );
		$language = isset( $scope['language'] ) ? $scope['language'] : '';
		$existing = $storage->read( $language );
		$page_id = isset( $scope['page_id'] ) ? $scope['page_id'] : '';
		$component_id = isset( $scope['component_id'] ) ? $scope['component_id'] : '';
		if ( '' === $page_id ) {
			$existing = array();
		} elseif ( '' === $component_id ) {
			if ( isset( $scope['part_id'] ) ) {
				$part_id = $scope['part_id'];
				if ( isset( $existing[ $page_id ]['_page_parts'][ $part_id ] ) ) {
					unset( $existing[ $page_id ]['_page_parts'][ $part_id ] );
				}
				$page = $this->get_page( $page_id );
				if ( null !== $page ) {
					$part = $page->get_part( $part_id );
					if ( null !== $part ) {
						foreach ( $page->get_component_definitions() as $component_id_for_reset => $definition ) {
							if ( null !== $definition->get_part() && $definition->get_part()->get_id() === $part_id ) {
								unset( $existing[ $page_id ][ $component_id_for_reset ] );
							}
						}
					}
				}
			} else {
				unset( $existing[ $page_id ] );
			}
		} elseif ( isset( $existing[ $page_id ][ $component_id ] ) ) {
			unset( $existing[ $page_id ][ $component_id ] );
		}
		if ( '' !== $storage->get_option_name() ) {
			$storage->write( $existing, $language );
		}
		return true;
	}

	public function add_migration( $target_version, $callback ) {
		return $this->update_manager->add_migration( $target_version, $callback );
	}

	public function migration_manager() {
		return $this->migration_manager;
	}

	public function css_compiler() {
		return $this->css_compiler;
	}

	public function import_export() {
		return $this->import_export;
	}

	public function compile_css( array $rules, $language = '', $site_id = null ) {
		if ( empty( $rules ) ) {
			return false;
		}
		$css = $this->css_compiler->compile( $rules );
		if ( '' === $css ) {
			return false;
		}
		$storage = new CssAssetStorage();
		return $storage->write( $this->get_name(), $css, $language, $site_id );
	}

	public function add_section( array $args ) {
		if ( ! isset( $args['id'] ) || ! Utils::is_path_id( $args['id'] ) ) {
			throw new InvalidArgumentException( 'Section id must match ^[A-Za-z0-9_-]+$.' );
		}
		if ( isset( $this->sections[ $args['id'] ] ) ) {
			throw new InvalidArgumentException( 'Duplicate Section id: ' . $args['id'] );
		}
		$section = new Section( $this, $args );
		$this->sections[ $args['id'] ] = $section;
		return $section;
	}

	public function get_sections() {
		return $this->sections;
	}

	public function get_section( $section_id ) {
		return isset( $this->sections[ $section_id ] ) ? $this->sections[ $section_id ] : null;
	}

	public function get_page( $page_id ) {
		foreach ( $this->sections as $section ) {
			$page = $section->get_page( $page_id );
			if ( null !== $page ) {
				return $page;
			}
		}
		return null;
	}

	public function render_component( $type_or_definition, $args = array(), $context = array() ) {
		if ( is_object( $type_or_definition ) && method_exists( $type_or_definition, 'get_args' ) ) {
			$definition = $type_or_definition->get_args();
			$type = isset( $definition['type'] ) ? $definition['type'] : '';
			$args = array_merge( $definition, $args );
		} else {
			$type = $type_or_definition;
		}
		$class = $this->components->resolve( $type );
		if ( null === $class ) {
			throw new InvalidArgumentException( 'Unknown Component type: ' . $type );
		}
		$instance = new $class();
		$normalized = array_merge( $instance->get_defaults(), $args );
		$value = array_key_exists( 'value', $args )
			? $args['value']
			: ( array_key_exists( 'default', $normalized ) ? $normalized['default'] : null );
		return $instance->render( $normalized, $value, $context );
	}
}
