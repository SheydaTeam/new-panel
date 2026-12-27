# Component Engine API

Components use the same PHP classes, definitions, field wrappers and JavaScript lifecycle in both Page types. A Panel engine resolves its Panel registry. The Application engine resolves the sealed base catalog. The full attribute lists, callback contracts and examples are in [TDD §§10–13](../TDD.md#10-component-engine).

## Define and render

```php
use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

$panel = new Panel( array( 'name' => 'brand' ) );
$engine = $panel->component_engine();
$fields = $engine->definitions( 'en_US' );
$enabled = $fields->register( 'switch', array( 'id' => 'enabled', 'default' => false ) );
$title = $fields->register( 'input', array(
    'id' => 'brand_title',
    'name' => 'brand[title]',
    'conditions' => array( 'name' => 'enabled', 'operator' => '===', 'value' => true ),
) );

$html = $engine->render_many( $fields->all(), array(
    'page_id' => 'brand_settings', 'mode' => 'automatic',
    'values' => array( 'enabled' => true, 'brand_title' => 'Example' ),
) );
```

| Method | Inputs, result and lifecycle |
|---|---|
| `Application::instance()->component_engine()`, `$panel->component_engine()` | Return their existing engine. The Panel owns the type scope. Asset collection is shared for the request. |
| `$engine->definitions( string $locale = '' )` | Opens an independent instance-registration scope. Use one scope per Page. `register($type,$args)`, `modify($id,$changes)` and `replace($id,$type,$args)` return immutable definitions. `remove($id)`, `get($id)` and `all()` operate on top-level registrations. Change nested fields by modifying their structural definition. Invalid changes throw `Core\Exceptions\RegistrationException` before publishing the new list. |
| `$engine->define( string $type, array $args, string $locale = '' )` | Returns an immutable definition with `get_type()` and `get_args()`. A type's schema extends the common schema. Each attribute declares a type, a list of allowed values, or an array with `type` and optional `required`. Unknown keys, unsupported values and malformed identities produce registration errors. |
| `$engine->render($typeOrDefinition, array $args = [], array $context = []): string`, `$panel->render_component(...)` | Returns escaped framework markup around the registered Component renderer. The caller supplies mode, Page ID and values. Runtime overrides leave the original definition intact. Configuration errors produce an escaped notice. |
| `$engine->render_many(array $definitions, array $context = []): string` | Checks the Page's complete identity namespace and dependency graph before rendering in declaration order. Pass definitions or flat arrays with `type` and `id`. For Button/Notice subtype attributes in flat records, use `'args' => array('type' => 'warning')` on a Notice, for example. Above-Page diagnostics identify invalid definitions. |
| `$engine->process_submission(array $definitions, array $submitted, array $previous, array $context = [])` | For one Automatic Page, accepts its already authenticated and unslashed payload and previous canonical tree. Returns the complete candidate tree or a `WP_Error`. The caller owns the transaction. A Custom mode request receives `invalid_processing_mode`. |
| `$engine->component(string $type)`, `$engine->normalize(string $type,array $args,string $locale): array` | Resolve the applicable concrete class or prepare its arguments for direct contract use. Invalid registrations throw. Keep resolved provider choices and other internal metadata out of Programmer definitions. |

The context is passed by value. Panel renders require `page_id` and use `mode` of `automatic` or `custom`. The engine supplies Panel name, site, locale, logical path, row context, generated name and DOM identity. For Automatic rendering, a key present in `values` wins, including null, false, zero or the empty string. On first render an explicit `value` precedes the instance `default`. A Custom caller supplies each field's current `value`. Presentation overrides for the supplied locale may change labels, descriptions and option captions. Stable IDs, names and option values retain their original meanings.

```php
$custom = array( 'page_id' => 'manual', 'mode' => 'custom' );
echo $panel->render_component( $enabled, array( 'value' => true ), $custom );
echo $panel->render_component( $title, array( 'value' => 'Client value' ), $custom );

echo Application::instance()->component_engine()->render(
    'input', array( 'id' => 'nickname', 'name' => 'profile[nickname]', 'value' => 'Alex' ),
    array( 'instance_id' => 'profile_top' )
);
```

The standalone caller owns its form and persistence. Public renders use native controls, including an escaped textarea for editor content. Only an explicitly enabled Icon Picker can request a local frontend library. Panel Text Editors are rendered with `wp_editor()`. Dynamic Repeater editor templates hold configuration and initial content. A new row receives its textarea after insertion and its WordPress editor when visible.

## Catalog and extension

| Types | Canonical values |
|---|---|
| `button`, `notice` (alias `info_bar`), `image`, `divider` | None |
| `switch` (alias `toggle`) | Boolean |
| `input` | String, or number for number/numeric/price |
| `select`, `checkbox`, `radio`, `image_select` | Single string or integer from the declared options. Select and Checkbox support arrays in multiple mode |
| `button_set` | String or array |
| `multi_text` | Array of strings |
| `color`, `textarea`, `ace_editor` (alias `code`), `icon_picker`, `text_editor` | String |
| `datetime_picker`, `date_range` | Machine date/time string, or a map with `start` and `end`. The local Persian calendar displays the selected dates |
| `slider`, `spinner` | Number or a two-number slider range. Whole-step Spinners return integers |
| `file_selector` | Attachment ID or array of permitted attachment IDs |
| `repeater`, `tab` | Ordered UUID-keyed row map, or grouped child values for a Tab. A display-only Tab yields none |

Extend a concrete class such as `Components\Input\InputComponent` and call `$panel->components()->extend('input', MyInput::class)`. For independent implementations use `register` for a new type or `override` for an existing type. Remove a Panel type with `unregister`. The base catalog and other Panels retain their own definitions. A value-bearing extension implements its sanitizer and validator as well as its canonical value type and renderer. See the [Core registry contract](core-api.md#component-registries).

A Select provider registered with `Components\Select\Providers::register(string $id, callable $provider)` receives the configured `data_args` and returns option data. Providers implement their own access checks. Configured providers take precedence over static options. An AJAX Select sends its configured action, request data, search term and page to WordPress admin AJAX. The Client registers and authorizes that action. A multiple AJAX Select accepts an array of returned option values.

### Date limits

`datetime_picker` and `date_range` accept inclusive `min_date` and `max_date` limits. Pass a Gregorian string (`2026-01-01` or `2026-01-01T09:00:00`) or a Unix timestamp as a number or numeric string. Timestamps use seconds by default. An absolute value of 100,000,000,000 or more means milliseconds. The picker uses the UTC calendar date and, when `time_picker` is enabled, the UTC time. A date string without a time means midnight. Both range endpoints must satisfy the limits. Saved values remain Gregorian strings.

```php
$page->add_component( 'date_range', array(
    'id'          => 'booking_window',
    'time_picker' => true,
    'min_date'    => 1767225600, // 2026-01-01 00:00:00 UTC.
    'max_date'    => 1798761599, // 2026-12-31 23:59:59 UTC.
) );
```

### Register a custom Component

The [ReadingDensity class](../Examples/ReadingDensity.php) extends `SelectComponent`. It overrides `get_type()` to register `reading_density` and keeps the inherited `TYPE` constant so the Panel renders the standard `shp_select-container`, `select.sheyda-select` and `option.shp_select` markup and loads the Select assets. Select2 initializes lazily by default. Use `select2_options` to configure it or set `select2` to `false` to keep the same markup without Select2.

`choices()` passes the translated density labels to `parent::choices()` for normalization. The schema keeps the field single-select and excludes replacement options, providers and AJAX sources. The sanitizer trims and lowercases a submitted string. The validator accepts only `compact`, `comfortable` and `spacious` in every locale.

Copy `ReadingDensity.php` alongside your Client registration file. Load the class and register its type before adding a field to your Automatic Page, as in the [mixed theme example](../Examples/MixedPanel.php).

```php
use Sheyda\Panel\Examples\ReadingDensity;

require_once __DIR__ . '/ReadingDensity.php';

$panel->components()->register( 'reading_density', ReadingDensity::class );
$identity = $appearance->add_part( array( 'id' => 'identity', 'title' => __( 'Brand identity', 'sheyda-panel' ) ) );
$identity->add_component(
    'reading_density',
    array(
        'id'      => 'density',
        'label'   => __( 'Reading density', 'sheyda-panel' ),
        'default' => 'comfortable',
    )
);
```

With the example theme loaded, open **Brand → Appearance → Brand identity**, choose a density and save. The Automatic Page stores the selected key at `appearance.density` in the Panel settings.

## Processing and Conditions

Automatic processing maps relative HTML names to the registered storage IDs. A custom sanitizer receives `($raw, $args, $context)` and returns a canonical value or `WP_Error`. The default structural and security checks and declared validation rules run before an optional `validation_callback($sanitized, $args, $context)`. That callback must return true or a `WP_Error`. Errors carry Page, logical Component, full row path and reason. Failed controller values never unlock a dependent. Hidden, disabled and read-only settings preserve their previous values or declared defaults.

Repeaters submit a parallel `__sheyda_panel_order` tree under the Page payload. Each Repeater's `order` is a JSON array of its exact keys. Nested order maps descend through `rows[uuid]`. The engine uses this metadata to represent order and intentional deletion, including an empty list. Only field values enter the resulting settings tree. Page Part membership is passed as `part_id` on a definition, with trusted `parts` configuration in the context. The Part's condition and Toggle have independent effects. Navigation uses its own bindings.

The public `Sheyda\Panel\Condition\PhpEvaluator` exposes six pure static methods. `validate_definition($condition)` returns true or an error. `get_dependencies($condition,$context=[])` returns referenced paths. `analyze_dependencies($definitions,$context=[])` returns order, dependencies and cycles, or a structured error. `evaluate($condition,$values,$context=[])` returns a Boolean or an error. `get_component_state($args,$values,$context=[])` returns visible, disabled, readonly, editable and protected flags. `get_components_states($definitions,$values,$context=[])` returns states keyed by full path. A manual Custom Page caller supplies canonical values and, when evaluating one row, its `repeater.path` and `repeater.uuid`. The complete rules and examples are in [TDD §11](../TDD.md#11-conditions-and-availability).

Repeater row headings interpolate scalar values from registered, searchable child fields. Passwords and other protected children are excluded, including those declared through a type’s defaults. Clearing the last public title value restores the translated row label.

## Browser and asset lifecycle

The JavaScript runtime registers emitted wrappers on Page load. Display-only Components register their paths for dependency analysis and contribute no value to Condition evaluation. `SheydaPanelComponents.refresh()` updates conditions and active libraries after synchronous DOM changes. A jQuery `sheyda:activate` event also schedules a refresh. `instance(wrapper)` retrieves an initialized library. jQuery DOM data uses the key `sheydaPanelInstance`. Use `destroy(container)` before externally removing a group of wrappers. Row addition, duplication, movement and removal call the lifecycle automatically.

For arbitrary Custom HTML, `registerControl(element,{panel,page,path,read})` binds a logical path to a function returning the control's canonical value. `registerPart(element,{condition,enabled})` accepts an optional condition and an enabled-state reader. `registerNavigation(element,{panel,type,id,definition,targets})` controls navigation/content visibility. Use `@page.{page_id}.{path}` for navigation. `showError(panel,page,path,message)` presents text at a field's own live error container.

Component `get_assets($context)` returns records containing `handle`, `source`, `type` (script/style), `version` and `dependencies`. Use plugin-relative local paths, local content URLs, or a null source for a registered local/core handle. The shared manager collects records at render time, resolves physical aliases and dependencies, and queues the newest compatible record before footer output. Conflicts return `WP_Error` and appear in `diagnostics()`. See the [bundled library manifest](../assets/libs/COMPONENT-LIBRARIES.md).

### Migrating from PublicScripts

The legacy `Sheyda\Panel\PublicScripts` class has been removed. Update any plugin or theme that called its methods.

- **`select2()`** — Remove the call for a Panel Select. Rendering a Select with `select2` enabled collects its local script and stylesheet automatically. A standalone form that needs Select2 supplies its own assets and initialization.
- **`icons()`** — Enqueue the WordPress `dashicons` style on the admin screen that uses it.
- **`sheyda()`** — If your UI uses the overlay, enqueue `assets/css/sheyda.min.css` with your own style handle. If a script reads `window.sheyda.ajaxUrl`, pass `admin_url( 'admin-ajax.php' )` to that script through your own configuration.

The [Panel Engine API](panel-engine.md) describes Page ownership, full-document rendering, storage and the shared request. The [theme example](../Examples/MixedPanel.php) places a framework Component inside a Client-owned Page.
