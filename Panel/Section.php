<?php
namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Core\Utils;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class Section {

	private $panel;
	private $args;
	private $pages = array();

	public function __construct( Panel $panel, array $args ) {
		if ( ! isset( $args['label'] ) ) {
			throw new InvalidArgumentException( 'Section label is required.' );
		}
		$this->panel = $panel;
		$this->args = $args;
	}

	public function get_id() {
		return $this->args['id'];
	}

	public function get_args() {
		return $this->args;
	}

	public function add_page( array $args ) {
		if ( ! isset( $args['id'] ) || ! Utils::is_path_id( $args['id'] ) ) {
			throw new InvalidArgumentException( 'Page id must match ^[A-Za-z0-9_-]+$.' );
		}
		if ( ! isset( $args['type'] ) || ! in_array( $args['type'], array( 'automatic', 'custom' ), true ) ) {
			throw new InvalidArgumentException( 'Page type must be automatic or custom.' );
		}
		if ( isset( $this->pages[ $args['id'] ] ) ) {
			throw new InvalidArgumentException( 'Duplicate Page id in Section: ' . $args['id'] );
		}
		if ( 'custom' === $args['type'] && ! isset( $args['render_callback'] ) ) {
			throw new InvalidArgumentException( 'Custom Pages require a render_callback.' );
		}
		foreach ( $this->panel->get_sections() as $section ) {
			if ( $section !== $this && null !== $section->get_page( $args['id'] ) ) {
				throw new InvalidArgumentException( 'Duplicate Page id in Panel: ' . $args['id'] );
			}
		}
		$page = new Page( $this->panel, $this, $args );
		$this->pages[ $args['id'] ] = $page;
		return $page;
	}

	public function get_page( $page_id ) {
		return isset( $this->pages[ $page_id ] ) ? $this->pages[ $page_id ] : null;
	}

	public function get_pages() {
		return $this->pages;
	}
}
