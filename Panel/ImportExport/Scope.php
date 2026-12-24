<?php
/**
 * Resolve transfer selections against registered Automatic Page paths.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\ImportExport;

use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Panel\Panel;

/** Resolve a selection against the registered Automatic hierarchy before inspecting a file. */
final class Scope {
	/**
	 * Stores the Pages value.
	 *
	 * @var array
	 */
	private $pages = array();
	/**
	 * Stores the Targets value.
	 *
	 * @var array
	 */
	private $targets = array();

	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 * @param array $selection Selection.
	 */
	public function __construct( Panel $panel, array $selection ) {
		$list = isset( $selection[0] ) ? $selection : array( $selection );
		foreach ( $list as $item ) {
			$this->resolve( $panel, $item );
		}
		$this->pages = array_intersect_key( $panel->automatic_pages(), $this->targets );
	}
	/**
	 * Handle Resolve.
	 *
	 * @param Panel $panel Panel.
	 * @param array $selection Selection.
	 * @throws \InvalidArgumentException When the operation fails.
	 */
	private function resolve( Panel $panel, array $selection ): void {
		$scope = $selection['scope'] ?? ( ! $selection ? 'panel' : '' );
		$id    = $selection['id'] ?? '';
		if ( 'panel' === $scope || 'section' === $scope ) {
			$pages = $panel->automatic_pages();
			if ( 'section' === $scope ) {
				$section = $panel->get_section( $id );
				if ( ! $section ) {
					throw new \InvalidArgumentException( esc_html__( 'Choose a registered Section.', 'sheyda-panel' ) );
				}
				$pages = array_intersect_key( $pages, $section->get_pages() );
			}
			foreach ( $pages as $page ) {
				$this->targets[ $page->get_id() ][] = array();
			}
			return;
		}
		$page = $panel->get_page( $selection['page_id'] ?? null );
		if ( $page && 'automatic' === $page->get_type() ) {
			if ( 'page' === $scope ) {
				$this->targets[ $page->get_id() ][] = array();
				return;
			}
			if ( 'part' === $scope && $page->get_part( $id ) ) {
				$this->targets[ $page->get_id() ][] = array( 'part' => $id );
				return;
			}
			if ( 'component' === $scope ) {
				foreach ( DependencyAnalyzer::nodes( $page->get_component_definitions() ) as $node ) {
					if ( $node['args']['id'] === $id ) {
						$path = $selection['path'] ?? $node['path'];
						if ( ! is_array( $path ) || count( $path ) !== count( $node['path'] ) ) {
							break;
						}
						foreach ( $node['path'] as $i => $segment ) {
							if ( ! is_string( $path[ $i ] ?? null ) || ( '*' !== $segment && $segment !== $path[ $i ] ) ) {
								break 2;
							}
						}
						$this->targets[ $page->get_id() ][] = array( 'path' => $path );
						return;
					}
				}
			}
		}
		throw new \InvalidArgumentException( esc_html__( 'Choose a registered Automatic settings scope.', 'sheyda-panel' ) );
	}
	/**
	 * Handle Pages.
	 */
	public function pages(): array {
		return $this->pages;
	}
	/**
	 * Return how the path matches the selected scope.
	 *
	 * @param string $page Page ID.
	 * @param string $part Part ID.
	 * @param array  $path Component path segments.
	 * @return int 0 excludes, 1 traverses a structural ancestor, 2 selects the entire subtree.
	 */
	public function match( string $page, string $part, array $path ): int {
		$best = 0;
		foreach ( $this->targets[ $page ] as $target ) {
			if ( isset( $target['part'] ) && $part !== $target['part'] ) {
				continue;
			}
			if ( ! isset( $target['path'] ) ) {
				return 2;
			}
			foreach ( $path as $i => $segment ) {
				$wanted = $target['path'][ $i ] ?? '*';
				if ( '*' !== $wanted && $wanted !== $segment ) {
					continue 2;
				}
			}
			$best = max( $best, count( $path ) < count( $target['path'] ) ? 1 : 2 );
		}
		return $best;
	}
	/**
	 * Handle Toggle.
	 *
	 * @param string $page Page.
	 * @param string $part Part.
	 */
	public function toggle( string $page, string $part ): bool {
		foreach ( $this->targets[ $page ] as $target ) {
			if ( ! isset( $target['path'] ) && ( ! isset( $target['part'] ) || $target['part'] === $part ) ) {
				return true;
			}
		}
		return false;
	}
}
