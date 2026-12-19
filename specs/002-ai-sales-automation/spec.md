# Feature Specification: AI-Assisted Sales Automation

**Feature Branch**: `002-ai-sales-automation`

**Created**: 2026-12-16

**Status**: Draft

**Input**: User description: "AI-assisted sales automation: automatically follow up on routine
tasks, score leads, and answer common customer-support questions"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Automated Follow-Up Reminders (Priority: P1)

A sales user relies on the system to notice when a Contact or open Deal (from the existing CRM;
see `001-contacts-deals-pipeline`) has gone quiet for a routine, definable period, and to have a
follow-up drafted and queued automatically, rather than the rep having to remember to check.

**Why this priority**: Missed follow-ups are the most common, highest-volume way deals quietly
die. Automating this is the single highest-leverage piece of "automation" in the request, and it
can be demonstrated and valued without lead scoring or support Q&A existing yet.

**Independent Test**: Can be fully tested by creating a Deal, letting it sit untouched past its
follow-up threshold, and confirming a follow-up task with a drafted message appears for the
owning rep — independent of lead scoring or support Q&A.

**Acceptance Scenarios**:

1. **Given** an open Deal with no recorded activity for longer than its organization's configured
   follow-up threshold, **When** the automation runs, **Then** a follow-up task with a drafted
   message is created and assigned to the Deal's owner.
2. **Given** a follow-up task has been created for a Deal, **When** the owner records a new
   activity on that Deal (e.g., a note, a call log, a stage change) before acting on the task,
   **Then** the follow-up task is automatically cancelled, since the deal is no longer quiet.
3. **Given** a drafted follow-up message, **When** the owning rep reviews it, **Then** they can
   edit the draft, send it, snooze it, or dismiss it — the system never sends it on their behalf
   without that action.
4. **Given** a Deal has already reached a Won or Lost outcome, **When** the automation runs,
   **Then** no follow-up task is created for it.

---

### User Story 2 - Automated Lead Scoring (Priority: P2)

A sales user sees a score on every Contact and open Deal that reflects how promising it currently
looks, calculated automatically from CRM activity, so reps can prioritize their work without
guessing.

**Why this priority**: Scoring depends on CRM activity data already existing (Contacts, Deals,
and now follow-up interactions from User Story 1) and makes User Story 1's queue of follow-ups
prioritizable. It is independently valuable and testable without the support Q&A capability.

**Independent Test**: Can be fully tested by creating Contacts/Deals with varying amounts of
activity and recency, and confirming each shows a score that updates when new activity is
recorded — independent of follow-up automation or support Q&A.

**Acceptance Scenarios**:

1. **Given** a newly created Contact or Deal with no activity yet, **When** a user views it,
   **Then** it shows a baseline score and a visible indicator that the score is still provisional
   (not enough activity yet).
2. **Given** a Deal that receives new activity (a note, a stage change, a completed follow-up),
   **When** that activity is recorded, **Then** its score is recalculated and the updated value
   is visible without the user needing to refresh anything beyond a normal page view.
3. **Given** a user viewing a scored Contact or Deal, **When** they ask why it has that score,
   **Then** the system shows the main factors that contributed to it (e.g., "recent activity,"
   "deal value," "stage age") rather than an unexplained number.
4. **Given** a list of open Deals, **When** a user sorts or filters by score, **Then** the list
   reorders accordingly, letting them work highest-priority items first.

---

### User Story 3 - AI-Assisted Support Question Answering (Priority: P3)

A support user (or a customer, depending on where this is surfaced) submits a common question,
and the system proposes an answer drawn from an approved knowledge base, which a support rep
reviews before it reaches the customer.

**Why this priority**: This is the most independent of the three capabilities — it depends only
on a knowledge base existing, not on Contacts, Deals, or scoring — but it is prioritized last
because answering customers incorrectly carries the highest risk of the three, so it is the most
important to get review/approval right rather than rush to automate.

