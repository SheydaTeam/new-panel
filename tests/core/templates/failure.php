<?php
/**
 * Exercise output buffer unwinding inside a trusted template.
 *
 * @package SheydaPanel
 */

defined( 'SHEYDA_PANEL_TEST_SITE' ) || exit;
ob_start();
echo 'discard incomplete markup';
throw new \LogicException( 'Test template failed.' );
