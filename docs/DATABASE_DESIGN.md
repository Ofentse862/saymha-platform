# SAYMHA Digital Platform: Database and Entity Design

Version: Phase 0 proposal, 9 December 2026. Status: awaiting founder approval. This is a design, not a migration. Table and column names are proposals that will be refined in phase 1 and recorded as migrations.

Contents

1. Principles and conventions
2. Database layout
3. Identity, profiles, roles and consent
4. Content, navigation and media
5. The application engine
6. Standings: membership, volunteering, research and representation
7. Programmes, events, chapters and partnerships
8. Learning and certificates
9. Research
10. Finance, notifications, settings and audit
11. Mapping to the Digital Readiness Plan data model
12. Single source of truth: who owns what
13. Integrity, indexing, validation and transactions
14. Retention, export and migration
15. Open points

The diagrams show the main entities and relationships only. The tables under each diagram list the columns that matter for design and the rules that are not obvious. Ordinary columns (created and updated times, internal ids) are described once in section 1.

---

## 1. Principles and conventions

**Principles**

1. An account is an identity and nothing more. Every organisational standing (member, volunteer, researcher, representative) is its own record, created only by an approved application, and can end on its own.
2. One owner per fact. Each table belongs to one module; other modules read it through the owner's actions or events (section 12).
3. Nothing sensitive is stored that no purpose needs. Fields were chosen from the privacy notice (document 10) and the plan's data inventory rule: every field has a purpose and an owner.
4. Decisions are records, not state. An approval is a row with a person, a time and a reason, not a status flag that something overwrote.
5. History is kept where the organisation may be asked "what happened and who decided", and removed on schedule where the retention policy says so.
6. Young people appear only as minimal records held by adults, after guardian consent.

**Conventions**

| Topic | Rule |
|---|---|
| Engine and character set | InnoDB, `utf8mb4`, a case-insensitive Unicode collation, so isiZulu, isiXhosa, Afrikaans, Sesotho and other South African names store and sort correctly. |
| Primary keys | `id` as an unsigned big integer for joins. A second column `uuid` (ULID) is the only identifier shown in addresses and exports, so sequential numbers are never exposed. |
| Time | Stored in UTC; shown in the person's local time (Africa/Johannesburg by default). Dates with no time of day (a date of birth, an agreement expiry) use date columns. |
| Money | Whole cents in an integer column with a three-letter currency code (ZAR). Never floating point. |
| Statuses | A short text column constrained by a CHECK clause to a fixed list, plus an index. Allowed transitions are enforced in the module's action, not by the column. |
| Soft deletion | Used only where an audit trail needs the row to remain (applications, payments). Elsewhere a row is archived with `archived_at` or removed by a retention job. |
| Foreign keys | Declared for every relationship, with `ON DELETE RESTRICT` unless the child is meaningless without the parent (answers belong to an application: `CASCADE`). |
| Retention | Every table that holds personal information has `retention_class` (a code from document 22) and `review_after` (a date). A scheduled job flags rows due for review (plan task H3). |
| Sensitive columns | Encrypted by the application with the key held in the environment (SECURITY.md section 5) for date of birth, guardian contact details and answers flagged sensitive on a form. Encrypted columns cannot be searched; searches use other fields. |
| Ownership columns | `created_by` and `updated_by` where staff create or change records. |
| Reference numbers | Human-readable references such as `SAY-APP-2027-000123` come from a counter table updated inside the same transaction as the insert. |

---

## 2. Database layout

Four of the ten permitted databases are used. Two more are held in reserve for a restore test and for a possible learning system. The names are placeholders; cPanel prefixes them with the account name.

| Database | Contents | Who can write |
|---|---|---|
| `core` | Everything in sections 3 to 10 except the audit log | The application user |
| `audit` | The append-only audit log | A second database user with INSERT and SELECT rights only, so the application cannot change or delete a row even if it is compromised |
| `core_staging` | A copy of the structure with synthetic data | The staging application user |
| `audit_staging` | As above | As above |

cPanel grants privileges per user per database, which is why the audit log sits in its own database rather than in a protected table. Migrations on the audit database run under a separate maintenance user that the application never holds.

---

## 3. Identity, profiles, roles and consent

```mermaid
erDiagram
  users ||--|| profiles : has
  users ||--o{ role_assignments : holds
  roles ||--o{ role_assignments : "given as"
  roles ||--o{ role_permissions : contains
  permissions ||--o{ role_permissions : "listed in"
  users ||--o{ consents : gives
  consent_texts ||--o{ consents : "version shown"
  users ||--o{ login_events : records
  users ||--o{ data_requests : makes
```

