<?php
/**
 * Example Update-selected file.
 *
 * @package SheydaPanel
 */

return static function ( array $values, array $context ): array {
	$values['general']['title'] = 'reverse';
	return $values;
};
