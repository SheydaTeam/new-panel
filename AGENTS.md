# Sheyda Panel

## Fresh checkout

Run from the plugin root (CI uses Composer 2 and Node 22):

```sh
composer --working-dir=Libs install --no-dev
npm --prefix assets/libs ci --ignore-scripts
npm --prefix assets/libs run build
```

- Keep Composer scripts enabled: `Libs/WpormCompatibility.php` patches WPORM on autoload dump. Fix bundled libraries in that hook or `assets/libs/build.mjs`, never in generated files.
- The npm build only prepares third-party libraries. For `assets/scss/` changes, regenerate the tracked `assets/css/*.min.css` and maps separately using the Live Sass settings in `.vscode/settings.json`.

## Runtime contracts

- `Init.php` boots the first copy with a readable Composer loader and includes `Examples/MixedPanel.php` at runtime. Register Panels on WordPress `init` for both admin and AJAX, after translations load at priority 1.
- `Core/Application.php` builds the sealed registry from `Components/Catalog.php`. Scope extensions to the Panel or Form. Keep dependencies explicit and use concrete `OptionStorage`; avoid a service container or generic storage interface.
- Keep one outer form and one authenticated Save via `AJAXFactory` → `Panel/Ajax/PanelActions.php` → `Panel/Submission/PanelSubmissionProcessor.php`. Section/Page Conditions affect navigation only. Keep inactive Pages’ controls enabled.
- Return per-Page results. Successful Automatic Pages share one site-local, language-specific Option write. Custom callbacks receive `($panel, $page, $context)` and own reading, unslashing, validating and saving their fields. Standalone Forms leave transport and persistence to the host.
- Preserve case-sensitive IDs (including `'0'`), distinguish missing keys from falsey values, and keep Repeater UUIDv4 keys stable across reordering.

## Focused checks

- Conditions: `Sheyda\Panel\Condition` maps to `Panel/Condition/`. Keep `assets/js/backend/conditions.js` in sync. `node tests/components/parity.js` and PHP acceptance share `tests/components/{conditions,states}.json`.
- JS lint has its own install: `npm --prefix tests/release ci --ignore-scripts` then `npm --prefix tests/release run lint`.
- `python3 tests/core/run.py --php php` runs WordPress acceptance including Multisite. It copies core from `../../..` (override with `--wordpress /path/to/core`) and starts private MariaDB. Requires PHP `mysqli` and MariaDB server/client tools.
- Add `--browser google-chrome` for browser and HTTP checks. These use a packaged copy, so check the allowlist in `tools/package.py` for new files. For install/upgrade coverage, run `python3 tools/package.py` first and add `--package dist/sheyda-panel.zip`.
- Identity only (external PHPUnit 9.6): `phpunit --do-not-cache-result --bootstrap Libs/vendor/autoload.php tests/release/IdentityTest.php`.
- Target PHP 7.4–8.5. See `.github/workflows/core.yml` for PHPStan (`WORDPRESS_ROOT` required) and WordPress Coding Standards exclusions.
- After schema, public signature/PHPDoc, guide, `TDD.md` or example changes, run `python3 docs/build/generate.py` with `Markdown==3.5.2`. Commit changed outputs: `docs/index.html`, `docs/field-guides.js`, `tools/component-catalog.js`. Add `--check` to verify without writing.

For contract work, start with `IMPLEMENTATION_STATUS.md` and `REQUIREMENTS_TRACEABILITY.md`. Follow `.github/copilot-instructions.md`: reconcile conflicting specs in `DECISIONS.md` before changing behavior and record verification commands and outcomes in `TEST_MATRIX.md`.
