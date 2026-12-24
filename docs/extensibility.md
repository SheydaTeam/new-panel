# Independent Forms and integrations

## Standalone field

Call the shared base renderer from the host's render callback, after WordPress `init`. Rendering a Component can translate its labels or validation messages. Supply a path-safe instance ID when the same logical field appears in several places in one document. The host owns the form tag, nonce, authorization, value retrieval and persistence.

```php
$app = \Sheyda\Panel\Core\Application::instance();
echo $app->component_engine()->render(
    'input',
    array( 'id' => 'byline', 'name' => 'credit[byline]', 'label' => 'Contributor', 'value' => $byline ),
    array( 'instance_id' => 'post-credit' )
);
```

## A Form of related controls

```php
$form = $app->form( 'newsletter' );
$form->fields()->register( 'input', array(
    'id' => 'address', 'name' => 'signup[email]', 'label' => 'Email', 'input_type' => 'email',
) );
echo $form->render( array( 'address' => 'reader@example.org' ) );

// In the authenticated handler, recreate the same definitions.
$result = $form->process( array( 'signup' => array( 'email' => 'new@example.org' ) ) );
// Success returns array( 'address' => 'new@example.org' ) for the host to persist.
```

| Public method | Contract |
|---|---|
| `Application->form(string $instance_id): FormEngine` | Returns a new independent field list and mutable Registry for this ID. Each call starts from the sealed base catalog. A malformed ID throws RegistrationException. Choose a distinct ID for each rendered occurrence. |
| `new FormEngine(string $instance_id, Registry $base, AssetManager $assets)` | Builds an independent snapshot of the supplied type registrations and shares the supplied Asset Manager. The normal entry is Application's factory. |
| `Registry->scope(): self`, `Registry->all(): array` | A fresh mutable copy, or a snapshot mapping effective type names to class names. Neither method instantiates fields or changes its source registry. |
| `FormEngine->components(): Registry` | Returns the same mutable local registry. Register, extend or override a class before registering fields that use it. Removal applies within that Form. |
| `FormEngine->fields(): Definitions` | Returns the same ordered definition scope. Use register, get, all, modify, replace or remove. Invalid configuration and colliding IDs throw RegistrationException. |
| `FormEngine->render(array $values = array()): string` | Returns inner field HTML. Supply logical IDs and UUID-keyed rows, independent of HTML names. Supplied values (including false, zero, null and empty strings) precede field values, instance defaults and type fallbacks. Repeated renders collect eligible assets in the same manager. |
| `FormEngine->process(array $submitted, array $previous = array())` | Accepts only this Form's unslashed named control tree and optional logical previous values. Returns the resulting logical array or WP_Error with reasons and paths. Conditions use accepted controlling values. Protected controls retain previous values. Inputs are passed by value. No request dispatch or persistence takes place. |

Load the host's previous data before calling either method. Use a stable HTML name prefix to extract this Form's controls from a larger native form. Forward the corresponding Repeater order metadata when present. Register any sanitize/validate callbacks as trusted application code. The engine evaluates Conditions and reuses the built-in schema, renderer, sanitizers and validators. Standalone controls follow the public asset policy in TDD §18. The host supplies any frontend interaction it needs beyond native controls and the explicitly enabled local Icon Picker library.

## Debug inspection

Call `\Sheyda\Panel\Debug\Inspector::page(Panel $panel, string $page_id, ?array $values = null)` after registration. The caller needs the Panel's menu capability and the site must have `SHEYDA_DEV` enabled. An unavailable inspector or unknown Page returns WP_Error. Inspection reports the registered owner, section, Page type, effective Component classes, registered argument names and schema types, dependency graph, registration issue count, request asset records and diagnostic codes. It reads the current CSS publication diagnostic. Supply a logical value tree for an Automatic Page to inspect computed state and the properties of merged CSS rules. This runs the Client's trusted CSS callbacks in memory. The inspector publishes no files and includes no field values. Custom Pages expose registration metadata only. The report is returned directly to the calling developer. Its graph exposes order and dependencies, or the error code and available cycle paths. At the CSS boundary, `CSSCompiler->inspect_page(string $page_id, array $values, array $ctx)` takes one Automatic Page, its logical values and a trusted storage context with a language. It returns merged rule metadata or WP_Error. `CSSRules->describe(): array` returns the same declaration-property lists and responsive flags for already collected rules.

```php
$report = \Sheyda\Panel\Debug\Inspector::page( $panel, 'appearance', array( 'accent' => '#334455' ) );
if ( ! is_wp_error( $report ) ) {
    $properties = $report['rules']; // e.g. a nonresponsive rule with the property "color".
}
```

## Client examples

- Include the [mixed theme](../Examples/MixedPanel.php) from functions.php. Its Brand Input extension applies within this Panel. The Links Page nests two Repeaters and resolves each target against its sibling switch after row creation or movement.
- Include the [plugin settings example](../Examples/PluginPanel.php) at plugin load. Its delivery handler validates raw controls, explicitly evaluates its recipient Condition, preserves inactive fields and can restore the plugin's defaults through the shared Save. The Help Page uses an ordinary textarea and its own save callback.
- Include the [post credit Meta Box](../Examples/PostCredit.php) from a Client plugin. It renders inside the existing post form and saves validated input to one post's metadata. The Client verifies the post-bound nonce and capability and handles autosaves and revisions.

## Future integration points

| Consumer | Available boundary | Future contract |
|---|---|---|
| Profile, taxonomy and other metadata editors | Create a Form for the current object, supply its values, authenticate the native save event and pass the declared controls to process(). | Each host selects its own capabilities, nonce and metadata keys. |
| Widgets, blocks and public forms | Use the standalone renderer or Form definitions. Supply host-owned data and any required frontend behavior. | No block schema, widget transport or public submit endpoint is specified. |
| Dynamic Tags | A Client may resolve its own data before passing an explicit value to render(). | Tag grammar, discovery, execution policy and cache rules require a separate specification. |
| Additional Component types | Implement ComponentInterface or extend a shipped class and register it in the consuming Form or Panel. | TDD §13.24 lists possible types. They have no built-in registrations. |
| WP-CLI | A Client command can load WordPress and use the same public, in-process APIs with explicit authorization and site context. | No framework command name, arguments or output contract are specified. |

Open the [offline reference and builders](index.html). Rebuild it from this checkout with Python-Markdown 3.5.2, PHP with the installed project autoloader, and `python3 docs/build/generate.py`. Use `--check` to detect stale output. The build reads the Component classes, exact PHP declarations and PHPDoc, public guides and executable examples.