| Table | Key columns | Notes |
|---|---|---|
| `users` | email, email_verified_at, password_hash, two_factor_secret (encrypted), two_factor_confirmed_at, recovery_codes (encrypted), status (active, suspended, closed), last_login_at, locale | Identity only. No role, no membership. Email is unique. `status` can lock an account without deleting it. |
| `profiles` | user_id, first_name, last_name, preferred_name, phone, province, language, date_of_birth (encrypted), age_confirmed_at, accessibility_needs_note (optional, with consent) | One per user. Date of birth is used to apply the age rule and is not shown in lists. No identity number column exists. |
| `roles` | name, description, is_system, scope_type (global, chapter, programme, own) | Editable by a Super Administrator. System roles cannot be deleted. |
| `permissions` | key (for example `applications.review`), module, description, scope_type | Defined in code and synchronised on deployment. Not editable in the interface, because only code can enforce a permission. |
| `role_permissions` | role_id, permission_id | Which permissions a role bundles. |
| `role_assignments` | user_id, role_id, scope_type, scope_id, starts_at, ends_at, granted_by, reason, revoked_at, revoked_by | The only way staff access is granted. Scoped (a chapter, a programme), time-limited, and reversible, with the grantor recorded. |
| `consent_texts` | purpose, version, wording, language, effective_from | The exact wording a person saw. Immutable once published. |
| `consents` | user_id or subject_person_id, purpose, consent_text_id, method, given_at, given_by (for guardian consent on behalf of someone), withdrawn_at | Never edited. Withdrawal adds a timestamp. Retention class: up to three years after the programme, per document 22. |
| `login_events` | user_id, outcome, ip_prefix, user_agent_hash, at | Kept short-term for abuse detection. IP stored truncated. |
| `data_requests` | user_id, kind (access, correction, deletion, objection), received_at, due_at, state, handled_by, outcome_note | Supports the rights described in document 10. Deadlines are tracked. |

Rules: a row in `role_assignments` is required for every administrative permission. There is no permission field on `users`. A policy denies by default. Deleting an account anonymises the profile, ends role assignments and retains only what the retention schedule requires.

---

## 4. Content, navigation and media

```mermaid
erDiagram
  pages ||--o{ page_revisions : "versioned by"
  pages ||--o{ pages : "parent of"
  pages ||--o{ page_blocks : composed_of
  articles ||--o{ article_revisions : "versioned by"
  articles }o--o{ taxonomy_terms : tagged
  menus ||--o{ menu_items : contains
  menu_items }o--o| pages : links_to
  media_items ||--o{ media_usages : "used in"
  media_items ||--o{ media_consents : "covered by"
  homepage_sections }o--o| pages : features
```

| Table | Key columns | Notes |
|---|---|---|
| `pages` | slug, parent_id, template, title, status (draft, in_review, scheduled, published, archived), visibility (public, signed_in, role_limited), publish_at, unpublish_at, seo_title, seo_description, canonical_url, og_media_id, locale, translation_group_id, requires_second_approval | Policy pages set `requires_second_approval`. |
| `page_blocks` | page_id, position, type, data (JSON, validated against a schema per block type) | The editable body. |
| `page_revisions` | page_id, snapshot (JSON), saved_by, saved_at, note | Every save. Allows compare and restore. |
| `articles` | type (news, announcement, report), title, slug, summary, body blocks, author_id or author_name, published_at, expires_at, featured, status | Announcements can expire. |
| `taxonomy_terms` | vocabulary (category, tag, pillar, programme_category, publication_type), name, slug | Shared across modules so a pillar tag on a programme and a publication is the same term. |
| `menus`, `menu_items` | menu key (main, header, footer), label, target (page, url, route), position, visibility | Navigation is data. |
| `homepage_sections` | key, type, position, enabled, config (JSON referencing real records) | The configurable homepage. |
| `redirects` | from_path, to_path, code | Created automatically when a slug changes. |
| `media_items` | uuid, disk (public or private), path, original_name, mime_type (checked), size, width, height, alt_text, caption, kind (image, document, report, resource, logo), uploaded_by, checksum | Alternative text is required before an image can be used in content. |
| `media_usages` | media_item_id, usable_type, usable_id | Which records use a file. Blocks deletion while in use. |
| `media_consents` | media_item_id, consent_id, scope (image, use, channel), expires_at | Every image of a person links to a consent record (documents 7 and 21). A public image of a person without one cannot be published. |
| `documents` | document_type (policy, annual_report, governance), version, effective_from, supersedes_id, media_item_id, accessibility_status | Versioned institutional documents. Old versions remain available. |

