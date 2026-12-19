# Implementation Plan: AI-Assisted Sales Automation

**Branch**: `002-ai-sales-automation` | **Date**: 2026-12-16 | **Spec**: [spec.md](./spec.md)

**Note**: This template is filled in by the `/speckit-plan` command; its definition describes the execution workflow.

## Summary

Extends the `001-contacts-deals-pipeline` CRM with three AI-assisted capabilities (spec.md User
Stories 1–3): automatically detecting quiet open Deals and drafting a follow-up for a human to
review and send; computing an explainable lead score for every Contact and open Deal from
activity recency, deal value, and stage age; and matching submitted support questions against a
curated, approved knowledge base to draft an answer that a support rep must review before it
reaches a customer. Every customer-facing output in this feature requires explicit human approval
— there is no code path that sends a follow-up or support answer automatically (Clarifications
session, FR-005, FR-012). Built within the same Laravel 13 + PostgreSQL + Redis + Vue 3 stack as
`001`, adding Laravel's native pgvector-backed vector search for knowledge-base matching and an
internal `AiDraftingService` wrapping the LLM provider call.

## Technical Context

**Language/Version**: PHP 8.3+ (backend, same Laravel 13 app as `001`); TypeScript / Node.js 20+ LTS (frontend, same Vue 3 SPA as `001`)

**Primary Dependencies**: Laravel 13 (existing) + its native vector-search support (`pgvector`, `whereVectorSimilarTo`); Laravel's task scheduler (built-in); an LLM provider client (Anthropic Claude API) behind an internal `AiDraftingService`; Vue 3 / Pinia (existing, extended with new stores)

**Storage**: Existing PostgreSQL 16+ from `001`, with the `pgvector` extension enabled for Knowledge Base Article embeddings; existing Redis 7+ (cache/session/queue), reused for score-recalculation and follow-up-detection jobs

**Testing**: Pest (backend) and Vitest (frontend), same frameworks as `001`, extended with contract tests for the three new endpoint groups and fakes for the external LLM call (Constitution Principle II/III)

**Target Platform**: Same as `001` — Linux server (API + queue worker + scheduler), modern evergreen browsers

**Project Type**: Web application — extends `001`'s existing `backend/` and `frontend/`, not a new project

**Performance Goals**: Lead-score recalculation triggered by activity MUST NOT add perceptible latency to the triggering request (handled asynchronously via the existing Redis queue, research.md); follow-up detection runs on an hourly schedule rather than per-request, so a quiet Deal is caught within the same business day (spec.md SC-001)

**Constraints**: No code path may send a follow-up message or support answer to a customer without an explicit human approval action (FR-005, FR-012 — a hard architectural constraint, not just a UI convention); support answers MUST be generated only from the current, approved Knowledge Base Article content, never stale or cached (FR-014); the external LLM dependency MUST degrade gracefully (template fallback for follow-ups; explicit "no confident match" for support) rather than fail silently

**Scale/Scope**: Same multi-tenant scale as `001`; Knowledge Base Articles expected in the dozens-to-low-hundreds per organization; Follow-Up Task volume proportional to open-Deal count; 3 user stories / 15 functional requirements as scoped in spec.md

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Status |
|---|---|---|
| I. Data Integrity & Privacy First | Support questions/answers may contain PII and are validated and access-controlled like any other customer data; `OrganizationScope` (from `001`) applies to all four new tenant-scoped tables; no destructive customer-facing action (send) occurs without a human-approved audit record. | PASS |
| II. Test-First Development | Pest tests for follow-up trigger/cancel logic, lead-score calculation and recalculation, knowledge-base matching/threshold behavior, and the approval-gate logic are written before the corresponding service/controller code; the external LLM call is faked in tests via the `AiDraftingService` interface, never calling the real provider in CI. | PASS |
| III. Contract-Driven Integrations | Three new versioned OpenAPI contracts (`followups.openapi.yaml`, `lead-scores.openapi.yaml`, `support-qa.openapi.yaml`); the external LLM provider call is isolated behind the internal `AiDraftingService` contract (research.md) rather than called directly from controllers, keeping the provider swappable and testable. | PASS |
| IV. Simplicity & Incremental Delivery | Rule-based, explainable scoring chosen over an ML model (no training data yet, research.md); Laravel's built-in pgvector support used instead of a separate vector-database service; no new microservice introduced — this remains one Laravel API + one Vue SPA; the 3 user stories remain independently deliverable on top of `001`. | PASS |
| V. Observability & Auditability | FR-013 extends `001`'s audit log to every follow-up send/edit/dismiss and every support-answer approve/edit/reject, each tied to the acting human. | PASS |

