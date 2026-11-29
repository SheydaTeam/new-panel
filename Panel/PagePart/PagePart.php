<?php
/**
 * Sheyda Panel Page Part.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\PagePart;

use Sheyda\Panel\Panel\Page\Page;

/** Register a titled, toggleable group within its owning Page. */
final class PagePart {
	private $page;
	private $args;

	public function __construct( Page $page, array $args ) {
		$this->page = $page;
		$this->args = $args;
	}

	public function get_id(): string {
		return $this->args['id'];
	}

	public function get_args(): array {
		return $this->args;
	}

	public function add_component( string $type, array $args ) {
		return $this->page->register_component( $type, $args, $this );
	}
}