---

## 5. The application engine

```mermaid
erDiagram
  forms ||--o{ form_versions : "versioned as"
  form_versions ||--o{ form_fields : defines
  application_types }o--|| forms : uses
  application_types }o--|| workflows : follows
  workflows ||--o{ workflow_stages : has
  application_types ||--o{ applications : receives
  form_versions ||--o{ applications : "answered against"
  users ||--o{ applications : submits
  applications ||--o{ application_answers : contains
  applications ||--o{ application_files : attaches
  applications ||--o{ application_stage_history : "moves through"
  applications ||--o{ application_reviews : "assessed by"
  assessment_criteria ||--o{ review_scores : scored_in
  application_reviews ||--o{ review_scores : contains
  applications ||--o{ application_notes : "internal notes"
  applications ||--o{ information_requests : "asks for more"
  applications ||--o| decisions : "ends in"
```

| Table | Key columns | Notes |
|---|---|---|
| `application_types` | key (membership, volunteer, employment, internship, programme_participation, chapter_establishment, research_submission, fellowship, award, other), name, form_id, workflow_id, creates (membership, volunteer, researcher, chapter, none, ...), opens_at, closes_at, requires_account, eligibility_rule, retention_class | Adding an opportunity is a row. `requires_account` is false for partnership enquiries and contact forms. |
| `forms` | name, description | |
| `form_versions` | form_id, version, status (draft, published, retired), published_at | Immutable once published. |
| `form_fields` | form_version_id, key, type (short_text, long_text, email, telephone, date, dropdown, multiple_selection, single_choice, file, checkbox, consent), label, help_text, required, options (JSON), show_if (JSON rule), is_eligibility, sensitive, position | Validated against a schema when a version is published. `sensitive` triggers encryption of the answer. |
| `workflows` and `workflow_stages` | workflow_id, key, label, position, is_terminal, outcome (approved, rejected, withdrawn), required_permission, notify_template | Stages and who may move an application out of them are data. |
| `applications` | uuid, reference_no, application_type_id, form_version_id, user_id (null for unauthenticated enquiries), applicant_snapshot (JSON), current_stage_id, status, submitted_at, assigned_to, retention_class, review_after | Reference number is generated at submission. `applicant_snapshot` keeps the applicant's details as at submission for history. |
| `application_answers` | application_id, field_key, value (encrypted when sensitive) | One row per answered field. |
| `application_files` | application_id, field_key, media_item_id | Private disk only. |
| `application_stage_history` | application_id, from_stage_id, to_stage_id, moved_by, moved_at, note | Append-only. |
| `application_reviews` | application_id, reviewer_id, assigned_by, assigned_at, due_at, completed_at, recommendation, blind (bool) | The reviewer cannot be the applicant or a conflicted person. |
| `assessment_criteria`, `review_scores` | application_type_id, name, max_score, weight; review_id, criterion_id, score, comment | Scoring per type. |
| `application_notes` | application_id, author_id, body, created_at | Internal. Never shown to the applicant. |
| `information_requests` | application_id, requested_by, message, due_at, responded_at, response_note | The only channel for asking applicants for more. |
| `decisions` | application_id, decided_by (not null), decision (approved, rejected), reason, decided_at | One per application. `decided_by` is required and must be a person with the decision permission. No job or integration may write this table (checked by a test). |

---

## 6. Standings: membership, volunteering, research and representation

```mermaid
erDiagram
  users ||--o{ memberships : "may hold"
  membership_categories ||--o{ memberships : classifies
  applications ||--o| memberships : "approved into"
  users ||--o{ volunteers : "may hold"
  applications ||--o| volunteers : "approved into"
  volunteers ||--o{ volunteer_onboarding_steps : completes
  volunteers ||--o{ volunteer_placements : "placed in"
  volunteers ||--o{ service_hours : logs
  programmes ||--o{ volunteer_placements : hosts
  users ||--o{ researchers : "may hold"
  users ||--o{ chapter_representatives : "may hold"
  users ||--o{ institutional_representatives : "may hold"
  chapters ||--o{ chapter_representatives : has
  institutions ||--o{ institutional_representatives : has
```

