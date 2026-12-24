<?php
/**
 * Sheyda Panel Panel.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Core\Registry;
use Sheyda\Panel\Panel\Component\ComponentEngine;
use Sheyda\Panel\Panel\Section\Section;
use Sheyda\Panel\Panel\Page\Page;
use Sheyda\Panel\Panel\Renderer\PanelRenderer;
use Sheyda\Panel\Panel\Submission\PanelSubmissionProcessor;
use Sheyda\Panel\Panel\Storage\OptionStorage;
use Sheyda\Panel\Utils\Identity;
use Sheyda\Panel\Panel\Update\Update;
use Sheyda\Panel\Panel\Migration\MigrationManager;
use Sheyda\Panel\Panel\Assets\CSSCompiler;
use Sheyda\Panel\Panel\ImportExport\Transfer;

/** A Client's named Panel configuration and its independent Component scope. */
final class Panel {
	/** @var array Programmer-supplied configuration with Core defaults. */
	private $args;

	/** @var Registry */
	private $components;
	private $engine;
	private $sections         = array();
	private $pages            = array();
	private $invalid_sections = array();
	private $invalid_pages    = array();
	private $notices          = array();
	private $view;
	private $processor;
	private $storage;
	private $update;
	private $migrations;
	private $css;
	private $transfer;

	/**
	 * Construct a Panel without registering hooks or reading settings.
	 *
	 * @param array $args Panel configuration (TDD §5.2). Registration requires a stable name.
	 * @throws RegistrationException For incompatible configuration. The manager diagnoses invalid names at registration.
	 */
	public function __construct( array $args ) {
		if ( array_key_exists( 'mode', $args ) || array_key_exists( 'page_query_arg', $args ) || array_key_exists( 'direction', $args ) ) {
			throw new RegistrationException( 'Page types, navigation and direction cannot be configured through mode, page_query_arg or direction.' );
		}
		$name       = isset( $args['name'] ) && is_string( $args['name'] ) ? $args['name'] : '';
		$this->args = $args + array(
			'page_title'      => $name,
			'menu_title'      => $name,
			'menu_slug'       => sanitize_key( $name ),
			'menu_capability' => 'manage_options',
			'menu_parent'     => '',
			'menu_icon'       => '',
			'menu_position'   => null,
			'logo'            => '',
			'admin_bar'       => false,
			'sidebar'         => true,
			'default_page'    => '',
			'version'         => '',
			'schema_version'  => 1,
		);
		foreach ( array( 'page_title', 'menu_title', 'menu_slug', 'menu_capability' ) as $key ) {
			if ( array_key_exists( $key, $args ) && ( ! is_string( $args[ $key ] ) || '' === trim( $args[ $key ] ) ) ) {
				throw new RegistrationException( 'Expected a nonempty string for Panel argument: ' . $key );
			}
		}
		if ( sanitize_key( $this->args['menu_slug'] ) !== $this->args['menu_slug'] ) {
			throw new RegistrationException( 'Invalid WordPress menu slug.' );
		}
		foreach ( array( 'menu_parent', 'menu_icon', 'default_page' ) as $key ) {
			if ( ! is_string( $this->args[ $key ] ) ) {
				throw new RegistrationException( 'Expected a string for Panel argument: ' . $key );
			}
		}
		if ( ! is_bool( $this->args['admin_bar'] ) || ! is_int( $this->args['schema_version'] ) || $this->args['schema_version'] < 0 || ! is_string( $this->args['version'] ) ||
			( ! is_bool( $this->args['sidebar'] ) && ! is_array( $this->args['sidebar'] ) ) ||
			( isset( $args['menu_position'] ) && ! is_numeric( $args['menu_position'] ) ) ||
			( isset( $args['i18n'] ) && ! is_array( $args['i18n'] ) ) ) {
			throw new RegistrationException( 'Invalid Panel settings. Check admin_bar, schema_version, sidebar, menu_position and i18n.' );
		}
		$this->components = Application::instance()->components()->for_panel();
		$this->engine     = new ComponentEngine( $this->components, Application::instance()->assets(), $this );
		$this->view       = new PanelRenderer( $this );
		$this->storage    = new OptionStorage( $this );
		$this->update     = new Update( $this );
		$this->migrations = new MigrationManager( $this, $this->update );
		$this->css        = new CSSCompiler( $this );
		$this->transfer   = new Transfer( $this );
		$this->processor  = new PanelSubmissionProcessor( $this, $this->storage );
	}

