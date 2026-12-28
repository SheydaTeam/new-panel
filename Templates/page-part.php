<?php
/**
 * Prepared Page Part and captured inner HTML.
 *
 * @package SheydaPanel
 */

defined( 'ABSPATH' ) || exit;
$part   = $data['part'];
$toggle = is_array( $part['toggle'] ) ? $part['toggle'] : array();
?>
<section class="shp_page_part <?php echo esc_attr( implode( ' ', (array) ( $part['classes'] ?? array() ) ) ); ?>" data-part="<?php echo esc_attr( $part['id'] ); ?>" data-condition="<?php echo esc_attr( wp_json_encode( $part['condition'] ?? null ) ); ?>" <?php echo $data['visible'] ? '' : 'hidden'; ?>>
	<header class="shp_page_part-head">
		<div class="shp_page_part-head-info">
			<i aria-hidden="true" class="shp_page_part-head-icon <?php echo esc_attr( $part['icon'] ); ?>"></i>
			<div class="shp_page_part-head-title-wrap">
				<h3 class="shp_page_part-head-title"><?php echo esc_html( $part['title'] ); ?></h3>
				<p class="shp_page_part-head-subtitle"><?php echo esc_html( $part['subtitle'] ); ?></p>
			</div>
		</div>
		<div class="shp_page_part-head-status">
			<?php /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared Switch component markup. */ echo $data['switch']; ?>
			<?php if ( isset( $toggle['icon'] ) || isset( $toggle['label'] ) ) : ?>
				<label for="<?php echo esc_attr( $data['dom_id'] ); ?>">
					<i aria-hidden="true" class="<?php echo esc_attr( $toggle['icon'] ?? '' ); ?>"></i>
					<?php echo esc_html( $toggle['label'] ?? '' ); ?>
				</label>
			<?php endif; ?>
		</div>
	</header>
	<fieldset class="shp_page_part-body" data-part-body aria-label="<?php echo esc_attr( $part['title'] ); ?>" <?php disabled( ! $data['enabled'] || ! $data['visible'] ); ?>><?php /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared inner component markup. */ echo $data['content']; ?></fieldset>
</section>
