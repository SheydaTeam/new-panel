<?php
/**
 * Declare local browser libraries and their WordPress dependency handles.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Assets;

/** Bundled resources and core handles. A source of null denotes a WordPress handle. */
final class Libraries {
	/**
	 * Handle Asset.
	 *
	 * @param string $handle Handle.
	 * @param mixed  $source Source.
	 * @param string $type Type.
	 * @param string $version Version.
	 * @param array  $dependencies Dependencies.
	 */
	public static function asset( string $handle, $source, string $type, string $version, array $dependencies = array() ): array {
		return array(
			'handle'       => $handle,
			'source'       => $source,
			'type'         => $type,
			'version'      => $version,
			'dependencies' => $dependencies,
		);
	}
	/**
	 * Handle Runtime.
	 */
	public static function runtime(): array {
		return array(
			self::asset( 'sheyda-panel-ui', 'assets/css/components.min.css', 'style', SHEYDA_PANEL_VERSION ),
			self::asset( 'sheyda-panel-icons', 'assets/css/iconly.min.css', 'style', SHEYDA_PANEL_VERSION ),
			self::asset( 'sheyda-panel-conditions', 'assets/js/backend/conditions.js', 'script', SHEYDA_PANEL_VERSION ),
			self::asset( 'sheyda-panel-widgets', 'assets/js/backend/widgets.js', 'script', SHEYDA_PANEL_VERSION, array( 'jquery' ) ),
			self::asset( 'sheyda-panel-rows', 'assets/js/backend/rows.js', 'script', SHEYDA_PANEL_VERSION ),
			self::asset( 'sheyda-panel-components', 'assets/js/backend/components.js', 'script', SHEYDA_PANEL_VERSION, array( 'jquery', 'sheyda-panel-conditions', 'sheyda-panel-widgets', 'sheyda-panel-rows' ) ),
		);
	}
	/**
	 * Handle For component.
	 *
	 * @param string $type Type.
	 * @param array  $a A.
	 */
	public static function for_component( string $type, array $a ): array {
		switch ( $type ) {
			case 'select':
				return ( $a['select2'] ?? true ) ? self::pair( 'select2', 'select2/select2.min', '4.1.0-rc.0', array( 'jquery' ) ) : array();
			case 'color':
				return self::pair( 'coloris', 'coloris/coloris.min', '0.25.2' );
			case 'datetime_picker':
			case 'date_range':
				return array_merge( array( self::asset( 'sheyda-panel-persian-date', 'assets/libs/persian-date/persian-date.min.js', 'script', '1.1.0' ) ), self::pair( 'persian-datepicker', 'persian-datepicker/persian-datepicker.min', '1.2.0', array( 'jquery', 'sheyda-panel-persian-date' ) ) );
			case 'repeater':
				return array( self::asset( 'sheyda-panel-swapy', 'assets/libs/swapy/swapy.min.js', 'script', '1.0.5' ) );
			case 'ace_editor':
				return array( self::asset( 'sheyda-panel-ace', 'assets/libs/ace/ace.js', 'script', '1.39.1' ) );
			case 'slider':
				return array( self::asset( 'jquery-ui-slider', null, 'script', '' ) );
			case 'icon_picker':
				if ( empty( $a['file_url'] ) ) {
					return array();
				}
				if ( wp_style_is( $a['file_url'], 'registered' ) ) {
					return array( self::asset( $a['file_url'], null, 'style', '' ) );
				}
				return array( self::asset( 'sheyda-panel-icons-' . substr( hash( 'sha256', $a['file_url'] ), 0, 16 ), $a['file_url'], 'style', SHEYDA_PANEL_VERSION ) );
			case 'text_editor':
				return array( self::asset( 'editor', null, 'script', '' ) );
			case 'file_selector':
				$assets = array( self::asset( 'media-editor', null, 'script', '' ) );
				if ( ! empty( $a['dropzone'] ) ) {
					$assets[] = self::asset( 'sheyda-panel-dropzone', 'assets/libs/dropzone/dropzone-min.js', 'script', '6.3.5' );
					$assets[] = self::asset( 'sheyda-panel-dropzone-style', 'assets/libs/dropzone/dropzone.css', 'style', '6.3.5' );
				}
				return $assets;
		}
		return array();
	}

	/**
	 * Handle Pair.
	 *
	 * @param string $handle Handle.
	 * @param string $file File.
	 * @param string $version Version.
	 * @param array  $deps Deps.
	 */
	private static function pair( string $handle, string $file, string $version, array $deps = array() ): array {
		return array( self::asset( 'sheyda-panel-' . $handle, 'assets/libs/' . $file . '.js', 'script', $version, $deps ), self::asset( 'sheyda-panel-' . $handle . '-style', 'assets/libs/' . $file . '.css', 'style', $version ) );
	}
}
