---

description: "Task list for AI-Assisted Sales Automation"
---

# Tasks: AI-Assisted Sales Automation

**Input**: Design documents from `specs/002-ai-sales-automation/`
**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md.
Builds on the already-planned `001-contacts-deals-pipeline` (Laravel 13, PostgreSQL, Redis, Vue 3)
— this feature extends that same `backend/`/`frontend/`, it does not create a new project.

**Tests**: Included and REQUIRED — Constitution Principle II (Test-First Development) is
non-negotiable for all business logic in this project, and is especially load-bearing here since
FR-005/FR-012 (never auto-send to a customer) must be enforced by tests, not just code review.

**Organization**: Tasks are grouped by user story (spec.md: US1 Automated Follow-Up Reminders,
US2 Automated Lead Scoring, US3 AI-Assisted Support Question Answering) to enable independent
implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1, US2, US3)
- Field constraints come from `data-model.md`; tasks cite the exact `Entity.field` they implement
  rather than restating the constraint

## Path Conventions

Same web application structure as `001`: `backend/` (Laravel 13 API) and `frontend/` (Vue 3 SPA),
extended in place per plan.md Project Structure.

---

## Phase 1: Setup

**Purpose**: Minimal additive setup — this feature extends the already-initialized `001` app

- [ ] T001 Add LLM provider configuration keys (e.g., `ANTHROPIC_API_KEY`) to `backend/.env.example` and `backend/config/services.php` per research.md "Follow-up message drafting" decision
- [ ] T002 [P] Add a `follow_up_threshold_days` organization setting (default 7) to `backend/config/crm.php` (or equivalent config) per FR-001

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Infrastructure shared by two or more user stories — MUST complete before those
stories' tasks begin

**⚠️ CRITICAL**: No user story work depending on these tasks can begin until this phase is complete

- [ ] T003 Create a migration in `backend/database/migrations/` extending `AuditLogEntry.action` to accept the new values `follow_up_sent`, `follow_up_edited_and_sent`, `follow_up_dismissed`, `support_answer_approved`, `support_answer_edited`, `support_answer_rejected` per FR-013 (shared by US1 and US3)
- [ ] T004 Define an `AiDraftingServiceInterface` in `backend/app/Services/AiDraftingService.php` with `draftFollowUp(Deal $deal): string` and `draftSupportAnswer(SupportQuestion $question, KnowledgeBaseArticle $article): string` per research.md "Follow-up message drafting" and "Constraining AI answers to approved content only" (shared by US1 and US3)
- [ ] T005 [P] Implement the real `AnthropicAiDraftingService` and a `TemplateFallbackAiDraftingService`, bound together with fallback-on-failure logic in `backend/app/Providers/AppServiceProvider.php`, per research.md
- [ ] T006 [P] Implement `FakeAiDraftingService` test double in `backend/tests/Fakes/FakeAiDraftingService.php` so Pest tests never call the real provider (Constitution Principle II)
- [ ] T007 Create `DealActivityObserver` in `backend/app/Observers/DealActivityObserver.php` registering a single "activity recorded" hook point (note added, call logged, stage changed) that US1's auto-cancel (T020) and US2's score recalculation (T037) both attach to

**Checkpoint**: Foundation ready — user story implementation can now begin.

---

## Phase 3: User Story 1 - Automated Follow-Up Reminders (Priority: P1) 🎯 MVP

**Goal**: Quiet open Deals automatically get a drafted follow-up task; nothing is ever sent to a
customer without an explicit human action (spec.md User Story 1).

**Independent Test**: Create a Deal, let it sit past its follow-up threshold, confirm a follow-up
task with a drafted message appears for the owner — independent of lead scoring or support Q&A.

### Tests for User Story 1 ⚠️

> Write these tests FIRST; confirm they FAIL before starting implementation.