	/**
	 * Return the original case-sensitive Panel identity.
	 *
	 * @throws RegistrationException If the configuration has no valid Panel name.
	 */
	public function get_name(): string {
		if ( ! Identity::is_valid( $this->args['name'] ?? null ) ) {
			throw new RegistrationException( __( 'Give this Panel a name containing only ASCII letters, digits, underscores or hyphens.', 'sheyda-panel' ) );
		}
		return $this->args['name'];
	}

	/** Return a copy of the Panel configuration (TDD §5.2). */
	public function get_args(): array {
		return $this->args;
	}

	/** Return this Panel's mutable registry, including inherited base Components. */
	public function components(): Registry {
		return $this->components;
	}
	public function component_engine(): ComponentEngine {
		return $this->engine;
	}

	public function render_component( $type, array $args = array(), array $context = array() ): string {
		return $this->view->component( $type, $args, $context );
	}

	public function registration_error( string $message, string $page = '' ): \WP_Error {
		$this->notices[ $page ][] = $message;
		return new \WP_Error( 'invalid_registration', $message );
	}
	public function notices(): array {
		$all = $this->notices;
		foreach ( $this->pages as $id => $page ) {
			$all[ $id ] = array_merge( $all[ $id ] ?? array(), $page->field_notices() );
		}
		return array_filter( $all );
	}
	public function add_section( array $args ) {
		$id = $args['id'] ?? '';
		if ( ! Identity::is_valid( $id ) || ! is_string( $args['label'] ?? null ) || '' === trim( $args['label'] ) ) {
			return $this->registration_error( __( 'A Section requires a path-safe ID and a label.', 'sheyda-panel' ) );
		}
		if ( isset( $this->sections[ $id ] ) || isset( $this->invalid_sections[ $id ] ) ) {
			foreach ( $this->pages as $key => $page ) {
				if ( $page->get_section()->get_id() === $id ) {
					unset( $this->pages[ $key ] );
				}
			}
			unset( $this->sections[ $id ] );
			$this->invalid_sections[ $id ] = true;
			/* translators: %s: stable registration ID. */
			return $this->registration_error( sprintf( __( 'Duplicate Section ID: %s.', 'sheyda-panel' ), $id ) );
		}
		$this->sections[ $id ] = new Section( $this, $args );
		return $this->sections[ $id ];
	}
	public function get_sections(): array {
		return $this->sections;
	}
	public function get_section( $id ) {
		return Identity::is_valid( $id ) ? ( $this->sections[ $id ] ?? null ) : null;
	}
	public function register_page( Section $section, array $args ) {
		$id = $args['id'] ?? '';
		if ( $this->get_section( $section->get_id() ) !== $section || ! Identity::is_valid( $id ) || in_array( $id, array( '__sheyda_panel_meta', '_page_parts', '__page_present', '__sheyda_panel_order' ), true ) ) {
			return $this->registration_error( __( 'Invalid Page or owning Section ID.', 'sheyda-panel' ) );
		}
		if ( isset( $this->pages[ $id ] ) || isset( $this->invalid_pages[ $id ] ) ) {
			unset( $this->pages[ $id ] );
			$this->invalid_pages[ $id ] = true;
			/* translators: %s: stable registration ID. */
			return $this->registration_error( sprintf( __( 'Duplicate Page ID: %s.', 'sheyda-panel' ), $id ) );
		}
		$type = $args['type'] ?? '';
		if ( ! in_array( $type, array( 'automatic', 'custom' ), true ) || ! is_string( $args['title'] ?? null ) || '' === trim( $args['title'] ) ) {
			/* translators: %s: stable registration ID. */
			return $this->registration_error( sprintf( __( 'Page %s requires a title and a valid type.', 'sheyda-panel' ), $id ) );
		}
		if ( array_key_exists( 'get_values_callback', $args ) || ( 'custom' === $type && ( ! is_callable( $args['render_callback'] ?? null ) || ( isset( $args['save_callback'] ) && ! is_callable( $args['save_callback'] ) ) ) ) ) {
			/* translators: %s: stable registration ID. */
			return $this->registration_error( sprintf( __( 'Check the registered callbacks for Page %s.', 'sheyda-panel' ), $id ) );
		}
		if ( 'automatic' === $type && ( ! is_string( $this->args['options_name'] ?? null ) || '' === trim( $this->args['options_name'] ) ) ) {
			/* translators: %s: stable registration ID. */
			return $this->registration_error( sprintf( __( 'Configure a Panel options_name for Automatic Page %s.', 'sheyda-panel' ), $id ) );
		}
		if ( ! is_array( $args['parts'] ?? array() ) || count( array_filter( $args['parts'] ?? array(), 'is_array' ) ) !== count( $args['parts'] ?? array() ) ) {
			/* translators: %s: stable registration ID. */
			return $this->registration_error( sprintf( __( 'Page %s requires an array of Page Part definitions.', 'sheyda-panel' ), $id ) );
		}
		$page               = new Page( $this, $section, $args );
		$this->pages[ $id ] = $page;
		foreach ( $args['parts'] ?? array() as $part ) {
			$page->add_part( $part );
		}
		return $page;
	}
	public function get_pages(): array {
		return $this->pages;
	}
	public function get_page( $id ) {
		return Identity::is_valid( $id ) ? ( $this->pages[ $id ] ?? null ) : null;
	}
	public function submission_processor(): PanelSubmissionProcessor {
		return $this->processor;
	}
	public function add_migration( int $target, callable $callback ): void {
		$this->update->add( $target, $callback );
	}
	public function migrations(): MigrationManager {
		return $this->migrations;
	}
	public function css(): CSSCompiler {
		return $this->css;
	}
	public function transfer(): Transfer {
		return $this->transfer;
	}
	public function automatic_pages(): array {
		return array_filter(
			$this->pages,
			static function ( $page ) {
				return 'automatic' === $page->get_type();
			}
		);
	}
	public function storage(): OptionStorage {
		return $this->storage;
	}
	public function render_page_part( $part_or_id, callable $content_callback, array $args = array(), array $context = array() ): string {
		return $this->view->part( $part_or_id, $content_callback, $args, $context );
	}
	public function render_sidebar( array $args = array() ): string {
		return $this->view->sidebar( $args );
	}
	public function render(): void {
		if ( ! current_user_can( $this->args['menu_capability'] ) ) {
			wp_die( esc_html__( 'You cannot access this Panel.', 'sheyda-panel' ), '', array( 'response' => 403 ) );
		}
		echo $this->view->document();
	}
	public function register_menu(): void {
		$a = $this->args;
		if ( '' === $a['menu_parent'] ) {
			add_menu_page( $a['page_title'], $a['menu_title'], $a['menu_capability'], $a['menu_slug'], array( $this, 'render' ), $a['menu_icon'], $a['menu_position'] );
		} else {
			add_submenu_page( $a['menu_parent'], $a['page_title'], $a['menu_title'], $a['menu_capability'], $a['menu_slug'], array( $this, 'render' ) );
		}
	}
	public function admin_bar( $bar ): void {
		if ( $this->args['admin_bar'] && current_user_can( $this->args['menu_capability'] ) ) {
			$bar->add_node(
				array(
					'id'    => 'sheyda-panel-' . $this->get_name(),
					'title' => esc_html( $this->args['menu_title'] ),
					'href'  => get_admin_url( null, $this->menu_path() ),
				)
			);
		}
	}
	private function menu_path(): string {
		$parent = $this->args['menu_parent'];
		return add_query_arg( 'page', $this->args['menu_slug'], $parent && false !== strpos( $parent, '.php' ) ? $parent : 'admin.php' );
	}
}
