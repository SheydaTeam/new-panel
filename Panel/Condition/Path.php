<?php
/**
 * Sheyda Panel Path.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Condition;

/** Array-key traversal with explicit existence. UUID segments are opaque. */
final class Path {
	/**
	 * Handle Valid.
	 *
	 * @param mixed $path Path.
	 */
	public static function valid( $path ): bool {
		return is_string( $path ) && 1 === preg_match( '/\A(?:(?:@(?:current|sibling|parent)(?:\.parent)*|@page\.[A-Za-z0-9_-]+)\.)?(?:[A-Za-z0-9_-]+|\*)(?:\.(?:[A-Za-z0-9_-]+|\*))*\z/', $path );
	}

	/**
	 * Handle Segments.
	 *
	 * @param string $path Path.
	 * @param array  $context Context.
	 */
	public static function segments( string $path, array $context ) {
		$parts = explode( '.', $path );
		if ( '@' !== $path[0] ) {
			return $parts;
		}
		$scope = array_shift( $parts );
		if ( '@page' === $scope ) {
			return ! empty( $context['navigation'] ) ? array_merge( array( 'pages' ), $parts ) : null;
		}
		$row = $context['repeater'] ?? null;
		if ( '@parent' === $scope ) {
			$parents = $context['parent_repeaters'] ?? array();
			$row     = array_pop( $parents );
			while ( 'parent' === ( $parts[0] ?? '' ) ) {
				array_shift( $parts );
				$row = array_pop( $parents );
			}
		}
		return isset( $row['path'], $row['uuid'] ) ? array_merge( $row['path'], array( $row['uuid'] ), $parts ) : null;
	}

	/**
	 * Handle Matches.
	 *
	 * @param array $values Values.
	 * @param array $parts Parts.
	 */
	public static function matches( array $values, array $parts ): array {
		$matches = array( $values );
		foreach ( $parts as $key ) {
			$next = array();
			foreach ( $matches as $value ) {
				if ( ! is_array( $value ) ) {
					continue;
				}
				if ( '*' === $key ) {
					foreach ( $value as $child ) {
						$next[] = $child;
					}
				} elseif ( array_key_exists( $key, $value ) ) {
					$next[] = $value[ $key ];
				}
			}
			$matches = $next;
		}
		return $matches;
	}

	/**
	 * Handle Put.
	 *
	 * @param array $tree Tree.
	 * @param array $parts Parts.
	 * @param mixed $value Value.
	 */
	public static function put( array &$tree, array $parts, $value ): void {
		$node = &$tree;
		foreach ( $parts as $key ) {
			if ( ! is_array( $node ) ) {
				$node = array();
			}
			$node = &$node[ $key ];
		}
		$node = $value;
	}

	/**
	 * Handle Row.
	 *
	 * @param array $context Context.
	 * @param array $path Path.
	 * @param mixed $uuid Uuid.
	 */
	public static function row( array $context, array $path, $uuid ): array {
		if ( isset( $context['repeater'] ) ) {
			$context['parent_repeaters'][] = $context['repeater'];
		}
		$context['repeater'] = array(
			'path' => $path,
			'uuid' => $uuid,
		);
		return $context;
	}
}