- [ ] T008 [P] [US1] Contract test for `GET /api/v1/follow-up-tasks` and `GET /api/v1/follow-up-tasks/{id}` in `backend/tests/Feature/FollowUpTaskListDetailTest.php` per `contracts/followups.openapi.yaml`
- [ ] T009 [P] [US1] Contract test for `POST .../{id}/send`, `.../snooze`, `.../dismiss` in `backend/tests/Feature/FollowUpTaskActionsTest.php`
- [ ] T010 [P] [US1] Feature test that no duplicate pending task is created for the same deal (FR-002) in `backend/tests/Feature/FollowUpTaskNoDuplicateTest.php`
- [ ] T011 [P] [US1] Feature test that no task is created for a Won/Lost deal (FR-003) in `backend/tests/Feature/FollowUpTaskSkipsClosedDealsTest.php`
- [ ] T012 [P] [US1] Feature test that a pending task is auto-cancelled when new activity is recorded (FR-004) in `backend/tests/Feature/FollowUpTaskAutoCancelTest.php`
- [ ] T013 [P] [US1] Feature test that a follow-up is only ever sent via an explicit `.../send` call, never automatically (FR-005) in `backend/tests/Feature/FollowUpTaskNeverAutoSentTest.php`
- [ ] T014 [P] [US1] Unit test for `FollowUpDetectionService`'s quiet-deal detection logic (using `FakeAiDraftingService`) in `backend/tests/Unit/FollowUpDetectionServiceTest.php`

### Implementation for User Story 1

- [ ] T015 [US1] Create `follow_up_tasks` migration in `backend/database/migrations/` for `FollowUpTask.organization_id`, `FollowUpTask.deal_id`, `FollowUpTask.trigger_reason`, `FollowUpTask.drafted_message`, `FollowUpTask.final_message`, `FollowUpTask.status`, `FollowUpTask.owner_id`, `FollowUpTask.reviewed_by_id` per data-model.md Follow-Up Task
- [ ] T016 [US1] Create `FollowUpTask` model in `backend/app/Models/FollowUpTask.php` applying `OrganizationScope`, `belongsTo` Deal and User
- [ ] T017 [US1] Implement `FollowUpDetectionService` in `backend/app/Services/FollowUpDetectionService.php`: finds open Deals past `follow_up_threshold_days` (T002) with no recent activity, calls `AiDraftingService::draftFollowUp` (T004), and enforces the one-outstanding-task-per-deal rule (FR-002) and the Won/Lost skip (FR-003)
- [ ] T018 [US1] Create `DetectQuietDeals` console command in `backend/app/Console/Commands/DetectQuietDeals.php` invoking `FollowUpDetectionService`
- [ ] T019 [US1] Schedule `DetectQuietDeals` hourly in `backend/routes/console.php` per research.md "Follow-up detection scheduling"
- [ ] T020 [US1] Wire `FollowUpTask` auto-cancellation (FR-004) into `DealActivityObserver` (T007) in `backend/app/Observers/DealActivityObserver.php`
- [ ] T021 [US1] Create `FollowUpTaskPolicy` in `backend/app/Policies/FollowUpTaskPolicy.php`
- [ ] T022 [US1] Create `FollowUpTaskResource` in `backend/app/Http/Resources/FollowUpTaskResource.php` matching `contracts/followups.openapi.yaml`
- [ ] T023 [US1] Implement `FollowUpTaskController@index/show/send/snooze/dismiss` in `backend/app/Http/Controllers/Api/V1/FollowUpTaskController.php`; `send`/`dismiss` dispatch an audit-log entry using the actions added in T003 (FR-013), and no method ever transitions a task to `sent`/`edited_and_sent` without being called by a human (FR-005)
- [ ] T024 [US1] Register `/api/v1/follow-up-tasks` routes in `backend/routes/api.php` matching `contracts/followups.openapi.yaml`
- [ ] T025 [P] [US1] Create frontend FollowUpTask TypeScript types in `frontend/src/types/followUpTask.ts` mirroring `contracts/followups.openapi.yaml`
- [ ] T026 [P] [US1] Create frontend `followUps` Pinia store in `frontend/src/stores/followUps.ts`
- [ ] T027 [US1] Create `FollowUpsView.vue` and `FollowUpCard.vue` in `frontend/src/views/` and `frontend/src/components/` implementing review/edit/send/snooze/dismiss per spec.md User Story 1 acceptance scenarios

