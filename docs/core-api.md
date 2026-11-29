# Phase 1 Core API

All class names below are relative to `Sheyda\Panel`. Call these APIs inside WordPress. Arrays are passed by value. Client registration and Component type declarations are trusted PHP configuration. Only the notice presenter checks an administrator capability. Phase 1 accesses no Panel settings.

## Initialize and register

WordPress loads the plugin entry, or a Client includes the framework's `Init.php`. Register plugin and theme Panels on WordPress `init` at the default priority (10). The framework sets up its textdomains at priority 1. Build translated labels inside the callback because `__()` and `esc_html__()` can trigger just-in-time loading. Merely attaching the callback is safe during plugin or theme file inclusion. The first copy with a readable Composer loader initializes Core. An incomplete copy queues a dependency notice for users with `activate_plugins`. A subsequent complete copy clears that notice.

```php
use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

add_action( 'init', static function () {
    $app   = Application::instance();
    $panel = new Panel( array( 'name' => 'acme_theme', 'page_title' => 'Acme Settings' ) );
    $owner = $app->panel_manager()->register( $panel );
    if ( is_wp_error( $owner ) ) {
        return;
    }
    // The manager now returns this exact instance for 'acme_theme'.
} );
```

| Signature | Contract |
|---|---|
| `Core\Application::instance(): self` | Constructs the catalog and manager on first access and returns the same Application throughout this request. |
| `Application->init(): void`, `Init::init(): void` | Attach the administrator notice callback and schedule translations on WP `init` at priority 1, or load them immediately if that stage has begun. Repeated calls preserve the same objects and hooks. |
| `Application->panel_manager(): PanelManager`, `Application->components(): Registry` | Return the request's manager and sealed framework catalog respectively. Both are available during Client registration. |
| `new Panel\Panel( array $args )` | Creates configuration and an independent Component scope. Use the settings in TDD §5.2. Titles default to the name, slug to its WordPress key, parent to the empty string and capability to `manage_options`. Explicit invalid titles, slug or capability, a Panel-wide `mode`, or `page_query_arg` throw `RegistrationException`. The manager validates identity on registration. |
| `Panel->get_name(): string`, `Panel->get_args(): array`, `Panel->components(): Registry` | Read the case-sensitive identity, configuration with defaults, or mutable local catalog. Direct access to an invalid name throws `RegistrationException`. |
| `PanelManager->register( $panel )` | Accept a Panel and return that same object once per unique name. Other inputs return `WP_Error` with `sheyda_panel_invalid_panel`. Invalid names return `sheyda_panel_invalid_name`. Duplicate names return `sheyda_panel_duplicate_name` with error data keyed by `name`, `accepted` and `rejected`. The original owner remains registered. Invalid names and duplicates queue an admin notice. Only successful registration fires the public registration action, after lookup is possible. |
| `PanelManager->get( $panel_name ): ?Panel` | Look up the original Panel by exact name. Unknown names and malformed inputs return `null`. Lookup never creates a Panel. |
| `PanelManager->display_notices(): void` | WordPress invokes this on `admin_notices`. It emits escaped diagnostics for users with `manage_options` and records conflict fingerprints in site-specific user metadata. On an administrator's next visit, resolved fingerprints are removed and new conflicts appear. |
| `Utils\Identity::is_valid( $value ): bool` | Accept only nonempty strings of ASCII letters, digits, underscores or hyphens. Case is preserved. A value of any other type returns false. |

## Component registries

`Core\Registry::base( array $types ): self` validates a map of identifiers to concrete Component class names, then seals it. Application constructs the base catalog once. `Registry->for_panel(): self` returns a new mutable scope containing the effective classes at the moment of the call. Lookups return class names without component construction. The sealed catalog contains the 24 built-in types and their documented aliases. See the [Component Engine API](component-engine.md) for types, rendering, extension and submission.

| Signature | Result in the selected scope |
|---|---|
| `has( $type ): bool`, `resolve( $type ): ?string` | A registered type resolves to its class. Invalid and missing tokens return false or null respectively. |
| `register( $type, $class ): void` | Adds a new name. An inherited or locally registered name is already occupied. |
| `extend( $type, $class ): void` | Replaces the effective class for an existing name with a concrete subclass of that class. |
| `override( $type, $class ): void` | Replaces the effective class for an existing name with any concrete implementation of the interface. |
| `unregister( $type ): void` | Removes the effective mapping from this scope, including an inherited type. The name can subsequently be registered again. |

