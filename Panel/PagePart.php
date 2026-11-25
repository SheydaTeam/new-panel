<?php
namespace Sheyda\Panel\Panel;

class PagePart {

	private $panel;
	private $page;
	private $args;

	public function __construct( Panel $panel, Page $page, array $args ) {
		$this->panel = $panel;
		$this->page = $page;
		$this->args = $args;
	}

	public function get_id() {
		return $this->args['id'];
	}

	public function get_args() {
		return $this->args;
	}

	public function add_component( $type, array $args ) {
		return $this->page->register_component( $type, $args, $this );
	}
}
