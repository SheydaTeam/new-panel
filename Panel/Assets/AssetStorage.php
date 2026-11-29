<?php
/**
 * Sheyda Panel Asset Storage.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Assets;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Utils\Identity;

/** Stable public files and a site-local index. Mutations run under the Panel's writer lock. */
final class AssetStorage {
	private $panel;
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}
	private function index_key(): string {
		return 'sheyda_panel_css_' . hash( 'sha256', $this->panel->get_name() );
	}
	private function root(): string {
		return 'sheyda-panel/site-' . get_current_blog_id() . '/panel-' . $this->panel->get_name();
	}
	private function relative( string $language ): string {
		$a    = $this->panel->get_args();
		$dir  = $a['css_path'] ?? '';
		$base = $a['css_filename'] ?? 'panel-' . $this->panel->get_name();
		if ( ! Identity::is_valid( $base ) || ! Identity::is_valid( $language ) || ! is_string( $dir ) ||
			( '' !== $dir && ! preg_match( '~\A[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*\z~', $dir ) ) ) {
			throw new \RuntimeException( 'Invalid Panel CSS path or filename.' );
		}
		$suffix = $language === $this->panel->storage()->languages()['default'] ? '' : '-' . $language;
		return $this->root() . '/' . ( '' === $dir ? '' : $dir . '/' ) . $base . $suffix . '.min.css';
	}
	/** Never follow a symlink below the configured uploads base, including on cleanup. */
	private function location( string $relative ): array {
		if ( 0 !== strpos( $relative, $this->root() . '/' ) || ! preg_match( '~\A(?:[A-Za-z0-9_-]+/)+[A-Za-z0-9_-]+\.min\.css\z~', $relative ) ) {
			throw new \RuntimeException( 'Invalid generated asset path.' );
		}
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) || ! isset( $uploads['basedir'], $uploads['baseurl'] ) ) {
			throw new \RuntimeException( 'Uploads directory unavailable.' );
		}
		$path = untrailingslashit( $uploads['basedir'] );
		foreach ( explode( '/', $relative ) as $segment ) {
			$path .= '/' . $segment;
			if ( is_link( $path ) ) {
				throw new \RuntimeException( 'Invalid generated asset directory.' );
			}
		}
		return array(
			'path' => $path,
			'url'  => trailingslashit( $uploads['baseurl'] ) . $relative,
		);
	}
	public function current( string $locale ): ?array {
		$index = get_option( $this->index_key(), array() );
		foreach ( array_unique( array( $locale, $this->panel->storage()->languages()['default'] ) ) as $language ) {
			if ( isset( $index[ $language ] ) ) {
				$file = $this->location( $index[ $language ]['file'] );
				if ( is_file( $file['path'] ) ) {
					return $file + array( 'hash' => $index[ $language ]['hash'] );
				}
			}
		}
		return null;
	}
	private function remove( string $relative ): void {
		$file = $this->location( $relative );
		if ( is_file( $file['path'] ) && ! unlink( $file['path'] ) ) {
			throw new \RuntimeException( 'Could not remove obsolete stylesheet.' );
		}
	}
	private function temp_file( string $dir ): string {
		$tmp = tempnam( $dir, '.sheyda-' );
		if ( false === $tmp ) {
			throw new \RuntimeException( 'Cannot create temporary stylesheet.' );
		}
		if ( realpath( dirname( $tmp ) ) !== realpath( $dir ) ) {
			unlink( $tmp );
			throw new \RuntimeException( 'Cannot publish outside CSS directory.' );
		}
		return $tmp;
	}

	public function store( string $css, string $language ): void {
		$key = $this->index_key();
		// Drop any request-local copy read before acquiring the site writer lock.
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		$index = get_option( $key, array() );
		$old   = $index[ $language ]['file'] ?? null;
		if ( '' === $css && null === $old ) {
			return;
		}
		$relative  = $this->relative( $language );
		$file      = $this->location( $relative );
		$path      = $file['path'];
		$tmp       = null;
		$backup    = null;
		$published = false;
		try {
			if ( '' === $css ) {
				unset( $index[ $language ] );
			} else {
				$hash = hash( 'sha256', $css );
				if ( ! is_file( $path ) || hash_file( 'sha256', $path ) !== $hash ) {
					$dir = dirname( $path );
					if ( ! wp_mkdir_p( $dir ) ) {
						throw new \RuntimeException( 'Cannot create stylesheet directory.' );
					}
					$tmp = $this->temp_file( $dir );
					if ( strlen( $css ) !== file_put_contents( $tmp, $css ) || ! chmod( $tmp, fileperms( $dir ) & 0666 ) ) {
						throw new \RuntimeException( 'Cannot write stylesheet.' );
					}
					if ( is_file( $path ) ) {
						$backup = $this->temp_file( $dir );
						if ( ! copy( $path, $backup ) || ! chmod( $backup, fileperms( $path ) & 0777 ) ) {
							throw new \RuntimeException( 'Cannot retain previous stylesheet.' );
						}
					}
					if ( ! rename( $tmp, $path ) ) {
						throw new \RuntimeException( 'Cannot publish stylesheet.' );
					}
					$published = true;
				}
				$index[ $language ] = array(
					'file' => $relative,
					'hash' => $hash,
				);
			}
			if ( $index ) {
				$ok = update_option( $key, $index, false ) || get_option( $key ) === $index;
			} else {
				$ok = delete_option( $key ) || false === get_option( $key );
			}
			if ( ! $ok ) {
				if ( $published ) {
					if ( $backup ) {
						rename( $backup, $path );
					} else {
						unlink( $path );
					}
				}
				throw new \RuntimeException( 'Cannot update stylesheet index.' );
			}
			if ( $old && ! in_array( $old, array_column( $index, 'file' ), true ) ) {
				$this->remove( $old );
			}
		} finally {
			foreach ( array_filter( array( $tmp, $backup ) ) as $temporary ) {
				if ( is_file( $temporary ) ) {
					unlink( $temporary );
				}
			}
		}
	}
	public function cleanup(): void {
		$key = $this->index_key();
		foreach ( get_option( $key, array() ) as $entry ) {
			$this->remove( $entry['file'] );
		}
		delete_option( $key );
	}
}
