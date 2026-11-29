<?php
/**
 * Maintain the navigation and ordered Page registrations of one Panel Section.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Section;

use Sheyda\Panel\Panel\Panel;

/** A navigation group. Its Pages are indexed by the owning Panel. */
final class Section {
	private $panel;
	private $args;

	public function __construct( Panel $panel, array $args ) {
		$this->panel = $panel;
		$this->args  = $args;
	}

	public function get_id(): string {
		return $this->args['id'];
	}

	public function get_args(): array {
		return $this->args;
	}

	public function add_page( array $args ) {
		return $this->panel->register_page( $this, $args );
	}

	public function get_pages(): array {
		return array_filter(
			$this->panel->get_pages(),
			function ( $page ) {
				return $page->get_section() === $this;
			}
		);
	}

	public function get_page( $id ) {
		$page = $this->panel->get_page( $id );
		return $page && $page->get_section() === $this ? $page : null;
	}
}
