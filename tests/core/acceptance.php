<?php
/**
 * CLI integration checks, executed only inside the runner's disposable install.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Core;

use Sheyda\Panel\Components\AbstractComponent;
use Sheyda\Panel\Components\ComponentInterface;
use Sheyda\Panel\Components\Divider\DividerComponent;
use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Core\Exceptions\RenderingException;
use Sheyda\Panel\Core\Hooks;
use Sheyda\Panel\Init;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\Renderer\Renderer;
use Sheyda\Panel\Utils\Identity;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 );
}
$stage = getenv( 'SHEYDA_PANEL_TEST_STAGE' );
if ( 'install' === $stage ) {
	define( 'WP_INSTALLING', true );
}
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) || ! SHEYDA_PANEL_TEST_SITE ) {
	throw new \RuntimeException( 'Use run.py to create a disposable test installation.' );
}
if ( 'install' === $stage ) {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	add_filter( 'pre_wp_mail', '__return_true' );
	wp_install( 'Core tests', 'testadmin', 'test@example.test', false, '', wp_generate_password() );
	update_option( 'active_plugins', array( 'sheyda-panel/Init.php', 'core-client.php' ) );
	switch_theme( 'core-client' );
	exit;
}

require_once __DIR__ . '/LocalDivider.php';
require_once __DIR__ . '/Field.php';

/**
 * Acceptance implementation.
 */
final class Acceptance {
	/**
	 * Stores the Count value.
	 *
	 * @var int
	 */
	private static $count = 0;

	/**
	 * Handle Check.
	 *
	 * @param mixed  $ok Ok.
	 * @param string $label Label.
	 * @throws \RuntimeException When the operation fails.
	 */
	private static function check( $ok, string $label ): void {
		if ( ! $ok ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
			throw new \RuntimeException( 'FAIL: ' . $label );
		}
		++self::$count;
	}

