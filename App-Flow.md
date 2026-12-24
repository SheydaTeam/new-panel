# App-Flow — Sheyda Panel & Framework

> **Document set:** Sheyda Panel & Framework documentation
>
> This file is one of four coordinated documents:
> - `TRD.md` — product scope, functional requirements, compatibility, and quality requirements.
> - `App-Flow.md` — user-visible workflows, navigation, rendering, and submission sequences.
> - `Implementation-Plan.md` — implementation phases, order, and delivery breakdown.
> - `TDD.md` — architecture, technical contracts, data structures, algorithms, and implementation examples.
>
> **Consistency rule:** These documents describe one system. Do not interpret a difference in detail as permission to change a requirement. If an inconsistency is found between documents, stop and reconcile the documents before implementation. The TRD defines required outcomes, App-Flow defines the expected sequence and visible behavior, TDD defines the technical contract, and Implementation-Plan defines the delivery order.

## 1. Purpose

This document describes runtime and user-visible flows. It explains what happens from Panel initialization through navigation, rendering, interaction, saving, resetting, searching, importing/exporting, and migration. Exact PHP method signatures, data shapes, and implementation contracts are canonical in `TDD.md`.

## 2. Overall Panel Entry Flow

1. WordPress loads the Client plugin/theme and the framework entry point `Init.php`.
2. Framework initialization is idempotent and registers the global base Component Registry, Panel Manager, hooks, and WordPress integrations.
3. The Client creates and registers its Panel. Duplicate Panel names are detected; a conflict is surfaced through a WordPress admin notice instead of silently replacing a registration.
4. When the authorized administrator opens the Panel menu, the Panel Manager resolves the Panel and checks its configured capability.
5. The Renderer resolves the registered Sections and Pages and prepares the shared Panel document.

```mermaid
flowchart TD
    A[WordPress loads Client] --> B[Init.php initializes Framework]
    B --> C[Client registers Panel]
    C --> D{Duplicate Panel name?}
    D -- Yes --> E[Admin notice; conflicting registration invalid]
    D -- No --> F[Register menu and Panel]
    F --> G[User opens Panel]
    G --> H{Capability allowed?}
    H -- No --> I[Do not expose Panel]
    H -- Yes --> J[Render complete Panel document]
```

## 3. Panel Rendering and Navigation Flow

### 3.1. Render all Pages once

When the Panel screen is opened:

1. Resolve Panel → Sections → Pages in registration order.
2. Load settings only for Automatic Pages from the language-specific Panel Option.
3. Resolve Automatic Component values/defaults and prepare their render arguments.
4. Invoke each Custom Page `render_callback`; the Programmer loads its own data and supplies explicit Component `value` arguments.
5. Render every Automatic and Custom Page into a stable Page container in the same HTML document.
6. Render the shared Section/Page sidebar once.
7. Wrap all Page containers in one framework-generated outer Panel Form with one Nonce, one Panel submission action, and one Save control.
8. Collect assets for every rendered Component. Heavy Components remain uninitialized until their Page/Component becomes visible or is otherwise activated.
9. Initialize the JavaScript navigation and Condition systems.

The framework must not call a Custom Page `get_values_callback`; that API does not exist. Custom Page data loading is part of the Programmer's render callback.

### 3.2. Sidebar navigation

- The sidebar hierarchy is Section > Page.
- A Section groups its Pages and can expand/collapse as navigation UI.
- A Page is the selectable destination.
- Page Part is a content grouping inside a Page, not a sidebar destination.
- Selecting a Page activates its existing DOM container through JavaScript; it does not reload the browser document or change a Page query parameter.
- Inactive Page containers remain in the DOM. Hiding an inactive Page must not remove its enabled controls from the shared form submission.
- If a selected/default Page becomes visually hidden by its own Page Condition or parent Section Condition, activate the configured/default visible Page, otherwise the first visible Page in registration order. If none is visible, show the documented empty state.
- This navigation fallback is visual only. It does not change submission or persistence eligibility.

