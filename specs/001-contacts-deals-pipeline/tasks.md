---

description: "Task list for Contacts, Deals & Sales Pipeline Management"
---

# Tasks: Contacts, Deals & Sales Pipeline Management

**Input**: Design documents from `specs/001-contacts-deals-pipeline/`
**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md

**Tests**: Included and REQUIRED — Constitution Principle II (Test-First Development) is
non-negotiable for all business logic in this project; tests are written before the
implementation task they validate.

**Organization**: Tasks are grouped by user story (spec.md: US1 Manage Contacts, US2 Manage
Deals, US3 Visualize & Manage the Sales Pipeline) to enable independent implementation and
testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1, US2, US3)
- Field constraints come from `data-model.md`; tasks below cite the exact `Entity.field` they
  implement rather than restating the constraint

## Path Conventions

Web application structure per plan.md: `backend/` (Laravel 13 API) and `frontend/` (Vue 3 SPA).

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Project initialization and basic structure

- [X] T001 Create `backend/` and `frontend/` top-level directories per plan.md Project Structure
- [X] T002 [P] Initialize Laravel 13 project in `backend/` (PHP 8.3+) via Composer per research.md "Laravel version" decision
- [X] T003 [P] Initialize Vue 3 + TypeScript + Vite project in `frontend/` per research.md "Frontend stack details" decision
- [X] T004 [P] Configure `backend/.env.example` with `DB_CONNECTION=pgsql`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis` per quickstart.md Prerequisites
- [X] T005 [P] Configure backend linting (Laravel Pint) in `backend/pint.json` and frontend linting/formatting (ESLint + Prettier) in `frontend/eslint.config.js` (flat config; `.eslintrc.cjs` is unsupported by the installed ESLint 10)
- [X] T006 [P] Install and configure Pest in `backend/tests/Pest.php` and Vitest in `frontend/vitest.config.ts` per research.md "Testing frameworks" decision

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core infrastructure that MUST be complete before ANY user story can be implemented

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T007 Create `organizations` migration in `backend/database/migrations/` for `Organization.id`, `Organization.name` per data-model.md Organization
- [X] T008 Create `users` table migration/adjustment in `backend/database/migrations/` adding `User.organization_id` (required, immutable after creation) per data-model.md User
- [X] T009 [P] Create `Organization` model in `backend/app/Models/Organization.php`
- [X] T010 [P] Create `User` model in `backend/app/Models/User.php` enforcing `User.email` uniqueness globally per data-model.md User
- [X] T011 Create `OrganizationScope` global scope in `backend/app/Scopes/OrganizationScope.php` implementing the multi-tenant isolation decided in research.md (FR-014, FR-015); cross-tenant lookups resolve as not-found
- [X] T012 Configure Laravel Sanctum SPA (cookie) authentication in `backend/config/sanctum.php` and `backend/routes/web.php` per research.md "Authentication for the Vue SPA" decision
- [X] T013 Create `pipelines` migration in `backend/database/migrations/` for `Pipeline.organization_id`, `Pipeline.name` per data-model.md Pipeline
- [X] T014 Create `stages` migration in `backend/database/migrations/` for `Stage.pipeline_id`, `Stage.name`, `Stage.sort_order` (unique within `pipeline_id`) per data-model.md Stage
- [X] T015 [P] Create `Pipeline` model in `backend/app/Models/Pipeline.php` applying `OrganizationScope`
- [X] T016 [P] Create `Stage` model in `backend/app/Models/Stage.php`
- [X] T017 Create `DefaultPipelineSeeder` in `backend/database/seeders/DefaultPipelineSeeder.php` seeding one default Pipeline with the 7 default Stages (New, Contacted, Qualified, Proposal, Negotiation, Won, Lost) per data-model.md Stage "Default seeded stages" and FR-009, triggered on organization creation
- [X] T018 Create `audit_log_entries` migration in `backend/database/migrations/` for `AuditLogEntry.organization_id`, `AuditLogEntry.entity_type`, `AuditLogEntry.entity_id`, `AuditLogEntry.acting_user_id`, `AuditLogEntry.action`, `AuditLogEntry.before_state`, `AuditLogEntry.after_state` per data-model.md Audit Log Entry
- [X] T019 [P] Create `AuditLogEntry` model in `backend/app/Models/AuditLogEntry.php` (append-only)
- [X] T020 Create `WriteAuditLogEntry` queued job in `backend/app/Jobs/WriteAuditLogEntry.php`, dispatched on the Redis queue connection per research.md "Caching and queue backend" decision, so audit writes stay off the request path
- [X] T021 Configure `backend/routes/api.php` with an `/api/v1` route group behind the `auth:sanctum` middleware
- [X] T022 [P] Scaffold frontend `auth` Pinia store in `frontend/src/stores/auth.ts` and router with an authenticated-route guard in `frontend/src/router/index.ts`

**Checkpoint**: Foundation ready — user story implementation can now begin.

---

## Phase 3: User Story 1 - Manage Contacts (Priority: P1) 🎯 MVP

**Goal**: A user can create, view, edit, delete, and search contact records, with a duplicate-email
warning (spec.md User Story 1).

**Independent Test**: Create a contact with name/email/phone/company, find it via search, edit a
field, delete it — all without any Deal or Pipeline functionality existing yet.

### Tests for User Story 1 ⚠️

> Write these tests FIRST; confirm they FAIL before starting implementation (Constitution Principle II).

- [X] T023 [P] [US1] Contract test for `GET /api/v1/contacts` and `POST /api/v1/contacts` in `backend/tests/Feature/ContactListCreateTest.php` per `contracts/contacts.openapi.yaml`
- [X] T024 [P] [US1] Contract test for `GET/PATCH/DELETE /api/v1/contacts/{id}` in `backend/tests/Feature/ContactDetailTest.php` per `contracts/contacts.openapi.yaml`
- [X] T025 [P] [US1] Feature test for the duplicate-email warning and `confirm_duplicate` override (FR-004) in `backend/tests/Feature/ContactDuplicateEmailTest.php`
- [X] T026 [P] [US1] Feature test for cross-organization contact access returning 404 (FR-014) in `backend/tests/Feature/ContactTenantIsolationTest.php`
- [X] T027 [P] [US1] Unit test for Contact audit logging on create/update/delete (FR-012) in `backend/tests/Unit/ContactAuditObserverTest.php`

### Implementation for User Story 1

- [X] T028 [US1] Create `contacts` migration in `backend/database/migrations/` for `Contact.organization_id`, `Contact.full_name`, `Contact.email`, `Contact.phone`, `Contact.company_name` (required) and `Contact.job_title`, `Contact.notes` (optional), `Contact.owner_id` per data-model.md Contact
- [X] T029 [US1] Create `Contact` model in `backend/app/Models/Contact.php` applying `OrganizationScope` and a `belongsToMany` Deal relationship via the future `deal_contact` pivot per data-model.md Contact relationships
- [X] T030 [US1] Create `ContactPolicy` in `backend/app/Policies/ContactPolicy.php` enforcing organization-scoped authorization
- [X] T031 [US1] Create `StoreContactRequest` and `UpdateContactRequest` in `backend/app/Http/Requests/` validating `Contact.full_name`, `Contact.email`, `Contact.phone`, `Contact.company_name` as required and `Contact.job_title`, `Contact.notes` as optional per data-model.md Contact
- [X] T032 [US1] Create `ContactResource` in `backend/app/Http/Resources/ContactResource.php` matching the `Contact` schema in `contracts/contacts.openapi.yaml`
- [X] T033 [US1] Create `ContactObserver` in `backend/app/Observers/ContactObserver.php` dispatching `WriteAuditLogEntry` (T020) on created/updated/deleted (FR-012)
- [X] T034 [US1] Implement `ContactController@index/store/show/update/destroy` in `backend/app/Http/Controllers/Api/V1/ContactController.php`, including the duplicate-email 409 response (FR-004); leave a `// TODO(US2)` marker where the open-deal deletion block (FR-008) will be wired in T054
- [X] T035 [US1] Register `/api/v1/contacts` routes in `backend/routes/api.php` matching `contracts/contacts.openapi.yaml`
- [X] T036 [P] [US1] Create frontend Contact TypeScript types in `frontend/src/types/contact.ts` mirroring the `Contact`/`ContactInput` schemas in `contracts/contacts.openapi.yaml`
- [X] T037 [P] [US1] Create frontend `contacts` Pinia store in `frontend/src/stores/contacts.ts` (list, search, create, update, delete, duplicate-warning handling)
- [X] T038 [US1] Create `ContactsView.vue` and `ContactForm.vue` in `frontend/src/views/` and `frontend/src/components/` implementing create/search/edit/delete per spec.md User Story 1 acceptance scenarios

