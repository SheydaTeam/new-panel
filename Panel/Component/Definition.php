<?php
/**
 * Sheyda Panel Definition.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Component;

/** Immutable registered configuration. A render override is scoped to one invocation. */
final class Definition {
	/**
	 * Stores the Type value.
	 *
	 * @var mixed
	 */
	private $type;
	/**
	 * Stores the Args value.
	 *
	 * @var mixed
	 */
	private $args;
	/**
	 * Stores the Base value.
	 *
	 * @var mixed
	 */
	private $base;

	/**
	 * Construct the instance.
	 *
	 * @param string     $type Type.
	 * @param array      $args Args.
	 * @param array|null $base Base.
	 */
	public function __construct( string $type, array $args, ?array $base = null ) {
		$this->type = $type;
		$this->args = $args;
		$this->base = $base ?? $args;
	}

	/**
	 * Return the Type.
	 */
	public function get_type(): string {
		return $this->type;
	}

	/**
	 * Return the Args.
	 */
	public function get_args(): array {
		return $this->args;
	}
	/**
	 * Preserve untranslated base attributes when another locale renders the same definition.
	 */
	public function base_args(): array {
		return $this->base;
	}
	/**
	 * Keep the registered type separate from a Button/Notice presentation subtype.
	 */
	public function record(): array {
		$record = $this->base;
		if ( isset( $record['type'] ) ) {
			$record['args'] = array( 'type' => $record['type'] );
		}
		$record['type'] = $this->type;
		return $record;
	}

	/**
	 * Handle Arguments.
	 *
	 * @param array $record Record.
	 */
	public static function arguments( array $record ): array {
		$overrides = $record['args'] ?? array();
		unset( $record['type'], $record['part_id'], $record['args'] );
		return $record + $overrides;
	}
}
