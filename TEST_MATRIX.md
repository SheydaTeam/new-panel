# Verification matrix

## Offline icon picker · 2027-01-02

- `npm --prefix assets/libs ci --ignore-scripts --no-audit --no-fund`, `npm --prefix assets/libs run build` and `python3 tools/package.py` passed. Chrome decoded all 3,151 previews: 749 Sheyda SVGs, 2,060 Font Awesome Free variants and 342 Dashicons. Python `zipfile` inspection verified the packaged SVGs against the catalog, unique values, matching CSS classes and bundled license notices.
- `python3 tests/core/run.py --php php8.5 --package dist/sheyda-panel.zip --browser google-chrome` passed on WordPress 7.2 and PHP 8.5.14, including Multisite. The reference and packaged generator checks covered library selection, search, pagination, keyboard navigation, cancellation, 320 px layout, menu icon conversion, nested Tab and Button Set icons, and PHP/JSON output. WordPress rendered the generated Panel and Meta Box icons and collected local stylesheets.
- `python3 docs/build/generate.py --check`, `npm --prefix tests/release run lint`, `node tests/components/parity.js`, `git diff --check` and `php8.5 -d error_reporting=-1 -d display_errors=stderr -d log_errors=0 -l tests/extensibility/generator.php` passed. The additional PHP 7.4 lint check could not run because `php7.4` was unavailable.

## Legacy backend script removal · 2027-01-02

- `python3 tests/core/run.py --php php8.5 --browser google-chrome` reproduced two failures in the new Component checks: the slider handle was missing from its track, and spinner clicks did not emit `change` events.
- `npm --prefix tests/release run lint`, `node tests/components/parity.js` and `php8.5 -d error_reporting=-1 -d display_errors=stderr -d log_errors=0 -l tests/components/browser.php` passed.
- `python3 tools/package.py` rebuilt the ZIP. Python `zipfile` inspection confirmed all six backend scripts matched the checkout and `panel.js` was absent. `python3 tests/core/run.py --php php8.5 --package dist/sheyda-panel.zip --browser google-chrome` passed on WordPress 7.2 and PHP 8.5.14, including 77 Component browser assertions, 46 Panel browser assertions, authenticated AJAX and Multisite. Chrome verified slider input synchronization and one spinner change event per value change, including repeated clicks at both limits.

## Legacy asset helper removal · 2026-11-30

- `python3 docs/build/generate.py --php php8.5 --check` and `python3 tools/package.py` passed. Inspected all 498 ZIP entries. The archive contains the migration guide, `Utils.php` and the shared Asset Manager. Its PHP files contain no reference to the removed helper.
- `python3 tests/core/run.py --php php8.5 --package dist/sheyda-panel.zip --browser google-chrome` passed on WordPress 7.1.5 and PHP 8.5.13. All 24 standalone types rendered without adding default frontend assets. Rendering two opted-in Icon Pickers added exactly one stylesheet. Chrome exercised the Panel Select2 keyboard controls and both generated client plugins. ZIP install, deactivation, upgrade, AJAX and Multisite checks passed.

## PHP 8.5 support · 2026-11-30

| Executed check | Result |
|---|---|
| `composer --working-dir=Libs validate --strict`, `install --no-dev --prefer-dist`, `dump-autoload --no-dev --no-plugins`, and `php8.5 /usr/local/bin/composer --working-dir=Libs check-platform-reqs --no-dev` | The manifest and platform checks passed. A clean, offline install of the four locked packages corrected WPORM. Repeating the dump left its source byte-identical. Packaging a checkout installed with `--no-scripts` produced the same corrected WPORM file inside the ZIP. |
| `<php> -d error_reporting=-1 -d display_errors=stderr -d log_errors=0 -l <file>` on all project and bundled dependency PHP files | 223 files passed on each of PHP 7.4.3, 8.0.30, 8.1.34, 8.2.36, 8.3.6, 8.4.28 and 8.5.13 with zero diagnostics. Before correction the upstream constructor emitted a deprecation even though lint exited successfully. CI now checks diagnostic output. |
| `python3 tests/core/run.py --php <cli> --wordpress <core>` | All 24 combinations of PHP 8.4.28 and 8.5.13 with the project's 12 WordPress releases (6.0.19 through 7.1.5) passed, including single site, Multisite and the two WPORM constructor checks. The minimum PHP 7.4.3 also passed on WordPress 7.1.5. WordPress 6.0.19 through 6.5.15 emitted core deprecations. No framework deprecations appeared in these runs. [Per-version results](tests/release/results/compatibility.tsv) |
| `python3 tools/package.py`, then `python3 tests/core/run.py --php php8.5 --package dist/sheyda-panel.zip --browser google-chrome --polylang <polylang-3.7.3.zip>` | WordPress 7.1.5 installed, activated, deactivated and upgraded the ZIP. All 24 Component types, 44 shared Condition fixtures, admin browser and AJAX checks, generated Panel and Meta Box plugin saves, standalone PHP/JSON, Polylang and two-site Multisite passed. Two builds from this checkout produced the same 499-file ZIP (SHA-256 `8af4af0414f73dacf8cf5b3a40155f1859908e7e4413892cecd244416935f4dd`). |
| `php8.5 <phpunit.phar> --do-not-cache-result --bootstrap Libs/vendor/autoload.php tests/release/IdentityTest.php`, `WORDPRESS_ROOT=<core> php8.5 <phpstan.phar> analyse -c tests/components/phpstan.neon --memory-limit=1G --no-progress --debug`, and `python3 docs/build/generate.py --php php8.5 --check` | PHPUnit passed two tests and 13 assertions. PHPStan 2.3.7 reported zero errors with the configured PHP 7.4 language target. The generated developer reference matched its sources. |

These are local runs. The GitHub Actions workflow now includes both new PHP minors.

## Textdomain timing · 2026-11-30