**Independent Test**: Can be fully tested by submitting a question that matches an existing
knowledge-base article, confirming a draft answer with its source article is produced, and
confirming it is not sent to the customer until a support rep approves it — independent of
follow-up automation or lead scoring.

**Acceptance Scenarios**:

1. **Given** a question that closely matches an approved knowledge-base article, **When** a
   support rep submits it to the system, **Then** a draft answer citing that article is returned
   for the rep to review.
2. **Given** a draft answer, **When** a support rep approves it, **Then** it is sent to the
   customer and logged against that support interaction; **when** a rep instead edits or rejects
   it, **then** only the rep's final version (or no answer) is ever sent.
3. **Given** a question with no good match in the knowledge base, **When** a support rep submits
   it, **Then** the system says it cannot find a confident answer rather than guessing, and routes
   the question to be handled manually.
4. **Given** an approved knowledge-base article is later edited or removed, **When** that
   article is next used as a source, **Then** the system reflects the updated content, never a
   stale cached version.

---

### Edge Cases

- What happens when a Contact or Deal's automated follow-up threshold is reached while its owner
  is on leave or has left the organization? (The follow-up task is still created and assigned to
  the current owner of record; reassignment is a separate, existing CRM capability, not part of
  this feature.)
- What happens if two follow-up triggers would fire for the same Deal in the same period (e.g.,
  both a "no activity" and a "approaching close date" rule)? (Only one follow-up task exists per
  Deal at a time; a new trigger updates the existing task's reason rather than creating a
  duplicate.)
- What happens when a Deal's score calculation inputs are incomplete (e.g., missing value or
  close date)? (The score is still computed from the available signals, but is shown with the
  "provisional" indicator from Acceptance Scenario 1.)
- What happens when the AI support answerer is unavailable or errors out? (The rep sees a clear
  failure state and falls back to answering manually; the question is never left silently
  unanswered.)
- What happens when a customer's question contains personal or sensitive data? (The question and
  any draft answer are handled under the same access and audit rules as any other customer data,
  per the project constitution's Data Integrity & Privacy principle.)

## Clarifications

### Session 2026-12-16

- Q: Should the system send follow-up messages and support answers to customers automatically, or must a human always approve before anything reaches a customer? → A: A human must always review and explicitly approve, edit, or send every customer-facing message; full autonomy is out of scope for this feature.
- Q: What signals should the automatic lead score be based on? → A: A combination of recent activity recency, deal value, and time spent in the current stage, with the exact weighting left to the Assumptions below as a starting default that can be tuned later.
- Q: Where do the knowledge-base articles that back support answers come from? → A: A curated, internally maintained knowledge base that support staff author and approve; the AI only answers from that approved content, never from open-ended generation unconstrained by a source article.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: System MUST detect when an open Deal has had no recorded activity for longer than a
  configurable "follow-up threshold" (a default of 7 days if not otherwise configured) and
  automatically create a follow-up task with a drafted message for that Deal's owner.
- **FR-002**: System MUST NOT create a new follow-up task for a Deal that already has an
  outstanding, unresolved follow-up task; a new trigger updates the existing task instead of
  duplicating it.
- **FR-003**: System MUST NOT create follow-up tasks for Deals whose outcome is Won or Lost.
- **FR-004**: System MUST automatically cancel an outstanding follow-up task for a Deal as soon as
  new activity is recorded on that Deal.
