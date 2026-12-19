# Implementation Plan: Contacts, Deals & Sales Pipeline Management

**Branch**: `001-contacts-deals-pipeline` | **Date**: 2026-12-16 | **Spec**: [spec.md](./spec.md)

**Note**: This template is filled in by the `/speckit-plan` command; its definition describes the execution workflow.

## Summary

A multi-tenant CRM feature letting a sales team manage Contacts, link them to Deals, and track
Deals through a Sales Pipeline of stages (spec.md User Stories 1–3). Built as a full-stack web
application per explicit user direction: a Laravel 13 (PHP 8.3+) JSON API backend on PostgreSQL
with Redis for cache/session/queue, and a Vue 3 + TypeScript single-page application frontend
talking to that API via Sanctum SPA session auth. Every tenant-scoped table carries an
`organization_id` and is filtered by a global Eloquent scope, satisfying the multi-tenant
isolation decided in the Clarifications session (FR-014, FR-015).

## Technical Context

**Language/Version**: PHP 8.3+ (backend, Laravel 13 minimum); TypeScript / Node.js 20+ LTS (frontend tooling)

**Primary Dependencies**: Laravel 13, Laravel Sanctum (SPA auth); Vue 3 (Composition API), Vite, Pinia, Vue Router

**Storage**: PostgreSQL 16+ (primary datastore, shared schema with `organization_id` tenant scoping); Redis 7+ (cache store, session store, queue connection)

**Testing**: Pest (PHP, backend unit/feature/contract tests); Vitest + Vue Testing Library (frontend)

**Target Platform**: Linux server (API + queue worker, containerized); modern evergreen browsers (SPA)

**Project Type**: Web application — separate backend (Laravel API) and frontend (Vue SPA) per explicit user instruction

**Performance Goals**: Contact search returns in <5s over 10k+ records per organization (spec.md SC-002); pipeline board view loads in a single request (SC-003)

**Constraints**: Full multi-tenant data isolation enforced at the query layer, not just the UI (FR-014); every mutation to a Contact or Deal MUST produce an audit log entry (FR-012, Constitution Principle V); audit writes MUST NOT add latency to the request path (handled via Redis-backed queue, research.md)

**Scale/Scope**: Multiple organizations (tenants), each with up to 10k+ contacts and a proportional number of deals; 3 user stories / 15 functional requirements as scoped in spec.md

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Status |
|---|---|---|
| I. Data Integrity & Privacy First | Laravel Form Requests validate every write before persistence; destructive deletes blocked while open deals exist (FR-008) or audited otherwise; PII (email, phone, notes) never written to application logs; `OrganizationScope` enforces authorization at the data-access layer, not just the UI. | PASS |
| II. Test-First Development | Pest feature tests for every endpoint and business rule (duplicate-email warning, deletion block, stage transitions, tenant isolation) are written before the corresponding controller/model code; Vitest tests for any Vue component with logic/state. | PASS |
| III. Contract-Driven Integrations | Three versioned OpenAPI 3.0 contracts (`contracts/contacts.openapi.yaml`, `deals.openapi.yaml`, `pipelines.openapi.yaml`) under `/api/v1`, each with contract tests written against them before implementation. | PASS |
| IV. Simplicity & Incremental Delivery | Single shared PostgreSQL database with `organization_id` scoping chosen over per-tenant database/schema (research.md); one Laravel API + one Vue SPA — no microservices or extra services beyond what "full-stack with a Vue frontend" requires; the 3 user stories remain independently deliverable slices. | PASS |
| V. Observability & Auditability | Dedicated `audit_log_entries` table, written via model observers for every create/update/delete/stage-change on Contact and Deal, each entry carrying who/what/when/before/after (FR-012). | PASS |

No violations. Complexity Tracking table below is not needed.

**Post-Phase 1 re-check**: data-model.md, contracts/, and quickstart.md (below) introduce no new
services, dependencies, or abstractions beyond what Technical Context already lists. All five
principles remain PASS after design.

## Project Structure

### Documentation (this feature)

```text
specs/[###-feature]/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
└── tasks.md             # Phase 2 output (/speckit-tasks command - NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
backend/
├── app/
│   ├── Models/              # Organization, User, Contact, Deal, Pipeline, Stage,
│   │                         # StageTransition, AuditLogEntry
│   ├── Scopes/               # OrganizationScope (global scope, FR-014/FR-015)
│   ├── Observers/            # Audit-log-writing observers on Contact/Deal/Deal-stage
│   ├── Http/
│   │   ├── Controllers/Api/V1/   # ContactController, DealController, PipelineController
│   │   ├── Requests/              # Form Request validation per endpoint
│   │   └── Resources/             # JSON:API resource transformers matching contracts/
│   ├── Policies/              # ContactPolicy, DealPolicy (org-scoped authorization)
│   └── Jobs/                  # WriteAuditLogEntry (queued, Redis)
├── database/
│   ├── migrations/
│   └── seeders/               # Default Organization + Pipeline + Stages seeder
├── routes/
│   └── api.php                # /api/v1/... routes matching contracts/
└── tests/
    ├── Feature/                # Contract + acceptance-scenario tests (Pest)
    └── Unit/                   # Model/business-rule tests (Pest)

frontend/
├── src/
│   ├── components/            # ContactForm, DealForm, PipelineBoard, StageColumn, ...
│   ├── views/                 # ContactsView, ContactDetailView, DealsView, PipelineView
│   ├── stores/                 # Pinia: auth, contacts, deals, pipeline
│   ├── router/
│   ├── api/                    # Typed API client generated/hand-written from contracts/
│   └── types/                  # TypeScript types mirroring contracts/*.openapi.yaml schemas
└── tests/
    ├── unit/                    # Vitest component/store tests
    └── e2e/                     # End-to-end runs of the quickstart.md scenarios
```

**Structure Decision**: Web application structure (Option 2) — a `backend/` Laravel API and a
`frontend/` Vue SPA, as explicitly requested by the user ("full-stack," Laravel backend, Vue
frontend). No single-project or mobile+API structure applies.

## Complexity Tracking

> **Fill ONLY if Constitution Check has violations that must be justified**

No violations — not applicable.