The packaged WordPress and Chrome suite passed on WordPress 6.7.12 / PHP 7.4.3 and WordPress 7.1.5 / PHP 8.3.6 with `python3 tests/core/run.py --php <cli> --wordpress <core> --package dist/sheyda-panel.zip --browser google-chrome`. The native suite also passed on WordPress 6.0.19 / PHP 7.4.3. A must-use test plugin watches both framework domains before normal plugins load, requests the public loader early, and supplies a real test language pack. The theme registered with its translated title. The generated Panel and Meta Box ZIPs installed, ran through their save checks, and the standalone snippet rendered without an early translation lookup. [Translation timing fixture](tests/core/translation-timing.php)

## Offline HTML generator

| Command | Observed outcome |
|---|---|
| `python3 tools/package.py` | Built the 498-file framework ZIP, including the offline generator and its local scripts, schema catalog and stylesheet. |
| `python3 tests/core/run.py --php php8.3 --package dist/sheyda-panel.zip --browser google-chrome` and the same run with the local PHP 7.4 executable | Both passed on WordPress 7.1.5 (PHP 8.3.6 and 7.4.3). Chrome edited the hierarchy, validated nested IDs, retained separate drafts while switching modes and downloaded the artifacts. WordPress installed and activated both generated plugins, saved both Automatic Pages, rendered the standalone field and verified Meta Box persistence, nonce/capability checks, validation feedback and preservation of previous values. [Browser scenarios](tests/extensibility/generator.mjs) · [WordPress checks](tests/extensibility/generator.php) |
| `npm --prefix tests/release run lint` and `python3 docs/build/generate.py --check` | JavaScript lint passed. The offline reference and shared Component catalog matched the generator output on both PHP endpoints. |

## Custom reading density example

| Command | Observed outcome |
|---|---|
| `python3 tests/core/run.py --php php8.3` and the same command with the local PHP 7.4 CLI | Both suites passed on WordPress 7.1.5 with PHP 8.3.6 and 7.4.3. The 65 Panel assertions include Panel-local registration, the named select and its default, canonical storage, and preservation after an unknown key or array submission. |
| `python3 docs/build/generate.py --check --php php8.3` | The offline reference matched the guide and example sources. |

## Final integration · 2026-11-29

All database and browser runs used disposable WordPress installations. The release used local PHP CLIs, an isolated MariaDB socket for each job, and Chrome on loopback. The supplied project installation served only as a source for WordPress 7.1.5 core files.

| Command or check | Observed outcome |
|---|---|
| `python3 tests/core/run.py --php <cli> --wordpress <core>` for the cross-product below | 60/60 passed. Each included single site, a two-site network, a plugin Client, a theme Client, 24 canonical Components, PHP Conditions, mixed Pages, migration, CSS and transfer. |
| PHP binaries | 7.4.3, 8.0.30, 8.1.34, 8.2.36 and 8.3.6. |
| WordPress branches | 6.0.19, 6.1.17, 6.2.16, 6.3.15, 6.4.15, 6.5.15, 6.6.12, 6.7.12, 6.8.13, 6.9.12, 7.0.9 and 7.1.5. The 6.0.11 minimum-line regression also passed on PHP 7.4 after the CSS fix. Five older-core/newer-PHP combinations emitted upstream core deprecations. |
| `node tests/components/parity.js` | 44 Condition fixtures, four state fixtures and three dependency-graph assertions passed. |
| `phpunit --do-not-cache-result --bootstrap Libs/vendor/autoload.php tests/release/IdentityTest.php` | PHPUnit 9.6.39, two tests and 13 assertions passed on PHP 8.3. |
| `composer --working-dir=Libs validate --strict`, clean `composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-plugins` | Passed. The lock retains the original versions and references for all four packages. |
| `npm --prefix assets/libs ci --ignore-scripts` and `npm --prefix assets/libs run build` in a clean temporary copy | All 272 generated browser library and license files matched the working runtime byte-for-byte. |
| `WORDPRESS_ROOT=<core> phpstan analyse -c tests/components/phpstan.neon --no-progress --debug --memory-limit=1G` | PHPStan at PHP 7.4 language level, zero errors. |
| `python3 docs/build/generate.py --check` and Chrome offline builders | Generated reference current. All five builders, 17 topics, both Page types and 27 registered names exercised. The generated registrations executed in WordPress. |
| `python3 tests/core/run.py --php php8.3 --package dist/sheyda-panel.zip` | WordPress installed the ZIP, activated and deactivated it, installed and activated a synthetic previous version, overwrote it with the ZIP and preserved settings through schema migration. |
| Multilingual | The same native suite ran on the endpoints with `--polylang <official-3.7.3.zip>`. Three installed-provider assertions passed per endpoint. WPML hooks and locale isolation were exercised with fixtures. Live licensed WPML remains unverified. |
| Final package, byte-for-byte verification | Two independent builds with `python3 tools/package.py <destination>` produced 491 files and SHA-256 `da9c79b020fcf443fa62b408cab0a826e4f5948e597cd55db91b4ba5ecc15636`. ZIP integrity, unique paths, offline reference links and all eight shipped CSS files’ resource URLs checked. Development directories and Git metadata are excluded. |
| Entire checkout syntax | Ran `<cli> -l <file>` for each PHP file from `Path(".").rglob("*.php")` on all five binaries. 220 files per minor including Composer dependencies, 1,100 successful checks. |
| Full native release matrix | Each of the 60 cells passed 105 Core, 335 Component, 60 Panel, 69 additional-feature, 37 extensibility and 12 two-site assertions. Each also ran 24 standalone types and the debug-disabled fixture. [Results per actual PHP/WP pair](tests/release/results/compatibility.tsv). |
| Installed ZIP, authenticated native admin and keyboard | `python3 tests/core/run.py --php php8.3 --package dist/sheyda-panel.zip --browser google-chrome --polylang <polylang-3.7.3.zip>` passed five package lifecycle stages, the native suites, 54 Component browser assertions, 15 authenticated AJAX checks, three responsive/direction layout assertions, 19 mixed-Panel and eight transfer browser assertions, offline documentation, three installed Polylang and 12 two-site assertions. The native and browser fixtures used the plugin copied from the actual WordPress ZIP upgrade. |
| Software quality checks | `npm --prefix tests/release run lint`, `python3 docs/build/generate.py --check`, `git diff --check`, PHPStan level 4 and PHPUnit passed. Both PHP endpoints produced the same tracked developer reference. CI YAML parsed with 60 compatibility jobs plus an independent standards gate. Hosted CI was not run. |
| PHP_CodeSniffer 3.13.6 and WPCS 3.4.1 | Enumerated first-party PHP including templates, examples and tests with `rg --files --hidden --no-ignore -g '*.php' -g '!.git' -g '!Libs/vendor' -g '!**/node_modules/**' -0`. Ran PHPCS for each standard with the two existing PSR-4 filename and slash-hook exclusions. `--standard=WordPress-Core` passed (0 errors, 0 warnings). `--standard=WordPress` failed (589 errors, 49 warnings). [Exact file, line and rule for all 638 findings](tests/release/results/wpcs.tsv). |
| Release gate | Full WPCS, licensed WPML, visual and accessibility review and method-level documentation remain outstanding. SITE-11 awaits the separately specified migration discovery convention. [All individual statuses](REQUIREMENTS_TRACEABILITY.md). |