**Checkpoint**: User Story 1 is fully functional and independently testable.

---

## Phase 4: User Story 2 - Automated Lead Scoring (Priority: P2)

**Goal**: Every Contact and open Deal shows an explainable, auto-updating score (spec.md User
Story 2).

**Independent Test**: Create Contacts/Deals with varying activity, confirm each shows a score
that updates on new activity — independent of follow-up automation or support Q&A.

### Tests for User Story 2 ⚠️

- [ ] T028 [P] [US2] Contract test for `GET /api/v1/contacts/{id}/score` and `GET /api/v1/deals/{id}/score` in `backend/tests/Feature/LeadScoreGetTest.php` per `contracts/lead-scores.openapi.yaml`
- [ ] T029 [P] [US2] Contract test for `GET /api/v1/deals?sort=score_desc&min_score=` in `backend/tests/Feature/DealListScoreSortTest.php`
- [ ] T030 [P] [US2] Feature test that a new Contact/Deal with no activity shows `is_provisional: true` (FR-008) in `backend/tests/Feature/LeadScoreProvisionalTest.php`
- [ ] T031 [P] [US2] Feature test that a score recalculates after new activity without a manual refresh (FR-007) in `backend/tests/Feature/LeadScoreRecalculationTest.php`
- [ ] T032 [P] [US2] Unit test that `LeadScoringService`'s weighted factors always sum to the final score (FR-006, FR-008) in `backend/tests/Unit/LeadScoringServiceTest.php`

### Implementation for User Story 2

- [ ] T033 [US2] Create `lead_scores` migration in `backend/database/migrations/` for `LeadScore.organization_id`, `LeadScore.scoreable_type`, `LeadScore.scoreable_id`, `LeadScore.score`, `LeadScore.is_provisional`, `LeadScore.factors`, `LeadScore.calculated_at` per data-model.md Lead Score
- [ ] T034 [US2] Create `LeadScore` model in `backend/app/Models/LeadScore.php` applying `OrganizationScope` and a polymorphic `scoreable` relation
- [ ] T035 [US2] Implement `LeadScoringService` in `backend/app/Services/LeadScoringService.php` computing `LeadScore.score` from recency/deal-value/stage-age weights (50/30/20 default, research.md), populating `LeadScore.factors` so they sum to `LeadScore.score`, and setting `LeadScore.is_provisional` below the minimum-activity threshold (FR-008)
- [ ] T036 [US2] Create `RecalculateLeadScore` queued job in `backend/app/Jobs/RecalculateLeadScore.php`, dispatched on the existing Redis queue connection (research.md) so recalculation never blocks the triggering request
- [ ] T037 [US2] Wire `RecalculateLeadScore` dispatch into `DealActivityObserver` (T007) in `backend/app/Observers/DealActivityObserver.php`
- [ ] T038 [US2] Create `LeadScoreResource` in `backend/app/Http/Resources/LeadScoreResource.php` matching `contracts/lead-scores.openapi.yaml`
- [ ] T039 [US2] Implement `LeadScoreController@showForContact/showForDeal` in `backend/app/Http/Controllers/Api/V1/LeadScoreController.php`
- [ ] T040 [US2] Extend the existing `DealController@index` (from `001`) in `backend/app/Http/Controllers/Api/V1/DealController.php` to support `sort`/`min_score` query parameters per `contracts/lead-scores.openapi.yaml`
- [ ] T041 [US2] Register `/api/v1/contacts/{id}/score` and `/api/v1/deals/{id}/score` routes in `backend/routes/api.php` matching `contracts/lead-scores.openapi.yaml`
- [ ] T042 [P] [US2] Create frontend LeadScore TypeScript types in `frontend/src/types/leadScore.ts` mirroring `contracts/lead-scores.openapi.yaml`
- [ ] T043 [P] [US2] Create frontend `leadScores` Pinia store in `frontend/src/stores/leadScores.ts`
- [ ] T044 [US2] Create `ScoreBadge.vue` in `frontend/src/components/` showing the score, its provisional indicator, and factor breakdown on request (FR-008); wire it into `001`'s `ContactsView.vue`, `DealsView.vue`, and `PipelineView.vue`

