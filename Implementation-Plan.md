# Implementation Plan — Sheyda Panel & Framework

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

This document defines the implementation order. It does not introduce a second architecture or new feature requirements. The work must follow the phase order below and use `TRD.md` for required outcomes, `App-Flow.md` for runtime sequences, and `TDD.md` for exact APIs and technical contracts.

## 2. Mandatory implementation constraints

- Minimum PHP is 7.4; supported range is PHP 7.4 through PHP 8.5.
- All namespaces begin with `Sheyda\Panel`.
- Do not implement a Service Container or generic `StorageInterface`.
- Automatic Page persistence uses the concrete WordPress Option storage implementation.
- Custom Page data loading, processing, sanitization, validation, preservation, and persistence remain Client-owned.
- Build one shared Component Engine; do not duplicate Component implementations for Automatic and Custom Pages.
- Build one Panel-wide Form and one Panel Submission Processor; process Automatic Pages and dispatch Custom Page callbacks under separate ownership rules.
- Keep dependencies local; do not load third-party component dependencies from external URLs/CDNs.
- Inspect existing project files, component drafts, Whitebox, and `Utils.php` before creating duplicate helpers or rebuilding existing UI.

## 3. Required phase order

### 3.1. Development Priorities

The implementation must follow this order. The explicit project requirements that remove a Service Container and a generic Storage Interface take precedence over any earlier generic architecture suggestions: **do not implement a Service Container or `StorageInterface`.** Use the concrete Automatic Mode Option storage class instead.

#### Phase 1: Core Architecture — Required

- Application and framework initialization (`Init.php`).
- Panel Manager.
- Global and Panel-local Component Registry.
- Component Interface and AbstractComponent.
- Renderer.
- Hook System.
- Core Exceptions and shared utilities.
- Duplicate Panel name detection/admin notice.

Do not implement a Service Container. Do not implement `StorageInterface`.

#### Phase 2: Component Engine — Required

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

#### Phase 3: Panel Engine — Required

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

#### Phase 4: Additional Features — Important

- JSON Import / Export.
- Optional URL Converter.
- CSS Compiler and Dynamic CSS.
- CSS Asset Storage.
- Multisite isolation.
- WPML and Polylang integration.
- Versioning and Migration.

#### Phase 5: Extensibility — Future Development

- Form Engine.
- Dynamic Tags.
- Additional Component Extensions.
- Debug Tools.
- Documentation Generator.
- Meta Box integration and other form consumers.
- WP-CLI helpers where useful.

---

## 4. Work Breakdown and Document Traceability

| Phase | Main work packages | Primary technical references | Required validation focus |
|---|---|---|---|
| Phase 1 — Core Architecture | Init, Application, Panel Manager, registries, Component contract, Renderer, Hooks, duplicate Panel diagnostics | `TDD.md` Sections 3–6 and 24 | Idempotent initialization, registry scope, duplicate names, namespace/prefix rules |
| Phase 2 — Component Engine | Schema, values/defaults, sanitization, validation, nested Components, Repeater UUIDs, Conditions, assets, lazy initialization | `TDD.md` Sections 10–13 | PHP 7.4 compatibility, parity between JS/PHP Conditions, path/UUID behavior, asset conflict handling |
| Phase 3 — Panel Engine | Section/Page/Page Part registration, mixed Pages, shared sidebar/form, render lifecycle, submission processor, Automatic persistence, Custom callbacks, Reset, Search, templates | `TDD.md` Sections 5–8, 15, 17, 20, 24; `App-Flow.md` Sections 2–9 | All Pages rendered once, one outer form, per-Page result reporting, no Custom data processing by Framework |
| Phase 4 — Additional Features | JSON Import/Export, URL Converter, CSS Compiler/Asset Storage, Multisite, WPML/Polylang, Migration/Update integration | `TDD.md` Sections 8–9, 12, 14, 16 | Atomic Automatic Option writes, metadata/locale validation, no cross-site leakage, minified CSS correctness |
| Phase 5 — Extensibility | Form Engine, Dynamic Tags, additional extensions, Debug Tools, documentation generation, Meta Box integration, WP-CLI helpers | `TRD.md` Section 2.14 and `TDD.md` Sections 18–19 | Reuse of Component Engine without Panel coupling; future features must not break current contracts |

## 5. Phase Dependencies

The following dependency order is mandatory because later work consumes contracts established earlier:

1. Complete Core initialization, Registry, Panel identity, and Component Interface before implementing full Component types.
2. Complete Component Schema, default/value resolution, render context, and asset contracts before implementing complex/nested Components.
3. Complete the Condition definition and path model before enabling Repeater Conditions or the Panel Submission Processor.
4. Complete the shared Component Engine before building Automatic Page processing and Custom Page rendering APIs.
5. Complete Page/Section/Page Part registration and the mixed Page rendering lifecycle before building the shared Panel Form and submission dispatch.
6. Complete Automatic Option storage and protected-value rules before Reset, Import/Export, and migrations.
7. Complete CSS rule contracts and Asset Storage before Dynamic CSS output and its cache lifecycle.
8. Complete the core Panel APIs before the interactive documentation generator and complete examples.

Do not bypass a dependency by writing a second implementation for a later feature. If an API needs to change, update `TDD.md`, `App-Flow.md`, and affected examples before continuing.

## 6. Verification Strategy by Phase

### Phase 1
- Verify PHP 7.4 syntax and autoloading.
- Verify repeated `Init.php` loading does not duplicate hooks or registry entries.
- Verify duplicate Panel names are diagnosed rather than overwritten.

### Phase 2
- Test each Component contract and default/value behavior.
- Test Sanitization and Validation independently.
- Test nested Components and nested Repeater UUID paths.
- Run shared Condition fixtures against JavaScript and PHP evaluators.
- Test asset de-duplication, version conflict handling, and lazy initialization.

### Phase 3

The [mixed Panel integration and browser checks](tests/panel) run through `tests/core/run.py`. The [test matrix](TEST_MATRIX.md) records the executed gate.

- Test Automatic and Custom Pages in the same Panel document.
- Verify there is exactly one outer form and one Panel-wide submission.
- Verify inactive Page controls remain submitted.
- Verify only Automatic Page data enters Component submission processing and Option storage.
- Verify Custom callbacks read raw request data and own all Custom persistence.
- Verify a failure in one Page does not block successful Pages and that results identify each Page.
- Verify Automatic Reset follows defaults and Custom Reset remains Client-owned.

### Phase 4

The [WordPress feature fixtures](tests/features), [HTTP and browser tests](tests/panel) and [verification matrix](TEST_MATRIX.md) cover this gate.

- Test language fallback/independence and Multisite isolation.
- Test migration success, missing migration, failure, and newer-schema behavior.
- Test Import Preview, metadata, partial compatibility skips, backup metadata, URL conversion preview, and rollback.
- Test CSS aggregation, type-aware output, minification, site/language path isolation, and no initial empty CSS generation.

### Phase 5
- Verify new Form/Meta Box consumers can reuse Component Registry, Schema, Renderer, Conditions, and Assets without depending on Panel storage.
- Verify documentation examples follow the canonical API contracts.

## 7. Delivery Rules

- Implement one phase at a time in the specified order.
- Keep all public APIs and examples synchronized with `TDD.md`.
- Keep runtime and UI sequences synchronized with `App-Flow.md`.
- Keep product requirements synchronized with `TRD.md`.
- Do not silently reinterpret or relax any requirement. If a WordPress/PHP limitation blocks a requirement, document the exact limitation and propose the smallest compatible alternative before changing the design.
