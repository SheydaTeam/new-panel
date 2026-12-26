# Panel Engine API

For a source checkout, install PHP dependencies from `Libs/composer.lock`, then install and build the locked browser libraries before opening the admin screen. [Library build instructions](../assets/libs/COMPONENT-LIBRARIES.md)

Themes and plugins register Panels on WordPress `init`, normally at priority 10. Evaluate translated titles and labels inside that callback. Register the same definitions on normal and AJAX requests so the server can resolve every Page from the same Panel. The runnable theme example registers two Sections, renders a Custom Page Part next to a framework Component, and saves the Client data in a separate Option. [MixedPanel.php](../Examples/MixedPanel.php)

## Registration and lookup

| Call | Result and behavior |
|---|---|
| `new Panel( array $args )` | Creates a request-local Panel with its own Component registry. Supply a stable `name`; `options_name` is required when registering an Automatic Page. Invalid settings raise `RegistrationException`. The manager's `register( $panel )` returns the Panel or a diagnostic `WP_Error` for a conflicting name or menu slug. |
| `$panel->add_section( array $args )` | Registers a Section with a Panel-unique `id` and visible `label`. Optional settings include icon, CSS classes and a navigation Condition. |
| `$section->add_page( array $args )` | Registers a Page under this Section. Supply a Panel-unique `id`, `title` and `type` of `automatic` or `custom`. Optional `label` defaults to the title. A Custom Page requires a callable `render_callback`. Its `save_callback` is optional. |
| `$page->add_part( array $args )` | Registers a Page Part with a Page-unique `id`, `icon`, `title`, `subtitle` and `toggle`. Supply `true` or Toggle settings containing a label/icon. The subtitle may be empty. `default_enabled` defaults to true. |
| `$page->add_component( string $type, array $args )` and `$part->add_component( string $type, array $args )` | Return a Component definition on success. IDs share a Page scope, including structural children. Duplicate or invalid definitions produce diagnostics. A Part groups Components without adding a storage path segment. |
| `$panel->get_section( $id )`, `$panel->get_page( $id )`, `$section->get_page( $id )`, `$page->get_part( $id )`, `$page->get_component_definition( $id )` | Return the registered object in its owning scope or null. Nested Components are addressable by ID. |
| `get_sections()`, `get_pages()`, `get_parts()` | Return ordered maps on the owning Panel, Section or Page. `$page->get_component_definitions()` returns definition records with nested fields and Part membership. `get_args()` returns a copy of a registration's configuration. |

A failed Section, Page, Part or Component registration returns `WP_Error`. Correct the definition before chaining another call. A missing or ambiguous identity is reported in the document. Each Page has its own Component ID space. A Page with malformed Client output displays a diagnostic and its disabled presence marker prevents a browser save of a layout that could not render.

An Automatic Page renders its Parts in registration order. Use `$part->add_component()` or pass a `components` list to `add_part()` or to each entry of `add_page()`'s `parts` list. Each entry uses `type` alongside the usual Component arguments. The same Page-wide ID checks apply across Parts. On a Custom Page, place each Part in the render callback.

```php
$appearance->add_part(
	array(
		'id'         => 'colors',
		'icon'       => 'dashicons dashicons-art',
		'title'      => __( 'Colors', 'sheyda-panel' ),
		'subtitle'   => '',
		'toggle'     => true,
		'components' => array(
			array( 'type' => 'color', 'id' => 'accent', 'label' => __( 'Accent', 'sheyda-panel' ) ),
		),
	)
);
```

Moving `accent` into `colors` keeps its value at `appearance.accent`. Only the Toggle state uses `appearance._page_parts.colors`. See [MixedPanel.php](../Examples/MixedPanel.php) for multiple independent Parts on one Page.

## Render a mixed Panel

`$panel->render(): void` checks the configured WordPress capability and emits the complete document. The menu defaults to `manage_options`. Configure `menu_parent` for a submenu and `admin_bar` for an optional admin-bar link. The shared header shows the optional `logo` image before `page_title`, the Search input and the informational `version`. All Page containers and controls live in the same form. Navigation Conditions switch the visible Page. A hidden active Page yields to the configured visible default, then to the first visible Page, then to the empty state.

A Custom `render_callback( $panel, $page, $context ): string` loads Client-owned values. It returns its complete inner HTML, with escaped text and attributes. A PHP template can use output buffering. Submit controls, the named Panel nonce and the outer form belong to the Panel template. The shared renderer collects assets for Components actually rendered on this screen.

- `$panel->render_component( $type_or_definition, array $args = array(), array $context = array() ): string` places a Component at the call site. In a Custom callback, pass its current `value`. Runtime overrides leave the definition intact.
- `$panel->render_page_part( $part_or_id, callable $content_callback, array $args = array(), array $context = array() ): string` verifies Page ownership. The inner callback receives the Panel, Page, Part and scoped context and returns HTML. On a Custom Page pass the current Toggle in `$args['value']`. On an Automatic Page the renderer resolves it from the settings tree. The helper generates the Toggle name. Child Components inherit the current Part context. An invalid owner, explicit Toggle name, or invalid Custom value raises `RenderingException`.
- `$panel->render_sidebar( array $args = array() ): string` returns the shared navigation. `sidebar => false` or `array( 'enabled' => false )` hides the bundled sidebar. For a Panel UI string override, set `i18n[locale][key]` on the Panel, for example `i18n['fa_IR']['saveSettings']`. Template keys include `saveSettings`, `searchSettings`, `resetScope`, `noPages`, `partial`, `success` and the four Page status strings.

### Template overrides