**Checkpoint**: User Stories 1 AND 2 both work independently.

---

## Phase 5: User Story 3 - AI-Assisted Support Question Answering (Priority: P3)

**Goal**: A submitted question is matched against an approved knowledge base and drafted into an
answer that a support rep must review before anything reaches a customer (spec.md User Story 3).

**Independent Test**: Submit a question matching an approved article, confirm a draft answer with
its source is produced and is not sent until a rep approves it — independent of US1/US2.

### Tests for User Story 3 ⚠️

- [ ] T045 [P] [US3] Contract test for knowledge-base-article list/create/update/approve in `backend/tests/Feature/KnowledgeBaseArticleTest.php` per `contracts/support-qa.openapi.yaml`
- [ ] T046 [P] [US3] Contract test for `POST /api/v1/support-questions` and `.../{id}/review` in `backend/tests/Feature/SupportQuestionTest.php`
- [ ] T047 [P] [US3] Feature test that a confident match returns a `drafted_answer` citing the matched article (FR-011) in `backend/tests/Feature/SupportQuestionMatchTest.php`
- [ ] T048 [P] [US3] Feature test that a question with no good match returns `review_status: no_match` and a null `drafted_answer` (FR-011 acceptance scenario 3) in `backend/tests/Feature/SupportQuestionNoMatchTest.php`
- [ ] T049 [P] [US3] Feature test that `final_answer` is only ever set via an explicit `.../review` call, never automatically (FR-012) in `backend/tests/Feature/SupportQuestionNeverAutoSentTest.php`
- [ ] T050 [P] [US3] Feature test that editing an approved article regenerates its embedding and changes the next match's answer (FR-014) in `backend/tests/Feature/KnowledgeBaseArticleReembedTest.php`
- [ ] T051 [P] [US3] Unit test for `KnowledgeBaseSearchService`'s similarity-threshold behavior in `backend/tests/Unit/KnowledgeBaseSearchServiceTest.php`

### Implementation for User Story 3

