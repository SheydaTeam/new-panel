<?php
/**
 * Preview and apply confirmed replacements to eligible URL values.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\ImportExport;

/** Replace a parsed HTTP(S) origin and optional path prefix, retaining path/query/fragment. */
final class UrlConverter {
	private $from;
	private $to;
	private $domain_only = array();

	public function __construct( string $from, string $to ) {
		foreach ( array(
			'from' => $from,
			'to'   => $to,
		) as $key => $url ) {
			$this->domain_only[ $key ] = false === strpos( $url, '://' );
			$url                       = $this->domain_only[ $key ] ? 'https://' . $url : $url;
			$parts                     = $this->parse( $url );
			if ( ! $parts || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
				throw new \InvalidArgumentException( __( 'Enter valid HTTP or HTTPS base URLs for conversion.', 'sheyda-panel' ) );
			}
			$this->$key = $parts;
		}
	}

	private function parse( $url ) {
		if ( ! is_string( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) || preg_match( '~[\s\\\\]~', $url ) ) {
			return null;
		}
		$p = wp_parse_url( $url );
		return isset( $p['host'], $p['scheme'] ) && in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true ) && ! isset( $p['user'] ) ? $p : null;
	}
	private function port( array $p ): int {
		return $p['port'] ?? ( 'https' === strtolower( $p['scheme'] ) ? 443 : 80 );
	}
	public function convert( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( $this, 'convert' ), $value );
		}
		$p = $this->parse( $value );
		$f = $this->from;
		$t = $this->to;
		if ( ! $p || 0 !== strcasecmp( $p['host'], $f['host'] ) || ( ! $this->domain_only['from'] && 0 !== strcasecmp( $p['scheme'], $f['scheme'] ) ) || $this->port( $p ) !== $this->port( ( $this->domain_only['from'] ? array( 'scheme' => $p['scheme'] ) : array() ) + $f ) ) {
			return $value;
		}
		$prefix = rtrim( $f['path'] ?? '', '/' );
		$path   = $p['path'] ?? '';
		if ( $path !== $prefix && 0 !== strpos( $path, $prefix . '/' ) ) {
			return $value;
		}
		return ( $this->domain_only['to'] ? $p['scheme'] : $t['scheme'] ) . '://' . $t['host'] . ( isset( $t['port'] ) ? ':' . $t['port'] : '' ) . rtrim( $t['path'] ?? '', '/' ) .
			substr( $path, strlen( $prefix ) ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' ) . ( isset( $p['fragment'] ) ? '#' . $p['fragment'] : '' );
	}
}
