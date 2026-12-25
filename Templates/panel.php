<?php
/**
 * Only this template owns the Panel form, identity, nonce, presence and Save button.
 *
 * @package SheydaPanel
 */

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

		<div data-search-results aria-live="polite" hidden></div>

		<?php foreach ( $data['notices'] as $page_id => $messages ) : ?>
			<?php foreach ( $messages as $message ) : ?>
				<p class="notice notice-error">
				<?php
				if ( '' !== $page_id ) :
					?>
					<button type="button" data-open-page="<?php echo esc_attr( $page_id ); ?>"><?php echo esc_html( $page_id ); ?></button> <?php endif; ?><?php echo esc_html( $message ); ?></p>
			<?php endforeach; ?>
		<?php endforeach; ?>

		<p class="notice notice-error" data-condition-notices role="alert" hidden></p>

		<form action="<?php echo esc_url( $data['ajax_url'] ); ?>" method="post" data-panel-form novalidate>
			<input type="hidden" name="action" value="sheyda_panel_save">
			<input type="hidden" name="nonce" value="<?php echo esc_attr( $data['nonce'] ); ?>">
			<input type="hidden" name="sheyda_panel_submission[panel]" value="<?php echo esc_attr( $a['name'] ); ?>">
			<div class="shp_menu" <?php echo false === ( $a['sidebar']['enabled'] ?? $a['sidebar'] ) ? 'hidden' : ''; ?>><?php /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared navigation markup. */ echo $data['sidebar']; ?></div>
			<div class="shp_content">
				<div data-panel-status role="status" aria-live="polite"></div>
				<p data-no-pages hidden><?php echo esc_html( $labels['noPages'] ); ?></p>
				<?php foreach ( $data['pages'] as $panel_page ) : ?>
					<section id="<?php echo esc_attr( $panel_page['dom_id'] ); ?>" data-panel-page="<?php echo esc_attr( $panel_page['id'] ); ?>" data-owner="<?php echo esc_attr( $panel_page['section'] ); ?>" data-type="<?php echo esc_attr( $panel_page['type'] ); ?>" hidden>
						<h2 tabindex="-1"><?php echo esc_html( $panel_page['title'] ); ?></h2>
						<input type="hidden" name="sheyda_panel_submission[pages][<?php echo esc_attr( $panel_page['id'] ); ?>][__page_present]" value="1" <?php disabled( ! $panel_page['rendered'] ); ?>>
						<div data-page-status role="status"></div>
						<?php foreach ( $data['notices'][ $panel_page['id'] ] ?? array() as $notice ) : ?>
							<p class="notice notice-error"><?php echo esc_html( $notice ); ?></p>
						<?php endforeach; ?>
						<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Prepared page component markup. ?>
						<?php echo $panel_page['content']; ?>
					</section>
				<?php endforeach; ?>
				<?php if ( $data['transfer_page'] ) : ?>
					<?php $transfer = $data['transfer_page']; ?>
					<section class="shp_content-wrap" id="<?php echo esc_attr( $transfer['dom_id'] ); ?>" data-panel-page="<?php echo esc_attr( $transfer['id'] ); ?>" data-owner="<?php echo esc_attr( $transfer['section'] ); ?>" data-type="transfer" hidden data-transfer data-finished="<?php esc_attr_e( 'Import complete.', 'sheyda-panel' ); ?>" data-locale="<?php echo esc_attr( $data['locale'] ); ?>">
						<h2 tabindex="-1"><?php echo esc_html( $transfer['label'] ); ?></h2>
						<label><?php esc_html_e( 'Select one or more settings scopes', 'sheyda-panel' ); ?> <select data-transfer-scope multiple required size="4">
							<option value='{"scope":"panel"}' selected><?php echo esc_html( $labels['panel'] ); ?></option>
							<?php foreach ( $data['transfer_scopes'] as $item ) : ?>
							<option value="<?php echo esc_attr( wp_json_encode( $item[1] ) ); ?>"><?php echo esc_html( $item[0] ); ?></option>
							<?php endforeach; ?>
						</select></label>
						<label><input type="checkbox" data-defaults> <?php esc_html_e( 'Include declared defaults on export or apply file defaults as saved values on import', 'sheyda-panel' ); ?></label>
						<h3><?php esc_html_e( 'Export and backup', 'sheyda-panel' ); ?></h3>
						<p><?php esc_html_e( 'Exports and backups can contain credentials explicitly marked exportable. Store downloads securely.', 'sheyda-panel' ); ?></p>
						<button type="button" class="button" data-transfer-op="export"><?php esc_html_e( 'Download export', 'sheyda-panel' ); ?></button>
						<button type="button" class="button" data-transfer-op="backup"><?php esc_html_e( 'Back up all Automatic settings', 'sheyda-panel' ); ?></button>
						<h3><?php esc_html_e( 'Import', 'sheyda-panel' ); ?></h3>
						<p><label><?php esc_html_e( 'JSON file (2 MiB maximum)', 'sheyda-panel' ); ?> <input type="file" data-file accept=".json,application/json"></label></p>
						<label><input type="checkbox" data-language>
						<?php
							/* translators: %s: selected destination locale. */
							echo esc_html( sprintf( __( 'Allow a different file language to be imported into %s', 'sheyda-panel' ), $data['locale'] ) );
						?>
							</label>
						<label><input type="checkbox" data-convert> <?php esc_html_e( 'Convert URLs', 'sheyda-panel' ); ?></label>
						<label><?php esc_html_e( 'From URL or domain', 'sheyda-panel' ); ?> <input data-from disabled></label>
						<label><?php esc_html_e( 'To URL or domain', 'sheyda-panel' ); ?> <input data-to disabled></label>
						<button type="button" class="button" data-transfer-op="import_preview"><?php esc_html_e( 'Preview import', 'sheyda-panel' ); ?></button>
						<div data-transfer-report role="status" aria-live="polite"></div>
						<button type="button" class="button" data-transfer-op="import_apply" hidden><?php esc_html_e( 'Confirm preview and apply changes', 'sheyda-panel' ); ?></button>
					</section>
				<?php endif; ?>
			</div>
			
			<div class="shp_toolbox">
				<div class="shp_toolbox-container">
					<button type="submit" class="shp_button primary"><span class="shp_button-text"><?php echo esc_html( $labels['saveSettings'] ); ?></span></button>
					<?php if ( in_array( 'automatic', array_column( $data['pages'], 'type' ), true ) ) : ?>
						<label><?php echo esc_html( $labels['resetScope'] ); ?> <select data-reset-scope></select></label>
						<button type="button" data-reset class="shp_button secondary"><?php echo esc_html( $labels['reset'] ); ?></button>
					<?php endif; ?>
					<button type="button" data-find><?php echo esc_html( $labels['search'] ); ?></button>
				</div>
			</div>
			
			<input type="hidden" name="sheyda_panel_complete" value="1">
		</form>
	</div>
</div>