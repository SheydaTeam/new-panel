<?php
namespace Sheyda\Panel\Components;

class RepeaterUuid {

	public static function generate() {
		$bytes = function_exists( 'random_bytes' ) ? random_bytes( 16 ) : openssl_random_pseudo_bytes( 16 );
		$bytes[6] = chr( ord( $bytes[6] ) & 0x0f | 0x40 );
		$bytes[8] = chr( ord( $bytes[8] ) & 0x3f | 0x80 );
		$hex = bin2hex( $bytes );
		return substr( $hex, 0, 8 ) . '-' . substr( $hex, 8, 4 ) . '-' . substr( $hex, 12, 4 ) . '-' . substr( $hex, 16, 4 ) . '-' . substr( $hex, 20, 12 );
	}

	public static function normalize_rows( $rows ) {
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$normalized = array();
		foreach ( $rows as $key => $row ) {
			if ( is_int( $key ) ) {
				continue;
			}
			$normalized[ (string) $key ] = is_array( $row ) ? $row : array();
		}
		return $normalized;
	}
}
