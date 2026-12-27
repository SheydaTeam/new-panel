# Sheyda Panel & Framework — Technical Specification

## 1. Project Brief

This project is a general-purpose, object-oriented framework for WordPress plugins and themes. It provides reusable components, rendering, conditions, assets, settings pages, forms, and related infrastructure.

The project was inspired by ideas and interaction patterns found in Redux, Codestar, and Elementor. **It is not intended to be limited to, or defined as, a replacement for Redux or Codestar.** Those projects are references only. The framework should have its own architecture, APIs, lifecycle, and extensibility model.

The UI of the components is already prepared in HTML, CSS, and JavaScript. The PHP implementation that manages, configures, renders, and processes these components must be developed. The component HTML drafts are inside `Drafts/Components`.

Before writing helper functions, inspect the existing Whitebox library and `Utils.php`. Reuse suitable existing helpers. If a new helper is needed, add it to `Utils.php` or create an appropriate utility file inside `Utils/`.

The project will be published on [WordPress.org](https://wordpress.org/) as a plugin.

### 1.1. Platform and compatibility requirements

- Minimum supported PHP version: **PHP 7.4**.
- Supported PHP versions: **PHP 7.4 through PHP 8.5**, inclusive.
- The implementation must not use syntax or APIs that require PHP 8.0 or later when an equivalent PHP 7.4-compatible implementation is available. In particular, do not use union types, `mixed` type declarations, constructor property promotion, named arguments, attributes, `match`, or the null-safe operator.
- Use PHP 7.4-compatible type declarations and PHPDoc where a value may have multiple types.
- The framework must be fully OOP.
- All project namespaces must begin with `Sheyda\Panel`.
- Use project-specific prefixes for global functions, constants, script/style handles, option metadata keys, CSS classes, and other globally named WordPress resources. Use `sheyda_panel_` for global PHP functions and a consistent `sheyda-panel-` prefix for CSS classes and asset handles.
- The framework must support WordPress RTL and LTR administration interfaces.
- The framework must support WPML and Polylang.
- The code must follow WordPress Coding Standards and WordPress.org plugin requirements.
- Third-party JavaScript and CSS dependencies required by framework components must be distributed locally with the framework. Do not load component libraries, scripts, styles, fonts, or other dependencies from external URLs or CDNs. WordPress core-provided assets may be enqueued through their registered WordPress handles.

### 1.2. General implementation principles

1. Keep responsibilities separated. A class should have one clear primary responsibility and should not become a general-purpose class that handles unrelated tasks.
2. Keep the reusable Component Engine independent from the Panel UI and from WordPress Options storage.
3. Automatic and Custom Page types must reuse the same Component definitions, Component rendering, sidebar structure, conditions, asset management, and Component behavior. Their differences must be limited to how each Page content is authored and how its values are supplied or persisted.
4. Do not duplicate a component implementation for Automatic and Custom modes.
5. Validate all data received from the browser on the server. For Automatic Pages, the Framework owns server-side Component sanitization and validation. For Custom Pages, the Programmer owns all input processing, sanitization, validation, and persistence. JavaScript Visibility, Disabled, and Read-only states are never security controls; a Custom Page Programmer who needs server-side enforcement may explicitly call the optional PHP Condition Evaluator.
6. Do not assume that a component's HTML `name` is its unique framework identity or storage key.
7. Prefer explicit, documented APIs over implicit behavior.

---

## 2. Definitions

- **Framework**: The complete Sheyda Panel codebase and reusable infrastructure.
- **Core**: Framework-wide facilities that are not specific to one Panel, such as application initialization, registries, hooks, and shared utilities.
- **Client**: The WordPress plugin or theme that uses the framework.
- **Panel**: The settings area registered by a Client. A Panel owns Sections and the shared sidebar/navigation and rendering infrastructure.
- **Programmer**: The developer who uses the framework to create a Panel, Page, Form, or other interface for a Client.
- **User**: The WordPress administrator or website user who interacts with an interface created by the Programmer.
- **Section**: A first-level navigation group inside a Panel. A Section contains one or more Pages. It organizes navigation and does not add a level to the settings data structure.
- **Page**: A selectable content view inside a Section. Each Page independently declares its type as `automatic` or `custom`. A Panel may contain both types at the same time.
- **Page Part**: An optional content group inside a Page. Automatic Pages use Page Parts as their primary visual groups. Every registered Page Part has a header containing an icon, title, subtitle, and a Toggle that enables/disables all Components in that Part. A Custom Page may place a registered Page Part at any position in its own HTML layout.
- **Component**: A reusable UI control, structural element, display element, or action element, such as Input, Select, Repeater, Tab, Notice, Button, or Divider. A Component may be rendered in a Page Part, directly in a Page, in Custom HTML, in a Form, or independently outside a Panel.
- **Component Engine**: The shared system responsible for Component registration, schema/argument resolution, rendering, asset coordination, and Component JavaScript initialization. It also performs server-side value processing (Conditions, preservation, sanitization, and validation) for Automatic Pages only. In Custom Pages it renders Components using Programmer-supplied arguments/values and initializes their client-side Conditions, but it does not read, resolve, process, validate, sanitize, preserve, or persist their values.
- **Component Registry**: The registry that stores available Component types. The framework has a global registry for base Components, and each Panel can have its own registry scope.
- **Automatic Page**: A Page whose main layout and Component placement are generated by the framework from registered Page Parts and Components. Its Component values are processed by the shared Panel Submission Processor and saved automatically by the framework in the Panel's language-specific WordPress Option.
- **Custom Page**: A Page whose complete inner HTML, data loading, Component values, input handling, sanitization, validation, business rules, and persistence are owned by the Programmer. The framework provides reusable Component rendering, local assets, and automatic JavaScript execution of Component Conditions, but it does not resolve, process, validate, sanitize, preserve, or store Custom Page values. A Custom Page may optionally declare a `save_callback` that the shared Panel submission dispatcher invokes after request authentication; that callback reads raw request data (normally `$_POST`) and performs all Client-specific work. The PHP Condition Evaluator is an optional utility that the Programmer may call manually from Custom Page code; it is never invoked automatically for Custom Page data.
- **Panel Form**: The single framework-generated HTML form that wraps the complete Panel content, including every Automatic and Custom Page. It provides one nonce, one Panel submission action, one shared Save control, and all registered Page Component controls. Page callbacks must not create nested or independent forms.
- **Panel Submission Processor**: The Panel-level coordinator for the single shared Panel Form. It processes and persists Automatic Page data through the Component Engine and Automatic Option Storage. For Custom Pages it only dispatches the registered `save_callback` after request authentication and records the callback result; it does not parse, normalize, process, validate, sanitize, preserve, or persist Custom Page values. It returns a per-Page result report.
- **Storage**: In this specification, Storage refers only to the Automatic Page WordPress Option persistence implementation. It is not a generic pluggable storage abstraction.
- **Schema**: A formal description of a Component's arguments, value type, defaults, validation rules, and other supported attributes.
- **Asset**: A local JavaScript, CSS, font, or other file required by a Component or the framework.
- **Migration**: A controlled transformation of settings when the Panel's stored data schema changes between releases.

Throughout this specification, the terms **Automatic Mode** and **Custom Mode** refer to an individual Page type. A Panel itself has no single mode and may contain both Page types. The visual/navigation hierarchy is strictly:

```text
Client
└── Panel
    └── Section
        └── Page (Automatic or Custom)
            └── Page Part (optional; zero or more)
                └── Components (optional; zero or more)
```

A Component is not required to belong to a Page Part. Components may also be registered directly on a Page or rendered at any location in a Custom Page's HTML. Nested Components remain children of their structural parent Component (for example, fields inside Repeater or Tab).

Each Client can create one or more Panel instances, but each registered Panel must have a unique programmatic name. Duplicate Panel names must be detected and reported as described in the Panel Manager section.

## 3. Architecture and Separation of Concerns

### 3.1. Separation of Concerns — mandatory design rule

The framework must be designed using Separation of Concerns. This means that each subsystem owns a clearly defined responsibility and communicates with other subsystems through explicit public methods, interfaces, events, or data structures.

Do not place all Panel, Component, storage, rendering, condition, AJAX, and asset logic in one large class. Do not let a Component directly read or update the Panel's WordPress Option. Do not let a Renderer decide whether a user is authorized to save settings. Do not let an Asset Manager render HTML. Do not let the Panel class implement the internal logic of every Component.

The responsibilities must be separated as follows:

| Subsystem | Owns | Must not own |
|---|---|---|
| Core Application | Framework initialization, global registration, and startup sequence | Component-specific rendering or settings persistence |
| Panel Manager | Panel registration, unique-name checks, Panel lookup, and Panel lifecycle coordination | The internal rendering or validation implementation of every Component |
| Panel | Panel configuration, Sections, Pages, mixed Page types, shared navigation, and Panel-level coordination | Low-level HTML generation for every Component or generic library initialization |
| Section / Page / Page Part | Their own configuration, hierarchy, identifiers, conditions, navigation metadata, and Page Part state contract | WordPress Option reads/writes or low-level AJAX handling |
| Component Registry | Mapping Component type names to Component classes, including global and Panel-local scopes | Rendering values or saving settings |
| Component Engine | Component schema/argument resolution, Component rendering, HTML field-name generation in Panel context, JavaScript Condition initialization, and Automatic Page submission processing | Resolving Custom Page values, processing Custom Page submissions, or owning the Panel's Option name |
| Component class | Its own schema, defaults, value-to-HTML conversion, markup, sanitization rules, validation rules, and asset declarations | Reading/writing the Panel Option directly |
| Renderer | Rendering prepared Pages, navigation, Components, templates, and HTML output | Persisting settings or deciding authorization |
| Automatic Option Storage | Reading and writing all Automatic Page values in the configured WordPress Option, grouped by Page ID | Rendering UI or handling Custom Page persistence |
| Panel Submission Processor | Coordinating one Panel-wide submission, authenticating/dispatching through the existing AJAX layer, processing and persisting Automatic Page results, invoking Custom Page save callbacks without processing their data, and producing per-Page results | Implementing individual Component rules, rendering Custom Page HTML, interpreting Custom Page values, or taking ownership of Client-defined Custom Page storage |
| Condition Engine | Shared normalized Condition definitions, dependency analysis, path resolution, JavaScript evaluation, and PHP evaluation for Automatic Pages; exposes an optional pure PHP Evaluator API for Custom Page Programmer use | Sanitizing, validating business data, or persisting Component values |
| PHP Condition Evaluator | Pure evaluation of Visibility, Disabled, and Read-only conditions against caller-supplied values and runtime context; reports invalid definitions, unresolved configuration, and circular dependencies | Reading `$_POST`, loading previous values, sanitizing/validating values, rendering UI, changing data, or persisting anything |
| Validation | Checking whether a sanitized value is acceptable | HTML rendering or changing the value silently |
| Sanitization | Converting input into the expected safe representation | Deciding whether the value is valid according to business rules |
| Asset Manager | Collecting, de-duplicating, version-resolving, and enqueueing local assets | Rendering Components or saving settings |
| CSS Compiler | Converting configured Component values into CSS rules and generating minified CSS files | Reading arbitrary unrelated Options or managing Panel navigation |
| AJAX Controller / AJAXFactory | Processing requests and returning standardized responses | Defining Component presentation or business-specific persistence outside its contract |
| Import / Export | Serializing and validating Panel settings files, previewing changes, and applying requested conversions | Silently changing unrelated settings or URLs |
| Migration Manager | Running ordered settings-schema migrations supplied/selected by the Panel Update system | Rendering the Panel or executing migrations on every request unnecessarily |
| Panel Update system | Discovering/selecting applicable update and migration files for the Panel's stored-to-target schema transition | Directly rendering Components or bypassing Migration Manager's atomic execution rules |
| Utils | Small reusable helper functions | Acting as a replacement for the classes above |

A subsystem may call another subsystem through its public API, but it must not reach into that subsystem's private state or duplicate its work.

### 3.2. Required architecture and directory structure

Use the following architecture as the target structure. Directory and class names may be adjusted only when there is a concrete technical reason, while preserving the responsibilities and namespace rules defined in this document.

```text
Sheyda/
│
├── Core/
│   ├── Application.php
│   ├── Hooks.php
│   ├── Registry.php
│   ├── Loader.php
│   └── Exceptions/
│
├── Panel/
│   ├── Panel.php
│   ├── PanelManager.php
│   ├── Section/
│   ├── Page/
│   ├── PagePart/
│   ├── Component/
│   ├── ComponentManager.php
│   ├── Renderer/
│   ├── Storage/
│   ├── Submission/
│   │   └── PanelSubmissionProcessor.php
│   ├── Condition/
│   │   ├── JavaScript/
│   │   ├── PhpEvaluator.php
│   │   ├── DependencyAnalyzer.php
│   │   └── PathResolver.php
│   ├── Validation/
│   ├── Sanitization/
│   ├── Assets/
│   ├── Ajax/
│   ├── ImportExport/
│   ├── Migration/
│   ├── Update/
│   └── Templates/
│
├── Components/
│   ├── AbstractComponent.php
│   ├── ComponentInterface.php
│   ├── Input/
│   ├── Select/
│   ├── Switch/
│   ├── Checkbox/
│   ├── Radio/
│   ├── Repeater/
│   ├── Tab/
│   ├── ColorPicker/
│   ├── DateTimePicker/
│   ├── FileSelector/
│   ├── IconPicker/
│   └── ...
│
├── Utils/
│
├── Templates/
│   ├── Automatic/
│   └── Custom/
│
├── Drafts/
│   ├──Drafts/Components
│
├── AJAX.php
├── Utils.php
└── Init.php
```

All PHP namespaces must begin with `Sheyda\Panel`. Examples:

```php
namespace Sheyda\Panel\Core;

namespace Sheyda\Panel\Panel;

namespace Sheyda\Panel\Components;
```

There is **no Service Container / Dependency Injection Container requirement**. Do not add a service-container subsystem. Application initialization and explicit construction/registration are sufficient for this project.

There is **no generic `StorageInterface` requirement**. Automatic Mode uses the specific WordPress Option storage implementation described in Section 8. Custom Mode is responsible for persistence in the Client's code.

The `Panel/Submission/PanelSubmissionProcessor.php` class is the single coordinator for the shared Panel Form. It performs Component processing and automatic persistence only for Automatic Pages. For each Custom Page with a `save_callback`, it invokes that callback after the shared request has passed authentication, but it does not interpret that Page's values; the callback may read `$_POST` and owns all Custom Page data handling. It is not a Service Container and must be constructed/accessed through the Panel's explicit public API. The `Condition/PhpEvaluator.php` class is a pure utility: it evaluates supplied Condition definitions and supplied values without reading request data or storage.

`Panel/Storage/` may contain the concrete Automatic Mode Option storage class and related helpers, but it must not introduce an unnecessary generic storage abstraction.

### 3.3. Application initialization

`Init.php` is the framework entry point. It must initialize the Core Application and register the framework's base Components, hooks, and required WordPress integration at the appropriate lifecycle stage.

Initialization must be idempotent: loading the framework more than once must not register duplicate hooks, duplicate base Components, or duplicate asset handles.

Do not perform expensive work, read every Panel's settings, compile CSS, or initialize all JavaScript libraries during framework bootstrap. Defer work until the relevant Panel screen, frontend request, or operation requires it.

---

## 4. Core Architecture and Registration

### 4.1. Application

`Application` coordinates startup and framework-wide registration. It must not become a service container. It may initialize the global Component Registry, Hook system, Panel Manager, and framework integrations using explicit objects and methods.

### 4.2. Panel Manager

The Panel Manager must expose `register( $panel )` and `get( $panel_name )` public methods, and must:

- Register and keep track of Panel instances.
- Retrieve a Panel by its unique name.
- Prevent silent replacement of an already registered Panel with the same name.
- Detect duplicate Panel names and display a WordPress admin notice.
- Include enough diagnostic information in the notice to identify the conflicting Client/Panel registrations.
- Avoid displaying the same duplicate-name notice repeatedly on every request when the conflict has not changed.
- Coordinate Panel menu/page registration and lifecycle hooks.

If two Panels use the same programmatic name, do not silently merge their Components or overwrite one registration. Mark the conflicting registration as invalid for that request, keep the conflict diagnosable, and show the admin notice to an administrator.

### 4.3. Component Registry

There are two registry scopes:

1. **Global Registry**: Stores only the framework's base Component types.
2. **Panel Registry**: Each Panel has its own registry scope, which can add, remove, extend, or override Components for that Panel without changing the global registry or another Panel's behavior.

The Panel Registry inherits access to global base Components. Panel-specific registrations take precedence within that Panel only.

The registry must support:

- Registering a new Component type.
- Unregistering a Component type from the applicable scope.
- Extending an existing Component type.
- Replacing/overriding an existing type within the applicable scope.
- Checking whether a type exists.
- Resolving a type name to its Component class.
- Detecting invalid classes that do not implement the required Component contract.
- Detecting duplicate registrations and applying an explicit, documented precedence rule.

Example API (illustrative):

```php
$panel->components()->register(
    'custom_input',
    CustomInput::class
);

$panel->components()->extend(
    'text',
    CustomTextInput::class
);

$panel->components()->unregister(
    'custom_input'
);
```

### 4.4. Extending Components

A Programmer must be able to extend a framework Component to add or change behavior without copying the complete original implementation.

The recommended extension mechanism is inheritance from the existing Component class or `AbstractComponent`, while preserving the Component interface. The extension may override supported methods such as schema, defaults, rendering, sanitization, validation, CSS rule generation, or asset declarations.

An extension registered in a Panel-local Registry must affect only that Panel. It must not mutate the global base Component or another Panel's registration.

---

## 5. Panel

### 5.1. Panel behavior

A Panel is the root settings interface registered by a Client. It owns the Section navigation tree and a shared Component Engine. A Panel may contain Pages of both types (`automatic` and `custom`) simultaneously; Page type is not a Panel-wide setting.

The Panel's navigation hierarchy is:

```text
Panel
├── Section: General
│   ├── Page: General settings (Automatic)
│   └── Page: Connection details (Custom)
├── Section: Appearance
│   ├── Page: Colors (Automatic)
│   └── Page: Layout (Automatic)
└── Section: Advanced
    └── Page: Custom code (Custom)
```

A Panel must support:

- Multiple Sections.
- Multiple Pages in each Section.
- Automatic and Custom Pages mixed in the same Panel.
- Optional Page Parts in each Page.
- Components directly on a Page or inside a Page Part.
- Components rendered at arbitrary locations in Custom Page HTML.
- A Component Manager / Panel-local Component Registry.
- Automatic asset collection and enqueueing for Components invoked anywhere in the Panel document.
- Search across all Pages and Components belonging to the current Panel screen.
- Action and filter hooks.
- One shared Panel Form wrapping all Pages, with one Save submission for all Automatic and Custom Pages.
- One shared Panel Submission Processor for the complete request. It processes Automatic Page payloads and dispatches Custom Page save callbacks; the two policies remain separate.
- Automatic settings persistence, Reset, Import, and Export for Automatic Pages. The shared Save action may invoke the Programmer's save callbacks for Custom Pages.
- A per-Page save result report, so success or failure is visible independently for every Page. Custom callback errors may identify a Component ID/path and reason when the Programmer includes that metadata in `WP_Error`.
- A shared sidebar that displays Sections and their Pages for both Page types.
- A custom CSS file generated by the CSS Compiler.

When the Panel screen is rendered, the framework must render the content of **all registered Pages**, including all Automatic Pages and all Custom Pages, into the same admin document and inside one framework-generated Panel Form. The active Page is selected by the sidebar. Only the active Page is visually open; inactive Page containers remain in the DOM and are hidden accessibly. Switching Pages is performed by JavaScript and must not reload the browser page. Every registered Page's Component controls remain part of the same form submission, including controls inside visually inactive Pages. This rule applies equally to Automatic and Custom Pages.

### 5.2. Panel settings

When a Programmer creates a Panel, the following settings must be available:

- `name`: Unique programmatic Panel name. It must be stable and must not be translated.
- `page_title`: Browser/admin page title.
- `menu_title`: WordPress admin menu title.
- `menu_parent`: Parent menu slug. If empty, register a top-level menu.
- `menu_slug`: Unique WordPress admin menu slug.
- `menu_icon`: Used only when `menu_parent` is empty.
- `menu_position`: WordPress menu position.
- `logo`: Optional URL of the Panel header image. The template renders it beside `page_title` and omits the image when the value is empty. Default is the empty string.
- `menu_capability`: Required capability; default is `manage_options`.
- `options_name`: WordPress Option name used by Automatic Pages. It is required if the Panel contains at least one Automatic Page and may be omitted if all Pages are Custom. All Automatic Page settings for the current language are stored as one PHP array in this Option. Custom Pages must not read or write this Option automatically.
- `version`: Client Panel/software version, used as informational release metadata.
- `schema_version`: Integer settings-schema version used by Migration. This is separate from `version`.
- `admin_bar`: Boolean; determines whether the Panel is added to the WordPress admin bar.
- `css_path`: Optional CSS output path. By default, use the current site's WordPress uploads directory through `wp_upload_dir()` and the framework's dedicated Asset Storage subdirectory.
- `css_filename`: Optional CSS filename base. By default, derive it from the unique Panel name/ID. The generated filename must remain unique to the Panel and may include a language suffix.
- `default_page`: The default Page ID opened when no valid Page is selected or when the active Page becomes visually hidden by a Section/Page Condition. If the configured default is also hidden, the first visually visible Page in registration order is activated; if none is visible, show the documented empty state. This navigation fallback never changes submission or persistence eligibility.
- `sidebar`: Boolean/array configuration controlling whether the shared Section/Page sidebar is displayed. The sidebar is normally enabled for a Panel.
- `i18n`: Optional Panel-level translated UI strings if needed by the template. Component-level translations are defined separately in the Component `i18n` attribute.

Do not define a Panel-wide `mode` or a Custom-only `page_query_arg`. Each Page declares its own type, and sidebar Page switching is always client-side without a full page reload.

Panel names and menu slugs must be sanitized and validated. A duplicate `name` must be reported by the Panel Manager as described above.

### 5.3. Panel hooks

The hook namespace must use forward slashes, not underscores. The base pattern is:

```text
sheyda/panel/{panel_name}/...
```

Hooks must be namespaced consistently and documented with their execution time, arguments, and whether they are Actions or Filters. At minimum, define these callback contracts: `before_render` is an Action receiving `( $panel, $render_context )`; `page/before_render` is an Action receiving `( $page, $panel, $render_context )`; `component/after_render` is a Filter receiving `( $html, $component_args, $panel, $render_context )` and must return the HTML string; `save/after` is an Action receiving `( $panel, $page_results, $save_context )`; `$page_results` contains one status entry for each processed Page. Suggested hooks include:

```text
sheyda/panel/register
sheyda/panel/{panel_name}/before_render
sheyda/panel/{panel_name}/after_render
sheyda/panel/{panel_name}/page/before_render
sheyda/panel/{panel_name}/page/after_render
sheyda/panel/{panel_name}/page_part/before_render
sheyda/panel/{panel_name}/page_part/after_render
sheyda/panel/{panel_name}/component/before_render
sheyda/panel/{panel_name}/component/after_render
sheyda/panel/{panel_name}/save/before
sheyda/panel/{panel_name}/save/after
sheyda/panel/{panel_name}/save/failed
sheyda/panel/{panel_name}/page/{page_id}/save/before
sheyda/panel/{panel_name}/page/{page_id}/save/after
sheyda/panel/{panel_name}/page/{page_id}/save/failed
sheyda/panel/{panel_name}/reset/before
sheyda/panel/{panel_name}/reset/after
sheyda/panel/{panel_name}/import/before
sheyda/panel/{panel_name}/import/after
sheyda/panel/{panel_name}/export/before
sheyda/panel/{panel_name}/export/after
```

The implementation may add more hooks. Do not change the slash-based naming convention.

### 5.4. Duplicate Panel names

If two registered Panels have the same `name`, show a WordPress admin notice. Do not silently overwrite a Panel registration or combine their settings. The notice must identify the duplicate name and, when possible, the Client/plugin or theme responsible for each registration.

## 6. Panel Navigation and Content Hierarchy

### 6.1. Required hierarchy and registration order

The order of the Panel navigation and content hierarchy is exactly:

1. Client (the plugin or theme that owns the Panel).
2. Panel.
3. Section.
4. Page.
5. Page Part (optional content grouping inside a Page).
6. Components (inside a Page Part, directly on a Page, or rendered independently in Custom HTML).

The required programmatic ownership is:

- A Panel registers Sections.
- A Section registers Pages.
- A Page declares its type (`automatic` or `custom`) and may register Page Parts and direct Page-level Components.
- A Page Part may register Components and nested Component definitions.
- A Component may contain nested Components according to its type, such as Repeater and Tab.

Do not put Pages directly under a Panel and do not put Sections under Pages. Do not introduce a Subsection level: the required hierarchy is Client > Panel > Section > Page > Page Part > Components.

### 6.2. Sections

A Section is a navigation group in the Panel sidebar. It contains one or more Pages and does not contain Components directly.

Supported Section attributes:

- `id`: Required, stable, unique within the Panel, and not translated.
- `label`: Required visible Section title.
- `icon`: Optional icon.
- `condition`: Optional condition controlling Section navigation and visual visibility only. It uses the shared normalized Condition syntax and JavaScript evaluator. It may reference a Component on any Page using the Panel-scoped navigation path `@page.{page_id}.{component_path}` (for example, `@page.connection.api_enabled`). A Section condition affects the Section and its Page navigation/content visibility but never changes Page submission, Component availability/state, or persistence eligibility; it does not create a storage path level.
- `classes`: Optional custom CSS classes for the Section navigation item/container.

The shared sidebar must render Sections in their registration order and list each Section's Pages beneath it. A Section may be expanded/collapsed for navigation, but selecting a Section alone does not replace the active Page. The active destination is always a Page. Section and Page Conditions are evaluated by the shared JavaScript Condition evaluator for navigation/container visibility; they are not save guards and are never consulted by the Automatic Page Submission Processor.

Side

### 6.3. Pages

A Page belongs to exactly one Section. It must have:

- `id`: Required, stable, unique within the Panel, and not translated.
- `type`: Required; either `automatic` or `custom`.
- `title`: Page heading/title.
- `label`: Optional sidebar label; defaults to `title`.
- `icon`: Optional sidebar icon.
- `condition`: Optional condition controlling Page navigation and visual visibility only. It uses the shared normalized Condition syntax and JavaScript evaluator. It may reference a Component on any Page using `@page.{page_id}.{component_path}` (for example, `@page.general.site_title`). It never acts as a save authorization rule or changes whether the Page participates in the shared submission.
- `parts`: Optional registered Page Parts.
- `render_callback`: Required for a Custom Page. The Programmer owns the full inner layout and all current-value loading. The callback must return the Page's inner HTML as a string and must not directly echo; PHP template output must be captured with `ob_start()`/`ob_get_clean()` and returned. It must not create a form, shared Save control, independent Nonce, or independent request handler. The Programmer passes explicit current values through Component `value` arguments when rendering framework Components.
- `save_callback`: Optional callback invoked by the shared Panel submission dispatcher after the Panel request has passed the framework's Nonce/capability checks. Signature: `( $panel, $page, $save_context )`. The callback reads raw request data (normally from `$_POST`), performs all Custom Page-specific extraction, sanitization, validation, Conditions enforcement where needed, business logic, and persistence, then returns exactly `true` on success or `WP_Error` on failure. The framework does not pass processed Component values or previous values to this callback. If the Custom Page has data that should be saved by the shared Save control, a `save_callback` is required.
- Optional template/render arguments.

A Panel may contain any combination of Automatic and Custom Pages. Do not infer Page type from a Panel-level setting. The type is declared independently for every Page. All Pages use the same outer Panel Form and the same Panel Submission Processor; the Page type determines only how values are sourced and persisted.

Every registered Page is rendered into the Panel's current admin document. An Automatic Page is rendered by the framework's Automatic Page renderer. A Custom Page is rendered by calling its `render_callback`, which must return that Page's custom HTML as a string. Direct echo is not allowed; PHP templates must capture output with `ob_start()`/`ob_get_clean()` and return the captured string. The callback is invoked during the Panel render for every registered Custom Page, not only the currently active Page, because all Page content must be present in the same document for client-side navigation.

The Page sidebar item activates its Page container. It does not navigate to a new admin URL and does not trigger a full browser reload. The framework may update a non-routing hash or history state for usability, but it must not require a Custom-only query argument for Page switching.

Page IDs must be unique throughout the Panel, even when the Pages belong to different Sections. This makes navigation targets, Page storage keys, and Page-level Component paths unambiguous.

### 6.4. Page Parts

A Page Part is an optional visual/content group inside a Page. It is not a sidebar navigation node and it does not create a level in the user settings data path.

Every Page Part has a standard header and supports these attributes:

- `id`: Required, stable, unique within its Page, and not translated.
- `icon`: Required icon identifier for the Page Part header.
- `title`: Required visible header title.
- `subtitle`: Required translatable subtitle value. It may be an empty string when no supporting text is needed, but the header must retain the subtitle slot.
- `toggle`: Required Toggle configuration. It must not be disabled or omitted. It may be `true` for the default Toggle or an array for label, icon, and other supported Toggle presentation settings.
- `default_enabled`: Initial state of the Page Part Toggle; defaults to `true`.
- `classes`: Optional CSS classes.
- `condition`: Optional condition controlling Page Part visibility.

Every Page Part header must contain its icon, title, subtitle, and Toggle. The Toggle controls the availability of all Components registered in that Page Part, including their nested Components. It must not remove Components from the DOM. When the Part is disabled, its Components become disabled/non-editable in the UI. In Automatic Pages, the framework preserves their previous values and enforces the Part state during server-side save. In Custom Pages, the Programmer owns initial state, reads the posted Toggle, and decides how to preserve or update values; the framework only applies the client-side state behavior. A Toggle must submit an explicit true/false value; the Component renderer must account for HTML checkbox controls that otherwise omit unchecked values.

In Automatic Pages, the framework renders registered Page Parts and their Components using the standard Page Part template. The Programmer may also register Components directly on the Page; those Components are rendered in the Page's ungrouped/root content region and are not forced into a Page Part.

In Custom Pages, the Programmer owns the complete placement and initial state of Page Parts. The Programmer may use `render_page_part()` to insert the standard Page Part wrapper at any location, or may create equivalent custom HTML. When using `render_page_part()`, the Programmer must explicitly supply the current Toggle value through its `value` argument; the framework does not load that value. The helper generates the framework's Page-scoped field name and initializes the shared JavaScript state behavior. The Programmer remains responsible for reading the submitted Toggle value and persisting it. The content callback may render framework Components or arbitrary HTML. A Custom Page may also render Components directly outside a Page Part.

A Page Part Toggle uses a framework-reserved internal field identity derived from the Page ID and Page Part ID. Its raw Page payload key is `_page_parts[<page_part_id>]` and its value must be submitted explicitly as `'1'` or `'0'`. The reserved namespace must not collide with Programmer-defined Component IDs. When rendered by the framework helper, its submitted value is included in the shared Panel Form under its owning Page ID. In Automatic Pages, its current state is resolved and stored by the framework. In Custom Pages, the Programmer supplies its initial value, reads the raw submitted Toggle value, and decides how to store it; the framework performs no Custom Page value processing. The Page Part ID is not an extra level in Automatic storage paths.

### 6.5. Component identity and duplicate-ID notice

Component ID uniqueness is scoped to the complete Page, not to a Page Part. Every value-bearing or nested Component definition must have a stable ID, and that ID must be unique across:

- all Page Parts in that Page;
- Components registered directly on the Page;
- all nested Component definitions, including Repeater/Tab children.

Framework-reserved storage keys are not Component IDs and must not be used as Component IDs. In particular, `_page_parts` is reserved for Page Part Toggle state; individual Page Part Toggle values are keyed by Page Part ID inside that map and are not registered as ordinary Components.

The same Programmer-defined Component ID may be reused on another Page because Page ID is the first settings path segment. Page Part IDs must be unique within a Page but are not normal Component IDs.

During Page registration, recursively detect missing IDs and duplicate IDs. If an ID is missing or duplicated, display a clear WordPress admin notice **above that Page's content** identifying the Page and the conflicting/missing Component IDs. Do not silently generate a replacement ID because that would make settings paths unstable. The invalid/ambiguous Component definition must not be accepted for saving, exporting, or importing until the Programmer fixes the definition. Keep unrelated valid Components and Pages available where they can be rendered safely.

If a Page Part ID is missing/duplicated or a Page ID is duplicated, show a similarly explicit admin notice and mark only the ambiguous definition invalid. Panel ID, Section ID, Page ID, Page Part ID, and Component ID must be checked in their own scopes.

Identifiers used in Panel/Page/Component paths must be path-safe tokens matching `^[A-Za-z0-9_-]+$`. This applies to the Panel `name`, Section IDs, Page IDs, Page Part IDs, Component IDs, and nested Component IDs. The dot (`.`) is reserved as a path separator; `@`, `*`, square brackets, slashes, whitespace, and other punctuation are reserved or unsupported in identity tokens. The framework must validate this rule and show a clear registration/admin notice for invalid IDs; it must not silently sanitize or rewrite an ID because IDs are persistent API/storage identities. The Programmer may still use a different `name` attribute for HTML field naming, subject to the documented relative-name rules.

### 6.6. Navigation and condition behavior

The shared sidebar displays Sections and their Pages. It must identify the active Section and active Page. Page Parts are content groups inside the selected Page and are not listed as sidebar destinations.

**Section and Page Conditions are navigation/visibility rules only.** They use the shared normalized Condition definition and JavaScript evaluator to determine whether a Section/Page navigation item and its corresponding visual content container are shown. They do not grant or revoke save permission, do not disable or make the Page's controls read-only, do not propagate an inherited hidden/disabled/read-only state to Page Components, do not remove Page data from the shared request, and do not determine whether a Page's save operation runs. Their visibility state is strictly an outer navigation/container state; it is not a Component Condition and is not a Component availability state.

All registered Pages remain rendered in the same document. The shared Panel Form must include a Page-presence marker for every registered Page, including Pages hidden by a Section or Page Condition. When a Page is visually hidden by its own or its parent Section's Condition, its enabled controls remain enabled and are still submitted normally. Its Automatic Page data is processed and persisted by the framework, and its Custom Page `save_callback` is dispatched like every other registered Custom Page. A hidden Section/Page Condition must never cause the Submission Processor to skip, reject, preserve, or discard Page values. This outer hidden state must not be passed to descendant Components as `inherited_state.visible = false`; only Page Part visibility and structural Component parents may contribute inherited Component state. The Programmer may implement additional business authorization rules inside a Custom Page callback, but those rules are not implied by Section/Page visibility.

If the active Page becomes hidden, activate the configured `default_page` if that Page is visible; otherwise activate the first visible Page in registration order. If no Page is visible, show a clear empty-state message. This navigation fallback does not affect the submission or persistence of hidden Pages.

Page Part `condition` controls the visibility of the **entire Page Part container**, including its header, Toggle, and content. When this Condition is false, descendant Components inherit `visible = false`; this inherited visibility is combined with each Component's own Visibility Condition using logical AND. The Page Part Toggle itself is also hidden with the container. In Automatic Pages, the Toggle's previous state and all descendant Component values hidden by a Page Part Condition are protected during saving and preserved according to Section 11.8/11.11. In Custom Pages, the JavaScript visibility behavior still runs, but all server-side handling remains entirely Programmer-owned. The Page Part Toggle is separate: it controls the availability of its child Components by applying an inherited disabled state. Component Conditions control their respective Components. No condition is allowed to delete a registered Component or its value definition from the DOM/registration tree; visibility and interaction are state changes only.

## 7. Page Types and Rendering Modes

A Panel may contain both Automatic and Custom Pages. The Page type determines how that Page's inner content is authored and how its values are persisted; it does not determine navigation behavior. All Pages share the same Section/Page sidebar, are rendered in the same admin document, and are opened/closed by JavaScript without a full page reload.

### 7.1. Automatic Page

For a Page with `type => 'automatic'`:

- The framework builds the Page's content layout.
- Registered Page Parts are rendered in their registration order. Each Part shows its required icon/title/subtitle/Toggle header, then renders its Components.
- Components registered directly on the Page are rendered in the Page's ungrouped/root content region in registration order.
- The Programmer may use any supported Component type and may register nested Component definitions.
- Component values are resolved from the Panel's language-specific WordPress Option. The resolved value is placed into the common Component `value` attribute before rendering.
- When no saved value exists, use the explicitly supplied initial `value` when present; otherwise use `default`. The required resolution rules are defined in the Component section.
- All Automatic Page controls are rendered inside the one shared Panel Form. Their request data is grouped under the Page ID. The Programmer must not create a Page-specific form or submit handler.
- On the shared Panel Save action, the Panel Submission Processor processes this Page through the common Component Engine. The framework stores successful Automatic Page results in the Panel's single language-specific Option, preserving the values of Automatic Pages that were not accepted in the request.
- The framework provides Reset, JSON Import, and JSON Export for Automatic Page data. These operations remain scoped to Automatic Pages unless an explicit Client extension handles Custom data.
- The framework compiles dynamic CSS after successful Automatic settings changes when the Panel has CSS-controlled Components.

The Automatic Page and all of its Components remain in the DOM even when the Page is inactive. Page navigation changes only which Page container is visually active. Page Part Toggle and Component Conditions control state without deleting Components.

### 7.2. Custom Page

For a Page with `type => 'custom'`, the Programmer owns **all data-related and layout-related behavior**. A Custom Page is not an Automatic Page with a different template. It is a Programmer-authored page that may reuse the framework's Component rendering and client-side Condition facilities.

The contract is:

- The Programmer supplies `render_callback`, which creates the complete inner HTML for the Page. It may contain arbitrary HTML, registered framework Components, custom controls, and Page Parts inserted wherever the Programmer chooses. The callback must not create a nested `<form>`, another Panel Save control, a second Nonce, or an independent save request when the Page is inside a Panel.
- The Programmer loads all data from any desired source (WordPress Options, custom database tables, files, remote services, or another source) and explicitly supplies each framework Component's current value through that Component's `value` argument. The framework never loads Custom Page values.
- The Programmer owns every display decision and the complete custom HTML layout. Framework helpers only render the requested Component/Page Part markup and initialize supported framework behavior; they do not decide which business data should be displayed.
- Components rendered through the framework's Component rendering API retain their standard schema and client-side behavior. Their `conditions`, `disabled_conditions`, and `readonly_conditions` are automatically initialized and evaluated by the shared JavaScript Condition Engine in Custom Pages exactly as they are in Automatic Pages.
- JavaScript Conditions in a Custom Page control the UI only. The framework does not automatically re-evaluate them during Custom Page saving, does not preserve previous Custom Page values, and does not decide whether submitted data is acceptable. The Programmer owns all server-side security, condition enforcement, sanitization, validation, business rules, and persistence.
- The framework exposes a pure PHP Condition Evaluator supporting Visibility, Disabled, and Read-only states. Its use in a Custom Page is **optional**. The Programmer may call it manually from `save_callback` or elsewhere, for any selected Components/fields. It does not read `$_POST`, load values, sanitize, validate, or save data.
- Plain HTML controls are fully Programmer-owned. The Programmer chooses their `name` attributes and reads them from `$_POST`. No plain HTML input is automatically interpreted as a framework Component.
- The Page's optional `save_callback` is invoked by the shared Panel Submission Processor after the shared request passes Nonce/capability authentication. It receives Panel/Page metadata and trusted context only. The Programmer reads raw request data (normally `$_POST`) and performs all processing and persistence. The callback returns exactly `true` on success or `WP_Error` on failure.
- The framework never reads or writes Custom Page values through the Panel's `options_name` or through another Client-owned storage location.
- A Custom Page may omit `save_callback` when it has no data to persist through the shared Panel Save action. Such a Page reports `skipped` in the per-Page save report.
- The shared Panel Form still wraps the Custom Page so that the user can save Automatic and Custom Pages from one Save action. A common form does not imply common data processing.
- Page navigation remains JavaScript-based and does not reload the browser document.

A Custom Page `render_callback` is invoked for every registered Custom Page while the complete Panel document is rendered, not only when that Page is currently active. The callback must therefore be safe to execute during the Panel's render lifecycle and must not assume the Page is visible. If it loads data, that loading is performed by the Programmer's own code inside the callback or its own helper functions.

Example of the required value ownership:

```php
<?php

function my_plugin_render_connection_page( $panel, $page, $render_context ) {
    // The Client owns the data source and loads the current values.
    $saved = get_option( 'my_plugin_connection_settings', array() );
    $saved = is_array( $saved ) ? $saved : array();

    $enabled = isset( $saved['enabled'] ) ? (bool) $saved['enabled'] : false;
    $api_url = isset( $saved['api_url'] ) ? $saved['api_url'] : '';

    $html  = '<div class="my-plugin-connection-page">';
    $html .= $panel->render_component(
        $page->get_component_definition( 'enabled' ),
        array( 'value' => $enabled ),
        array( 'page_id' => $page->get_id(), 'mode' => 'custom' )
    );
    $html .= $panel->render_component(
        $page->get_component_definition( 'api_url' ),
        array( 'value' => $api_url ),
        array( 'page_id' => $page->get_id(), 'mode' => 'custom' )
    );
    $html .= '</div>';

    return $html;
}
```

The code above deliberately loads and supplies the values in the Client callback. The framework only renders the Components and initializes their JavaScript Conditions.

### 7.3. Shared behavior across Page types

Automatic and Custom Pages share UI infrastructure, not data ownership. The shared capabilities are:

- The same Component Registry and Component classes.
- The same Component Schema and argument conventions.
- The same Component HTML renderer and escaping rules.
- The same generated Component field naming in Panel context.
- The same local Asset declarations, de-duplication, version resolution, and lazy initialization.
- The same JavaScript Condition Engine for Visibility, Disabled, and Read-only behavior. For framework-rendered Components in either Page type, these client-side Conditions work automatically.
- The same optional PHP Condition Evaluator API. Automatic Page processing uses it internally; Custom Page code may call it explicitly when desired.
- The same Page Part rendering helper, sidebar, Section/Page navigation, Search infrastructure, outer Panel Form, and shared Panel Save action.
- The same per-Page save report structure.

The following responsibilities are **not shared**:

| Responsibility | Automatic Page | Custom Page |
|---|---|---|
| Load previous values | Framework | Programmer |
| Supply Component `value` | Framework | Programmer |
| Render Page layout | Framework | Programmer |
| Run JavaScript Conditions | Framework | Framework |
| Run PHP Conditions for saving | Framework automatically | Programmer optionally calls PHP Evaluator |
| Sanitization and Validation of submitted values | Framework automatically | Programmer |
| Preserve hidden/disabled/read-only values during saving | Framework automatically | Programmer |
| Extract submitted values | Framework | Programmer, normally from `$_POST` |
| Persist values | Framework, in Panel Option | Programmer, in any chosen storage |
| Reset / Import / Export values | Framework | Programmer |

Do not create separate Component implementations for the two Page types. Do not interpret shared rendering or JavaScript behavior as shared data processing. A Custom Page remains fully independent from the framework's Automatic Page value lifecycle.

### 7.4. Full Panel rendering lifecycle

The Panel screen render sequence must be:

1. Resolve Panel configuration, Sections, and all registered Pages.
2. Load Automatic Page values from the language-specific Panel Option only for Automatic Pages.
3. Resolve Automatic Page defaults and build their Component render context.
4. For each Custom Page, invoke its `render_callback`. The callback is responsible for loading any Client data it needs and passing explicit `value` arguments to the Components it renders. Do not invoke a `get_values_callback`; that API does not exist.
5. Render all Pages into the same main Panel document, each with a stable Page container and `data-page-id`/type attributes.
6. Render the shared Section/Page sidebar once.
7. Wrap the complete Panel content and all Page containers in one framework-generated Panel Form. Add one Panel Nonce, one Panel submission identifier, a presence marker for each registered Page, and the shared Save control. Do not render nested Page forms.
8. Render Search and Automatic Page Reset/Import/Export controls as configured. The shared Save action submits the controls present in the form and dispatches each Custom Page's optional `save_callback` without interpreting its data.
9. Collect assets for all Components invoked by rendered Pages; lazy-initialize heavy Components only when their Page/Component becomes visible or is otherwise activated.
10. Register and evaluate all Section/Page navigation Condition targets from the live values of the registered Components across all Pages, including inactive/hidden Page containers. Then activate the configured/default or previously selected visually visible Page. If the selected/default Page is hidden by a Section/Page Condition, use the navigation fallback in Section 6.6.

Inactive Pages must remain in the DOM, but must be hidden from visual and assistive navigation appropriately (for example, with `hidden`, `aria-hidden`, and focus management). Do not initialize heavy JavaScript libraries for hidden Pages until required, unless a specific library cannot safely be lazy-initialized.

The framework may compute initial JavaScript Condition states from the Component definitions and the explicit `value` arguments supplied during rendering. For Custom Pages, it must not load missing values from storage or infer values from the Client's storage.

### 7.5. Shared Panel Form and Panel Submission Processor

A Panel must contain exactly one framework-generated outer form for all registered Pages. The form wraps the shared Panel content, including the sidebar controls where appropriate, all Automatic Page containers, and all Custom Page containers. It is not one form per Page and not one form per Page type.

The shared form provides one Nonce, one Panel-wide Save action, and one submission request. This is a shared transport/lifecycle contract only. It does **not** mean that the framework processes all Page values in the same way.

- Automatic Page controls use the framework-generated Page-scoped names and are parsed and processed by the framework.
- Framework Components rendered inside a Custom Page may also receive a Panel/Page-scoped HTML name so the Programmer can locate their raw values in `$_POST`. The framework does not parse or process those values for Custom Pages.
- Arbitrary HTML controls in a Custom Page are entirely Programmer-owned. The Programmer chooses their HTML names and reads them from `$_POST`; they do not have to use the framework's Component naming convention.
- Visually inactive Pages remain in the DOM. Hiding a Page with CSS/`hidden` must not remove enabled controls from form submission. HTML controls that the browser omits (for example, disabled controls and unchecked checkboxes) must be handled according to the relevant Page's ownership rules: the framework applies preservation for Automatic Pages; the Programmer handles it for Custom Pages.
- Custom Page callbacks do not receive sanitized or processed Component values. They may read the original request using `$_POST` after the shared request has been authenticated.

The shared form must:

- Use one framework-owned form ID and one Panel-wide submit action routed through the existing AJAX infrastructure.
- Include one Nonce and trusted Panel identifier.
- Include a framework-owned Page-presence marker for every registered Page, including inactive Pages and Pages whose navigation/visibility condition currently hides them.
- Include page-scoped namespaces for framework-rendered Component controls in Panel context.
- Never contain nested `<form>` elements. A Custom Page `render_callback` must return inner content only as a string; it must not directly echo outside an intentional output-buffering block. It must not return or output a separate form, Page-specific Save control, independent Nonce, or separate save request.
- Generate framework Component names from Panel ID, Page ID, Component relative name, and Repeater UUIDv4 context. The Programmer supplies only the relative Component `name` or relies on ID fallback.
- Permit arbitrary Custom Page HTML controls with Programmer-defined names. Do not require the framework to register or interpret those controls.
- Keep one shared submission lifecycle, while preserving the independent data ownership of each Page type.

Canonical logical request structure (actual HTML names are generated by the framework for framework-rendered controls):

```php
$_POST['sheyda_panel_submission'] = array(
    'panel' => 'my_plugin_settings',
    'pages' => array(
        'general' => array(
            '__page_present' => '1',
            // Automatic Page values are processed by the framework.
            'site_title' => 'My Website',
            'enabled'    => '1',
        ),
        'connection' => array(
            '__page_present' => '1',
            // These framework Component values remain raw for a Custom Page.
            'api_enabled' => '1',
            'api_url'     => 'https://api.example.com',
            // A Custom Page may also use arbitrary HTML fields outside this namespace.
            'custom_field' => 'Client-defined value',
        ),
        'rules' => array(
            '__page_present' => '1',
            'rules' => array(
                '550e8400-e29b-41d4-a716-446655440000' => array(
                    'title'   => 'Rule one',
                    'enabled' => '1',
                ),
            ),
        ),
    ),
);
```

The `pages` array is keyed by stable Page ID. Page IDs and Page types are resolved from the registered Panel definition; never trust a submitted Page type. The framework-reserved `__page_present` marker is not a Component value. It is used by the Panel Submission Processor to know which Pages belong to the submitted Panel form and to produce a per-Page result.

For Automatic Pages, the framework extracts the page payload, validates Component paths, resolves UUID-keyed Repeater rows, and passes the values to `ComponentEngine::process_submission()`. For Custom Pages, the framework does not extract Component values into a processed data structure. The Programmer can read all raw values from `$_POST`, including framework-rendered Component values grouped under the Page ID.

#### 7.5.1. Shared submission lifecycle

The existing AJAX Controller authenticates the one Panel-wide request (Nonce and capability), resolves the Panel, and passes the trusted request context to the Panel Submission Processor. The AJAX infrastructure/AJAXFactory must not be redesigned for this requirement; use its existing registration and response conventions.

The Panel Submission Processor performs these steps:

1. Validate the Panel identifier, request marker, and Page-presence markers. Resolve Page IDs and Page types from the registered PHP Panel definition.
2. Reject malformed Panel-level requests and unknown/forged Page IDs. Do not reject a Custom Page's arbitrary HTML fields merely because they are not registered Components.
3. For each Automatic Page, extract its Page payload, load previous values from the current language-specific Panel Option, and invoke the Automatic Page Component Engine pipeline. This includes server-side Conditions, protected-value preservation, Sanitization, and Validation.
4. For each Automatic Page whose processing succeeds, keep its processed values for the one Panel Option update. If processing fails, report the Page and Component errors and do not merge that Page's attempted values.
5. Merge successful Automatic Page results into the existing Automatic Option array and write that Option at most once. Preserve unsubmitted/failed Automatic Page data. An unchanged value is a successful `unchanged` result, not a write failure.
6. For every registered Custom Page that has a `save_callback` and a valid Page-presence marker, invoke it after request authentication, even when its Page or parent Section is currently hidden by a navigation Condition. Pass only the Panel object, Page object, and trusted save context. The Programmer may read raw `$_POST` directly and is fully responsible for extracting, sanitizing, validating, applying Conditions, preserving prior values, executing business rules, and persisting data. The framework must not invoke `ComponentEngine::process_submission()` for Custom Pages.
7. Do not call `get_values_callback`; that API is not part of the framework. Do not attempt to resolve or preserve previous Custom Page values.
8. A Custom Page `save_callback` succeeds only when it returns exactly `true`. A returned `WP_Error` is a failure. Any other return value (including `false` or `null`) is an invalid callback result and must be reported as a Page save failure. Do not stop callbacks for unrelated Custom Pages.
9. If a Custom Page has no `save_callback`, report `status => 'skipped'` for that Page. Do not claim that its values were saved by the framework. A Custom Page callback may return a `WP_Error` whose error data includes `page_id`, `component_id`, `field_path`/`component_path`, `condition_channel`, and `reason`. The shared result presenter must display the error on the correct Page and, when a valid registered Component identity is supplied, beside that Component. It must escape all displayed messages and must not expose secret submitted values. The framework reports the callback's error; it does not reinterpret or correct the Programmer's data.
10. Recompile the Panel's minified CSS only when relevant Automatic Page values were successfully persisted and CSS-controlled values changed. Custom Page values are not automatically read by the CSS Compiler; the Programmer may explicitly integrate them if required.
11. Return one standardized response containing the overall result and a status entry for every registered Page in the Panel submission.

A Panel submission may therefore have partial success across Pages. WordPress Option storage and arbitrary Client callbacks cannot be made globally transactional by the framework. The response must report exactly which Pages were saved, skipped, or failed; never report global success when one or more Page operations failed.

#### 7.5.2. Custom Page save callback contract

A Custom Page may register `save_callback` when it wants the shared Panel Save action to trigger its own persistence operation. This callback is a dispatch hook into Programmer-owned logic, not a framework-managed Component save pipeline.

Canonical signature:

```php
/**
 * @param \Sheyda\Panel\Panel\Panel $panel Registered Panel.
 * @param object $page Registered Custom Page.
 * @param array $save_context Trusted Panel/Page/request context.
 * @return true|WP_Error True on success or a structured error on failure.
 */
function my_custom_page_save_callback( $panel, $page, $save_context ) {
    // The Programmer reads and processes raw request data, for example:
    $request = isset( $_POST['sheyda_panel_submission'] ) && is_array( $_POST['sheyda_panel_submission'] )
        ? wp_unslash( $_POST['sheyda_panel_submission'] )
        : array();

    $page_id = $page->get_id();
    $raw_values = isset( $request['pages'][ $page_id ] ) && is_array( $request['pages'][ $page_id ] )
        ? $request['pages'][ $page_id ]
        : array();

    // Programmer-specific sanitization, validation, Conditions, and persistence go here.

    return true;
}
```

The framework has already authenticated the shared Panel request before invoking the callback. The callback must not create another request, verify a second Panel Nonce, render output, or return a processed Component tree. It should use the trusted `$panel`, `$page`, and `$save_context` for context and read the submitted form values itself. Do not assume the framework has sanitized or validated `$_POST`.

The callback may return `WP_Error` with structured error data. To enable a precise Admin notice, include as much context as possible:

```php
return new WP_Error(
    'invalid_api_url',
    __( 'The API URL is not valid.', 'my-plugin' ),
    array(
        'page_id'      => 'connection',
        'component_id' => 'api_url',
        'field_path'   => 'api_url',
        'reason'       => 'invalid_url_format',
    )
);
```

The framework displays the Page label, Component label/ID when supplied, and human-readable error message. If the callback does not identify a Component, display a Page-level error. Never expose secrets, raw submitted credentials, stack traces, or internal filesystem paths in the notice.

#### 7.5.3. Per-Page save result

The standardized result must contain an overall status and a Page-specific result map. Example:

```php
array(
    'success' => false,
    'partial' => true,
    'pages' => array(
        'general' => array(
            'type'    => 'automatic',
            'success' => true,
            'status'  => 'saved',
        ),
        'connection' => array(
            'type'    => 'custom',
            'success' => false,
            'status'  => 'failed',
            'errors'  => array(
                array(
                    'code'         => 'invalid_api_url',
                    'message'      => 'The API URL is not valid.',
                    'component_id' => 'api_url',
                    'field_path'   => 'api_url',
                    'reason'       => 'invalid_url_format',
                ),
            ),
        ),
        'colors' => array(
            'type'    => 'automatic',
            'success' => true,
            'status'  => 'unchanged',
        ),
        'about' => array(
            'type'    => 'custom',
            'success' => true,
            'status'  => 'skipped',
        ),
    ),
);
```

The overall `success` is true only when every Page is saved, unchanged, or intentionally skipped. `partial` is true when at least one Page succeeds/skips and at least one Page fails. Each Page entry must include its type, status, and structured errors/messages where applicable. Standard statuses are `saved`, `unchanged`, `skipped`, and `failed`. The UI must display the result beside/within the corresponding Page and provide an overall summary. A Custom callback's error data determines whether the UI can show a Component-level or Page-level error.

## 8. Settings Storage (Automatic Mode Only)

### 8.1. Storage model

The framework's automatic settings persistence is used **only in Automatic Mode**.

All settings for one Panel and one language must be stored as a single PHP array in the WordPress Option specified by `options_name` (or its language-specific option name). Use WordPress functions such as `get_option()`, `add_option()`, and `update_option()` as appropriate.

Do not create a generic `StorageInterface` or a pluggable storage abstraction. Custom Mode persistence belongs to the Client/Programmer.

WordPress handles serialization and deserialization of Option values. The framework must not add a separate Component-level serialization/deserialization system.

### 8.2. Option array structure and storage paths

Store all Automatic Page settings for the Panel in the single configured WordPress Option as a nested PHP array. At the Option root, each Automatic Page ID is a top-level settings key (alongside the reserved framework metadata key); within each Page key, the next level is the stable **Component ID**. Section, Page Part, and navigation identifiers are not intermediate settings levels. A Page Part Toggle, when enabled, is stored in a reserved `_page_parts` map within the same Page array, keyed by Page Part ID. This is framework-owned Page Part state, separate from ordinary Component values; the Page Part ID is not an intermediate level in a Component's storage path.

Use this canonical shape:

```php
$option_value = array(
    'general' => array(
        'site_title' => 'Example site',
        'enabled'    => true,
        '_page_parts' => array(
            'identity' => true,
        ),
        'social_links' => array(
            '550e8400-e29b-41d4-a716-446655440000' => array(
                'label' => 'Website',
                'url'   => 'https://example.com',
            ),
            '7c9e6679-7425-40de-944b-e07fc1f90ae7' => array(
                'label' => 'Support',
                'url'   => 'https://support.example.com',
            ),
        ),
    ),
    'appearance' => array(
        'primary_color'   => '#2271b1',
        'secondary_color' => '#ffffff',
    ),
    '__sheyda_panel_meta' => array(
        'schema_version'    => 2,
        'panel_version'     => '1.4.0',
        'framework_version' => '1.0.0',
        'language'          => 'en_US',
        'language_initialized' => true,
    ),
);
```

Storage path rules:

1. A top-level value Component is stored at `{page_id}.{component_id}`.
2. Section and Page Part IDs are not additional path levels. Moving a Component between Page Parts or between a Page Part and the Page root within the same Page must not move or rename its stored value.
3. A nested Component is stored below its structural parent Component, using its own stable Component ID. For example: `general.layout_tab.custom_css`.
4. A Repeater row is stored below its Repeater Component ID using the row's UUIDv4 as the key. A child field is stored below that UUID key, for example `general.social_links.{uuid}.url`.
5. A nested Repeater adds another Repeater ID and UUIDv4 segment at each nesting level.
6. Component IDs must be unique across the entire Page, including nested Component definitions. The same Component ID may be used on a different Page because Page ID is the first storage-path segment.
7. A Component's storage path is derived from Page ID, its ancestor Component IDs, and Repeater row UUIDs. It must not be derived from Section IDs, Page Part IDs, translated labels, HTML `name`, Page Part placement, or display order.

Example of nested Component paths:

```text
general.layout_tab.custom_css
general.social_links.550e8400-e29b-41d4-a716-446655440000.url
general.social_links.550e8400-e29b-41d4-a716-446655440000.options_tab.open_in_new_tab
general.social_links.550e8400-e29b-41d4-a716-446655440000.additional_links.7c9e6679-7425-40de-944b-e07fc1f90ae7.label
```

The order of Repeater rows must be preserved by the order of UUID keys in the stored PHP array. Never convert Repeater rows to numeric indexes for persistent storage. The UUIDv4 itself is the persistent row key and remains unchanged when the row is sorted or moved.

The reserved `__sheyda_panel_meta` key must not be used as a Page ID. The reserved `_page_parts` key must not be used as a Component ID. Any other framework-reserved keys must be excluded from Programmer-defined Page/Component identifiers. Metadata should include the schema version and a language-initialization marker when needed to distinguish an initialized but empty language Option from a language Option that does not exist. Exported user settings must exclude internal metadata unless it is represented in the export's top-level metadata object.

### 8.3. Reading values and defaults

For every Component, resolve the effective value using this order:

1. A saved value exists in the current language's Option: use it, including valid values such as `0`, `false`, `null`, and an empty string where the Component permits them.
2. No saved value exists, but the Programmer explicitly supplied an initial `value`: use that value.
3. Neither saved value nor explicit `value` exists: use the Component's `default` value.
4. If no `default` exists: use the Component type's documented empty value, if one is defined; otherwise use `null`.

Use an explicit existence check such as `array_key_exists()`. Do not use `empty()` to determine whether a saved value exists, because `0`, `false`, and `''` may be valid saved values.

In Automatic Mode the framework resolves the saved Option value and injects it into the common `value` attribute before rendering. In Custom Mode the Programmer supplies the `value` attribute.

### 8.4. Reset behavior

Reset must remove saved values so Components resolve to their defaults again. It must not set every field to an arbitrary empty string or zero.

Support resetting the complete Panel and, where exposed by the API, a Section, Page, Page Part, or individual Component. Reset must only affect the selected scope. Resetting a Section resets its Automatic Pages; Custom Pages are excluded unless the Client explicitly provides a Custom reset callback. Resetting a Page Part resets its child Components and its framework-managed Part Toggle state.

Repeater reset behavior:

- If the Repeater has a non-empty `default` array, recreate exactly the default number of rows and apply each default row's field values. Generate a fresh UUIDv4 key for each recreated row and store the rows under those UUID keys.
- If the Repeater has no default rows or has an empty default array, remove all Repeater rows.
- Do not create placeholder rows solely to satisfy the Repeater `min` value during Reset. The Reset result must follow the defined default exactly.
- When a new row is added after Reset, apply the defaults of its child Components.

Reset must run server-side and must validate the request's Nonce and capability. In Automatic Mode it updates/removes the relevant keys in the single Panel Option and then refreshes generated CSS and relevant caches.

---

## 9. Versioning and Migration

### 9.1. Separate software version from data schema version

The Panel configuration must distinguish:

- `version`: the Client's Panel/plugin/theme release version, such as `1.4.0`.
- `schema_version`: an integer representing the structure of the settings data, such as `2`.
- `framework_version`: the installed Sheyda Panel Framework version.

Do not run a settings migration merely because the Client's software version changed. Run migrations when the settings `schema_version` is older than the Panel's declared target `schema_version`.

Store the current schema version and informational versions in the reserved `__sheyda_panel_meta` key inside the same language-specific Option array.

### 9.2. Migration lifecycle

Before Automatic Mode reads settings for normal rendering or processes a save, the Migration Manager must compare the stored schema version with the Panel's target `schema_version`.

If the stored schema version is lower than the Panel's target `schema_version`:

1. Ask the Panel's Update system for the migration files registered for the required transition.
2. Collect migrations whose source/target range applies to the stored-to-target transition.
3. Sort applicable migrations in ascending target-version order.
4. Run each migration sequentially against an in-memory copy of the settings array.
5. Validate each migration result. It must be an array or a `WP_Error`.
6. Do not overwrite the original Option after each individual migration.
7. Write the fully migrated array to the Option once all required migrations succeed.
8. Update `__sheyda_panel_meta.schema_version` only after all migrations succeed.
9. If a required migration file is missing or a migration fails, keep the original Option unchanged, stop the sequence, and report a diagnostic/admin notice. Do not silently treat the migration as successful.

If the stored schema version is **higher** than the Panel's target `schema_version`, do not assume that the data should simply be downgraded. Ask the Panel's Update system for an explicit migration file that handles the exact newer-to-target transition. If such a file exists and declares that transition, execute it using the same in-memory/atomic-write rules above. If no applicable migration file exists, leave the stored Option unchanged and show an admin notice explaining that the stored settings schema is newer than the installed Panel code. Never perform an automatic destructive downgrade.

The Panel has an Update subsystem alongside its Migration system. The Update subsystem is responsible for discovering/selecting the appropriate update/migration files. The detailed file layout and documentation for this Update subsystem will be supplied separately and must be followed when provided. Until then, expose a clear integration point; do not invent a conflicting update-file convention.

Migration callbacks must be deterministic and should be safe to retry if the final Option write fails.

### 9.3. Registering migrations

A migration is registered against the schema version it produces. Each migration receives the settings array and a context array. It returns the transformed settings array or a `WP_Error`.

Example:

```php
class MyPanelMigrations {

    public static function migrate_to_schema_2( $settings, $context ) {
        if ( isset( $settings['general']['old_title'] ) ) {
            $settings['general']['site_title'] = $settings['general']['old_title'];
            unset( $settings['general']['old_title'] );
        }

        return $settings;
    }
}

$panel->add_migration(
    2,
    array( MyPanelMigrations::class, 'migrate_to_schema_2' )
);
```

The `$context` array should include at least the Panel name, source schema version, target schema version, current language, and current site ID when Multisite is active.

### 9.4. Migration rules

- Migrations are required only for Automatic Mode's stored Option data.
- Custom Mode data migrations are the Client's responsibility. The framework may expose reusable migration helpers, but it must not automatically modify Custom Mode storage.
- A migration must not translate or change stable Component IDs, Names, or storage paths unless that change is explicitly part of the migration.
- If a migration changes a Component path, it must move the old value and remove the obsolete key.
- Missing intermediate migrations must be treated as a migration configuration error when the schema transition requires them.
- Framework-internal compatibility migrations must be kept separate from Client Panel setting migrations.

---

## 10. Component Engine

### 10.1. General behavior

Each Component has common attributes and Component-specific attributes.

Components must always be created/rendered in the page structure. Their visibility, disabled state, and read-only state are controlled by JavaScript after rendering. A condition must not cause the Component definition to be omitted from the DOM.

The Component Engine must:

- Resolve the Component type through the applicable Registry.
- Validate and normalize arguments against the Component Schema.
- Resolve the effective `value` according to the current mode.
- Resolve default values without confusing absent values with valid falsy values.
- Prepare translated presentation attributes through `i18n`.
- Evaluate initial conditions on the server for correct initial state.
- Render the Component through its own class/renderer contract.
- Add a dedicated error container after each field Component. It is hidden by default and is shown when that Component has one or more errors.
- Add the necessary data attributes for JavaScript condition evaluation, Component identity, lazy initialization, and error association.
- Register/collect the Component's local assets.
- Initialize a JavaScript library and store its instance in the Component's DOM data when the Component uses a JavaScript library.

### 10.2. Component Interface

Every Component class must implement the same public contract. The following is a PHP 7.4-compatible example. Do not replace it with PHP 8-only union or `mixed` declarations.

All methods that need runtime information receive a `$context` array. The context is read-only input and must describe the current use of the Component without making the Component responsible for Panel persistence.

```php
namespace Sheyda\Panel\Components;

interface ComponentInterface {

    /**
     * Return the unique registered type name, e.g. "input", "select", "repeater".
     *
     * @return string
     */
    public function get_type(): string;

    /**
     * Return default values for the Component's arguments, not the field's saved value.
     *
     * @return array
     */
    public function get_defaults(): array;

    /**
     * Return the Component schema: supported arguments, data types and constraints.
     *
     * @return array
     */
    public function get_schema(): array;

    /**
     * Return the canonical PHP value type produced/accepted by this Component.
     *
     * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
     * @return string One of: string, integer, number, boolean, array, object, null, none.
     */
    public function get_value_type( array $args = array() ): string;

    /**
     * Render the Component using the resolved common value.
     *
     * @param array $args Normalized Component arguments.
     * @param mixed $value Resolved Component value.
     * @param array $context Runtime Panel/Page/path/parent/row context.
     * @return string HTML markup.
     */
    public function render( array $args, $value, array $context = array() ): string;

    /**
     * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
     *
     * @param mixed $value Raw submitted value.
     * @param array $args Normalized Component arguments.
     * @param array $context Runtime Panel/Page/path/parent/row context.
     * @return mixed|\WP_Error
     */
    public function sanitize( $value, array $args, array $context = array() );

    /**
     * Validate a sanitized value. Return true when valid, otherwise WP_Error.
     *
     * @param mixed $value Sanitized value.
     * @param array $args Normalized Component arguments.
     * @param array $context Runtime Panel/Page/path/parent/row context.
     * @return bool|\WP_Error
     */
    public function validate( $value, array $args, array $context = array() );

    /**
     * Declare local assets needed when this Component is rendered in a Panel/admin page.
     *
     * @param array $context Runtime context.
     * @return array Asset definitions.
     */
    public function get_assets( array $context = array() ): array;

    /**
     * Declare local frontend assets. Only Icon Picker may enqueue frontend icon assets;
     * all other built-in Components must return an empty array.
     *
     * @param array $context Runtime context.
     * @return array Asset definitions.
     */
    public function get_frontend_assets( array $context = array() ): array;

    /**
     * Return data attributes needed by the Component's JavaScript behavior.
     *
     * @param array $args Normalized Component arguments.
     * @param mixed $value Resolved Component value.
     * @param array $context Runtime context.
     * @return array
     */
    public function get_data_attributes( array $args, $value, array $context = array() ): array;

    /**
     * Return normalized CSS rules generated from this Component's value and arguments.
     * Array/structured values must be interpreted here by the owning Component class.
     *
     * @param mixed $value Resolved Component value.
     * @param array $args Normalized Component arguments.
     * @param array $context Runtime Panel/Page/path/language/site context.
     * @return array
     */
    public function get_css_rules( $value, array $args, array $context = array() ): array;
}
```

`AbstractComponent` should implement safe defaults for methods that are optional for a particular Component, while keeping the public interface consistent. For example, a simple Divider returns `none` from `get_value_type()`, empty asset arrays, empty data attributes, and empty CSS rules.

The Component class owns the value's canonical type. The Engine must not guess or infer a value type from rendered HTML. A Component may return a different type based on normalized arguments, such as a Select with `multiple = true` returning `array` and the same Select in single mode returning `string`.

Asset dependencies are declared inside each asset record returned by `get_assets()` or `get_frontend_assets()` (for example, a `dependencies` array of WordPress script/style handles). There is deliberately no `ComponentInterface::get_dependencies()` method. The similarly named `PhpEvaluator::get_dependencies()` is unrelated: it returns Condition-referenced Component paths, not JavaScript/CSS asset handles.

The `$context` array must support, when applicable: Panel name, Page ID, Component ID, full Component path, parent Component path, nesting depth, current Repeater UUIDv4, generated `dom_id`, current language/locale, current site/blog ID, and render mode (`automatic`, `custom`, `standalone`). It must not contain a mutable reference to the Panel Option.

An `AbstractComponent` should implement safe defaults for methods that are optional for a particular Component, while keeping the public interface consistent. For example, a simple Divider may return empty asset arrays and empty CSS rules.

The interface may be extended if an implementation requirement proves necessary, but every added method must have a clear Component-wide responsibility and be documented. Do not add Panel-specific persistence methods to the Component interface.

### 10.3. Component lifecycle

The normal Component lifecycle is:

1. Register: the type is registered in the global or Panel-local Registry.
2. Resolve: the Engine resolves the Component class and its defaults.
3. Normalize: the Engine validates/normalizes its arguments against the schema.
4. Resolve value: Automatic Mode reads from the Option; Custom Mode uses the Programmer-provided `value`.
5. Translate: apply the `i18n` attribute to supported presentation strings.
6. Evaluate initial state: calculate visibility, disabled, and read-only state on the server.
7. Render: the Component converts the common value to its own HTML representation.
8. Collect assets: the Asset Manager collects the local assets required by Components invoked on the current Panel screen; frontend Component assets are restricted to Icon Picker as defined in Section 10.10.
9. Initialize: JavaScript initializes the Component. Heavy Components may initialize lazily.
10. Submission: one shared Panel Submission Processor coordinates the request. Automatic Pages pass through the Component Engine and framework persistence. Custom Pages are not processed by the Component Engine; the Processor only invokes their `save_callback`, and the Programmer reads raw `$_POST` and owns all data handling.

### 10.4. Common value semantics

`value` is one common, framework-level concept for every Component.

- The Component Engine resolves the effective value and supplies it through the `value` argument.
- In Automatic Mode, the saved Option value takes precedence; if no saved value exists, use an explicitly provided initial `value`; otherwise use `default`.
- In Custom Mode, the Programmer supplies the `value` argument.
- Every Component is responsible for converting the common value into its own HTML structure. For example, a DateTime Picker may place the value in a hidden alternate input, while a Select renders selected options.
- Component-specific HTML implementation must not change the framework-level meaning of `value`.
- A Component must not read or write the Panel Option directly.

### 10.5. Component identity, ID, Name, and array mode

Keep the original naming behavior while allowing the shared Panel Form to group every control by Page ID:

- If a Component has no `name` argument but has an `id`, use the `id` as its relative field `name`.
- When a Component is rendered inside a Panel, its HTML `name` must be generated under the framework-owned root `sheyda_panel_submission[pages][{page_id}]`. The Programmer must never provide that full root/Page prefix.
- If a `name` argument is supplied in Panel context, it is a relative field name/path inside that Page payload, not a complete HTML name and not an Option name. The Component Engine maps that submitted relative name back to the registered Component ID and canonical storage path.
- Components that support multiple values use HTML array mode by adding `[]` to the end of the generated relative field `name`, before the framework adds the Panel/Page prefix.
- The Programmer's stable Component `id` and storage path must not be derived from a runtime Repeater row index.
- `id`, relative `name`, generated HTML `name`, and storage identity are distinct concepts internally, even though `id` remains the fallback for a missing `name`.
- Do not translate Component IDs or Names.
- Every Component definition must have a non-empty stable `id`.
- Component IDs must be unique across the entire Page, including direct Page Components, all Page Parts, nested definitions, and framework-reserved Page Part Toggle IDs. Duplicate Programmer-defined IDs on different Pages are allowed.
- If a Component ID is missing or duplicated, show the Page-level admin notice defined in Section 6.5 and prevent the ambiguous definition from being saved/exported/imported until corrected.

The Programmer-defined Component `id` is a logical identity and must not be emitted directly as the HTML `id` when Pages share one document. The Component Renderer must generate a separate, deterministic, document-unique `dom_id` from the Panel identity, Page ID, full nested Component path, and current Repeater UUIDv4 segments. For example:

```text
sheyda-{panel-key}-{page-id}-{component-path-key}
```

The generated `dom_id` must remain stable across renders for the same logical path and Repeater UUID, and must remain unique when the same Component ID is used on different Pages or in different Repeater rows. Use a safe normalized prefix plus a collision-resistant hash of the complete path when necessary. Label `for`, `aria-describedby`, error-container references, data selectors, and JavaScript initialization must use the generated `dom_id`, not the raw logical Component ID. The generated HTML `name` remains a separate concept and follows Section 10.5. CSS Compiler frontend selectors are also separate and must not be derived from `dom_id` automatically.

For standalone Components outside a Panel, generate a unique DOM ID from the caller-supplied instance context plus the Component path; if the caller renders repeated instances with the same logical ID, it must provide a distinct `context['instance_id']` or allow the Renderer to append a request-local unique suffix. Arbitrary HTML controls authored directly by a Custom Page Programmer remain entirely Programmer-owned; the framework does not rewrite their HTML IDs.

For nested Components, the framework generates the complete HTML name from the Page ID, parent Component path, and current runtime context. For Repeater children, the framework inserts the row's persistent UUIDv4 key automatically. The Programmer defines child fields once in the Repeater `fields` array and must not know or manually specify a runtime row index or UUID.

Outside a Panel, standalone Component rendering follows the standalone form/name behavior documented by that Component API; the Panel-specific `sheyda_panel_submission[pages][{page_id}]` prefix is applied only when a Component is rendered as part of a Panel Page.

### 10.6. General Component attributes

The following attributes are common to Components. Names in parentheses are aliases:

- `label` (`title`)
- `default` (default value)
- `subtitle`: shown under the label.
- `description`: shown under the Component.
- `tooltip`: tooltip text.
- `tooltip_icon`: tooltip icon class/name.
- `tooltip_position`: `before_title`, `after_title`, or `description`.
- `classes`: classes applied to the Component element.
- `wrap_classes`: custom CSS classes applied to the Component wrapper.
- `id`: stable logical Component identifier; in Panel context it is not the emitted HTML `id`.
- `name`
- `value`
- `readonly` (boolean)
- `disabled` (boolean)
- `custom_attrs`: safe custom HTML attributes.
- `conditions`: visibility conditions.
- `readonly_conditions`: conditions that make the Component read-only.
- `disabled_conditions`: conditions that disable the Component.
- `selector`: CSS selector controlled by this Component on the frontend.
- `css`: per-instance CSS output mapping/configuration used by the CSS Compiler.
- `css_callback`: optional callback to customize this Component instance's CSS rule generation.
- `sanitize_callback`: optional custom sanitization callback.
- `validation`: built-in validation rules.
- `validation_callback`: optional custom validation callback.
- `i18n`: array of language-specific overrides for presentation attributes.
- `lazy`: whether the Component should use lazy JavaScript initialization when supported. Heavy Components should enable this by default.
- `exportable`: whether this Component's value is included in Export; default true.
- `importable`: whether this Component's value can be changed by Import; default true.
- `searchable`: whether this Component participates in Panel Search; default true, except sensitive fields must never expose their raw values.

`dom_id` is a framework-generated internal HTML identity, not a Programmer-supplied common attribute. The Renderer generates it from Panel/Page/full Component path/Repeater UUID context according to Section 6.5.

`conditions` controls visibility. Disabled and read-only behavior must use their dedicated attributes/conditions. These states are not interchangeable.

### 10.7. Internationalized Component attributes (`i18n`)

Every Component must support a public `i18n` attribute whose value is an array. The Programmer can use it to override the Component's presentation text for a language.

At minimum, support overrides for:

- `label`
- `subtitle`
- `description`
- `tooltip`
- `placeholder`
- Add/Remove button texts
- Notice title/text
- Button labels
- Select/Checkbox/Radio/Button Set option labels
- Repeater title field display text where applicable
- Tab labels

The implementation should support nested option/field labels without changing their stable option values or IDs. The `i18n` attribute overrides only display/presentation data; it must not change Component `id`, `name`, storage path, condition references, or option values.

Example:

```php
array(
    'id'    => 'page_title',
    'type'  => 'text',
    'label' => 'Page title',
    'i18n'  => array(
        'fa_IR' => array(
            'label'       => 'عنوان صفحه',
            'description' => 'عنوان نمایشی صفحه را وارد کنید.',
        ),
        'de_DE' => array(
            'label' => 'Seitentitel',
        ),
    ),
);
```

Resolve each translatable presentation attribute using this exact precedence:

1. `i18n` override for the current locale.
2. The Component's base attribute value.
3. The framework's default value for that presentation attribute.

The `i18n` override is the highest-priority value. The base attribute may already be translated by the Client through WordPress translation functions. Do not add a separate automatic translation step that overrides the explicit precedence above. Do not assume WPML/Polylang automatically translates arbitrary runtime arrays.

### 10.8. Sanitization and Validation

Sanitization and Validation are separate operations and must remain independent.

**Sanitization** converts a raw value to the safe/expected representation for a Component. Every Component must have a default sanitizer appropriate to its type.

**Validation** checks whether the sanitized value is acceptable according to the Component schema and validation rules. Every Component must support built-in validation and an optional custom validation callback.

The page-level `ComponentEngine::process_submission()` pipeline is the server-side data-processing pipeline for **Automatic Pages only**. The Panel Submission Processor invokes it once for each submitted Automatic Page. It is not invoked for Custom Pages. Authentication and Panel-level request parsing happen once before this method is called. The Component Engine must not write an Option or invoke persistence callbacks.

1. Resolve the registered Page's Component definitions and nested Component paths. Reject unknown/unregistered Component IDs and paths.
2. Build the dependency graph from visibility, disabled, and read-only conditions. Resolve Repeater-relative references using the current runtime UUIDv4 context.
3. Detect circular dependencies. If the graph contains a cycle, reject the affected condition configuration, report the involved paths, and do not guess a save state.
4. Topologically order the Components so that condition-controlling fields are processed before the fields that depend on them.
5. Start with the Page's previous values plus resolved defaults for values that do not yet exist. Process submitted Components in dependency order.
6. For each Component, evaluate its server-side visibility, disabled, and read-only states using the already accepted/effective values of its dependencies.
7. If the Component is hidden, disabled, or read-only, preserve its previous value exactly and ignore any submitted replacement. Do not sanitize or validate the attempted replacement for that protected field.
8. If the Component is available for editing and a value was submitted, run the custom `sanitize_callback` when present; otherwise run the Component's default sanitizer.
9. If sanitization returns `WP_Error`, reject that field and report its full Component path. Do not use the invalid submitted value as an input to dependent Conditions; retain the previous/default effective value for dependency evaluation.
10. Run built-in validation rules, then run `validation_callback` when provided.
11. If validation returns `WP_Error` or false, reject that field and report its full path. Do not use the invalid submitted value as an input to dependent Conditions; retain its previous/default effective value.
12. Use the accepted sanitized/validated value as the effective value for all subsequent dependent Components.
13. Return the complete processed Page value tree, preserve protected previous values, and retain persistent Repeater UUIDv4 keys/order. The Panel Submission Processor decides whether/how this result is persisted according to the Page type.

For Automatic Pages, PHP Condition evaluation is authoritative for save decisions. JavaScript provides immediate UI feedback and must implement the same normalized Condition semantics. For Custom Pages, JavaScript Conditions still control the UI, but the framework does not make server-side save decisions; the Programmer owns those decisions and may optionally call the PHP Condition Evaluator.

A custom `sanitize_callback` replaces the default sanitizer for that Component. It must follow this contract:

```php
/**
 * @param mixed $value Raw submitted value.
 * @param array $args Component arguments.
 * @param array $context Panel/page/component context.
 * @return mixed|WP_Error Sanitized value or an error.
 */
function my_sanitize_callback( $value, $args, $context ) {
    // Sanitize and return the value, or return new WP_Error(...).
    return $value;
}
```

The callback must not echo output, terminate the request, or update the Panel Option directly.

The custom validation callback follows this contract:

```php
/**
 * @param mixed $value Sanitized value.
 * @param array $args Component arguments.
 * @param array $context Panel/page/component context.
 * @return true|WP_Error True when valid, otherwise an error.
 */
function my_validation_callback( $value, $args, $context ) {
    if ( ! is_string( $value ) ) {
        return new WP_Error( 'invalid_value', 'The value must be a string.' );
    }

    return true;
}
```

The custom validation callback supplements the Component's mandatory structural/type/security checks. A custom callback must not accidentally disable core validation. If a Component supports a deliberate validation mode that replaces optional business rules, that mode must not bypass required security and data-integrity checks.

The validation system must support rules such as `required`, `numeric`, `integer`, `string`, `email`, `url`, `min`, `max`, `min_length`, `max_length`, allowed values, and Component-specific constraints where applicable.

### 10.9. Component errors

After every field Component, render a dedicated error area. It must be hidden by default and become visible only when there are errors for that Component.

Errors must be associated with stable Component IDs/paths, including nested Repeater paths. AJAX responses must identify the field path so JavaScript can show the error in the correct row and field.

Do not expose stack traces, file paths, secrets, or internal exception details to ordinary Users.

### 10.10. Component assets and dependencies

All framework Component libraries must be included locally in the framework distribution. Do not load libraries from CDN or external URLs.

Each Component declares its local admin/Panel assets through `get_assets()`. Each returned asset record contains its handle, local source or WordPress core handle, version, asset type, and its own `dependencies` array of script/style handles. Frontend icon assets, when allowed, are declared through `get_frontend_assets()` using the same asset-record structure. WordPress core assets (for example, the WordPress editor) may be enqueued using WordPress core handles. Asset-file dependencies belong to these asset records; they are not declared through a separate ComponentInterface method.

Asset loading scope:

- When a Component is rendered/invoked on a Panel screen, its required admin/Panel assets must be collected and loaded for that Panel screen only.
- Because Automatic Mode renders all Pages and their Components in the Panel DOM, assets required by Components on those Pages may be collected for that Panel screen even when the Page is not currently active. Heavy library initialization remains lazy as described in Section 10.11.
- Do not enqueue Component admin assets on unrelated WordPress admin screens.
- On the public frontend, only the Icon Picker may enqueue icon-library assets, and only when its `enqueue_frontend` attribute is true. All other built-in Component assets are admin/Panel-only and must return an empty frontend asset list.
- The CSS file generated by the CSS Compiler is a separate Panel output asset and is enqueued on the frontend only when the Client's frontend integration requests/uses that Panel's generated CSS.

The Asset Manager must:

1. Collect all asset declarations needed for the current screen before registering/enqueueing them.
2. De-duplicate identical handles and identical local sources.
3. For the same Handle and same Source, select the newest declared version using PHP `version_compare()` semantics before the asset is added to the WordPress queue.
4. If the same Handle is declared with different Sources, report an asset-handle conflict in Debug Mode/admin diagnostics. Do not silently replace one file with another.
5. If different Handles refer to the same normalized local Source, prevent loading the same physical file more than once where possible. Keep an alias map from requested handles to the selected canonical handle so dependencies referring to an alias continue to resolve.
6. If the same source is requested using different version values, select the newest version before enqueueing. If the source is already printed and cannot safely be replaced during the current request, do not attempt a late replacement; report the conflict.
7. Respect local dependency ordering and enqueue every physical asset only once per page.
8. Reject external URLs for framework-supplied third-party dependencies. Only bundled local files and WordPress core registered handles are permitted.

The default asset definition must include a unique handle, local file path/URL or WordPress core handle, version, and dependency handles. Asset registration must be resolved centrally; individual Component classes must not directly call `wp_enqueue_script()` or `wp_enqueue_style()`.

### 10.11. Lazy initialization

Heavy Components such as Ace Editor, Coloris, Select2, Date/Time Picker, Dropzone, and `wp_editor` must support lazy initialization where technically possible.

- Render the Component's required HTML/data configuration immediately so the Component exists in the DOM.
- Do not instantiate a heavy JavaScript library until the Component is visible, its containing Page/Tab/Repeater row becomes active, or the user interacts with it.
- Store the created JavaScript instance in the Component element's data so it can be retrieved and destroyed safely.
- Prevent duplicate initialization when a Page is revisited or a Repeater row is moved.
- Initialize newly added Repeater rows after their HTML is inserted.
- Destroy/release instances when a Repeater row is removed, where the library supports destruction.
- If a heavy library's local script can be loaded on demand, load it from the bundled local framework asset; never use a remote URL.

### 10.12. Nested Components

The Component Engine must support nested Components. Structural Components such as Repeater, Tab, Notice buttons, and future groups may contain child Components.

Nested Components must use the same Component Registry, schema, default resolution, rendering, validation, sanitization, condition, and asset systems as top-level Components.

Do not create a separate rendering or validation implementation for Repeater child fields.

Nested structures must support multiple nesting levels where the parent Component permits them. The engine must maintain a render context containing the parent path, current Repeater row identity, nesting level, and current values.

### 10.13. Repeater field names, persistent UUIDv4 row identity, and storage

A Programmer declares Repeater child fields once in the `fields` array. The Programmer does not know how many rows a User will create and must not specify runtime indexes or row identities manually.

Every Repeater row must have one UUIDv4 identity. The UUIDv4 is generated by JavaScript when the User adds a row. The exact same UUID string is submitted to PHP and stored as the key of that row. PHP must not regenerate, reformat, sanitize, or validate the UUID string. It is an opaque persistent row identifier used for storage, sorting, moving, and nested path resolution.

For rows that are already stored, render the stored UUID key unchanged. For rows created from a Repeater default before they have ever been saved, the framework may generate their initial UUIDv4 during server rendering; after Reset or the first successful save, that UUID is stored and reused. A newly added row in the browser must always receive its UUIDv4 in JavaScript before its child field names are generated.

Use the UUID as a path segment before any final HTML array-mode suffix. Examples:

```text
items[550e8400-e29b-41d4-a716-446655440000][title]
items[550e8400-e29b-41d4-a716-446655440000][tags][]
items[7c9e6679-7425-40de-944b-e07fc1f90ae7][title]
```

Persistent Option representation:

```php
'social_links' => array(
    '550e8400-e29b-41d4-a716-446655440000' => array(
        'title' => 'Website',
        'url'   => 'https://example.com',
    ),
    '7c9e6679-7425-40de-944b-e07fc1f90ae7' => array(
        'title' => 'Support',
        'url'   => 'https://support.example.com',
    ),
),
```

The UUID string is the persistent row key. Do not convert rows to numeric indexes before saving. Preserve the UUID keys and the visible row order when saving and exporting. The order of keys in the PHP array must match the visible order. When rows are sorted or moved with Swapy, keep their UUIDs unchanged and submit the updated ordered UUID list so PHP can rebuild the array in that exact order.

Do not run UUID-format validation, UUID sanitization, UUID regeneration, or UUID normalization in PHP. The framework still validates the submitted Component paths and registered child definitions; this is separate from validating the UUID format. Use the exact UUID string received for a row as its key.

When a row is duplicated, generate a new UUIDv4 for the duplicate; never copy the source row's UUID. When a row is removed, remove its UUID key and child values. Nested Repeaters follow the same rule independently at each nesting level.

### 10.14. Path-based field addressing and Repeater Conditions

Conditions and errors must use a path-based field addressing system. The Programmer must never need to know the runtime numeric index or UUID of a Repeater row.

Use two path forms:

- **Absolute path**: refers to a field elsewhere in the Panel, for example `settings.enabled` or `settings.mode`.
- **Relative path**: refers to a field in the current Repeater row, for example `@sibling.enabled` or `@current.enabled`.

For nested Repeaters, support relative parent scopes such as `@parent.enabled` and nested current-row scopes. The exact token grammar must be consistent and documented.

At render/initialization time, each Repeater row receives its persistent UUIDv4. The Component Engine resolves relative paths against the current row's runtime context and converts them to the concrete DOM/storage-path identity. The Programmer writes a condition once in the Repeater field definition; it automatically works for every row the User adds. The Programmer must not provide a row index or UUID in a condition definition.

For cases that intentionally target all rows, support a wildcard path such as `settings.items.*.enabled`. Wildcards must be evaluated within the current Panel data and must not be interpreted as arbitrary user-supplied paths.

The same path resolver must be used by:

- JavaScript condition evaluation.
- PHP server-side condition evaluation.
- Validation error mapping.
- Repeater nested value extraction and UUID-key preservation.
- Search result navigation where applicable.

### 10.15. Repeater sorting and movement

Repeater rows must support drag-and-drop reordering and movement using the **Swapy JavaScript library**.

- Include the required Swapy files locally in the framework; do not load them externally.
- Preserve the row's UUID when it is moved.
- Update the hidden ordered UUID list after every rearrangement.
- Preserve the Repeater rows as an associative array keyed by their persistent UUIDv4 values, and ensure the key iteration order follows the visible order.
- Do not duplicate or reinitialize nested Component instances just because a row moved.
- Keep keyboard-accessible alternatives for reordering where possible.
- Respect the Repeater's `min` and `max` constraints for add/remove operations, except that Reset follows the exact default behavior defined in Section 8.4.

---

## 11. Conditions and Availability

The Condition system is a shared Component capability. It must work for framework-rendered Components in both Automatic and Custom Pages. It consists of one normalized Condition definition format, a JavaScript evaluator for interactive UI behavior, and a pure PHP Evaluator for server-side evaluation. Automatic Pages use PHP evaluation automatically during their server-side processing. Custom Pages use the JavaScript evaluator automatically, while PHP evaluation is an optional API that the Programmer may invoke manually.

The Condition system must never take ownership of Custom Page values or persistence. For every framework-rendered Component, the same Condition definition is used by the automatic JavaScript evaluator in both Page types. The PHP evaluator is automatically used by the Framework for Automatic Page operations and is only called in Custom Pages when the Programmer explicitly invokes its public API.

### 11.1. Separate Visibility from Availability

A Component always remains registered and present in the page DOM. Its state is controlled by three independent Condition channels:

- **Visibility Condition**: determines whether the Component is shown or hidden. Use `conditions`.
- **Disabled Condition**: determines whether the Component is disabled/non-interactive. Use `disabled_conditions`.
- **Read-only Condition**: determines whether the Component is visible but not editable. Use `readonly_conditions`.

For all three channels, a Condition that evaluates to `true` activates that channel's state: `conditions => true` makes the Component visible; `disabled_conditions => true` makes it disabled; and `readonly_conditions => true` makes it read-only. A false result does not cancel a static or inherited state from a parent/Page Part. Each channel is evaluated independently before the final combined state is calculated.

Static attributes are also supported:

- `disabled => true|false`
- `readonly => true|false`

The combined Component state must expose at least:

```php
array(
    'visible'  => true,
    'disabled' => false,
    'readonly' => false,
    'editable' => true,
    'protected' => false,
);
```

State combination rules:

1. `visible` is the result of `conditions`; if no `conditions` are defined, it defaults to `true`.
2. `disabled` is `true` when the static `disabled` attribute is true, or `disabled_conditions` evaluates to true, or an inherited structural parent state is disabled.
3. `readonly` is `true` when the static `readonly` attribute is true, or `readonly_conditions` evaluates to true, or an inherited structural parent state is read-only.
4. Inherited visibility is combined with the Component's own visibility using logical AND.
5. `editable` is true only when `visible` is true and both `disabled` and `readonly` are false.
6. `protected` is the inverse of `editable`; it is a convenient state indicator, not a substitute for the individual `visible`, `disabled`, and `readonly` results.
7. A hidden Component is not automatically assigned `disabled` or `readonly`; these remain independent state dimensions. A consumer that wants to preserve data must treat hidden, disabled, and read-only as protected states.
8. A Component must not be removed from the DOM or registry because any Condition is false. JavaScript changes its visibility/interaction state only.

For Automatic Pages, the server uses these states to preserve the previous value of hidden, disabled, and read-only Components. A false Page Part Visibility Condition is supplied to descendant Components as inherited `visible = false`, so their previous values are preserved. A Section or Page navigation Condition is never supplied as inherited Component state and never causes Component value preservation or omission. For Custom Pages, the framework's JavaScript applies the UI state, but the Programmer decides how the posted value is handled. The Programmer may call the PHP Evaluator to reproduce Component/Page Part state decisions on the server.

### 11.2. Supported operators and exact semantics

The Condition Engine must support the following operators:

| Operator | Meaning |
|---|---|
| `==` | Framework-normalized non-strict equality |
| `!=` | Inverse of framework-normalized non-strict equality |
| `===` | Strict equality: same canonical data type and same value |
| `!==` | Inverse of strict equality |
| `>` | Greater than; both values must be numeric |
| `>=` | Greater than or equal; both values must be numeric |
| `<` | Less than; both values must be numeric |
| `<=` | Less than or equal; both values must be numeric |
| `contains` | For strings, case-sensitive substring search; for arrays, strict membership in the array values |
| `not_contains` | Inverse of `contains` for a defined string/array value |
| `in` | The current value strictly matches at least one member of the supplied array |
| `not_in` | The current value strictly matches none of the supplied array members |
| `empty` | An existing value is `null`, an empty string, a whitespace-only string, or an empty array |
| `not_empty` | An existing value is not empty under the rules above |
| `is_null` | The path exists and its value is exactly `null` |
| `is_set` | The referenced path exists, even if its value is `null`, `false`, `0`, or an empty string |

Cross-language consistency is mandatory. Do not use PHP's native loose comparison or `empty()` directly as the complete implementation because PHP and JavaScript differ in coercion behavior and `0`/`false` may be valid values.

Canonical comparison rules:

- The evaluator works with canonical PHP values: booleans, integers, floats, strings, arrays, and `null`. It does not sanitize or coerce raw form input.
- `===` and `!==` compare both type and value recursively for arrays.
- `==` and `!=` use the framework's normalized scalar equality: numeric values and numeric strings compare by numeric value; booleans compare only to booleans; strings compare exactly and case-sensitively; `null` compares only with `null`; arrays compare recursively using normalized equality.
- Relational operators (`>`, `>=`, `<`, `<=`) accept only numeric operands. A non-numeric operand is a configuration/evaluation error, not a guessed string comparison.
- `contains` on strings is case-sensitive. On arrays it searches values, not keys, using strict canonical equality.
- `in` and `not_in` require the right-hand `value` to be an array. Membership uses strict canonical equality.
- `0` and `false` are not empty. Missing paths are not the same as explicit `null`.
- If a path is missing, `is_set` returns false. All other operators return false for a missing path; a missing path does not satisfy `is_null` or `empty`.

For raw HTML form values, the Programmer must normalize types before calling the PHP Evaluator. For example, convert a posted toggle value such as `'1'` into boolean `true`, and convert numeric text to an integer/float when the definition expects a numeric value. The PHP Evaluator intentionally does not call `wp_unslash()`, sanitize values, read `$_POST`, or infer Component types from HTML.

### 11.3. AND, OR, and nested groups

The Condition Engine must support:

- AND groups.
- OR groups.
- Nested AND/OR groups in any valid combination.
- Multiple conditions in the same group.
- Recursive group evaluation.
- Empty groups only when explicitly permitted by schema; otherwise reject them as malformed.

Canonical group format:

```php
array(
    'relation'   => 'AND',
    'conditions' => array(
        array(
            'name'     => 'connection_enabled',
            'operator' => '===',
            'value'    => true,
        ),
        array(
            'relation'   => 'OR',
            'conditions' => array(
                array(
                    'name'     => 'mode',
                    'operator' => '===',
                    'value'    => 'custom',
                ),
                array(
                    'name'     => 'status',
                    'operator' => 'in',
                    'value'    => array( 'active', 'pending' ),
                ),
            ),
        ),
    ),
);
```

The `relation` value must be exactly `AND` or `OR`. Every leaf condition must provide a valid path in `name`, a supported `operator`, and the required `value` shape. For `empty`, `not_empty`, `is_null`, and `is_set`, `value` is not required and must be ignored if supplied. Invalid relations, operators, path forms, or operand types must be reported; they must not be silently treated as false.

Optional wildcard matching is supported for paths that intentionally address multiple values. A leaf may define `quantifier => 'any'` or `quantifier => 'all'`; default is `any`. For wildcard paths, `any` succeeds when at least one resolved value satisfies the operator; `all` succeeds only when at least one value is resolved and every resolved value satisfies the operator. A wildcard resolving to zero values returns false for both quantifiers. `quantifier` is not needed for a non-wildcard path.

### 11.4. Path resolution and Repeater context

All Conditions use the same Path Resolver in PHP and JavaScript. A Condition's `name` must resolve against the value tree supplied to that evaluator and its runtime context.

Supported path forms:

- **Page-root path**: `connection_enabled`, `appearance.primary_color`, or `rules.<uuid>.enabled`.
- **Current Repeater row**: `@current.enabled`.
- **Current row sibling**: `@sibling.enabled`.
- **Parent Repeater row**: `@parent.enabled`.
- **Nested parent scope**: `@parent.parent.enabled` where valid in the current nested Repeater depth.
- **Wildcard path**: `rules.*.enabled` or another registered Page-root/relative path pattern.
- **Panel-scoped navigation path**: `@page.{page_id}.{component_path}` (for example, `@page.general.enabled` or `@page.appearance.colors.primary`). This form is reserved for Section and Page navigation Conditions, which may depend on live values from Components on any Page. It resolves against the specified Page's registered Component/value namespace. For a Repeater on that Page, wildcard or runtime UUID segments may be used as appropriate. It must not be used to change the scope of a normal Component Condition; normal Component Conditions remain Page-root/current-row scoped.

The Programmer must not supply a runtime numeric Repeater index or UUID. The Component Engine and Path Resolver receive the runtime UUIDv4 row context and resolve relative paths automatically. A Custom Page Programmer calling the PHP Evaluator must supply the current row's UUID and path in `$context` when evaluating a nested Component.

Recommended runtime context structure:

```php
array(
    'page_id'        => 'connection',
    'component_id'   => 'api_url',
    'component_path' => array( 'rules', '550e8400-e29b-41d4-a716-446655440000', 'target' ),
    'repeater'       => array(
        'path' => array( 'rules' ),
        'uuid' => '550e8400-e29b-41d4-a716-446655440000',
    ),
    'parent_repeaters' => array(),
    'inherited_state' => array(
        'visible'  => true,
        'disabled' => false,
        'readonly' => false,
    ),
);
```

For a sibling reference, the resolver uses the current Repeater row's value array, not the whole Page tree. For an absolute Page-root path, it uses the Page value tree. The resolver must never interpret a submitted path as an arbitrary PHP property, class, file, or function name; paths are data keys only. Section/Page navigation Conditions use the same operator and value semantics but resolve `@page.{page_id}...` paths from the shared Panel's live Component registry/DOM values. The JavaScript evaluator must read values from inactive or visually hidden Page containers, Page Parts, and Components as well; visual hiding does not make a registered control's current value unavailable to navigation Conditions. For PHP evaluation of a Panel-scoped `@page` path, the caller must explicitly supply a Panel-shaped value map containing `pages[page_id]`; the pure Evaluator must never load these values itself. Arbitrary HTML controls participate only if their Programmer explicitly registers/binds them through the documented JavaScript integration API or includes them in the PHP value map supplied by the caller.

### 11.5. Circular dependency detection and dependency analysis

The framework must build a directed dependency graph for all registered Components and all three Condition channels (`conditions`, `disabled_conditions`, `readonly_conditions`). A dependency edge means that the state of Component A depends on the value of Component B.

Detect:

- Direct self-dependency.
- Two-Component cycles.
- Longer cycles through multiple Components.
- Cycles inside nested Repeater scopes where the same relative dependency forms a cycle.
- References to an invalid or unregistered Component in a registered Component definition.

The dependency analyzer must expose a stable topological order where possible. When a cycle exists, return `WP_Error` with code `circular_condition_dependency` and structured data listing the affected Component IDs/paths and cycle chain(s). Do not silently choose a value, disable the condition, or start an unbounded JavaScript update loop.

The framework must statically analyze registered Component Condition definitions for both Page types so that a circular definition cannot create an unstable browser update loop. Section/Page navigation Conditions must also have their referenced `@page.{page_id}...` paths checked against registered definitions (or explicitly registered custom-control bindings); unresolved references produce a configuration diagnostic and the affected navigation Condition is not initialized. Section/Page navigation Conditions are not Component-state nodes in the Component dependency graph because their result never propagates into Component visibility, disabled/read-only state, or save eligibility. For a Custom Page, a Component Condition cycle/definition issue is reported as a Page/Component admin diagnostic and the invalid cyclic Condition binding must not be initialized in JavaScript; this diagnostic does not process or reject Custom Page submitted values. The Programmer may also call the dependency analyzer manually. For Automatic Pages, the framework uses the valid Component dependency graph to order server-side state evaluation and Component processing.

### 11.6. JavaScript Condition Evaluator

The JavaScript Condition Evaluator is initialized automatically for every framework-rendered Component in both Automatic and Custom Pages when that Component defines one or more Condition channels. The same evaluator infrastructure must also register and evaluate Section/Page navigation Condition targets using Panel-scoped `@page.{page_id}.{component_path}` references; navigation targets update only their own navigation items and outer content containers, never the state of descendant Page Components.

It must:

- Evaluate `conditions`, `disabled_conditions`, and `readonly_conditions` independently.
- Apply static `disabled` and `readonly` flags together with their dynamic Conditions.
- Apply `readonly` using the native read-only capability of the specific control where supported. For controls that do not support a native read-only attribute, use the Component-specific non-editable interaction treatment while keeping the control's value available to the form. Do not silently convert read-only to disabled because their submission semantics differ.
- Recalculate dependent Component states whenever a referenced value changes.
- Recalculate Section/Page navigation targets whenever any referenced Panel-scoped Page value changes, including values on inactive Pages; navigation Conditions must not disable controls or change their submission behavior.
- Support AND, OR, arbitrary valid nesting, every operator in Section 11.2, the same missing-value semantics, and the same wildcard quantifiers as PHP.
- Resolve Page-root, sibling, current-row, parent-row, and nested Repeater paths through the shared runtime context. Resolve Panel-scoped `@page.{page_id}.{component_path}` paths for Section/Page navigation targets through the Panel-wide live value registry; this path form must not alter the scope of normal Component Conditions.
- Update UI state without removing Components from the DOM.
- Re-evaluate after a new Repeater row is inserted, a row is moved, a Tab becomes active, a Page is opened, or a lazy Component is initialized.
- Avoid duplicate event handlers and infinite update loops.
- Provide a public, documented way for the framework's renderer to register a Component's Condition definition and its resolved DOM identity.
- Provide a corresponding registration mechanism for Section/Page navigation Condition targets, including target type, target ID, normalized definition, and referenced Page paths.

For a Custom Page, these JavaScript behaviors are automatic for Components rendered through the framework's Component API. The Programmer does not need to write custom JavaScript merely to make the built-in Component Conditions work. A registered Page Part's `condition` also controls the visibility of its complete container and contributes inherited visibility to its descendant framework Components. Section/Page navigation Conditions are separate: they hide only the outer Section/Page navigation and content containers and must not alter descendant Component state or form submission. Arbitrary non-framework HTML controls are not automatically part of the Component Condition graph unless the Programmer explicitly registers/binds them through a documented JavaScript integration API.

### 11.7. PHP Condition Evaluator — public, pure API

The framework must provide a PHP Condition Evaluator under the `Sheyda\Panel\Condition` namespace. Its canonical class name is:

```php
\Sheyda\Panel\Condition\PhpEvaluator
```

This class is a reusable, side-effect-free evaluator. It must not depend on a Panel instance, WordPress Options, a database connection, `$_POST`, a current User, or the global request. It evaluates only the Condition definition, the caller-supplied values, and the caller-supplied context.

The PHP Evaluator is used internally by Automatic Page rendering/submission processing. In Custom Pages, its use is optional and explicitly controlled by the Programmer. It may also be used in standalone Forms or other Framework integrations. The Evaluator accepts any caller-supplied value array, so a Custom Page Programmer may evaluate Conditions for framework Components, Repeater child Components, or Programmer-defined HTML fields. For ordinary HTML fields, the Programmer supplies the field's Condition definition and canonical value map; no field registration or storage integration is implied.

#### 11.7.1. Public methods and contracts

All methods must use PHP 7.4-compatible signatures and return documented arrays/booleans or `WP_Error`.

| Method | Signature | Purpose | Return |
|---|---|---|---|
| `validate_definition()` | `validate_definition( $definition )` | Validate one Condition tree's shape, operators, groups, path syntax, and operand types | `true` or `WP_Error` |
| `get_dependencies()` | `get_dependencies( $definition, $context = array() )` | Return the stable Component paths referenced by one Condition tree | Array of paths or `WP_Error` |
| `analyze_dependencies()` | `analyze_dependencies( $component_definitions, $context = array() )` | Build the graph for all three Condition channels and detect cycles | Analysis array or `WP_Error` |
| `evaluate()` | `evaluate( $definition, $values, $context = array() )` | Evaluate a single Condition tree | Boolean or `WP_Error` |
| `get_component_state()` | `get_component_state( $component_args, $values, $context = array() )` | Evaluate Visibility, Disabled, and Read-only state for one Component | State array or `WP_Error` |
| `get_components_states()` | `get_components_states( $component_definitions, $values, $context = array() )` | Evaluate states for a tree/list of Components, including nested Component context | Component-path-keyed state map or `WP_Error` |

Canonical PHP 7.4-compatible static API:

```php
$result = \Sheyda\Panel\Condition\PhpEvaluator::evaluate(
    $condition_definition,
    $values,
    $context
);

$state = \Sheyda\Panel\Condition\PhpEvaluator::get_component_state(
    $component_args,
    $values,
    $context
);
```

Static public methods are intentional. Do not add a Service Container or require the Programmer to construct a hidden evaluator service. The class can internally delegate to the shared Path Resolver and Dependency Analyzer.

#### 11.7.2. `evaluate()` contract

```php
/**
 * @param array $definition Normalized Condition group/leaf definition.
 * @param array $values Caller-supplied canonical values.
 * @param array $context Optional Page/Component/Repeater path context.
 * @return bool|WP_Error Condition result or an evaluation/configuration error.
 */
public static function evaluate( $definition, $values, $context = array() );
```

- `true` means the Condition matched; `false` means it did not match.
- `WP_Error` means the definition is malformed, an operator has incompatible operands, a path expression is invalid, or an evaluation cannot be completed safely.
- A missing value path is not an error by itself; it is handled using the exact semantics in Section 11.2 (`is_set` returns false and all other operators return false).
- The method does not modify `$values` or `$context`.
- It does not read `$_POST`, call `wp_unslash()`, sanitize, validate business data, write a database value, preserve previous values, or alter a Component's UI.
- The caller must pass canonical values. The Evaluator never guesses whether a string such as `'1'` should mean boolean `true`; type normalization is the caller's responsibility.

#### 11.7.3. `get_component_state()` contract

The Component arguments must contain zero or more of:

- `conditions`: Visibility Condition.
- `disabled`: Static Disabled flag.
- `disabled_conditions`: Dynamic Disabled Condition.
- `readonly`: Static Read-only flag.
- `readonly_conditions`: Dynamic Read-only Condition.

The method returns:

```php
array(
    'visible'   => true,
    'disabled'  => false,
    'readonly'  => false,
    'editable'  => true,
    'protected' => false,
);
```

Rules:

- No Visibility Condition means `visible = true`.
- A false Visibility Condition means `visible = false`.
- `disabled` is the logical OR of the static `disabled` attribute, the result of `disabled_conditions`, and inherited disabled state.
- `readonly` is the logical OR of the static `readonly` attribute, the result of `readonly_conditions`, and inherited read-only state.
- Inherited visibility is combined with local visibility using logical AND.
- `editable = visible && !disabled && !readonly`.
- `protected = !editable`.
- The state dimensions remain independent; the method must not rewrite the Component arguments or the supplied values.
- A malformed Condition returns `WP_Error`; it must not silently fall back to an editable state. Circular dependencies are detected by `analyze_dependencies()` or `get_components_states()` when the complete relevant definition tree is available, and return `WP_Error` with the affected paths.
- When context is available, every `WP_Error` returned by the Evaluator must include structured error data: `page_id` (if known), `component_id` (if known), `component_path` (if known), `condition_channel` (`visibility`, `disabled`, or `readonly` when applicable), `operator` (when applicable), `referenced_path` (when applicable), and a machine-readable `reason`. Do not include submitted secret values in error messages or error data.

#### 11.7.4. `analyze_dependencies()` contract

The method receives the complete relevant Component definition tree, including nested Repeater/Tab children and their three Condition channels. On success it returns a structure like:

```php
array(
    'valid' => true,
    'order' => array(
        'connection_enabled',
        'api_url',
        'api_key',
    ),
    'dependencies' => array(
        'api_url' => array( 'connection_enabled' ),
        'api_key' => array( 'connection_enabled', 'api_url' ),
    ),
    'cycles' => array(),
);
```

If a cycle is detected, return `WP_Error( 'circular_condition_dependency', ... )` and include the affected field paths and cycle chain(s) in the error data. The `order` is a topological evaluation order. Repeater child-relative dependencies are analyzed per structural scope; runtime UUIDs are resolved at evaluation time, not hardcoded in the static graph.

#### 11.7.5. `get_components_states()` contract

This method recursively evaluates registered Component definitions and returns a map keyed by canonical Component path. A top-level Page Component is keyed by its stable Component ID; nested Components use their ancestor Component IDs and, for Repeater children, the persistent UUIDv4 row key (for example `rules.<uuid>.target`). Each entry uses the state shape from `get_component_state()`. It must automatically establish nested Component and Repeater context. A caller evaluating only one Repeater row may pass that row's values plus the row context; the method must not require the Programmer to construct a numeric index.

The method is a calculation helper only. It does not process or store submitted data, preserve old values, or render HTML. For Custom Pages, a Programmer may call it from `save_callback` or any other Client-controlled PHP code, but must decide which values to pass and what to do with the returned states. The framework never calls it automatically for Custom Page submission data.

### 11.8. Use of the PHP Evaluator in Automatic Pages

Automatic Page rendering and submission processing must use the PHP Evaluator internally:

- On initial render, evaluate the registered Component definitions against resolved Automatic Page values/defaults to produce the correct initial Visibility, Disabled, and Read-only state.
- During Page traversal, evaluate each Page Part `condition` against the current Automatic Page value tree. Pass the result as inherited `visible` state to every descendant Component. Evaluate the Page Part Toggle separately; when it is off, pass inherited `disabled = true` to its descendants.
- During save, evaluate all three Component state channels using the dependency graph and accepted/effective values in dependency order, including the inherited Page Part state. Section/Page navigation Conditions are not evaluated as save guards and must not affect this pipeline.
- If `visible` is false, `disabled` is true, or `readonly` is true, preserve the previously stored value exactly and ignore the attempted submitted replacement.
- If a controlling submitted value fails Sanitization or Validation, do not use the invalid attempted value to evaluate dependent Components; use the previous/default effective value instead.
- Report field-specific errors with Page ID, Component ID, full path (including Repeater UUID), and a human-readable reason.

The Automatic Page Component Engine may call `get_component_state()` internally for each Component. It must not implement a second set of operator semantics separate from `PhpEvaluator`.

### 11.9. Optional use of the PHP Evaluator in Custom Pages

Custom Pages automatically receive the JavaScript Condition behavior for framework-rendered Components, but the framework does not run PHP Conditions during Custom Page saving. The Programmer decides whether server-side Condition enforcement is needed and which Components require it.

A Custom Page Programmer can use the Evaluator inside its own `save_callback`:

```php
<?php

use Sheyda\Panel\Condition\PhpEvaluator;

function my_plugin_save_connection_page( $panel, $page, $save_context ) {
    $request = isset( $_POST['sheyda_panel_submission'] ) && is_array( $_POST['sheyda_panel_submission'] )
        ? wp_unslash( $_POST['sheyda_panel_submission'] )
        : array();

    $page_id = $page->get_id();
    $posted = isset( $request['pages'][ $page_id ] ) && is_array( $request['pages'][ $page_id ] )
        ? $request['pages'][ $page_id ]
        : array();

    // Programmer normalizes raw HTML values. The Evaluator never normalizes $_POST.
    $values = array(
        'api_enabled' => isset( $posted['api_enabled'] ) && '1' === (string) $posted['api_enabled'],
        'api_url'     => isset( $posted['api_url'] ) ? (string) $posted['api_url'] : '',
        'api_key'     => isset( $posted['api_key'] ) ? (string) $posted['api_key'] : '',
    );

    $api_url_definition = $page->get_component_definition( 'api_url' )->get_args();
    $api_url_state = PhpEvaluator::get_component_state(
        $api_url_definition,
        $values,
        array(
            'page_id'        => $page_id,
            'component_id'   => 'api_url',
            'component_path' => array( 'api_url' ),
        )
    );

    if ( is_wp_error( $api_url_state ) ) {
        return $api_url_state;
    }

    $previous = get_option( 'my_plugin_connection_settings', array() );
    $previous = is_array( $previous ) ? $previous : array();
    $next = $previous;

    // Preserve the old value when hidden, disabled, or read-only.
    if ( $api_url_state['editable'] ) {
        $sanitized_url = esc_url_raw( $values['api_url'] );
        if ( '' !== $sanitized_url && ! wp_http_validate_url( $sanitized_url ) ) {
            return new WP_Error(
                'invalid_api_url',
                __( 'The API URL is invalid.', 'my-plugin' ),
                array(
                    'page_id'      => $page_id,
                    'component_id' => 'api_url',
                    'field_path'   => 'api_url',
                    'reason'       => 'invalid_url_format',
                )
            );
        }
        $next['api_url'] = $sanitized_url;
    }

    // The Programmer independently decides how to handle api_enabled/api_key and other fields.
    $next['api_enabled'] = $values['api_enabled'];
    if ( $values['api_enabled'] && $api_url_state['editable'] ) {
        $next['api_key'] = sanitize_text_field( $values['api_key'] );
    }

    if ( $previous === $next ) {
        return true;
    }

    if ( update_option( 'my_plugin_connection_settings', $next, false ) ) {
        return true;
    }

    if ( get_option( 'my_plugin_connection_settings', array() ) === $next ) {
        return true;
    }

    return new WP_Error( 'custom_connection_save_failed', __( 'Could not save connection settings.', 'my-plugin' ) );
}
```

The example deliberately demonstrates that:

- The Programmer extracts the raw Custom Page payload from `$_POST`.
- The Programmer converts raw posted values to canonical PHP types before evaluation.
- The Programmer explicitly chooses the `api_url` Component definition and evaluates its Visibility/Disabled/Read-only state.
- The Evaluator does not load the previous value or preserve it. The Programmer loads its own previous settings and decides to preserve the old value when `editable` is false.
- The Evaluator does not sanitize, validate, or persist values. Those operations remain in the Client callback.
- Other Components need not be evaluated by PHP unless the Programmer chooses to call the Evaluator for them.

For several Components, the Programmer may call `get_components_states()` once with the Component definition tree and Page values, then apply the resulting states to whichever submitted values require protection. The Programmer may also call `evaluate()` directly for an individual condition definition. Use of these APIs is optional in every Custom Page.

### 11.10. PHP Evaluator and JavaScript parity tests

The Framework must include shared fixtures for PHP and JavaScript tests. Each fixture must contain:

- A normalized Condition definition.
- Canonical input values and runtime path context.
- The expected Boolean result or expected state map.
- Separate assertions for Visibility (`conditions`), Disabled (`disabled_conditions`), and Read-only (`readonly_conditions`): a true result activates only its own channel before inherited/static state is combined.
- Expected behavior for a false Visibility Condition, true/false Disabled Condition, true/false Read-only Condition, and combinations where more than one channel is active at once.
- Expected behavior for static `disabled`/`readonly`, inherited Page Part or parent state, hidden Components, and the final `editable`/`protected` values.
- Expected behavior for missing paths, null, false, zero, empty strings, empty arrays, numeric strings, strict comparisons, wildcards, and nested Repeater rows.
- Expected structured error metadata for malformed definitions, unsupported operators, invalid paths, and circular dependencies.

The PHP and JavaScript evaluators must pass the same behavior fixtures wherever both environments implement the operation. PHP-only dependency-analysis tests must additionally verify cycle paths and topological evaluation order. Changes to an operator, channel, path rule, or state-combination rule must update both implementations and the fixtures in the same change.

### 11.11. Automatic Page server-side preservation

When an Automatic Page Component is hidden, disabled, or read-only according to PHP evaluation or static attributes, its previously stored value must be preserved and must not be changed by the request.

During Automatic Page save:

- Ignore submitted values for hidden Components.
- Ignore submitted values for disabled Components.
- Ignore submitted values for read-only Components.
- If the Component has no previous value, use the resolved default as its preserved value.
- If a Page Part's own Visibility Condition is false, preserve its reserved Toggle state using the previous state or its default; do not accept a submitted replacement for that hidden Toggle.
- If a Page Part is visible but its Toggle is set to disabled/off, accept the Toggle's new state and preserve the previous/default values of all child Components in that Part.
- Apply the same rule to nested Components and Repeater rows, using persistent UUIDv4 keys.
- Never derive inherited Component visibility or protected state from a Section/Page navigation Condition; those Conditions do not affect Automatic Page value processing.
- Do not rely on browser omission of disabled/unchecked fields; use the authoritative stored/default value tree.

Custom Pages do not inherit this preservation behavior automatically. The Programmer may implement equivalent behavior using `PhpEvaluator` and the Client's own previous values, but the framework must not silently apply Automatic Page rules to Custom Page data.

## 12. RTL, LTR, WPML, Polylang, and Multisite

### 12.1. Direction detection

- Direction is detected from WordPress settings/context (for example, WordPress locale/admin direction).
- A Panel cannot define an independent direction override. All Panels follow the WordPress direction for the current request.
- CSS must use logical properties wherever possible, such as `margin-inline-start`, `padding-inline-end`, `border-inline-start`, `inset-inline-start`, and `text-align: start`.
- Do not hard-code left/right for directional layout when a logical property is suitable.
- Icon and Tooltip positions must follow the current direction. Use `-start` and `-end` placement conventions in CSS/markup instead of fixed left/right positions.
- Component layouts and the shared sidebar must work in both RTL and LTR.

### 12.2. Language-specific settings

All settings for every language are independent. Each Component's value can be different in every language, and the User can change those values separately.

Use the current WPML/Polylang language to select the language-specific Option name.

Recommended Option naming convention:

- Default language: use the exact configured `options_name` without a language suffix.
- Other languages: append a sanitized locale suffix, for example `{options_name}_fa_IR` or `{options_name}_de_DE`.

When reading settings:

1. Try the Option for the current language.
2. If that entire language-specific Option does not exist, use the default-language Option as the initial/fallback settings array.
3. If the language-specific Option exists, use it as that language's settings array. Do not merge individual missing keys from the default-language Option; missing Component keys resolve through their `value`/`default` rules.
4. When the User performs the first save in a language whose Option does not yet exist, initialize that language's Option by copying the current default-language settings array, then apply the accepted changes from the current request. This prevents a partial first save from making all other inherited settings disappear. After this first save, the language-specific Option is independent.
5. A read-only fallback must not create or update the language-specific Option. Only an explicit save or Reset operation may initialize it.
6. Reset in a non-default language must create/keep a language-specific Option containing its framework metadata/initialization marker but no saved Component values, so that the language does not fall back to the default-language values after Reset. Components then resolve to their own `value`/`default` values.

If WPML and Polylang are not active, use the WordPress current/default language context.

### 12.3. Multilingual labels and descriptions

Component presentation text must be translatable. Use the general `i18n` array described in Section 10.7 so the Programmer can override any supported presentation attribute for a particular language.

Translation must not change:

- Component IDs.
- Component Names.
- Storage keys/paths.
- Condition paths.
- Select/Checkbox/Radio option values.
- Repeater runtime UUIDs.

### 12.4. Multilingual Export/Import filenames

Export files must identify their language in both the JSON metadata and the filename.

Use a locale suffix in the filename, for example:

```text
my-panel-fa_IR.json
my-panel-de_DE.json
```

The JSON metadata must also include the language code. Import must show/verify the file's language and must not silently import one language's settings into another language's Option. If the Programmer/User explicitly selects a different target language, show that choice in the Import preview and require explicit confirmation.

### 12.5. Multisite behavior

Every site in a WordPress Multisite network has completely independent Panel settings.

- Use site-local Options (`get_option()` / `update_option()`) for the current site.
- Do not use `get_site_option()` or `update_site_option()` for Panel settings.
- Do not share, merge, or synchronize settings between sites automatically.
- The same Panel name and option name may exist on different sites because each site's settings are independent.
- Asset paths must resolve to the current site's correct uploads directory through `wp_upload_dir()`.
- If network activation is used, each site's Panel remains independent.

---

## 13. Component Types and Specific Attributes

This section preserves the original Component inventory and adds the approved Component types and behavior requirements.

### 13.0. Component categories and canonical value types

Every Component class must declare its canonical output/value type through `get_value_type( $args )`. The framework must not infer this type from HTML input attributes or browser-submitted data.

Components are classified as follows:

| Category | Purpose | Examples | Stored value by default |
|---|---|---|---|
| Field Components | Accept and produce a setting value | Input, Switch, Select, Checkbox, Radio, Textarea, Color, DateTime, Date Range, Button Set, Slider, Spinner, File Selector, Image Select, Text Editor, Ace Editor, Icon Picker, Multi Text | Yes |
| Structural Components | Contain or organize child Components | Repeater, Tab | Yes when they contain value-bearing child Components; their structure is an array |
| Display Components | Display information without accepting a setting value | Notice, Image, Divider | No (`none`) unless explicitly extended |
| Action Components | Trigger an operation rather than represent a setting | Button | No (`none`) by default; an action result must not be stored as a setting unless a custom extension explicitly defines that behavior |

Canonical value types must use these names:

- `string`
- `integer`
- `number` (floating-point/numeric value)
- `boolean`
- `array`
- `object` (only where a real object is intentionally used; prefer arrays for WordPress Option data)
- `null` (a Component whose canonical empty value is null)
- `none` (no stored value)

The built-in Components must declare types as follows, subject to their documented mode arguments:

| Component | Canonical value type |
|---|---|
| Input | `string` by default; `integer` or `number` for numeric input types |
| Switch | `boolean` |
| Select | `string` or `integer` in single mode according to option values; `array` in multiple mode |
| Multi Text | `array` |
| Color Picker | `string` |
| Checkbox | `array` for multiple options; `string` or `integer` for a single-value mode if supported |
| Radio | `string` or `integer` according to option values |
| Textarea | `string` |
| Button Set | `string` or `array` according to `multiple` |
| DateTime Picker | `string` in the configured canonical date/time storage format |
| Date Range | `array` with `start` and `end` keys |
| Slider | `number` or `array` when range mode is enabled |
| Spinner | `number` or `integer` according to its step/configuration |
| Image | `none` |
| Image Select | `string` or `integer` according to option values |
| File Selector | `integer` for one attachment; `array` for multiple attachments |
| Repeater | `array`, keyed by persistent row UUIDv4 values |
| Tab | `array` when it groups value-bearing child Components; otherwise `none` |
| Ace Editor | `string` |
| Icon Picker | `string` |
| Divider | `none` |
| Notice | `none` |
| Text Editor | `string` |
| Button | `none` by default |

If a Component supports multiple output types, `get_value_type( $args )` must return the type for the normalized arguments of that specific instance. Its `default`, `value`, sanitization, validation, reset, import/export, and CSS behavior must follow that declared type.

### 13.1. Button

- `type`:
  - `link`
  - `primary`
  - `secondary`
  - `delete`
- `state`:
  - `enable`
  - `disable`
- `style`:
  - `normal`
  - `circle`
- `loading`: Boolean.
- `icon`: Icon class/name.
- `icon_position`: `start` or `end`.

Button must support accessible text/labels and disabled/loading behavior. Link buttons must validate and safely escape their URL and attributes.

### 13.2. Switch (alias: Toggle)

- `start_text`: Text shown before the control.
- `end_text`: Text shown after the control.
- `state`:
  - `on`
  - `off`
  - `always_on`

The Component value is a boolean or the documented state representation. `always_on` must be enforced on the server as well as shown in the UI.

### 13.3. Input

Checkbox, Radio, Select, and Textarea are separate Components and must not be implemented as Input subtypes.

Use the Component argument `input_type` for the native HTML input type. This avoids confusion with the Component's own registered type (`input`), especially inside Repeater `fields` definitions where `type` identifies the child Component class. Supported HTML input types include standard WordPress/HTML input types, plus:

- `price`:
  - `unit_label`
- `password`:
  - `show_icon`: icon class/name.
  - `hide_icon`: icon class/name.
- `number` (alias: `numeric`):
  - `min`
  - `max`
  - `arrows`: Boolean; whether to show native/custom arrows.

Additional attributes:

- `input_type`: native HTML input type, such as `text`, `url`, `email`, `password`, `number`, or `price`.
- `icon`
- `name`
- `state`
- `placeholder`
- `max_length`
- `autocomplete`

The original duplicate `placeholder` entry represents one attribute, not two separate attributes. Password values must not be exposed in Search results or diagnostic output.

### 13.4. Select (Dropdown)

- `options` (array), supporting:
  - Key-value pairs.
  - Array mode.
  - Single option attributes: `label`, `selected`, `disabled`, `custom_attrs`, `classes`, `id`.
  - Group mode: group `label` and nested `options`; each nested option can use key-value or array mode.
- `name`
- `select2`: Boolean; default true.
- `select2_options`: array of Select2 options.
- `multiple`: Boolean; default false.
- `value`: string/integer for single mode and array for multiple mode.
- `ajax`: array sent as `data` in the Select AJAX request; `action` is required when AJAX mode is used.
- `data`: data provider identifier. When set, the static `options` argument is ignored.
- `data_args`: arguments for the selected data provider.

Supported built-in data providers:

- Categories
- Menus
- Sidebars
- Pages
- Terms
- Taxonomies
- Post Types
- Posts
- Tags
- Image Sizes
- Menu Locations
- Roles
- Users
- Capabilities
- Callback
- Iran Provinces
- Countries

The data provider system should be extensible. A provider must return normalized option data and must not bypass capability checks or escaping.

### 13.5. Multi Text

Reference: [Redux Multi Text](https://devs.redux.io/core-fields/multi-text.html).

- `min`: minimum input count.
- `max`: maximum input count.
- `add_button_text`
- `remove_button_text`
- `items`: array; each item has an input and a remove button.
  - `type`: input type.

Use the shared array naming and validation rules.

### 13.6. Color Picker

Use the locally bundled **Coloris** library. The main framework script must store the Coloris instance in the Component element's data.

- `name`
- `theme`: `polaroid` or `pill`.
- `theme_mode`: `light` or `dark`.
- `format`: `rgb`, `hex`, `hsl`, or `mixed`.
- `format_toggle`: Boolean.
- `alpha`: Boolean.
- `swatches`: array of default colors.

Support lazy initialization and destruction/reinitialization where necessary.

### 13.7. Checkbox and Radio

- `options` (array), supporting:
  - Key-value pairs.
  - Array mode.
  - Single option attributes: `label`, `checked`, `disabled`, `custom_attrs`, `classes`, `id`.
  - Group mode: group `label` and nested `options`.
- If more than one option is present, it can be displayed as a group.
- Group options:
  - `orientation`: `vertical` or `horizontal`.
  - `columns`: integer; display checkboxes in the specified number of columns.
- `name`
- `value`: string/integer for single mode and array for multiple mode.

### 13.8. Textarea

- `name`
- `rows`

### 13.9. Button Set

Reference: [Redux Button Set](https://devs.redux.io/core-fields/button-set.html).

- `name`
- `multiple`: Boolean.
- `options`:
  - `label`
  - `value`
  - `disabled`
  - `icon`
  - `icon_align`: `start` or `end`.
  - `classes`
  - `id`
  - `custom_attrs`
- `value`: string when `multiple` is false and array when true.

### 13.10. DateTime Picker

Use the locally bundled `babakhani/persian_datepicker` library. Reference documentation: [Persian Datepicker options](https://babakhani.github.io/PersianWebToolkit/doc/datepicker/options/).

The main framework script must store the datepicker instance in the Component element's data.

Attributes:

- `name`
- `format`: date/time format supported by the library.
- `min_date`: Inclusive Gregorian date/time or Unix timestamp (seconds or milliseconds, UTC).
- `max_date`: Inclusive Gregorian date/time or Unix timestamp (seconds or milliseconds, UTC).
- `time_picker`
- `settings`: array used to modify the library options.

Value handling:

- The framework-level `value` remains the common value.
- The Component converts it to the datepicker's required display/hidden-input representation.
- Preserve the original alternate-input behavior: create a hidden input immediately after the main input using `{name}_alt` where appropriate; store the machine-readable date/time value in the alternate input/data attribute and initialize the visible date through JavaScript.
- The visible input must not be treated as the canonical saved value if the configured alternate value is the canonical representation.

### 13.11. Date Range

Add a `date_range` Component. It must use the same locally bundled `babakhani/persian_datepicker` library as DateTime Picker and follow the same asset, initialization, and instance-storage rules.

Attributes:

- `name`
- `format`
- `min_date`: Inclusive Gregorian date/time or Unix timestamp (seconds or milliseconds, UTC) for both endpoints.
- `max_date`: Inclusive Gregorian date/time or Unix timestamp (seconds or milliseconds, UTC) for both endpoints.
- `time_picker`
- `settings`: array of datepicker options.
- `start_placeholder`
- `end_placeholder`
- `range_separator` if required by the UI.

The common `value` should be a structured array containing the start and end values, for example:

```php
array(
    'start' => '2026-01-01 00:00:00',
    'end'   => '2026-01-31 23:59:59',
)
```

The Component renders the start/end controls and the hidden alternate values needed by the datepicker. Validate the range, including configured minimum/maximum dates and start not being later than end. If time selection is enabled, preserve time values in the canonical saved representation.

### 13.12. Notice (alias: Info Bar)

- `title`
- `text`
- `close`: Boolean; default false.
- `close_icon`: icon class/name.
- `icon`
- `type`: `success`, `warning`, `info`, or `error`.
- `buttons`: array; each item follows the Button Component definition.

Buttons nested inside Notice must use the shared Component rendering/asset rules.

### 13.13. Slider

References: [jQuery UI Slider](https://jqueryui.com/slider/) and [Redux Slider](https://devs.redux.io/core-fields/slider.html).

Use the bundled/local dependency required by the framework. Do not load from external URLs.

- `range`: Boolean.
- `show_input`: Boolean.
- `value`: numeric when `range` is false and array when true.
- `name`
- `min`: integer/float.
- `max`: integer/float.
- `step`: integer/float.
- `resolution`: integer/float; default 1. Supported values: 1, 0.1, 0.01, 0.001, 0.0001, 0.00001. Invalid values fall back to 1.

### 13.14. Spinner

- `name`
- `min`
- `max`
- `step`
- `buttons`: Boolean.
- `input_options`: arguments for the Input Component.
- `unit_type`: default `px`. When `selector`/CSS output is configured, it may be used as the CSS unit.

### 13.15. Image

This Component displays an image and does not represent a stored setting value unless explicitly extended.

- `url`
- `alt`
- `size` (optional): `width` and `height`.
- `custom_attrs`

Escape the URL and attributes. Do not allow unsafe protocols.

### 13.16. Image Select

Reference: [Redux Image Select](https://devs.redux.io/core-fields/image-select.html).

- `name`
- `value`
- `items`:
  - `url`
  - `value`
  - `alt`
  - `label`
  - `subtitle`
  - `title`
  - `custom_attrs`

### 13.17. File Selector

Clicking opens the WordPress Media Library popup.

- `dropzone`: Boolean; when true, use the locally bundled Dropzone library.
- `dropzone_options`: array used to modify Dropzone options.
- `name`
- `multiple`: allow multiple files.
- `max_size`: defaults to the WordPress maximum upload size.
- `max_file_upload`: integer.
- `library`: string/array that limits the media library type.
- `preview`: Boolean. When true, images show an image preview; other file types show an appropriate icon, file name, and file size.

Validate attachment IDs and file permissions server-side. Do not trust a submitted URL or attachment ID without checking that it is a valid permitted attachment.

### 13.18. Repeater

The Repeater follows the same general interaction model as Elementor's Repeater and must use the shared Nested Component Engine.

- `min`: optional integer.
- `max`: optional integer.
- `fields`: child Component definitions. Child Components support their own conditions based on sibling fields and fields elsewhere in the Panel.
- `default`: array; each item represents one row containing child field default values.
- `title_field`: template used to display the row title, such as `{{{ title }}}`.
- `add_button_text`
- `remove_button_text`
- `init_empty`
- Drag-and-drop row sorting using the locally bundled Swapy library.
- UUIDv4 row identities and automatic name/path generation as defined in Section 10.13.
- Path-based Conditions as defined in Section 10.14.
- Reset behavior as defined in Section 8.4.

### 13.19. Tab

- `tabs`: array; key is the tab ID. Each Tab supports:
  - `label`
  - `icon`
  - `icon_align`: `start` or `end`.
  - `fields`: nested Component definitions.
  - `disabled`: Boolean.
  - `condition`: visibility condition.
  - `disabled_condition`: condition that disables the Tab.
- `default_tab`: string/array containing the default Tab ID.
- `orientation`: `vertical` or `horizontal`.

Tab child Components must use the shared nested rendering, conditions, naming, validation, and asset systems.

### 13.20. Ace Editor (alias: Code)

Use the locally bundled Ace Editor library. Reference: [Ace Editor](https://ace.c9.io/).

- `name`
- `language`
- `theme`
- `settings`: array of Ace Editor options.

Use lazy initialization and store the Ace instance in the Component element's data. Validate and sanitize according to the configured language/use case; never assume that PHP, JavaScript, HTML, or CSS editor contents are safe merely because they came from an editor.

### 13.21. Icon Picker

- `name`
- `file_url`: must resolve to a local/bundled stylesheet or an explicitly registered local asset. Do not load an external stylesheet URL.
- `enqueue_frontend`: Boolean. When true, collect the required icon library files and enqueue each file only once on the frontend.
- `library`: array of icon groups. The first level contains group information; the key is the group ID. Group arguments:
  - `label` (string)
  - `icons` (array)
    - If an item has a string key, the key is used as its CSS selector and the value as its label.
    - If an item is a string without a key, it is used as the CSS selector and its label is generated automatically.

### 13.22. Divider

A visual divider between Components. It has no stored value by default.

- `conditions`

### 13.23. Text Editor

Add a `text_editor` Component based on WordPress `wp_editor()`.

- `name`
- `editor_settings`: array passed to `wp_editor()` to let the Programmer customize the editor. Use WordPress-supported editor settings such as `media_buttons`, `textarea_rows`, `teeny`, `tinymce`, `quicktags`, and supported TinyMCE configuration.
- The framework must preserve the generated Component name and unique HTML ID. The Programmer must not be able to accidentally create duplicate editor IDs.
- The common `value` is the editor content. The Component is responsible for passing it to `wp_editor()`.
- Do not permit `editor_settings` to override framework-critical identity/name values in a way that breaks saving or creates duplicate IDs. Merge settings using a documented precedence rule; framework-required `textarea_name` and unique `textarea_id` must remain valid.
- Enqueue WordPress editor assets using WordPress core APIs/handles. Do not bundle a second copy of WordPress TinyMCE.
- Support lazy initialization where possible.

Repeater behavior is different for the initial server-rendered rows and rows added dynamically:

1. For rows present during the initial PHP render, the server may render the `wp_editor()` markup normally using the row's persistent UUIDv4-based field name and unique editor ID.
2. When JavaScript creates a new Repeater row, it must initially insert an empty editor placeholder `<div>`. The placeholder must contain (or be associated with) the editor configuration, Component path, generated row UUIDv4, unique editor ID, and generated `textarea_name`. Do not clone an initialized editor DOM node.
3. JavaScript must create a `<textarea>` inside the empty placeholder and apply the exact registered editor configuration for that Component instance. The configuration must be made available to JavaScript from the registered Component definition; it must not be accepted as arbitrary, untrusted settings from the browser.
4. After the row has been inserted, JavaScript must evaluate the row's Conditions and determine whether the editor should be initialized immediately or remain lazy until its container becomes visible/active.
5. When initialization is allowed, JavaScript must initialize the new textarea through the WordPress editor JavaScript API (for example, `wp.editor.initialize( editorId, settings )`) using the settings prepared by PHP for that Component instance. This is the responsibility of the Repeater/Component JavaScript lifecycle. It must not make an AJAX request merely to ask PHP to return a second copy of `wp_editor()` markup.
6. The initial server render and dynamic JavaScript initialization must use equivalent editor settings and the same naming rules. The generated `textarea_name` must include the exact Repeater UUIDv4 path. The generated editor ID must be unique and stable for that row instance.
7. Before form submission, synchronize the editor contents into the underlying textarea so the normal Component submission pipeline receives the latest value.
8. When a row is removed, destroy/remove the editor instance and its WordPress editor state through the supported WordPress editor APIs where available. Moving/reordering a row must preserve its UUIDv4 and editor identity; it must not initialize a duplicate editor instance.
9. If the placeholder is hidden by Conditions or is inside an inactive Tab/Page, defer initialization until it becomes visible/active. If the row is removed before initialization, do not initialize it.

JavaScript cannot directly execute the PHP function `wp_editor()`. For dynamically added Repeater rows, PHP supplies the trusted editor configuration and JavaScript creates the textarea and initializes it with the WordPress editor JavaScript API. The server-side `wp_editor()` function is used for the initial PHP-rendered markup; it is not called through AJAX for every newly added row.

### 13.24. Future Component types

The Registry and Component Engine must allow additional Component types without changes to the core Panel/Renderer implementation. Potential future Components include Typography, Dimensions, Border, Background, Spacing, URL, Gallery, Query Builder, Sortable, Dynamic Tags, and Autocomplete. These are future extensions and are not required in the initial release unless separately prioritized.

---

## 14. CSS Compiler and Dynamic CSS

### 14.1. Purpose

The CSS Compiler must generate frontend CSS from **Automatic Page values stored in the Panel's language-specific Option** and per-Component CSS configuration. It must not read Custom Page values from Client storage. A Programmer may explicitly compile Client-owned Custom Page values through a separate Client-controlled integration, but that is outside the built-in Panel CSS save pipeline.

When a Component has a `selector` attribute, it can control one or more frontend elements. The Component may also provide a per-instance `css` mapping to determine how its value is converted into CSS properties. The Compiler must not assume that every Component value maps to one CSS property.

### 14.2. Component CSS attributes

The common Component attributes include:

- `selector`: CSS selector or selector configuration controlled by the Component.
- `css`: per-instance CSS mapping/configuration. This allows the Programmer to change the output for each instance of the same Component type.
- `css_callback`: optional callback for custom rule generation under a documented contract.

Example:

```php
array(
    'id'       => 'primary_color',
    'type'     => 'color',
    'label'    => 'Primary color',
    'default'  => '#2271b1',
    'selector' => '.my-element',
    'css'      => array(
        'color' => array(
            'source' => 'value',
            'format' => 'raw',
        ),
    ),
);
```

A different instance may use the same Component type but a different selector, CSS property, unit, formatter, or responsive mapping. Every instance's `css` attribute must be able to override its CSS output independently without changing the Component class globally.

### 14.3. CSS mapping capabilities

The CSS mapping system must support:

- One Component value mapped to one CSS property.
- One Component value mapped to multiple CSS properties.
- Structured values such as dimensions, typography, borders, backgrounds, and responsive values.
- Value formatting and unit handling (`px`, `%`, `em`, `rem`, `vh`, `vw`, or no unit as appropriate).
- Prefix/suffix and controlled value transformation.
- Multiple selectors when configured.
- Aggregation of all declarations targeting the same selector and the same media-query scope. The final stylesheet must not repeat the same selector in multiple adjacent rules merely because different Components supplied different properties.
- Responsive breakpoints and Media Queries.
- Logical CSS properties for RTL/LTR-compatible layout.
- A safe custom CSS callback for advanced transformations.
- Component-owned rendering for structured/array values. The CSS Compiler must not guess how an Array should map to CSS; the owning Component's `get_css_rules()` method must convert it into normalized declarations.

The CSS generation order and callback contract are mandatory:

1. The Compiler resolves the effective value using Section 14.4.
2. It calls the owning Component's `get_css_rules( $value, $args, $context )`. This method always exists because it is part of `ComponentInterface`. `AbstractComponent` may return an empty rule list by default. A Component with a structured/array value must override the method and interpret that structure itself.
3. If the instance defines `css_callback`, the Compiler calls it as a post-processor and passes the base rules from `get_css_rules()` as the fourth argument. The callback returns the **complete final rule list**. It may modify, remove, replace, or append to the received base rules. Returning an empty array intentionally suppresses this Component instance's CSS output.
4. The Compiler validates the final normalized rules and aggregates them with rules from other Components.

The callback contract is:

```php
/**
 * @param mixed $value Resolved Component value.
 * @param array $args Component arguments, including selector and css mapping.
 * @param array $context Panel, language, site and Component path context.
 * @param array $base_rules Normalized rules returned by Component::get_css_rules().
 * @return array|WP_Error Complete final normalized CSS rule list or an error.
 */
function my_css_callback( $value, $args, $context, $base_rules ) {
    $rules = $base_rules;

    if ( empty( $rules ) ) {
        $rules[] = array(
            'selector'     => '.my-element',
            'media_query'  => null,
            'declarations' => array(),
        );
    }

    $rules[0]['declarations']['color'] = '#2271b1';

    return $rules;
}
```

The normalized rule-list shape is an array of rule records. Each record must contain `selector` and `declarations`; `media_query` is optional/null and identifies the output scope. `declarations` is an associative array of validated CSS property names to validated values. A callback that wants to append a rule must append it to `$base_rules` and return the complete resulting list. A callback that wants to replace base output must return only its replacement list. `WP_Error` aborts the current compilation and the last valid generated CSS file must remain untouched. Callbacks must return normalized rule data or `WP_Error`; they must not echo CSS or write files directly.

### 14.4. Type-aware value conversion

The Compiler must understand the Component value type and configured formatter. Examples:

- Color Component: output a validated color value.
- Number/Spinner: append the configured unit when appropriate.
- Dimensions: map top/right/bottom/left or logical start/end values to their configured CSS properties.
- Typography: map sub-values to font family, size, weight, line height, and related declarations.
- Background: map color/image/position/repeat/size values to appropriate declarations.
- Border: map width/style/color/radius values.
- Responsive controls: generate the correct declarations inside configured breakpoint Media Queries.

Do not output arbitrary untrusted values directly into CSS. Validate selectors, property names, units, and values. Escape/encode URL values and reject unsafe protocols. Do not permit braces or declaration-breaking content from ordinary value fields.

Value resolution for CSS must follow these rules:

1. If the effective Component value is non-empty, use it.
2. If the effective value is empty and the Component instance has a `default`, use that default as the CSS input.
3. If both the effective value and its default are empty/absent, omit that Component's declarations. If no other Component contributes declarations for the selector/scope, omit the selector entirely from the output.
4. Define "empty" by value type; do not treat valid numeric `0` or Boolean `false` as empty. Use the Component's declared value type and an explicit empty-value check.
5. When the value is an Array or another structured value, call the owning Component's `get_css_rules()` method. That method is responsible for interpreting the structure and returning normalized selectors/declarations. The Compiler must not flatten or infer array keys as CSS properties by itself.

Before minification, aggregate declarations by normalized selector and output scope. The output scope includes the applicable media query/breakpoint. A selector must appear only once within the same scope, with all its declarations combined into one rule. If multiple Components declare the same selector and property in the same scope, the later declaration in deterministic Panel/Page/Component registration order wins; other properties from earlier Components remain. Different media-query scopes remain separate.

Example aggregation:

```css
/* Input rules from different Components */
.example { color: #222; }
.example { margin-inline-start: 12px; }

/* Required combined result before minification */
.example { color: #222; margin-inline-start: 12px; }
```

The final result must be minified, for example:

```css
.example{color:#222;margin-inline-start:12px}
```

### 14.5. Compilation lifecycle and output

- Do not perform an initial CSS compilation during framework activation, Panel registration, installation, or the first ordinary Panel/frontend page load. A new installation must not create a generated Panel CSS file automatically.
- Compile CSS after a successful Automatic Mode save/reset/import when CSS-controlled values have changed.
- Do not compile on every ordinary page load if the relevant settings and generated file have not changed.
- A generated file may be created only after a successful operation that changes CSS-controlled settings, or after an explicit Programmer-triggered force-regeneration operation.
- Use a deterministic content/version hash to identify whether the generated output needs updating.
- Generate CSS for the current Panel and current language.
- The final CSS file must be **minified** before it is written.
- Write the file atomically where possible: generate to a temporary file and replace the final file after successful compilation.
- If compilation fails, keep the last valid CSS file and report the error in Debug Mode/admin diagnostics.
- The framework may expose a method to force regeneration. Calling that method explicitly is the only exception to the normal no-initial-compilation rule; it must be requested by the Programmer/admin action.
- The framework must support cleanup of obsolete generated files when a Panel is unregistered or its CSS configuration changes, without deleting files belonging to another Panel.

### 14.6. Asset Storage and CSS file paths

CSS output must pass through a dedicated Asset Storage subsystem. By default, use `wp_upload_dir()` for the current site and a framework-specific subdirectory.

The output path must be unique to the Panel. Include the unique Panel identifier in the directory or filename. Include a language suffix when generating a non-default language file.

Recommended naming pattern:

```text
uploads/sheyda-panel/panel-{panel-id}/panel-{panel-id}.min.css
uploads/sheyda-panel/panel-{panel-id}/panel-{panel-id}-fa_IR.min.css
uploads/sheyda-panel/panel-{panel-id}/panel-{panel-id}-de_DE.min.css
```

The exact folder spelling may follow the final plugin prefix, but it must remain consistent and unique.

Multilingual CSS behavior:

- The default language uses the unsuffixed CSS file.
- A non-default language uses a locale-suffixed CSS file.
- If the current language's CSS file does not exist, use the default-language CSS file as fallback.
- A successful save for a language regenerates that language's CSS file, not another language's file.

Multisite behavior:

- Resolve the current site's upload directory using `wp_upload_dir()`.
- In Multisite, write into the current site's appropriate uploads location. Do not write one site's CSS into another site's directory or a network-shared location.
- If the WordPress upload configuration uses a shared base directory, include the site/blog identity in the Asset Storage path to maintain isolation.

Validate custom `css_path` values and prevent path traversal. The default path must be under the current site's uploads directory. Do not allow a Panel to overwrite another Panel's generated CSS file.

---

## 15. Panel Search

The Panel must have a Search input in the shared Panel header.

Search must inspect all registered Pages and Components belonging to the current Panel screen and include:

- Component labels/titles.
- Subtitles.
- Descriptions.
- Tooltip text.
- Section labels.
- Page titles/labels.
- Page Part titles/subtitles.
- Tab labels.
- Select/Checkbox/Radio/Button Set option labels.
- Current human-readable values where searching them is useful and safe.

Never index or display raw values of Password or other secret/sensitive Components. Search must not reveal secrets in result snippets, tooltips, data attributes, or diagnostics.

Search behavior:

- Search while the User types.
- Display matching Components and their hierarchy path: `Section > Page > Page Part (when present) > Component/Tab/Repeater path`.
- Automatically expand the corresponding Section, activate the corresponding Page, reveal the relevant Page Part/Tab/Repeater item, and scroll to the matching Component only when the target is currently visible under its Conditions. If a Section, Page, Page Part, or Component Condition currently hides the target, keep the result searchable but mark it as conditionally hidden; do not override the Condition or force the target visible. Where possible, identify the controlling Condition/path in the result.
- The same search navigation behavior applies to both Automatic and Custom Pages because all Pages are rendered in the same admin document.
- For Components rendered directly on a Page or in arbitrary Custom HTML, reveal the owning Page and scroll to the Component without requiring a Page Part.
- Highlight matching text without modifying the underlying Component values.
- Update results when searchable values change.
- Support clearing/resetting the search and restoring normal navigation state.
- Provide keyboard-accessible navigation and an empty-results message.
- Allow Clients to extend the indexed metadata through documented hooks or a Search provider extension.

Search must not cause Components to be removed from the DOM. It may activate an otherwise visible inactive Page and expand its navigation/structural containers, but it must never override Section, Page, Page Part, or Component Visibility Conditions. A conditionally hidden result remains identifiable in Search but cannot be force-shown by Search.

## 16. Import and Export

### 16.1. File format

Import and Export use **JSON** files.

The JSON file must begin with a metadata/identity object that describes the export. It must include at least:

- Format identifier.
- Export format version.
- Export date/time in ISO 8601 format.
- Panel name.
- Panel version.
- Panel schema version.
- Framework version.
- Exported language/locale.
- Source site URL.
- WordPress version.
- PHP version.

Example:

```json
{
  "metadata": {
    "format": "sheyda-panel-export",
    "format_version": 1,
    "exported_at": "2026-11-12T17:30:00Z",
    "panel_name": "my_plugin",
    "panel_version": "1.4.0",
    "schema_version": 2,
    "framework_version": "1.0.0",
    "language": "fa_IR",
    "source_site": "https://example.com",
    "wordpress_version": "6.x",
    "php_version": "7.4"
  },
  "settings": {
    "general": {
      "enabled": true,
      "title": "Example"
    }
  },
  "component_defaults": {
    "general": {
      "enabled": false,
      "title": "Default title"
    }
  }
}
```

The exact metadata values must be generated from the running environment. Do not hard-code example values.

The exported filename must include the language suffix, for example `my-plugin-fa_IR.json`. The language must also be recorded in JSON metadata.

### 16.2. Export behavior

Built-in Import/Export owns **Automatic Page data only**. Selecting the entire Panel means exporting/importing all eligible Automatic Page values; it does not mean that the Framework reads or exports Custom Page values. A selected Section is processed only for its Automatic Pages. A selected Page/Page Part/Component is eligible for built-in value export/import only when it belongs to an Automatic Page.

Custom Page values are excluded from built-in Export, Import, defaults snapshots, and built-in backups, even when the entire Panel is selected. A Client may explicitly contribute Custom Page data through its own documented Export/Import extension hooks/callbacks. Such an extension must load, serialize, validate, and persist its own data; the Framework only provides the extension point and must not call Custom Page render/save callbacks to infer data. If no Client extension is registered, Custom Page values are omitted and reported as not handled by the built-in tool.

Support:

- Export the entire Panel's eligible Automatic Page settings.
- Export a selected Section's eligible Automatic Pages.
- Export a selected Page, Page Part, or Component where meaningful and only when it belongs to an Automatic Page.
- Respect each Component's `exportable` attribute.
- Exclude framework-internal metadata from the user settings payload unless it is represented in the top-level export metadata.
- Preserve nested Page/Component paths, persistent Repeater UUIDv4 keys, and Repeater row order.
- Optionally include a `component_defaults` snapshot containing each exportable Component's declared default value. This is separate from `settings` and may be imported only by explicit user choice.
- Provide a clear filename containing the Panel identity and language.

Sensitive Components such as passwords, API secrets, or other credentials should be excluded by default unless the Programmer explicitly marks them exportable. The UI must clearly warn before exporting sensitive values.

### 16.3. Import behavior

Before applying an Import:

The built-in Import handler applies Automatic Page data only. It must skip Custom Page value payloads unless a Client has explicitly registered a separate Custom Page import extension. A Client extension is responsible for interpreting its own custom payload and performing its own validation and persistence; built-in Component processing must never be applied to Custom Page values.

1. Verify the uploaded file is valid JSON and within safe size limits.
2. Validate the format identifier and export format version.
3. Verify the Panel name and show a clear mismatch warning if it belongs to another Panel.
4. Compare Panel version, schema version, and framework version.
5. Verify the exported language and the selected target language.
6. Validate the settings structure against the current registered Panel/Component schemas.
7. If the destination Framework version is lower than the Framework version recorded in the export, do not reject the entire file only for that reason. Apply every Page/Component/setting that exists and is supported by the destination installation; skip unsupported/newer items and list them in the Import Preview/result.
8. If a Component type or Component ID does not exist in the destination Panel, skip that value and report the exact path and reason. Do not create an unregistered Component automatically.
9. If a Component has changed between source and destination versions, apply its value when the current Component schema accepts it or an available migration/import adapter can convert it safely. Otherwise skip it and report the reason.
10. Import may optionally include and apply the exported Component default-value snapshot. The export format must store this separately from saved settings (for example, under `component_defaults`). Importing defaults must be an explicit user choice. Applying an imported default means using that exported default as the saved value for the corresponding Component; it must not silently rewrite the Client's PHP Component definition or class defaults.
11. Run applicable migrations/import adapters against the imported settings in memory before applying them.
12. Show a Preview of applied, changed, and skipped values before writing settings.
13. Allow selective import of supported Sections/Pages/Page Parts/Components.
14. Offer a backup of current Automatic Page settings before applying the import. The backup must include the complete JSON metadata/identity object as well as the current Automatic user settings payload, including language, Panel/schema/framework versions, source site, and export time. Custom Page data is included only if the Client's own export/import extension explicitly supplies a matching backup payload. Do not create a settings-only backup that loses its origin metadata.
15. Apply values only after explicit confirmation.
16. Regenerate the CSS file and clear relevant caches after a successful import.

An Import must not silently import one language's settings into another language's Option. The JSON metadata language and filename suffix must be checked together.

Import results must distinguish:

- `applied`: values successfully imported.
- `skipped`: values ignored because the destination Page/Component/type is missing or incompatible.
- `warnings`: non-fatal compatibility notes, including a newer source Framework version.
- `errors`: fatal file/metadata/structure errors that prevent safe processing.

Missing or unsupported Components are non-fatal skips. Invalid JSON, invalid export format, an unsafe payload, or an invalid target Panel are fatal and must leave the current Option unchanged.

### 16.4. URL Converter

Provide an optional URL conversion tool for Import. It must not run automatically.

The UI must provide two fields:

- `from`: old URL/domain.
- `to`: new URL/domain.

The User must explicitly enable the conversion and confirm it in the Import Preview.

The conversion engine must traverse nested arrays, including Repeater values. It must avoid replacing unrelated substrings or modifying arbitrary non-URL values. Where possible, conversion should be restricted to known URL fields or values that parse as URLs. Show a Preview of converted values before applying them.

### 16.5. Import failure and rollback

Do not partially apply a failed Import. Prepare and validate the complete resulting settings array first, then update the target Option. If validation, migration, or conversion fails, leave the current Option unchanged and show a structured error.

---

## 17. AJAX System

The AJAX system is already fully specified/implemented at the project level and does not require redesign as part of this update.

Programmers can register custom AJAX actions through the `AJAXFactory` located in `AJAX.php`.

The shared Panel Save operation for both Automatic and Custom Pages must use the existing AJAX infrastructure. Preserve its existing API and behavior; do not redesign AJAXFactory. Register one Panel-wide Save action that authenticates the shared Panel Form, invokes the Panel Submission Processor once with the complete `pages` payload, and returns the standardized per-Page result. Automatic Option writes and Custom Page `save_callback` invocations are coordinated by the Submission Processor. Existing Reset/Import/Export AJAX actions remain scoped to the features they own; they must not create separate forms for Page Component values.

---

## 18. Frontend Assets and Component Usage Outside a Panel

A Component must be usable outside a Panel. The Component Engine and Component Renderer must not require a Panel instance just to render a Component.

Provide a public API for resolving and rendering a Component independently, with arguments such as type, Component arguments, value, and optional render context. The API must still use the shared Registry, Schema, Asset Manager, sanitization/validation methods, and lazy initialization behavior.

A Component used outside a Panel must remain renderable through the shared Component Engine. However, the public frontend asset policy is intentionally restricted: only Icon Picker may enqueue its local icon-library assets on the frontend, and only when `enqueue_frontend` is true. Other built-in Component libraries are not enqueued on the public frontend. Their admin/Panel assets are loaded only when those Components are invoked on a Panel screen, as defined in Section 10.10.

`Application::component_engine()` must expose the same rendering entry point without requiring a Panel. It resolves base Components from the global Registry and does not access Panel Options. If a standalone frontend use case requires interactive behavior from a Component whose library is admin-only, the Client must provide its own frontend implementation/assets or a future separately specified frontend integration; the framework must not silently enqueue the built-in admin library on the frontend.

This capability is a foundation for future Form Engine and Meta Box integrations. Do not hard-code assumptions that every Component belongs to an admin settings Panel.

---

## 19. Form Engine and Future Integrations

The framework must be designed so that a standalone Form Engine can be added in the future, independently of Panel.

The future Form Engine should reuse the same Component Registry, Component Interface, Schema, Renderer, conditions, validation, sanitization, and asset management.

Potential future consumers include:

- Frontend Forms.
- WordPress Meta Boxes.
- User profile fields.
- Post metadata interfaces.
- Taxonomy metadata interfaces.
- Widget or block settings.
- Other Client-specific data-entry interfaces.

The Form Engine is a future extension and is not required to be implemented before the Core, Component Engine, and Panel Engine are stable.

---

## 20. Templates

Templates are located inside the `Templates/` directory.

- Automatic Page templates must render registered Page Parts, Page-root Components, and the standard Page header/content wrappers.
- Custom Page examples must demonstrate arbitrary HTML and the shared `render_page_part()`/`render_component()` APIs.
- The shared Sidebar template must render the hierarchy `Section > Page` and be reusable for every Page type.
- Page Part templates must render the required icon, title, subtitle, Toggle, and content region.
- Templates must receive prepared data and must not independently read WordPress Options or evaluate business conditions.
- Allow a Client to override a template through a documented mechanism without editing framework files.
- Escape values at the output boundary.

The existing sidebar draft should be updated to show Sections with their Pages underneath. Page Parts are not sidebar items; they appear inside Page content.

## 21. WordPress Admin Menu and Page Navigation

- Register Panel menus using WordPress menu APIs and the configured capability.
- If `menu_parent` is empty, use the configured `menu_icon` and `menu_position` for a top-level menu.
- If `menu_parent` is set, register under the appropriate parent menu.
- Do not expose a Panel to users who do not have its configured capability.
- The sidebar hierarchy is `Panel > Section > Page`. Section items group Pages; Page items are the selectable destinations.
- Page Parts are content groups inside a Page and are never sidebar destinations.
- Every Page, regardless of type, is rendered into the same Panel admin document.
- Selecting a Page in the sidebar activates its existing Page container with JavaScript. It must not change to a Custom-only URL query parameter or reload the browser document.
- The shared sidebar must indicate the active Section and Page consistently.
- If the selected Page becomes visually hidden by its own Page Condition or its parent Section Condition, activate `default_page` if it is visually visible; otherwise activate the first visually visible Page in registration order. If no Page is visible, show the documented empty state. This is navigation-only behavior and must not change the submission or persistence of any Page.
- Admin-bar integration must respect the `admin_bar` setting and the Panel capability.

## 22. Security, Accessibility, and Quality Requirements

### 22.1. Security

- Verify Nonces for state-changing requests.
- Verify the configured WordPress capability on every protected operation.
- Never trust client-side conditions or DOM attributes as authorization.
- Validate Panel, Section, Page, Page Part, and Component identifiers against registered definitions and their correct ownership scopes.
- For Automatic Pages, the Framework must sanitize and validate every submitted registered Component value server-side and preserve hidden/disabled/read-only values as specified in Section 11.11.
- For Custom Pages, the Framework authenticates the shared Panel request and dispatches the callback only. The Programmer is solely responsible for extracting, sanitizing, validating, authorizing, preserving, and persisting Custom Page data. The Framework must not inspect or process Custom Page values as part of its Security or Component pipeline.
- Escape HTML, attributes, URLs, and CSS output in the correct context.
- Validate Media Library attachment IDs and file access.
- Prevent path traversal in CSS Asset Storage paths.
- Prevent arbitrary external scripts/styles from being enqueued through Component asset definitions.
- Do not reveal passwords/secrets through Search, logs, export, or debug output by default.

### 22.2. Accessibility

- Support keyboard interaction for sidebar navigation, Tabs, Select-like controls, Repeater controls, and dialogs.
- Use appropriate ARIA attributes and labels.
- Ensure field errors are associated with their inputs.
- Ensure tooltips and icons do not replace accessible text labels.
- Provide a keyboard-accessible alternative to drag-and-drop Repeater sorting where possible.
- Maintain visible focus states.

### 22.3. Performance

- Do not initialize unrelated Panels or Components on unrelated admin screens.
- Enqueue only local assets required by Components on the current page.
- De-duplicate shared assets and resolve version conflicts centrally.
- Lazy-initialize heavy Components.
- Avoid repeated Option reads during a single render; keep a request-local copy of the resolved settings array where appropriate.
- Do not compile CSS on every page request when no relevant settings changed.
- Avoid repeated migration checks after the current request has established that the schema is up to date.
- Avoid unnecessary database writes when values have not changed.

### 22.4. Testing and compatibility

- Test the minimum supported PHP version, PHP 7.4, and every supported PHP minor version through PHP 8.5.
- Test supported WordPress versions according to the plugin's declared compatibility range.
- Test RTL and LTR.
- Test WPML and Polylang independently, and test behavior when neither is installed.
- Test single-site and Multisite isolation.
- Test Automatic and Custom Modes.
- Test multiple Panels in the same WordPress installation and duplicate Panel name detection.
- Test nested Repeater fields, UUIDv4 names, sorting, conditions, validation, reset, import, and export.
- Test asset version conflicts and duplicate asset declarations.
- Test migrations from older schema versions and migration failure behavior.
- Include automated tests for Core utilities, Component contracts, Conditions, sanitization, validation, and CSS compilation.

---

## 23. Development Priorities

The implementation must follow this order. The explicit project requirements that remove a Service Container and a generic Storage Interface take precedence over any earlier generic architecture suggestions: **do not implement a Service Container or `StorageInterface`.** Use the concrete Automatic Mode Option storage class instead.

### Phase 1: Core Architecture — Required

- Application and framework initialization (`Init.php`).
- Panel Manager.
- Global and Panel-local Component Registry.
- Component Interface and AbstractComponent.
- Renderer.
- Hook System.
- Core Exceptions and shared utilities.
- Duplicate Panel name detection/admin notice.

Do not implement a Service Container. Do not implement `StorageInterface`.

### Phase 2: Component Engine — Required

- Component Schema.
- Default Value resolution.
- Sanitization.
- Validation.
- Conditions, including PHP and JavaScript evaluation.
- Nested Components.
- Repeater UUIDv4 row identity and path resolution.
- Component extension.
- Asset Manager and local dependency version resolution.
- Lazy initialization.
- Common value semantics.

### Phase 3: Panel Engine — Required

- Sections, Pages, Page Parts, and mixed Automatic/Custom Page types.
- Shared sidebar.
- Automatic Mode.
- Custom Mode.
- Shared Component rendering/behavior across both modes.
- One shared Panel Form and Panel-wide AJAX Save.
- Panel Submission Processor with per-Page results.
- Automatic Option persistence and Custom Page `save_callback` dispatch.
- Reset.
- Search.
- Templates.
- Panel menu registration and duplicate-name notice.

### Phase 4: Additional Features — Important

- JSON Import / Export.
- Optional URL Converter.
- CSS Compiler and Dynamic CSS.
- CSS Asset Storage.
- Multisite isolation.
- WPML and Polylang integration.
- Versioning and Migration.

### Phase 5: Extensibility — Future Development

- Form Engine.
- Dynamic Tags.
- Additional Component Extensions.
- Debug Tools.
- Documentation Generator.
- Meta Box integration and other form consumers.
- WP-CLI helpers where useful.

---

## 24. Final Documentation and Examples

After the framework and Panel implementation are complete, create interactive documentation using HTML, CSS, and JavaScript. The documentation page must include generators/builders for Panels, Sections, Pages, Page Parts, and Components.

The documentation must include a full reference and working examples for:

1. Framework initialization and Panel registration.
2. Panel settings.
3. Multiple Pages and their settings.
4. Automatic and Custom modes, including their navigation behavior.
5. Sections, Pages, and Page Parts.
6. The shared sidebar.
7. Every implemented Component and all supported attributes.
8. Component Interface and Component extension.
9. Value resolution, defaults, sanitization, and validation.
10. Conditions, nested AND/OR groups, Repeater paths, and protected-value behavior.
11. Asset declarations, dependencies, version resolution, and lazy initialization.
12. CSS Compiler and per-Component CSS configuration.
13. Hooks and their arguments/execution timing.
14. JSON Import/Export and URL conversion.
15. Versioning and Migration.
16. RTL/LTR, WPML, Polylang, and Multisite behavior.
17. Independent Component rendering outside a Panel.

Create at least these working examples:

- A theme settings Panel using Automatic Mode, with multiple Pages and representative Components.
- A plugin settings Panel containing Custom Pages, with arbitrary HTML, a custom save handler, Components, Page Parts placed at programmer-selected locations, and the shared Section/Page sidebar.
- An example of extending a base Component in a Panel-local Registry.
- An example of a nested Repeater whose child condition refers to a sibling field without the Programmer specifying a row index.
- An example of a Component used outside a Panel.
- An example of a schema migration from one settings version to another.

The examples must use the final public API. Do not document placeholder APIs that are not implemented.

---

## 24.1. API Contract: required documentation format

An **API Contract** is the exact agreement between the framework implementation and the Programmer who calls it. It defines more than a method name: it specifies the method signature, required/optional arguments, accepted data shapes, return type, errors, side effects, lifecycle timing, security expectations, and behavior for edge cases.

Every public class/method used by a Client or by another Framework subsystem must have an API Contract. The implementation and examples must follow that contract. If a method changes, update its contract and all affected examples together.

For every public method, document at least:

1. **Purpose:** the one responsibility of the method.
2. **Signature:** exact method name and PHP 7.4-compatible signature.
3. **Arguments:** each argument's type, required/optional status, default, accepted structure, and whether it is modified.
4. **Return value:** exact type/shape and whether it can return `WP_Error` or `null`.
5. **Side effects:** whether it renders output, registers hooks/assets, changes in-memory state, writes an Option, or performs no persistent operation.
6. **Lifecycle:** when it may be called and whether repeated calls are safe/idempotent.
7. **Failure behavior:** how invalid arguments, duplicate IDs, missing Components, permission failures, and internal errors are reported.
8. **Security and ownership:** which subsystem is responsible for authorization, sanitization, validation, and persistence.
9. **Example:** a realistic call and the expected result.

The shared Panel Save has two coordinated API levels. `ComponentEngine::process_submission()` is a pure, per-Page data-processing method. `PanelSubmissionProcessor::submit()` coordinates the complete Panel request and applies the persistence policy for each Page type.

#### ComponentEngine::process_submission() — per-Page value processing

| Item | Contract |
|---|---|
| Purpose | Process submitted Component values for one Page without saving them |
| Signature | `process_submission( array $definitions, array $submitted, array $previous, array $context = array() )` |
| `$definitions` | Registered, normalized Component definitions belonging to one Page, including nested definitions and Page Part Toggle definitions |
| `$submitted` | That Page's values extracted from the shared Panel Form; may contain nested Repeater UUIDv4 keys. Framework-reserved markers must already be removed |
| `$previous` | Previously stored values for that Page, used to preserve hidden/disabled/read-only values |
| `$context` | Trusted Panel, Page, language, mode, site, current paths, and runtime context |
| Success return | Complete processed Page value tree as an array, including protected previous values and accepted new values |
| Failure return | `WP_Error` with one or more structured error codes and full Component paths |
| Side effects | No Option/database writes, no callbacks for persistence, no redirects, and no direct output |
| Security | The shared AJAX Controller verifies Nonce/capability once; this method rejects unregistered paths and applies server-side Conditions, sanitization, and validation |
| Lifecycle | Called by the Panel Submission Processor once for each submitted **Automatic Page** after request authentication and previous-value resolution |

PHP 7.4-compatible declaration:

```php
/**
 * @param array $definitions Registered Component definitions for one Page.
 * @param array $submitted Submitted values extracted for this Page from the shared Panel Form.
 * @param array $previous Previously stored values for this Page.
 * @param array $context Trusted Panel/Page/runtime context.
 * @return array|\WP_Error Complete processed Page values or a processing error.
 */
public function process_submission(
    array $definitions,
    array $submitted,
    array $previous,
    array $context = array()
);
```

The Panel Submission Processor calls this method only for Automatic Pages. Custom Page callbacks must not call this method to process Custom Page values; they may use the optional PHP Condition Evaluator when they need condition-state calculations.

#### PanelSubmissionProcessor::submit() — one Panel-wide submission

| Item | Contract |
|---|---|
| Purpose | Process and coordinate one submitted Panel Form containing every Automatic and Custom Page |
| Signature | `submit( array $submitted_pages, array $context = array() )` |
| `$submitted_pages` | The authenticated request's Page-ID-keyed submission map, including raw Custom Page payloads. The processor extracts values for Automatic Pages only; it does not parse/process Custom Page values |
| `$context` | Trusted Panel identity, current User, site/blog ID, language, request ID, and authenticated request metadata |
| Previous values | Loaded internally only for Automatic Pages from the Panel's language-specific Option. Custom Page previous values are never loaded by the framework. |
| Success return | Standardized result array containing overall status and `pages[page_id]` result entries |
| Failure return | A top-level `WP_Error` only for Panel-wide failures (for example invalid Panel/request); Page-specific processing or callback failures appear in the corresponding Page result |
| Side effects | Processes and writes successful Automatic Page values to the Panel Option once; invokes each registered Custom Page `save_callback` with trusted metadata only; emits Page result hooks; may trigger CSS recompilation after successful Automatic writes |
| Security | Called only after the existing AJAX Controller verifies Nonce and capability; validates Panel/Page IDs, Page-presence markers, and registered Page types. Component path validation applies only to Automatic Page payloads; Custom Page values remain Programmer-owned |
| Lifecycle | Called once for one shared Panel Save request, never once per Page from a Client handler |

PHP 7.4-compatible declaration:

```php
/**
 * @param array $submitted_pages Submitted values grouped by Page ID.
 * @param array $context Trusted, authenticated Panel submission context.
 * @return array|\WP_Error Panel-wide result report or a fatal request error.
 */
public function submit(
    array $submitted_pages,
    array $context = array()
);
```

Example call from the existing AJAX Controller after its normal Nonce/capability checks:

```php
$payload = isset( $_POST['sheyda_panel_submission'] )
    ? wp_unslash( $_POST['sheyda_panel_submission'] )
    : array();

$submitted_pages = isset( $payload['pages'] ) && is_array( $payload['pages'] )
    ? $payload['pages']
    : array();

$result = $panel->submission_processor()->submit(
    $submitted_pages,
    array(
        'panel'    => $panel->get_name(),
        'user_id'  => get_current_user_id(),
        'site_id'  => get_current_blog_id(),
        'language' => determine_locale(),
    )
);

// Return $result through the existing AJAXFactory response convention.
```

The processor validates and processes Automatic Pages independently, writes successful Automatic Page values in one update to the Panel Option, and dispatches `save_callback` for every registered Custom Page with a valid presence marker, regardless of Section/Page navigation visibility. The processor does not parse or process Custom Page values; those callbacks read raw `$_POST` and own all data handling. It returns a result map keyed by Page ID. It must not report global success if any submitted Page fails. Since a WordPress Option and arbitrary Client callbacks do not share a transaction, partial success is permitted and must be reported exactly.

#### Custom Page callback contract

There is no `get_values_callback`. The Programmer loads values inside the Custom Page's own render code and supplies them through Component `value` arguments.

`save_callback( $panel, $page, $save_context )` is a dispatch callback only. It is invoked after the shared Panel request has passed Nonce/capability checks. It reads raw `$_POST` as needed, performs all Custom Page value extraction, sanitization, validation, optional PHP Condition evaluation, business logic, and persistence, then returns exactly `true` or `WP_Error`. The framework does not pass a processed value tree or previous values, and does not call the Component Engine for Custom Page submissions.

## 24.2. Canonical Public API Used by the Examples

The following examples define the expected public API for creating and using Panels. The implementation must provide these methods (or an exactly equivalent API with the same documented behavior). Do not leave the examples as pseudo-code or invent a different API in the implementation without updating this specification.

The examples use PHP 7.4-compatible syntax. All classes are under the `Sheyda\Panel` namespace. The framework may expose the `Application` as a singleton for accessing the one framework-wide `PanelManager`; this is only an application lifecycle/registration entry point and must not become a Service Container or a dependency resolver.

Required public API:

- `Application::instance()` returns the framework's single Application instance.
- `$application->init()` performs idempotent framework initialization.
- `$application->panel_manager()` returns the Panel Manager.
- `$application->component_engine()->render( $type, $args, $context )` renders a standalone Component using the global base Registry.
- `$panel_manager->register( $panel )` registers a Panel and rejects duplicate Panel names.
- `new Panel( $args )` creates a Panel configuration object. It has no Panel-wide `mode` property.
- `$panel->add_section( $args )` registers a Section and returns its Section object.
- `$section->add_page( $args )` registers a Page and returns its Page object. `$args['type']` is required and must be `automatic` or `custom`. A Custom Page must define `render_callback`; it may define `save_callback` when the shared Panel Save action should trigger Client persistence. No `get_values_callback` exists. `save_callback` receives `( $panel, $page, $save_context )`, reads raw `$_POST` itself, and returns exactly `true` or `WP_Error`.
- `$page->add_part( $args )` registers a Page Part and returns its PagePart object.
- `$page->add_component( $type, $args )` registers a Component directly on the Page, outside any Page Part.
- `$part->add_component( $type, $args )` registers a Component in that Page Part.
- `$panel->components()` returns the Panel-local Component Registry.
- `$panel->submission_processor()` returns the Panel's `PanelSubmissionProcessor`. It is the single coordinator invoked by the shared Panel Save action; call `submit()` once with the complete Page-ID-keyed payload, not once per Page.
- `$panel->component_engine()` returns the shared Component Engine used by the Panel. It is not a Storage object.
- `$panel->get_section( $section_id )`, `$panel->get_page( $page_id )`, `$section->get_page( $page_id )`, `$page->get_part( $part_id )`, and `$page->get_component_definition( $component_id )` return the registered object/definition or `null`.
- `$page->get_component_definitions()` returns all registered Component definitions for that Page, including Page Parts, Page-root Components, and nested definitions. The Panel Submission Processor uses this list for Automatic Page processing only. Framework rendering may use the definitions to emit client-side Condition metadata for either Page type. A Custom Page Programmer may retrieve definitions explicitly for optional PHP Condition evaluation. The Submission Processor must never use Custom Page definitions to extract, process, validate, sanitize, preserve, or persist Custom Page values.
- `$definition->get_args()` returns the normalized argument array for a registered Component definition without mutating it. It is available to a Programmer who intentionally calls the optional PHP Condition Evaluator.
- `$page->get_id()`, `$page->get_title()`, and `$page->get_type()` return stable Page metadata.
- `$page->get_parts()` returns registered Page Parts in registration order.
- `$panel->submission_processor()->submit( $submitted_pages, $context = array() )` coordinates one Panel-wide submission, processes Automatic Pages by Page ID, dispatches Custom Page save callbacks without processing their values, and returns per-Page results.
- A Custom Page's `render_callback` loads its own current data and supplies Component `value` arguments. Its optional `save_callback` reads raw `$_POST` and performs all Client-owned data handling. The framework never loads, processes, or persists Custom Page values.
- `$panel->render_component( $type_or_definition, $args = array(), $context = array() )` renders one Component and returns its HTML string. It uses the same Component Engine and Asset Manager as Automatic Pages.
- `$panel->render_page_part( $part_or_id, $content_callback, $args = array(), $context = array() )` renders a registered Page Part wrapper at the exact position where the Programmer calls it. `$content_callback` must return the Page Part's inner HTML. This API is primarily used inside Custom Page HTML; Automatic Pages render their Page Parts through the Automatic renderer. Inside an Automatic Page, the framework resolves the Toggle value from Automatic storage. Inside a Custom Page, the Programmer must pass the current Toggle value as `$args['value']`. In both cases the helper generates its input name for the shared Panel Form; the Programmer must not pass a separate `toggle_name`.
- `$panel->render_sidebar( $args = array() )` returns the shared Section/Page sidebar HTML. It is normally rendered once per Panel document.
- `$panel->render()` renders the complete Panel document, including every Automatic and Custom Page. Every Custom Page callback is invoked as part of this render.
- `$page->get_component_definitions()` returns definitions owned by that Page, independent of Page type. The Automatic renderer and JavaScript Condition initialization may inspect definitions for either Page type. The Panel Submission Processor may use this method for Automatic Page processing only; it must not inspect Custom Page definitions as submitted data or run their Component submission pipeline.
- `$panel->component_engine()->process_submission( $definitions, $submitted, $previous, $context )` performs server-side path resolution, PHP Conditions, protected-state preservation, sanitization, validation, and nested Component processing for one Automatic Page. It returns processed values or `WP_Error`; it is not invoked for Custom Pages and never persists data.
- `$panel->submission_processor()->submit( $submitted_pages, $context )` is called once for the whole Panel Form and coordinates all Page processing and persistence.
- `PanelManager` exposes `register( $panel )` and `get( $panel_name )`.
- `Application` exposes `panel_manager()` and a global `component_engine()` for rendering Components outside a Panel.

A Custom Page declares `render_callback`. The framework invokes the callback for every Custom Page while rendering the complete Panel document, not only for the active Page. The callback receives `( $panel, $page, $render_context )`, loads any Client-owned values itself, passes explicit `value` attributes when rendering Components, and returns that Page's custom inner HTML as a string. It must not directly echo; template output must be captured with `ob_start()`/`ob_get_clean()` and returned. The callback must not emit a `<form>`, Page-specific Save control, independent Nonce, or separate request handler; it must not perform a full-page navigation or assume the Page is currently visible. The framework automatically initializes JavaScript Conditions for framework-rendered Components in this returned HTML.

Page navigation is always handled by the shared JavaScript sidebar. Do not define `page_query_arg` or a Custom-only Page-reload mechanism. The Panel template creates exactly one outer Panel Form; Page callbacks only render inner content and must not output a nested form or independent Save button.

`render_component()` must accept a Component definition returned by `get_component_definition()` as well as a type string plus arguments. If a definition is passed, the optional `$args` array overrides only the supplied runtime attributes (for example, the current `value`) and must not mutate the registered definition.

`render_page_part()` must:

1. Accept only a Page Part registered on the current Page.
2. Render the standard Page Part header with its required icon, title, subtitle, and Toggle.
3. Bind the Toggle to the framework-reserved Page Part state key and generate its HTML name in the shared Panel Form automatically. For an Automatic Page, resolve its current value from Automatic storage. For a Custom Page, use only the explicit `$args['value']` supplied by the Programmer; never attempt to load or infer a Custom Page value. Do not require or accept a manually supplied `toggle_name` in Panel context.
4. Invoke `$content_callback` at the call location and insert its returned HTML into the Page Part content region.
5. Add the Page/Part context to Components rendered inside the callback so Part availability is applied to all those Components.
6. Keep all child Components in the DOM when the Part is toggled off; only their availability/state changes.
7. Return an HTML string and collect any assets required by Components rendered by the callback.
8. Avoid writing any Custom Page values. Automatic Page Part Toggle state is persisted with Automatic Page Option values. In Custom Pages, the Programmer reads the Toggle from raw request data and decides whether/how to persist it.

For Panel submission, the shared form uses Page-scoped names for framework-rendered Component controls. The Automatic Page payload is split by Page ID and passed to Component Engine processing. Custom Page payloads are not passed to the Component Engine; the Programmer reads them from raw `$_POST`. The Engine returns processed values for Automatic Pages only and never writes to a WordPress Option or Client storage.

## 24.3. Complete Mixed Panel Example — Automatic and Custom Pages

This is the required reference implementation for a theme settings Panel. It demonstrates the new hierarchy `Panel > Section > Page > Page Part`, several Automatic Pages, a Custom Page inside the same Panel, Components both inside and outside Page Parts, a nested Repeater, Conditions, translations, CSS mapping, hooks, a Panel-local Component extension, migrations, and the shared Search/Sidebar/navigation infrastructure.

### 24.3.1. Initialize the framework and create the Panel

```php
<?php

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

add_action( 'init', 'my_theme_register_settings_panel', 20 );

function my_theme_register_settings_panel() {
    $application = Application::instance();
    $application->init();

    $panel = new Panel(
        array(
            'name'            => 'my_theme_settings',
            'page_title'      => __( 'Theme Settings', 'my-theme' ),
            'menu_title'      => __( 'Theme Settings', 'my-theme' ),
            'menu_parent'     => 'themes.php',
            'menu_slug'       => 'my-theme-settings',
            'menu_capability' => 'manage_options',
            'options_name'    => 'my_theme_settings',
            'version'         => '1.4.0',
            'schema_version'  => 2,
            'admin_bar'       => false,
            'default_page'    => 'general',
            'css_filename'    => 'my-theme-settings',
            'sidebar'         => true,
        )
    );

    my_theme_register_panel_components( $panel );
    my_theme_register_panel_sections_and_pages( $panel );
    my_theme_register_panel_migrations( $panel );

    $application->panel_manager()->register( $panel );
}
```

The Panel has no `mode` argument. `options_name` is present because this Panel contains Automatic Pages. The same Panel also contains a Custom Page; the framework does not read or write the Custom Page's values through `my_theme_settings`.

### 24.3.2. Register a Panel-local Component extension

```php
<?php

use Sheyda\Panel\Components\Input\InputComponent;

class MyThemeBrandInput extends InputComponent {

    public function get_defaults(): array {
        return array_merge(
            parent::get_defaults(),
            array(
                'input_type' => 'text',
                'classes'    => 'my-theme-brand-input',
            )
        );
    }
}

function my_theme_register_panel_components( $panel ) {
    // Replaces `input` only inside this Panel's local Registry.
    $panel->components()->extend( 'input', MyThemeBrandInput::class );
}
```

### 24.3.3. Register Sections, Pages, Page Parts, and Components

A Section contains Pages. Each Page declares its own type. Page Parts organize the content of a Page but are not sidebar destinations. The example also registers a Page-level Component outside any Page Part.

```php
<?php

function my_theme_register_panel_sections_and_pages( $panel ) {

    // ---------------------------------------------------------
    // Section: General
    // ---------------------------------------------------------
    $general_section = $panel->add_section(
        array(
            'id'    => 'general_settings',
            'label' => __( 'General Settings', 'my-theme' ),
            'icon'  => 'dashicons-admin-generic',
        )
    );

    // Automatic Page: General.
    $general_page = $general_section->add_page(
        array(
            'id'    => 'general',
            'type'  => 'automatic',
            'title' => __( 'General', 'my-theme' ),
            'label' => __( 'General', 'my-theme' ),
            'icon'  => 'dashicons-admin-settings',
        )
    );

    // Page-root Component: not inside a Page Part.
    $general_page->add_component(
        'notice',
        array(
            'id'    => 'general_intro',
            'type'  => 'info',
            'title' => __( 'Welcome', 'my-theme' ),
            'text'  => __( 'Configure the basic identity and announcement settings.', 'my-theme' ),
        )
    );

    // Page Part 1: Identity.
    $identity = $general_page->add_part(
        array(
            'id'             => 'identity',
            'icon'           => 'dashicons-id',
            'title'          => __( 'Site Identity', 'my-theme' ),
            'subtitle'       => __( 'Main site title and announcement settings.', 'my-theme' ),
            'toggle'         => true,
            'default_enabled'=> true,
        )
    );

    $identity->add_component(
        'input',
        array(
            'id'          => 'site_tagline',
            'label'       => __( 'Site tagline', 'my-theme' ),
            'input_type'  => 'text',
            'default'     => __( 'A website powered by WordPress', 'my-theme' ),
            'placeholder' => __( 'Enter a short tagline', 'my-theme' ),
            'description' => __( 'Shown in the site header when enabled.', 'my-theme' ),
            'validation'  => array(
                'string'     => true,
                'max_length' => 120,
            ),
            'i18n'        => array(
                'fa_IR' => array(
                    'label'       => 'شعار سایت',
                    'description' => 'در صورت فعال بودن در سربرگ سایت نمایش داده می‌شود.',
                ),
            ),
        )
    );

    $identity->add_component(
        'switch',
        array(
            'id'      => 'show_announcement',
            'label'   => __( 'Show announcement bar', 'my-theme' ),
            'default' => false,
        )
    );

    $identity->add_component(
        'input',
        array(
            'id'          => 'announcement_text',
            'label'       => __( 'Announcement text', 'my-theme' ),
            'input_type'  => 'text',
            'default'     => '',
            'conditions'  => array(
                'relation'   => 'AND',
                'conditions' => array(
                    array(
                        'name'     => 'show_announcement',
                        'operator' => '===',
                        'value'    => true,
                    ),
                ),
            ),
            'validation' => array(
                'string'     => true,
                'max_length' => 180,
            ),
        )
    );

    // Page Part 2: Social links with a nested Repeater.
    $social_part = $general_page->add_part(
        array(
            'id'       => 'social_links_part',
            'icon'     => 'dashicons-share',
            'title'    => __( 'Social Links', 'my-theme' ),
            'subtitle' => __( 'Manage the links displayed in the site footer.', 'my-theme' ),
            'toggle'   => true,
        )
    );

    $social_part->add_component(
        'repeater',
        array(
            'id'                 => 'social_links',
            'label'              => __( 'Social links', 'my-theme' ),
            'min'                => 0,
            'max'                => 20,
            'add_button_text'    => __( 'Add social link', 'my-theme' ),
            'remove_button_text' => __( 'Remove', 'my-theme' ),
            'title_field'        => '{{{ label }}}',
            'default'            => array(
                array(
                    'enabled' => true,
                    'label'   => 'Instagram',
                    'url'     => 'https://www.instagram.com/',
                ),
                array(
                    'enabled' => true,
                    'label'   => 'LinkedIn',
                    'url'     => 'https://www.linkedin.com/',
                ),
            ),
            'fields' => array(
                array(
                    'id'      => 'enabled',
                    'type'    => 'switch',
                    'label'   => __( 'Enabled', 'my-theme' ),
                    'default' => true,
                ),
                array(
                    'id'         => 'label',
                    'type'       => 'input',
                    'input_type' => 'text',
                    'label'      => __( 'Link title', 'my-theme' ),
                    'default'    => '',
                    'conditions' => array(
                        'relation'   => 'AND',
                        'conditions' => array(
                            array(
                                'name'     => '@sibling.enabled',
                                'operator' => '===',
                                'value'    => true,
                            ),
                        ),
                    ),
                ),
                array(
                    'id'         => 'url',
                    'type'       => 'input',
                    'input_type' => 'url',
                    'label'      => __( 'URL', 'my-theme' ),
                    'default'    => '',
                    'validation' => array( 'url' => true ),
                    'conditions' => array(
                        'relation'   => 'AND',
                        'conditions' => array(
                            array(
                                'name'     => '@sibling.enabled',
                                'operator' => '===',
                                'value'    => true,
                            ),
                        ),
                    ),
                ),
            ),
        )
    );

    // ---------------------------------------------------------
    // Section: Appearance
    // ---------------------------------------------------------
    $appearance_section = $panel->add_section(
        array(
            'id'    => 'appearance_settings',
            'label' => __( 'Appearance', 'my-theme' ),
            'icon'  => 'dashicons-art',
        )
    );

    // Automatic Page: Colors.
    $colors_page = $appearance_section->add_page(
        array(
            'id'    => 'colors',
            'type'  => 'automatic',
            'title' => __( 'Colors', 'my-theme' ),
            'label' => __( 'Colors', 'my-theme' ),
            'icon'  => 'dashicons-admin-customizer',
        )
    );

    $colors_part = $colors_page->add_part(
        array(
            'id'       => 'main_colors',
            'icon'     => 'dashicons-art',
            'title'    => __( 'Main Colors', 'my-theme' ),
            'subtitle' => __( 'Set the primary and surface colors.', 'my-theme' ),
            'toggle'   => true,
        )
    );

    $colors_part->add_component(
        'color',
        array(
            'id'       => 'primary_color',
            'label'    => __( 'Primary color', 'my-theme' ),
            'default'  => '#2271b1',
            'selector' => '.my-theme-button, .my-theme-link',
            'css'      => array(
                'color' => array(
                    'source' => 'value',
                    'format' => 'raw',
                ),
                'background-color' => array(
                    'source'   => 'value',
                    'format'   => 'raw',
                    'selector' => '.my-theme-button',
                ),
            ),
        )
    );

    $colors_part->add_component(
        'color',
        array(
            'id'       => 'surface_color',
            'label'    => __( 'Surface color', 'my-theme' ),
            'default'  => '#ffffff',
            'selector' => '.my-theme-card',
            'css'      => array(
                'background-color' => array(
                    'source' => 'value',
                    'format' => 'raw',
                ),
            ),
        )
    );

    // Automatic Page: Layout, inside the same Appearance Section.
    $layout_page = $appearance_section->add_page(
        array(
            'id'    => 'layout',
            'type'  => 'automatic',
            'title' => __( 'Layout', 'my-theme' ),
            'label' => __( 'Layout', 'my-theme' ),
            'icon'  => 'dashicons-layout',
        )
    );

    $layout_part = $layout_page->add_part(
        array(
            'id'       => 'container',
            'icon'     => 'dashicons-editor-expand',
            'title'    => __( 'Container', 'my-theme' ),
            'subtitle' => __( 'Control the main content width.', 'my-theme' ),
            'toggle'   => true,
        )
    );

    $layout_part->add_component(
        'spinner',
        array(
            'id'        => 'container_width',
            'label'     => __( 'Container width', 'my-theme' ),
            'default'   => 1200,
            'min'       => 600,
            'max'       => 1800,
            'step'      => 10,
            'unit_type' => 'px',
            'selector'  => '.my-theme-container',
            'css'       => array(
                'max-width' => array(
                    'source' => 'value',
                    'unit'   => 'px',
                ),
            ),
        )
    );

    // ---------------------------------------------------------
    // Section: Advanced — contains a Custom Page in this same Panel.
    // ---------------------------------------------------------
    $advanced_section = $panel->add_section(
        array(
            'id'    => 'advanced_settings',
            'label' => __( 'Advanced', 'my-theme' ),
            'icon'  => 'dashicons-admin-tools',
        )
    );

    $advanced_page = $advanced_section->add_page(
        array(
            'id'              => 'advanced',
            'type'            => 'custom',
            'title'           => __( 'Advanced', 'my-theme' ),
            'label'           => __( 'Advanced', 'my-theme' ),
            'icon'            => 'dashicons-editor-code',
            'render_callback' => 'my_theme_render_advanced_custom_page',
            'save_callback'   => 'my_theme_save_advanced_page_values',
        )
    );

    // Register a Page Part that the Custom Page callback can place anywhere.
    $custom_code_part = $advanced_page->add_part(
        array(
            'id'       => 'custom_code_part',
            'icon'     => 'dashicons-editor-code',
            'title'    => __( 'Custom Code', 'my-theme' ),
            'subtitle' => __( 'This Page Part is rendered inside a custom HTML card.', 'my-theme' ),
            'toggle'   => true,
        )
    );

    $custom_code_part->add_component(
        'ace_editor',
        array(
            'id'         => 'custom_css',
            // No full HTML name is supplied; the framework generates the Panel/Page name from this Component ID.
            'label'      => __( 'Custom CSS', 'my-theme' ),
            'language'   => 'css',
            'theme'      => 'chrome',
            'default'    => '',
            'settings'   => array(
                'fontSize'        => 14,
                'showPrintMargin' => false,
            ),
            'lazy'       => true,
            'exportable' => true,
        )
    );
}
```

The `social_links` Repeater demonstrates nested Components, sibling Conditions, persistent UUIDv4 row identities, Swapy sorting, and default rows. The Programmer defines child fields once and must not specify a runtime row index or UUID. Page Part Toggle state is framework-managed on Automatic Pages. In Custom Pages, the Programmer supplies the Toggle's initial value and handles its submitted value. Each Part's Components remain in the DOM; the shared JavaScript layer updates their availability state.

### 24.3.4. Render and save the Custom Page that belongs to the same Panel

The Programmer owns the Custom Page's data source and UI. The render callback loads the current values itself and passes them to the Components. The save callback reads raw `$_POST`, performs all Client-specific processing, and persists the values. The framework does not resolve values or call Component submission processing for this Page.

```php
<?php

function my_theme_get_advanced_page_values() {
    $values = get_option( 'my_theme_advanced_settings', array() );
    return is_array( $values ) ? $values : array();
}

function my_theme_render_advanced_custom_page( $panel, $page, $render_context ) {
    $custom_values = my_theme_get_advanced_page_values();
    $custom_css = isset( $custom_values['custom_css'] )
        ? $custom_values['custom_css']
        : '';
    $part_enabled = isset( $custom_values['custom_code_enabled'] )
        ? (bool) $custom_values['custom_code_enabled']
        : true;

    $part = $page->get_part( 'custom_code_part' );

    ob_start();
    ?>
    <div class="my-theme-advanced-layout">
        <div class="my-theme-custom-intro">
            <h2><?php echo esc_html( $page->get_title() ); ?></h2>
            <p><?php esc_html_e( 'This layout and its current values are fully controlled by the theme.', 'my-theme' ); ?></p>
        </div>

        <?php
        echo $panel->render_page_part(
            $part,
            function () use ( $panel, $page, $custom_css ) {
                return $panel->render_component(
                    $page->get_component_definition( 'custom_css' ),
                    array( 'value' => $custom_css ),
                    array(
                        'page_id' => $page->get_id(),
                        'mode'    => 'custom',
                    )
                );
            },
            array( 'value' => $part_enabled ),
            array(
                'page_id' => $page->get_id(),
                'mode'    => 'custom',
            )
        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted framework-rendered Page Part HTML.
        ?>
    </div>
    <?php
    return ob_get_clean();
}

function my_theme_save_advanced_page_values( $panel, $page, $save_context ) {
    $request = isset( $_POST['sheyda_panel_submission'] ) && is_array( $_POST['sheyda_panel_submission'] )
        ? wp_unslash( $_POST['sheyda_panel_submission'] )
        : array();

    $page_id = $page->get_id();
    $posted = isset( $request['pages'][ $page_id ] ) && is_array( $request['pages'][ $page_id ] )
        ? $request['pages'][ $page_id ]
        : array();

    $previous = my_theme_get_advanced_page_values();
    $next = $previous;

    // The Programmer handles sanitization and validation.
    $next['custom_css'] = isset( $posted['custom_css'] )
        ? sanitize_textarea_field( $posted['custom_css'] )
        : ( isset( $previous['custom_css'] ) ? $previous['custom_css'] : '' );

    $next['custom_code_enabled'] = isset( $posted['_page_parts']['custom_code_part'] )
        && '1' === (string) $posted['_page_parts']['custom_code_part'];

    if ( $previous === $next ) {
        return true;
    }

    if ( update_option( 'my_theme_advanced_settings', $next, false ) ) {
        return true;
    }

    if ( get_option( 'my_theme_advanced_settings', array() ) === $next ) {
        return true;
    }

    return new WP_Error(
        'advanced_page_save_failed',
        __( 'Could not save Advanced Page settings.', 'my-theme' ),
        array( 'page_id' => $page_id )
    );
}
```

The shared Panel Submission Processor invokes `my_theme_save_advanced_page_values()` after request authentication. The callback reads the raw Page payload and owns sanitization, validation, state preservation, and persistence. The framework only records whether the callback returned `true` or `WP_Error`. The framework does not call a value-loading callback, process the Custom Page's Components, or preserve its previous values.

The Page Part Toggle's current value is supplied explicitly by the Programmer in `render_page_part()` and its posted value is persisted by the Programmer. The `custom_css` Component's current value is likewise supplied explicitly through `value`.

### 24.3.5. Register migrations, hooks, and framework behaviors

```php
<?php

function my_theme_register_panel_migrations( $panel ) {
    $panel->add_migration( 2, 'my_theme_migrate_settings_to_schema_2' );
}

function my_theme_migrate_settings_to_schema_2( $settings, $context ) {
    if ( isset( $settings['general']['old_tagline'] ) ) {
        $settings['general']['site_tagline'] = $settings['general']['old_tagline'];
        unset( $settings['general']['old_tagline'] );
    }

    return $settings;
}

add_action(
    'sheyda/panel/my_theme_settings/before_render',
    'my_theme_before_settings_render'
);

function my_theme_before_settings_render( $panel, $render_context ) {
    // Add Client-specific behavior before all Pages are rendered.
}

add_filter(
    'sheyda/panel/my_theme_settings/component/after_render',
    'my_theme_after_component_render',
    10,
    4
);

function my_theme_after_component_render( $html, $component_args, $panel, $render_context ) {
    return $html;
}
```

The following behaviors are supplied by the framework for Automatic Pages and must not be reimplemented by the theme:

- Read Automatic Page values from the single language-specific Option array, using Page ID and Component ID paths.
- Never read or overwrite the Client-owned Option used by the Custom `advanced` Page.
- Render all Sections and all Pages (Automatic and Custom) into one admin document.
- Render the Section/Page sidebar once and switch active Pages with JavaScript without reloading the browser page.
- Evaluate Section/Page Conditions for navigation and visual visibility only. Their result must not disable Page controls, omit Page-presence markers, skip Automatic Page processing, or suppress Custom Page `save_callback` dispatch. Hidden Pages remain part of the shared submission.
- Render Automatic Page Parts with the standard icon/title/subtitle/Toggle header.
- Render Page-root Components outside Page Parts in their registration order.
- Invoke each Custom Page's `render_callback` while building the Panel document.
- Search labels, descriptions, subtitles, tooltips, options, and safe human-readable values; activate the correct Section, Page, Page Part, Tab, or Repeater row as needed.
- Enqueue only local assets required by Components invoked on the Panel screen; resolve duplicate asset declarations and choose the newest version before printing.
- Lazy-initialize `date_range`, `text_editor`, and `ace_editor` where possible.
- Render one Panel Form and one Save control for all Automatic and Custom Pages.
- Submit the shared Panel Form once. Framework-rendered Component controls use Page-scoped names; Custom Page arbitrary HTML controls may use Programmer-defined names.
- Run one Panel Submission Processor. It delegates Automatic Page values to the Component Engine and invokes each Custom Page's `save_callback` without processing Custom Page values.
- Save successful Automatic Page values in the Panel Option and record each Custom callback's result separately.
- Return and display save results separately for every Page, including Component-level error details when supplied.
- Enforce one Nonce/capability check for the complete Panel submission. Automatic Page Conditions, sanitization, and validation are performed by the framework; Custom Page data handling is performed by the Programmer.
- Preserve previous hidden, disabled, read-only, or Page-Part-disabled values automatically only for Automatic Pages. A Custom Page Programmer may implement equivalent preservation using the optional PHP Condition Evaluator and their own previous values.
- Provide Save, Reset, JSON Import, and JSON Export controls for Automatic Page settings.
- Reset fields to their declared defaults. Reset the `social_links` Repeater to exactly its two default rows with new UUIDv4 values; a Repeater with no default rows becomes empty.
- Offer the optional URL Converter in the Import flow; it must require explicit user input/confirmation and must not run automatically.
- Compile CSS after relevant successful Automatic settings saves, Reset, and Import; minify output and write it to this site's unique Panel/language Asset Storage path.
- Keep this site's settings and CSS separate from other Multisite sites.

The Programmer may use framework hooks to extend the Panel but must not bypass Automatic save validation or directly modify internal Option metadata.

## 24.4. Complete Custom Page Example — Plugin Settings with Arbitrary HTML and Optional PHP Conditions

This example demonstrates the exact Custom Page ownership boundary:

- The Programmer owns all data loading, initial values, layout, arbitrary HTML, request parsing, sanitization, validation, server-side Condition enforcement when desired, and persistence.
- Framework Components rendered through `render_component()` still receive their standard HTML markup, local assets, and automatic JavaScript Visibility/Disabled/Read-only Conditions.
- The PHP Condition Evaluator is available but optional. The Programmer explicitly calls it for the Components whose state they want to enforce on the server.
- The shared Panel Form and Panel Submission Processor still provide one Save action. The processor invokes the Custom Page `save_callback` after request authentication but does not process its data.

### 24.4.1. Register the Custom Page and its Components

```php
<?php

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

add_action( 'init', 'my_plugin_register_panel', 20 );

function my_plugin_register_panel() {
    $application = Application::instance();
    $application->init();

    $panel = new Panel(
        array(
            'name'            => 'my_plugin_settings',
            'page_title'      => __( 'My Plugin', 'my-plugin' ),
            'menu_title'      => __( 'My Plugin', 'my-plugin' ),
            'menu_parent'     => 'options-general.php',
            'menu_slug'       => 'my-plugin-settings',
            'menu_capability' => 'manage_options',
            'options_name'    => 'my_plugin_automatic_settings',
            'version'         => '1.0.0',
            'schema_version'  => 1,
            'default_page'    => 'general',
        )
    );

    $section = $panel->add_section(
        array(
            'id'    => 'integration',
            'label' => __( 'Integration', 'my-plugin' ),
            'icon'  => 'dashicons-admin-links',
        )
    );

    $page = $section->add_page(
        array(
            'id'              => 'connection',
            'type'            => 'custom',
            'title'           => __( 'API Connection', 'my-plugin' ),
            'label'           => __( 'API Connection', 'my-plugin' ),
            'icon'            => 'dashicons-admin-network',
            'render_callback' => 'my_plugin_render_connection_page',
            'save_callback'   => 'my_plugin_save_connection_page',
        )
    );

    $part = $page->add_part(
        array(
            'id'       => 'connection_part',
            'icon'     => 'dashicons-rest-api',
            'title'    => __( 'Connection Details', 'my-plugin' ),
            'subtitle' => __( 'Configure the remote API connection.', 'my-plugin' ),
            'toggle'   => true,
        )
    );

    $part->add_component(
        'switch',
        array(
            'id'      => 'api_enabled',
            'label'   => __( 'Enable API', 'my-plugin' ),
            'default' => false,
        )
    );

    $part->add_component(
        'input',
        array(
            'id'          => 'api_url',
            'label'       => __( 'API URL', 'my-plugin' ),
            'input_type'  => 'url',
            'default'     => '',
            'conditions'  => array(
                'relation'   => 'AND',
                'conditions' => array(
                    array(
                        'name'     => 'api_enabled',
                        'operator' => '===',
                        'value'    => true,
                    ),
                ),
            ),
        )
    );

    $part->add_component(
        'input',
        array(
            'id'          => 'api_key',
            'label'       => __( 'API Key', 'my-plugin' ),
            'input_type'  => 'password',
            'default'     => '',
            'disabled_conditions' => array(
                'relation'   => 'AND',
                'conditions' => array(
                    array(
                        'name'     => 'api_enabled',
                        'operator' => '===',
                        'value'    => false,
                    ),
                ),
            ),
            'readonly_conditions' => array(
                'relation'   => 'OR',
                'conditions' => array(
                    array(
                        'name'     => 'api_url',
                        'operator' => 'empty',
                    ),
                ),
            ),
        )
    );

    $rules_part = $page->add_part(
        array(
            'id'       => 'rules_part',
            'icon'     => 'dashicons-list-view',
            'title'    => __( 'Rules', 'my-plugin' ),
            'subtitle' => __( 'Optional rules with row-specific conditions.', 'my-plugin' ),
            'toggle'   => true,
        )
    );

    $rules_part->add_component(
        'repeater',
        array(
            'id'              => 'rules',
            'label'           => __( 'Rules', 'my-plugin' ),
            'default'         => array(),
            'fields'          => array(
                array(
                    'id'      => 'enabled',
                    'type'    => 'switch',
                    'label'   => __( 'Enabled', 'my-plugin' ),
                    'default' => true,
                ),
                array(
                    'id'         => 'target',
                    'type'       => 'input',
                    'input_type' => 'url',
                    'label'      => __( 'Target URL', 'my-plugin' ),
                    'default'    => '',
                    'conditions' => array(
                        'relation'   => 'AND',
                        'conditions' => array(
                            array(
                                'name'     => '@sibling.enabled',
                                'operator' => '===',
                                'value'    => true,
                            ),
                        ),
                    ),
                ),
            ),
        )
    );

    $application->panel_manager()->register( $panel );
}
```

The Custom Page's component definitions provide stable IDs and Condition metadata. They do not create a framework-owned storage schema for this Page. The Client may store values in any shape or location it chooses.

### 24.4.2. Load values and render the Custom Page

The Programmer reads the current settings from its own storage and passes each current value explicitly to the Component renderer. The framework does not call a value callback or resolve these values.

```php
<?php

function my_plugin_get_connection_settings() {
    $values = get_option( 'my_plugin_connection_settings', array() );
    return is_array( $values ) ? $values : array();
}

function my_plugin_render_connection_page( $panel, $page, $render_context ) {
    $settings = my_plugin_get_connection_settings();

    $enabled = isset( $settings['api_enabled'] )
        ? (bool) $settings['api_enabled']
        : false;
    $api_url = isset( $settings['api_url'] )
        ? $settings['api_url']
        : '';
    $api_key = isset( $settings['api_key'] )
        ? $settings['api_key']
        : '';
    $part_enabled = isset( $settings['connection_part_enabled'] )
        ? (bool) $settings['connection_part_enabled']
        : true;
    $rules = isset( $settings['rules'] ) && is_array( $settings['rules'] )
        ? $settings['rules']
        : array();
    $rules_part_enabled = isset( $settings['rules_part_enabled'] )
        ? (bool) $settings['rules_part_enabled']
        : true;

    $part = $page->get_part( 'connection_part' );

    ob_start();
    ?>
    <div class="my-plugin-connection-page">
        <header class="my-plugin-custom-header">
            <h2><?php echo esc_html( $page->get_title() ); ?></h2>
            <p><?php esc_html_e( 'This HTML layout and all values are owned by the plugin.', 'my-plugin' ); ?></p>
        </header>

        <?php
        echo $panel->render_page_part(
            $part,
            function () use ( $panel, $page, $enabled, $api_url, $api_key ) {
                $html  = '<div class="my-plugin-connection-fields">';
                $html .= $panel->render_component(
                    $page->get_component_definition( 'api_enabled' ),
                    array( 'value' => $enabled ),
                    array( 'page_id' => $page->get_id(), 'mode' => 'custom' )
                );
                $html .= $panel->render_component(
                    $page->get_component_definition( 'api_url' ),
                    array( 'value' => $api_url ),
                    array( 'page_id' => $page->get_id(), 'mode' => 'custom' )
                );
                $html .= $panel->render_component(
                    $page->get_component_definition( 'api_key' ),
                    array( 'value' => $api_key ),
                    array( 'page_id' => $page->get_id(), 'mode' => 'custom' )
                );
                $html .= '</div>';
                return $html;
            },
            array( 'value' => $part_enabled ),
            array(
                'page_id' => $page->get_id(),
                'mode'    => 'custom',
            )
        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted framework-rendered Page Part.

        echo $panel->render_page_part(
            $page->get_part( 'rules_part' ),
            function () use ( $panel, $page, $rules ) {
                return $panel->render_component(
                    $page->get_component_definition( 'rules' ),
                    array( 'value' => $rules ),
                    array( 'page_id' => $page->get_id(), 'mode' => 'custom' )
                );
            },
            array( 'value' => $rules_part_enabled ),
            array( 'page_id' => $page->get_id(), 'mode' => 'custom' )
        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted framework-rendered Page Part.
        ?>

        <div class="my-plugin-custom-card">
            <h3><?php esc_html_e( 'Plugin-specific HTML', 'my-plugin' ); ?></h3>
            <label for="my-plugin-timeout">
                <?php esc_html_e( 'Request timeout (seconds)', 'my-plugin' ); ?>
            </label>
            <input
                id="my-plugin-timeout"
                type="number"
                name="my_plugin_timeout"
                min="1"
                max="120"
                value="<?php echo esc_attr( isset( $settings['timeout'] ) ? $settings['timeout'] : 15 ); ?>"
            />
        </div>
    </div>
    <?php
    return ob_get_clean();
}
```

The `api_enabled`, `api_url`, and `api_key` fields receive framework-managed JavaScript Conditions. The `my_plugin_timeout` input is ordinary HTML and is completely outside the Component Engine. The Programmer owns its value and all processing.

### 24.4.3. Save Custom Page data and optionally evaluate PHP Conditions

The shared Panel Submission Processor invokes this callback after the common Nonce/capability checks. It does not sanitize or process this Page's values. The callback reads the raw request, normalizes the values it needs, and chooses whether to use the PHP Evaluator.

```php
<?php

use Sheyda\Panel\Condition\PhpEvaluator;

function my_plugin_save_connection_page( $panel, $page, $save_context ) {
    $request = isset( $_POST['sheyda_panel_submission'] ) && is_array( $_POST['sheyda_panel_submission'] )
        ? wp_unslash( $_POST['sheyda_panel_submission'] )
        : array();

    $page_id = $page->get_id();
    $posted = isset( $request['pages'][ $page_id ] ) && is_array( $request['pages'][ $page_id ] )
        ? $request['pages'][ $page_id ]
        : array();

    // This Client loads its own previous values. The framework does not do this.
    $previous = my_plugin_get_connection_settings();
    $next = $previous;

    // Normalize values before evaluating Conditions. Raw $_POST values are strings.
    $values = array(
        'api_enabled' => isset( $posted['api_enabled'] ) && '1' === (string) $posted['api_enabled'],
        'api_url'     => isset( $posted['api_url'] ) ? (string) $posted['api_url'] : '',
        'api_key'     => isset( $posted['api_key'] ) ? (string) $posted['api_key'] : '',
    );

    // This PHP evaluation is OPTIONAL and is explicitly chosen by the Programmer.
    // The Custom Page's Page Part Toggle is also Programmer-owned.
    $part_enabled = isset( $posted['_page_parts']['connection_part'] )
        && '1' === (string) $posted['_page_parts']['connection_part'];
    $values['connection_part_enabled'] = $part_enabled;

    $inherited_state = array(
        'visible'  => true,
        'disabled' => ! $part_enabled,
        'readonly' => false,
    );

    // Ask for the state of selected Components. The API supports all three channels:
    // conditions (Visibility), disabled_conditions, and readonly_conditions.
    $definitions = array(
        'api_enabled' => $page->get_component_definition( 'api_enabled' )->get_args(),
        'api_url'     => $page->get_component_definition( 'api_url' )->get_args(),
        'api_key'     => $page->get_component_definition( 'api_key' )->get_args(),
    );

    $states = PhpEvaluator::get_components_states(
        $definitions,
        $values,
        array(
            'page_id'          => $page_id,
            'inherited_state'  => $inherited_state,
        )
    );

    if ( is_wp_error( $states ) ) {
        return $states;
    }

    // The Programmer chooses the preservation policy for each selected Component.
    // Respect the Custom Page's Page Part Toggle for every Component in the Part.
    $api_enabled_state = $states['api_enabled'];
    if ( $api_enabled_state['editable'] ) {
        $next['api_enabled'] = $values['api_enabled'];
    }

    $api_url_state = $states['api_url'];
    if ( $api_url_state['editable'] ) {
        $sanitized_url = esc_url_raw( $values['api_url'] );

        if ( '' !== $sanitized_url && ! wp_http_validate_url( $sanitized_url ) ) {
            return new WP_Error(
                'invalid_api_url',
                __( 'The API URL is invalid.', 'my-plugin' ),
                array(
                    'page_id'      => $page_id,
                    'component_id' => 'api_url',
                    'field_path'   => 'api_url',
                    'reason'       => 'invalid_url_format',
                )
            );
        }

        $next['api_url'] = $sanitized_url;
    }

    $api_key_state = $states['api_key'];
    if ( $api_key_state['editable'] ) {
        $next['api_key'] = sanitize_text_field( $values['api_key'] );
    }

    $next['connection_part_enabled'] = $part_enabled;

    // Preserve/update the Rules Page Part Toggle using the Client's own policy.
    $rules_part_enabled = isset( $posted['_page_parts']['rules_part'] )
        && '1' === (string) $posted['_page_parts']['rules_part'];
    $next['rules_part_enabled'] = $rules_part_enabled;

    // Repeater data is raw in Custom Mode. The Programmer owns row handling.
    $posted_rules = isset( $posted['rules'] ) && is_array( $posted['rules'] )
        ? $posted['rules']
        : array();
    $checked_rules = my_plugin_check_custom_rules( $page, $posted_rules, $rules_part_enabled );
    if ( is_wp_error( $checked_rules ) ) {
        return $checked_rules;
    }

    $previous_rules = isset( $previous['rules'] ) && is_array( $previous['rules'] )
        ? $previous['rules']
        : array();

    if ( ! $rules_part_enabled ) {
        // The Programmer's policy in this example: a disabled Part preserves every previous row.
        $next_rules = $previous_rules;
    } else {
        // Rebuild in submitted order. Omitted UUID keys represent rows the User removed.
        $next_rules = array();

        foreach ( $posted_rules as $uuid => $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }

            $previous_row = isset( $previous_rules[ $uuid ] ) && is_array( $previous_rules[ $uuid ] )
                ? $previous_rules[ $uuid ]
                : array();
            $next_row = $previous_row;
            $row_states = isset( $checked_rules[ $uuid ] ) ? $checked_rules[ $uuid ] : array();

            // Evaluate and apply each child field independently. A protected Target
            // must not prevent an editable Enabled Switch in the same row from changing.
            if ( isset( $row_states['enabled'] ) && ! empty( $row_states['enabled']['editable'] ) ) {
                $next_row['enabled'] = isset( $row['enabled'] ) && '1' === (string) $row['enabled'];
            }

            if ( isset( $row_states['target'] ) && ! empty( $row_states['target']['editable'] ) ) {
                $next_row['target'] = isset( $row['target'] ) ? esc_url_raw( $row['target'] ) : '';
            }

            // Preserve the exact UUID key and submitted visual order.
            $next_rules[ $uuid ] = $next_row;
        }
    }

    $next['rules'] = $next_rules;

    // This is another ordinary HTML field; the Programmer handles it directly.
    if ( isset( $_POST['my_plugin_timeout'] ) ) {
        $timeout = absint( wp_unslash( $_POST['my_plugin_timeout'] ) );
        if ( $timeout < 1 || $timeout > 120 ) {
            return new WP_Error(
                'invalid_timeout',
                __( 'Timeout must be between 1 and 120 seconds.', 'my-plugin' ),
                array(
                    'page_id'      => $page_id,
                    'component_id' => 'my_plugin_timeout',
                    'field_path'   => 'my_plugin_timeout',
                    'reason'       => 'out_of_range',
                )
            );
        }
        $next['timeout'] = $timeout;
    }

    // The Page Part Toggle is also owned by the Programmer in a Custom Page.

    if ( $previous === $next ) {
        return true;
    }

    if ( update_option( 'my_plugin_connection_settings', $next, false ) ) {
        return true;
    }

    if ( get_option( 'my_plugin_connection_settings', array() ) === $next ) {
        return true;
    }

    return new WP_Error(
        'connection_save_failed',
        __( 'Could not save API connection settings.', 'my-plugin' ),
        array( 'page_id' => $page_id )
    );
}
```

Important ownership rules:

- The callback reads raw `$_POST` itself. The framework does not pass `$component_values` or `$previous_values`.
- The Programmer chooses which Components to evaluate with `PhpEvaluator`. In this example, `api_enabled`, `api_url`, and `api_key` are evaluated individually, while ordinary HTML fields remain outside the Evaluator. Other Components can be handled using ordinary Client code.
- `PhpEvaluator` returns state only. It does not preserve old data; the Programmer explicitly keeps `$previous['api_url']` when the Component is not editable.
- The Programmer performs sanitization, validation, and persistence.
- If the callback returns `WP_Error` with `page_id`, `component_id`, `field_path`, and `reason`, the framework can show a precise error notice for the correct Page and Component. If no Component information is supplied, it shows a Page-level error.

### 24.4.4. Evaluate a Repeater child Condition in a Custom Page

The same PHP Evaluator supports Repeater-relative references. The Programmer loops over the raw submitted UUID-keyed rows, creates canonical values for each row, and supplies its runtime UUID/path context. The Programmer does not need to hardcode a numeric index in the Condition definition.

```php
<?php

use Sheyda\Panel\Condition\PhpEvaluator;

function my_plugin_check_custom_rules( $page, $posted_rows, $rules_part_enabled ) {
    $definition = $page->get_component_definition( 'rules' )->get_args();
    $field_definitions = isset( $definition['fields'] ) && is_array( $definition['fields'] )
        ? $definition['fields']
        : array();

    $definitions_by_id = array();
    foreach ( $field_definitions as $field_definition ) {
        if ( isset( $field_definition['id'] ) ) {
            $definitions_by_id[ $field_definition['id'] ] = $field_definition;
        }
    }

    foreach ( array( 'enabled', 'target' ) as $required_id ) {
        if ( ! isset( $definitions_by_id[ $required_id ] ) ) {
            return new WP_Error(
                'missing_repeater_field_definition',
                sprintf( 'The Repeater field definition "%s" is missing.', $required_id ),
                array(
                    'page_id'      => $page->get_id(),
                    'component_id' => 'rules',
                    'field_path'   => 'rules.' . $required_id,
                    'reason'       => 'missing_component_definition',
                )
            );
        }
    }

    $states = array();
    foreach ( $posted_rows as $uuid => $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }

        // Programmer normalizes the raw row before giving it to the pure Evaluator.
        $row_values = array(
            'enabled' => isset( $row['enabled'] ) && '1' === (string) $row['enabled'],
            'target'  => isset( $row['target'] ) ? (string) $row['target'] : '',
        );

        $row_context = array(
            'page_id'        => $page->get_id(),
            'component_path' => array( 'rules', $uuid ),
            'repeater'       => array(
                'path' => array( 'rules' ),
                'uuid' => $uuid,
            ),
            'inherited_state' => array(
                'visible'  => true,
                'disabled' => ! $rules_part_enabled,
                'readonly' => false,
            ),
        );

        // Evaluate each field separately so each field's three Condition channels
        // and inherited Page Part state are reflected in its own final state.
        foreach ( array( 'enabled', 'target' ) as $field_id ) {
            $field_context = $row_context;
            $field_context['component_id'] = $field_id;
            $field_context['component_path'][] = $field_id;

            $state = PhpEvaluator::get_component_state(
                $definitions_by_id[ $field_id ],
                $row_values,
                $field_context
            );

            if ( is_wp_error( $state ) ) {
                return $state;
            }

            $states[ $uuid ][ $field_id ] = $state;
        }
    }

    return $states;
}
```

This helper returns state maps only. The Client's save callback remains responsible for loading previous rows, preserving values for protected rows/fields, sanitizing values, validating business rules, deciding how to handle removed rows, maintaining the submitted order, and persisting them. UUIDv4 values are opaque row keys: preserve each exact submitted string and do not regenerate, reformat, sanitize, or validate its UUID format in PHP. Any separate authorization/ownership policy for records is a Client business rule, not UUID normalization. The PHP Evaluator does not perform any of these operations.

### 24.4.5. Custom Page with no framework Components

A Custom Page may contain only arbitrary HTML fields and no framework Components at all. In that case, it still participates in the shared Panel navigation and may use the shared Panel Save action, but the Programmer owns every aspect of the form controls and reads their values directly from `$_POST`. No Component Engine processing or PHP Condition evaluation is required.

## 24.5. Additional Required Usage Examples

The documentation deliverable must also include shorter focused examples for the following capabilities. These examples may be separate from the two complete Panel examples above, but they must use the same canonical API and must be executable after replacing only Client-specific names/values.

### 24.5.1. Render a Component outside a Panel

```php
<?php

use Sheyda\Panel\Core\Application;

$application = Application::instance();
$application->init();

$component_html = $application->component_engine()->render(
    'input',
    array(
        'id'         => 'profile_nickname',
        'name'       => 'profile[nickname]',
        'label'      => __( 'Nickname', 'my-plugin' ),
        'input_type' => 'text',
        'value'      => $profile_nickname,
        'default'    => '',
    ),
    array(
        'context' => 'frontend_form',
    )
);

echo $component_html;
```

The Application-level Component Engine accessor used in this example must resolve base Components from the global Registry. It must not require a Panel or access Panel Options. The caller is responsible for supplying the value and persisting it. Apply the frontend asset restriction in Section 18: only Icon Picker may enqueue its icon-library assets on the public frontend; all other built-in Component libraries remain admin/Panel-only.

### 24.5.2. Import/Export, URL conversion, and CSS output

For the Automatic theme example, the framework's built-in tools are exposed by the Automatic template. The Programmer must be able to configure the behavior through Panel arguments/hooks, but must not implement another JSON format or another settings writer.

The expected workflow is:

1. The User clicks Export. The framework creates a JSON file containing the metadata defined in Section 16 and the selected settings scope. The filename includes the Panel and language, for example `my-theme-settings-fa_IR.json`.
2. The User selects a JSON file for Import. The framework validates the metadata, Panel identity, language, schema version, and Component definitions.
3. The framework runs applicable migrations in memory, displays the Preview, and offers a backup before applying the change.
4. If the User enables URL conversion, the User supplies the old URL and new URL. The framework previews only eligible URL changes, including nested Repeater values. No conversion runs by default.
5. After explicit confirmation, the framework updates the current site's Option for the selected language and recompiles the corresponding minified CSS file if needed.
6. If any validation, conversion, migration, or persistence step fails, the current Option remains unchanged.

The CSS Compiler reads resolved Automatic Page values for Components with `selector` and `css` definitions. It calls each owning Component's `get_css_rules()` first, then optionally applies the per-instance `css_callback` as a post-processor receiving those base rules and returning the complete final rule list. It aggregates selectors/declarations, minifies the complete output, and writes it through the Panel/language/site-specific Asset Storage. Custom Page values are never read automatically. The Programmer can change `selector`, property mappings, units, formatters, responsive breakpoints, and `css_callback` separately for each Component instance.

### 24.5.3. Required Repeater condition behavior

The social links and rules Repeaters above are examples of the required behavior. For framework-rendered Components in either Page type, the JavaScript Condition Engine resolves a child Condition such as `@sibling.enabled` in the current runtime row automatically. For Automatic Page saving, PHP resolves it automatically through the Component Engine. A Custom Page Programmer who wants server-side enforcement may call `PhpEvaluator` and supply the current row context. The Programmer must not supply a numeric index or UUID. The same definition must work for the first row, the hundredth row, a newly added row, a moved row, and a nested Repeater row.

### 24.5.4. Required Reset behavior

For Automatic Mode, Reset is provided by the framework and must restore each Component's `default` behavior. In particular:

- A Switch returns to its declared Boolean default.
- An Input returns to its declared default.
- A Select returns to its declared default value.
- A Repeater with two default rows is rebuilt with exactly those two rows.
- A Repeater with an empty/no default becomes empty, even if its normal `min` setting would ordinarily prevent the User from removing the last row.
- A Component with no explicit default uses its documented empty value or `null` as specified by the Component contract.

Custom Pages do not invoke Automatic Mode Reset or modify the Panel's `options_name`; the Client implements its own Reset action, explicitly supplies the intended Component values, and saves through its own persistence code. JavaScript Conditions remain active for framework-rendered Components, while optional PHP Condition checks are initiated by the Programmer.


## 25. Implementation Notes for AI / Developer

When implementing this specification:

1. Inspect the existing project files before creating new classes or utilities. Reuse existing HTML/CSS/JS component drafts and existing Whitebox/Utils functionality where appropriate. (toolbox.html will show end of the file and it's float on the page)
2. Preserve the current visual design unless a functional or accessibility issue requires a change.
3. Implement the architecture and shared Component Engine before implementing every Component type.
4. Use PHP 7.4-compatible syntax throughout the codebase and test against PHP 7.4 through PHP 8.5.
5. Do not introduce a Service Container, Dependency Injection Container, or generic `StorageInterface`.
6. Do not make Components depend directly on Panel storage. Components must remain reusable outside Panel.
7. Do not duplicate Component implementations for Automatic and Custom modes.
8. Do not load third-party Component dependencies from external URLs or CDNs. Bundle permitted dependencies locally and retain their license notices.
9. Do not let JavaScript-only conditions determine whether a submitted value is accepted. Re-evaluate protected states in PHP.
10. Do not let a Repeater Programmer specify runtime indexes. Generate UUIDv4 row identities and resolve paths automatically.
11. Do not silently change the language, Panel identity, or schema version during Import.
12. Do not write generated CSS outside the current site's approved Asset Storage path.
13. Do not silently resolve duplicate Panel names by replacing an existing registration.
14. Keep the code, APIs, and documentation consistent with this specification. If a requirement cannot be implemented as written because of a WordPress/PHP limitation, document the exact limitation and provide the smallest compatible alternative instead of silently changing the requirement.
