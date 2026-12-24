<?php
/**
 * Sheyda Panel Panel Manager.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Core\Hooks;
use Sheyda\Panel\Panel\Renderer\Renderer;
use Sheyda\Panel\Utils\Identity;

/** Request-local Panel ownership and WordPress registration diagnostics. */
final class PanelManager {
	private const NOTICE_KEY = 'sheyda_panel_registration_notices';

	/**
	 * Stores the Panels value.
	 *
	 * @var Panel[] Accepted Panels, indexed by their stable names.
	 */
	private $panels = array();

	/**
	 * Stores the Sources value.
	 *
	 * @var string[] Source labels for accepted registrations.
	 */
	private $sources = array();

	/**
	 * Stores the Notices value.
	 *
	 * @var string[] Notices indexed by conflict fingerprint.
	 */
	private $notices = array();

	/**
	 * Stores the Renderer value.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Construct an empty manager using the provided notice renderer.
	 *
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Register once per unique name. A rejected registration cannot overwrite the owner.
	 *
	 * @param mixed $panel Expected Panel instance.
	 * @return Panel|\WP_Error Accepted instance or explicit registration error.
	 */
	public function register( $panel ) {
		if ( ! $panel instanceof Panel ) {
			return new \WP_Error( 'sheyda_panel_invalid_panel', __( 'Expected a Sheyda Panel instance.', 'sheyda-panel' ) );
		}
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Reports the registration call site in diagnostics, not debug output.
		$caller = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 1 );
		$source = $this->source_label( $caller[0], $panel );
		try {
			$name = $panel->get_name();
		} catch ( RegistrationException $error ) {
			/* translators: 1: Client registration location, 2: corrective action. */
			$message                                    = sprintf( __( 'Invalid Sheyda Panel registration at %1$s. %2$s', 'sheyda-panel' ), $source, $error->getMessage() );
			$this->notices[ hash( 'sha256', $source ) ] = $message;
			return new \WP_Error( 'sheyda_panel_invalid_name', $message );
		}
		if ( isset( $this->panels[ $name ] ) ) {
			$accepted = $this->sources[ $name ];
			/* translators: 1: Panel name, 2: accepted registration, 3: rejected registration. */
			$message               = sprintf( __( 'Duplicate Sheyda Panel name "%1$s". Kept %2$s and rejected %3$s. Give each Panel a unique name or remove the repeated registration.', 'sheyda-panel' ), $name, $accepted, $source );
			$key                   = hash( 'sha256', (string) wp_json_encode( array( $name, $accepted, $source ) ) );
			$this->notices[ $key ] = $message;
			return new \WP_Error(
				'sheyda_panel_duplicate_name',
				$message,
				array(
					'name'     => $name,
					'accepted' => $accepted,
					'rejected' => $source,
				)
			);
		}

		$slug = $panel->get_args()['menu_slug'];
		foreach ( $this->panels as $owner ) {
			if ( $owner->get_args()['menu_slug'] === $slug ) {
				/* translators: 1: Panel name, 2: menu slug, 3: rejected Panel name. */
				$message                                     = sprintf( __( 'Panel %1$s already uses menu slug %2$s. Give %3$s a unique menu slug.', 'sheyda-panel' ), $owner->get_name(), $slug, $name );
				$this->notices[ hash( 'sha256', $message ) ] = $message;
				return new \WP_Error( 'sheyda_panel_duplicate_menu_slug', $message );
			}
		}
		$this->panels[ $name ]  = $panel;
		$this->sources[ $name ] = $source;
		add_action( 'admin_menu', array( $panel, 'register_menu' ) );
		add_action( 'admin_bar_menu', array( $panel, 'admin_bar' ), 90 );
		Hooks::registered( $panel, $this );
		return $panel;
	}

	/**
	 * Retrieve the original registration, or null for an unknown/invalid name.
	 *
	 * @param mixed $panel_name Panel name.
	 */
	public function get( $panel_name ): ?Panel {
		return Identity::is_valid( $panel_name ) ? ( $this->panels[ $panel_name ] ?? null ) : null;
	}

	/**
	 * Display newly observed conflicts once per administrator, per site.
	 * A resolved conflict is forgotten so a later recurrence is visible.
	 */
	public function display_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$user_id = get_current_user_id();
		$seen    = get_user_option( self::NOTICE_KEY, $user_id );
		$seen    = is_array( $seen ) ? $seen : array();
		$current = array_keys( $this->notices );
		sort( $current, SORT_STRING );
		foreach ( array_diff( $current, $seen ) as $key ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template escapes the message.
			echo $this->renderer->render( 'Core/admin-notice.php', array( 'message' => $this->notices[ $key ] ) );
		}
		if ( $current !== $seen ) {
			if ( $current ) {
				update_user_option( $user_id, self::NOTICE_KEY, $current );
			} else {
				delete_user_option( $user_id, self::NOTICE_KEY );
			}
		}
	}

	/**
	 * Handle Source label.
	 *
	 * @param array $caller Caller.
	 * @param Panel $panel Panel.
	 */
	private function source_label( array $caller, Panel $panel ): string {
		$path    = wp_normalize_path( $caller['file'] ?? '' );
		$content = trailingslashit( wp_normalize_path( WP_CONTENT_DIR ) );
		$file    = 0 === strpos( $path, $content ) ? substr( $path, strlen( $content ) ) : basename( $path );
		$args    = $panel->get_args();
		return sprintf( '%s [%s] (%s:%d)', $args['page_title'], $args['menu_slug'], $file, $caller['line'] ?? 0 );
	}
}
