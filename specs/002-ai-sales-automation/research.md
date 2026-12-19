# Research: AI-Assisted Sales Automation

**Input**: Technical Context from [plan.md](./plan.md), feature spec [spec.md](./spec.md), and
the existing stack from `001-contacts-deals-pipeline` (Laravel 13/PHP 8.3+, PostgreSQL, Redis,
Vue 3 + TypeScript). This feature extends that same application rather than introducing a new
one; decisions below cover only what's new.

## Decision: Lead scoring approach

- **Decision**: A deterministic, weighted rule-based score computed in the backend from three
  signals the Clarifications session fixed — activity recency, deal value, and time in current
  stage — recalculated via a queued job whenever activity is recorded. Default starting weights:
  recency 50%, deal value 30%, stage age 20% (each normalized 0–100 before weighting), configurable
  per organization later.
- **Rationale**: FR-008 requires the score to be explainable ("show the main factors"), which a
  training-opaque ML model cannot cleanly satisfy, and there is no historical won/lost dataset yet
  to train one responsibly. A weighted rule-based formula is fully explainable, matches
  Constitution Principle IV (Simplicity), and can be replaced by a trained model later once
  enough outcome data exists — without changing the API contract.
- **Alternatives considered**: A trained ML classifier (e.g., logistic regression on historical
  Won/Lost outcomes) — rejected for now: no outcome history exists yet in a fresh CRM, and it
  would be an unexplainable score at launch, violating FR-008. Revisit once `001`'s Deal/Stage
  Transition history has accumulated enough closed deals to train against.

## Decision: Follow-up message drafting

- **Decision**: An internal `AiDraftingService` interface, backed by a call to an LLM provider
  (Claude via the Anthropic API), generates the draft follow-up message text from the Deal's and
  Contact's existing CRM data (name, stage, last activity). If the call fails or times out, the
  service falls back to a static, template-based draft (e.g., "Following up on {deal.name} —
  checking in since we haven't connected in a while.") so a follow-up task is still created with
  *some* draft, per the Edge Case in spec.md ("rep falls back to answering manually" extends
  analogously here: the rep always gets something to review, never a dead task).
- **Rationale**: Isolating the LLM call behind an internal service interface satisfies
  Constitution Principle III (every integration point needs an explicit, versioned contract) —
  the internal contract (`AiDraftingService::draftFollowUp(Deal $deal): string`) stays stable even
  if the underlying provider changes. The template fallback keeps FR-001 satisfiable even when the
  external dependency is down, satisfying the spec's reliability edge case without adding retry
  complexity to the critical path.
- **Alternatives considered**: Pure template drafting with no LLM — simpler, but produces visibly
  generic, repetitive messages that reps are less likely to trust or use, undermining the point of
  "AI-assisted." Direct, unwrapped calls to the provider's SDK from controllers — rejected,
  violates Principle III by leaving no stable internal contract to test against or swap providers
  behind.

## Decision: Knowledge-base matching for support answers

- **Decision**: Use Laravel 13's native AI/vector search support — `Schema::ensureVectorExtensionExists()`
  to enable the `pgvector` PostgreSQL extension, and `whereVectorSimilarTo` for cosine-similarity
  search — to find the closest-matching approved Knowledge Base Article for a submitted Support
  Question. A fixed similarity threshold determines whether a match counts as confident; below
  it, the system reports no confident match (FR-011, acceptance scenario 3).
- **Rationale**: This is now Laravel's own first-party approach (no third-party vector-search
  package needed), keeping the dependency footprint minimal per Principle IV. Running pgvector as
  a PostgreSQL extension avoids standing up a separate vector database service — it's the same
  PostgreSQL instance already used in `001`.
- **Alternatives considered**: Third-party Scout-based pgvector drivers (e.g.,
  `benbjurstrom/pgvector-scout`) — viable, but add a dependency where Laravel's own built-in
  support now covers the same need. Full-text search only (Postgres `tsvector`) — simpler, no
  embeddings needed, but matches only on keyword overlap and would miss paraphrased questions,
  undermining SC-003's "usable draft answer on the first attempt" target.

## Decision: Constraining AI answers to approved content only

- **Decision**: The prompt sent to the LLM for drafting a support answer includes *only* the
  matched Knowledge Base Article's current body text as context, with an explicit instruction to
  answer solely from that content and to say it cannot help if the content doesn't cover the
  question — never to draw on general knowledge. The matched article's content is read fresh at
  draft time, never cached, satisfying FR-014 (no stale article versions).
- **Rationale**: Directly implements the Clarifications session decision that answers come only
  from curated, approved content, and prevents the AI from fabricating answers outside the
  knowledge base — critical given the Constitution's Data Integrity principle and the real-world
  cost of a wrong answer reaching a customer.
- **Alternatives considered**: Open-ended generation with the knowledge base only as "inspiration"
  — rejected outright by the Clarifications session; it reintroduces the fabrication risk this
  feature is explicitly designed to avoid.

## Decision: Follow-up detection scheduling

- **Decision**: A Laravel scheduled task (`php artisan schedule:run` via cron, as already assumed
  for any production Laravel deployment) runs the follow-up-detection job hourly, scanning for
  open Deals past their organization's follow-up threshold and dispatching `FollowUpTask` creation
  onto the existing Redis queue (same queue connection as `001`'s audit-log job).
- **Rationale**: Hourly is frequent enough that a quiet deal is caught within the same business
  day without requiring real-time event-driven infrastructure. Reusing the existing Redis queue
  keeps this feature from adding new infrastructure, per Principle IV.
- **Alternatives considered**: Real-time triggering on every write (checking every Deal for
  staleness on every request) — rejected as unnecessary work on the request path for a condition
  that's inherently about elapsed time, not about any single write event.

## Decision: User roles for routing

- **Decision**: Add a `role` field to the existing `User` model (`sales`, `support`, or `admin`),
  defaulting existing `001` users to `sales`. Follow-up tasks route to the Deal's existing owner
  (already a `sales`-capable user, no new logic needed); Support Questions and their review queue
  are visible to `support` and `admin` users.
- **Rationale**: FR-012 requires "a support rep" to review support answers — without any role
  concept, there's no way to express who that is. This is the smallest addition that makes the
  requirement implementable without building a full permissions/RBAC system, consistent with
  Principle IV.
- **Alternatives considered**: A full role/permission matrix (many granular permissions) —
  rejected as speculative; nothing in spec.md or `001` calls for more than this one routing
  distinction today.