```mermaid
flowchart TD
    A[User selects Page in sidebar] --> B{Section and Page visually allowed?}
    B -- Yes --> C[Activate Page container]
    B -- No --> D[Choose default visible Page]
    D --> E{Visible Page found?}
    E -- Yes --> C
    E -- No --> F[Show empty state]
    C --> G[Keep all other Page containers in DOM]
```

## 4. Page Content Flow

### 4.1. Automatic Page

1. Framework loads the current language's saved Page values from the Panel Option.
2. For each Component, it resolves saved value first; otherwise explicit initial value; otherwise `default`; otherwise the documented empty/null value.
3. Framework renders Page Parts (including the standard Part header and Toggle) and Page-root Components.
4. All controls use the shared Panel Form and Page-ID-scoped request namespace.
5. JavaScript Conditions update Visibility, Disabled, and Read-only state as values change.
6. The Framework owns server-side processing and persistence when the shared Save action runs.

### 4.2. Custom Page

1. The Programmer's `render_callback` runs while the complete Panel document is rendered, whether or not the Page is currently active.
2. The Programmer reads values from any source it controls.
3. The Programmer returns the complete Custom Page inner HTML. It may include arbitrary HTML, framework-rendered Components, and Page Parts inserted at any desired location.
4. When rendering framework Components, the Programmer supplies current `value` arguments. The Framework does not load or infer Custom Page values.
5. The Framework initializes JavaScript Conditions for framework-rendered Components in the Custom Page.
6. The Programmer owns all Custom Page request parsing, security, Sanitization, Validation, business rules, preservation, Reset, Import/Export, and persistence.

Custom Page callbacks return inner HTML as a string and must not create nested forms, their own Save buttons, Nonces, or independent submission handlers.

## 5. Page Part Flow

1. A Page Part is registered as a content group within a Page.
2. Its renderer outputs the standard header: icon, title, subtitle, and Toggle.
3. The Toggle controls the availability/state of all Components belonging to that Part; it does not remove those Components from the DOM.
4. On Automatic Pages, the current Toggle value is resolved and persisted by the Framework under the reserved Page Part state key inside the Page's Option data.
5. On Custom Pages, the Programmer supplies the Toggle's current `value`, reads the posted Toggle value, and decides how to process/persist it. The Framework only renders the wrapper and initializes the client-side behavior.

A Component may also be registered directly on a Page or rendered at arbitrary locations in Custom HTML; Page Part membership is not mandatory.

## 6. Component Interaction and Conditions Flow

### 6.1. Shared client-side behavior

For framework-rendered Components in both Page types, the JavaScript Condition Engine evaluates the three independent state channels:

- Visibility Condition → show/hide the Component.
- Disabled Condition → enable/disable the Component.
- Read-only Condition → make the Component editable/read-only.

Conditions use the shared normalized definition, supported operators, nested AND/OR groups, stable Component paths, and automatic Repeater row/UUID context. The JavaScript engine responds to changes in controlling Components. A hidden/disabled/read-only state never removes the Component from the DOM.

### 6.2. Automatic Page server processing

When Automatic Page values are submitted, the Framework evaluates relevant PHP Conditions, applies the defined processing order, preserves previous values for Components protected by Visibility/Disabled/Read-only or applicable Page Part state, then sanitizes and validates allowed submitted values. Section/Page navigation Conditions are not save guards.

### 6.3. Optional PHP Evaluator in Custom Page

The PHP Condition Evaluator is a pure public utility. In a Custom Page, the Programmer may choose whether to call it, which Components to evaluate, and which values/context to supply. It can return Visibility, Disabled, and Read-only states and dependency-analysis results. It never reads `$_POST`, loads values, sanitizes, validates business data, preserves values, or persists data.

