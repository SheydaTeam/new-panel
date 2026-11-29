<?php
/**
 * Controlled Polylang API fixture, loaded only by the disposable integration process.
 *
 * @package SheydaPanel
 */
function pll_current_language( $field ) {
	return 'locale' === $field ? 'de_DE' : 'de';
}
function pll_default_language( $field ) {
	return 'locale' === $field ? 'en_US' : 'en';
}
