<?php
/**
 * Sheyda Panel Component Engine.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Component;

use Sheyda\Panel\Components\ChoiceComponent;
use Sheyda\Panel\Components\Html;
use Sheyda\Panel\Condition\DependencyAnalyzer;
use Sheyda\Panel\Condition\Path;
use Sheyda\Panel\Condition\PhpEvaluator;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Core\Hooks;
use Sheyda\Panel\Core\Registry;
use Sheyda\Panel\Panel\Assets\AssetManager;
use Sheyda\Panel\Panel\Assets\Libraries;
use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Utils\Identity;

/** Shared render and Automatic processing entry points. All values come from the caller. */
final class ComponentEngine {
	/**
	 * Stores the Registry value.
	 *
	 * @var mixed
	 */
	private $registry;
	/**
	 * Stores the Assets value.
	 *
	 * @var mixed
	 */
	private $assets;
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;

	/**
	 * Construct the instance.
	 *
	 * @param Registry     $registry Registry.
	 * @param AssetManager $assets Assets.
	 * @param Panel|null   $panel Panel.
	 */
	public function __construct( Registry $registry, AssetManager $assets, ?Panel $panel = null ) {
		$this->registry = $registry;
		$this->assets   = $assets;
		$this->panel    = $panel;
	}

	/**
	 * Handle Component.
	 *
	 * @param string $type Type.
	 * @throws RegistrationException When the operation fails.
	 */
	public function component( string $type ) {
		$class = $this->registry->resolve( $type );
		if ( null === $class ) {
			throw new RegistrationException( 'Unknown Component type: ' . esc_html( $type ) );
		}
		return new $class();
	}

	/**
	 * Handle Normalize.
	 *
	 * @param string $type Type.
	 * @param array  $args Args.
	 * @param string $locale Locale.
	 * @throws RegistrationException When the operation fails.
	 */
	public function normalize( string $type, array $args, string $locale ): array {
		$component = $this->component( $type );
		$args      = Schema::normalize( $component, $args, $locale );
		if ( $component instanceof \Sheyda\Panel\Components\Tab\TabComponent ) {
			$args['_child_value_type'] = 'none';
			foreach ( $args['tabs'] as $tab ) {
				if ( ! is_array( $tab ) || ! is_array( $tab['fields'] ?? array() ) ) {
					throw new RegistrationException( 'Expected a Tab with child fields.' ); }
				foreach ( $tab['fields'] ?? array() as $field ) {
					if ( ! is_string( $field['type'] ?? null ) ) {
						throw new RegistrationException( 'Missing Tab child type.' ); }
					$child_args = $this->normalize( $field['type'], Definition::arguments( $field ), $locale );
					if ( 'none' !== $this->component( $field['type'] )->get_value_type( $child_args ) ) {
						$args['_child_value_type'] = 'array'; }
				}
			}
		}
		if ( $component instanceof ChoiceComponent ) {
			$args['_choices'] = $component->choices( $args );
			if ( isset( $args['ajax'] ) && ( ! is_string( $args['ajax']['action'] ?? null ) || '' === $args['ajax']['action'] ) ) {
				throw new RegistrationException( 'Select AJAX requires an action.' );
			}
		}
		return $args;
	}

	/**
	 * Handle Name parts.
	 *
	 * @param array $args Args.
	 */
	public static function name_parts( array $args ): array {
		return preg_split( '/\[|\]\[|\]/', $args['name'] ?? $args['id'], -1, PREG_SPLIT_NO_EMPTY );
	}

	/**
	 * Handle Name.
	 *
	 * @param array $parts Parts.
	 */
	private static function name( array $parts ): string {
		$name = array_shift( $parts );
		foreach ( $parts as $part ) {
			$name .= '[' . $part . ']';
		}
		return $name;
	}