The Evaluator supports the same normalized condition syntax and operator semantics as JavaScript. Repeater row context is resolved automatically from the supplied UUID-keyed row data; the Programmer does not provide numeric runtime indexes.

```mermaid
flowchart TD
    A[Component values change] --> B[JavaScript Condition Engine]
    B --> C[Evaluate Visibility]
    B --> D[Evaluate Disabled]
    B --> E[Evaluate Read-only]
    C --> F[Update UI state]
    D --> F
    E --> F
    G[Custom Page save callback] --> H{Programmer calls PHP Evaluator?}
    H -- No --> I[Programmer applies own server rules]
    H -- Yes --> J[Evaluate supplied definitions and values]
    J --> I
```

## 7. Shared Panel Save Flow

There is one outer Panel Form and one Panel-wide submission request. The form contains the controls from all registered Pages, including visually inactive Pages. The submitted `pages` payload is keyed by stable Page ID. The Page type is resolved from the registered PHP definition, never trusted from the browser.

### 7.1. Request lifecycle

1. User clicks the shared Save control.
2. Browser sends one Panel-wide AJAX request containing the shared Nonce, Panel identity, Page-presence markers, and Page-scoped data.
3. Existing AJAX infrastructure authenticates Nonce and capability.
4. Panel Submission Processor validates the Panel-level structure and resolves Page IDs/types from registered definitions.
5. Automatic Pages are processed by Component Engine and their successful changes are merged into the single language-specific Panel Option. The Option is written at most once. Failed/unsubmitted Automatic Page data remains unchanged.
6. Custom Pages with `save_callback` are dispatched after request authentication. Each callback receives trusted Panel/Page context and reads raw `$_POST` itself. The Framework does not parse or process Custom Page Component values.
7. Each Page gets an independent result. A failure in one Page does not prevent other Pages from succeeding.
8. The response reports success/unchanged/skipped/failed states and identifies Page and Component/path/reason details where available.
9. The UI displays the result summary and field-level errors using the details supplied by the Framework or Client callback.

```mermaid
flowchart TD
    A[Shared Panel Form submit] --> B[Existing AJAX authentication]
    B --> C[Resolve registered Panel and Pages]
    C --> D[Panel Submission Processor]
    D --> E[Automatic Pages]
    D --> F[Custom Pages with save_callback]
    E --> G[Component conditions, preserve, sanitize, validate]
    G --> H[Merge successful Automatic Page data]
    H --> I[One Option update]
    F --> J[Callback reads raw POST and owns all processing/storage]
    I --> K[Per-Page result map]
    J --> K
    K --> L[Show success and detailed errors]
```

### 7.2. Automatic Page outcomes

- A Page that processes successfully contributes to the one Panel Option update.
- A Page with no submitted/accepted changes may return `unchanged`; this is not a failure.
- A Page with validation or processing errors is `failed`; its attempted values are not merged, and previous values are preserved.
- Successful Pages remain saved even if another Page fails (Partial Success).

### 7.3. Custom Page outcomes

- A Custom Page with no `save_callback` is `skipped`.
- A callback returning exactly `true` is successful.
- A callback returning `WP_Error` is failed. The Programmer should include page/component identifiers and a useful reason in error data when it can.
- Any other return value is not success and is reported as a callback contract failure.
- Framework does not inspect Custom Page values, run Component submission processing, or perform Custom Page persistence.

## 8. Reset Flow

### 8.1. Automatic Page

1. User selects Panel, Section, Page, Page Part, or Component Reset scope.
2. Framework verifies Nonce and capability.
3. Framework restores the declared defaults or typed empty values in the selected Automatic scope. Where a first-use value would otherwise reappear, it saves the reset value. Other scopes and languages retain their settings.
4. Repeater with non-empty defaults is rebuilt with exactly the default row count and fresh UUIDv4 row keys. Repeater without default rows becomes empty even when its normal `min` would otherwise prevent removal.
5. Framework updates the Option and regenerates relevant CSS/clears caches.

