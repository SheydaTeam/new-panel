<?php
/**
 * Sheyda Panel Option Storage.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Storage;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Condition\Path;

/** One site-local Option per Panel/content language. Reads never initialize an Option. */
final class OptionStorage {
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 */
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}
	/**
	 * Handle Languages.
	 *
	 * @throws \UnexpectedValueException When the operation fails.
	 */
	public function languages(): array {
		$site_locale = get_option( 'WPLANG' );
		if ( false === $site_locale && is_multisite() ) {
			$site_locale = get_network_option( null, 'WPLANG' );
		}
		if ( false === $site_locale && defined( 'WPLANG' ) ) {
			$site_locale = WPLANG;
		}
		$site_locale = $site_locale ? $site_locale : 'en_US';
		$languages   = array(
			'default' => $site_locale,
			'current' => is_multisite() && ms_is_switched() ? $site_locale : get_locale(),
		);
		if ( function_exists( 'pll_current_language' ) && function_exists( 'pll_default_language' ) ) {
			$current              = pll_current_language( 'locale' );
			$default              = pll_default_language( 'locale' );
			$languages['default'] = $default ? $default : $languages['default'];
			$languages['current'] = $current ? $current : $languages['default'];
		} elseif ( has_filter( 'wpml_current_language' ) ) {
			global $sitepress;
			$active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			foreach ( array(
				'default' => 'wpml_default_language',
				'current' => 'wpml_current_language',
			) as $key => $hook ) {
				$code = apply_filters( $hook, null );
				if ( is_string( $code ) && '' !== $code && 'all' !== $code ) {
					$locale = $active[ $code ]['default_locale'] ?? null;
					if ( ! $locale && is_callable( array( $sitepress, 'get_locale' ) ) ) {
						$locale = $sitepress->get_locale( $code );
					}
					$languages[ $key ] = $locale ? $locale : $code;
				} elseif ( 'current' === $key ) {
					$languages[ $key ] = $languages['default'];
				}
			}
		}
		foreach ( $languages as $locale ) {
			if ( ! is_string( $locale ) || ! preg_match( '/\A[A-Za-z0-9_-]+\z/', $locale ) ) {
				throw new \UnexpectedValueException( 'Invalid content locale.' );
			}
		}
		return $languages;
	}
	/**
	 * AJAX plugin language selectors take a language code, not the administrator's UI locale.
	 */
	public function ajax_url(): string {
		$url  = admin_url( 'admin-ajax.php' );
		$code = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : apply_filters( 'wpml_current_language', null );
		return is_string( $code ) && preg_match( '/\A[A-Za-z0-9_-]+\z/', $code ) ? add_query_arg( 'lang', $code, $url ) : $url;
	}
	/**
	 * Handle Context.
	 */
	public function context(): array {
		return array(
			'panel'      => $this->panel->get_name(),
			'user_id'    => get_current_user_id(),
			'site_id'    => get_current_blog_id(),
			'language'   => $this->languages()['current'],
			'request_id' => wp_generate_uuid4(),
		);
	}
	/**
	 * Handle Raw snapshot.
	 *
	 * @param string $language Language.
	 * @throws \InvalidArgumentException When the operation fails.
	 * @throws \UnexpectedValueException When the operation fails.
	 */
	public function raw_snapshot( string $language ): array {
		if ( ! preg_match( '/\A[A-Za-z0-9_-]+\z/', $language ) ) {
			throw new \InvalidArgumentException( 'Invalid settings locale.' );
		}
		$base    = $this->panel->get_args()['options_name'];
		$key     = $this->languages()['default'] === $language ? $base : $base . '_' . $language;
		$missing = new \stdClass();
		$value   = get_option( $key, $missing );
		$exists  = $missing !== $value;
		if ( ! $exists ) {
			$value = $key === $base ? array() : get_option( $base, array() );
		}
		if ( ! is_array( $value ) ) {
			throw new \UnexpectedValueException( 'Invalid Automatic Option structure.' );
		}
		return array(
			'key'    => $key,
			'exists' => $exists,
			'values' => $value,
		);
	}
	/**
	 * Prepare without writing. Save, Reset and Import fold the migration into their own commit.
	 *
	 * @param array $snapshot Snapshot.
	 * @param array $context Context.
	 */
	public function prepare( array $snapshot, array $context ) {
		$values = $snapshot['values'];
		$target = $this->panel->get_args()['schema_version'];
		$source = $this->source_version( $values );
		if ( ! is_int( $source ) || $source < 0 ) {
			return new \WP_Error( 'invalid_schema', __( 'Invalid stored settings schema. Restore a valid backup.', 'sheyda-panel' ) );
		}
		if ( $target !== $source ) {
			$values = $this->panel->migrations()->transform( $values, $source, $context );
			if ( is_wp_error( $values ) ) {
				return $values;
			}
			$values['__sheyda_panel_meta']['schema_version'] = $target;
			$snapshot['original']                            = $snapshot['values'];
			$snapshot['values']                              = $values;
		}
		return $snapshot;
	}
	/**
	 * Handle Source version.
	 *
	 * @param array $values Values.
	 */
	private function source_version( array $values ) {
		if ( array_key_exists( '__sheyda_panel_meta', $values ) ) {
			return $values['__sheyda_panel_meta']['schema_version'] ?? null;
		}
		return $values ? 1 : $this->panel->get_args()['schema_version'];
	}
	/**
	 * Normal Automatic read. Recheck under the site lock before committing an upgrade.
	 *
	 * @param string $language Language.
	 * @throws \Sheyda\Panel\Panel\Migration\MigrationException When the operation fails.
	 */
	public function snapshot( string $language ): array {
		$raw = $this->raw_snapshot( $language );
		if ( $this->source_version( $raw['values'] ) === $this->panel->get_args()['schema_version'] ) {
			return $raw;
		}
		$ctx    = array( 'language' => $language ) + $this->context();
		$result = $this->locked(
			function () use ( $language, $ctx ) {
				$current = $this->prepare( $this->raw_snapshot( $language ), $ctx );
				if ( is_wp_error( $current ) || ! $current['exists'] || ! isset( $current['original'] ) ) {
						return $current;
				}
				$ok = $this->write( $current, $current['values'], $ctx, $this->panel->automatic_pages() );
				return is_wp_error( $ok ) ? $ok : $this->raw_snapshot( $language );
			},
			$language
		);
		if ( is_wp_error( $result ) ) {
			throw new \Sheyda\Panel\Panel\Migration\MigrationException( esc_html( $result->get_error_message() ) );
		}
		return $result;
	}
	/**
	 * Serialize framework writes to the same site/Panel across PHP requests.
	 *
	 * @param callable $work Work.
	 * @param string   $language Language.
	 */
	public function locked( callable $work, string $language = '' ) {
		global $wpdb;
		$key = 'sheyda:' . substr( hash( 'sha256', DB_NAME . '/' . $wpdb->options . '/' . $this->panel->get_args()['options_name'] ), 0, 55 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Advisory lock serializes writes and must bypass the object cache.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $key ) ) ) {
			return new \WP_Error( 'option_busy', __( 'Settings are being updated. Please try again.', 'sheyda-panel' ) );
		}
		try {
			// A waiting request may have read either Option before another writer committed.
			$base     = $this->panel->get_args()['options_name'];
			$lang     = $this->languages();
			$language = '' === $language ? $lang['current'] : $language;
			$local    = $language === $lang['default'] ? $base : $base . '_' . $language;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh option rows are read under the writer lock before cache reconciliation.
			$stored = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM $wpdb->options WHERE option_name IN (%s,%s)", $base, $local ), ARRAY_A );
			if ( ! is_array( $stored ) || $wpdb->last_error ) {
				return new \WP_Error( 'option_read_failed', __( 'WordPress could not read the settings.', 'sheyda-panel' ) );
			}
			$rows    = array_column( $stored, 'option_value', 'option_name' );
			$missing = new \stdClass();
			foreach ( array_unique( array( $base, $local ) ) as $name ) {
				$fresh = isset( $rows[ $name ] ) ? maybe_unserialize( $rows[ $name ] ) : $missing;
				if ( get_option( $name, $missing ) !== $fresh ) {
					wp_cache_delete( $name, 'options' );
					wp_cache_delete( 'notoptions', 'options' );
					wp_cache_delete( 'alloptions', 'options' );
				}
			}
			return $work();
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Releases the MySQL advisory lock acquired above.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
		}
	}
	/**
	 * Handle Write.
	 *
	 * @param array $snapshot Snapshot.
	 * @param array $next Next.
	 * @param array $context Context.
	 * @param array $pages Pages.
	 */
	public function write( array $snapshot, array $next, array $context, array $pages ) {
		$args                        = $this->panel->get_args();
		$meta                        = $next['__sheyda_panel_meta'] ?? array();
		$next['__sheyda_panel_meta'] = array_merge(
			$meta,
			array(
				'schema_version'       => $meta['schema_version'] ?? $args['schema_version'],
				'panel_version'        => $args['version'],
				'framework_version'    => SHEYDA_PANEL_VERSION,
				'language'             => $context['language'],
				'language_initialized' => true,
			)
		);
		if ( $snapshot['exists'] && ( $snapshot['original'] ?? $snapshot['values'] ) === $next ) {
			return true;
		}
		if ( ! update_option( $snapshot['key'], $next, false ) && get_option( $snapshot['key'] ) !== $next ) {
			return new \WP_Error( 'option_write_failed', __( 'WordPress could not save the settings.', 'sheyda-panel' ) );
		}
		try {
			if ( isset( $snapshot['original'] ) && $this->panel->css()->current( $context['language'] ) ) {
				// Existing rules can change with a schema transition even when their values match.
				$this->css_changed( $next, $context );
			} else {
				$previous = $snapshot['original'] ?? $snapshot['values'];
				$pages    = isset( $snapshot['original'] ) ? $this->panel->automatic_pages() : $pages;
				$this->notify_css_change( $previous, $next, $context, $pages );
			}
		} catch ( \Throwable $error ) {
			// A post-write extension error cannot roll back the committed Option.
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Report the extension failure without interrupting the committed save.
			error_log( 'Sheyda Panel: CSS change notification failed after settings were saved.' );
		}
		return true;
	}

	/**
	 * Handle Css changed.
	 *
	 * @param array $values Values.
	 * @param array $context Context.
	 */
	private function css_changed( array $values, array $context ): void {
		$this->panel->css()->publish( $values, $context );
		do_action( 'sheyda/panel/' . $this->panel->get_name() . '/css/changed', $this->panel, $context );
	}
	/**
	 * Handle Notify css change.
	 *
	 * @param array $previous Previous.
	 * @param array $next Next.
	 * @param array $context Context.
	 * @param array $pages Pages.
	 */
	private function notify_css_change( array $previous, array $next, array $context, array $pages ): void {
		$context['locale'] = $context['language'];
		foreach ( $pages as $page ) {
			$id         = $page->get_id();
			$before     = $previous[ $id ] ?? array();
			$old_values = null;
			$new_values = null;
			$after      = $next[ $id ] ?? array();
			foreach ( DependencyAnalyzer::nodes( $page->get_component_definitions(), array() ) as $node ) {
				$a = $node['args'];
				if ( empty( $a['css'] ) && empty( $a['selector'] ) && empty( $a['css_callback'] ) ) {
					continue;
				}
				$root = array( $node['path'][0] );
				if ( Path::matches( $before, $root ) === Path::matches( $after, $root ) ) {
					continue;
				}
				$defs       = $page->get_component_definitions();
				$engine     = $this->panel->component_engine();
				$old_values = $old_values ?? $engine->effective_values( $defs, $before, $context );
				$new_values = $new_values ?? $engine->effective_values( $defs, $after, $context );
				$old        = $this->css_inputs( $old_values, $node );
				$new        = $this->css_inputs( $new_values, $node );
				if ( $old !== $new ) {
					$this->css_changed( $next, $context );
					return;
				}
			}
		}
	}
	/**
	 * CSS callbacks receive the concrete row path as well as its effective value.
	 *
	 * @param array $tree Tree.
	 * @param array $node Node.
	 */
	private function css_inputs( array $tree, array $node ): array {
		$inputs = array();
		foreach ( DependencyAnalyzer::instances( $node['path'], $tree, array() ) as $instance ) {
			$path  = $instance['component_path'];
			$value = Path::matches( $tree, $path )[0] ?? null;
			$value = \Sheyda\Panel\Panel\Assets\CSSCompiler::effective_value( $value, $node['args'] );
			if ( null !== $value ) {
				$inputs[] = array( $path, $value );
			}
		}
		return $inputs;
	}
}