	/**
	 * Handle Context.
	 *
	 * @param array $context Context.
	 * @throws RegistrationException When the operation fails.
	 */
	private function context( array $context ): array {
		$context                   += array(
			'mode'    => $this->panel ? 'custom' : 'standalone',
			'locale'  => $context['language'] ?? get_locale(),
			'site_id' => get_current_blog_id(),
		);
		$context['page_value_tree'] = true;
		$context['panel_name']      = $this->panel ? $this->panel->get_name() : '';
		if ( ! in_array( $context['mode'], array( 'standalone', 'automatic', 'custom' ), true ) || ( 'standalone' !== $context['mode'] && ! Identity::is_valid( $context['page_id'] ?? null ) ) ) {
			throw new RegistrationException( 'Panel Component rendering requires its Page ID and rendering mode.' );
		}
		if ( 'standalone' === $context['mode'] && ! isset( $context['instance_id'] ) ) {
			$context['instance_id'] = wp_unique_id( 'instance' );
		}
		return $context;
	}

	/**
	 * Handle Fallback.
	 *
	 * @param array  $a A.
	 * @param string $type Type.
	 */
	public static function fallback( array $a, string $type ) {
		if ( array_key_exists( 'value', $a ) ) {
			return $a['value'];
		}
		if ( array_key_exists( 'default', $a ) ) {
			return $a['default'];
		}
		if ( isset( $a['_choices'] ) ) {
			$selected = array_column(
				array_filter(
					$a['_choices'],
					static function ( $item ) {
						return ! empty( $item['selected'] ) || ! empty( $item['checked'] );
					}
				),
				'value'
			);
			if ( $selected ) {
				return 'array' === $type ? $selected : $selected[0];
			}
		}
		if ( 'boolean' === $type ) {
			return in_array( $a['state'] ?? '', array( 'on', 'always_on' ), true );
		}
		if ( 'array' === $type && ! empty( $a['range'] ) ) {
			return array( $a['min'] ?? 0, $a['max'] ?? 100 );
		}
		if ( 'array' === $type && isset( $a['init_empty'] ) && ! $a['init_empty'] ) {
			return array_fill( 0, max( 1, $a['min'] ), array() );
		}
		return array(
			'array'  => array(),
			'string' => '',
		)[ $type ] ?? null;
	}

	/**
	 * Freeze a normalized registration for repeated rendering with value overrides.
	 *
	 * @param string $locale Locale.
	 */
	public function definitions( string $locale = '' ): Definitions {
		return new Definitions( $this, '' !== $locale ? $locale : get_locale() );
	}

	/**
	 * Handle Define.
	 *
	 * @param string $type Type.
	 * @param array  $args Args.
	 * @param string $locale Locale.
	 */
	public function define( string $type, array $args, string $locale = '' ): Definition {
		// Freeze base presentation. Each render applies the selected content locale once.
		$normalized = $this->normalize( $type, $args, '' );
		unset( $normalized['_choices'], $normalized['_child_value_type'] );
		$locale    = '' !== $locale ? $locale : get_locale();
		$localized = $normalized;
		if ( isset( $normalized['i18n'][ $locale ] ) ) {
			$localized = $this->normalize( $type, $args, $locale );
			unset( $localized['_choices'], $localized['_child_value_type'] );
		}
		// Recompute derived presentation and privacy defaults if a registration is modified.
		foreach ( array( 'label', 'exportable', 'searchable' ) as $key ) {
			if ( ! array_key_exists( $key, $args ) ) {
				unset( $normalized[ $key ] );
			}
		}
		return new Definition( $type, $localized, $normalized );
	}