- **FR-005**: System MUST require a human (the follow-up task's owner) to explicitly send, edit,
  snooze, or dismiss a drafted follow-up message; the system MUST NOT send any follow-up message
  to a customer on its own.
- **FR-006**: System MUST calculate and display a lead score on every Contact and open Deal, based
  on activity recency, deal value, and time spent in the current pipeline stage.
- **FR-007**: System MUST recalculate a Contact's or Deal's score whenever new activity is
  recorded against it, without requiring a manual refresh action beyond normal navigation.
- **FR-008**: System MUST mark a score as "provisional" when it is based on fewer than a defined
  minimum amount of activity data, and MUST show the user the main factors behind any score on
  request.
- **FR-009**: System MUST allow users to sort and filter lists of Contacts or Deals by their
  current score.
- **FR-010**: System MUST maintain a curated knowledge base of approved question/answer or
  question/article pairs that support staff author and keep up to date.
- **FR-011**: System MUST, given a submitted support question, attempt to match it to the
  knowledge base and produce a draft answer citing the matched article, or explicitly report that
  no confident match was found.
- **FR-012**: System MUST require a support rep to review and explicitly approve, edit, or reject
  a draft support answer before it is sent to a customer; the system MUST NOT send an AI-drafted
  answer to a customer automatically.
- **FR-013**: System MUST log, for every follow-up and every support answer, whether it was sent
  as-drafted, edited before sending, or dismissed/rejected, and by whom — extending the existing
  audit-trail requirement from `001-contacts-deals-pipeline` to these new actions.
- **FR-014**: System MUST use only the current, approved version of a knowledge-base article when
  generating a support answer; an edited or removed article MUST NOT continue to be served from
  a stale copy.
- **FR-015**: System MUST scope all follow-up tasks, lead scores, and knowledge-base content to a
  single organization, consistent with the multi-tenant isolation established in
  `001-contacts-deals-pipeline`.

### Key Entities

- **Follow-Up Task**: An automatically generated reminder-with-draft for a specific Deal. Holds
  the triggering reason, the drafted message, status (pending, sent, edited-and-sent, snoozed,
  dismissed, cancelled), the assigned owner, and timestamps.
- **Lead Score**: A computed value attached to a Contact or Deal. Holds the current numeric score,
  a "provisional" flag, the contributing factors used in the most recent calculation, and when it
  was last recalculated.
- **Knowledge Base Article**: A curated, approved piece of support content. Holds a title, body,
  approval status, the author/approver, and last-updated timestamp.
- **Support Question**: A question submitted for an answer. Holds the question text, the matched
  Knowledge Base Article (if any), the drafted answer, its review status (pending, approved,
  edited, rejected), who reviewed it, and the final answer actually sent (if any).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 90% of Deals that go quiet past their follow-up threshold have a follow-up task
  created within the automation's normal run cycle, with zero follow-up messages ever sent
  without an explicit human action.
- **SC-002**: Reps report being able to identify their top-priority open Deals using the score
  alone, without needing to manually review full deal history, in under 1 minute for a list of 50
  deals.
- **SC-003**: At least 50% of common support questions submitted against the knowledge base
  receive a usable draft answer (approved as-is or with only minor edits) on the first attempt.
- **SC-004**: 100% of support answers and follow-up messages that reach a customer are traceable
  in the audit trail to the human who approved or sent them.
- **SC-005**: Zero knowledge-base-sourced answers are sent citing an article version that was
  already edited or removed at the time of sending.

## Assumptions

- This feature builds on the existing Contact/Deal/Pipeline data model and multi-tenant isolation
  from `001-contacts-deals-pipeline`; it does not redefine those entities, only adds to them.
  Default lead-scoring weighting (recency, deal value, stage age) is a starting point that the
  organization can tune later; exact weighting formulas are an implementation-time decision, not
  a product-scope one.
- "Routine follow-up" in this feature refers to the no-activity/time-based trigger described in
  User Story 1; more sophisticated triggers (e.g., sentiment analysis of email replies) are out of
  scope for this feature and may be considered later.
- The knowledge base is authored and maintained by the organization's own support staff; this
  feature does not include crawling or importing external documentation sources.
- Every automated action in this feature (follow-up, score, support answer) operates within a
  single organization's data and respects that organization's existing user permissions; no new
  cross-organization capability is introduced.
- Multi-channel delivery of follow-ups and support answers (email, chat widget, SMS) is an
  implementation detail; this spec only requires that a human approves the content before any
  external send, not which channel carries it.