| Table | Key columns | Notes |
|---|---|---|
| `membership_categories` | name, can_vote, min_age, requires_guardian_consent, fee_cents, duration_months, renewable, active | Seeded provisionally from the Constitution (founding, full, youth, honorary) and editable. The Constitution says it is a proposal pending adoption and legal review, so the seeds are marked provisional. |
| `memberships` | user_id (null for a guardian-held youth record), person_ref, category_id, application_id (not null), status (active, lapsed, suspended, ended), started_on, expires_on, renewed_from_id, directory_opt_in, ended_reason | An approved application is required. A youth member row has no `user_id`; it points to a `learner_records` person and a guardian consent (section 7). |
| `volunteers` | user_id, application_id (not null), status (approved, onboarding, ready, placed, paused, ended), approved_at, supervisor_id, screening_status (not_required, pending, cleared, not_cleared), screening_verified_on, screening_verified_by, retention_class | Screening is held as status, date and verifier only. No report content is stored. |
| `volunteer_onboarding_steps` | volunteer_id, step_key, required, completed_at, verified_by, source (course, manual) | The mandatory induction course and safeguarding training are created here automatically when the volunteer is approved. Each is a separate gate. |
| `volunteer_placements` | volunteer_id, programme_id or chapter_id, role_title, starts_on, ends_on, approved_by, children_involved (bool) | Cannot be saved with `children_involved` unless the onboarding steps and screening are satisfied. A database trigger is not used; the action and a test enforce it. |
| `service_hours` | volunteer_id, placement_id, date, hours, recorded_by, verified_by | |
| `volunteer_notes` | volunteer_id, author_id, kind (supervision, administrative), body | Restricted by permission. |
| `researchers` | user_id, application_id (not null), affiliation, orcid (optional), research_network_opt_in, status | Researcher is a standing, not a free-text claim. |
| `chapter_representatives` | user_id, chapter_id, application_id, title, starts_on, ends_on | Grants scope to one chapter's workspace through a role assignment. |
| `institutional_representatives` | user_id, institution_id, application_id, position_title, verified_by | Representatives of schools and partners. |

Each standing table is created only by the module that owns it, in reaction to the `ApplicationApproved` event. A unique index on `(application_id)` prevents one approval creating two records.

---

## 7. Programmes, events, chapters and partnerships

```mermaid
erDiagram
  programmes ||--o{ programme_activities : has
  programmes ||--o{ milestones : has
  programmes ||--o{ indicators : measured_by
  indicators ||--o{ indicator_results : records
  programmes ||--o{ programme_budgets : funded_by
  programmes ||--o{ expenditures : spends
  programmes ||--o{ programme_partners : with
  institutions ||--o{ programme_partners : joins
  programmes ||--o{ programme_participants : enrols
  programmes ||--o{ events : runs
  events ||--o{ event_registrations : takes
  chapters ||--o{ chapter_meetings : holds
  chapters ||--o{ chapter_reports : files
  chapters ||--o{ events : hosts
  institutions ||--o{ institution_contacts : lists
  institutions ||--o{ agreements : signs
  institutions ||--o{ partnership_enquiries : starts
  learner_records ||--o{ guardian_links : "linked to"
  guardians ||--o{ guardian_links : "responsible for"
  learner_records ||--o{ programme_participants : "adult-entered"
```

