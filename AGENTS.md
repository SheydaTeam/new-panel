# Sheyda Panel

Target WordPress 6.0+ and PHP 7.4–8.5. Use the `Sheyda\Panel` namespace and WordPress Coding Standards. Check `Utils.php`, `Utils/` and the installed Whitebox library before adding helpers.

For contract changes, start with `IMPLEMENTATION_STATUS.md` and `REQUIREMENTS_TRACEABILITY.md`. Follow `.github/copilot-instructions.md`: use `TRD.md` for scope, `App-Flow.md` for runtime sequences, `TDD.md` for contracts and `Implementation-Plan.md` for phase gates. Reconcile conflicting specs in `DECISIONS.md` before changing behavior. Record verification commands and outcomes in `TEST_MATRIX.md`.

## Fresh checkout

Run from the plugin root (CI uses Composer 2 and Node 22):

```sh
composer --working-dir=Libs validate --strict
composer --working-dir=Libs install --no-dev
npm --prefix assets/libs ci --ignore-scripts
npm --prefix assets/libs run build
```

- Keep Composer scripts enabled: `Libs/WpormCompatibility.php` patches WPORM on autoload dump. Make browser library fixes in `assets/libs/build.mjs` and preserve bundled licenses. Never hand-edit `Libs/vendor/` or generated libraries.
- The npm build only prepares third-party libraries. For `assets/scss/` changes, recompile affected entry points (`components.scss`, `panel-screen.scss`, `general/colors.scss`) using the Live Sass settings in `.vscode/settings.json`. Include the tracked `assets/css/*.min.css` and maps.

## Runtime contracts

- `Init.php` boots the first copy with a readable Composer loader and includes `Examples/MixedPanel.php` at runtime. Register the same Panels and build translated labels on WordPress `init` (priority 10) for admin and AJAX. Translations load at priority 1.
- `Core/Application.php` builds the sealed registry from `Components/Catalog.php`. Scope extensions to the Panel or Form. Keep dependencies explicit and use concrete `OptionStorage`; avoid a service container or generic storage interface.
- Keep one outer form and one authenticated Save via `AJAXFactory` → `Panel/Ajax/PanelActions.php` → `Panel/Submission/PanelSubmissionProcessor.php`. Preserve the capability check, Panel/language nonce, `__page_present` markers and final `sheyda_panel_complete` field. Resolve Page types from registration.
- Section/Page Conditions affect navigation only. Keep inactive Pages’ controls enabled. On Automatic Pages, preserve prior values or defaults for hidden, disabled and read-only Components.
- Return per-Page results. Successful Automatic Pages share at most one site-local, language-specific Option write. Keep language fallback reads and import previews write-free.
- A Custom Page’s optional `save_callback($panel, $page, $context)` reads its own `$_POST` fields, unslashes, sanitizes, validates and persists them, then returns `true` or `WP_Error`. Standalone Forms leave transport and persistence to the host.
- Preserve case-sensitive IDs (including `'0'`), distinguish missing keys from falsey values, and keep Repeater UUIDv4 keys stable across reordering. Page Parts group fields without adding a storage path segment.
- Declare local Component assets through `get_assets()` and `Panel/Assets/AssetManager.php`. Reuse `Drafts/` and existing templates, JS and CSS for UI work.

## Offline reference and packaging

- After changes to schemas, defaults, public signatures/PHPDoc, guides, `TDD.md`, examples or `docs/build/`, run `python3 docs/build/generate.py` (Python 3.9+, `Markdown==3.5.2`, Composer autoloader). Include changed outputs: `docs/index.html`, `docs/field-guides.js`, `tools/component-catalog.js`. Add `--check` to verify without writing.
- The reference builders and `tools/generator.html` share scripts under `tools/`. Check the allowlist in `tools/package.py` for new files, especially generator scripts. Keep the `Init.php` version header, `SHEYDA_PANEL_VERSION` and `readme.txt` stable tag in sync.

## Focused checks

- PHP: run `php -d error_reporting=-1 -d display_errors=stderr -d log_errors=0 -l path/to/file.php` on changed files with the target CLI. CI fails on any stderr diagnostics. See `.github/workflows/core.yml` for WordPress Coding Standards exclusions and PHPStan (`WORDPRESS_ROOT` required, `tests/components/phpstan.neon`).
- Conditions: `Sheyda\Panel\Condition` maps to `Panel/Condition/`. Keep `assets/js/backend/conditions.js` in sync. `node tests/components/parity.js` and PHP acceptance share `tests/components/{conditions,states}.json`.
- JS lint has its own install: `npm --prefix tests/release ci --ignore-scripts` then `npm --prefix tests/release run lint`.
- Identity only (external PHPUnit 9.6): `phpunit --do-not-cache-result --bootstrap Libs/vendor/autoload.php tests/release/IdentityTest.php`.

## WordPress acceptance

`python3 tests/core/run.py --php php` runs the single-site and Multisite suites against the checkout. It copies WordPress core from `../../..` (override with `--wordpress /path/to/core`) and starts a private MariaDB instance. Requires PHP `mysqli` and MariaDB server/client tools. For Core changes, run with `--php php7.4` and `--php php8.5` separately.

- `--browser google-chrome` adds browser and authenticated HTTP checks. The runner builds a temporary ZIP unless supplied one. It tests the packaged plugin and generator and opens `docs/index.html` from the checkout.
- `--package dist/sheyda-panel.zip` adds install, activation, deactivation and upgrade checks, then runs acceptance against the installed copy. Rebuild with `python3 tools/package.py` after source changes.
- `--polylang /path/to/polylang.zip` adds live provider checks using a local Polylang release.