- [ ] T052 [US3] Create a migration enabling the `pgvector` extension (`Schema::ensureVectorExtensionExists()`) in `backend/database/migrations/` per research.md "Knowledge-base matching for support answers"
- [ ] T053 [US3] Create a `users` migration adding `User.role` (enum `sales`/`support`/`admin`, default `sales`) in `backend/database/migrations/` per data-model.md User (extended)
- [ ] T054 [US3] Create `knowledge_base_articles` migration in `backend/database/migrations/` for `KnowledgeBaseArticle.organization_id`, `KnowledgeBaseArticle.title`, `KnowledgeBaseArticle.body`, `KnowledgeBaseArticle.embedding` (vector column), `KnowledgeBaseArticle.status`, `KnowledgeBaseArticle.author_id`, `KnowledgeBaseArticle.approved_by_id` per data-model.md Knowledge Base Article
- [ ] T055 [US3] Create `support_questions` migration in `backend/database/migrations/` for `SupportQuestion.organization_id`, `SupportQuestion.question_text`, `SupportQuestion.matched_article_id`, `SupportQuestion.match_confidence`, `SupportQuestion.drafted_answer`, `SupportQuestion.review_status`, `SupportQuestion.reviewed_by_id`, `SupportQuestion.final_answer` per data-model.md Support Question
- [ ] T056 [US3] Create `KnowledgeBaseArticle` model in `backend/app/Models/KnowledgeBaseArticle.php` applying `OrganizationScope`, regenerating `embedding` whenever an `approved` article's `body` changes (FR-014)
- [ ] T057 [US3] Create `SupportQuestion` model in `backend/app/Models/SupportQuestion.php` applying `OrganizationScope`, `belongsTo` KnowledgeBaseArticle
- [ ] T058 [US3] Implement `KnowledgeBaseSearchService` in `backend/app/Services/KnowledgeBaseSearchService.php` using `whereVectorSimilarTo` against `approved` articles only, applying the confidence threshold from research.md
- [ ] T059 [US3] Implement `SupportQuestionController@store` in `backend/app/Http/Controllers/Api/V1/SupportQuestionController.php`, calling `KnowledgeBaseSearchService` then `AiDraftingService::draftSupportAnswer` (T004) constrained to only the matched article's current body (FR-011, FR-014)
- [ ] T060 [US3] Implement `SupportQuestionController@review` handling `approve`/`edit`/`reject`, setting `SupportQuestion.final_answer` and `SupportQuestion.reviewed_by_id` only on this explicit action (FR-012), dispatching an audit-log entry using T003's extended actions
- [ ] T061 [US3] Implement `KnowledgeBaseArticleController@index/store/update/approve` in `backend/app/Http/Controllers/Api/V1/KnowledgeBaseArticleController.php`, restricting article management to `support`/`admin` users (T053)
- [ ] T062 [US3] Create `KnowledgeBaseArticlePolicy` and `SupportQuestionPolicy` in `backend/app/Policies/`
- [ ] T063 [US3] Create `KnowledgeBaseArticleResource` and `SupportQuestionResource` in `backend/app/Http/Resources/` matching `contracts/support-qa.openapi.yaml`
- [ ] T064 [US3] Register `/api/v1/knowledge-base-articles` and `/api/v1/support-questions` routes in `backend/routes/api.php` matching `contracts/support-qa.openapi.yaml`
- [ ] T065 [P] [US3] Create frontend SupportQuestion/KnowledgeBaseArticle TypeScript types in `frontend/src/types/supportQuestion.ts` mirroring `contracts/support-qa.openapi.yaml`
- [ ] T066 [P] [US3] Create frontend `supportQuestions` Pinia store in `frontend/src/stores/supportQuestions.ts`
- [ ] T067 [US3] Create `KnowledgeBaseView.vue`, `SupportQuestionsView.vue`, and `SupportAnswerReviewPanel.vue` in `frontend/src/views/` and `frontend/src/components/` implementing article authoring/approval and the question review queue per spec.md User Story 3 acceptance scenarios

**Checkpoint**: All three user stories are independently functional.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Improvements and validations that span multiple user stories

