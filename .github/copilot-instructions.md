# Sheyda Panel repository instructions

## Specification authority

- `.github/instructions/TRD.instructions.md`
- `.github/instructions/App-Flow.instructions.md`
- `.github/instructions/TDD.instructions.md`
- `.github/instructions/Implementation-Plan.instructions.md`
- `IMPLEMENTATION_STATUS.md`
- `REQUIREMENTS_TRACEABILITY.md`
- `DECISIONS.md`
- `TEST_MATRIX.md`

## Project authority

For framework work, treat these files as coordinated specifications:

- `TRD.md`: product scope and requirements.
- `App-Flow.md`: runtime and user-visible behavior.
- `TDD.md`: canonical architecture and API contracts.
- `Implementation-Plan.md`: mandatory implementation order.

Do not introduce a second architecture or silently change a contract in code. When a requirement conflicts with an existing limitation, document the limitation and implement the smallest compatible alternative; update the affected specification examples together.

The implementation must preserve PHP 7.4 compatibility and support PHP 7.4 through 8.3. All framework namespaces begin with `Sheyda\Panel`.

## Build and validation commands

There is currently no PHPUnit suite, lint configuration, CI workflow, WordPress test environment, or package build script.

```bash
# Composer dependencies for the plugin scaffold
cd Libs
composer install
composer dump-autoload

# PHP syntax check for one file
php -l path/to/file.php

# PHP syntax check for project PHP files
find . -path './Libs/vendor' -prune -o -name '*.php' -print0 | xargs -0 -n1 php -l

# Asset dependency setup for the existing Select2/CSS assets
cd assets/libs
npm install

# Existing JavaScript and CSS are currently source/assets, not npm-built;
# Live Sass can use the VS Code liveSassCompile settings in .vscode/settings.json.
```

No repository command currently runs automated tests or linting. No test file is currently established. If implementation adds test tooling, add the exact full-suite and single-test commands here.

## High-level architecture

This is a WordPress plugin scaffold for a future general-purpose Panel and Component framework.

The existing bootstrap is:

1. `Init.php` defines plugin constants, loads translations, Composer dependencies, and `Includes.php`.
2. `Init.php` registers `init`, admin asset, and frontend asset hooks.
3. `Includes.php` loads `Utils.php`, local utilities, and `AJAX.php`.
4. `PublicScripts.php` enqueues the framework JavaScript/CSS and local libraries.
5. `AJAX.php` contains the existing nonce/request response base and `AJAXFactory`.
6. `Examples/AjaxRequestExample.php` demonstrates action registration and request handlers.

The target architecture is substantially broader than the current PHP classes:

- `Core/Application.php`: idempotent framework bootstrap and explicit global registration.
- `Panel/PanelManager.php`: unique Panel registration and lookup.
- `Panel/Section/`, `Panel/Page/`, and `Panel/PagePart/`: the navigation/content hierarchy.
- `Components/`: the shared Component contract and built-in implementations.
- `Panel/Component/` or `ComponentManager.php`: registry scope and shared Component Engine.
- `Panel/Storage/`: concrete WordPress Option storage for Automatic Pages only.
- `Panel/Submission/PanelSubmissionProcessor.php`: one shared submission coordinator.
- `Panel/Condition/`: JavaScript and PHP condition evaluation and path resolution.
- `Panel/Assets/`: local asset collection, de-duplication, and version resolution.
- `Panel/ImportExport/`, `Migration/`, and `Update/`: separate settings lifecycle subsystems.
- `Templates/` and `Drafts/`: existing UI structure and future framework templates.

A Panel is not single-mode. It may mix:

- `automatic` Pages, whose framework-managed values are stored in the configured language-specific WordPress Option.
- `custom` Pages, whose rendering and persistence are entirely Client/Programmer-owned.

Automatic and Custom Pages share Component rendering, assets, navigation, conditions, Page Parts, and the one outer Panel form. Custom Page callbacks must not be used to infer framework-managed values.

## Key repository conventions

- Use `Sheyda\Panel` for all new framework namespaces. The legacy `Sheyda\Panel` namespace exists only in the current scaffold and should not be copied into the target framework.
- The required hierarchy is `Client > Panel > Section > Page > Page Part > Components`. Do not add Subsections or store Section/Page Part IDs in Automatic settings paths.
- Page IDs and Component IDs are stable identity and storage tokens. Validate them against `^[A-Za-z0-9_-]+$`; dots and punctuation are reserved path syntax.
- Component identity is unique across the complete Page, including nested definitions. A Page Part Toggle uses the reserved `_page_parts` key and is not a Component ID.
- One Page is either `automatic` or `custom`; it is not inferred from the Panel. A Custom Page must return inner HTML from `render_callback` and may declare `save_callback`; there is no `get_values_callback`.
- A Custom Page callback owns raw request extraction, sanitization, validation, conditions, business rules, preservation, and persistence. The framework dispatches it only after shared request authentication.
- Automatic Page values use a single language-specific Option array: Page ID first, Component ID or nested path next, and persistent UUIDv4 keys for Repeater rows.
- Resolve Automatic values with saved-value existence checks (`array_key_exists()`), explicit `value`, then `default`, then the Component's empty value or `null`. Do not use `empty()` to distinguish valid falsey saved values.
- Use one shared Component Engine and one shared submission processor. Do not duplicate Component implementations for Automatic and Custom modes.
- Implement Component-specific behavior in Component classes: schema, value type, defaults, rendering, sanitization, validation, assets, and CSS rules. Components must not read or write the Panel Option.
- Visibility, Disabled, and Read-only conditions are independent channels. Server-side behavior must re-evaluate protected state for Automatic Pages; JavaScript hiding or disabling is never authorization.
- Repeater rows use UUIDv4 keys and preserve row order. Do not use runtime numeric indexes as persistent Repeater identity or storage paths.
- Section and Page conditions control navigation/container visibility only. They do not affect submission eligibility or Component state.
- Keep third-party JavaScript and CSS bundled locally. Do not add CDN or external asset dependencies.
- Reuse `Utils.php` and `MJ\Whitebox\Utils` before creating duplicate helpers. Preserve existing HTML/CSS component drafts and Whitebox behavior.
- Existing AJAX actions must use `AJAXFactory` and the shared nonce/capability infrastructure. Add no separate Panel Save form or nested form handler.
- Add no Service Container/DI Container and no generic `StorageInterface`.

## Existing assets and vendor code

- `Drafts/Components/` contains the prepared HTML component drafts; adapt them instead of rebuilding their UI.
- `assets/js/backend/panel.js` contains the draft sidebar and component behavior.
- `assets/scss/sheyda.scss` is the starting SCSS source; compiled CSS is in `assets/css/`.
- `Libs/vendor/` is committed third-party/vendor code. Do not edit it unless the task explicitly targets that dependency.
- The bundled Whitebox library is a static utility library with Persian/Iranian localization support and no framework hooks of its own.
- The bundled WPORM library is PHP 7.4+, Composer-managed, and has no formal test suite. Use its `Example/` scripts for live WordPress `$wpdb` validation where relevant.
- The project has no formal test suite today. Validate changes with focused PHP syntax checks and the smallest relevant WordPress runtime or existing example/reproduction path.