The syntax and native runtime checks are independent. The PHP 7.4 executable identifies itself as 7.4.3-4ubuntu2.29. The package upgrade baseline was an earlier-version fixture. The final matrix ran after the MariaDB harness isolated each job’s temporary files as well as its database and socket.

Historical phase results follow. The final integration section takes precedence over earlier environment inventories.

## Phase 5 execution · 2026-11-29

The native WordPress fixtures ran in a disposable installation with a private database. The browser loaded the generated documentation directly from a local file. In the commands below, `$tools_dir` is `/tmp/sheyda-p5-tools.JxOc2fou`.

| Command from the plugin root | Observed result |
|---|---|
| `python3 tests/core/run.py --php "$tools_dir/php74" --polylang "$tools_dir/polylang.zip"` | WordPress 7.1.5 and PHP 7.4.3. Passed 102 Core, 304 Component, 53 Panel, 69 Additional Features, 37 Phase 5 assertions and the separate debug-disabled administrator test. All 24 standalone types, 3 installed Polylang 3.7.3 checks and 12 checks on two Multisite sites passed. |
| `python3 tests/core/run.py --php php8.3 --browser google-chrome --polylang "$tools_dir/polylang.zip"` | PHP 8.3.6 passed the same native suites. Chrome passed 32 Component, 19 Panel and 8 transfer assertions. All 15 authenticated HTTP cases passed. The offline browser suite exercised five builders, both Page types, 24 canonical types and three aliases, invalid attributes, escaping and 17 reference links. WordPress executed the generated PHP and verified the registered objects, callback HTML and original escaped string. |
| `python3 docs/build/generate.py --check` and `python3 docs/build/generate.py --php "$tools_dir/php74" --check` | Both PHP runtimes produced the tracked reference byte-for-byte with Python-Markdown 3.5.2. Local document links and in-page targets were checked. |
| `node tests/components/parity.js` | 44 Condition fixtures, four state fixtures and three dependency-graph assertions passed. |
| `git ls-files -coz --exclude-standard -- '*.php' \| xargs -0 -n1 php8.3 -l` and the equivalent with `$tools_dir/php74`; separately enumerated `Libs/vendor/**/*.php` | All 110 first-party and 104 installed dependency PHP files parsed on both interpreters. |
| `WORDPRESS_ROOT=/var/www/html/sheyda php8.3 "$tools_dir/analysis/phpstan-phpstan-90c91c2/phpstan.phar" analyse -c tests/components/phpstan.neon --memory-limit=1G --no-progress --debug` | PHPStan 2.3.7, level 4, targeting PHP 7.4. Zero errors across Core, Components, Panel, Form and Debug. The initial Composer download timed out. The pinned distribution archive supplied the verified run. |
| `git ls-files -m -o -z --exclude-standard -- '*.php' \| xargs -0 "$tools_dir/style/vendor/bin/phpcs" --standard=WordPress-Core --exclude=WordPress.Files.FileName,WordPress.NamingConventions.ValidHookName` | 14 changed/new files. Zero errors and four warnings for existing `$class` parameter names in `Core/Registry.php`. Running the same checker on the Phase 4 version of Registry reproduced all four warnings. Public parameter names were preserved. |
| `rg --files assets/js/backend docs tests/core tests/panel tests/components tests/extensibility -g '*.mjs' -g '*.js' -0 \| xargs -0 -n1 node --check` and `git diff --check` | 14 JavaScript files parsed. The diff whitespace check passed. |

The Option-read spy was verified with a real WordPress read before exercising standalone rendering, Form processing and the Meta Box. Those operations made zero accesses to the two fixture Panel settings Options. Invalid nonces and unauthorized native post saves left post metadata untouched. Other cases cover caller-owned input names and protected values, scope isolation, diagnostics, CSS/secret redaction, and an HTML-only Custom Page. PHP 8.0–8.2, other WordPress versions, installed WPML and hosted CI remain outside this local run.

## Phase 4 execution · 2026-11-29