| Table | Key columns | Notes |
|---|---|---|
| `programmes` | name, slug, kind (ongoing, project, campaign, event_series), category_id, pillar_id, description, objectives, target_population, geographic_coverage, coordinator_id, status (planning, active, paused, closed, archived), publish status, starts_on, ends_on | Kind separates ongoing programmes, temporary projects, campaigns and individual events as the brief requires. School Mental Health Advocacy is a programme, not a volunteer category. |
| `programme_activities`, `milestones` | programme_id, title, due_on, completed_on, owner_id | |
| `indicators`, `indicator_results` | programme_id, name, kind (output, outcome), unit, target; indicator_id, period, value, evidence_note, recorded_by | The output versus outcome distinction is a required column. An outcome indicator must name its measurement method. |
| `programme_budgets`, `expenditures` | programme_id, amount_cents, period; programme_id, amount_cents, description, supplier, document_media_id, recorded_by | Project-level tracking, not a general ledger (section 14 of ARCHITECTURE.md, question 21). |
| `programme_partners` | programme_id, institution_id, role | |
| `programme_participants` | programme_id, participant_type (user, learner_record), user_id or learner_record_id, status, consent_id | Adults who hold an account point to `user_id`. A young person is a `learner_record` entered by an authorised adult. In phase 2 only adult participants are enabled; learner participants stay off until the minor-data gate (IMPLEMENTATION_ROADMAP.md) is passed. |
| `learner_records` | code, first_name_or_code, age_band, grade, school_institution_id, language, created_by, guardian_consent_id (not null), status | Minimum fields only (plan rule). No account. Created only after guardian consent exists. |
| `guardians`, `guardian_links` | name, relationship, contact (encrypted); learner_record_id, guardian_id, consent_id | Contact used only for the purposes stated in the privacy notice. |
| `events` | title, kind, programme_id, chapter_id, starts_at, ends_at, location_text, online_link (private until registered), capacity, registration_opens_at, closes_at, fee_cents, status | |
| `event_registrations` | event_id, user_id or learner_record_id, status, registered_at, attended, checked_in_by | Attendance for learners is reduced to totals after the period in document 22. |
| `chapters` | name, province, coverage, status (proposed, approved, active, paused, closed), application_id (not null for approved chapters), approved_at, approved_by | A chapter cannot become `approved` without a decision record. |
| `chapter_meetings`, `chapter_reports` | chapter_id, date, summary, attendance_total, filed_by | |
| `institutions` | name, category (school, university, ngo, government, company, other), province, district, status, relationship_owner_id | |
| `institution_contacts` | institution_id, name, role, email, phone, consent_note | Adults only. |
| `partnership_enquiries` | institution_name, contact_name, contact_email, message, received_at, application_id, status | Enter from the public form without an account. Reviewed through the application engine. |
| `agreements` | institution_id, kind (mou, agreement, other), media_item_id, signed_on, expires_on, owner_id, status | Expiry reminders from the scheduler. |
| `correspondence`, `meetings` | institution_id, date, summary, recorded_by | Notes about contact with the institution. |

---

## 8. Learning and certificates

```mermaid
erDiagram
  courses ||--o{ course_versions : "versioned as"
  course_versions ||--o{ modules : contains
  modules ||--o{ lessons : contains
  course_versions ||--o{ assessments : tests
  assessments ||--o{ questions : has
  questions ||--o{ question_options : offers
  users ||--o{ enrolments : takes
  course_versions ||--o{ enrolments : "enrolled in"
  enrolments ||--o{ lesson_progress : tracks
  enrolments ||--o{ assessment_attempts : makes
  assessment_attempts ||--o{ attempt_answers : holds
  enrolments ||--o| certificates : earns
  certificates ||--o{ certificate_checks : verified_by
  courses }o--o{ collections : "shown in"
```

| Table | Key columns | Notes |
|---|---|---|
| `courses` | slug, title, summary, type (certificate, open_learning, volunteer_pathway, institutional, professional), collection_id, duration_hours, fee_cents (0 for free), audience, entry_requirements, status | The eight proposed courses are seeded as drafts, with fees and hours marked "proposed, must be reviewed before launch". |
| `collections` | key, name | Two seeded rows: Mind and Wellbeing; Neurodiversity and Inclusion. A third requires a Super Administrator. |
| `course_versions` | course_id, version, learning_objectives, pass_mark_percent (default 70), max_attempts, published_at | Immutable once learners enrol, so a certificate always refers to the content learned. |
| `modules`, `lessons` | version_id, position, title; module_id, type (reading, video_link, document, activity), body blocks, estimated_minutes | Lessons use the same block system as pages, with alternative text and caption requirements. |
| `assessments`, `questions`, `question_options` | version_id, title, weighting; type (single, multiple, short_text), prompt, points, correct flag | Automatic marking for choice questions. Short text is marked by a person. |
| `enrolments` | user_id, course_version_id, source (self, assigned_volunteer, institution, admin), payment_id (null if free), status (active, completed, failed, withdrawn), enrolled_at, completed_at, progress_percent | Created through the Learning module only. An assignment from volunteer onboarding is a source, not a separate list. |
| `lesson_progress` | enrolment_id, lesson_id, completed_at | |
| `assessment_attempts`, `attempt_answers` | enrolment_id, assessment_id, started_at, submitted_at, score_percent, passed, marked_by; attempt_id, question_id, answer | |
| `course_feedback` | enrolment_id, rating, comment | Optional. |
| `certificates` | uuid, verification_code (random, unguessable), enrolment_id, issued_at, issuer_label ("SAYMHA institutional certificate"), status (valid, revoked), revoked_reason, holder_name_snapshot, course_title_snapshot | Snapshots keep the certificate stable if names change. The wording never implies SAQA or NQF accreditation. |
| `certificate_checks` | certificate_id, checked_at | Counts of verification lookups, no visitor identity stored. |
| `institutional_trainings` | institution_id, title, proposal_media_id, status, sessions, participant totals | The institutional training workflows from the brief. Participant registration for under-18 groups uses learner records, off until the minor-data gate. |

