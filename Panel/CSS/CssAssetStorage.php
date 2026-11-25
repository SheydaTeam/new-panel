<?php
namespace Sheyda\Panel\Panel\CSS;

class CssAssetStorage {

	private $base_directory;
	private $base_url;

	public function __construct( $base_directory = null, $base_url = null ) {
		if ( null === $base_directory && function_exists( 'wp_upload_dir' ) ) {
			$upload = wp_upload_dir();
			$base_directory = isset( $upload['basedir'] ) ? $upload['basedir'] : '';
			$base_url = isset( $upload['baseurl'] ) ? $upload['baseurl'] : '';
		}
		$this->base_directory = rtrim( (string) $base_directory, "/\\" );
		$this->base_url = rtrim( (string) $base_url, "/\\" );
	}

	public function path( $panel_name, $language = '', $site_id = null ) {
		$panel_name = preg_replace( '/[^A-Za-z0-9_-]+/', '-', $panel_name );
		$path = $this->base_directory . DIRECTORY_SEPARATOR . 'sheyda-panel' . DIRECTORY_SEPARATOR . 'panel-' . $panel_name;
		if ( null !== $site_id && '' !== (string) $site_id ) {
			$path .= '-' . preg_replace( '/[^0-9]+/', '', (string) $site_id );
		}
		if ( '' !== $language ) {
			$path .= DIRECTORY_SEPARATOR . 'panel-' . $panel_name . '-' . preg_replace( '/[^A-Za-z0-9_]+/', '_', $language ) . '.min.css';
		} else {
			$path .= DIRECTORY_SEPARATOR . 'panel-' . $panel_name . '.min.css';
		}
		return $path;
	}

	public function write( $panel_name, $css, $language = '', $site_id = null ) {
		if ( '' === trim( $css ) ) {
			return false;
		}
		$path = $this->path( $panel_name, $language, $site_id );
		$directory = dirname( $path );
		if ( ! is_dir( $directory ) && ! mkdir( $directory, 0755, true ) && ! is_dir( $directory ) ) {
			return false;
		}
		$temp = $path . '.tmp-' . getmypid();
		if ( false === file_put_contents( $temp, $css, LOCK_EX ) ) {
			return false;
		}
		if ( ! rename( $temp, $path ) ) {
			@unlink( $temp );
			return false;
		}
		return $path;
	}

	public function url( $panel_name, $language = '', $site_id = null ) {
		$path = $this->path( $panel_name, $language, $site_id );
		if ( '' === $this->base_directory || '' === $this->base_url ) {
			return '';
		}
		return $this->base_url . substr( str_replace( DIRECTORY_SEPARATOR, '/', $path ), strlen( $this->base_directory ) );
	}
}
