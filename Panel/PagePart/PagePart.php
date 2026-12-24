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
	/**
	 * Stores the Page value.
	 *
	 * @var mixed
	 */
	private $page;
	/**
	 * Stores the Args value.
	 *
	 * @var mixed
	 */
	private $args;

	/**
	 * Construct the instance.
	 *
	 * @param Page  $page Page.
	 * @param array $args Args.
	 */
	public function __construct( Page $page, array $args ) {
		$this->page = $page;
		$this->args = $args;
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
	 * Handle Add component.
	 *
	 * @param string $type Type.
	 * @param array  $args Args.
	 */
	public function add_component( string $type, array $args ) {
		return $this->page->register_component( $type, $args, $this );
	}
}
