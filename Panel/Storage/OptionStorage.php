<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Panel\Storage;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Condition\Path;

/** One site-local Option per Panel/content language. Reads never initialize an Option. */
final class OptionStorage {
	private $panel;
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}
	public function languages(): array {
		$site_locale = get_option( 'WPLANG' );
		$languages   = array(
			'default' => $site_locale ? $site_locale : 'en_US',
			'current' => get_locale(),
		);
		if ( has_filter( 'wpml_current_language' ) ) {
			foreach ( array(
				'default' => 'wpml_default_language',
				'current' => 'wpml_current_language',
			) as $key => $hook ) {
				$code              = apply_filters( $hook, null );
				$info              = is_string( $code ) ? apply_filters( 'wpml_language_details', null, array( 'language_code' => $code ) ) : null;
				$languages[ $key ] = $info['default_locale'] ?? $code ?? $languages[ $key ];
			}
		} elseif ( function_exists( 'pll_current_language' ) && function_exists( 'pll_default_language' ) ) {
			$current              = pll_current_language( 'locale' );
			$default              = pll_default_language( 'locale' );
			$languages['current'] = $current ? $current : $languages['current'];
			$languages['default'] = $default ? $default : $languages['default'];
		}
		foreach ( $languages as $locale ) {
			if ( ! is_string( $locale ) || ! preg_match( '/\A[A-Za-z0-9_-]+\z/', $locale ) ) {
				throw new \UnexpectedValueException( 'Invalid content locale.' );
			}
		}
		return $languages;
	}
	public function context(): array {
		return array(
			'panel'      => $this->panel->get_name(),
			'user_id'    => get_current_user_id(),
			'site_id'    => get_current_blog_id(),
			'language'   => $this->languages()['current'],
			'request_id' => wp_generate_uuid4(),
		);
	}
	public function snapshot( string $language ): array {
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
	/** Serialize framework writes to the same site/Panel across PHP requests. */
	public function locked( callable $work ) {
		global $wpdb;
		$key = 'sheyda:' . substr( hash( 'sha256', DB_NAME . '/' . $wpdb->options . '/' . $this->panel->get_args()['options_name'] ), 0, 55 );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $key ) ) ) {
			return new \WP_Error( 'option_busy', __( 'Settings are being updated. Please try again.', 'sheyda' ) );
		}
		try {
			// A waiting request may have read either Option before another writer committed.
			$base   = $this->panel->get_args()['options_name'];
			$lang   = $this->languages();
			$local  = $lang['current'] === $lang['default'] ? $base : $base . '_' . $lang['current'];
			$stored = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM $wpdb->options WHERE option_name IN (%s,%s)", $base, $local ), ARRAY_A );
			if ( ! is_array( $stored ) || $wpdb->last_error ) {
				return new \WP_Error( 'option_read_failed', __( 'WordPress could not read the settings.', 'sheyda' ) );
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
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
		}
	}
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
		if ( $snapshot['exists'] && $next === $snapshot['values'] ) {
			return true;
		}
		if ( ! update_option( $snapshot['key'], $next, false ) && get_option( $snapshot['key'] ) !== $next ) {
			return new \WP_Error( 'option_write_failed', __( 'WordPress could not save the settings.', 'sheyda' ) );
		}
		try {
			$this->notify_css_change( $snapshot['values'], $next, $context, $pages );
		} catch ( \Throwable $error ) {
			// A post-write extension error cannot roll back the committed Option.
			error_log( 'Sheyda Panel: CSS change notification failed after settings were saved.' );
		}
		return true;
	}

	private function notify_css_change( array $previous, array $next, array $context, array $pages ): void {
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
				$old = Path::matches( $before, $node['path'] );
				$new = Path::matches( $after, $node['path'] );
				if ( $old === $new ) {
					continue;
				}
				// Absence may have the same effective CSS value as a newly stored default.
				$defs       = $page->get_component_definitions();
				$engine     = $this->panel->component_engine();
				$old_values = $old_values ?? $engine->effective_values( $defs, $before, $context );
				$new_values = $new_values ?? $engine->effective_values( $defs, $after, $context );
				$old        = Path::matches( $old_values, $node['path'] );
				$new        = Path::matches( $new_values, $node['path'] );
				if ( $old !== $new ) {
					do_action( 'sheyda/panel/' . $this->panel->get_name() . '/css/changed', $this->panel, $context );
					return;
				}
			}
		}
	}
}
