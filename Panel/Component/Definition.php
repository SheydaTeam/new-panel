<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Panel\Component;

/** Immutable registered configuration. A render override is scoped to one invocation. */
final class Definition {
	private $type;
	private $args;

	public function __construct( string $type, array $args ) {
		$this->type = $type;
		$this->args = $args;
	}

	public function get_type(): string {
		return $this->type;
	}

	public function get_args(): array {
		return $this->args;
	}
	/** Encode a registered type separately from its Button/Notice presentation subtype. */
	public function record(): array {
		$record = $this->args;
		if ( isset( $record['type'] ) ) {
			$record['args'] = array( 'type' => $record['type'] );
		}
		$record['type'] = $this->type;
		return $record;
	}

	public static function arguments( array $record ): array {
		$overrides = $record['args'] ?? array();
		unset( $record['type'], $record['part_id'], $record['args'] );
		return $record + $overrides;
	}
}
