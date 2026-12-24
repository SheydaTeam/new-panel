<?php
/**
 * Prepared Section and Page navigation.
 *
 * @package SheydaPanel
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="shp_menu-wrap" aria-label="<?php esc_attr_e( 'Panel navigation', 'sheyda-panel' ); ?>">
	<?php foreach ( $data['sections'] as $section ) : ?>
		<div class="shp_menu-item <?php echo esc_attr( implode( ' ', (array) ( $section['classes'] ?? array() ) ) ); ?>" data-section="<?php echo esc_attr( $section['id'] ); ?>" data-condition="<?php echo esc_attr( wp_json_encode( $section['condition'] ?? null ) ); ?>">
			<button type="button" class="shp_menu-item-title-wrap" aria-expanded="true" aria-controls="<?php echo esc_attr( $section['dom_id'] ); ?>">
				<i aria-hidden="true" class="shp_menu-item-title-icon <?php echo esc_attr( $section['icon'] ?? '' ); ?>"></i>
				<span class="shp_menu-item-title"><?php echo esc_html( $section['label'] ); ?></span>
				<i aria-hidden="true" class="shp_menu-item-icon sheyda-icon-alt-arrow-down"></i>
			</button>

			<div class="shp_menu-item-sub-wrap" id="<?php echo esc_attr( $section['dom_id'] ); ?>">
				<?php foreach ( $section['pages'] as $panel_page ) : ?>
					<button type="button" class="shp_menu-item-sub-item" data-destination="<?php echo esc_attr( $panel_page['id'] ); ?>" data-condition="<?php echo esc_attr( wp_json_encode( $panel_page['condition'] ?? null ) ); ?>">
						<i aria-hidden="true" class="shp_menu-item-sub-item-icon <?php echo esc_attr( $panel_page['icon'] ?? '' ); ?>"></i>
						<span class="shp_menu-item-sub-item-title"><?php echo esc_html( $panel_page['label'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</nav>
