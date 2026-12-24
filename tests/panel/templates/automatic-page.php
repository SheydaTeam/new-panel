<?php
/**
 * Client override exercised against prepared regions.
 *
 * @package SheydaPanel
 */

defined( 'SHEYDA_PANEL_TEST_SITE' ) || exit;
?>
<div data-client-template><?php /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared component and Page Part fixture markup. */ echo $data['root'], $data['parts']; ?></div>