A completed enrolment emits `CourseCompleted`. Volunteering listens and ticks the onboarding step. No other module writes learning records.

---

## 9. Research

```mermaid
erDiagram
  research_items }o--o{ taxonomy_terms : tagged
  research_items }o--o| publication_series : "belongs to"
  research_items ||--o{ research_authors : credits
  applications ||--o| research_submissions : "intake for"
  research_submissions ||--o{ submission_files : attaches
  research_submissions ||--o{ editorial_rounds : "goes through"
  editorial_rounds ||--o{ submission_reviews : receives
  research_submissions ||--o| research_items : "published as"
  research_submissions ||--o{ research_ethics_records : "carries"
```

| Table | Key columns | Notes |
|---|---|---|
| `research_items` | uuid, kind (journal_article, report, working_paper, brief, policy_document, resource, other), origin (saymha, external), title, abstract, publication_date, external_url, media_item_id (null unless legally permitted), licence, doi, series_id, status, showcase_featured | The library distinguishes SAYMHA publications from external scholarship. A file upload requires a recorded licence or permission. |
| `research_authors` | research_item_id, name, affiliation, user_id (optional), position | Names of people who have not consented to their data being shown are not exposed beyond the citation. |
| `publication_series` | name, kind (working_paper_series, research_brief), numbering | |
| `research_submissions` | application_id (not null), researcher_id, type (proposal, manuscript, abstract, other), title, abstract, status (received, with_editor, in_review, revision_requested, accepted, declined, published, withdrawn), blind_review, editor_id | Intake is an application; this table takes over once accepted for editorial review. |
| `submission_files` | submission_id, round_id, media_item_id, kind (manuscript, supporting, revised) | Private disk. |
| `editorial_rounds` | submission_id, number, opened_at, decision, decided_by, decided_at | The editorial decision is human, as with all decisions. |
| `submission_reviews` | round_id, reviewer_id, assigned_at, due_at, submitted_at, recommendation, comments_to_author, comments_to_editor | The reviewer sees the manuscript through a view that hides author fields when `blind_review` is true. |
| `research_ethics_records` | submission_id, requires_ethics_approval, reference, approving_body, checked_by | Document 11 is the framework. The platform stores the reference and who verified it, not the approval itself. |
| `research_opportunities`, `research_network_entries` | title, description, deadline, link; researcher_id, public_blurb, consent_id | The Research Network directory is opt-in with a consent record. |

---

## 10. Finance, notifications, settings and audit

```mermaid
erDiagram
  payments ||--o{ payment_events : "reported by"
  payments ||--o{ refunds : reversed_by
  payments ||--o| receipts : evidenced_by
  donations ||--|| payments : paid_by
  sponsorships ||--o{ payments : "funded by"
  enrolments ||--o| payments : "paid by"
  event_registrations ||--o| payments : "paid by"
  notification_templates ||--o{ outbound_messages : "rendered as"
  users ||--o{ notification_preferences : sets
  users ||--o{ in_app_notifications : receives
  settings ||--o{ settings : "grouped"
  help_directory_entries ||--o{ help_verifications : "checked by"
```

### Finance

| Table | Key columns | Notes |
|---|---|---|
| `payments` | uuid, purpose (donation, sponsorship, course, event, training, other), payer_user_id (nullable), payer_name, payer_email, amount_cents, currency, provider, provider_reference, status (pending, paid, failed, cancelled, refunded, partially_refunded), paid_at, subject_type, subject_id | One row per payment attempt. A unique index on `(provider, provider_reference)` makes webhook processing idempotent. **No card number, expiry, security code or card token is stored.** |
| `payment_events` | payment_id, type, payload (JSON, with sensitive fields removed), received_at, signature_valid | The raw record of what the provider reported, for reconciliation. |
| `donations` | payment_id, donor_user_id (nullable), anonymous (bool), designation (general, programme_id), message, recurring_plan_id | Donors who give anonymously are not linked to an account. |
| `sponsorships` | sponsor_user_id, pool_id, amount_cents, frequency, status, started_on, ended_on | **Provisional.** Designed around a pooled fund with no child profiles. The final structure waits for the answer to question 20 in ARCHITECTURE.md. No table in the platform stores a child's identity in connection with a sponsor. |
| `receipts` | payment_id, number, issued_at, wording_version, media_item_id | Wording and tax lines are configurable and off by default. |
| `refunds` | payment_id, amount_cents, reason, requested_by, approved_by, provider_reference, status | A refund needs a second person. |
| `reconciliations` | period, provider_report_media_id, matched_count, unmatched_count, reconciled_by, reconciled_at | Match payments to the provider's settlement report. Output goes to the accountant. |
| `expenditures`, `programme_budgets` | See section 7 | |