Mutation methods require a valid string token and, where applicable, an autoloadable, instantiable `Components\ComponentInterface` class name. An invalid input, duplicate registration, missing target, or attempt to mutate the base throws `Core\Exceptions\RegistrationException` and preserves the catalog. Other Panels retain their own mappings.

```php
class AcmeDivider extends \Sheyda\Panel\Components\Divider\DividerComponent {}

$panel->components()->extend( 'divider', AcmeDivider::class );
$class = $panel->components()->resolve( 'divider' ); // AcmeDivider::class.
```

The eleven Component method signatures and their data contracts are in TDD §10.2. `AbstractComponent` leaves type and rendering to the subclass. Its defaults and schema are empty arrays. Its value type is `none`, its sanitizer returns null for that type, and its validator accepts null. Asset, data-attribute and CSS declarations default to empty arrays. A value-bearing subclass must supply its own sanitizer and validator to accept values. The inherited methods return a `WP_Error` for a missing sanitizer or unsupported value.

## Render prepared output

Construct `Panel\Renderer\Renderer( string $root )` with a trusted template directory. An unavailable directory throws `Core\Exceptions\RenderingException`. Call `render( string $template, array $data = array() ): string` with a relative PHP filename. Each path segment accepts letters, digits, hyphens and underscores. The resolved file must be readable and remain under the configured root. The template receives the prepared array as `$data` and must escape dynamic values where it outputs them. A Client can construct a Renderer with its own trusted template directory.

```php
$renderer = new \Sheyda\Panel\Panel\Renderer\Renderer( dirname( SHEYDA_PANEL_FILE ) . '/Templates' );
$html     = $renderer->render( 'Core/admin-notice.php', array( 'message' => 'Rename <Acme>.' ) );
```

The result contains `&lt;Acme&gt;`. The Renderer returns the captured HTML to the caller. Invalid filenames, missing files and unbalanced buffers raise `RenderingException`. Exceptions thrown inside a template propagate after buffer cleanup. Trusted templates must preserve their caller's output buffers. Renderers perform no authorization or settings I/O.

## WordPress dispatch

`Core\Hooks` uses native WordPress priorities and callback ordering. The public registration hook runs when a Panel is accepted. The Panel renderer, Component Engine and submission processor call the four scoped dispatchers at their respective lifecycle stages. Register callbacks before their dispatch, passing the accepted argument count explicitly.

| Dispatcher and return type | WordPress hook, kind and callback arguments | Execution boundary |
|---|---|---|
| `registered( Panel $panel, PanelManager $manager ): void` | `sheyda/panel/register` action, `($panel, $manager)` | Manager has stored the accepted registration and its source. |
| `before_render( Panel $panel, array $render_context ): void` | `sheyda/panel/{name}/before_render` action, `($panel, $render_context)` | Before rendering the complete Panel document. |
| `page_before_render( object $page, Panel $panel, array $render_context ): void` | `sheyda/panel/{name}/page/before_render` action, `($page, $panel, $render_context)` | Immediately before rendering the registered Page. |
| `component_after_render( string $html, array $component_args, Panel $panel, array $render_context ): string` | `sheyda/panel/{name}/component/after_render` filter, `($html, $component_args, $panel, $render_context)` | After Component HTML exists and before it enters Page output. Returns the final filtered string. A non-string result throws `RenderingException`. Callbacks own the escaping of markup they add. |
| `save_after( Panel $panel, array $page_results, array $save_context ): void` | `sheyda/panel/{name}/save/after` action, `($panel, $page_results, $save_context)` | After all processed Pages have a status entry keyed by Page ID. |

An action ignores callback returns. A filter passes each callback's result to the next. For example, `add_filter( 'sheyda/panel/acme_theme/component/after_render', 'acme_wrap_control', 10, 4 )` invokes the Client's four-argument function with the current HTML. Dispatch itself neither saves values nor registers assets.

The [Panel Engine API](panel-engine.md) documents the menu, runtime hierarchy and authenticated Save and Reset that consume these Core contracts.
