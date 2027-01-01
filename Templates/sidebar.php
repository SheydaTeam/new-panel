<?php
/**
 * Prepared Section and Page navigation.
 *
 * @package SheydaPanel
 */

use Sheyda\Panel\Components\Button\ButtonComponent;

defined( 'ABSPATH' ) || exit;
?>
<nav class="shp_menu-wrap" aria-label="<?php esc_attr_e( 'Panel navigation', 'sheyda-panel' ); ?>">
	<?php foreach ( $data['sections'] as $section ) : ?>
		<div class="shp_menu-item <?php echo esc_attr( implode( ' ', (array) ( $section['classes'] ?? array() ) ) ); ?>" data-section="<?php echo esc_attr( $section['id'] ); ?>" data-condition="<?php echo esc_attr( wp_json_encode( $section['condition'] ?? null ) ); ?>">
			<?php
			echo ButtonComponent::control(
				$section['label'],
				array(
					'class'         => 'shp_menu-item-title-wrap',
					'aria-expanded' => 'false',
					'aria-controls' => $section['dom_id'],
				),
				array(
					'start'      => 'shp_menu-item-title-icon ' . ( $section['icon'] ?? '' ),
					'text_class' => 'shp_menu-item-title',
					'end'        => 'shp_menu-item-icon sheyda-icon-alt-arrow-down',
				)
			);
			?>

			<div class="shp_menu-item-sub-wrap" id="<?php echo esc_attr( $section['dom_id'] ); ?>" hidden>
				<?php
				foreach ( $section['pages'] as $panel_page ) {
					echo ButtonComponent::control(
						$panel_page['label'],
						array(
							'class'            => 'shp_menu-item-sub-item',
							'data-destination' => $panel_page['id'],
							'data-condition'   => wp_json_encode( $panel_page['condition'] ?? null ),
						),
						array(
							'start'      => 'shp_menu-item-sub-item-icon ' . ( $panel_page['icon'] ?? '' ),
							'text_class' => 'shp_menu-item-sub-item-title',
						)
					);
				}
				?>
			</div>
		</div>
	<?php endforeach; ?>
</nav>