	/**
	 * Render the Markup.
	 *
	 * @param mixed $type Type.
	 * @param array $args Args.
	 * @param array $context Context.
	 * @throws RegistrationException When the operation fails.
	 */
	public function render( $type, array $args = array(), array $context = array() ): string {
		$ctx = $this->context( $context );
		try {
			if ( $type instanceof Definition ) {
				$registered = $type->base_args();
				foreach ( array( 'id', 'name' ) as $key ) {
					if ( array_key_exists( $key, $args ) && ( $registered[ $key ] ?? null ) !== $args[ $key ] ) {
						throw new RegistrationException( 'A render override must preserve registered Component identity.' );
					}
				}
				$args += $registered;
				$type  = $type->get_type();
			}
			if ( ! is_string( $type ) ) {
				throw new RegistrationException( 'Expected a registered Component type or definition.' );
			}
			$definition         = $args;
			$definition['type'] = $type;
			$nodes              = DependencyAnalyzer::nodes( array( $definition ), $ctx );
			if ( is_wp_error( $nodes ) ) {
				throw new RegistrationException( $nodes->get_error_message() );
			}
			// Individually placed Custom Page fields still participate in a Page-wide JS graph.
			$ctx['graph_nodes'] = array();
			foreach ( $nodes as $key => $node ) {
				$deps = $node['parent'] ? array( $node['parent'] ) : array();
				foreach ( array( $node['args'], $node['guards'] ) as $source ) {
					foreach ( PhpEvaluator::CHANNELS as $channel => $label ) {
						if ( ! isset( $source[ $channel ] ) ) {
							continue;
						}
						$refs = PhpEvaluator::get_dependencies( $source[ $channel ], $node['context'] );
						if ( is_wp_error( $refs ) ) {
							throw new RegistrationException( $key . ': ' . $refs->get_error_message() );
						}
						$deps = array_merge( $deps, $refs );
					}
				}
				$ctx['graph_nodes'][ $key ] = array_values( array_unique( $deps ) );
			}
			return $this->field( $type, $args, $ctx );
		} catch ( RegistrationException $error ) {
			return $this->notice( $error->getMessage(), $ctx );
		}
	}

	/**
	 * Handle Notice.
	 *
	 * @param string $message Message.
	 * @param array  $ctx Ctx.
	 */
	private function notice( string $message, array $ctx ): string {
		return '<div role="alert" class="notice notice-error sheyda-panel-component-notice"><p>' . esc_html( ( $ctx['page_id'] ?? 'Component' ) . ': ' . $message ) . '</p></div>';
	}

	/**
	 * Render a complete definition list with one dependency graph and resolved value tree.
	 *
	 * @param array $definitions Definitions.
	 * @param array $context Context.
	 */
	public function render_many( array $definitions, array $context = array() ): string {
		return implode( '', $this->render_fields( $definitions, $context ) );
	}

	/**
	 * Render the complete Page graph once. The empty key holds configuration notices.
	 *
	 * @param array $definitions Definitions.
	 * @param array $context Context.
	 */
	public function render_fields( array $definitions, array $context = array() ): array {
		$ctx                          = $this->context( $context );
		list( $definitions, $issues ) = ( new Definitions( $this, $ctx['locale'] ) )->prepare( $definitions );
		while ( $definitions ) {
			$graph = PhpEvaluator::analyze_dependencies( $definitions, $ctx );
			if ( ! is_wp_error( $graph ) ) {
				break;
			}
			$data      = $graph->get_error_data();
			$issues[]  = $graph->get_error_message() . ' ' . ( $data['referenced_path'] ?? $data['component_id'] ?? '' );
			$invalid   = $data['component_path'][0] ?? null;
			$remaining = array_filter(
				$definitions,
				static function ( $field ) use ( $invalid ) {
					return $field['id'] !== $invalid;
				}
			);
			if ( count( $remaining ) === count( $definitions ) ) {
				$definitions = array();
				break;
			}
			$definitions = $remaining;
		}
		$html = array( '' => '' );
		foreach ( $issues as $message ) {
			$html[''] .= $this->notice( $message, $ctx );
		}
		if ( $this->uses_value_tree( $ctx ) ) {
			$ctx['values'] = $this->effective_values( $definitions, $ctx['values'] ?? array(), $ctx );
		} elseif ( 'custom' === $ctx['mode'] ) {
			$ctx['values'] = array();
		}
		foreach ( $definitions as $args ) {
			$type                = $args['type'];
			$field_ctx           = array( 'part_id' => $args['part_id'] ?? null ) + $ctx;
			$args                = Definition::arguments( $args );
			$html[ $args['id'] ] = $this->render( $type, $args, $field_ctx );
		}
		return $html;
	}

