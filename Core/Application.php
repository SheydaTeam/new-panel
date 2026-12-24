<?php
/**
 * Sheyda Panel Application.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Core;

use Sheyda\Panel\Components\Catalog;
use Sheyda\Panel\Form\FormEngine;
use Sheyda\Panel\Panel\Component\ComponentEngine;
use Sheyda\Panel\Panel\Assets\AssetManager;
use Sheyda\Panel\Panel\PanelManager;
use Sheyda\Panel\Panel\Renderer\Renderer;

/** Owns one framework registration lifecycle for the current WordPress request. */
final class Application {
	/**
	 * Stores the Instance value.
	 *
	 * @var self|null
	 */
	private static $instance;

	/**
	 * Stores the Components value.
	 *
	 * @var Registry Sealed base catalog.
	 */
	private $components;

	/**
	 * Stores the Panels value.
	 *
	 * @var PanelManager
	 */
	private $panels;
	/**
	 * Stores the Engine value.
	 *
	 * @var mixed
	 */
	private $engine;
	/**
	 * Stores the Assets value.
	 *
	 * @var mixed
	 */
	private $assets;

	/**
	 * Stores the Initialized value.
	 *
	 * @var bool
	 */
	private $initialized = false;

	/**
	 * Construct the instance.
	 */
	private function __construct() {
		$this->components = Registry::base( Catalog::TYPES );
		$this->assets     = new AssetManager();
		$this->engine     = new ComponentEngine( $this->components, $this->assets );
		$this->panels     = new PanelManager( new Renderer( dirname( __DIR__ ) . '/Templates' ) );
	}

	/**
	 * Prevent cloning the instance.
	 */
	private function __clone() {}

	/**
	 * Return the request-wide Application. Construction performs no settings I/O.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Attach WordPress integrations once. Clients may call before or after WP init.
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}
		$this->initialized = true;
		if ( wp_doing_ajax() ) {
			\Sheyda\Panel\Panel\Ajax\PanelActions::register();
		}
		add_action( 'admin_notices', array( $this->panels, 'display_notices' ) );
		$this->load_translations();
	}

	/**
	 * Register the project's translation path and load Whitebox at WordPress init or later.
	 */
	public function load_translations(): void {
		if ( ! did_action( 'init' ) ) {
			add_action( 'init', array( $this, 'load_translations' ), 1 );
			return;
		}
		load_plugin_textdomain( 'sheyda-panel', false, dirname( plugin_basename( SHEYDA_PANEL_FILE ) ) . '/languages' );
		load_textdomain( 'mj-whitebox', dirname( SHEYDA_PANEL_FILE ) . '/Libs/vendor/mjkhajeh/whitebox/languages/mj-whitebox-' . get_locale() . '.mo' );
	}

	/**
	 * Return the single Panel Manager for this request.
	 */
	public function panel_manager(): PanelManager {
		return $this->panels;
	}

	/**
	 * Return the framework's sealed base registry. Clients extend their own Panel scope.
	 */
	public function components(): Registry {
		return $this->components;
	}
	/**
	 * Handle Component engine.
	 */
	public function component_engine(): ComponentEngine {
		return $this->engine;
	}

	/**
	 * Handle Assets.
	 */
	public function assets(): AssetManager {
		return $this->assets;
	}

	/**
	 * Open a fresh standalone definition/registry scope, sharing request-wide asset collection.
	 *
	 * @param string $instance_id Instance id.
	 */
	public function form( string $instance_id ): FormEngine {
		return new FormEngine( $instance_id, $this->components, $this->assets );
	}
}