**Checkpoint**: User Story 1 is fully functional and independently testable.

---

## Phase 4: User Story 2 - Manage Deals (Priority: P2)

**Goal**: A user can create a deal linked to one or more contacts, edit it, and mark it Won/Lost
(spec.md User Story 2).

**Independent Test**: Create a deal linked to an existing contact, set value/close date, edit
those fields, mark it Won, and confirm a contact with an open deal cannot be deleted — independent
of any pipeline-board visualization.

### Tests for User Story 2 ⚠️

- [X] T039 [P] [US2] Contract test for `GET /api/v1/deals` and `POST /api/v1/deals` in `backend/tests/Feature/DealListCreateTest.php` per `contracts/deals.openapi.yaml`
- [X] T040 [P] [US2] Contract test for `GET/PATCH/DELETE /api/v1/deals/{id}` in `backend/tests/Feature/DealDetailTest.php`
- [X] T041 [P] [US2] Contract test for `POST /api/v1/deals/{id}/outcome` covering won/lost and the `confirm_reopen` guard (FR-007, spec.md Edge Cases) in `backend/tests/Feature/DealOutcomeTest.php`
- [X] T042 [P] [US2] Feature test that deleting a contact with an open deal is blocked (FR-008) in `backend/tests/Feature/ContactDeletionBlockedByOpenDealTest.php`
- [X] T043 [P] [US2] Feature test that deal creation requires at least one contact id (FR-005) in `backend/tests/Feature/DealRequiresContactTest.php`
- [X] T044 [P] [US2] Feature test for cross-organization deal access returning 404 (FR-014) in `backend/tests/Feature/DealTenantIsolationTest.php`
- [X] T045 [P] [US2] Unit test for Deal audit logging on create/update/delete (FR-012) in `backend/tests/Unit/DealAuditObserverTest.php`

