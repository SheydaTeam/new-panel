<?php
/**
 * Example Update-selected file.
 *
 * @package SheydaPanel
 */

// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Migration fixture keeps the published callback signature.
return static function ( array $values, array $context ): array {
	$values['general']['title'] = 'reverse';
	return $values;
};
