# CRM

A multi-tenant CRM for managing contacts, deals and a sales pipeline. It has a Laravel 13 JSON API
(`backend/`) and a Vue 3 single-page app (`frontend/`).

## Features

- **Contacts**: create, list, view, update and delete. A duplicate email returns a warning, and a
  contact that still has open deals cannot be deleted.
- **Deals**: linked to contacts, with a value, a currency, an expected close date and a won/lost
  outcome.
- **Pipeline board**: deals grouped by stage, with a count and total value per stage. Moving a deal
  between stages records the change in its stage history.
- **Multi-tenancy**: every record belongs to an organization. Users only see their own
  organization's data, and records from other organizations return `404`.
- **Audit trail**: every change to customer data writes an audit log entry through a queued job.

## Stack

| Layer    | Technology                                                       |
| -------- | ---------------------------------------------------------------- |
| Backend  | PHP 8.3+, Laravel 13, Laravel Sanctum (SPA cookie auth), Pest 4  |
| Data     | PostgreSQL (main database), Redis (cache, sessions, queue)       |
| Frontend | Vue 3, TypeScript, Vite, Pinia, Vue Router, Axios, Vitest        |

## Repository layout

```
backend/    Laravel API: models, controllers, policies, observers, migrations, tests
frontend/   Vue 3 SPA: views, components, Pinia stores, API client, tests
specs/      Feature specs, plans, data models and OpenAPI contracts (Spec Kit)
.specify/   Spec Kit templates, scripts and the project constitution
```

## Getting started

### Prerequisites

- PHP 8.3+ and Composer
- Node.js 20+ and npm
- PostgreSQL 16+
- Redis 7+

### Backend

```bash
cd backend
composer install
cp .env.example .env          # then set DB_PASSWORD and anything else you need
php artisan key:generate
php artisan migrate --seed    # creates an organization, its default pipeline and a test user
php artisan queue:work        # in a separate terminal; processes audit log writes
php artisan serve             # http://localhost:8000
```

The seeder creates the user `test@example.com` with the password `password`.

### Frontend

```bash
cd frontend
npm install
cp .env.example .env
BACKEND_URL=http://localhost:8000 npm run dev   # http://localhost:5173
```

The Vite dev server proxies `/api`, `/sanctum`, `/login` and `/logout` to the backend, so the
browser sees a single origin and Sanctum's session cookies work. `BACKEND_URL` defaults to
`http://crm-backend.test` (for Laravel Herd or Valet); set it to wherever your backend runs.

## API

Every route is under `/api/v1` and needs an authenticated Sanctum session. The SPA calls
`GET /sanctum/csrf-cookie` first, then `POST /login`.

| Method | Path                            | Purpose                           |
| ------ | ------------------------------- | --------------------------------- |
| GET    | `/api/v1/user`                  | Current user                      |
| CRUD   | `/api/v1/contacts`              | Contacts                          |
| CRUD   | `/api/v1/deals`                 | Deals                             |
| POST   | `/api/v1/deals/{deal}/stage`    | Move a deal to another stage      |
| POST   | `/api/v1/deals/{deal}/outcome`  | Mark a deal as won or lost        |
| GET    | `/api/v1/pipelines`             | List pipelines                    |
| GET    | `/api/v1/pipelines/{id}/board`  | Pipeline board grouped by stage   |

The full request and response schemas are in
[specs/001-contacts-deals-pipeline/contracts/](specs/001-contacts-deals-pipeline/contracts/).

## Testing

```bash
# Backend: Pest, using in-memory SQLite (no Postgres or Redis needed)
cd backend
composer test

# Frontend: Vitest
cd frontend
npx vitest run
```

## Development process

Features go through [Spec Kit](https://github.com/github/spec-kit): spec, then plan, then tasks,
then implementation. Each feature has a folder under [specs/](specs/):

- [001-contacts-deals-pipeline](specs/001-contacts-deals-pipeline/spec.md): contacts, deals and
  the pipeline. Implemented.
- [002-ai-sales-automation](specs/002-ai-sales-automation/spec.md): automated follow-ups, lead
  scoring and support Q&A. Specified, not yet implemented.

All work follows the [project constitution](.specify/memory/constitution.md): data integrity and
privacy first, test-first development, versioned API contracts, small incremental changes, and an
audit log for every data change.
