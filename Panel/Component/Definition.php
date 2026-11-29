<?php
/**
 * Sheyda Panel Definition.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Component;

/** Immutable registered configuration. A render override is scoped to one invocation. */
final class Definition {
	private $type;
	private $args;
	private $base;

	public function __construct( string $type, array $args, ?array $base = null ) {
		$this->type = $type;
		$this->args = $args;
		$this->base = $base ?? $args;
	}

	public function get_type(): string {
		return $this->type;
	}

	public function get_args(): array {
		return $this->args;
	}
	/** Preserve untranslated base attributes when another locale renders the same definition. */
	public function base_args(): array {
		return $this->base;
	}
	/** Keep the registered type separate from a Button/Notice presentation subtype. */
	public function record(): array {
		$record = $this->base;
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
