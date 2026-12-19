# Feature Specification: Contacts, Deals & Sales Pipeline Management

**Feature Branch**: `001-contacts-deals-pipeline`

**Created**: 2026-12-16

**Status**: Draft

**Input**: User description: "a CRM for managing contacts, deals, and sales pipelines"

## Clarifications

### Session 2026-12-16

- Q: Will this CRM ever need to keep multiple separate customer organizations' data isolated from each other (true multi-tenant SaaS), or is it only for one team/company's own contacts and deals? → A: Multi-tenant — this CRM will serve multiple separate customer organizations with isolated data.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Manage Contacts (Priority: P1)

A sales user creates, views, edits, and deletes contact records (people and the companies they
work for) so the team has a single, shared source of truth for everyone they do business with.

**Why this priority**: Contacts are the foundation every other CRM capability depends on. Without
reliable contact records, deals and pipelines have nothing to attach to. This alone is a usable,
demonstrable product (a contact book).

**Independent Test**: Can be fully tested by creating a contact with name, email, phone, and
company, then finding it via search, editing a field, and deleting it — all without any deal or
pipeline functionality existing yet.

**Acceptance Scenarios**:

1. **Given** no existing contacts, **When** a user creates a contact with a name and email,
   **Then** the contact appears in the contact list and can be opened to view its details.
2. **Given** an existing contact, **When** a user edits that contact's phone number, **Then** the
   updated number is shown immediately and the change is attributed to that user.
3. **Given** an existing contact with no associated deals, **When** a user deletes that contact,
   **Then** the contact no longer appears in search results or lists.
4. **Given** a contact with the email address "jane@acme.com" already exists, **When** a user
   attempts to create another contact with the same email, **Then** the system warns them before
   the new record is saved.

---

### User Story 2 - Manage Deals (Priority: P2)

A sales user creates a deal (a potential sale) tied to one or more contacts, records its value,
expected close date, and tracks it through to a won or lost outcome.

**Why this priority**: Deals are what turns a contact list into a sales tool — they represent
revenue opportunities. This builds directly on User Story 1 (deals reference contacts) and is the
next layer of value after contacts alone.

**Independent Test**: Can be fully tested by creating a deal linked to an existing contact, setting
a monetary value and close date, editing those fields, and confirming the deal is listed and
searchable — independent of any pipeline visualization.

**Acceptance Scenarios**:

1. **Given** an existing contact, **When** a user creates a deal linked to that contact with a
   name and value, **Then** the deal appears in the deal list showing that contact, the value, and
   its current stage.
2. **Given** an existing deal, **When** a user updates its value or expected close date, **Then**
   the updated figures are reflected wherever the deal is displayed.
3. **Given** an existing deal, **When** a user marks it as Won or Lost, **Then** the deal is
   recorded with that outcome and excluded from active-pipeline totals going forward.
4. **Given** a contact with one or more deals that are not Won or Lost, **When** a user attempts
   to delete that contact, **Then** the system blocks the deletion until those deals are
   reassigned to another contact or archived.

---

### User Story 3 - Visualize & Manage the Sales Pipeline (Priority: P3)

A sales user views all open deals grouped by their current stage (e.g., New, Contacted, Qualified,
Proposal, Negotiation) and moves a deal from one stage to the next as the sale progresses.

**Why this priority**: This is the capability that makes the CRM a "pipeline" tool rather than a
flat list — it gives sales leadership and reps a shared view of where every deal stands. It
depends on User Stories 1 and 2 already existing.

**Independent Test**: Can be fully tested by taking two or more existing deals in different
stages, viewing them grouped by stage, moving one deal to the next stage, and confirming the
move is reflected in the grouped view and in that deal's stage-change history.

**Acceptance Scenarios**:

1. **Given** multiple open deals in different stages, **When** a user opens the pipeline view,
   **Then** deals are grouped and displayed under their current stage, with stage totals (count
   and combined value) visible.
2. **Given** an open deal in the "Qualified" stage, **When** a user moves it to "Proposal",
   **Then** the deal is shown under "Proposal" immediately and the date of that transition is
   recorded.
3. **Given** a deal moved through several stages, **When** a user views that deal's history,
   **Then** every stage transition is listed with who made the change and when.

---

### Edge Cases

- What happens when a user tries to create a deal without linking it to any contact? (Blocked — a
  deal MUST have at least one associated contact.)
- What happens when a user tries to move a Won or Lost deal back into an active stage? (Must be an
  explicit, confirmed action, since it reverses a closed outcome.)
- How does the system handle two users editing the same contact or deal at the same time? (Last
  write wins, but both changes are individually recorded in the audit trail per Constitution
  Principle V.)
- What happens when every deal is removed from a pipeline stage? (The stage still appears in the
  pipeline view, shown as empty, rather than disappearing.)
- What happens when a user searches for a contact or deal that does not exist? (An explicit
  "no results" state is shown, not an empty screen that looks broken.)
