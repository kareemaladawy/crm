<!--
Sync Impact Report
==================
Version change: [TEMPLATE] → 1.0.0 (initial ratification)
Modified principles: n/a (first adoption; all principles newly defined)
Added sections:
  - Core Principles (5 principles: Data Integrity & Privacy First, Test-First Development,
    Contract-Driven Integrations, Simplicity & Incremental Delivery, Observability & Auditability)
  - Security & Compliance Requirements
  - Development Workflow & Quality Gates
  - Governance
Removed sections: none (placeholders only)
Templates requiring updates:
  - .specify/templates/plan-template.md ⚠ pending manual review (verify Constitution Check
    section references these principle names)
  - .specify/templates/spec-template.md ⚠ pending manual review (no direct principle refs found)
  - .specify/templates/tasks-template.md ⚠ pending manual review (no direct principle refs found)
Follow-up TODOs:
  - TODO(RATIFICATION_DATE): confirmed as today's date (2026-12-16) since this is the initial
    adoption and no earlier ratification date was supplied by the user.
-->

# CRM Constitution

## Core Principles

### I. Data Integrity & Privacy First
Customer data (contacts, deals, communications, notes) is the product's core asset and MUST be
treated as such. Every write path MUST validate input before persisting; destructive operations
(delete, merge, bulk update) MUST be reversible or MUST write an audit record before taking
effect. Personally identifiable information (PII) MUST be identified explicitly in data models
and MUST NOT be logged, exported, or surfaced in error messages in plaintext. Access to customer
records MUST be scoped to authenticated, authorized users; there is no "trusted internal" bypass.

Rationale: A CRM's entire value depends on the accuracy and trustworthiness of its data. Silent
corruption or leakage of customer data is a business-ending failure mode, not a bug to triage
later.

### II. Test-First Development (NON-NEGOTIABLE)
Tests MUST be written before implementation for every feature and bug fix: a failing test MUST
exist and be reviewed before the corresponding code is written (Red-Green-Refactor). This applies
to business logic (pipeline/stage transitions, deduplication, permissions) without exception.
Pure UI styling and static content MAY be exempted, but any component with conditional logic or
state MUST have tests.

Rationale: CRM logic (sales stages, ownership rules, data merging) is easy to get subtly wrong in
ways that corrupt customer data silently. Test-first is the cheapest way to catch that before it
ships.

### III. Contract-Driven Integrations
Every integration point — internal API consumed by the frontend, webhook received from or sent to
a third party (email, calendar, billing, telephony), and every shared data schema — MUST have an
explicit, versioned contract (schema or API spec) and an automated contract test. Breaking changes
to a contract MUST bump its version and MUST NOT silently alter behavior for existing consumers.

Rationale: CRMs are integration hubs by nature. Unversioned, untested contracts are the most
common source of production incidents when a third party or internal consumer changes behavior
out of step with the rest of the system.

### IV. Simplicity & Incremental Delivery
Start with the simplest design that satisfies the current, explicit requirement (YAGNI). New
abstractions, services, or configuration options MUST be justified by a current need, not a
speculative future one. Features MUST be delivered in small, independently reviewable increments
rather than large, all-at-once changes.

Rationale: Premature abstraction and oversized changes are harder to review for the data-integrity
and security properties this project depends on, and slow the team down more than they speed it
up.

### V. Observability & Auditability
Every user-visible action that changes customer data (create, update, delete, merge, stage
change, assignment) MUST emit a structured, queryable audit log entry recording who, what, when,
and before/after state where feasible. System errors MUST be logged with enough structured
context (request id, user id, entity id) to diagnose without reproducing locally.

Rationale: Sales and support teams routinely need to answer "who changed this and when," and
engineers need to diagnose data issues after the fact; both require logging designed in from the
start, not bolted on after an incident.

## Security & Compliance Requirements

All customer data MUST be encrypted in transit (TLS) and at rest. Authentication MUST use
industry-standard mechanisms (no custom-rolled crypto or session schemes). Authorization MUST be
enforced at the data-access layer, not only in the UI. Secrets (API keys, credentials, tokens)
MUST NOT be committed to source control; this is why `.claude/` and other agent-local folders
containing credentials MUST be added to `.gitignore` before the first commit. Any export of
customer data (CSV, API, backup) MUST go through a path that respects the same authorization
rules as interactive access.

## Development Workflow & Quality Gates

Every change MUST go through code review before merging; the reviewer MUST explicitly confirm
Principles I–III are satisfied (data integrity, tests present, contracts versioned) as part of
that review. Automated tests MUST pass in CI before merge; there is no "merge now, fix tests
later" exception. Any deviation from a principle in this constitution MUST be called out
explicitly in the change description with a stated reason, not silently introduced.

## Governance

This constitution supersedes all other project practices and documentation where they conflict.
Amendments require: (1) a documented rationale for the change, (2) an explicit version bump
following the semantic versioning policy below, and (3) review of dependent templates
(`plan-template.md`, `spec-template.md`, `tasks-template.md`) for needed updates in the same
change.

Versioning policy: MAJOR for backward-incompatible governance changes or principle removals/
redefinitions; MINOR for a new principle or materially expanded guidance; PATCH for clarifications,
wording, or typo fixes that do not change normative meaning.

Compliance review: every `/speckit-plan` run MUST include a Constitution Check step verifying the
proposed design against the principles above before implementation tasks are generated. Complexity
that cannot be justified against Principle IV MUST be simplified or explicitly flagged for the
user's approval before proceeding.

**Version**: 1.0.0 | **Ratified**: 2026-12-16 | **Last Amended**: 2026-12-16