| Command from the plugin root | Actual result |
|---|---|
| `python3 tests/core/run.py --php /tmp/sheyda-focal.yRJfA1lC/php74 --polylang /tmp/sheyda-phase4-polylang.zip` | PHP 7.4.3-4ubuntu2.29, WordPress 7.1.5. Passed 81 + 6 + 5 + 10 Core, 304 Component, 53 Panel, 69 Phase 4, 3 installed Polylang 3.7.3 and 12 assertions across two Multisite sites. All 24 standalone types and their asset queues passed. |
| `python3 tests/core/run.py --php php8.3 --browser google-chrome --polylang /tmp/sheyda-phase4-polylang.zip` | PHP 8.3.6, WordPress 7.1.5. Same PHP, Polylang and Multisite results. Additionally passed 32 Component browser, 19 Panel browser, 8 transfer browser and 15 native admin-AJAX checks. |
| `node tests/components/parity.js` | Passed 44 JS Condition fixtures, four shared state fixtures and three dependency graph assertions. Both PHP runs exercised the shared inputs. |
| `git ls-files -coz --exclude-standard -- '*.php' \| xargs -0 -n1 php8.3 -l` and the equivalent with the private PHP 7.4 binary | All 102 first-party PHP files parsed on each interpreter. |
| `WORDPRESS_ROOT=/var/www/html/sheyda /tmp/sheyda-phase2-analysis/vendor/bin/phpstan analyse -c tests/components/phpstan.neon --memory-limit=1G --no-progress --debug` | PHPStan level 4 targeting PHP 7.4. Zero errors. |
| `git ls-files -m -o -z --exclude-standard -- '*.php' \| xargs -0 /tmp/sheyda-phase2-analysis/vendor/bin/phpcs --standard=WordPress-Core --exclude=WordPress.Files.FileName,WordPress.NamingConventions.ValidHookName` | All 32 changed/new PHP files passed WordPress-Core with the existing documented PSR-4 filename and slash-hook exclusions. |
| `rg --files assets/js/backend tests/core tests/panel tests/components -g '*.mjs' -g '*.js' -0 \| xargs -0 -n1 node --check` and `git diff --check` | All 12 JavaScript files parsed. The whitespace check passed. |

The runner uses a disposable WordPress core copy, a private MariaDB database and an optional temporary browser profile. The Multisite stage installs a real two-site network. Its fixture registers German as an available locale for the second site's WordPress settings update. The optional `--polylang` argument takes a local official release zip. Without the archive, the runner still exercises the controlled provider fixtures and the network. WPML was exercised through its WordPress filters. An installed licensed WPML run is still outstanding.

| Phase 4 cases | Executed evidence |
|---|---|
| Versions and migration | `tests/features/{acceptance,edges,migration}.php`. Equal schema despite software update, unversioned settings, malformed metadata, missing intermediate step/file, failed callback, rejected write, retry, one final update and exact reverse file. |
| Locale and site identity | `tests/features/{acceptance,polylang-live,network}.php` and Panel Reset cases. Default Option fallback, scoped initialization by confirmation, stable field Names/IDs, independent locale data, locale-specific filenames, switched-site native language and restoration of site-local settings/indexes. |
| CSS compiler and storage | `tests/features/{acceptance,edges,network}.php`, `tests/components/contracts.php` and `tests/panel/acceptance.php`. Exact golden output, typed empty/default values, structured source, responsive override, callback error, SHA-256 version, path changes, atomic index failure recovery, empty output and unrelated migration with no previous file. |
| JSON, compatibility and URL conversion | `tests/features/{acceptance,edges}.php`. Scoped projection, separate defaults, nested UUID order, missing and incompatible items, newer source Framework, adapter and migration, full backup, custom-only transfer, secret masking, explicit cross-language selection, URL path and authority, stale receipt, invalid input and failed final write. |
| Real admin workflow | `tests/panel/{panel_http.py,browser.mjs}`. Authenticated downloads, upload preview, settings changes invalidating confirmation, one explicit apply and persistence after reload. The final browser run includes the correction for the hidden form field named `action` shadowing the DOM form property. |

## Phase 3 execution · 2026-11-29

| Command from the plugin root | Observed result |
|---|---|
| `python3 tests/core/run.py --php /tmp/sheyda-focal.yRJfA1lC/php74` | PHP 7.4.3-4ubuntu2.29 and WordPress 7.1.5. Core stages 81 + 6 + 5 + 10, 304 Component assertions, 24 standalone type/asset checks and 53 Panel assertions passed. |
| `python3 tests/core/run.py --php php8.3 --browser google-chrome` | PHP 8.3.6 and WordPress 7.1.5. Same PHP assertions passed. Chrome passed 32 Component assertions and 19 Panel admin assertions. Nine native admin-AJAX checks passed. |
| `node tests/components/parity.js` | 44 shared evaluator fixtures, four shared state fixtures and three JS graph assertions passed. |
| `git ls-files -coz --exclude-standard -- '*.php' \| xargs -0 -n1 php8.3 -l` and the same with the PHP 7.4 binary | All 86 tracked/new first-party PHP files parsed on each runtime. |
| `WORDPRESS_ROOT=/var/www/html/sheyda /tmp/sheyda-phase2-analysis/vendor/bin/phpstan analyse -c tests/components/phpstan.neon --memory-limit=1G --no-progress --debug` | PHPStan level 4 targeting PHP 7.4 passed with zero errors. |
| `git ls-files -m -o -z --exclude-standard -- '*.php' \| xargs -0 /tmp/sheyda-phase2-analysis/vendor/bin/phpcs --standard=WordPress-Core --exclude=WordPress.Files.FileName,WordPress.NamingConventions.ValidHookName` | Passed for 26 changed/new PHP files. The two exceptions preserve the required Composer file names and documented slash-based hook names. |
| `rg --files assets/js/backend tests/core tests/panel tests/components -g '*.mjs' -g '*.js' -0 \| xargs -0 -n1 node --check` and `git diff --check` | All 11 JavaScript files parsed. The whitespace check passed. |

The local library build was also verified. `npm --prefix assets/libs ci --ignore-scripts --no-audit --no-fund` installed nine locked packages. `npm --prefix assets/libs run build -- "$asset_stage"` built into an empty temporary directory. SHA-256 comparison found 272 files with identical names and contents to the libraries from the previous gate. The standard `npm --prefix assets/libs run build` regenerated the working copies used in both final acceptance runs. The build script passed `node --check assets/libs/build.mjs`.

The private test site uses physically copied WordPress core files and a socket-only MariaDB instance. The browser uses its own profile and loopback server. The Panel suite calls the plugin through WordPress's real admin screen and AJAX endpoints.