### Implementation for User Story 2

- [X] T046 [US2] Create `deals` migration in `backend/database/migrations/` for `Deal.organization_id`, `Deal.name`, `Deal.value`, `Deal.currency`, `Deal.expected_close_date`, `Deal.pipeline_id`, `Deal.stage_id`, `Deal.outcome` (default `open`), `Deal.owner_id` per data-model.md Deal
- [X] T047 [US2] Create `deal_contact` pivot migration in `backend/database/migrations/` per data-model.md Deal relationships (many-to-many; "at least one contact" is enforced at the application layer, not a DB constraint)
- [X] T048 [US2] Create `Deal` model in `backend/app/Models/Deal.php` applying `OrganizationScope`, `belongsToMany` Contact, `belongsTo` Pipeline/Stage, `hasMany` StageTransition
- [X] T049 [US2] Create `DealPolicy` in `backend/app/Policies/DealPolicy.php`
- [X] T050 [US2] Create `StoreDealRequest`/`UpdateDealRequest` in `backend/app/Http/Requests/` validating `Deal.value` (>= 0), `Deal.currency` (ISO 4217), `Deal.expected_close_date`, and `contact_ids` (min 1) per data-model.md Deal and `contracts/deals.openapi.yaml` DealInput
- [X] T051 [US2] Create `DealResource` and `DealDetailResource` in `backend/app/Http/Resources/` matching `contracts/deals.openapi.yaml`
- [X] T052 [US2] Create `DealObserver` in `backend/app/Observers/DealObserver.php` dispatching `WriteAuditLogEntry` (T020) on created/updated/deleted, and writing the deal's initial Stage Transition (`StageTransition.from_stage_id` = null) per data-model.md Stage Transition
- [X] T053 [US2] Implement `DealController@index/store/show/update/destroy/outcome` in `backend/app/Http/Controllers/Api/V1/DealController.php`, including the `confirm_reopen` guard on a won/lost → open transition (FR-007)
- [X] T054 [US2] Wire the open-deal deletion block (FR-008) into `ContactController@destroy` in `backend/app/Http/Controllers/Api/V1/ContactController.php`, replacing the `// TODO(US2)` marker from T034
- [X] T055 [US2] Register `/api/v1/deals` routes in `backend/routes/api.php` matching `contracts/deals.openapi.yaml`
- [X] T056 [P] [US2] Create frontend Deal TypeScript types in `frontend/src/types/deal.ts` mirroring `contracts/deals.openapi.yaml`
- [X] T057 [P] [US2] Create frontend `deals` Pinia store in `frontend/src/stores/deals.ts`
- [X] T058 [US2] Create `DealsView.vue` and `DealForm.vue` in `frontend/src/views/` and `frontend/src/components/` implementing create/edit/mark-outcome per spec.md User Story 2 acceptance scenarios

