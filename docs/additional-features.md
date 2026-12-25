# Migrations, multilingual settings, generated CSS and settings transfers

The examples below use a registered `Sheyda\Panel\Panel\Panel`. The built-in tools operate on its registered Automatic Pages. A Client that owns Custom settings can contribute an explicit transfer extension. [Mixed theme example](../Examples/MixedPanel.php) · [Panel registration](panel-engine.md)

## Settings versions and Update providers

Set the Panel's string `version` to the Client release and its integer `schema_version` to the target settings schema. The latter defaults to 1. The Framework supplies `SHEYDA_PANEL_VERSION`. Each initialized language Option records all three alongside `language` and `language_initialized` under `__sheyda_panel_meta`. Changing the Client release alone leaves the settings untouched.

Register upgrades during Panel setup. `add_migration(int $target, callable $callback): void` registers the step from the previous integer to the target. A duplicate or nonpositive registration throws `RegistrationException`. The callback receives the current in-memory settings and context containing `panel`, `source_schema_version`, `target_schema_version`, `language`, `site_id`, `user_id` and `request_id`. Return an array of Page arrays or a `WP_Error`. Keep transforms deterministic and free of persistence or external side effects. A failed write or a transfer preview can run them again.

```php
$panel->add_migration(
    2,
    static function ( array $settings, array $context ): array {
        if ( array_key_exists( 'old_title', $settings['appearance'] ?? array() ) ) {
            $settings['appearance']['brand_name'] = $settings['appearance']['old_title'];
            unset( $settings['appearance']['old_title'] );
        }
        return $settings;
    }
);
```

For a Client Update system, filter `sheyda/panel/{name}/update/transition` with four arguments `($record, $from, $to, $panel)`. Return the incoming record for transitions owned elsewhere. Supply the exact integer `from` and `to` and either a `callback` or an absolute trusted local `file` that returns a callable. A null record means the transition is unavailable. A reverse migration must explicitly match the stored and target versions in one step. Clients select their own files. The source checkout includes an executable example in `tests/features/migration.php`.

The first ordinary Automatic read checks the schema. When an existing Option needs migration, the store re-reads under the current site's writer lock, runs the entire sequence, and commits once. Save, Reset and confirmed Import can fold migration into their own write. For stored data, a missing transition, invalid callback result or rejected write preserves the prior Option. The Panel screen reports the affected transition. Transfer previews and language fallback can prepare migrated data without writing it.

For a programmatic in-memory transform, `$panel->migrations()->transform(array $values, int $source, array $context, bool $import = false)` returns the resulting array or `WP_Error`. Pass the trusted store context. The normal mode requires every transition. Transfer mode runs available transitions and leaves compatibility decisions about unmapped fields to the importer. A selected transition that fails is fatal in either mode.

## Language and site isolation

`$panel->storage()->languages(): array` returns `default` and `current` content locales. Polylang provides both locales directly. WPML supplies language codes and locale information through its active-language metadata or SitePress. The native WordPress path uses the current site's language. AJAX retains the plugin's editing-language code. Each site uses its own WordPress Options and uploads directory, including during `switch_to_blog()`.

The default locale uses `options_name`. A secondary locale appends `_{locale}`. A missing *whole* secondary Option reads the default tree. Its first accepted Save, Reset or confirmed Import starts with that tree and preserves everything outside the operation. Once initialized, a missing field resolves from its own Component definition. Translations resolve each presentation attribute from the current locale override, the base attribute and the framework default, in that order. IDs, field names, option values and row identities are stable across locales. The admin document gets its direction from WordPress.

## CSS output

A Component registration can supply `selector` (string or array), `css` (property-to-mapping array), and `css_callback`. Each property mapping can set a selector override, `source` (`value` or a dot-separated path in its structured value), `fallback`, `format` (`raw`, `number`, `color`, `url`), a numeric `unit`, `prefix`, `suffix` and a `formatter($item, $args, $context)`. Use `media_query` on the mapping or `responsive` keyed by media query to override individual settings for each breakpoint.

```php
$page->add_component(
    'spinner',
    array(
        'id'       => 'spacing',
        'default'  => 8,
        'selector' => '.brand',
        'css'      => array(
            'padding-inline-start' => array(
                'format'     => 'number',
                'unit'       => 'px',
                'responsive' => array( '(max-width:600px)' => array( 'unit' => '%' ) ),
            ),
        ),
    )
);
add_action( 'wp_enqueue_scripts', array( $panel->css(), 'enqueue' ) );
```

The owner translates its resolved value with `get_css_rules($value, $args, $context)`. The optional instance callback receives `($value, $args, $context, $base_rules)` and returns the entire rule list or a `WP_Error`. Return an empty list to suppress the instance. Each record supplies `selector`, `declarations` and optional `media_query`. The compiler combines declarations per selector and media scope in registration order. Later properties win. Empty values use the declared default or omit the rule. Zero and false participate. A failed callback leaves the last valid file available.

