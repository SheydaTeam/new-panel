# TRD — Technical Requirements Document

> **Document set:** Sheyda Panel & Framework documentation
>
> This file is one of four coordinated documents:
> - `TRD.md` — product scope, functional requirements, compatibility, and quality requirements.
> - `App-Flow.md` — user-visible workflows, navigation, rendering, and submission sequences.
> - `Implementation-Plan.md` — implementation phases, order, and delivery breakdown.
> - `TDD.md` — architecture, technical contracts, data structures, algorithms, and implementation examples.
>
> **Consistency rule:** These documents describe one system. Do not interpret a difference in detail as permission to change a requirement. If an inconsistency is found between documents, stop and reconcile the documents before implementation. The TRD defines required outcomes, App-Flow defines the expected sequence and visible behavior, TDD defines the technical contract, and Implementation-Plan defines the delivery order.

## 1. Project Brief

This project is a general-purpose, object-oriented framework for WordPress plugins and themes. It provides reusable components, rendering, conditions, assets, settings pages, forms, and related infrastructure.

The project was inspired by ideas and interaction patterns found in Redux, Codestar, and Elementor. **It is not intended to be limited to, or defined as, a replacement for Redux or Codestar.** Those projects are references only. The framework should have its own architecture, APIs, lifecycle, and extensibility model.

The UI of the components is already prepared in HTML, CSS, and JavaScript. The PHP implementation that manages, configures, renders, and processes these components must be developed. The component HTML drafts are inside `Drafts/Components`.

Before writing helper functions, inspect the existing Whitebox library and `Utils.php`. Reuse suitable existing helpers. If a new helper is needed, add it to `Utils.php` or create an appropriate utility file inside `Utils/`.