- **Registration and rendering.** Theme and plugin registration, top-level and submenu entry, admin-bar capability, Page/Part ownership, nested lookup, notices, duplicate placements, template overrides, all Pages in one document, one form/Save/nonce and unique rendered IDs.
- **Persistence and ownership.** Read-only render, accepted controlling values, protected Part state, a single Option write for multiple Pages, unchanged saves, rejected writes, existing failed values, independent Custom callbacks and raw input, UUID order, in-Page and summary errors, and reload from both owners.
- **Reset.** All five scopes, fresh nested UUIDs, empty Repeaters below min, first-use value versus declared default, removal of redundant and nested keys, display-only fields, Part Toggle state, alternate-language fallback and scoped initialization. Locale tests supply the WPML hook with a controlled locale.
- **Navigation and Search.** Visible default, hidden active Page fallback, live values, provider metadata, arbitrary hidden targets, password exclusion, keyboard focus, restoration after clearing, and shared submission from a navigation-hidden Section.
- **Authentication.** Successful Save and Reset, invalid nonce, a subscriber with a valid nonce, rejected Reset, incomplete form and unregistered Page ID. The legacy AJAX Client example also rejects a missing required ID and successfully dismisses a notice through its own authenticated action.

PHP 8.0–8.2, other WordPress releases and hosted CI were not executed locally. The gate used single-site WordPress. Installed WPML/Polylang, Multisite, migrations, Import/Export and generated CSS file behavior have separate Phase 4 checks.

## Phase 2 execution · 2026-11-29

| Command from plugin root | Actual result |
|---|---|
| `python3 tests/core/run.py --php /tmp/sheyda-focal.yRJfA1lC/php74` | Passed on PHP 7.4.3-4ubuntu2.29, WordPress 7.1.5. Core stages 81 + 6 + 5 + 10. Component Engine 304 assertions across all 24 canonical types. Frontend standalone render/queue and icon opt-in checks passed. |
| `python3 tests/core/run.py --php php8.3 --browser google-chrome` | Passed on PHP 8.3.6 and WordPress 7.1.5. Same 102 Core and 304 Component assertions and frontend checks. Chrome 157.0.8103.78 passed 32 browser assertions. |
| `node tests/components/parity.js` | Passed 44 evaluation fixtures, four shared state fixtures and three JS dependency-graph assertions. Both PHP runs independently checked the same expected results. |
| `git ls-files -coz --exclude-standard -- '*.php' \| xargs -0 -n1 php8.3 -l` and the same command with the private PHP 7.4 binary | 68 first-party PHP files parsed on each. |
| `WORDPRESS_ROOT=/var/www/html/sheyda /tmp/sheyda-phase2-analysis/vendor/bin/phpstan analyse -c tests/components/phpstan.neon --memory-limit=1G --no-progress --debug` | PHPStan 2.3.7, level 4, target PHP 7.4, scanned installed WordPress symbols. Zero errors in Core, Components and Panel. |
| `node --check` on each of the four runtime JS files and three JS test drivers | Passed on Node 26.9.0. |
| `phpcs --standard=WordPress-Core --exclude=WordPress.Files.FileName` on new first-party PHP | Passed using WPCS 3.4.1. File naming follows the specified Composer PSR-4 layout. |
| `git diff --check` | Passed. |

**Coverage.** `tests/components/acceptance.php` checks each type's schema defaults, canonical value type, rendered output, default sanitizer and validation. `contracts.php` covers common and type-specific failures, callbacks, falsey values, name and DOM isolation, immutable definitions, registration mutations, invalid controllers, nested paths, Part inheritance, cycles, CSS mappings and local asset conflicts. `frontend.php` runs in a separate non-admin WordPress request. The two PHP entry points for WordPress and Chrome use a disposable database and site.

**Browser coverage.** `browser.php` produces the framework markup with the actual WordPress editor, media and library scripts. `chrome.mjs` issues a real mouse drag to Swapy. `browser.js` checks canonical order, UUIDs, nested values, lazy initialization and TinyMCE/Quicktags content, configuration, synchronization and teardown. It verifies that a registered Divider has no value for an `is_set` Condition, that a disabled Repeater rejects a real drag, and that unlocking and relocking a link and a dropdown preserves option-specific restrictions. It also checks the local Persian calendar, Coloris, Select2, Ace, slider, the Media Library frame and Dropzone's authenticated upload parameters. The browser fixture does not upload a file over HTTP. PHP tests separately validate an actual permitted attachment and reject an unknown attachment ID.

**Environment scope.** The five PHP-minor CI jobs are configured in `.github/workflows/core.yml`. PHP 8.0–8.2 and hosted CI were not executed here. These runs use a single-site WordPress installation. Mixed-Page form submission, AJAX persistence, Multisite and language-specific Options have separate later-phase rows.

**Phase 1 · 2026-11-29.** Run commands from the plugin root. The [requirements ledger](REQUIREMENTS_TRACEABILITY.md) maps acceptance cases to suite IDs. The previous audit results are retained below for comparison.

## Phase 1 execution

| Cases | Command | Actual outcome |
|---|---|---|
| BOOT, CORE, HOOK, COMPONENT, GATE-02 | `python3 tests/core/run.py --php /tmp/sheyda-focal.yRJfA1lC/php74` | Exit 0 on PHP 7.4.3-4ubuntu2.29, WordPress 7.1.5, MariaDB 10.11.14. First registration request **81**, repeat **6**, resolved **5**, recurrence **10**. All **102** assertions passed. |
| Same acceptance suite | `python3 tests/core/run.py --php php8.3` | Exit 0 on PHP 8.3.6 with the same WP and database versions. **81 + 6 + 5 + 10 = 102** passed. |
| COMPAT syntax | `rg --files --hidden -g '*.php' -g '!.git' -g '!Libs/vendor/**' -0`, then `<php> -l <file>` for each result and each `Path('Libs/vendor').rglob('*.php')` | All **23 first-party** and **104 dependency** files parsed on PHP 7.4.3 and 8.3.6. |
| BASE-03, BOOT | `composer --working-dir=Libs --no-plugins dump-autoload --optimize --no-scripts` in a temporary copy of the project source and installed dependencies, then `ClassLoader::findFile()` on each interpreter | Generated 104 class mappings. Both interpreters resolved Application, ComponentInterface, PanelManager, local Utils, AJAXFactory, Whitebox and WPORM Created. Integration also loaded the WPORM event and its parent using native autoload. |
| BASE-05 | `composer --working-dir=Libs --no-plugins validate --no-check-publish --no-interaction` | Exit 0. Existing warnings cover the undeclared license and three unbounded direct version constraints. |
| AUDIT | Python check of case/decision IDs and tracker file/anchor links, plus `git diff --check` | 208 unique requirement IDs with allowed statuses, 20 unique decisions, all tracker links resolved, and the diff passed the whitespace check. |
| Further compatibility | [CI workflow](.github/workflows/core.yml) | Configured for PHP 7.4, 8.0, 8.1, 8.2 and 8.3 on WordPress 6.8.3. No hosted run recorded. |

