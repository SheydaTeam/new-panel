<?php
namespace Sheyda\Panel\Core;

use Sheyda\Panel\Components\ComponentRegistry;
use Sheyda\Panel\Components\ComponentEngine;
use Sheyda\Panel\Panel\PanelManager;
use Sheyda\Panel\Panel\Renderer\TemplateRenderer;
use Sheyda\Panel\Extensions\ExtensionRegistry;
use Sheyda\Panel\DynamicTags\DynamicTagRegistry;
use Sheyda\Panel\MetaBox\MetaBoxExtension;

class Application {

	private static $instance = null;
	private $initialized = false;
	private $global_registry;
	private $panel_manager;
	private $component_engine;
	private $renderer;
	private $hooks;
	private $extensions;
	private $dynamic_tags;
	private $metabox;

	private function __construct() {}

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		if ( $this->initialized ) {
			return $this;
		}

		$this->hooks = Hooks::instance();
		$this->global_registry = new ComponentRegistry();
		$framework_dir = defined( 'SHEYDA_DIR' ) ? SHEYDA_DIR : dirname( __DIR__ ) . '/';
		require_once $framework_dir . 'Components/register_builtins.php';
		\Sheyda\Panel\Components\sheyda_panel_register_builtin_components( $this->global_registry );
		$this->panel_manager = new PanelManager();
		$this->component_engine = new ComponentEngine( $this->global_registry );
		$this->renderer = new TemplateRenderer();
		$this->extensions = new ExtensionRegistry();
		$this->dynamic_tags = new DynamicTagRegistry();
		$this->metabox = new MetaBoxExtension();
		$this->initialized = true;

		if ( function_exists( 'add_action' ) ) {
			add_action( 'admin_notices', array( $this->panel_manager, 'render_duplicate_notices' ) );
			add_action( 'admin_menu', array( $this->panel_manager, 'register_menu_pages' ), 9 );
		}
		if ( class_exists( '\\Sheyda\\Panel\\AJAXFactory' ) ) {
			\Sheyda\Panel\AJAXFactory::register(
				array(
					'action' => 'panel_save',
					'class' => '\\Sheyda\\Panel\\Panel\\Ajax\\PanelSaveController',
					'function' => 'save',
					'guest' => false,
					'user' => true,
				)
			);
		}

		$this->hooks->do_action( 'sheyda/panel/register', array( $this ) );
		return $this;
	}

	public function is_initialized() {
		return $this->initialized;
	}

	public function panel_manager() {
		return $this->panel_manager;
	}

	public function component_registry() {
		return $this->global_registry;
	}

	public function component_engine() {
		return $this->component_engine;
	}

	public function renderer() {
		return $this->renderer;
	}

	public function hooks() {
		return $this->hooks;
	}

	public function extensions() {
		return $this->extensions;
	}

	public function dynamic_tags() {
		return $this->dynamic_tags;
	}

	public function metabox() {
		return $this->metabox;
	}

	public function component_engine_for_registry( ComponentRegistry $registry ) {
		return new ComponentEngine( $registry );
	}
}
