<?php
namespace Sheyda\Panel\AJAX;

use Sheyda\Panel\AJAX;
use Sheyda\Panel\AJAXFactory;
use Sheyda\Panel\Utils;

class Notices extends AJAX {
	public function get_notices() {
		// Get messages from server
		$url = SHEYDA_URL . "api/sheyda/v2/messages";
		$messages = wp_remote_get( urldecode( $url ), [
			'user-agent'	=> 'Mozilla/5.0 (X11; Linux x86_64; rv:109.0) Gecko/20100101 Firefox/115.0',
			'timeout'		=> 60,
			'sslverify'		=> false,
			'httpversion'	=> '1.1',
			'binesh_skip_log'	=> true,
			'binesh_whitelist'	=> true,
		] );
		if( !is_wp_error( $messages ) ) {
			$messages = json_decode( wp_remote_retrieve_body( $messages ) );
			$this->result( 'success', $messages );
		}
		$this->result( 'error', __( 'Error in read data', 'sheyda' ) );
	}

	public function dismiss_notice() {
		$id = Utils::convert_chars( $this->data['id'], true, 'absint' );
		User::add_dismissed_message( $id );
		die;
	}

	public function test() {
		if( SHEYDA_IS_LOCAL ) die;
		$test = wp_remote_get( urldecode( SHEYDA_URL . "test.html" ), [
			'user-agent'	=> 'Mozilla/5.0 (X11; Linux x86_64; rv:109.0) Gecko/20100101 Firefox/115.0',
			'timeout'		=> 60,
			'sslverify'		=> false,
			'httpversion'	=> '1.1',
			'binesh_skip_log'	=> true,
			'binesh_whitelist'	=> true,
		] );
		if( empty( $test ) || is_wp_error( $test ) || wp_remote_retrieve_response_code( $test ) !== 200 ) {
			$msg = "<strong>" . __( 'Connection to the Sheyda server could not be established. Some plugins, such as Hamarz or Ramzyar, may encounter errors while fetching data.', 'sheyda' ) . "</strong>";
			$msg .= "<ul>";
			$msg .= "<li>" . __( 'If you are using Iran localization plugins, the issue lies with those plugins.', 'sheyda' ) . "</li>";
			$msg .= "<li>" . __( 'Otherwise, please open a ticket with your hosting provider and send the following message:', 'sheyda' ) . "<br>";
			$msg .= "<blockquote>" . __( 'WordPress is unable to connect to the server located in Iran. The connection relies on the <code>wp_remote_get</code> function, which is a core WordPress function. You can use this URL to test the connection:', 'sheyda' ) . "<br>";
			$msg .= "https://sheydateam.ir/test.html" . "<br>";
			$msg .= __( "Please note that testing via <code>curl</code> or <code>wget</code> is not sufficient; the connection must be successfully established specifically through the <code>wp_remote_get</code> function.", 'sheyda' );
			$msg .= "</blockquote>";
			$msg .= "</li>";
			$msg .= "</ul>";
			?>
			<div class="sheyda_notice notice notice-error">
				<p><?php echo $msg ?></p>
			</div>
			<?php
		}
		die;
	}
}
AJAXFactory::register( [
	'action'		=> 'get_notices', // sheyda_get_notices
	'class'			=> Notices::class,
	'function'		=> 'get_notices',
	'guest'			=> false,
	'user'			=> true,
	'need_login'	=> false,
] );
AJAXFactory::register( [
	'action'		=> 'dismiss_notice', // sheyda_dismiss_notice
	'class'			=> Notices::class,
	'function'		=> 'dismiss_notice',
	'guest'			=> false,
	'user'			=> true,
	'need_login'	=> false,
	'nonce'			=> 'sheyda_dismiss_notices',
	'requires'		=> ['id']
] );
AJAXFactory::register( [
	'action'		=> 'test', // sheyda_test
	'class'			=> Notices::class,
	'function'		=> 'test',
	'guest'			=> false,
	'user'			=> true,
	'need_login'	=> false,
] );