**Test environment.** The runner boots a new single-site WordPress installation against a temporary socket-only MariaDB database. It reads WordPress core from the enclosing installation or `--wordpress /path/to/wordpress`. It generates a test plugin and active theme, including an incomplete bundled copy before the valid entry loads. A fresh PHP process handles each request. Run with Python 3, MariaDB server/client utilities, installed Composer dependencies and a PHP CLI with mysqli. Substitute a local `php7.4` executable for the temporary Ubuntu runtime path above.

**Coverage.** Bootstrap checks repeat includes and explicit init, the same manager and base catalog, hook counts, enqueue queues and repeated-startup query count. Registry cases cover valid and invalid classes, duplicate and unknown types, local mutation, isolation and unchanged lookups after errors. Reflection checks all eleven signatures, including argument order, return types and optional defaults. Other cases exercise actual plugin/theme lifecycle, first-owner lookup, invalid identities, capability-gated escaped notices, unchanged/resolved/recurring conflicts, template output and buffer cleanup, native action/filter arguments, priorities and HTML propagation. Registration and admin notices use their production entry points. Page and Save dispatchers are exercised directly until P2–3 supply their callers.

**Environment and fixes.** The default execution environment denied the private database socket. Both recorded runs used a local socket with TCP disabled. The configured PHP package mirror timed out, so the minimum interpreter and extensions were extracted privately from Ubuntu's signed focal-updates packages. The initial 7.4 test emitted Reflection string-conversion deprecations. The final run uses named-type reflection and emitted no deprecations. A clean Composer regeneration exposed a vendor exclusion that hid WPORM's multi-class events. The corrected manifest preserves the dependency's class map.

## Historical bootstrap audit results

Results below describe the pre-Phase 1 scaffold. The current runs above supersede its bootstrap and namespace findings. The original AJAXFactory registration failure remains relevant to P3.

| Check | Command or procedure | Observed outcome |
|---|---|---|
| First-party PHP syntax | `find . -path './Libs/vendor' -prune -o -name '*.php' -print0` piped to `xargs -0 -n1 php8.3 -l` | All 7 passed PHP 8.3.6 syntax checks, including the example. |
| Installed dependency syntax | Enumerated `Path('Libs/vendor').rglob('*.php')` in Python and ran `php8.3 -l <file>` via subprocess for each | All 104 parsed on 8.3.6. |
| JS syntax | `node --check assets/js/backend/panel.js` and `node --check assets/libs/select2/select2.min.js` | Both exited 0 with Node v26.9.0. Browser behavior is untested. |
| Composer manifest | `composer --working-dir=Libs --no-plugins validate --no-check-publish --no-interaction` | Exit 0 with warnings for missing license and three unbounded direct constraints. |
| Locked dependency platform requirements | `php8.3 /usr/local/bin/composer --working-dir=Libs --no-plugins check-platform-reqs --lock`; also ran via default `composer` | Satisfied on PHP 8.3.6 and default CLI PHP 8.5.13. The latter is outside the requested product range. |
| Plugin namespace discovery | `findFile()` comparison below, installed vs regenerated autoloader | Installed loader maps Whitebox and local Utils. Regenerated loader maps Whitebox only. AJAXFactory has no direct mapping in either. The expected clean-load mapping is missing. |
| Repeated entry inclusion | PHP 8.3 command below with hook registration stub | **Failed**, exit 255. PHP reported “Cannot declare class Sheyda\\Panel\\Init, because the name is already in use” at Init.php line 39. |
| First AJAX action registration | Isolated PHP 8.3 probe below with local WordPress 7.1.5 hook library and a no-op test action | **Failed**, exit 1, `registered=0 hook=0`. No HTTP request, WordPress boot, database or plugin activation was involved. |
| Environment | `command -v` for php7.4, php8.0, php8.1, php8.2, php8.3, phpunit, phpcs, wp, docker; inspected adjacent WP core version file | Of the requested PHP minors only php8.3 was on PATH. No listed test/standards/WP-CLI/container executables on PATH. Adjacent core reports 7.1.5, minimum PHP 7.4. |
| Source inventory | `git ls-files`, `rg --files --hidden -g '!.git'`, explicit ignored vendor inspection, per-file HTML tag/asset inspection, manifest/lock/loader and target-path comparison | 76 tracked baseline files, seven first-party PHP files, 43 Component HTML files in 16 directories, six shell/field drafts. Local Select2 JS/CSS found. See status for broken/missing paths. |

The repeat-include failure is baseline evidence for CORE-01. The loader comparison covers BASE-03 and the factory probe covers SAVE-02. Current positive coverage for CORE-01 and BASE-03 appears above. SAVE-02 remains pending.

**Tracking integrity check.** A Python check verified all five deliverables, their relative links and section anchors, exact allowed traceability statuses, 208 unique case IDs, all 24 required built-ins, 42 referenced suite IDs and 17 decision IDs. These counts include planned and future work.

### Reproduce the bootstrap failure

```sh
php8.3 -d display_errors=0 -r 'define("SHEYDA_DIR", getcwd()."/"); define("SHEYDA_URI", "local/"); function add_action(...$args) {} include "Init.php"; include "Init.php";'
```

### Reproduce the loader comparison

The copy isolates generated files from the working tree and uses the installed dependencies. This is an offline autoloader regeneration check.

