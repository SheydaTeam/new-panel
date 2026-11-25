<?php
namespace Sheyda\Panel\Panel\Localization;

class LocaleManager {

	public static function current_language() {
		if ( function_exists( 'determine_locale' ) ) {
			$locale = determine_locale();
			if ( is_string( $locale ) && '' !== $locale ) {
				return str_replace( '-', '_', $locale );
			}
		}
		if ( function_exists( 'get_locale' ) ) {
			$locale = get_locale();
			if ( is_string( $locale ) && '' !== $locale ) {
				return str_replace( '-', '_', $locale );
			}
		}
		return '';
	}

	public static function default_language() {
		if ( function_exists( 'get_locale' ) ) {
			return str_replace( '-', '_', get_locale() );
		}
		return '';
	}

	public static function locale_for_filename( $language ) {
		return preg_replace( '/[^A-Za-z0-9_]+/', '_', (string) $language );
	}

	public static function is_rtl() {
		if ( function_exists( 'is_rtl' ) ) {
			return is_rtl();
		}
		return false;
	}
}
