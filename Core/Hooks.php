<?php
/**
 * Sheyda Panel Hooks.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Core;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\PanelManager;
use Sheyda\Panel\Core\Exceptions\RenderingException;

/** Typed dispatch points for the public WordPress hooks in TDD §5.3. */
final class Hooks {
	/**
	 * Action after a valid registration is available through manager->get().
	 *
	 * @param Panel        $panel Panel.
	 * @param PanelManager $manager Manager.
	 */
	public static function registered( Panel $panel, PanelManager $manager ): void {
		do_action( 'sheyda/panel/register', $panel, $manager );
	}

	/**
	 * Action before the Panel renderer emits the document.
	 *
	 * @param Panel $panel Panel.
	 * @param array $render_context Render context.
	 */
	public static function before_render( Panel $panel, array $render_context ): void {
		do_action( self::prefix( $panel ) . 'before_render', $panel, $render_context );
	}

	/**
	 * Action before rendering the registered Page in the given Panel.
	 *
	 * @param object $page Page.
	 * @param Panel  $panel Panel.
	 * @param array  $render_context Render context.
	 */
	public static function page_before_render( object $page, Panel $panel, array $render_context ): void {
		do_action( self::prefix( $panel ) . 'page/before_render', $page, $panel, $render_context );
	}

	/**
	 * Filter after rendering a Component, before composing its HTML into a Page.
	 * Callbacks receive ($html, $component_args, $panel, $render_context).
	 *
	 * @param string $html Html.
	 * @param array  $component_args Component args.
	 * @param Panel  $panel Panel.
	 * @param array  $render_context Render context.
	 * @return string Filtered, output-ready HTML.
	 * @throws RenderingException If a callback breaks the HTML result contract.
	 */
	public static function component_after_render( string $html, array $component_args, Panel $panel, array $render_context ): string {
		$result = apply_filters( self::prefix( $panel ) . 'component/after_render', $html, $component_args, $panel, $render_context );
		if ( ! is_string( $result ) ) {
			throw new RenderingException( 'The component/after_render filter must return HTML as a string.' );
		}
		return $result;
	}

	/**
	 * Action after all Page outcomes are known. Results are keyed by Page ID.
	 *
	 * @param Panel $panel Panel.
	 * @param array $page_results Page results.
	 * @param array $save_context Save context.
	 */
	public static function save_after( Panel $panel, array $page_results, array $save_context ): void {
		do_action( self::prefix( $panel ) . 'save/after', $panel, $page_results, $save_context );
	}

	/**
	 * Handle Prefix.
	 *
	 * @param Panel $panel Panel.
	 */
	private static function prefix( Panel $panel ): string {
		return 'sheyda/panel/' . $panel->get_name() . '/';
	}
}