**Checkpoint**: User Stories 1 AND 2 both work independently.

---

## Phase 5: User Story 3 - Visualize & Manage the Sales Pipeline (Priority: P3)

**Goal**: A user can view open deals grouped by stage with totals, and move a deal between stages
(spec.md User Story 3).

**Independent Test**: With existing deals in different stages, open the pipeline board, move one
deal to another stage, and confirm the move appears in the board and in that deal's history.

### Tests for User Story 3 ⚠️

- [X] T059 [P] [US3] Contract test for `GET /api/v1/pipelines` and `GET /api/v1/pipelines/{id}/board` in `backend/tests/Feature/PipelineBoardTest.php` per `contracts/pipelines.openapi.yaml` and FR-011
- [X] T060 [P] [US3] Contract test for `POST /api/v1/deals/{id}/stage` in `backend/tests/Feature/DealStageMoveTest.php` per FR-010
- [X] T061 [P] [US3] Feature test that a stage with zero deals still appears in the board view (spec.md Edge Cases) in `backend/tests/Feature/PipelineEmptyStageTest.php`
- [X] T062 [P] [US3] Feature test that a deal's full stage-transition history is returned in order (spec.md User Story 3 acceptance scenario 3) in `backend/tests/Feature/DealStageHistoryTest.php`

### Implementation for User Story 3

- [X] T063 [US3] Create `stage_transitions` migration in `backend/database/migrations/` for `StageTransition.deal_id`, `StageTransition.from_stage_id` (nullable), `StageTransition.to_stage_id`, `StageTransition.acting_user_id`, `StageTransition.transitioned_at` per data-model.md Stage Transition
- [X] T064 [US3] Create `StageTransition` model in `backend/app/Models/StageTransition.php` (append-only, `belongsTo` Deal)
- [X] T065 [US3] Implement `PipelineController@index/board` in `backend/app/Http/Controllers/Api/V1/PipelineController.php` computing per-stage `deal_count`/`total_value`, including empty stages (FR-011, SC-003)
- [X] T066 [US3] Implement `DealController@moveStage` in `backend/app/Http/Controllers/Api/V1/DealController.php`, validating the target stage belongs to the deal's pipeline, writing a `StageTransition` row, and dispatching `WriteAuditLogEntry` (FR-010)
- [X] T067 [US3] Create `PipelineResource`, `StageResource`, `PipelineBoardResource` in `backend/app/Http/Resources/` matching `contracts/pipelines.openapi.yaml`
- [X] T068 [US3] Register `/api/v1/pipelines` and `/api/v1/deals/{id}/stage` routes in `backend/routes/api.php`
- [X] T069 [P] [US3] Create frontend Pipeline/Stage TypeScript types in `frontend/src/types/pipeline.ts` mirroring `contracts/pipelines.openapi.yaml`
- [X] T070 [P] [US3] Create frontend `pipeline` Pinia store in `frontend/src/stores/pipeline.ts` (board fetch, move-stage action)
- [X] T071 [US3] Create `PipelineView.vue` and `StageColumn.vue` in `frontend/src/views/` and `frontend/src/components/` implementing the stage-grouped board and move interaction per spec.md User Story 3 acceptance scenarios 1–2
- [X] T072 [US3] Add stage-transition history display to the deal detail view in `frontend/src/views/DealsView.vue` (or a new `DealDetailView.vue`) per spec.md User Story 3 acceptance scenario 3

**Checkpoint**: All three user stories are independently functional.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Improvements and validations that span multiple user stories

