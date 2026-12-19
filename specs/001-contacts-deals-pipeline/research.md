# Research: Contacts, Deals & Sales Pipeline Management

**Input**: Technical Context from [plan.md](./plan.md), feature spec [spec.md](./spec.md),
and explicit stack choice from the user: Laravel (latest, PHP) + PostgreSQL + Redis backend,
Vue.js frontend, full-stack web application.

All items below were explicit user decisions or derived from them; none remained as
`NEEDS CLARIFICATION` after this phase.

## Decision: Laravel version

- **Decision**: Laravel 13 (current latest major as of December 2026), requiring PHP 8.3+.
- **Rationale**: User asked for "the latest version of PHP Laravel framework." Laravel 13 is the
  current major release line; Laravel 12 remains supported but is not latest.
- **Alternatives considered**: Pin to Laravel 12 for a longer support tail — rejected, contradicts
  the explicit "latest version" instruction. Re-verify the exact point release
  (e.g., 13.x.y) at implementation time with `composer show laravel/framework`, since patch
  releases ship frequently.

## Decision: Multi-tenant data isolation strategy

- **Decision**: Single shared PostgreSQL database and schema. Every tenant-scoped table carries an
  `organization_id` foreign key. An Eloquent global scope (`OrganizationScope`), automatically
  applied based on the authenticated user's `organization_id`, filters every query. Cross-tenant
  access attempts (FR-014) resolve as 404, not 403, so existence of another org's record is never
  confirmed.
- **Rationale**: Satisfies FR-014/FR-015 (full isolation, every record auto-scoped) with the
  simplest infrastructure that meets the requirement — one database to migrate, back up, and
  operate. Matches Constitution Principle IV (Simplicity & Incremental Delivery): no operational
  cost of per-tenant provisioning is justified by anything in the current spec.
- **Alternatives considered**:
  - *Database-per-tenant*: strongest isolation, but each new organization requires provisioning a
    new database and running migrations against it — significant operational complexity with no
    requirement in the spec that demands it. Rejected for now; revisit if compliance requirements
    later demand physical separation.
  - *Schema-per-tenant (Postgres schemas)*: a middle ground, but still adds per-tenant migration
    orchestration and connection-switching complexity. Rejected for the same reason.

## Decision: Authentication for the Vue SPA ↔ Laravel API

- **Decision**: Laravel Sanctum, using its SPA (cookie-based) authentication mode.
- **Rationale**: Sanctum's SPA mode is Laravel's own recommended approach for a first-party SPA
  served from a trusted frontend talking to its own Laravel API — avoids building and rotating
  bearer tokens on the client, and CSRF protection comes for free via Sanctum's cookie flow.
  Satisfies the Security & Compliance requirement that authentication use industry-standard
  mechanisms.
- **Alternatives considered**: Laravel Passport (full OAuth2 server) — unnecessary complexity for
  a single first-party frontend, no third-party OAuth clients are in scope. Plain token-based
  Sanctum API tokens — viable, but requires manual token storage/rotation on the client with no
  benefit over cookie-based SPA auth for this use case.

## Decision: Audit logging mechanism

- **Decision**: A dedicated `audit_log_entries` table populated via Eloquent model observers (on
  the Contact, Deal, and StageTransition models), recording entity type/id, organization_id,
  acting user_id, action, timestamp, and a before/after JSON diff.
- **Rationale**: Directly satisfies FR-012 and Constitution Principle V with full control over the
  exact fields required (notably `organization_id`, which generic audit packages do not scope by
  default). Observers hook cleanly into Laravel's model lifecycle without scattering logging calls
  through controllers.
- **Alternatives considered**: `spatie/laravel-activitylog` — a well-regarded package, but its
  default schema does not carry tenant/organization context, requiring the same customization work
  either way; adding the dependency for this did not reduce effort enough to justify it under
  Principle IV. A fully custom logging call in every controller action — rejected as more
  error-prone than a model-observer hook, since it's easy to forget to add in a new code path.

## Decision: Caching and queue backend

- **Decision**: Redis, used for three purposes: Laravel's cache store (pipeline stage totals and
  search result caching), the session store, and the queue connection (for the async job that
  writes audit log entries, keeping write-path latency low).
- **Rationale**: The user explicitly requested Redis caching; reusing one Redis instance for
  cache, session, and queue keeps the infrastructure footprint minimal (Principle IV) rather than
  introducing a separate queue broker.
- **Alternatives considered**: Database-backed queue/session — simpler infra but defeats the
  purpose of the requested Redis cache and adds load to PostgreSQL on the write path.

## Decision: Frontend stack details

- **Decision**: Vue 3 (Composition API) + Vite + TypeScript + Pinia (state) + Vue Router +
  `vue-query` (or Axios + simple composables) for API calls.
- **Rationale**: Vue 3 is the current major Vue version. TypeScript on the frontend lets API
  response shapes be typed against the backend's contracts, directly supporting Constitution
  Principle III (contract-driven integrations) and catching data-shape mismatches at build time
  rather than in production. Pinia is Vue's current official state-management library (successor
  to Vuex).
- **Alternatives considered**: Vuex — superseded by Pinia, not recommended for new Vue 3 projects.
  Options API instead of Composition API — viable, but Composition API composes better for the
  shared contact/deal/pipeline data-fetching logic this feature needs across views.

## Decision: API contract format and versioning

- **Decision**: OpenAPI 3.0 documents under `contracts/`, one per resource group (contacts, deals,
  pipelines), describing the `/api/v1/...` endpoints the Vue SPA consumes.
- **Rationale**: Directly satisfies Constitution Principle III's requirement for an explicit,
  versioned contract per integration point, and gives a concrete artifact contract tests can be
  written against before implementation (Principle II, test-first).
- **Alternatives considered**: Describing endpoints only in prose within `quickstart.md` —
  rejected, not a machine-checkable contract and easy to let drift from the real API.

## Decision: Testing frameworks

- **Decision**: Pest (PHP, built on PHPUnit) for backend unit/feature/contract tests; Vitest +
  Vue Testing Library for frontend component/unit tests.
- **Rationale**: Pest is Laravel's current default testing tool with a more readable syntax than
  raw PHPUnit while remaining fully PHPUnit-compatible. Vitest is Vite's native test runner,
  avoiding a second build pipeline for frontend tests.
- **Alternatives considered**: Raw PHPUnit — still viable and fully compatible, but Pest is the
  modern Laravel convention. Jest for frontend — works, but Vitest integrates directly with the
  Vite config already needed for the app build, avoiding duplicate configuration.