- What happens when a user attempts to view, edit, or link to a contact or deal belonging to a
  different organization? (Blocked and treated as not found — a user MUST NOT be able to confirm
  another organization's data exists.)

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: System MUST allow users to create a contact record with, at minimum, a full name,
  email address, phone number, and associated company name.
- **FR-002**: System MUST allow users to view, edit, and delete existing contact records.
- **FR-003**: System MUST allow users to search and filter contacts by name, company, or email.
- **FR-004**: System MUST warn a user when they create or edit a contact to an email address that
  matches an existing contact's email address, before the record is saved.
- **FR-005**: System MUST allow users to create a deal that is linked to at least one existing
  contact, recording a deal name, monetary value, expected close date, and current pipeline stage.
- **FR-006**: System MUST allow users to view, edit, and delete existing deals.
- **FR-007**: System MUST allow a deal to be marked as Won or Lost, and MUST exclude Won/Lost
  deals from active-pipeline totals while still keeping them visible in deal history.
- **FR-008**: System MUST block deletion of a contact that has one or more deals which are not
  Won or Lost, until those deals are reassigned to a different contact or explicitly archived.
- **FR-009**: System MUST provide a default sales pipeline consisting of an ordered sequence of
  named stages (e.g., New, Contacted, Qualified, Proposal, Negotiation, Won, Lost).
- **FR-010**: System MUST allow a user to move a deal from its current pipeline stage to any other
  stage, and MUST record the date and acting user of every stage transition.
- **FR-011**: System MUST display all open (not Won/Lost) deals grouped by their current pipeline
  stage, including a count and combined value per stage.
- **FR-012**: System MUST record an audit entry (who, what, when, and the before/after state) for
  every creation, edit, deletion, and pipeline-stage change made to a contact or a deal.
- **FR-013**: System MUST restrict all contact and deal data, and all pipeline views, to
  authenticated users only.
- **FR-014**: System MUST isolate every contact, deal, pipeline, and stage-transition record to
  the single organization it belongs to; a user authenticated under one organization MUST NOT be
  able to view, search, edit, or link to another organization's records under any circumstance.
- **FR-015**: System MUST associate every user account with exactly one organization at a time,
  and every record a user creates MUST be automatically scoped to that organization.

### Key Entities

- **Organization**: A separate customer of the CRM whose data is fully isolated from every other
  organization. Holds a name and the set of users, contacts, deals, and pipelines that belong to
  it. Every other entity below belongs to exactly one organization.
- **Contact**: A person the sales team does business with. Holds full name, email, phone,
  associated company, job title, free-text notes, the user who owns the relationship, the owning
  organization, and created/updated timestamps. May be linked to zero or more deals.
- **Deal**: A tracked sales opportunity. Holds a name, monetary value, currency, expected close
  date, current pipeline stage, outcome (open, Won, or Lost), the owning user, the owning
  organization, and created/updated timestamps. Linked to one or more contacts.
- **Pipeline**: The named sales process a deal moves through, scoped to a single organization.
  Holds an ordered list of stages.
- **Stage**: A single step within a pipeline (e.g., "Qualified"). Holds a name and its order
  within the pipeline; deals currently in that stage are derived from the deals themselves.
- **Stage Transition**: A record of a deal moving from one stage to another. Holds the deal,
  source stage, destination stage, acting user, and timestamp.
- **Audit Log Entry**: A record of any change made to a contact or deal. Holds the entity type and
  id, acting user, action taken, timestamp, and the before/after state where applicable.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A new user can create their first contact and their first deal, linked to that
  contact, within 5 minutes of first opening the system, without outside help.
- **SC-002**: Users can find a specific contact among 10,000+ contact records in under 5 seconds
  using search.
- **SC-003**: A sales user can see the full current state of their pipeline — every open deal,
  grouped by stage, with stage totals — in a single view without additional navigation.
- **SC-004**: Moving a deal from one pipeline stage to another takes 2 or fewer user actions.
- **SC-005**: 100% of contact and deal changes made during testing are traceable in the audit
  history, with zero changes that cannot be attributed to a user and a timestamp.
- **SC-006**: Attempting to delete a contact with active deals is blocked in 100% of cases during
  testing, with a clear explanation shown to the user of why it was blocked.
- **SC-007**: 100% of attempts to access another organization's contacts, deals, or pipeline data
  during testing are blocked, with no information about that data's existence revealed.

## Assumptions

- This CRM is multi-tenant: it serves multiple separate customer organizations, and each
  organization's contacts, deals, and pipeline data are fully isolated from every other
  organization's. A user belongs to exactly one organization at a time.
- Within a single organization, all of that organization's authenticated users can view and edit
  all of that organization's contacts and deals; per-record ownership is tracked for attribution
  and reporting, but no record is hidden from other users within the same organization in this
  initial scope. Fine-grained, per-role permissions within an organization are out of scope for
  this feature.
- The default pipeline stages (New, Contacted, Qualified, Proposal, Negotiation, Won, Lost) are a
  reasonable industry-standard starting point; customizing stage names or adding additional
  pipelines is out of scope for this feature and may be addressed later.
- Bulk import/export of contacts and deals (e.g., CSV) is out of scope for this feature; contacts
  and deals are created and edited one at a time.
- Integration with external systems (email, calendar, telephony, billing) is out of scope for this
  feature.
- A deal may be linked to more than one contact (e.g., multiple stakeholders at the same company),
  but every deal requires at least one linked contact.