	/**
	 * Handle Uses value tree.
	 *
	 * @param array $ctx Ctx.
	 */
	private function uses_value_tree( array $ctx ): bool {
		return 'automatic' === $ctx['mode'] || ( 'standalone' === $ctx['mode'] && isset( $ctx['values'] ) );
	}

	/**
	 * Handle Effective values.
	 *
	 * @param array $definitions Definitions.
	 * @param array $previous Previous.
	 * @param array $ctx Ctx.
	 */
	public function effective_values( array $definitions, array $previous, array $ctx ): array {
		foreach ( $definitions as $raw ) {
			$type       = $raw['type'];
			$raw        = Definition::arguments( $raw );
			$a          = $this->normalize( $type, $raw, $ctx['locale'] ?? get_locale() );
			$id         = $a['id'];
			$value_type = $this->component( $type )->get_value_type( $a );
			$exists     = array_key_exists( $id, $previous );
			if ( 'none' === $value_type ) {
				unset( $previous[ $id ] );
				continue;
			}
			$v = $exists ? $previous[ $id ] : self::fallback( $a, $value_type );
			if ( 'repeater' === $type && is_array( $v ) ) {
				$rows = array();
				foreach ( $v as $key => $row ) {
					$key          = ! $exists && is_int( $key ) ? wp_generate_uuid4() : $key;
					$rows[ $key ] = $this->effective_values( $a['fields'], (array) $row, $ctx );
				}
				$v = $rows;
			}
			foreach ( 'tab' === $type ? $a['tabs'] : array() as $tab ) {
				$v = $this->effective_values( $tab['fields'] ?? array(), (array) $v, $ctx );
			}
			$previous[ $id ] = $v;
		}
		return $previous;
	}

