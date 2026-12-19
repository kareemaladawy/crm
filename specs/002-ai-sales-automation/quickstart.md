# Quickstart: AI-Assisted Sales Automation

Validates this feature end-to-end against spec.md's acceptance scenarios. Builds on the
`001-contacts-deals-pipeline` backend/frontend already running (see that feature's
`quickstart.md` for base setup).

## Additional prerequisites (beyond 001)

- PostgreSQL with the `pgvector` extension enabled (Laravel 13's
  `Schema::ensureVectorExtensionExists()` handles this during migration — no manual step if the
  Postgres instance allows extension creation)
- An LLM provider API key (e.g., Anthropic) configured in `backend/.env` for the
  `AiDraftingService` (research.md); the feature degrades to template-only drafts without it, so
  this is not strictly required to validate FR-002–FR-005 and FR-010–FR-014's structural behavior
- `php artisan schedule:work` (or an equivalent cron entry) running, to exercise the hourly
  follow-up detection job (research.md)

## Setup

```bash
cd backend
php artisan migrate         # adds FollowUpTask, LeadScore, KnowledgeBaseArticle, SupportQuestion tables
php artisan schedule:work & # runs the hourly follow-up detection job
php artisan queue:work &    # processes score recalculation and audit jobs
```

## Validation scenarios

### 1. Automated Follow-Up Reminders (User Story 1 — P1)

1. Create an open Deal (via `001`'s API) and backdate its last-activity timestamp past the
   organization's follow-up threshold (default 7 days).
2. Trigger the follow-up detection job (or wait for its scheduled run) → expect a
   `FollowUpTask` created via `GET /api/v1/follow-up-tasks`, `status: pending`, with a
   non-empty `drafted_message`.
3. `POST /api/v1/follow-up-tasks/{id}/send` with no body → expect `200`, `status: sent`, and no
   message was altered from the draft.
4. Repeat steps 1–2 for a new Deal, then record a new activity on it before sending → expect the
   task's `status` to become `cancelled` automatically (FR-004).
5. Repeat for a Deal already marked `won` → expect no task is ever created (FR-003).

**Expected outcome**: matches FR-001–FR-005 and User Story 1 acceptance scenarios 1–4.

### 2. Automated Lead Scoring (User Story 2 — P2)

1. Create a new Contact with no activity → `GET /api/v1/contacts/{id}/score` → expect
   `is_provisional: true`.
2. Record activity on that Contact's linked Deal (e.g., a stage change) → expect the score to
   recalculate; `GET` again shows an updated `calculated_at` and `factors`.
3. `GET /api/v1/deals?sort=score_desc` → expect deals ordered by score, highest first.

**Expected outcome**: matches FR-006–FR-009 and User Story 2 acceptance scenarios 1–4.

### 3. AI-Assisted Support Question Answering (User Story 3 — P3)

1. Create and approve a Knowledge Base Article via `POST /api/v1/knowledge-base-articles` then
   `POST /api/v1/knowledge-base-articles/{id}/approve`.
2. `POST /api/v1/support-questions` with a question closely matching that article → expect
   `201` with a non-null `matched_article_id` and `drafted_answer`.
3. `POST /api/v1/support-questions/{id}/review` with `decision: approve` → expect `200`,
   `final_answer` now set to the draft, `reviewed_by_id` set.
4. Submit a question with no reasonable match → expect `review_status: no_match`,
   `drafted_answer: null`.
5. Edit the approved article's body, then submit the same question from step 2 again → expect
   the new `drafted_answer` to reflect the updated body, not the original (FR-014).

**Expected outcome**: matches FR-010–FR-014 and User Story 3 acceptance scenarios 1–4.

### 4. Audit trail for AI-assisted actions (FR-013)

1. After steps 1–3 above, query `audit_log_entries` scoped to the organization.
2. Confirm an entry exists for the follow-up send (step 1.3) and the support-answer approval
   (step 3.3), each with a non-null `reviewed_by_id`/acting user.

**Expected outcome**: matches SC-004 (100% of customer-facing sends traceable to a human).

## Out of scope for this quickstart

Multi-channel delivery (email/chat/SMS) of the approved follow-up or support answer is outside
this feature per spec.md → Assumptions; this guide validates only that content is drafted,
reviewed, and approved correctly, not how it is transmitted to the customer.
