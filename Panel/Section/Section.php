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
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Stores the Args value.
	 *
	 * @var mixed
	 */
	private $args;

	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 * @param array $args Args.
	 */
	public function __construct( Panel $panel, array $args ) {
		$this->panel = $panel;
		$this->args  = $args;
	}

	/**
	 * Return the Id.
	 */
	public function get_id(): string {
		return $this->args['id'];
	}

	/**
	 * Return the Args.
	 */
	public function get_args(): array {
		return $this->args;
	}

	/**
	 * Handle Add page.
	 *
	 * @param array $args Args.
	 */
	public function add_page( array $args ) {
		return $this->panel->register_page( $this, $args );
	}

	/**
	 * Return the Pages.
	 */
	public function get_pages(): array {
		return array_filter(
			$this->panel->get_pages(),
			function ( $page ) {
				return $page->get_section() === $this;
			}
		);
	}

	/**
	 * Return the Page.
	 *
	 * @param mixed $id Id.
	 */
	public function get_page( $id ) {
		$page = $this->panel->get_page( $id );
		return $page && $page->get_section() === $this ? $page : null;
	}
}