	/**
	 * Handle Field.
	 *
	 * @param string $type Type.
	 * @param array  $args Args.
	 * @param array  $ctx Ctx.
	 */
	private function field( string $type, array $args, array $ctx ): string {
		$c                     = $this->component( $type );
		$a                     = $this->normalize( $type, $args, $ctx['locale'] );
		$ctx['component_id']   = $a['id'];
		$ctx['language']       = $ctx['language'] ?? $ctx['locale'];
		$ctx['component_path'] = array_merge( $ctx['parent_path'] ?? array(), array( $a['id'] ) );
		$ctx['depth']          = count( $ctx['component_path'] ) - 1;
		$ctx['order_path']     = array_merge( $ctx['order_path'] ?? array(), self::name_parts( $a ) );
		$ctx['name_path']      = array_merge( $ctx['name_path'] ?? array(), self::name_parts( $a ) );
		$prefix                = 'standalone' === $ctx['mode'] ? array() : array( 'sheyda_panel_submission', 'pages', $ctx['page_id'] );
		$ctx['html_name']      = self::name( array_merge( $prefix, $ctx['name_path'] ) );
		$ctx['order_name']     = self::name( array_merge( $prefix, array( '__sheyda_panel_order' ), $ctx['order_path'], array( 'order' ) ) );
		$ctx['dom_id']         = 'sheyda_' . implode( '_', array_map( 'bin2hex', array_map( 'strval', array_merge( array( $ctx['panel_name'], $ctx['page_id'] ?? '', $ctx['instance_id'] ?? '' ), $ctx['component_path'] ) ) ) );
		$value_type            = $c->get_value_type( $a );
		$value                 = self::fallback( $a, $value_type );
		$has_tree              = $this->uses_value_tree( $ctx );
		$saved                 = $has_tree ? Path::matches( $ctx['values'] ?? array(), $ctx['component_path'] ) : array();
		if ( $saved ) {
			$value = $saved[0];
		} elseif ( 'repeater' === $type && is_array( $value ) && ! array_key_exists( 'value', $a ) ) {
			$rows = array();
			foreach ( $value as $key => $row ) {
				$rows[ is_int( $key ) ? wp_generate_uuid4() : $key ] = $row;
			}
			$value = $rows;
		}
		$inherited = $ctx['inherited_state'] ?? array();
		$state     = array(
			'visible'  => $inherited['visible'] ?? true,
			'readonly' => ! empty( $a['readonly'] ) || ! empty( $inherited['readonly'] ),
			'disabled' => ! empty( $a['disabled'] ) || ! empty( $inherited['disabled'] ),
		);
		if ( $has_tree && empty( $ctx['prototype'] ) ) {
			$node  = array(
				'parent' => '',
				'args'   => $a + array( 'part_id' => $ctx['part_id'] ?? '' ),
				'guards' => $ctx['tab_guard'] ?? array(),
			);
			$state = DependencyAnalyzer::state( $node, $ctx, $ctx['values'] ?? array(), array() );
			if ( is_wp_error( $state ) ) {
				return $this->notice( $state->get_error_message(), $ctx );
			}
		}
		$ctx['state']        = $state;
		$ctx['render_child'] = function ( $child_type, $field, $extra = array() ) use ( $ctx, $state ) {
			return $this->field(
				$child_type,
				$field,
				$extra + array(
					'parent_path'     => $ctx['component_path'],
					'inherited_state' => $state,
				) + $ctx
			);
		};
		$asset_context       = array( 'args' => $a ) + $ctx;
		$records             = is_admin() && 'standalone' !== $ctx['mode'] ? array_merge( Libraries::runtime(), $c->get_assets( $asset_context ) ) : ( 'icon_picker' === $type && ! empty( $a['enqueue_frontend'] ) ? $c->get_frontend_assets( $asset_context ) : array() );
		$ok                  = $this->assets->collect( $records );
		if ( is_wp_error( $ok ) ) {
			return $this->notice( $ok->get_error_message(), $ctx );
		}
		if ( 'repeater' === $c->get_type() && ! empty( $a['title_field'] ) ) {
			// Both renderers interpolate only public, registered children of this row.
			$public = array();
			foreach ( $a['fields'] as $field ) {
				$child = Definition::arguments( $field ) + $this->component( $field['type'] )->get_defaults();
				if ( ! Schema::sensitive( $child ) && ( $child['searchable'] ?? true ) ) {
					$public[ $child['id'] ] = true;
				}
			}
			$a['title_field'] = preg_replace_callback(
				'/\{\{\{\s*([A-Za-z0-9_-]+)\s*\}\}\}/',
				static function ( $placeholder ) use ( $public ) {
					return isset( $public[ $placeholder[1] ] ) ? $placeholder[0] : '';
				},
				$a['title_field']
			);
		}
		$body = $c->render( $a, $value, $ctx );
		if ( $has_tree && 'array' === $value_type && in_array( $type, array( 'multi_text', 'select', 'checkbox', 'button_set', 'file_selector' ), true ) ) {
			$body = '<input type="hidden" name="' . esc_attr( $ctx['html_name'] ) . '" value="">' . $body;
		}
		$config = array_intersect_key( $a, $c->get_schema() + array_flip( array( 'lazy', 'conditions', 'disabled_conditions', 'readonly_conditions', 'disabled', 'readonly' ) ) );
		foreach ( array( 'fields', 'tabs', 'items', 'library', 'options', 'buttons', 'data_args', 'default', 'value', 'custom_attrs', 'editor_settings' ) as $key ) {
			unset( $config[ $key ] );
		}
		$data = array(
			'type'             => $c->get_type(),
			'valueType'        => $value_type,
			'path'             => $ctx['component_path'],
			'page'             => $ctx['page_id'] ?? $ctx['instance_id'],
			'panel'            => $ctx['panel_name'],
			'dom'              => $ctx['dom_id'],
			'name'             => $ctx['html_name'],
			'args'             => $config,
			'repeater'         => $ctx['repeater'] ?? null,
			'parent_repeaters' => $ctx['parent_repeaters'] ?? array(),
			'part'             => $ctx['part_id'] ?? null,
			'searchable'       => ! empty( $a['searchable'] ),
		);
		if ( 'none' !== $value_type && ( null === $value || is_bool( $value ) || ( is_numeric( $value ) && ! is_string( $value ) ) ) ) {
			$data['initialScalar'] = $value;
		}
		if ( empty( $ctx['parent_path'] ) ) {
			$data['graph'] = (object) $ctx['graph_nodes'];
		}
		if ( isset( $a['_choices'] ) ) {
			foreach ( $a['_choices'] as $choice ) {
				$data['choiceTypes'][ (string) $choice['value'] ] = 'string' === $value_type ? (string) $choice['value'] : $choice['value'];
			}
		}
		$wrap     = 'shp_component-wrap sheyda-panel-component ' . implode( ' ', (array) ( $a['wrap_classes'] ?? array() ) );
		$position = $a['tooltip_position'] ?? 'after_title';
		$tooltip  = empty( $a['tooltip'] ) ? '' : '<span tabindex="0" class="sheyda-panel-tooltip-' . ( 'before_title' === $position ? 'start' : 'end' ) . ' ' . esc_attr( $a['tooltip_icon'] ?? '' ) . '" title="' . esc_attr( $a['tooltip'] ) . '" aria-label="' . esc_attr( $a['tooltip'] ) . '">ⓘ</span>';
		$html     = '<div' . Html::attrs(
			array(
				'class'                 => $wrap,
				'data-sheyda-component' => wp_json_encode( $data ),
				'hidden'                => ! $state['visible'],
			) + Html::custom( $c->get_data_attributes( $a, $value, $ctx ) )
		) . '><div class="shp_component-head"><div class="shp_component-title">' . ( 'before_title' === $position ? $tooltip : '' ) . '<label for="' . esc_attr( $ctx['dom_id'] ) . '">' . esc_html( $a['label'] ) . '</label>' . ( 'after_title' === $position ? $tooltip : '' ) . '</div><div class="shp_component-subtitle">' . wp_kses_post( $a['subtitle'] ?? '' ) . '</div></div><div class="shp_component-content">' . $body . '</div><div class="shp_component-description">' . wp_kses_post( $a['description'] ?? '' ) . ( 'description' === $position ? $tooltip : '' ) . '</div><div class="shp_component-error" aria-live="polite" hidden id="' . esc_attr( $ctx['dom_id'] . '-error' ) . '"></div></div>';
		unset( $ctx['render_child'] );
		return $this->panel ? Hooks::component_after_render( $html, $a, $this->panel, $ctx ) : $html;
	}

	/**
	 * Handle Process submission.
	 *
	 * @param array $definitions Definitions.
	 * @param array $submitted Submitted.
	 * @param array $previous Previous.
	 * @param array $context Context.
	 */
	public function process_submission( array $definitions, array $submitted, array $previous, array $context = array() ) {
		if ( 'automatic' !== ( $context['mode'] ?? 'automatic' ) ) {
			return new \WP_Error( 'invalid_processing_mode', 'Component submission processing requires an Automatic Page.' );
		}
		$context['panel_name'] = $this->panel ? $this->panel->get_name() : '';
		$context              += array(
			'mode'    => 'automatic',
			'site_id' => get_current_blog_id(),
			'locale'  => $context['language'] ?? get_locale(),
		);
		return ( new Submission( $this ) )->process( $definitions, $submitted, $previous, $context );
	}
}