The filter `sheyda/panel/{name}/template_root` receives `( $root, $name, $panel )` before each template include. Return a trusted local directory containing the requested filename. Keep required form, navigation, accessibility and Component data attributes when customizing markup. Prepared values arrive as `$data`.

| Template name | Prepared input |
|---|---|
| `panel` | Panel args, ordered Page containers with HTML and render status, Section sidebar, notices, nonce, AJAX URL, locale and Search metadata |
| `sidebar` | Ordered Section records with Page links, navigation Conditions and document IDs |
| `automatic-page` | Rendered Page-root region and Page Part regions |
| `custom-page` | Inner HTML returned by the Programmer |
| `page-part` | Part presentation settings, current Toggle, visibility, generated name and inner content |

```php
add_filter( 'sheyda/panel/theme_brand/template_root', static function ( $root, $name, $panel ) {
    return 'automatic-page' === $name ? get_stylesheet_directory() . '/panel-templates' : $root;
}, 10, 3 );
```

## Save and Reset

The form posts to `admin-ajax.php` using `action=sheyda_panel_save`. The controller verifies the request method, Panel identity, configured capability, and a nonce bound to the Panel and current settings language. The last field, `sheyda_panel_complete=1`, detects truncated forms. Each successfully rendered Page contributes `sheyda_panel_submission[pages][page_id][__page_present]=1`. Missing Pages are skipped. A malformed marker or unknown Page ID rejects the request before any write or callback.

`$panel->submission_processor()->submit( array $submitted_pages, array $context = array() )` is the single coordination entry point for an already authenticated request. The HTTP controller sets `wp_slashed => true`. A trusted PHP caller supplying already-unslashed Automatic data can omit it. User, site, Panel, request ID and language come from the server. One call processes the complete Page map.

Accepted Automatic Pages merge into one site-local, language-specific Option write. The Component Engine checks Conditions in dependency order against accepted values and preserves protected values. A failed or absent Page retains its prior data. A Custom callback receives only `( $panel, $page, $save_context )`. It reads its own fields from the original `$_POST` and owns unslashing, validation, preservation and persistence. Return exactly `true` or a `WP_Error` with a user-facing message. Keep secrets and diagnostic information out of callback messages. Optional error metadata includes `component_id`, `component_path` or dot-separated `field_path`, `condition_channel` and `reason`.

A valid result contains `success`, `partial` and a Page-ID-keyed `pages` map. Each entry contains the trusted `type`, `status`, `success` and `errors`. Statuses are `saved`, `unchanged`, `failed` and `skipped`. A request-level error returns `WP_Error`. The AJAX endpoint wraps the report in the WordPress success/error envelope. On partial success, the browser renders both the overall result and the Page details from `data.pages`.

The Reset control posts `action=sheyda_panel_reset`, the same Panel identity and nonce, and a `sheyda_panel_reset` target. Panel uses `scope=panel`. Section adds its `id`. Page uses `page_id`. Part and Component use `page_id` and `id`. A nested Component can include a `path` array with exact stored row keys. An authenticated PHP integration can use `(new Reset($panel))->run($target)` from `Sheyda\Panel\Panel\Storage`, returning true or `WP_Error`. This storage operation uses only registered Automatic definitions. It restores Part Toggles, regenerates default Repeater UUIDs recursively and preserves other scopes. A Repeater with no defaults resets to an empty array even below its editing minimum.

The default locale uses the configured Option name. An alternate locale uses a suffix. Only an absent entire Option falls back to the default-language tree. A scoped first save or Reset copies inherited settings, applies accepted changes and initializes that locale. Framework writes serialize against concurrent requests for the same site and Panel Option.

## Search and hooks

Search indexes presentation metadata and eligible live controls on this screen. It keeps hidden matches identifiable, expands eligible destinations and supports arrow keys and Escape. Password values and arbitrary Client controls are excluded from live-value indexing. Set `searchable => false` for a sensitive Client Component. A Client can provide public labels for arbitrary HTML controls by returning a list of entries targeting existing document IDs.

```php
add_filter( 'sheyda/panel/theme_brand/search/entries', static function ( $entries, $panel, $context ) {
    $entries[] = array( 'target_id' => 'brand-support-note', 'label' => __( 'Support note', 'my-theme' ) );
    return $entries;
}, 10, 3 );
```

The example provider assumes the Custom callback emitted an element with `id="brand-support-note"`. The browser uses its Page and ancestor visibility when activating a result.

| Panel-scoped hook suffix | Type, arguments and timing |
|---|---|
| `before_render`, `page/before_render`, `component/after_render` | Actions and HTML filter defined in the [Core contract](core-api.md). |
| `search/entries` | Filter `( $entries, $panel, $context )` while preparing the document. Return a list of safe labels and target IDs. |
| `save/before` | Action `( $panel, $context )` after envelope validation. |
| `page/{id}/save/before` | Action `( $page, $panel, $context )` before Automatic processing or a registered Custom callback. |
| `page/{id}/save/after`, `page/{id}/save/failed` | Action `( $page, $result, $context )` when the Page outcome is known. An intentionally skipped Page receives the successful-outcome action with its skipped status. |
| `save/after` | Action `( $panel, $page_results, $context )` after all results are known. |
| `reset/before`, `reset/after` | Actions `( $panel, $target, $context )` before applying an Automatic Reset and after successful persistence. |
| `css/changed` | Action `( $panel, $context )` after a successful write changes a CSS-bound Automatic input. The compiler attempts publication under the writer lock before this notification. See the [generated CSS API](additional-features.md#css-output). |

For exact executed commands and environments, see `TEST_MATRIX.md` in the source checkout.