	/**
	 * Handle Rejects.
	 *
	 * @param string   $exception Exception.
	 * @param callable $call Call.
	 * @param string   $label Label.
	 * @throws \RuntimeException When the operation fails.
	 */
	private static function rejects( string $exception, callable $call, string $label ): void {
		try {
			$call();
		} catch ( \Throwable $error ) {
			self::check( $error instanceof $exception, $label . ' (exception class)' );
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
		throw new \RuntimeException( 'FAIL: ' . $label . ' (accepted)' );
	}

	/**
	 * Handle Run.
	 *
	 * @param string $stage Stage.
	 */
	public static function run( string $stage ): void {
		$app     = Application::instance();
		$manager = $app->panel_manager();
		$first   = $manager->get( 'Plugin_A' );
		self::check( $first instanceof Panel && 'First client' === $first->get_args()['page_title'], 'plugin lifecycle and first owner' );
		self::check( $manager->get( 'Theme_A' ) instanceof Panel, 'active theme lifecycle' );
		self::notices( $stage );
		if ( 'first' === $stage ) {
			self::bootstrap( $app );
			self::registry( $app, $first );
			self::component_contract();
			self::hooks( $first );
			self::rendering();
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI test report.
		printf( "%s: %d assertions passed (PHP %s, WP %s)\n", $stage, self::$count, PHP_VERSION, get_bloginfo( 'version' ) );
	}

	/**
	 * Handle Bootstrap.
	 *
	 * @param Application $app App.
	 */
	private static function bootstrap( Application $app ): void {
		global $wpdb, $wp_filter;
		self::check( true === $GLOBALS['sheyda_panel_test_incomplete'], 'incomplete copy defers initialization and queues a dependency notice' );
		self::check( false === has_action( 'admin_notices', array( \Sheyda\Panel\Core\Loader::class, 'missing_dependencies' ) ), 'complete copy recovers and clears the dependency notice' );
		$base    = $app->components();
		$manager = $app->panel_manager();
		$handles = array( wp_scripts()->queue, wp_styles()->queue );
		$hooks   = array( $wp_filter['init']->callbacks, $wp_filter['admin_notices']->callbacks );
		$queries = $wpdb->num_queries;
		include SHEYDA_PANEL_FILE;
		include SHEYDA_PANEL_FILE;
		Init::init();
		$app->init();
		self::check( $queries === $wpdb->num_queries, 'repeated startup performs no database queries' );
		self::check( Application::instance() === $app && $app->components() === $base && $app->panel_manager() === $manager, 'single request lifecycle' );
		self::check( array( $wp_filter['init']->callbacks, $wp_filter['admin_notices']->callbacks ) === $hooks, 'no hook duplication' );
		self::check( array( wp_scripts()->queue, wp_styles()->queue ) === $handles, 'no bootstrap asset enqueue' );
		self::check( 10 === has_action( 'admin_notices', array( $manager, 'display_notices' ) ), 'manager notice is attached' );
		self::check( class_exists( \Sheyda\Panel\AJAXFactory::class ) && class_exists( \Sheyda\Panel\Utils\Users::class ), 'legacy Composer autoload' );
		self::check( class_exists( \MJ\WPORM\Events\Created::class ), 'vendor multi-class autoload preserved' );
		self::check( ( new \MJ\WPORM\SchemaBuilder() )->hasTable( 'options' ), 'WPORM schema builder uses the global connection by default' );
		self::check( ( new \MJ\WPORM\SchemaBuilder( $wpdb ) )->hasTable( 'posts' ), 'WPORM schema builder accepts an explicit connection' );
		\Sheyda\Panel\Includes::main();
		\Sheyda\Panel\Includes::main();
		self::check( class_exists( \MJ\Whitebox\Utils::class ), 'explicit legacy includes remain repeatable' );
		$defaults = \Sheyda\Panel\Utils::check_default(
			array(
				'guest'  => false,
				'action' => '0',
				'nonce'  => null,
			),
			array(
				'guest'  => true,
				'action' => '',
				'nonce'  => '',
			)
		);
		self::check(
			array(
				'guest'  => false,
				'action' => '0',
				'nonce'  => '',
			) === $defaults,
			'Whitebox AJAX registration defaults retain supplied false and zero string'
		);
		self::check( ! \Sheyda\Panel\Utils::check_requires( array( 'field' => 0 ), array( 'field' ) ) && \Sheyda\Panel\Utils::check_requires( array( 'field' => 'present' ), array( 'field' ) ), 'legacy AJAX requires nonempty fields' );
		self::check( '123' === \Sheyda\Panel\Utils::convert_chars( '<b>۱۲۳</b>' ), 'legacy nonce normalizer strips markup and converts Persian digits' );
		self::check( Identity::is_valid( 'A_0-b' ) && ! Identity::is_valid( "bad\n" ) && ! Identity::is_valid( array() ), 'exact token grammar' );
		foreach ( array( 'a.b', '', array(), null ) as $name ) {
			$error = $manager->register( new Panel( array( 'name' => $name ) ) );
			self::check( is_wp_error( $error ) && 'sheyda_panel_invalid_name' === $error->get_error_code() && null === $manager->get( $name ), 'invalid Panel identity rejected' );
		}
		self::check( false !== strpos( self::capture_notices(), 'ASCII letters' ), 'invalid Panel identity produces a corrective admin notice' );
		self::rejects(
			RegistrationException::class,
			static function () {
				new Panel(
					array(
						'name'      => 'ok',
						'menu_slug' => 'Bad slug!',
					)
				);
			},
			'invalid menu slug'
		);
		self::check( is_wp_error( $manager->register( null ) ) && null === $manager->get( array() ), 'invalid Panel registration and lookup' );
	}

	/**
	 * Handle Registry.
	 *
	 * @param Application $app App.
	 * @param Panel       $panel Panel.
	 */
	private static function registry( Application $app, Panel $panel ): void {
		$base  = $app->components();
		$local = $panel->components();
		$other = $app->panel_manager()->get( 'Theme_A' )->components();
		self::check( $base->has( 'divider' ) && DividerComponent::class === $local->resolve( 'divider' ), 'concrete base inherited' );
		self::rejects(
			RegistrationException::class,
			static function () use ( $base ) {
				$base->unregister( 'divider' );
			},
			'global catalog protected'
		);
		self::rejects(
			RegistrationException::class,
			static function () use ( $local ) {
				$local->register( 'divider', Field::class );
			},
			'duplicate inherited registration'
		);
		$local->extend( 'divider', LocalDivider::class );
		self::check( LocalDivider::class === $local->resolve( 'divider' ) && DividerComponent::class === $other->resolve( 'divider' ), 'Panel extension isolation' );
		self::rejects(
			RegistrationException::class,
			static function () use ( $local ) {
				$local->extend( 'divider', Field::class );
			},
			'non-subclass extension'
		);
		$local->override( 'divider', Field::class );
		self::check( Field::class === $local->resolve( 'divider' ), 'explicit override wins' );
		$local->unregister( 'divider' );
		self::check( ! $local->has( 'divider' ) && $base->has( 'divider' ) && $other->has( 'divider' ), 'remove inherited name in one scope only' );
		$local->register( 'divider', DividerComponent::class );
		$local->register( 'field', Field::class );
		self::check( $local->has( 'field' ) && ! $base->has( 'field' ) && ! $other->has( 'field' ), 'new local registration isolated' );
		foreach ( array( 'bad.id', '', null, array() ) as $invalid ) {
			self::rejects(
				RegistrationException::class,
				static function () use ( $local, $invalid ) {
					$local->register( $invalid, Field::class );
				},
				'invalid type token'
			);
		}
		foreach ( array( AbstractComponent::class, ComponentInterface::class, \stdClass::class, 'MissingClass', null ) as $invalid ) {
			self::rejects(
				RegistrationException::class,
				static function () use ( $local, $invalid ) {
					$local->override( 'field', $invalid );
				},
				'invalid Component class'
			);
		}
		self::check( Field::class === $local->resolve( 'field' ), 'failed replacement retains previous mapping' );
		self::rejects(
			RegistrationException::class,
			static function () use ( $local ) {
				$local->override( 'unknown', Field::class );
			},
			'unknown override'
		);
		self::rejects(
			RegistrationException::class,
			static function () use ( $local ) {
				$local->unregister( 'unknown' );
			},
			'unknown removal'
		);
	}

	/**
	 * Handle Component contract.
	 */
	private static function component_contract(): void {
		// Assert the contract independently of the implementation including optional default arrays.
		$methods  = array(
			'get_type'            => array( 'string', '' ),
			'get_defaults'        => array( 'array', '' ),
			'get_schema'          => array( 'array', '' ),
			'get_value_type'      => array( 'string', 'array:args=[]' ),
			'render'              => array( 'string', 'array:args,value,array:context=[]' ),
			'sanitize'            => array( '', 'value,array:args,array:context=[]' ),
			'validate'            => array( '', 'value,array:args,array:context=[]' ),
			'get_assets'          => array( 'array', 'array:context=[]' ),
			'get_frontend_assets' => array( 'array', 'array:context=[]' ),
			'get_data_attributes' => array( 'array', 'array:args,value,array:context=[]' ),
			'get_css_rules'       => array( 'array', 'value,array:args,array:context=[]' ),
		);
		$contract = new \ReflectionClass( ComponentInterface::class );
		self::check( count( $methods ) === count( $contract->getMethods() ), 'exact interface method set' );
		foreach ( $methods as $name => $expected ) {
			$method = $contract->getMethod( $name );
			$params = array();
			foreach ( $method->getParameters() as $param ) {
				$params[] = ( $param->hasType() ? $param->getType()->getName() . ':' : '' ) . $param->getName() .
					( $param->isDefaultValueAvailable() ? '=' . wp_json_encode( $param->getDefaultValue() ) : '' );
			}
			self::check( $method->isPublic() && ! $method->isStatic() && array( $method->hasReturnType() ? $method->getReturnType()->getName() : '', implode( ',', $params ) ) === $expected, $name . ' signature' );
		}
		$divider = new DividerComponent();
		self::check( 'divider' === $divider->get_type() && 'none' === $divider->get_value_type() && false !== strpos( $divider->render( array(), null ), '<hr' ), 'real base type and semantic markup' );
		self::check( array() === $divider->get_schema() && array() === $divider->get_defaults() && array() === $divider->get_assets() && array() === $divider->get_frontend_assets(), 'empty safe declarations' );
		self::check( array() === $divider->get_css_rules( null, array() ) && array() === $divider->get_data_attributes( array(), null ), 'optional rendering defaults' );
		self::check( null === $divider->sanitize( 'posted', array() ) && true === $divider->validate( null, array() ), 'display Component stores no value' );
		$field = new Field();
		self::check( is_wp_error( $field->sanitize( 'raw', array() ) ) && is_wp_error( $field->validate( false, array() ) ), 'missing field rules fail closed' );
	}

	/**
	 * Handle Hooks.
	 *
	 * @param Panel $panel Panel.
	 */
	private static function hooks( Panel $panel ): void {
		$events  = array();
		$page    = new \stdClass();
		$context = array( 'id' => 'request' );
		$args    = array( 'label' => 'A' );
		$results = array( 'general' => array( 'status' => 'saved' ) );
		$prefix  = 'sheyda/panel/Plugin_A/';
		add_action(
			$prefix . 'before_render',
			static function ( $p, $c ) use ( &$events, $panel, $context ) {
				self::check( $p === $panel && $c === $context, 'Panel hook args' );
				$events[] = current_filter();
			},
			10,
			2
		);
		add_action(
			$prefix . 'page/before_render',
			static function ( $pg, $p, $c ) use ( &$events, $page, $panel, $context ) {
				self::check( $pg === $page && $p === $panel && $c === $context, 'Page hook args' );
				$events[] = current_filter();
			},
			10,
			3
		);
		foreach ( array( 20, 5 ) as $priority ) {
			add_filter(
				$prefix . 'component/after_render',
				static function ( $html, $a, $p, $c ) use ( &$events, $args, $panel, $context, $priority ) {
					self::check( $a === $args && $p === $panel && $c === $context, 'Component filter args' );
					$events[] = current_filter();
					return $html . '/' . $priority;
				},
				$priority,
				4
			);
		}
		add_action(
			$prefix . 'save/after',
			static function ( $p, $r, $c ) use ( &$events, $panel, $results, $context ) {
				self::check( $p === $panel && $r === $results && $c === $context, 'save action args' );
				$events[] = current_filter();
			},
			10,
			3
		);

		Hooks::before_render( $panel, $context );
		Hooks::page_before_render( $page, $panel, $context );
		$html = Hooks::component_after_render( 'HTML', $args, $panel, $context );
		Hooks::save_after( $panel, $results, $context );
		self::check( 'HTML/5/20' === $html && array( $prefix . 'before_render', $prefix . 'page/before_render', $prefix . 'component/after_render', $prefix . 'component/after_render', $prefix . 'save/after' ) === $events, 'hook ordering, names and filter chaining' );
		add_filter( $prefix . 'component/after_render', '__return_false', 30 );
		self::rejects(
			RenderingException::class,
			static function () use ( $panel, $args, $context ) {
				Hooks::component_after_render( '', $args, $panel, $context );
			},
			'invalid filter return'
		);

		$calls = 0;
		add_action(
			'sheyda/panel/register',
			static function ( $registered_panel, $manager ) use ( &$calls ) {
				self::check( $manager->get( $registered_panel->get_name() ) === $registered_panel, 'registered hook sees accepted Panel' );
				++$calls;
			},
			10,
			2
		);
		$new     = new Panel( array( 'name' => 'caps-OK' ) );
		$manager = Application::instance()->panel_manager();
		self::check( $new === $manager->register( $new ) && is_wp_error( $manager->register( $new ) ) && 1 === $calls, 'successful registration only fires hook once' );
	}

	/**
	 * Handle Notices.
	 *
	 * @param string $stage Stage.
	 */
	private static function notices( string $stage ): void {
		$admin = get_user_by( 'login', 'testadmin' );
		wp_set_current_user( 0 );
		self::check( '' === self::capture_notices(), 'anonymous user gets no registration diagnostics' );
		wp_set_current_user( $admin->ID );
		$html = self::capture_notices();
		if ( 'resolved' === $stage ) {
			self::check( '' === $html && false === get_user_option( 'sheyda_panel_registration_notices' ), 'resolved fingerprint cleared' );
		} else {
			$error = $GLOBALS['sheyda_panel_test_conflict'];
			self::check( is_wp_error( $error ) && 'sheyda_panel_duplicate_name' === $error->get_error_code() && 'Plugin_A' === $error->get_error_data()['name'], 'explicit duplicate registration error' );
			if ( 'repeat' === $stage ) {
				self::check( '' === $html, 'unchanged conflict suppressed on a fresh request' );
			} else {
				foreach ( array( 'Plugin_A', 'plugins/core-client.php', 'themes/core-client/functions.php', 'unique name', '&lt;b&gt;Second client&lt;/b&gt;' ) as $expected ) {
					self::check( false !== strpos( $html, $expected ), 'notice identifies conflict and safe corrective action' );
				}
			}
		}
		self::check( '' === self::capture_notices(), 'no repeat during same request' );
	}

	/**
	 * Handle Capture notices.
	 */
	private static function capture_notices(): string {
		ob_start();
		do_action( 'admin_notices' );
		return ob_get_clean();
	}

	/**
	 * Render the Ing.
	 */
	private static function rendering(): void {
		$renderer = new Renderer( dirname( SHEYDA_PANEL_FILE ) . '/Templates' );
		ob_start();
		$html = $renderer->render( 'Core/admin-notice.php', array( 'message' => '<client>' ) );
		self::check( '' === ob_get_clean() && false !== strpos( $html, '&lt;client&gt;' ), 'returns escaped prepared markup without emitting' );
		self::rejects(
			RenderingException::class,
			static function () use ( $renderer ) {
				$renderer->render( 'missing.php' );
			},
			'unknown template'
		);
		self::rejects(
			RenderingException::class,
			static function () use ( $renderer ) {
				$renderer->render( '../other.php' );
			},
			'invalid relative template name'
		);
		$fixtures = new Renderer( __DIR__ . '/templates' );
		$level    = ob_get_level();
		self::rejects(
			\LogicException::class,
			static function () use ( $fixtures ) {
				$fixtures->render( 'failure.php' );
			},
			'template exception propagation'
		);
		self::check( ob_get_level() === $level, 'nested output buffers restored after failure' );
	}
}

Acceptance::run( $stage );