### 8.2. Custom Page

Framework does not run Automatic Reset for Custom Page data. The Client implements its own Reset behavior, reloads/supplies intended values, and persists them using its own code. JavaScript Conditions remain active for rendered framework Components.

## 9. Search Flow

1. User enters a query in the Panel Search field.
2. Search examines indexed metadata and eligible live values across all registered Pages in the current Panel.
3. Results identify the Section, Page, Page Part (if any), and Component.
4. Selecting a result activates the corresponding visible Page, expands required navigation/group containers, scrolls to and highlights the match.
5. Search never overrides a Section/Page/Page Part/Component Visibility Condition. A hidden result may be identified as hidden but cannot be force-shown.
6. Clearing the query restores the normal navigation state. Search must not mutate values or remove Components from the DOM.

## 10. Import and Export Flow

Built-in Import/Export handles Automatic Page data only. Client extensions may handle Custom Page data independently.

### 10.1. Export

1. User chooses entire Panel, Section, Page, Page Part, or Component scope.
2. Framework includes only eligible Automatic Page settings for that scope.
3. Framework writes JSON metadata (format/version, date, Panel/version/schema, Framework version, language, source site, WordPress/PHP versions) plus settings and optional Component-default snapshot.
4. The filename includes the Panel and locale.
5. Custom Page data is excluded unless a Client export extension explicitly contributes it.

### 10.2. Import

1. User selects a JSON file.
2. Framework validates file size, JSON format, Panel identity, locale, schema and compatibility metadata.
3. Framework applies available migrations/import adapters in memory.
4. Unsupported Pages/Components/values are skipped with path-specific diagnostics; invalid file/metadata/structure is fatal.
5. Optional URL conversion is previewed and requires explicit user enablement/confirmation.
6. Framework displays a preview of applied, changed, skipped, and warning entries.
7. Framework offers a backup that includes full JSON metadata and current Automatic settings.
8. After confirmation, the complete validated Automatic settings array is written. A first confirmed import into an uninitialized locale preserves the effective default-language values outside the selection. Fatal failure leaves the existing Option unchanged.
9. Relevant CSS and caches are refreshed.
10. A Client import extension may separately handle Custom Page payloads; the Framework does not infer Custom Page storage from rendering or save callbacks.

## 11. Migration Flow

1. Before Automatic settings are read for normal rendering or processed for save, compare stored schema version with Panel target schema version.
2. Ask the Panel Update subsystem for applicable migration files.
3. Run applicable migrations sequentially against an in-memory copy.
4. Validate each result.
5. Write once after all migrations succeed and update the stored schema version.
6. On missing migration or failure, preserve the original Option and display a diagnostic/admin notice.
7. If stored schema is newer than target, only execute an explicit reverse/transition migration supplied by the Update subsystem; never perform implicit destructive downgrade.
8. Custom Page data migration remains Client-owned.

## 12. User-Visible Error and Result Reporting

- Duplicate Panel names produce a WordPress admin notice identifying the conflict.
- Duplicate Component IDs within a Page produce a notice at the top of the Panel screen and must not silently overwrite a definition.
- Automatic Page Component validation errors appear beside/under the relevant Component and are represented in the per-Page result.
- Custom Page callback failures appear against the corresponding Page. Component/path details appear only when the Programmer returns them in `WP_Error` metadata.
- A mixed submission may show Partial Success: successful Pages are saved and failed Pages retain their previous data according to their ownership rules.
- Import preview and result screens distinguish applied, skipped, warnings, and fatal errors.

## 13. Source References

For exact definitions and implementation contracts, use:
- Panel, hierarchy, Page types and shared form: `TRD.md` and `TDD.md`.
- Component and Condition APIs: `TDD.md` Sections 10–11 and the API examples.
- Storage, Migration, CSS and Import/Export data structures: `TDD.md`.
- Development sequence: `Implementation-Plan.md`.
