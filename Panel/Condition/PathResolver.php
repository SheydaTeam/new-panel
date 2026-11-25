<?php
namespace Sheyda\Panel\Panel\Condition;

class PathResolver {

	public static function exists( array $values, $path, array $context = array() ) {
		$resolved = self::resolve( $values, $path, $context );
		return array( 'exists' => $resolved['exists'], 'value' => $resolved['value'] );
	}

	public static function resolve( array $values, $path, array $context = array() ) {
		if ( ! is_string( $path ) || '' === $path ) {
			return array( 'exists' => false, 'value' => null );
		}
		$segments = array();
		if ( '@current.' === substr( $path, 0, 9 ) ) {
			$base = isset( $context['repeater_path'] ) ? $context['repeater_path'] : array();
			if ( isset( $context['repeater_uuid'] ) && '' !== $context['repeater_uuid'] ) {
				$base = self::append_current_row( $base, $context['repeater_uuid'] );
			}
			$segments = array_merge( $base, explode( '.', substr( $path, 9 ) ) );
		} elseif ( '@sibling.' === substr( $path, 0, 9 ) ) {
			$base = isset( $context['repeater_path'] ) ? $context['repeater_path'] : array();
			if ( isset( $context['repeater_uuid'] ) && '' !== $context['repeater_uuid'] ) {
				$base = self::append_current_row( $base, $context['repeater_uuid'] );
			}
			$segments = array_merge( $base, explode( '.', substr( $path, 9 ) ) );
		} elseif ( '@parent.' === substr( $path, 0, 8 ) ) {
			$tail = substr( $path, 8 );
			$segments = isset( $context['parent_repeater_path'] ) ? array_merge( $context['parent_repeater_path'], explode( '.', $tail ) ) : explode( '.', $tail );
		} elseif ( 0 === strpos( $path, '@page.' ) ) {
			$page_tail = substr( $path, 6 );
			$dot = strpos( $page_tail, '.' );
			if ( false === $dot ) {
				return array( 'exists' => false, 'value' => null );
			}
			$page_id = substr( $page_tail, 0, $dot );
			$relative = substr( $page_tail, $dot + 1 );
			$values = isset( $values['pages'][ $page_id ] ) ? $values['pages'][ $page_id ] : array();
			$segments = explode( '.', $relative );
		} else {
			$segments = explode( '.', $path );
		}
		$current = $values;
		foreach ( $segments as $segment ) {
			if ( '*' === $segment ) {
				return array( 'exists' => false, 'value' => null, 'wildcard' => true );
			}
			if ( ! is_array( $current ) || ! array_key_exists( $segment, $current ) ) {
				return array( 'exists' => false, 'value' => null );
			}
			$current = $current[ $segment ];
		}
		return array( 'exists' => true, 'value' => $current );
	}

	private static function append_current_row( array $base, $uuid ) {
		$base[] = $uuid;
		return $base;
	}

	public static function wildcard_values( array $values, $path, array $context = array() ) {
		$segments = explode( '.', $path );
		$current = $values;
		foreach ( $segments as $index => $segment ) {
			if ( '*' === $segment ) {
				$found = array();
				if ( ! is_array( $current ) ) {
					return $found;
				}
				$tail = implode( '.', array_slice( $segments, $index + 1 ) );
				foreach ( $current as $row ) {
					$result = self::resolve( is_array( $row ) ? $row : array(), $tail, $context );
					if ( $result['exists'] ) {
						$found[] = $result['value'];
					}
				}
				return $found;
			}
			if ( ! is_array( $current ) || ! array_key_exists( $segment, $current ) ) {
				return array();
			}
			$current = $current[ $segment ];
		}
		return array( $current );
	}
}
