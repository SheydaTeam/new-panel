<?php
/**
 * Sheyda Panel Panel Renderer.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Renderer;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Core\Hooks;
use Sheyda\Panel\Core\Exceptions\RenderingException;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Panel\PagePart\PagePart;
use Sheyda\Panel\Panel\Assets\Libraries;
use Sheyda\Panel\Condition\PhpEvaluator;
use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Panel\Component\Definition;

/** Prepare one admin document. A scoped context follows Client-placed Page Part callbacks. */
final class PanelRenderer {
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Stores the Context value.
	 *
	 * @var array
	 */
	private $context = array();
	/**
	 * Stores the Root value.
	 *
	 * @var mixed
	 */
	private $root;
	/**
	 * Stores the Placed value.
	 *
	 * @var array
	 */
	private $placed = array();
	/**
	 * Stores the Placed parts value.
	 *
	 * @var array
	 */
	private $placed_parts = array();
	/**
	 * Stores the Placement notices value.
	 *
	 * @var array
	 */
	private $placement_notices = array();
	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 */
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
		$this->root  = dirname( __DIR__, 2 ) . '/Templates';
	}
	/**
	 * Handle Template.
	 *
	 * @param string $name Name.
	 * @param array  $data Data.
	 */
	private function template( string $name, array $data ): string {
		$root = apply_filters( 'sheyda/panel/' . $this->panel->get_name() . '/template_root', $this->root, $name, $this->panel );
		return ( new Renderer( $root ) )->render( $name . '.php', $data );
	}
	/**
	 * Handle Component.
	 *
	 * @param mixed $type Type.
	 * @param array $args Args.
	 * @param array $extra Extra.
	 */
	public function component( $type, array $args, array $extra ): string {
		$ctx = $this->context + $extra;
		if ( 'custom' === ( $this->context['mode'] ?? null ) ) {
			$record         = $type instanceof Definition ? $args + $type->record() : $args;
			$record['type'] = $type instanceof Definition ? $type->get_type() : $type;
			$nodes          = DependencyAnalyzer::nodes( array( $record ), $ctx );
			$issue          = is_wp_error( $nodes ) ? $nodes->get_error_message() : '';
			$ids            = array();
			foreach ( is_array( $nodes ) ? $nodes : array() as $node ) {
				$id = $node['args']['id'];
				if ( isset( $this->placed[ $id ] ) ) {
					/* translators: %s: stable registration ID. */
					$issue = sprintf( __( 'Duplicate Component placement: %s.', 'sheyda-panel' ), $id );
					break;
				}
				$ids[ $id ] = true;
			}
			if ( '' !== $issue ) {
				$this->placement_notices[] = $issue;
				return '';
			}
			$this->placed += $ids;
		}
		return $this->panel->component_engine()->render( $type, $args, $ctx );
	}
	/**
	 * Handle Callback.
	 *
	 * @param callable $callback Callback.
	 * @param array    $params Params.
	 * @throws RenderingException When the operation fails.
	 */
	private function callback( callable $callback, array $params ): string {
		$level = ob_get_level();
		ob_start();
		try {
			$html = $callback( ...$params );
			if ( ob_get_level() !== $level + 1 || '' !== ob_get_contents() || ! is_string( $html ) ) {
				throw new RenderingException( 'Page callbacks must return inner HTML.' );
			}
			if ( 'custom' === ( $this->context['mode'] ?? null ) ) {
				$this->check_inner_html( $html );
			}
			return $html;
		} finally {
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
		}
	}
	/**
	 * WordPress 6.0-compatible inspection without rewriting trusted Client markup.
	 *
	 * @param string $html Html.
	 * @throws RenderingException When the operation fails.
	 */
	private function check_inner_html( string $html ): void {
		foreach ( wp_html_split( $html ) as $tag ) {
			if ( preg_match( '~^</?form(?:\s|/?>)~i', $tag ) ) {
				throw new RenderingException( 'The Panel owns the outer form.' );
			}
			if ( ! preg_match( '~^<(button|input|select|textarea)\b(.*?)\/?>$~is', $tag, $parts ) ) {
				continue;
			}
			$attrs = array_change_key_case( wp_kses_hair( trim( $parts[2] ), wp_allowed_protocols() ), CASE_LOWER );
			$type  = strtolower( $attrs['type']['value'] ?? ( 'button' === strtolower( $parts[1] ) ? 'submit' : 'text' ) );
			$name  = html_entity_decode( $attrs['name']['value'] ?? '', ENT_QUOTES, 'UTF-8' );
			if ( in_array( $type, array( 'submit', 'image' ), true ) || preg_match( '/\Asheyda_panel_submission\[pages\]\[[^]]+\]\[__page_present\](?:\[|$)/', $name ) || in_array( $name, array( 'nonce', 'action', 'sheyda_panel_complete', 'sheyda_panel_submission[panel]' ), true ) ) {
				throw new RenderingException( 'The Panel owns the shared submission controls.' );
			}
		}
	}
	/**
	 * Keep the built-in destination outside the registered settings namespace.
	 */
	private function transfer_page(): ?array {
		if ( ! $this->panel->automatic_pages() && ! has_filter( 'sheyda/panel/' . $this->panel->get_name() . '/transfer/export' ) ) {
			return null;
		}
		return array(
			'id'      => '@transfer',
			'section' => '@tools',
			'label'   => __( 'Import, export and backup', 'sheyda-panel' ),
			'icon'    => 'dashicons dashicons-backup',
			'dom_id'  => 'sheyda-transfer-' . bin2hex( $this->panel->get_name() ),
		);
	}
	/**
	 * Prepare registered navigation and optional Panel tools.
	 *
	 * @param array|null $transfer Built-in transfer destination.
	 */
	private function nav( ?array $transfer ): array {
		$sections = array();
		foreach ( $this->panel->get_sections() as $section ) {
			$s          = $section->get_args();
			$s['pages'] = array();
			foreach ( $section->get_pages() as $page ) {
				$a            = $page->get_args();
				$s['pages'][] = array_intersect_key( $a, array_flip( array( 'id', 'label', 'title', 'condition', 'icon' ) ) );
			}
			$s['dom_id'] = 'sheyda-section-' . bin2hex( $this->panel->get_name() ) . '-' . bin2hex( $section->get_id() );
			$sections[]  = $s;
		}
		if ( $transfer ) {
			$sections[] = array(
				'id'     => $transfer['section'],
				'label'  => __( 'Panel tools', 'sheyda-panel' ),
				'icon'   => 'dashicons dashicons-admin-tools',
				'dom_id' => 'sheyda-tools-' . bin2hex( $this->panel->get_name() ),
				'pages'  => array( $transfer ),
			);
		}
		return $sections;
	}
	/**
	 * Handle Sidebar.
	 *
	 * @param array $args Args.
	 */
	public function sidebar( array $args ): string {
		return $this->template( 'sidebar', array( 'sections' => $this->nav( $this->transfer_page() ) ) + $args );
	}
	/**
	 * Handle Part.
	 *
	 * @param mixed    $part Part.
	 * @param callable $callback Callback.
	 * @param array    $args Args.
	 * @param array    $context Context.
	 * @throws RenderingException When the operation fails.
	 */
	public function part( $part, callable $callback, array $args, array $context ): string {
		$ctx  = $this->context + $context;
		$page = $this->panel->get_page( $ctx['page_id'] ?? '' );
		$id   = $part instanceof PagePart ? $part->get_id() : $part;
		if ( ! $page || ! is_string( $id ) || ! $page->get_part( $id ) || ( is_object( $part ) && $part !== $page->get_part( $id ) ) || array_key_exists( 'toggle_name', $args ) ) {
			throw new RenderingException( 'Invalid Page Part owner or Toggle name.' );
		}
		if ( 'custom' === ( $this->context['mode'] ?? null ) ) {
			if ( isset( $this->placed_parts[ $id ] ) ) {
				/* translators: %s: stable registration ID. */
				$this->placement_notices[] = sprintf( __( 'Duplicate Page Part placement: %s.', 'sheyda-panel' ), $id );
				return '';
			}
			$this->placed_parts[ $id ] = true;
		}
		$part    = $page->get_part( $id );
		$a       = $part->get_args();
		$visible = true;
		if ( 'custom' === $page->get_type() ) {
			if ( ! array_key_exists( 'value', $args ) || ! in_array( $args['value'], array( true, false, 1, 0, '1', '0' ), true ) ) {
				throw new RenderingException( 'Custom Page Parts require an explicit Toggle value.' );
			}
			$enabled = (bool) $args['value'];
		} else {
			if ( ! isset( $ctx['values'] ) ) {
				$stored        = $this->panel->storage()->snapshot( $this->panel->storage()->languages()['current'] );
				$ctx['values'] = $this->panel->component_engine()->effective_values( $page->get_component_definitions(), $stored['values'][ $page->get_id() ] ?? array(), $ctx );
			}
			$enabled = $ctx['values']['_page_parts'][ $id ] ?? $a['default_enabled'];
			if ( isset( $a['condition'] ) ) {
				$visible = PhpEvaluator::evaluate( $a['condition'], $ctx['values'], $ctx );
				if ( is_wp_error( $visible ) ) {
					throw new RenderingException( 'Invalid Page Part condition.' );
				}
			}
		}
		$old           = $this->context;
		$this->context = array(
			'page_id'         => $page->get_id(),
			'part_id'         => $id,
			'mode'            => $page->get_type(),
			'inherited_state' => array(
				'visible'  => $visible,
				'disabled' => ! $enabled,
			),
		) + $ctx;
		try {
			$content = $this->callback( $callback, array( $this->panel, $page, $part, $this->context ) );
		} finally {
			$this->context = $old;
		}
		$toggle = is_array( $a['toggle'] ) ? $a['toggle'] : array();
		$name   = 'sheyda_panel_submission[pages][' . $page->get_id() . '][_page_parts][' . $id . ']';
		$dom_id = 'sheyda-part-' . bin2hex( $this->panel->get_name() ) . '-' . bin2hex( $page->get_id() ) . '-' . bin2hex( $id );
		$switch = $this->panel->component_engine()->component( 'switch' )->render(
			array(
				'id'           => $id,
				/* translators: %s: Page Part title. */
				'label'        => $toggle['label'] ?? sprintf( __( 'Enable %s', 'sheyda-panel' ), $a['title'] ),
				'state'        => 'off',
				'custom_attrs' => array( 'data-part-toggle' => true ),
			),
			$enabled,
			array(
				'dom_id'    => $dom_id,
				'html_name' => $name,
				'state'     => array( 'disabled' => false ),
			)
		);
		return $this->template(
			'page-part',
			array(
				'part'    => $a,
				'enabled' => $enabled,
				'visible' => $visible,
				'content' => $content,
				'name'    => $name,
				'switch'  => $switch,
				'dom_id'  => $dom_id,
			)
		);
	}
	/**
	 * Handle Automatic.
	 *
	 * @param mixed $page Page.
	 * @param array $ctx Ctx.
	 */
	private function automatic( $page, array $ctx ): string {
		$defs          = $page->get_component_definitions();
		$engine        = $this->panel->component_engine();
		$ctx['values'] = $engine->effective_values( $defs, $ctx['values'], $ctx );
		$this->context = $ctx;
		$fields        = $engine->render_fields( $defs, $ctx );
		$root          = $fields[''];
		$groups        = array();
		foreach ( $defs as $field ) {
			$html = $fields[ $field['id'] ] ?? '';
			if ( isset( $field['part_id'] ) ) {
				$groups[ $field['part_id'] ][] = $html;
			} else {
				$root .= $html;
			}
		}
		$parts = '';
		foreach ( $page->get_parts() as $part ) {
			$parts .= $this->part(
				$part,
				static function () use ( $groups, $part ) {
					return implode( '', $groups[ $part->get_id() ] ?? array() );
				},
				array(),
				$ctx
			);
		}
		return $this->template( 'automatic-page', compact( 'root', 'parts' ) );
	}
	/**
	 * Handle Transfer scopes.
	 */
	private function transfer_scopes(): array {
		$items = array();
		foreach ( $this->panel->get_sections() as $section ) {
			$pages = array_intersect_key( $this->panel->automatic_pages(), $section->get_pages() );
			if ( ! $pages ) {
				continue;
			}
			$label   = $section->get_args()['label'];
			$items[] = array(
				$label,
				array(
					'scope' => 'section',
					'id'    => $section->get_id(),
				),
			);
			foreach ( $pages as $page ) {
				$owner   = array( 'page_id' => $page->get_id() );
				$prefix  = $label . ' › ' . $page->get_title();
				$items[] = array( $prefix, array( 'scope' => 'page' ) + $owner );
				foreach ( $page->get_parts() as $part ) {
					$items[] = array(
						$prefix . ' › ' . $part->get_args()['title'],
						array(
							'scope' => 'part',
							'id'    => $part->get_id(),
						) + $owner,
					);
				}
				foreach ( \Sheyda\Panel\Condition\DependencyAnalyzer::nodes( $page->get_component_definitions() ) as $node ) {
					$items[] = array(
						$prefix . ' › ' . implode( '.', $node['path'] ),
						array(
							'scope' => 'component',
							'id'    => $node['args']['id'],
						) + $owner,
					);
				}
			}
		}
		return $items;
	}
	/**
	 * Handle Document.
	 */
	public function document(): string {
		$panel             = $this->panel;
		$a                 = $panel->get_args();
		$context           = $panel->storage()->context();
		$context['locale'] = $context['language'];
		Hooks::before_render( $panel, $context );
		$assets = Application::instance()->assets();
		$assets->collect(
			array_merge(
				Libraries::runtime(),
				array(
					Libraries::asset( 'sheyda-panel-screen', 'assets/js/backend/screen.js', 'script', SHEYDA_PANEL_VERSION, array( 'sheyda-panel-components' ) ),
					Libraries::asset( 'sheyda-panel-transfer', 'assets/js/backend/transfer.js', 'script', SHEYDA_PANEL_VERSION, array( 'sheyda-panel-screen' ) ),
					Libraries::asset( 'sheyda-panel-screen-css', 'assets/css/panel-screen.min.css', 'style', SHEYDA_PANEL_VERSION ),
				)
			)
		);
		$pages     = array();
		$snapshot  = null;
		$notices   = $panel->notices();
		$css_error = $panel->css()->diagnostic( $context['language'] );
		if ( $css_error ) {
			$notices[''][] = $css_error;
		}
		foreach ( $panel->get_pages() as $id => $page ) {
			$this->placed            = array();
			$this->placed_parts      = array();
			$this->placement_notices = array();
			$ctx                     = array(
				'page_id' => $page->get_id(),
				'mode'    => $page->get_type(),
				'parts'   => $page->part_settings(),
			) + $context;
			$this->context           = $ctx;
			$rendered                = true;
			try {
				Hooks::page_before_render( $page, $panel, $ctx );
				if ( 'automatic' === $page->get_type() ) {
					$snapshot      = $snapshot ?? $panel->storage()->snapshot( $context['language'] );
					$ctx['values'] = $snapshot['values'][ $id ] ?? array();
					$html          = $this->automatic( $page, $ctx );
				} else {
					$inner = $this->callback( $page->get_args()['render_callback'], array( $panel, $page, $ctx ) );
					$html  = $this->template( 'custom-page', array( 'content' => $inner ) );
				}
			} catch ( \Throwable $exception ) {
				$rendered         = false;
				$html             = '';
				$notices[ $id ][] = $exception instanceof \Sheyda\Panel\Panel\Migration\MigrationException ? $exception->getMessage() : __( 'This Page could not render. Check its configuration and the callback that returns its inner HTML.', 'sheyda-panel' );
			} finally {
				$this->context = array();
			}
			$notices[ $id ] = array_merge( $notices[ $id ] ?? array(), $this->placement_notices );
			$pages[]        = array(
				'id'       => $page->get_id(),
				'section'  => $page->get_section()->get_id(),
				'title'    => $page->get_title(),
				'type'     => $page->get_type(),
				'content'  => $html,
				'rendered' => $rendered,
				'dom_id'   => 'sheyda-page-' . bin2hex( $panel->get_name() ) . '-' . bin2hex( $page->get_id() ),
			);
		}
		$transfer = $this->transfer_page();
		$sidebar  = $this->template( 'sidebar', array( 'sections' => $this->nav( $transfer ) ) );
		return $this->template(
			'panel',
			array(
				'args'               => $a,
				'pages'              => $pages,
				'sidebar'            => $sidebar,
				'notices'            => $notices,
				'nonce'              => wp_create_nonce( 'sheyda-panel-' . $panel->get_name() . '-' . $context['language'] ),
				'locale'             => $context['locale'],
				'ajax_url'           => $panel->storage()->ajax_url(),
				'transfer_scopes'    => $this->transfer_scopes(),
				'transfer_page'      => $transfer,
				'search'             => apply_filters( 'sheyda/panel/' . $panel->get_name() . '/search/entries', array(), $panel, $context ),
			)
		);
	}
}
