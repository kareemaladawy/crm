# Data Model: Contacts, Deals & Sales Pipeline Management

Source: Key Entities in [spec.md](./spec.md), decisions in [research.md](./research.md).
All tenant-scoped tables carry `organization_id` and are filtered by the `OrganizationScope`
global scope (see research.md → Multi-tenant data isolation strategy).

## Organization

Represents one isolated customer of the CRM (FR-014, FR-015).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| name | string | required |
| created_at / updated_at | timestamp | |

Relationships: has many Users, Contacts, Deals, Pipelines.

## User

A CRM user, belonging to exactly one organization (FR-015).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required, immutable after creation |
| name | string | required |
| email | string | required, unique globally |
| password | hashed string | required |
| created_at / updated_at | timestamp | |

Relationships: belongs to one Organization; owns many Contacts and Deals (as `owner`).

## Contact

A person the sales team does business with (FR-001–FR-004).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required, set automatically from acting user |
| full_name | string | required |
| email | string | required; uniqueness checked **within organization**, not globally (FR-004) |
| phone | string | required |
| company_name | string | required |
| job_title | string | optional |
| notes | text | optional |
| owner_id | bigint, FK → User | required; MUST belong to the same organization |
| created_at / updated_at | timestamp | |

Validation rules:
- `email` + `organization_id` uniqueness is **advisory** (FR-004 warns, does not hard-block), so no
  unique DB constraint on the pair — enforced as an application-level check that returns a warning
  the user can override.
- Deletion is blocked (FR-008) while any linked Deal has `outcome = open`.

State: no explicit lifecycle; a Contact simply exists until deleted.

## Deal

A tracked sales opportunity (FR-005–FR-008).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required, set automatically from acting user |
| name | string | required |
| value | decimal(12,2) | required, >= 0 |
| currency | string(3) | required, ISO 4217 code |
| expected_close_date | date | required |
| pipeline_id | bigint, FK → Pipeline | required; MUST belong to the same organization |
| stage_id | bigint, FK → Stage | required; MUST belong to `pipeline_id` |
| outcome | enum(`open`, `won`, `lost`) | required, default `open` |
| owner_id | bigint, FK → User | required; MUST belong to the same organization |
| created_at / updated_at | timestamp | |

Relationships: belongs to many-to-many Contacts via `deal_contact` pivot (FR-005 — at least one
required, enforced at the application layer, not a DB constraint, since minimum-one-row invariants
are not expressible as a column constraint).

State transitions:
- `outcome`: `open → won`, `open → lost` are normal. `won/lost → open` ("reopen") is allowed but
  MUST be an explicit, separately confirmed action (Edge Cases in spec.md).
- `stage_id`: may move to any other stage within the same `pipeline_id` while `outcome = open`.
  Every change writes a Stage Transition record (FR-010).

## Pipeline

The named sales process a Deal moves through, scoped to one organization.

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required |
| name | string | required, e.g. "Default Sales Pipeline" |
| created_at / updated_at | timestamp | |

Relationships: has many Stages (ordered); has many Deals.

Seed data: on organization creation, one default Pipeline is created with the default Stage set
below (FR-009).

## Stage

A single step within a Pipeline (e.g., "Qualified").

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| pipeline_id | bigint, FK → Pipeline | required |
| name | string | required |
| sort_order | integer | required, unique within `pipeline_id` |
| created_at / updated_at | timestamp | |

Default seeded stages (sort_order ascending): New, Contacted, Qualified, Proposal, Negotiation,
Won, Lost. (`Won`/`Lost` stages correspond to, but are independent of, a Deal's `outcome` field —
moving a deal into the "Won" stage does not itself set `outcome`; the explicit Won/Lost action
from User Story 2 does, and the UI keeps both in sync.)

Edge case (spec.md): a Stage with zero Deals currently in it still appears in the pipeline view.

## Stage Transition

An immutable record of a Deal moving from one stage to another (FR-010).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| deal_id | bigint, FK → Deal | required |
| from_stage_id | bigint, FK → Stage | nullable (null for a deal's initial stage assignment) |
| to_stage_id | bigint, FK → Stage | required |
| acting_user_id | bigint, FK → User | required |
| transitioned_at | timestamp | required, defaults to now |

Relationships: belongs to one Deal. Append-only — never updated or deleted, forming that deal's
stage history (User Story 3, acceptance scenario 3).

## Audit Log Entry

A record of any change made to a Contact or Deal (FR-012, Constitution Principle V).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required |
| entity_type | string | required, e.g. `Contact`, `Deal` |
| entity_id | bigint | required |
| acting_user_id | bigint, FK → User | required |
| action | enum(`created`, `updated`, `deleted`, `stage_changed`) | required |
| before_state | json | nullable (null for `created`) |
| after_state | json | nullable (null for `deleted`) |
| created_at | timestamp | required, defaults to now |

Append-only — never updated or deleted. Written asynchronously via a queued job (research.md →
Caching and queue backend) so audit writes do not add latency to the user-facing request.

## Entity relationship summary

```text
Organization 1──* User
Organization 1──* Contact
Organization 1──* Deal
Organization 1──* Pipeline 1──* Stage
Contact *──* Deal        (via deal_contact pivot, Deal requires ≥1 Contact)
Deal     1──* Stage Transition
Deal     *──1 Stage      (current stage)
(Contact | Deal) 1──* Audit Log Entry   (polymorphic by entity_type/entity_id)
```
