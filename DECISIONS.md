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