- [ ] T068 [P] Run `quickstart.md` scenario 1 (follow-ups) end-to-end
- [ ] T069 [P] Run `quickstart.md` scenario 2 (lead scoring) end-to-end
- [ ] T070 [P] Run `quickstart.md` scenario 3 (support Q&A) end-to-end, including the FR-014 re-embed check
- [ ] T071 [P] Run `quickstart.md` scenario 4 (audit trail for AI-assisted actions), confirming SC-004
- [ ] T072 [P] Add Vitest component tests for `ScoreBadge.vue`, `FollowUpCard.vue`, `SupportAnswerReviewPanel.vue` per Constitution Principle II
- [ ] T073 Add a follow-up migration in `backend/database/migrations/` indexing `lead_scores(scoreable_type, scoreable_id)` and adding a vector index on `knowledge_base_articles.embedding`, for query performance at the scale described in plan.md
- [ ] T074 [P] Document the `backend/.env.example` additions from T001/T002 in the project's setup notes
- [ ] T075 [P] Cleanup pass: run Pint in `backend/` and `eslint --fix` in `frontend/`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately.
- **Foundational (Phase 2)**: Depends on Setup — BLOCKS US1 and US2 (both depend on T007's
  `DealActivityObserver`; US1 also depends on T004–T006's `AiDraftingService`).
- **User Stories (Phase 3–5)**:
  - US1 (P1) depends on Foundational (T003–T007); does not depend on US2 or US3.
  - US2 (P2) depends on Foundational (T007); does not depend on US1 or US3, though it shares the
    `DealActivityObserver` file with US1 (T020 and T037 both touch it — coordinate if working in
    parallel).
  - US3 (P3) depends on Foundational (T003, T004–T006); does not depend on US1 or US2's tables,
    only on `001`'s existing Deal/Contact/User models plus its own new ones.
- **Polish (Phase 6)**: Depends on all three user stories being complete.

### Within Each User Story

- Tests (T008–T014, T028–T032, T045–T051) are written and MUST fail before their corresponding
  implementation tasks begin (Constitution Principle II).
- Migrations/models before services before controllers/routes before frontend store before
  frontend views, within each story.

### Parallel Opportunities

- Setup tasks T001–T002 can run in parallel.
- Foundational tasks T005 and T006 can run in parallel once T004 exists.
- All [P] test tasks within a story can run in parallel with each other.
- Frontend type/store tasks marked [P] within a story can run in parallel with backend
  implementation tasks in the same story, once the relevant contract is stable.
- US1 and US3 can be staffed in parallel once Foundational is done (they don't share tables); US2
  can also run in parallel but coordinate on `DealActivityObserver` (T007) with US1.

---

## Parallel Example: User Story 1

```bash
# Tests for User Story 1 (run together, all must fail first):
Task: "Contract test for GET /api/v1/follow-up-tasks in backend/tests/Feature/FollowUpTaskListDetailTest.php"
Task: "Contract test for POST .../send, /snooze, /dismiss in backend/tests/Feature/FollowUpTaskActionsTest.php"
Task: "Feature test for no-duplicate-pending-task in backend/tests/Feature/FollowUpTaskNoDuplicateTest.php"
Task: "Feature test for never-auto-sent in backend/tests/Feature/FollowUpTaskNeverAutoSentTest.php"

# Frontend scaffolding for User Story 1 (can run alongside backend implementation):
Task: "Create frontend FollowUpTask TypeScript types in frontend/src/types/followUpTask.ts"
Task: "Create frontend followUps Pinia store in frontend/src/stores/followUps.ts"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup.
2. Complete Phase 2: Foundational (critical — blocks US1 and US2).
3. Complete Phase 3: User Story 1.
4. **STOP and VALIDATE**: run `quickstart.md` scenario 1 independently.
5. Deploy/demo if ready — automated follow-up detection is real value on its own.

### Incremental Delivery

1. Setup + Foundational → foundation ready.
2. Add User Story 1 → validate → deploy/demo (MVP).
3. Add User Story 2 → validate → deploy/demo.
4. Add User Story 3 → validate → deploy/demo.
5. Polish phase → run the full `quickstart.md` guide and harden indexing/performance.

---

## Notes

- [P] tasks = different files, no unmet dependencies — except where noted (`DealActivityObserver`
  is shared by US1 and US2; treat edits to it as sequential even though both tasks are tagged for
  different stories).
- [Story] label maps each task to its user story for traceability back to spec.md.
- Tests are mandatory here (Constitution Principle II), not optional — write and confirm failing
  before implementing. This is especially important for FR-005/FR-012 (never auto-send), which
  are safety properties, not just features.
- Commit after each task or logical group.
- Stop at any checkpoint to validate a story independently before moving on.