- [X] T073 [P] Run quickstart.md scenario 4 (multi-tenant isolation) end-to-end against a seeded second Organization, confirming SC-007
- [X] T074 [P] Run quickstart.md scenario 5 (audit trail completeness) against `audit_log_entries`, confirming SC-005
- [X] T075 [P] Add Vitest component tests for `ContactForm.vue`, `DealForm.vue`, `StageColumn.vue` per Constitution Principle II (any component with conditional logic or state must have tests)
- [X] T076 Add database indexes on `Contact.organization_id`, `Deal.organization_id`, `Deal.stage_id` in a follow-up migration in `backend/database/migrations/` to support SC-002/SC-003 performance targets
- [X] T077 [P] Configure structured request logging (request id, user id, entity id) in `backend/config/logging.php`, excluding PII per the constitution's Security & Compliance Requirements
- [X] T078 [P] Write `backend/.env.example` and `frontend/.env.example` reflecting the configuration from T004 and quickstart.md Prerequisites
- [X] T079 Run the full `quickstart.md` validation guide end-to-end across all three user stories
- [X] T080 [P] Cleanup pass: run Pint in `backend/` and `eslint --fix` in `frontend/`, removing any leftover template placeholders

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately.
- **Foundational (Phase 2)**: Depends on Setup completion — BLOCKS all user stories.
- **User Stories (Phase 3–5)**: All depend on Foundational completion.
  - US1 (P1) has no dependency on US2 or US3.
  - US2 (P2) depends on Foundational's default Pipeline/Stage seeding (T017) to assign a deal's
    initial `stage_id`, and completes the deletion-block placeholder left in US1 (T034 → T054),
    but US2's own tests and primary flows do not require US3.
  - US3 (P3) depends on the `Deal`/`Stage` tables existing (from US2) to have anything to
    display on the board; it adds the move/board capability on top without modifying US1 or US2
    behavior.
- **Polish (Phase 6)**: Depends on all three user stories being complete.

### Within Each User Story

- Tests (T023–T027, T039–T045, T059–T062) are written and MUST fail before their corresponding
  implementation tasks begin (Constitution Principle II).
- Migrations/models before requests/policies before controllers/routes before frontend store
  before frontend views, within each story.

### Parallel Opportunities

- Setup tasks T002–T006 can run in parallel.
- Foundational tasks marked [P] (T009, T010, T015, T016, T019, T022) can run in parallel once their
  preceding migration task is done.
- All [P] test tasks within a story can run in parallel with each other.
- Frontend type/store tasks marked [P] within a story can run in parallel with backend
  implementation tasks in the same story, once the relevant contract is stable.

---

## Parallel Example: User Story 1

```bash
# Tests for User Story 1 (run together, all must fail first):
Task: "Contract test for GET/POST /api/v1/contacts in backend/tests/Feature/ContactListCreateTest.php"
Task: "Contract test for GET/PATCH/DELETE /api/v1/contacts/{id} in backend/tests/Feature/ContactDetailTest.php"
Task: "Feature test for duplicate-email warning in backend/tests/Feature/ContactDuplicateEmailTest.php"
Task: "Feature test for tenant isolation on contacts in backend/tests/Feature/ContactTenantIsolationTest.php"
Task: "Unit test for Contact audit logging in backend/tests/Unit/ContactAuditObserverTest.php"

# Frontend scaffolding for User Story 1 (can run alongside backend implementation):
Task: "Create frontend Contact TypeScript types in frontend/src/types/contact.ts"
Task: "Create frontend contacts Pinia store in frontend/src/stores/contacts.ts"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup.
2. Complete Phase 2: Foundational (critical — blocks all stories).
3. Complete Phase 3: User Story 1.
4. **STOP and VALIDATE**: run quickstart.md scenario 1 independently.
5. Deploy/demo if ready — a usable contact book is already real value.

### Incremental Delivery

1. Setup + Foundational → foundation ready.
2. Add User Story 1 → validate → deploy/demo (MVP).
3. Add User Story 2 → validate → deploy/demo.
4. Add User Story 3 → validate → deploy/demo.
5. Polish phase → run the full quickstart.md guide and harden performance/logging.

---

## Notes

- [P] tasks = different files, no unmet dependencies.
- [Story] label maps each task to its user story for traceability back to spec.md.
- Tests are mandatory here (Constitution Principle II), not optional — write and confirm failing
  before implementing.
- Commit after each task or logical group.
- Stop at any checkpoint to validate a story independently before moving on.