The project will be published on [WordPress.org](https://wordpress.org/) as a plugin.

### 1.1. Platform and compatibility requirements

- Minimum supported PHP version: **PHP 7.4**.
- Supported PHP versions: **PHP 7.4 through PHP 8.3**, inclusive.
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

## 3. Product and Functional Requirements

### 2.1. Panel and navigation hierarchy

The framework must provide a Panel for each Client integration. A Panel may contain multiple Sections; each Section contains Pages; every Page may contain Page Parts; Components may be placed inside Page Parts, directly on a Page, or at arbitrary locations in Custom Page HTML. The hierarchy is:

```text
Client
└── Panel
    └── Section
        └── Page (Automatic or Custom)
            └── Page Part (optional)
                └── Components (optional)
```

There is no Subsection level. Section and Page Part IDs are organizational/UI identifiers and do not add levels to Automatic settings storage. Page ID is the first storage path segment for Automatic Page values.

A Panel may mix Automatic and Custom Pages. All Pages are rendered into the same admin document and wrapped by one shared Panel Form. The sidebar switches the active Page using JavaScript without a full browser reload. Inactive Page containers remain in the DOM and their enabled controls remain part of the shared submission.

Sections group Page navigation. Page Parts group content within a Page and are not sidebar destinations. Every registered Page Part has a header containing its icon, title, subtitle, and a Toggle that enables/disables its child Components. Components are not required to belong to a Page Part.

### 2.2. Automatic Page requirements

For an Automatic Page, the Framework:

- Builds the Page layout from registered Page Parts and Page-root Components.
- Resolves values from the Panel's language-specific WordPress Option.
- Applies explicit initial values and defaults using the resolution order in `TDD.md`.
- Renders all registered Components into the shared Panel Form.
- Processes the Page's submitted Component values through the Component Engine.
- Performs server-side Condition evaluation, protected-value preservation, Sanitization, and Validation.
- Persists successful Automatic Page results into the Panel's single language-specific Option array.
- Provides Reset and built-in JSON Import/Export for Automatic Page settings.
- Regenerates the relevant minified Dynamic CSS output when applicable settings change.

A Section or Page being visually hidden by a navigation Condition does not change its submission or persistence eligibility.

### 2.3. Custom Page requirements

A Custom Page is fully owned by the Programmer for layout and data behavior. The Programmer supplies the complete inner HTML, loads and supplies current Component values, decides which Components/HTML controls to render, reads submitted values, applies business rules, performs server-side Sanitization and Validation, preserves any values that must not change, and persists data to any chosen destination.

The Framework provides shared Component rendering, local Panel assets, Page Part rendering, sidebar/navigation, the outer Panel Form, automatic JavaScript Conditions for framework-rendered Components, and the shared Panel submission dispatcher. It does not read, resolve, parse, sanitize, validate, preserve, or persist Custom Page values.

A Custom Page may declare a `save_callback`. The shared Panel submission dispatcher invokes it after request authentication. The callback reads raw request data (normally `$_POST`) and owns all Custom Page processing and persistence. Plain HTML controls are fully Programmer-owned and are not automatically interpreted as framework Components.

The PHP Condition Evaluator is an optional utility the Programmer may call manually. It can calculate Visibility, Disabled, and Read-only states; it does not automatically process Custom Page submissions.

### 2.4. Shared Panel Form and save outcomes

The Panel must contain exactly one framework-generated outer form, one Nonce, one Panel-wide Save action, and one shared submission request. No Page callback may create a nested form or independent Save action.

The Panel Submission Processor coordinates the request but preserves separate data ownership:

- Automatic Page payloads are processed and persisted by the Framework.
- Custom Page values are not processed by the Framework; registered Custom Page `save_callback` functions are dispatched and read raw request data themselves.
- Results are reported per Page. A failure in one Page must not prevent successful Pages from being saved (Partial Success).
- Error reporting should identify the exact Page and, when supplied by the Component pipeline or Custom callback, the Component ID/path and reason.
- A Custom Page without a `save_callback` is reported as `skipped`.

### 2.5. Component requirements

The framework must provide a reusable Component Engine and a base set of Components, including:

- Button, Switch, Input, Select, Multi Text, Color Picker.
- Checkbox, Radio, Textarea, Button Set.
- DateTime Picker and Date Range.
- Notice, Slider, Spinner, Image, Image Select, File Selector.
- Repeater, Tab, Ace Editor, Icon Picker, Divider, Text Editor.

Components must support common attributes, typed values, defaults, `i18n`, Conditions, sanitization/validation contracts for Automatic Pages, local assets, and component-specific attributes. Structural Components such as Repeater and Tab may contain nested Components. Components must also be renderable outside a Panel for future standalone forms and other integrations.

Detailed Component categories, canonical type names, value types, attributes, and Interface contracts are defined in `TDD.md`.

### 2.6. Condition requirements

The framework must support three independent Condition channels:

- Visibility Condition.
- Disabled Condition.
- Read-only Condition.

Conditions must support all documented operators, AND/OR relations, nested groups, Repeater sibling/ancestor paths, Page-scoped paths, and circular-dependency detection. The same normalized Condition definitions must be understood by JavaScript and PHP evaluators.

JavaScript Conditions automatically run for framework-rendered Components in both Automatic and Custom Pages. Automatic Page server-side processing also evaluates relevant Conditions and preserves prior values for protected Components. In Custom Pages, the Programmer may optionally invoke the public PHP Condition Evaluator; all server-side enforcement remains the Programmer's responsibility.

Section and Page Conditions control navigation/container visibility only. They do not change submission, Component availability, or persistence eligibility.

### 2.7. Storage, Reset, versioning, and migration

Only Automatic Pages use Framework-managed storage. All Automatic Page values for the current language are stored as one PHP array in the configured Panel Option. The array is grouped by Page ID and Component path; Section and Page Part IDs do not create data path levels. Nested Components have nested paths. Repeater rows use persistent UUIDv4 keys and retain row order.

Each site in WordPress Multisite has isolated settings. Language-specific Options are independent; when a language Option has not yet been initialized, the default-language settings provide the fallback according to the initialization rules in `TDD.md`.

Reset is Framework-managed for Automatic Pages. Reset restores declared defaults; a Repeater is rebuilt to exactly its non-empty default rows with fresh UUIDv4 keys, or cleared when it has no default rows. Custom Page Reset is entirely Client-owned. Scoped Automatic Reset preserves settings outside the target. The reset result must survive a reload when a Component also has an explicit first-use value.

Panel software version and settings schema version are separate. Automatic settings migrations are selected through the Panel Update system and run using the Migration Manager's rules. Custom Page data migrations are Client-owned.

### 2.8. RTL, LTR, multilingual, and Multisite requirements

- Direction is detected from WordPress settings; the Panel cannot override direction independently.
- Component CSS must use CSS Logical Properties where applicable.
- Icon and tooltip placement must use `-start` and `-end` positioning so it follows the current direction.
- WPML and Polylang must be supported.
- Settings are independent per language. If a language-specific Option has not been initialized, the default-language Option is used as the initial fallback; after initialization, each language is independent.
- Component IDs and Names remain stable across languages.
- Component labels, descriptions, subtitles, tooltips, and other translatable attributes support the `i18n` array override.
- Export filenames and JSON metadata identify the exported locale.
- In Multisite, each site's Panel settings and generated CSS are isolated; no site reads or writes another site's settings.

The multilingual behavior is specified in [TDD §12](TDD.md#12-rtl-ltr-wpml-polylang-and-multisite). The [Client API](docs/additional-features.md) describes settings initialization, generated assets and transfers.

### 2.9. Assets and Dynamic CSS requirements

All third-party component dependencies must be bundled locally. The Framework must not load component libraries from external URLs or CDNs. Assets are collected for Components invoked on the current Panel screen, deduplicated, and version conflicts are resolved centrally. Heavy Components use lazy initialization.

Only Icon Picker may enqueue its icon-library assets on the public frontend, and only when its frontend-enqueue option is enabled. Other built-in Component libraries are Panel/admin-only.

Components with CSS mappings must support per-instance selector/property/unit/format/responsive configuration and a Component-specific CSS rendering method. The CSS Compiler combines declarations for the same selector, handles empty/default values, supports array values through the owning Component's CSS renderer, minifies the final output, and writes it through site/language/Panel-specific Asset Storage. No initial CSS file is generated on a fresh installation until there is relevant settings output to compile.

### 2.10. Search requirements

The Panel Search field must search across all Pages in the current Panel and include Component labels, descriptions, subtitles, tooltips, and eligible values. It must include Section, Page, Page Part, Tab, and other registered searchable metadata as specified in `TDD.md`.

Search may activate an otherwise visible inactive Page and navigate to the matching Component. Search must not override Section, Page, Page Part, or Component Visibility Conditions and must not remove Components from the DOM.

### 2.11. Import and Export requirements

Built-in Import/Export uses JSON with a metadata header containing format identity/version, export date, Panel name/version/schema version, Framework version, language, source site URL, WordPress version, and PHP version.

Built-in Import/Export handles Automatic Page data only. Custom Page data is excluded unless the Client explicitly registers its own Import/Export extension and owns its data loading, serialization, validation, and persistence.

Import must support preview, selective application, component/default snapshots, safe URL conversion (off by default), compatible partial import when the destination Framework is older, skipping unsupported Components with a path-specific report, migration/adapters, backup including metadata, and rollback/no partial writes on fatal failure.

### 2.12. AJAX and Panel operations

The existing AJAX system and `AJAXFactory` must be reused without redesign. The shared Save action registers one Panel-wide request and invokes the Panel Submission Processor once with the complete Page-ID-keyed payload. Reset, Import, and Export remain scoped to their respective features and do not create Page-specific forms.

### 2.13. Templates and navigation

Templates reside in `Templates/`. Automatic Page templates render Page Parts and Page-root Components. Custom Pages use Programmer-authored HTML and shared `render_component()`/`render_page_part()` helpers. The sidebar shows Section > Page. Page Parts are content groups, not sidebar destinations. Client template overrides are supported through documented extension points.

### 2.14. Future scope

The architecture should permit a future standalone Form Engine, frontend forms, Meta Boxes, user/profile fields, post/taxonomy metadata, widget/block settings, Dynamic Tags, and other Component consumers. These are future extensions, not prerequisites for the initial Panel implementation.

## 4. WordPress Admin Menu and Page Navigation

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

## 5. Security, Accessibility, and Quality Requirements

### 5.1. Security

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

### 5.2. Accessibility

- Support keyboard interaction for sidebar navigation, Tabs, Select-like controls, Repeater controls, and dialogs.
- Use appropriate ARIA attributes and labels.
- Ensure field errors are associated with their inputs.
- Ensure tooltips and icons do not replace accessible text labels.
- Provide a keyboard-accessible alternative to drag-and-drop Repeater sorting where possible.
- Maintain visible focus states.

### 5.3. Performance

- Do not initialize unrelated Panels or Components on unrelated admin screens.
- Enqueue only local assets required by Components on the current page.
- De-duplicate shared assets and resolve version conflicts centrally.
- Lazy-initialize heavy Components.
- Avoid repeated Option reads during a single render; keep a request-local copy of the resolved settings array where appropriate.
- Do not compile CSS on every page request when no relevant settings changed.
- Avoid repeated migration checks after the current request has established that the schema is up to date.
- Avoid unnecessary database writes when values have not changed.

### 5.4. Testing and compatibility

- Test the minimum supported PHP version, PHP 7.4, and every supported PHP minor version through PHP 8.3.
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

## 6. Product Scope Boundaries

The framework is not a Redux/Codestar replacement defined by those products; they are inspiration only. The initial implementation must focus on the Core, Component Engine, Panel Engine, Automatic/Custom mixed Pages, shared form submission, Conditions, storage, assets, CSS, migration, search, and import/export described here and in `TDD.md`.

Do not implement a Service Container or a generic `StorageInterface`. Do not make Custom Page data part of Framework-managed storage or Component submission processing.
