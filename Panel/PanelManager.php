<?php
namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Core\Utils;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class PanelManager {

	private $panels = array();
	private $conflicts = array();

	public function register( $panel ) {
		if ( ! $panel instanceof Panel ) {
			throw new InvalidArgumentException( 'Panel Manager accepts only Sheyda Panel instances.' );
		}
		$name = $panel->get_name();
		if ( isset( $this->panels[ $name ] ) ) {
			$message = 'Duplicate Panel name "' . $name . '". The conflicting registration was not applied.';
			$key = md5( $name . '|1|' . get_class( $panel ) );
			$this->conflicts[ $key ] = $message;
			return false;
		}
		$this->panels[ $name ] = $panel;
		return $panel;
	}

	public function register_menu_pages() {
		foreach ( $this->panels as $name => $panel ) {
			$args = $panel->get_args();
			$parent = isset( $args['menu_parent'] ) ? $args['menu_parent'] : '';
			$capability = isset( $args['menu_capability'] ) ? $args['menu_capability'] : 'manage_options';
			$callback = function () use ( $panel ) {
				echo $panel->render();
			};
			if ( '' !== $parent ) {
				add_submenu_page(
					$parent,
					$args['page_title'],
					$args['menu_title'],
					$capability,
					isset( $args['menu_slug'] ) ? $args['menu_slug'] : $name,
					$callback
				);
			} else {
				add_menu_page(
					$args['page_title'],
					$args['menu_title'],
					$capability,
					isset( $args['menu_slug'] ) ? $args['menu_slug'] : $name,
					$callback,
					isset( $args['menu_icon'] ) ? $args['menu_icon'] : '',
					isset( $args['menu_position'] ) ? $args['menu_position'] : null
				);
			}
		}
	}

	public function get( $panel_name ) {
		return isset( $this->panels[ $panel_name ] ) ? $this->panels[ $panel_name ] : null;
	}

	public function get_registered_panels() {
		return $this->panels;
	}

	public function render_duplicate_notices() {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		foreach ( $this->conflicts as $message ) {
			echo '<div class="notice notice-error"><p>' . Utils::escape_html( $message ) . '</p></div>';
		}
	}

	public function get_duplicate_conflicts() {
		return $this->conflicts;
	}
}