```sh
check_loader='
$l = require $argv[1];
foreach (["MJ\\Whitebox\\Utils","Sheyda\\Panel\\Utils","Sheyda\\Panel\\AJAXFactory"] as $class) {
    echo $class, " ", ($l->findFile($class) ? "mapped" : "unmapped"), PHP_EOL;
}'
php8.3 -r "$check_loader" Libs/vendor/autoload.php
audit_copy=$(mktemp -d)
mkdir "$audit_copy/Libs"
cp Libs/composer.json Libs/composer.lock "$audit_copy/Libs/"
cp -R Libs/vendor "$audit_copy/Libs/"
cp Utils.php "$audit_copy/"
composer --working-dir="$audit_copy/Libs" --no-plugins dump-autoload --no-scripts
php8.3 -r "$check_loader" "$audit_copy/Libs/vendor/autoload.php"
```

### Reproduce the factory registration check

```sh
php8.3 <<'PHP'
<?php
require '../../../wp-includes/plugin.php';
define('SHEYDA_DEV', false);
define('SHEYDA_VERSION', 'audit');
function wp_doing_ajax() { return true; }
require 'Libs/vendor/autoload.php';
require 'Utils.php';
require 'AJAX.php';
class AuditAction extends Sheyda\Panel\AJAX {
    public function audit() {}
}
$_POST = ['action' => 'sheyda_audit'];
Sheyda\Panel\AJAXFactory::register(['action' => 'audit', 'class' => AuditAction::class, 'guest' => false]);
printf("registered=%d hook=%d\n", count(Sheyda\Panel\AJAXFactory::get_actions()), has_action('wp_ajax_sheyda_audit'));
exit(has_action('wp_ajax_sheyda_audit') ? 0 : 1);
PHP
```

## Historical compatibility grid before the final release runs

Target PHP 7.4–8.3 under TRD §§1.1, 5.4 and Plan §6. For each supported WordPress release line from the header's 6.0 minimum through 7.1, track the installed patch version and applicable PHP combinations, single site plus Multisite. Record upstream-incompatible combinations explicitly when establishing CI.

| PHP | Syntax | Bootstrap, Core and Component tests | Full WordPress integration, single site / Multisite |
|---|---|---|---|
| 7.4.3 | 110 first-party and 104 dependency files parsed (P5) | 102 Core and 304 Component assertions passed | WordPress 7.1.5 single site and two-site Multisite passed, including 53 Panel, 69 Phase 4, 37 Phase 5, the debug-disabled administrator test, 3 installed Polylang and 12 network assertions. |
| 8.0 | CI configured, not executed | Not run | Not run |
| 8.1 | CI configured, not executed | Not run | Not run |
| 8.2 | CI configured, not executed | Not run | Not run |
| 8.3.6 | 110 first-party and 104 dependency files parsed (P5) | 102 Core and 304 Component assertions passed | WordPress 7.1.5 single site and two-site Multisite passed, including 53 Panel, 69 Phase 4, 37 Phase 5, the debug-disabled administrator test, 3 installed Polylang and 12 network assertions. |

Exercise WordPress's native locale with neither plugin, WPML alone, and Polylang alone. Include default/alternate languages, LTR/RTL, two sites with identical Panel and Option names, two clients with separate Panels, a duplicate-name client, and mixed Page types. The Phase 4 runs cover mixed Pages, native site switching and installed Polylang. Installed WPML, broader browser accessibility, other WordPress releases and hosted CI remain unverified.

## Planned suites

The Phase 1 execution table records the completed portions of BOOT, CORE, COMPONENT, HOOK and COMPAT. Other acceptance suites remain pending unless a run is explicitly recorded. Use the per-row fixture links in the final requirements ledger. PHP unit cases can use isolated values and explicit dependencies. WordPress cases require a disposable installation and database; browser cases require rendered Pages and packaged local assets.

