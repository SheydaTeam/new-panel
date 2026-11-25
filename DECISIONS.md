# Decisions

## DEC-001 - Specification source locations

- **Document reference:** Prompt 0; repository specification authority
- **Exact issue:** The repository does not contain root-level `TRD.md`, `App-Flow.md`, `TDD.md`, or `Implementation-Plan.md`. It contains their full text under `.github/instructions/*.instructions.md`.
- **Available choices:** Treat the instruction files as the authority, copy them to canonical root filenames, or move/rename them.
- **Selected resolution:** Treat the existing instruction files as the canonical repository copies for this audit and tracking setup. Do not duplicate or rename them during bootstrap.
- **Rationale:** The instruction files contain the coordinated specifications and are already tracked. Copying or renaming them would create duplicate authority or unrelated churn.
- **Affected files:** `IMPLEMENTATION_STATUS.md`, `REQUIREMENTS_TRACEABILITY.md`, `TEST_MATRIX.md`, `.github/copilot-instructions.md`

## DEC-002 - No detected specification contradiction

- **Document reference:** TRD 1-6; App-Flow 2-12; TDD 3-25; Implementation-Plan 2-7
- **Exact issue:** No real contradiction requiring a design deviation was found in the coordinated documents.
- **Available choices:** Invent a reconciliation or preserve the documented requirements.
- **Selected resolution:** Preserve all documented requirements and treat implementation as blocked only by missing code/tooling, not by an ambiguous architecture.
- **Rationale:** The documents consistently mandate the namespace, page type split, shared engine/form, concrete Option storage, phase order, and no Service Container/StorageInterface.
- **Affected files:** None; applies to all implementation work

## DEC-003 - Phase 1 standalone engine scope

- **Document reference:** TDD 18; Implementation-Plan 3.1 Phase 1
- **Exact issue:** Phase 1 requires the global registry and a Component engine foundation, but Component-specific behavior belongs in Phase 2.
- **Available choices:** Implement a complete first Component now or provide only the Phase 1 rendering contract.
- **Selected resolution:** Added a registry-backed standalone engine foundation that accepts registered Component classes and normalizes base arguments. No Component-specific implementation was added in Phase 1.
- **Rationale:** This preserves the dependency order: the registry and engine entry point exist, while schemas, rendering types, sanitization, and assets remain Phase 2 work.
- **Affected files:** `Components/ComponentEngine.php`, `Panel/Panel.php`

## DEC-004 - Local third-party Component libraries

- **Document reference:** TDD 10.10-10.11, 13.6, 13.10-13.11, 13.17-13.20
- **Exact issue:** The repository has Select2 and draft JavaScript only. It does not contain local copies of the referenced Coloris, Persian Datepicker, Swapy, Ace, Dropzone, or jQuery UI libraries.
- **Available choices:** Vendor external/CDN dependencies contrary to the specification, download and locally vendor dependencies, or remain blocked.
- **Selected resolution:** Added local distributables for Coloris, Persian Datepicker, Ace, Swapy, Dropzone, and jQuery UI under `assets/libs/vendor`, with package license files where available. Runtime/browser lifecycle integration remains pending.
- **Rationale:** TRD/TDD prohibit external runtime dependencies and require local bundled assets.
- **Affected files:** `Core/Application.php`, `assets/js/backend/*`, `Components/BuiltInComponents.php`, future asset records

## DEC-005 - Update subsystem integration boundary

- **Document reference:** TDD 9.2-9.4
- **Exact issue:** TDD defers the detailed Panel Update file layout and expressly prohibits inventing an Update convention.
- **Available choices:** Invent a file convention or provide the documented integration point only.
- **Selected resolution:** Implemented `UpdateManager` as an explicit in-memory migration registration/discovery API and `MigrationManager` integration. No update-file filesystem convention was invented.
- **Rationale:** This satisfies the known integration contract while deferring file-layout details that the specification does not provide.
- **Affected files:** `Panel/Update/UpdateManager.php`, `Panel/Migration/MigrationManager.php`, `Panel/Panel.php`

## DEC-006 - Phase 5 scoped foundations

- **Document reference:** TRD 2.14; TDD 18-19
- **Exact issue:** The specifications permit standalone Components and future Form/Meta Box integrations but do not fully specify Dynamic Tags or WP-CLI products.
- **Available choices:** Invent full speculative features or implement only reusable foundations.
- **Selected resolution:** Implemented standalone rendering, an independent Form foundation, extension/Dynamic Tag registries, Meta Box context, Debug, and Documentation. Left WP-CLI commands unimplemented and documented as an explicit future integration boundary.
- **Rationale:** This follows scope control and reuses the existing Engine without adding speculative persistence or service/container architecture.
- **Affected files:** `Form/`, `Extensions/`, `DynamicTags/`, `MetaBox/`, `Debug/`, `Documentation/`, `WPCLI/README.md`
