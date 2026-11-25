# Test Matrix

No formal test suite is established. No result below is claimed passed unless it records an actual command outcome.

| Area | Required coverage | Command/Setup | PHP/Environment | Outcome |
|---|---|---|---|---|
| PHP syntax | Existing project PHP 7.4-compatible syntax | `find . -path './Libs/vendor' -prune -o -name '*.php' -print0 \| xargs -0 -n1 php -l` | PHP 8.3.6 | Passed for existing project PHP |
| Composer | Locked dependencies/autoload | `cd Libs && composer install --no-interaction --no-progress` | Composer; PHP 8.3.6 | Passed |
| Composer PSR-4 | Generate `Sheyda\Panel\` autoload | `cd Libs && composer dump-autoload --no-interaction` | Composer; PHP 8.3.6 | Passed |
| Phase 1 core | Idempotency, registries, duplicate Panel, hierarchy, hooks, template | `php tests/Phase1CoreTest.php` | PHP 8.3.6 CLI | Passed |
| Phase 2 core | Built-in registry, falsey value resolution, Condition fixtures, cycle detection | `php tests/Phase2ComponentTest.php` | PHP 8.3.6 CLI | Passed |
| Phase 2 JavaScript parity | Shared JSON Condition fixtures | `node tests/Phase2ParityTest.js` | Node.js | Passed |
| Phase 3 mixed Panel | Mixed Automatic/Custom Pages, shared form, storage, callbacks | `php tests/Phase3PanelTest.php` | PHP 8.3.6 CLI | Passed |
| Phase 4 migration/CSS/import | Migration, language fallback, CSS golden output, metadata, preview, skips, URL conversion, backup | `php tests/Phase4AdditionalTest.php` | PHP 8.3.6 CLI | Passed |
| Phase 5 extensibility | Standalone rendering, Form, extensions, Dynamic Tags, Meta Box, debug, docs | `php tests/Phase5ExtensibilityTest.php` | PHP 8.3.6 CLI | Passed |
| Phase 2 local libraries | Bundled distributables and license files under `assets/libs/vendor` | File inventory and package metadata | Local files | 15 files present; runtime not executed |
| PHP 7.4 | Full framework compatibility | Not run; no framework suite/runtime matrix configured | PHP 7.4 | Not Executed |
| PHP 8.0 | Full framework compatibility | Not configured | PHP 8.0 | Not Executed |
| PHP 8.1 | Full framework compatibility | Not configured | PHP 8.1 | Not Executed |
| PHP 8.2 | Full framework compatibility | Not configured | PHP 8.2 | Not Executed |
| PHP 8.3 | Full framework compatibility and baseline syntax | Syntax check executed | PHP 8.3.6 | Partial pass |
| WordPress versions | Plugin-load, admin, AJAX, assets, Options, capabilities | No wp-env/WordPress test environment | Not configured | Not Executed |
| WP trunk/latest | Core compatibility | No environment | Not configured | Not Executed |
| Multisite | Site-isolated Options/CSS/uploads | No WordPress test environment | Not configured | Not Executed |
| WPML | Language-specific Option/CSS behavior | No integration environment | Not configured | Not Executed |
| Polylang | Language-specific Option/CSS behavior | No integration environment | Not configured | Not Executed |
| RTL/LTR | Logical properties and layout | No browser suite | Not configured | Not Executed |
| Core bootstrap | Idempotent init and hooks | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Panel Manager | Duplicate names/conflict notice/lookup | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Component Registry | Global/panel scope, inheritance, override | Proposed: PHPUnit | Not configured | Not Executed |
| ComponentInterface | Contract/defaults/schema/assets/CSS | Proposed: PHPUnit | Not configured | Not Executed |
| Component value resolution | Saved/existing/explicit/default/empty/null | Proposed: PHPUnit fixtures | Not configured | Not Executed |
| Sanitization | Component-specific and custom callbacks | Proposed: PHPUnit | Not configured | Not Executed |
| Validation | Built-in rules/custom callbacks/error paths | Proposed: PHPUnit | Not configured | Not Executed |
| Conditions operators | Equality, numeric, contains, in, empty, null, set | Proposed: PHP fixture suite | Not configured | Not Executed |
| Condition JS/PHP parity | Shared JSON fixtures across environments | Proposed: PHPUnit + Node/browser runner | Not configured | Not Executed |
| Dependency cycles | Direct, nested, and cross-Repeater cycles | Proposed: PHPUnit | Not configured | Not Executed |
| Repeater | UUIDs, sorting, nested fields, reset | Proposed: PHPUnit + browser tests | Not configured | Not Executed |
| Page hierarchy | Section/Page/PagePart/Component ownership | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Mixed Pages | Automatic and Custom Pages in one form | Proposed: WordPress integration/browser | Not configured | Not Executed |
| Shared form | One form/nonces/page presence/single AJAX | Proposed: browser integration | Not configured | Not Executed |
| Shared submission | Partial success and per-Page results | Proposed: WordPress AJAX integration | Not configured | Not Executed |
| Custom callback | true/WP_Error/invalid callback contract | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Automatic storage | One Option, language suffix, falsey values | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Reset | Panel/section/page/part/component/repeater defaults | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Search | Metadata/live values/hidden targets/navigation | Proposed: browser integration | Not configured | Not Executed |
| Import/Export | Metadata, scopes, preview, migration, rollback | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Migration | Older, missing, failure, and newer-target behavior | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| CSS compiler | Aggregation/minification/type-aware/atomic write | Proposed: PHPUnit | Not configured | Not Executed |
| CSS Asset Storage | Site/language/Panel path isolation | Proposed: WordPress integration | Not configured | Not Executed |
| Assets | Dedup, versions, source conflicts, aliases | Proposed: PHPUnit/WordPress integration | Not configured | Not Executed |
| Lazy initialization | Heavy Component and Repeater lifecycle | Proposed: Playwright/Chrome DevTools | Not configured | Not Executed |
| Security | Nonce, capability, ID validation, escaping, attachment checks | Proposed: WordPress integration | Not configured | Not Executed |
| Accessibility | Keyboard, ARIA, focus, error association | Proposed: browser/a11y tooling | Not configured | Not Executed |
| WordPress coding standards | PHP lint/format standards | No PHPCS config | Not configured | Not Executed |
| CI | Automated test/lint matrix | No workflow | Not configured | Not Executed |

## Baseline Commands

- PHP syntax: actual baseline passed on PHP 8.3.6.
- Composer install: actual baseline passed.
