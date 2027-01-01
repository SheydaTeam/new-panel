<?php
/**
 * Install the offline generator's downloaded plugins in the disposable site.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Generator;

use Sheyda\Panel\Core\Application;

if ( 'cli' !== PHP_SAPI || empty( $argv[3] ) ) {
	exit( 1 );
}
list( , $site, $directory, $stage ) = $argv;
define( 'WP_ADMIN', true );
define( 'SHEYDA_PANEL_TEST_I18N', true );
define( 'FS_METHOD', 'direct' );
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
require $site . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );

$check        = static function ( $ok, $message ) {
	if ( true !== $ok ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
		throw new \RuntimeException( $message );
	}
};
$plugin_slugs = array( 'sheyda-panel-site_settings', 'sheyda-metabox-post_details' );
if ( 'install' === $stage ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	foreach ( array( 'wp_version_check', 'wp_update_plugins', 'wp_update_themes' ) as $poll ) {
		remove_action( 'upgrader_process_complete', $poll );
	}
	$upgrader = new \Plugin_Upgrader( new \Automatic_Upgrader_Skin() );
	foreach ( $plugin_slugs as $slug ) {
		$check( $upgrader->install( "$directory/$slug.zip" ), "Install $slug" );
		$check( null === activate_plugin( "$slug/$slug.php" ), "Activate $slug" );
	}
	exit;
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local generated fixture file.
$config = json_decode( file_get_contents( $directory . '/byline.json' ), true );
$check( 'input' === $config['type'] && 'story[byline]' === $config['args']['name'], 'Standalone JSON config' );
ob_start();
require $directory . '/standalone.php';
$single = ob_get_clean();
$check( false !== strpos( $single, 'name="story[byline]"' ) && false !== strpos( $single, esc_attr( "O'Reilly & Co." ) ), 'Standalone PHP rendered the configured value' );

$panel = Application::instance()->panel_manager()->get( 'site_settings' );
$check( null !== $panel && 2 === count( $panel->get_sections() ) && 2 === count( $panel->get_pages() ), 'Generated Panel hierarchy' );
$check( ! isset( Application::instance()->assets()->records()['sheyda-panel-fontawesome'] ), 'Font Awesome stays scoped to the rendered Panel' );
ob_start();
$panel->render();
$html = ob_get_clean();
$check( false !== strpos( $html, 'fa-solid fa-house' ) && isset( Application::instance()->assets()->records()['sheyda-panel-fontawesome'] ), 'Panel rendered the selected Section icon and collected its local stylesheet' );
$check( 1 === substr_count( $html, '<form ' ) && false !== strpos( $html, 'name="sheyda_panel_submission[pages][details][theme]"' ), 'Generated Panel rendered its shared form' );
$result = $panel->submission_processor()->submit(
	array(
		'appearance' => array(
			'__page_present' => '1',
			'_page_parts'    => array( 'identity' => '1' ),
			'site_title'     => 'News',
		),
		'details'    => array(
			'__page_present' => '1',
			'_page_parts'    => array( 'styles' => '1' ),
			'theme'          => 'light',
		),
	)
);
$stored = get_option( 'sheyda_panel_site_settings' );
$check( $result['success'] && 'News' === $stored['appearance']['site_title'] && 'light' === $stored['details']['theme'], 'Generated Panel saved both Pages' );

$fixture_page_id = wp_insert_post(
	array(
		'post_type'  => 'page',
		'post_title' => 'Fixture',
	)
);
$fixture_post    = get_post( $fixture_page_id );
set_current_screen( 'page' );
do_action( 'add_meta_boxes_page', $fixture_post );
ob_start();
do_meta_boxes( 'page', 'advanced', $fixture_post );
$box = ob_get_clean();
$check( false !== strpos( $box, 'sheyda-icon-letter' ) && isset( Application::instance()->assets()->records()['sheyda-panel-icons'] ), 'Meta Box rendered the selected input icon with the local icon stylesheet' );
$check( false !== strpos( $box, 'name="sheyda_box_post_details[email]"' ) && false !== strpos( $box, 'sheyda_box_post_details_nonce' ), 'Native Meta Box on selected post type' );
$_POST['sheyda_box_post_details'] = array(
	'credit' => 'Alice',
	'email'  => 'editor@example.org',
);
do_action( 'save_post_page', $fixture_page_id, $fixture_post, true );
$check( ! metadata_exists( 'post', $fixture_page_id, '_sheyda_box_post_details' ), 'Missing nonce rejects writes' );
wp_set_current_user( 0 );
$_POST['sheyda_box_post_details_nonce'] = wp_create_nonce( 'sheyda_box_post_details-' . $fixture_page_id );
do_action( 'save_post_page', $fixture_page_id, $fixture_post, true );
$check( ! metadata_exists( 'post', $fixture_page_id, '_sheyda_box_post_details' ), 'Capability check rejects writes' );
wp_set_current_user( 1 );
$_POST['sheyda_box_post_details_nonce'] = wp_create_nonce( 'sheyda_box_post_details-' . $fixture_page_id );
do_action( 'save_post_page', $fixture_page_id, $fixture_post, true );
$values = get_post_meta( $fixture_page_id, '_sheyda_box_post_details', true );
// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Test verifies metadata written by the authenticated Form save.
$check( $_POST['sheyda_box_post_details'] === $values, 'Validated Form fields saved in post metadata' );
unset( $_POST['sheyda_box_post_details'] );
do_action( 'save_post_page', $fixture_page_id, $fixture_post, true );
ob_start();
do_meta_boxes( 'page', 'advanced', $fixture_post );
$box = ob_get_clean();
$check( false === strpos( $box, 'previous values were kept' ) && get_post_meta( $fixture_page_id, '_sheyda_box_post_details', true ) === $values, 'An absent field group preserves the values without reporting an invalid field' );
$_POST['sheyda_box_post_details']          = $values;
$_POST['sheyda_box_post_details']['email'] = 'invalid';
do_action( 'save_post_page', $fixture_page_id, $fixture_post, true );
$check( get_post_meta( $fixture_page_id, '_sheyda_box_post_details', true ) === $values, 'Invalid Form preserves prior metadata' );
ob_start();
do_meta_boxes( 'page', 'advanced', $fixture_post );
$box = ob_get_clean();
$check( false !== strpos( $box, 'previous values were kept' ) && false !== strpos( $box, 'editor@example.org' ), 'Meta Box reports the failed save when showing the stored values' );
foreach ( $plugin_slugs as $slug ) {
	deactivate_plugins( "$slug/$slug.php" );
}
echo "Generated artifacts: both ZIPs installed and activated, Panel and Meta Box round trips, invalid submissions and standalone PHP/JSON passed\n";