| Suite | Layer and phase | Acceptance evidence to collect |
|---|---|---|
| AUDIT | Documentation, bootstrap and each handoff | Verify cited documents, per-type coverage, decision references, case and suite IDs. Record real commands and changed scope. |
| COMPAT | Release matrix, P1 onward | Run syntax and normal client entry points on all five PHP minors and declared WP releases. Check APIs unavailable on older PHP as well as syntax. |
| PACKAGE | WPCS, WordPress.org and clean install | Run WPCS and plugin checks when configured, validate readme/headers/license, local dependencies with source and notices, clean zip installation and activation on WP without Composer/npm on the target. Inspect vendor package contents and exclude development artifacts. |
| BOOT | PHP + WP, P1 | Load entry twice, call Application init twice, regenerate autoload, start from plugin and theme consumers. Count hooks, handles and registrations. Check deferred work. |
| CORE | PHP/WP, P1 | Valid/invalid types, scope inheritance, remove/override isolation, lookups, duplicate Panel notices once per unchanged conflict and Whitebox falsey/null behavior. |
| HOOK | WP actions/filters, P1–3 | Assert names, timing, argument counts, filtered HTML and per-Page results for the four mandatory contracts and documented extension hooks. |
| PANEL | WP, P3 | Register top/submenus, capability/admin bar, hierarchy and identifier scopes; reject duplicate/invalid definitions only in their scope. Render root/Part fields and verify metadata/lookups. |
| NAV | Browser, P3 | Switch existing containers, no reload, expand a Section, hidden active/default fallback and no-Page state; controls in hidden Pages still submit. |
| UI | Render/DOM and visual review, P2–3 | Compare draft-based wrappers to renderer, generated labels/IDs/errors, Page Part header, overridden template data, responsive RTL/LTR and final toolbox position. |
| COMPONENT | PHP unit + rendered control, P1–2 | Run TYPE-01 through TYPE-24 separately. For every type use TYPE-00 as the common test, plus its own per-row inputs and expected behavior in the [Component inventory](REQUIREMENTS_TRACEABILITY.md#built-in-components). Test the actual normalized type, explicit/falsey/default values, local assets, both Page contexts and standalone rendering where applicable. |
| SELECT | WP, P2 | Exercise each of the 17 providers, static options, optgroups, custom provider/permission checks, AJAX action, single/multiple return types and local Select2. |
| SAN | PHP unit, P2 | Default vs custom sanitizer, independent validation, preserved values bypass sanitizer, failed controller retains prior/default effective value. |
| VALID | PHP unit, P2 | Built-in constraint boundaries and invalid shapes, then optional callback. Verify structured paths, successes and rejection without writes. |
| JS | JS and browser, P2–3 | Test registration and dependent updates, lazy first visibility and disposal, nested/dynamic editor placeholders and synchronization, no duplicate listeners after navigation/move. |
| NEST | PHP + browser, P2–4 | Add, duplicate, move, remove and reset nested rows. Check UUID generation ownership, exact name/order in request, stored array, reload, export and import. Move a live editor without losing input. |
| ASSET | WP queues/browser, P2 | Collect before enqueue, same handle/source newest version, source alias dependency, handle conflict, late print, local/core only. Assert unrelated screens and frontend opt-in behavior. |
| PATH | Shared PHP/JS fixtures, P2 | Page-root, sibling/current, multiple ancestor levels, wildcards, empty matches and navigation-only @page. Resolve concrete UUID errors after moves. |
| GRAPH | PHP + JS, P2 | Detect self, pair, longer and scoped cycles, unknown references and cycle-chain error data. Stable topological order, invalid binding suppressed in Custom JS, navigation outside Component graph. |
| PURE | PHP unit, P2 | Call all six static evaluator APIs directly with caller data/context only. Assert no input mutation or request/storage access and exact result/error shape. |
| PARITY | Same fixtures in JS and PHP, P2 | Run every §11.2 operator, strict vs normalized nested values, missing/null/false/0/whitespace, invalid operands, AND/OR, wildcard any/all, inherited state and three channels independently. Compare each engine with expected results/errors. |
| PRESERVE | PHP + WP, P2–3 | In topological order, invalid controllers use prior/default state. Hidden Part preserves Toggle, visible Toggle off protects children, static readonly and nested protected values survive attempted changes. |
| AJAX | WP action dispatch, P3–4 | Verify public factory register/get/unregister through hooks and first client dispatch. One shared Save with existing response conventions and separately scoped Reset/Import/Export. |
| SEC | WP and output inspection, P2–4 | Nonce/capability denial on protected operations, correct scope/identity and no side effects. Check context escaping, media access, safe CSS paths/protocols, local asset enforcement and secret omission. |
| STORE | WP Options, P3–4 | Key-existence and typed empty values; one language Option, Page-root and nested paths, reserved metadata, moved Part membership, untouched failed/unsubmitted Pages and write count. |
| SAVE | WP integration, P3 | Submit mixed Pages once. Count Automatic processing and Option writes, verify independent results, unchanged vs failure, invalid markers/unknown Page IDs and field-error paths. |
| CUSTOM | PHP + WP, P2–3 | Assert explicit render values, arbitrary HTML-only Page, no automatic PHP evaluation/value pipeline. Callback sees raw request, trusted context, exact true/WP_Error/other/skipped and independent persistence. |
| RESET | WP integration, P3 | Every scope, untouched siblings, Part Toggle, defaults vs initial value (D04), fresh nested UUIDs, min exception and Client-owned Custom Reset. |
| SEARCH | Browser, P3 | Search all supported metadata and safe live values across mixed Pages. Test hidden targets, expander/scroll/highlight, keyboard/empty state and clear restores navigation. |
| E2E | Browser + WP database, P3–4 | Open authorized mixed Panel, count one form/Nonce and network Save, edit an inactive Page, fail another Page, verify report, field focus and persisted results after reload. Exercise Reset and confirmed Import in later phases. |
| A11Y | Keyboard/browser, P2–3 | Test sidebar, Tabs, selects, dialogs, Repeater alternative to dragging, visible focus, assistive visibility, error association and labels for icon-only controls. |
| PERF | WP instrumentation, P1–4 | Count reads by Panel/site/locale, writes only on changes, migrations once per request, no activation CSS, deduplicated assets and deferred heavy JS. |
| LOCALE | WPML, Polylang, native WP, P4 | Empty vs missing Option, no read-side initialization, partial first save copies fallback, independent subsequent edits, scoped Reset, distinct admin/content locale, stable IDs and translated presentation. |
| MULTI | WP network, P4 | Same names on two sites, network activation and switch_to_blog/restore within a request. Check Option, cache, upload directory, CSS and cleanup boundaries. |
| MIGRATE | WP + controlled migration fixtures, P4 | Older/equal/newer schema, missing intermediate files, explicit reverse only, ordered in-memory results, no partial writes on failure, retry and correct metadata. |
| CSS | PHP unit, P4 | Scalar/structured mappings, callback/empty/WP_Error, defaults, numeric zero, selector/media aggregation, precedence and exact minified output. |
| CSSFILE | WP uploads and filesystem, P4 | No install artifact, changed relevant values/force only, atomic replace, last valid output on error, deterministic hashes, scoped cleanup and locale fallback. |
| EXPORT | WP JSON integration, P4 | Metadata and locale filename, individual scopes, Component defaults separated, secrets excluded/warn on opt-in, exact ordered Repeater keys and metadata-complete backups. |
| IMPORT | WP JSON and preview UI, P4 | Metadata, size, identity and locale validation, compatible subset on older destination, adapters, selective apply, default opt-in, confirm, path-level results and rollback. Include Custom extension exclusion. |
| URL | PHP + preview UI, P4 | Conversion off by default; preview from/to across known URL fields and nested rows. Non-URL text remains intact. Apply only after confirmation. |
| DOC | API contract and interactive docs, P1–5 | Compare exact signatures, argument/error shapes, hooks, configuration, generators and working examples with TDD §§24–24.5.4. |
| EXAMPLE | Actual plugin/theme clients, final examples | Execute mixed theme, arbitrary-HTML plugin, Panel-local extension, migration, nested Conditions, standalone render, Reset and Import/Export/CSS examples. |
| FUTURE | Extensibility, P5 when prioritized | Reuse shared Engine from Form/Meta Box or other consumer without Panel storage, and verify each implemented optional tool independently. |
