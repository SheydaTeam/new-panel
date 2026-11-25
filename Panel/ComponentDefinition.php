<?php
namespace Sheyda\Panel\Panel;

class ComponentDefinition {

	private $args;
	private $part;

	public function __construct( array $args, PagePart $part = null ) {
		$this->args = $args;
		$this->part = $part;
	}

	public function get_id() {
		return $this->args['id'];
	}

	public function get_args() {
		return $this->args;
	}

	public function get_part() {
		return $this->part;
	}
}
