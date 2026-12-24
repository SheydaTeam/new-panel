<?php
/**
 * Compose the prepared Page fields and Page Part markup.
 *
 * @package SheydaPanel
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="sheyda-panel-page-root"><?php /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared component markup. */ echo $data['root']; ?></div>
<?php /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared Page Part markup. */ echo $data['parts']; ?>
