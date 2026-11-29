<?php
/**
 * Compose the prepared Page fields and Page Part markup.
 *
 * @package SheydaPanel
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="sheyda-panel-page-root"><?php echo $data['root']; ?></div>
<?php echo $data['parts']; ?>