### Notifications

| Table | Key columns | Notes |
|---|---|---|
| `notification_templates` | key, channel (email, in_app), locale, subject, body (with a whitelist of variables), version, active | Editable in the dashboard with a preview. Bodies never contain sensitive detail. |
| `notification_rules` | event_key, template_key, audience, throttle_minutes, digest | Which event sends what to whom, and how often. |
| `notification_preferences` | user_id, category, channel, enabled | Required notices (account, safeguarding of the person's own record) cannot be switched off. |
| `in_app_notifications` | user_id, template_key, data, read_at | |
| `outbound_messages` | user_id, channel, template_id, to_address, status (queued, sent, failed, bounced), provider_message_id, sent_at | Delivery log. Message bodies are not stored after sending, only the template version and variables. |
| `broadcasts` | audience_definition, template_id, sent_by, sent_at, recipient_count | Group notices and membership communications. Subject to the consent and marketing rules in document 21. |

### Settings and help directory

| Table | Key columns | Notes |
|---|---|---|
| `settings` | group, key, value (JSON), is_secret_pointer, updated_by | Site name, contact details (empty until provided), feature flags (for example `learners_enabled`), age rule, thresholds. Secrets stay in the environment, not here. |
| `help_directory_entries` | organisation, service, coverage_area, contact_text, source_url, category, status, verified_by, verified_on, last_checked_on | Empty at launch. An entry cannot be published without `verified_by` and `verified_on`. A job flags entries older than six months. |

### Reporting and operational tables

| Table | Notes |
|---|---|
| `report_definitions` | Saved report queries by name, owner, filters. No stored results containing personal data. |
| `export_jobs` | Who requested what export, when, where it was written, when it was deleted. Exports are temporary and removed after a short period. |
| `counters` | Reference number counters per type and year. |
| `jobs`, `failed_jobs`, `sessions`, `cache`, `password_reset_tokens` | Framework tables. Sessions store user id and expiry, not page content. |

### Audit (separate database)

| Table | Key columns | Notes |
|---|---|---|
| `audit_events` | id, occurred_at, actor_user_id, actor_role_context, action, subject_type, subject_uuid, outcome (permitted, refused, failed), reason, metadata (JSON, no sensitive values), ip_prefix, user_agent_hash, prev_hash, row_hash | Insert and select only. Each row holds a hash of its own content and of the previous row, so removal or alteration is detectable. A weekly job emails the latest hash to two named people as an external anchor. Covers sign-ins, role changes, exports, reads of sensitive records, decisions, deletions, and every refused access to a restricted record. |

---

## 11. Mapping to the Digital Readiness Plan data model (Appendix C)

| Plan entity | Table(s) here | Note |
|---|---|---|
| Person (adult) | `users` and `profiles` | Plus the standing tables. No identity number. |
| Learner | `learner_records` | Created after guardian consent; entered by staff; no account. |
| Guardian | `guardians`, `guardian_links` | |
| Organisation (school or partner) | `institutions`, `institution_contacts` | |
| Chapter | `chapters` and chapter tables | Public view limited to name and province. |
| Programme and session | `programmes`, `programme_activities`, `events` | A session is an event within a programme. |
| Attendance | `event_registrations` | Reduced to totals after the document 22 period. |
| Consent | `consents` and `consent_texts` | Immutable; withdrawal adds a timestamp. |
| Volunteer application and status | `applications`, `volunteers` | |
| Training record | `volunteer_onboarding_steps`, `enrolments` | |
| Agreement | `agreements` (partners) and `consents` (people) | Version locked. |
| Referral directory entry | `help_directory_entries` | Flag after six months. |
| Restricted case pointer | Not stored | Decision 4: no safeguarding pointer in the platform at all in phases 1 to 4, unless the Safeguarding Lead asks for a reference number field; if so, it is one opaque string with no link to a person. |
| Donation and donor | `donations`, `payments` | No children's data. |
| Audit log | `audit_events` (separate database) | |
| Content item | `pages`, `articles`, `media_items`, `media_consents` | Images link to the consent register. |

The plan's retention classes map to the `retention_class` column on each table above.

---

## 12. Single source of truth: who owns what

| Fact | Owner | Others obtain it by |
|---|---|---|
| Who a person is, and their login | Identity (`users`, `profiles`) | Reading the profile through the module's action |
| Whether a person is a member | Membership (`memberships`) | `Membership::isActive(user)` |
| Whether a person is a volunteer, and if cleared to be placed | Volunteering | `Volunteering::isCleared(user, role)` |
| Whether a person passed a course | Learning (`enrolments`, `certificates`) | `CourseCompleted` event; `Learning::hasPassed(user, course)` |
| An application and its decision | Applications | Events `ApplicationSubmitted`, `ApplicationDecided` |
| A published page | Content | Cache and the content action |
| A payment and its status | Finance | `PaymentSucceeded` event |
| A research submission | Research | Events |
| A partner institution | Partnerships (`institutions`) | Institution id references in programmes and training |
| A person's consent | Identity (`consents`) | `Consent::hasValid(person, purpose)` |
| An audit trail | Audit database | Read-only screen |
| A learner's attendance, as a total | Events | Report queries |

If a specialist system is added later (Moodle, for example), this table is amended first, and the owner of a fact changes to that system by decision, with Core reading it through an interface. A fact never has two owners.

---

## 13. Integrity, indexing, validation and transactions

**Integrity.** Foreign keys everywhere. Unique indexes where the rules say "one": one decision per application; one standing per approving application; one provider reference per payment; one email per account. CHECK constraints for statuses and for simple rules (hours are positive; an end date is not before a start date). The rules that span tables (a placement involving children requires onboarding and screening) are enforced in the action inside a transaction and by a test, because MariaDB triggers are hard to review and to test.

**Indexing.** Every foreign key is indexed. Additional indexes follow the screens: applications by `(application_type_id, status, submitted_at)` and `(assigned_to, status)`; role assignments by `(user_id, ends_at)`; articles and pages by `(status, publish_at)`; events by `(starts_at, status)`; enrolments by `(user_id, status)`; payments by `(status, paid_at)`; help entries by `last_checked_on`. Full-text indexes on page and article text, programme descriptions and research item title and abstract. Indexes are reviewed against the real query log at the end of each phase, not guessed ahead of time.

**Validation.** Laravel form requests validate every input on the server; form definitions are validated against a schema when published; block data is validated against a per-block schema when a page is saved; the database enforces the final line with types, lengths, keys and checks.

**Transactions.** Every action that changes more than one table runs in a single transaction. Reference-number allocation, application submission with its files and notifications, decision with its resulting standing and onboarding assignments, payment confirmation with enrolment and receipt, and refunds are each one transaction, with notifications queued after commit so that an email is never sent for work that rolled back. Webhook handling is idempotent.

**Concurrency.** Locks are taken on the row being decided so that two people cannot decide one application at once. Event capacity is enforced with a locked count inside the registration transaction.

---

## 14. Retention, export and migration

**Retention.** Document 22 supplies the classes. The platform stores the class and the review date, flags rows when due, and offers the Information Officer a list for approval, then runs the deletion or reduction (for attendance, to totals). Deletion also removes related files. Backups hold deleted data until they expire, which is stated in the privacy notice (plan H13).

**Export and portability (brief 22.9).** Three exports are built in phase 1 and extended each phase: a complete database dump with the schema and migrations; one CSV or JSON file per module, with a data dictionary; and a bundle of files with a manifest and checksums. A person's own data can be exported from My SAYMHA (document 10 rights). Exports are queued, encrypted if they contain personal data, and deleted after download or after a set time. The uuid and reference columns mean that records can be matched in a new system.

**Migration.** The schema is created and changed only by migrations, committed in order, with a down path where reversible. Seed data (permissions, the provisional membership categories, notification templates, the two Open Learning collections, the eight proposed courses as drafts) is separate from migrations and is marked as seed content so it can be reviewed and edited.

---

## 15. Open points

1. Sponsorship structure waits for question 20.
2. Membership categories are provisional until the Constitution is adopted.
3. The rule for what the public certificate verification page shows waits for question 15.
4. The final column lists will change when each module is built; the principles and the ownership table will not.
5. Whether a media package or the own media module is used is decided at the start of phase 1, based on its inode footprint on the host.
