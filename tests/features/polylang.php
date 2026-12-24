<?php
/**
 * Controlled Polylang API fixture, loaded only by the disposable integration process.
 *
 * @package SheydaPanel
 */

/**
 * Return the controlled current language value.
 *
 * @param mixed $field Field.
 */
function pll_current_language( $field ) {
	return 'locale' === $field ? 'de_DE' : 'de';
}
/**
 * Handle Pll default language.
 *
 * @param mixed $field Field.
 */
function pll_default_language( $field ) {
	return 'locale' === $field ? 'en_US' : 'en';
}
