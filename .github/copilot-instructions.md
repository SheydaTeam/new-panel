# Sheyda Panel repository instructions

Use the [TRD](../TRD.md) for product scope and quality, [App-Flow](../App-Flow.md) for runtime sequences, [TDD](../TDD.md) for contracts and examples, and the [Implementation Plan](../Implementation-Plan.md) for phase order, dependencies and gates.

- Start with [implementation status](../IMPLEMENTATION_STATUS.md) and the [requirements ledger](../REQUIREMENTS_TRACEABILITY.md). Record genuine conflicts, exact sources and their smallest reconciliation in [decisions](../DECISIONS.md) before changing an affected contract. Update the [test matrix](../TEST_MATRIX.md) with commands and observed outcomes.
- Keep all OOP code compatible with PHP 7.4 through 8.5. Use project namespaces rooted at `Sheyda\Panel`, WordPress Coding Standards, WordPress.org packaging and documented resource prefixes. Construct dependencies explicitly. Do not introduce a Service Container or generic `StorageInterface`.
- Inspect `Utils.php`, `Utils/` and the Composer-installed Whitebox library before adding helpers. The lock and manifest are in `Libs/`. Keep generated vendor files out of source edits. Reuse `Drafts/Components/`, the six shared draft templates and the existing JS/CSS. Preserve local dependency licenses. Build the ignored runtime libraries from the [pinned local asset recipe](../assets/libs/COMPONENT-LIBRARIES.md) before verifying a fresh checkout.
- Register Section → Page → optional Page Part. Use one shared Component Engine, one document, one outer form and one authenticated Panel-wide Save through `AJAXFactory`. Inactive Pages retain enabled controls. Section/Page Conditions govern navigation only.
- Only Automatic Pages use the concrete language-specific, site-local WordPress Option and Component submission processing. The Programmer renders Custom inner HTML, supplies values and owns raw input, preservation, sanitization, validation and persistence. Dispatch an optional save callback with trusted context and report each Page independently.
- Follow the TDD for identity, falsey-value existence, relative field names, opaque Repeater UUIDv4 keys, protected state, PHP/JS parity and local asset resolution. Preserve the CSS, language initialization, Multisite, Migration and Import/Export rules and their atomic-write boundaries.
- Use the matrix to select phase verification. For Core run `python3 tests/core/run.py --php php7.4` and `--php php8.5` with disposable MariaDB and a local WordPress core directory. Read the [Core API reference](../docs/core-api.md) for registration, scopes, hooks and errors. Lint PHP with the target runtime and validate Composer in `Libs/`.

- For Component work, use the [Component Engine API](../docs/component-engine.md). Run `node tests/components/parity.js` and the WordPress acceptance runner. Add `--browser google-chrome` to exercise the local libraries and real WordPress editors with a disposable Chrome profile.

See the [Panel Engine API](../docs/panel-engine.md) and [mixed theme example](../Examples/MixedPanel.php) for the shared Save and Reset contracts, template overrides and Search providers.

For migrations, multilingual settings, CSS and transfers, use the [additional features API](../docs/additional-features.md). Keep write-free previews and the site-local Automatic Option writer. The WordPress runner includes the two-site suite and accepts a local Polylang release via `--polylang`.

Standalone Forms share the Component Engine and leave submission transport and persistence to their host. See the [Form and inspection contracts](../docs/extensibility.md). Regenerate the [offline reference](../docs/index.html) after changing its schemas, guides or examples.