| Public call | Result and side effects |
|---|---|
| `$panel->css()->compile(array $settings, array $context)` | Returns minified CSS or `WP_Error`. Pass the Automatic tree and the store's `context()`, including the content language. Produces no file. |
| `$panel->css()->regenerate()` | Explicitly compiles and publishes the current site's editing language under the writer lock. Returns true or `WP_Error`. |
| `$panel->css()->current(?string $language = null): ?array` | Finds the locale file, then the default file. Returns `path`, `url` and SHA-256 `hash`, or null. |
| `$panel->css()->enqueue(): void` | Enqueues the existing output with its hash as the WordPress version when the Client calls it. |
| `$panel->css()->cleanup()` | Removes this Panel's indexed assets across its locales on the current site. Call when retiring the Panel. Returns true or `WP_Error`. |

The first visit leaves uploads untouched. Qualifying Automatic settings changes publish through Asset Storage. A schema transition also checks previously published rules. Asset Storage uses a temporary file and atomic replacement. A dedicated site-local index tracks hashes and obsolete filenames. The default uploads-relative path is `sheyda-panel/site-{blog_id}/panel-{name}/panel-{name}[-{secondary_locale}].min.css`. `css_path` names a relative subdirectory inside that Panel directory and `css_filename` replaces the filename base. The `sheyda/panel/{name}/css/changed` action receives `($panel, $context)` after the post-commit publication attempt. `$panel->css()->diagnostic($language)` exposes the current publication diagnostic.

## Export, backup, preview and apply

In the Panel sidebar, open **Panel tools → Import, export and backup**. This page appears when the Panel has Automatic Pages or a Client export extension. You can also find it by searching for **backup**.

Select the scopes to export, or use **Back up all Automatic settings** for a full backup. A backup includes the format and version, ISO 8601 timestamp, Panel name/version/schema, Framework version, locale, source site URL, WordPress and PHP versions. The locale also appears in the filename. The optional `component_defaults` section is separate from saved `settings`. Passwords and other detected credentials require explicit `exportable => true` to enter a download.

| Public call on `$panel->transfer()` | Result |
|---|---|
| `export(array $selection = [], bool $defaults = false, bool $backup = false)` | Returns `filename`, `json`, `skipped` and `warnings`, or `WP_Error`. Backup covers the entire Automatic tree eligible for export. |
| `preview(string $json, string $filename, array $options = [])` | Returns source/target metadata, `applied` entries with change indicators, `skipped` paths and reasons, `conversions`, `warnings`, `errors` and a signed `receipt`, or a fatal `WP_Error`. Read-only. |
| `apply(string $json, string $filename, array $options, string $receipt)` | Revalidates the preview with the current settings. Returns the result report or `WP_Error`. A stale receipt requires a new preview. Pass the receipt only after the User confirms. |

A selection is a scope record or a list of records. An empty selection covers the Panel. Use `scope => section` with `id`, `scope => page` with `page_id`, or `scope => part` / `component` with `page_id` and `id`. A Component record can specify its `path` as segments to select one row or use the registered wildcard path. Import options include `selection`, boolean `defaults` to apply exported defaults as saved values, and `target_language` to explicitly choose the current editing locale for a cross-language import.

To change site URLs, enable **Convert URLs**, enter old and new bases, and preview the proposed replacements. Programmatic options are `convert => true`, `from` and `to`. Conversion follows parsed HTTP(S) origins and path boundaries, including nested values. A change to the file, selection or conversion invalidates the previous confirmation. Download the offered backup before confirming if you need a restorable copy.

Inputs are limited to 2 MiB. The authenticated AJAX actions are `sheyda_panel_export`, `sheyda_panel_import_preview` and `sheyda_panel_import_apply`. They verify the Panel capability and the shared language-bound nonce. Programmatic callers own authorization. A newer source Framework produces a compatibility warning. The importer attempts available in-memory migrations and adapters, runs the current Component's sanitization and validation, and skips incompatible fields by path. A fatal preparation failure leaves the Option intact.

### Client hooks

Prefix these names with `sheyda/panel/{name}/`. Register hooks during Client setup so they are available for both preview and apply.

| Hook | Arguments and ownership |
|---|---|
| `import/adapt` (filter) | `($value, $component_args, $context)`. Return an adapted value for the destination Component, or `WP_Error` to skip this path. Context includes `source_metadata`, `page_id` and `component_path`. |
| `transfer/export` (filter) | `($extensions, $selection, $context)`. Add the Client's JSON-compatible data under its own stable ID. `$context['backup']` distinguishes a backup. The Client reads and filters its own data. |
| `transfer/extension/{id}/prepare` (filter) | `($payload, $selection, $context)`. Return a deterministic validated plan or `WP_Error`. Both preview and apply run preparation. |
| `transfer/extension/{id}/apply` (action) | `($plan, $context)`. The Client persists its own plan after Automatic data succeeds. An unavailable extension is skipped. An exception during its independent write is reported as a warning. |

The source checkout exercises these contracts in `tests/features/acceptance.php`, `tests/features/edges.php` and `tests/panel/browser.mjs`. Its `TEST_MATRIX.md` records the commands and runtime coverage.
