# Quickstart: Contacts, Deals & Sales Pipeline Management

Validates the feature end-to-end against the acceptance scenarios in [spec.md](./spec.md), using
the stack decided in [research.md](./research.md): Laravel 13 (PHP 8.3+) API backend, PostgreSQL,
Redis, Vue 3 SPA frontend.

## Prerequisites

- PHP 8.3+, Composer
- Node.js 20+ LTS, npm (or pnpm)
- PostgreSQL 16+ running locally (or via Docker)
- Redis 7+ running locally (or via Docker)
- `backend/.env` configured with `DB_CONNECTION=pgsql`, `CACHE_STORE=redis`,
  `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`, and `SANCTUM_STATEFUL_DOMAINS` including the
  frontend's dev origin

## Setup

```bash
# Backend
cd backend
composer install
php artisan migrate --seed   # seeds a default Organization, User, and default Pipeline/Stages
php artisan queue:work &     # processes queued audit-log writes (research.md)
php artisan serve

# Frontend
cd frontend
npm install
npm run dev
```

## Validation scenarios

Each scenario below maps directly to an acceptance scenario in spec.md and should be run as an
automated feature/contract test (Constitution Principle II: test-first) before being exercised
manually.

### 1. Manage Contacts (User Story 1 — P1)

1. Log in as the seeded user.
2. `POST /api/v1/contacts` with `full_name`, `email`, `phone`, `company_name` → expect `201` and
   the new contact visible in `GET /api/v1/contacts`.
3. `PATCH /api/v1/contacts/{id}` to change `phone` → expect `200` with the updated value.
4. `POST /api/v1/contacts` again with the same `email` → expect `409 DuplicateWarning` before any
   record is created; resubmit with `confirm_duplicate: true` → expect `201`.
5. `DELETE /api/v1/contacts/{id}` on a contact with no deals → expect `204` and it no longer
   appears in `GET /api/v1/contacts`.

**Expected outcome**: all steps match FR-001–FR-004 and acceptance scenarios 1–4 of User Story 1.

### 2. Manage Deals (User Story 2 — P2)

1. `POST /api/v1/deals` linked to the contact created above, with `value`, `currency`,
   `expected_close_date`, `pipeline_id`, `stage_id` → expect `201`.
2. `PATCH /api/v1/deals/{id}` to change `value` → expect `200` with updated figure.
3. `POST /api/v1/deals/{id}/outcome` with `outcome: won` → expect `200`; subsequent
   `GET /api/v1/pipelines/{id}/board` excludes this deal from open totals.
4. Attempt `DELETE /api/v1/contacts/{id}` on a contact with a still-open deal → expect
   `409 BlockedDeletion` listing the open deal id.

**Expected outcome**: matches FR-005–FR-008 and acceptance scenarios 1–4 of User Story 2.

### 3. Visualize & Manage the Pipeline (User Story 3 — P3)

1. Create two deals in different stages (or use seeded ones).
2. `GET /api/v1/pipelines/{id}/board` → expect every stage listed (including empty ones), each
   with `deal_count` and `total_value`.
3. `POST /api/v1/deals/{id}/stage` to move a deal from "Qualified" to "Proposal" → expect `200`,
   and the board view now reflects the new grouping.
4. `GET /api/v1/deals/{id}` → expect `stage_transitions` to include the move just made, with the
   acting user and timestamp.

**Expected outcome**: matches FR-009–FR-011 and acceptance scenarios 1–3 of User Story 3.

### 4. Multi-tenant isolation (Clarifications session 2026-12-16; FR-014, FR-015)

1. Seed a second Organization with its own user and contact.
2. Log in as the first organization's user; `GET /api/v1/contacts/{second_org_contact_id}` →
   expect `404`, not `403` or any payload revealing the record exists.
3. Attempt to create a Deal referencing the second organization's contact id as `contact_ids` →
   expect `422`/`404`, never a successful link across organizations.

**Expected outcome**: matches FR-014, FR-015, the cross-tenant Edge Case, and SC-007.

### 5. Audit trail (FR-012, Constitution Principle V)

1. After steps 1–4 above, query the `audit_log_entries` table (or an internal admin endpoint, if
   built) scoped to the first organization.
2. Confirm an entry exists for every create, update, delete, and stage-change action performed,
   each with a non-null `acting_user_id` and `created_at`.

**Expected outcome**: matches SC-005 (100% of changes traceable).

## Out of scope for this quickstart

Bulk import/export, non-default pipeline configuration, and third-party integrations are out of
scope per spec.md → Assumptions, and are not exercised here.
