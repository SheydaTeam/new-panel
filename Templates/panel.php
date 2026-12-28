<?php
/**
 * Only this template owns the Panel form, identity, nonce, presence and Save button.
 *
 * @package SheydaPanel
 */

use Sheyda\Panel\Components\Button\ButtonComponent;
use Sheyda\Panel\Components\Catalog;

defined( 'ABSPATH' ) || exit;
$a            = $data['args'];
$labels       = array(
	'invalidCondition'  => __( 'Check the visibility condition for', 'sheyda-panel' ),
	'searchSettings'    => __( 'Search settings', 'sheyda-panel' ),
	'saveSettings'      => __( 'Save settings', 'sheyda-panel' ),
	'resetScope'        => __( 'Reset scope', 'sheyda-panel' ),
	'reset'             => __( 'Reset', 'sheyda-panel' ),
	'search'            => __( 'Search', 'sheyda-panel' ),
	'noPages'           => __( 'No Pages are available.', 'sheyda-panel' ),
	'empty'             => __( 'No matching results.', 'sheyda-panel' ),
	'hidden'            => __( 'Hidden', 'sheyda-panel' ),
	'saved'             => __( 'Saved', 'sheyda-panel' ),
	'unchanged'         => __( 'Unchanged', 'sheyda-panel' ),
	'skipped'           => __( 'Skipped', 'sheyda-panel' ),
	'failed'            => __( 'Failed', 'sheyda-panel' ),
	'partial'           => __( 'Some Pages could not be saved.', 'sheyda-panel' ),
	'success'           => __( 'Settings saved.', 'sheyda-panel' ),
	'failure'           => __( 'The settings could not be saved.', 'sheyda-panel' ),
	'confirm'           => __( 'Restore defaults for the selected scope? Other unsaved edits will be lost on reload.', 'sheyda-panel' ),
	'panel'             => __( 'Entire Panel', 'sheyda-panel' ),
	'source'            => __( 'Export source', 'sheyda-panel' ),
	'target'            => __( 'Import destination', 'sheyda-panel' ),
	'panel_version'     => __( 'Panel version', 'sheyda-panel' ),
	'schema_version'    => __( 'Settings schema', 'sheyda-panel' ),
	'framework_version' => __( 'Framework version', 'sheyda-panel' ),
);
$translations = $a['i18n'][ $data['locale'] ] ?? array();
if ( is_array( $translations ) ) {
	$labels = array_replace( $labels, array_intersect_key( array_filter( $translations, 'is_string' ), $labels ) );
}
?>
<div class="wrap">
	<div class="shp_container sheyda-panel-screen" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" data-panel="<?php echo esc_attr( $a['name'] ); ?>" data-default="<?php echo esc_attr( $a['default_page'] ); ?>" data-labels="<?php echo esc_attr( wp_json_encode( $labels ) ); ?>" data-search-entries="<?php echo esc_attr( wp_json_encode( $data['search'] ) ); ?>">
		<header class="shp_header">
			<div class="shp_header-wrap">
				<div class="shp_header-name-wrap">
					<?php if ( ! empty( $a['logo'] ) ) { ?>
						<img class="shp_header-name-img" src="<?php echo esc_url( $a['logo'] ); ?>" alt="<?php echo esc_attr( $a['page_title'] ); ?>">
					<?php } ?>
					<span class="shp_header-name-title"><?php echo esc_html( $a['page_title'] ); ?></span>
				</div>
				
				<label class="shp_header-search-wrap">
					<div class="shp_searchbox-wrap">
						<input type="search" id="shp_header-search" class="shp_searchbox-input" autocomplete="off" placeholder="<?php esc_attr_e( 'Search...', 'sheyda' ); ?>" data-panel-search>
						<i class="shp_searchbox-icon sheyda-icon-minimalistic-magnifer"></i>
					</div>
				</label>

				<div class="shp_header-version-wrap">
					<?php /* translators: %s: Panel version. */ ?>
					<span class="shp_header-version-title"><?php printf( esc_html__( 'Version: %s', 'sheyda' ), esc_html( $a['version'] ) ); ?></span>
				</div>
			</label>
		</header>

		<template data-search-result><?php echo ButtonComponent::control( '', array( 'class' => 'shp_button borderless' ) ); ?></template>
		<div data-search-results aria-live="polite" hidden></div>

		<?php foreach ( $data['notices'] as $page_id => $messages ) : ?>
			<?php foreach ( $messages as $message ) : ?>
				<p class="notice notice-error">
				<?php
				if ( '' !== $page_id ) {
					echo ButtonComponent::control( $page_id, array( 'data-open-page' => $page_id ) ) . ' ';
				}
				echo esc_html( $message );
				?>
				</p>
			<?php endforeach; ?>
		<?php endforeach; ?>

		<p class="notice notice-error" data-condition-notices role="alert" hidden></p>

		<form action="<?php echo esc_url( $data['ajax_url'] ); ?>" method="post" data-panel-form novalidate>
			<input type="hidden" name="action" value="sheyda_panel_save">
			<input type="hidden" name="nonce" value="<?php echo esc_attr( $data['nonce'] ); ?>">
			<input type="hidden" name="sheyda_panel_submission[panel]" value="<?php echo esc_attr( $a['name'] ); ?>">
			<div class="shp_menu" <?php echo false === ( $a['sidebar']['enabled'] ?? $a['sidebar'] ) ? 'hidden' : ''; ?>><?php /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared navigation markup. */ echo $data['sidebar']; ?></div>
			<div class="shp_content-wrap">
				<div data-panel-status role="status" aria-live="polite"></div>
				<p data-no-pages hidden><?php echo esc_html( $labels['noPages'] ); ?></p>
				<?php foreach ( $data['pages'] as $panel_page ) : ?>
					<section class="shp_content" id="<?php echo esc_attr( $panel_page['dom_id'] ); ?>" data-panel-page="<?php echo esc_attr( $panel_page['id'] ); ?>" data-owner="<?php echo esc_attr( $panel_page['section'] ); ?>" data-type="<?php echo esc_attr( $panel_page['type'] ); ?>" hidden>
						<input type="hidden" name="sheyda_panel_submission[pages][<?php echo esc_attr( $panel_page['id'] ); ?>][__page_present]" value="1" <?php disabled( ! $panel_page['rendered'] ); ?>>
						<div class="shp_page-status" data-page-status role="status" hidden></div>
						<?php foreach ( $data['notices'][ $panel_page['id'] ] ?? array() as $notice ) : ?>
							<p class="notice notice-error"><?php echo esc_html( $notice ); ?></p>
						<?php endforeach; ?>
						<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared page component markup. ?>
						<?php echo $panel_page['content']; ?>
					</section>
				<?php endforeach; ?>
				<?php if ( $data['transfer_page'] ) : ?>
					<?php
					$transfer = $data['transfer_page'];
					// Transfer has its own requests. Render controls without settings names or presence markers.
					$control = static function ( $type, $id, $label, $args = array(), $state = array(), $value = null ) use ( $transfer ) {
						$class     = Catalog::TYPES[ $type ];
						$component = new $class();
						$context   = array(
							'dom_id'    => $transfer['dom_id'] . '-' . $id,
							'html_name' => null,
							'state'     => $state + array( 'disabled' => false ),
						);
						if ( 'checkbox' === $type ) {
							$args['options'] = array( 1 => $label );
						}
						if ( in_array( $type, array( 'select', 'input' ), true ) ) {
							echo '<label for="' . esc_attr( $context['dom_id'] ) . '">' . esc_html( $label ) . '</label>';
						}
						$args['custom_attrs'] = 'button' === $type ? array( 'data-transfer-op' => $id ) : array( 'data-' . $id => true );
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built-in components escape their markup.
						echo $component->render( compact( 'id', 'label' ) + $args + $component->get_defaults(), $value, $context );
					};
					$panel_scope = wp_json_encode( array( 'scope' => 'panel' ) );
					$scopes      = array( $panel_scope => $labels['panel'] );
					foreach ( $data['transfer_scopes'] as $item ) {
						$scopes[ wp_json_encode( $item[1] ) ] = $item[0];
					}
					?>
					<section class="shp_content-wrap" id="<?php echo esc_attr( $transfer['dom_id'] ); ?>" data-panel-page="<?php echo esc_attr( $transfer['id'] ); ?>" data-owner="<?php echo esc_attr( $transfer['section'] ); ?>" data-type="transfer" hidden data-transfer data-finished="<?php esc_attr_e( 'Import complete.', 'sheyda-panel' ); ?>" data-locale="<?php echo esc_attr( $data['locale'] ); ?>">
						<h2 tabindex="-1"><?php echo esc_html( $transfer['label'] ); ?></h2>
						<?php
						$control(
							'select',
							'transfer-scope',
							__( 'Select one or more settings scopes', 'sheyda-panel' ),
							array(
								'options'  => $scopes,
								'multiple' => true,
								'select2'  => false,
							),
							array( 'required' => true ),
							array( $panel_scope )
						);
						$control( 'checkbox', 'defaults', __( 'Include declared defaults on export or apply file defaults as saved values on import', 'sheyda-panel' ) );
						?>
						<h3><?php esc_html_e( 'Export and backup', 'sheyda-panel' ); ?></h3>
						<?php
						$control( 'notice', 'warning', __( 'Exports and backups can contain credentials explicitly marked exportable. Store downloads securely.', 'sheyda-panel' ), array( 'type' => 'warning' ) );
						$control( 'button', 'export', __( 'Download export', 'sheyda-panel' ) );
						$control( 'button', 'backup', __( 'Back up all Automatic settings', 'sheyda-panel' ), array( 'type' => 'secondary' ) );
						?>
						<h3><?php esc_html_e( 'Import', 'sheyda-panel' ); ?></h3>
						<p><label><?php esc_html_e( 'JSON file (2 MiB maximum)', 'sheyda-panel' ); ?> <input type="file" data-file accept=".json,application/json"></label></p>
						<?php
						/* translators: %s: selected destination locale. */
						$control( 'checkbox', 'language', sprintf( __( 'Allow a different file language to be imported into %s', 'sheyda-panel' ), $data['locale'] ) );
						$control( 'checkbox', 'convert', __( 'Convert URLs', 'sheyda-panel' ) );
						$control( 'input', 'from', __( 'From URL or domain', 'sheyda-panel' ), array(), array( 'disabled' => true ) );
						$control( 'input', 'to', __( 'To URL or domain', 'sheyda-panel' ), array(), array( 'disabled' => true ) );
						$control( 'button', 'import_preview', __( 'Preview import', 'sheyda-panel' ) );
						?>
						<div data-transfer-report role="status" aria-live="polite"></div>
						<?php $control( 'button', 'import_apply', __( 'Confirm preview and apply changes', 'sheyda-panel' ), array(), array( 'hidden' => true ) ); ?>
					</section>
				<?php endif; ?>
			</div>
			
			<div class="shp_toolbox">
				<div class="shp_toolbox-container">
					<?php echo ButtonComponent::control( $labels['saveSettings'], array( 'type' => 'submit', 'class' => 'shp_button primary' ) ); ?>
					<?php if ( in_array( 'automatic', array_column( $data['pages'], 'type' ), true ) ) : ?>
						<label><?php echo esc_html( $labels['resetScope'] ); ?> <select data-reset-scope></select></label>
						<?php echo ButtonComponent::control( $labels['reset'], array( 'data-reset' => true ) ); ?>
					<?php endif; ?>
					<?php echo ButtonComponent::control( $labels['search'], array( 'data-find' => true ) ); ?>
				</div>
			</div>
			
			<input type="hidden" name="sheyda_panel_complete" value="1">
		</form>
	</div>
</div>
