# Data Model: AI-Assisted Sales Automation

Source: Key Entities in [spec.md](./spec.md), decisions in [research.md](./research.md). Extends
the data model from `001-contacts-deals-pipeline` (Organization, User, Contact, Deal, Pipeline,
Stage, Stage Transition, Audit Log Entry) — those entities are not redefined here. All new
tenant-scoped tables carry `organization_id` and are filtered by the existing `OrganizationScope`
global scope.

## User (extended)

Adds one field to the `001` User entity.

| Field | Type | Rules |
|---|---|---|
| role | enum(`sales`, `support`, `admin`) | required, default `sales` (research.md → "User roles for routing") |

## Follow-Up Task

An automatically generated reminder-with-draft for a Deal (FR-001–FR-005).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required |
| deal_id | bigint, FK → Deal | required, one outstanding task per deal (FR-002) |
| trigger_reason | string | required, e.g. `no_activity` |
| drafted_message | text | required (LLM-drafted or template fallback, research.md) |
| final_message | text | nullable; set when sent-as-edited |
| status | enum(`pending`, `sent`, `edited_and_sent`, `snoozed`, `dismissed`, `cancelled`) | required, default `pending` |
| owner_id | bigint, FK → User | required; the Deal's current owner at creation time |
| reviewed_by_id | bigint, FK → User, nullable | set when a human acts on it (FR-005) |
| created_at / updated_at | timestamp | |

Validation rules:
- Creation is blocked (FR-002) while another `pending`/`snoozed` task already exists for the same
  `deal_id`; a new trigger updates that existing row's `trigger_reason` instead.
- Creation is blocked entirely (FR-003) when the Deal's `outcome` is not `open`.
- `status` only moves to `sent`/`edited_and_sent` through an explicit action by `reviewed_by_id`
  (FR-005) — there is no system-initiated transition into either of those two states.

State transitions: `pending → {sent, edited_and_sent, snoozed, dismissed, cancelled}`.
`snoozed → pending` (re-surfaces later). `cancelled` is terminal, set automatically per FR-004
when new activity is recorded on the Deal while a task is `pending` or `snoozed`.

## Lead Score

A computed value attached to a Contact or a Deal (FR-006–FR-009).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required |
| scoreable_type | string | required, `Contact` or `Deal` (polymorphic) |
| scoreable_id | bigint | required |
| score | integer | required, 0–100 |
| is_provisional | boolean | required, true when underlying activity data is below the minimum (FR-008) |
| factors | json | required; e.g. `{"recency": 40, "deal_value": 25, "stage_age": 15}` — the breakdown shown per FR-008 |
| calculated_at | timestamp | required |

Validation rules:
- Recalculated (new row or in-place update — implementation's choice) whenever activity is
  recorded against the `scoreable` record (FR-007); recalculation runs via a queued job so it
  never blocks the triggering request (research.md).
- `factors` must always sum, after weighting, to `score`, so the displayed breakdown in FR-008 is
  never inconsistent with the headline number.

## Knowledge Base Article

Curated, approved support content (FR-010, FR-014).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required |
| title | string | required |
| body | text | required |
| embedding | vector | required once approved; generated via the pgvector-backed search path from research.md |
| status | enum(`draft`, `approved`, `archived`) | required, default `draft` |
| author_id | bigint, FK → User | required |
| approved_by_id | bigint, FK → User, nullable | set when `status` becomes `approved` |
| created_at / updated_at | timestamp | `updated_at` changing on an approved article re-generates its `embedding` (FR-014) |

Validation rules:
- Only `approved` articles are eligible as a match source for a Support Question (FR-010, FR-011).
- Editing an `approved` article's `body` keeps it `approved` but MUST regenerate `embedding` and
  bump `updated_at`, so the next match always reflects current content (FR-014).

## Support Question

A question submitted for an answer (FR-011–FR-014).

| Field | Type | Rules |
|---|---|---|
| id | bigint, PK | |
| organization_id | bigint, FK → Organization | required |
| question_text | string | required |
| matched_article_id | bigint, FK → Knowledge Base Article, nullable | null when no confident match (FR-011) |
| match_confidence | decimal | nullable; the similarity score behind the confidence threshold decision (research.md) |
| drafted_answer | text | nullable; null when no confident match |
| review_status | enum(`pending`, `approved`, `edited`, `rejected`, `no_match`) | required, default `pending` |
| reviewed_by_id | bigint, FK → User, nullable | required before any `final_answer` is sent (FR-012) |
| final_answer | text | nullable; set only once a `support` or `admin` user approves or edits (FR-012) |
| created_at / updated_at | timestamp | |

Validation rules:
- `final_answer` MUST NOT be set, and nothing is sent to a customer, until `reviewed_by_id` is set
  by an explicit human action (FR-012).
- `review_status = no_match` is set automatically when `match_confidence` is below the research.md
  threshold; `drafted_answer` stays null in that case (FR-011, acceptance scenario 3).

## Entity relationship summary

```text
Organization 1──* FollowUpTask
Organization 1──* LeadScore
Organization 1──* KnowledgeBaseArticle
Organization 1──* SupportQuestion
Deal          1──* FollowUpTask        (at most one non-terminal at a time)
(Contact | Deal) 1──* LeadScore         (polymorphic via scoreable_type/scoreable_id)
KnowledgeBaseArticle 1──* SupportQuestion  (via matched_article_id, nullable)
User (role=sales)   1──* FollowUpTask   (as owner)
User (role=support) 1──* SupportQuestion (as reviewer)
```