No violations. Complexity Tracking table below is not needed.

**Post-Phase 1 re-check**: data-model.md, contracts/, and quickstart.md (below) introduce one new
PostgreSQL extension (`pgvector`) and one new internal service abstraction
(`AiDraftingService`), both already justified above and in research.md — no additional services,
dependencies, or abstractions beyond what Technical Context lists. All five principles remain
PASS after design.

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
backend/                     # same Laravel app as 001, extended in place
├── app/
│   ├── Models/
│   │   ├── FollowUpTask.php
│   │   ├── LeadScore.php
│   │   ├── KnowledgeBaseArticle.php
│   │   └── SupportQuestion.php
│   ├── Services/
│   │   ├── AiDraftingService.php        # wraps the external LLM call (research.md)
│   │   ├── LeadScoringService.php       # weighted rule-based calculation
│   │   ├── FollowUpDetectionService.php # finds quiet deals, called by the scheduled job
│   │   └── KnowledgeBaseSearchService.php # pgvector similarity search
│   ├── Console/Commands/
│   │   └── DetectQuietDeals.php          # scheduled hourly (research.md)
│   ├── Jobs/
│   │   └── RecalculateLeadScore.php      # queued, mirrors 001's WriteAuditLogEntry pattern
│   ├── Http/
│   │   ├── Controllers/Api/V1/
│   │   │   ├── FollowUpTaskController.php
│   │   │   ├── LeadScoreController.php
│   │   │   ├── KnowledgeBaseArticleController.php
│   │   │   └── SupportQuestionController.php
│   │   ├── Requests/
│   │   └── Resources/
│   └── Observers/
│       └── DealActivityObserver.php      # triggers FR-004 cancellation + score recalculation
├── database/migrations/                  # follow_up_tasks, lead_scores, knowledge_base_articles,
│                                          # support_questions, users.role
└── tests/
    ├── Feature/                          # contract + acceptance-scenario tests (Pest)
    └── Unit/                             # LeadScoringService, KnowledgeBaseSearchService tests

frontend/                    # same Vue 3 SPA as 001, extended in place
├── src/
│   ├── views/
│   │   ├── FollowUpsView.vue
│   │   ├── SupportQuestionsView.vue
│   │   └── KnowledgeBaseView.vue
│   ├── components/
│   │   ├── ScoreBadge.vue
│   │   ├── FollowUpCard.vue
│   │   └── SupportAnswerReviewPanel.vue
│   ├── stores/
│   │   ├── followUps.ts
│   │   ├── leadScores.ts
│   │   └── supportQuestions.ts
│   └── types/
│       ├── followUpTask.ts
│       ├── leadScore.ts
│       └── supportQuestion.ts
└── tests/
    ├── unit/
    └── e2e/
```

**Structure Decision**: Extends the existing `001-contacts-deals-pipeline` web-application
structure (Option 2) in place — no new backend or frontend project. All new code lives alongside
`001`'s, sharing the same `OrganizationScope`, Sanctum auth, and Redis queue.

## Complexity Tracking

> **Fill ONLY if Constitution Check has violations that must be justified**

No violations — not applicable.
