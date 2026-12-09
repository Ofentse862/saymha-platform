# SAYMHA Digital Platform: Security, Privacy and Safeguarding Design

Version: Phase 0 proposal, 9 December 2026. Status: awaiting founder approval.

This document states the protections the platform is designed to have. It is a design, not a certification. SAYMHA holds no security certification or accreditation as a result of it, and none is claimed anywhere in the platform or its documents. The language used for privacy is "POPIA-conscious": the design follows the Protection of Personal Information Act and the organisation's own privacy notice (document 10), and the Information Officer remains responsible for compliance decisions.

Contents

1. Principles and threat picture
2. Data classification
3. Authentication and sessions
4. Authorisation
5. Encryption and key management
6. File uploads
7. Forms, input and common web vulnerabilities
8. API endpoints, webhooks and rate limiting
9. Hosting and deployment security
10. Logging, audit and monitoring
11. Accessibility as part of safe use
12. Privacy design under POPIA
13. Safeguarding in the platform
14. Backups and recovery
15. Payment security
16. Incident response
17. Testing and independent review
18. What is deliberately not claimed

---

## 1. Principles and threat picture

Principles: collect the least; separate the dangerous from the public; deny by default; log what matters and protect the log; make the secure way the easy way for staff; assume that a mistake will happen and limit its reach; keep children's information out wherever a purpose does not require it.

Who and what the design defends against, in rough order of likelihood for an organisation of this kind:

| Threat | Example | Main defences |
|---|---|---|
| Stolen or guessed staff passwords | Phishing, reused passwords | Mandatory second factor for staff, breach-aware password rules, short staff sessions, sign-in alerts |
| A staff member seeing more than they should | Curiosity, error, a former volunteer whose access was not removed | Scoped, time-limited roles; deny by default; audit of reads of sensitive records; access review each quarter |
| Mistakes in code or configuration | A missing permission check, a public file that should be private | Policies on every action, a permission test matrix, private storage by default, review of every change |
| Automated attacks on a public site | Credential stuffing, spam, form abuse, scanners | Rate limits, honeypots, the host's firewall and malware scanning, cached public pages with no sign-in surface |
| Malicious or accidental file uploads | An infected PDF, an executable disguised as an image | Type allow-list, content checks, random names, no execution from upload folders, private storage |
| Theft or loss of a backup or an export | A downloaded report left on a laptop | Encrypted backups and exports, short life for exports, access logging |
| Payment fraud | Fake donations, chargebacks | Hosted checkout, verified provider notifications, reconciliation, refund approval by a second person |
| Insider or developer misuse | A developer reading production data | No real data in staging or development, separate deploy key, audit, least privilege on the host |
| Targeted attack | A hostile actor aiming at an organisation that works on contested issues | Independent review, minimal public information about named individuals, monitoring |

The platform does not defend against a fully compromised hosting account or provider. The mitigations are the separate audit database, off-site encrypted backups, an external anchor for the audit log, and keeping the most sensitive material (safeguarding case content) out of the platform altogether.

---

## 2. Data classification

| Class | Examples | Handling |
|---|---|---|
| Public | Published pages, news, programme listings, public policy documents, the Help now directory | Cached; changes go through publishing rules |
| Internal | Draft content, internal notes on pages, settings | Staff only |
| Personal | Names, emails, phone numbers, profile, application answers, volunteer and member records | Role-scoped access; audit on sensitive reads; retention class; exportable on request |
| Sensitive personal | Date of birth, guardian contact, application answers marked sensitive, screening status, research submissions under review, employment applications | As personal, plus column encryption where stored, tighter roles, every read logged |
| Children's information | Learner records, guardian links, guardian consents | Minimum fields; adult-entered; guardian consent first; no accounts; no free text; restricted roles; deletion on withdrawal; behind gate G4 |
| Financial | Payments, donations, receipts, refunds | Finance role only; no card data stored; audit |
| Safeguarding content | Concerns, disclosures, referral details | **Not stored in the platform.** Held by the Safeguarding Lead under document 7. At most one opaque reference number |

Health and mental health information about identifiable people is not collected by the platform. Application forms and the website do not ask for diagnoses, medication, abuse details or similar (a rule from the Digital Readiness Plan). Accessibility needs are collected only as adjustments, only where a person chooses to give them, and with consent.

---

## 3. Authentication and sessions

| Control | Design |
|---|---|
| Passwords | Hashed with Argon2id where the host's PHP supports it, otherwise bcrypt at a high cost factor; never stored or logged in readable form. Minimum length of 12 characters; no forced composition rules; a check against a list of commonly used and breached passwords done locally or by a privacy-preserving method that never sends the password. |
| Registration | Email verification before any feature beyond the profile. Age declaration for 18 and over. Verification links are single use and expire. |
| Second factor | Authenticator app (TOTP), with recovery codes. Mandatory for every staff role and for anyone with an assignment that touches personal data. Optional for other users. Passkeys can be added in a later release. |
| Recovery | Password reset by a one-time emailed link that expires and ends all other sessions. Lost second factor is recovered by a documented procedure: identity confirmation, a second administrator's approval, an audit entry, and a notice to the account holder. |
| Rate limiting | Per account and per address on sign-in, reset, registration, verification and form endpoints, with growing delays. Locked accounts are shown a plain explanation. |
| Sessions | Server-side sessions in the database. Secure, HttpOnly, SameSite cookies on the portal and dashboard host names only; the public host sets no cookie. Staff sessions are shorter, with an idle timeout, and re-authentication before sensitive actions (role changes, exports, deletion, approving a refund). The person can see and end their sessions. |
| Cookie scope | Portal and dashboard cookies are not valid across the other host. A compromise of one surface does not carry to the other. |
| Dashboard access | Separate host name, two-factor required, optional restriction by address range if SAYMHA's staff work from fixed places (not assumed). |
| Impersonation | None. There is no feature that lets a staff member act as a user. A "view as role" preview shows what a role can see without acting as a person. |
| Account closure | Closing an account ends sessions and role assignments, anonymises the profile, and applies the retention rules. |

---

## 4. Authorisation

The model is described in ARCHITECTURE.md section 8. The security properties it must have:

1. **Deny by default.** A policy that has no rule for an action refuses it.
2. **Permission and scope.** Every check names a permission and the scope of the record (global, chapter, programme, own). Role assignments are time-limited and revocable.
3. **Query scoping.** Lists are filtered at the query level so a chapter administrator cannot enumerate other chapters' records through search, an export or a changed address.
4. **Identifiers.** Public addresses use ULIDs, not sequential numbers. A policy check is still required on every request; an unguessable identifier is not a permission.
5. **Own records.** A person reads and changes only their own records unless granted more.
6. **Separation of duty.** A person cannot review or decide their own application, approve their own refund, or grant themselves a role. Conflicts declared under document 5 exclude a reviewer from an application.
7. **Human decisions.** Approvals, rejections, refunds and role grants require a named human. No job, import or integration writes a decision. A test fails the build if one does.
8. **Restricted material.** Administrators manage accounts without reading restricted records. Finance does not see learner data. Researchers see only data released under an approval. External reviewers see one assigned submission.
9. **Testing.** The permission matrix (every role against every resource and action) is a test fixture. The build fails if the real behaviour differs from the approved matrix. Changes to the matrix are reviewed like code.
10. **Review.** A quarterly review lists everyone with a role assignment, their scope and end date, and the Super Administrator confirms each.

---

## 5. Encryption and key management

| Item | Design |
|---|---|
| In transit | HTTPS everywhere with the host's free certificate; HTTP redirects to HTTPS; HSTS once stable; secure internal connections to the database (local socket). |
| At rest, general | The host's storage and the encrypted backups. The application does not rely on disk encryption it cannot see. |
| At rest, selected columns | The application encrypts date of birth, guardian contact details, answers marked sensitive, second-factor secrets and recovery codes, using the framework's authenticated encryption. |
| Keys | The application key and any secondary keys live in the environment, outside the repository and outside the web root. Two named people hold a sealed copy. A key rotation procedure re-encrypts columns in a queued job and is rehearsed on staging. |
| Backups | Encrypted before they leave the host, with a key that the backup provider never holds. |
| Passwords | Hashed, not encrypted. |
| Search implications | Encrypted columns cannot be searched; the design avoids needing to search them. |

---

## 6. File uploads

Uploads are the commonest route for abuse on a site like this, so they are treated with suspicion.

1. **Allow-list.** Each upload field accepts a stated set of types only (for example, PDF and common office formats for documents; JPEG, PNG and WebP for images). No executable or script types, no archives unless a Super Administrator enables them for a field.
2. **Check content, not names.** The server determines type from the file's content, not its extension or the browser's claim.
3. **Rename.** Stored under random names in a folder structure of the application's choosing. The original name is kept as a label only.
4. **No execution.** Upload folders sit outside the web root, or are configured so that no script runs there.
5. **Public and private.** Public files are limited to published media. Everything else (application documents, submissions, learner and finance documents) is private and served only after a policy check, through a controller that streams the file and sets safe headers (download, no sniffing).
6. **Images.** Re-encoded to remove embedded data and location metadata, and resized to a small fixed set of sizes to protect the file-count limit.
7. **Documents.** PDFs are not opened by the server beyond metadata checks. Staff are warned in training not to open unexpected attachments on a work machine without scanning.
8. **Malware scanning.** The host's malware protection scans the account. A dedicated scanner is not available on shared hosting. For research submissions and application attachments the interface tells staff plainly that files are not individually scanned, and the independent review considers whether a scanning service is needed before wider release.
9. **Limits.** Size limits per type; a limit on the number of files per application; a storage and file-count meter with alerts at 70 percent.
10. **Consent.** An image of a person cannot be published without a linked consent record (documents 7 and 21).

---

## 7. Forms, input and common web vulnerabilities

| Risk | Defence |
|---|---|
| Cross-site scripting | Output is escaped by default in templates; rich text is sanitised on save and again on display; a content security policy restricts where scripts and styles may load from; no inline scripts from user content; no third-party scripts without approval. |
| Cross-site request forgery | Tokens on every state-changing request; SameSite cookies; public forms use a short-lived signed token so that cached pages need not carry a session. |
| SQL injection | Parameterised queries throughout through the framework; no string-built queries; reviewed on every raw query. |
| Mass assignment | Models list what may be filled; form requests define accepted fields. |
| Broken access control | Section 4. |
| Insecure direct object reference | Policy checks on every request; ULIDs; scoped queries. |
| Server-side request forgery | The server fetches no address supplied by a user. Link fields are stored and displayed, not fetched. |
| Open redirects | Redirect targets are restricted to the site or an allow-list. |
| Clickjacking | Frame-ancestors restriction in the content security policy. |
| Insecure deserialisation | No unserialising of user data; JSON only. |
| Dependency vulnerabilities | Few dependencies; lock files committed; automated alerts and a monthly update routine; security releases applied within days. |
| Misconfiguration | Debug mode off in production; error pages show nothing internal; directory listing off; `.env` and the vendor folder outside the web root; security headers set (content security policy, referrer policy, no-sniff, permissions policy). |
| Open mail relay and header injection | Email goes only through the provider interface with fixed templates; user input never forms headers. |
| Spam and abuse | Honeypot field, time check, per-address rate limits and, if needed, a challenge service chosen after a privacy review. |
| Enumeration | Sign-in, reset and registration messages are the same whether or not an account exists. |
| Validation | Server-side on every input with plain-language messages; client-side only as a convenience. |
| Error handling | Users see what to do next, not what went wrong inside; staff see a reference that finds the full log entry. |

---

## 8. API endpoints, webhooks and rate limiting

- Public read-only endpoints return only data already published, through resources that name each field, with cache headers and rate limits. No personal data.
- The token-protected interface for a future learning system uses scoped, expiring tokens and logs each use.
- Payment webhooks are accepted only with a valid provider signature, only from the provider's documented sources where that is supported, and are idempotent. An unsigned or replayed request is logged and ignored.
- Rate limits: generous for reading, tight for anything that sends email, creates an account or submits a form. Limits return a plain message and a retry time.
- Versioned paths so that a change never breaks a consumer silently.
- No endpoint accepts a file or a free-text submission from an unauthenticated visitor except the contact and enquiry forms, which are limited, validated and queued for human review.

---

## 9. Hosting and deployment security

| Area | Design |
|---|---|
| Account | cPanel protected by two-factor, held by two named people, with a sealed emergency record. |
| Layout | Application code outside the public folder; only a front controller and assets are public; `.env`, logs, backups and storage private. |
| File permissions | Application files owned by the account and not world-writable; only the storage and cache folders are writable. |
| Deployment | Pipeline builds a release and uploads it over SSH using a dedicated key limited to that purpose. Keys are not shared or stored in the repository. Each deployment is logged and reversible. |
| Environments | Staging holds synthetic data only and is password-protected and not indexed. No production data is ever copied to staging, or to a developer machine, without anonymisation and the Information Officer's approval. |
| Secrets | In environment files outside the repository; rotated when a person with access leaves. |
| Network | The host's firewall and malware protection are relied on and not configured by the application. The application's own allow-lists apply to outbound connections it makes (email, payment). |
| Third parties | Each external service is in the processor register with data location and exit terms (ARCHITECTURE.md section 12). Staff and developer accounts on those services use two-factor. |
| Domain | Registrar account protected, with two holders, and registry lock considered. DNS changes logged. |
| Updates | Monthly routine for the framework and dependencies; host PHP version kept supported. Security releases applied promptly after testing on staging. |

---

## 10. Logging, audit and monitoring

- **Audit log.** Append-only, in its own database whose user cannot update or delete, with a hash chain and a weekly external anchor emailed to two named people. It records sign-ins and failures, role changes, application decisions, exports, reads of sensitive records, refunds, deletions, setting changes, content publication for policy pages, and every refused attempt on a restricted record. The audit screen is read-only and its own access is logged.
- **Application log.** Errors and warnings, rotated, with personal data kept out of messages. Stored privately.
- **Monitoring.** An external uptime check on the public site and the portal; a heartbeat from the scheduler to prove cron is running; alerts to two people; a weekly review of failed jobs and of the audit log for unusual patterns (many failed sign-ins, exports at odd hours, a role granted outside the review).
- **Retention.** Audit and application logs follow the retention schedule in document 22. Sign-in event records are short-lived and store only a truncated address.
- **No personal data in third-party monitoring.** Alerts name the event and a reference, not the person.

---

## 11. Accessibility as part of safe use

An inaccessible form is a barrier to help, and an inaccessible dashboard excludes staff. WCAG 2.2 AA is the build standard (document 20). The security measures above are designed so that they do not trap people: second-factor alternatives (recovery codes, and later passkeys), error messages in plain language, no time limits that cannot be extended on forms, no CAPTCHA that depends on vision or hearing alone, and visible focus and keyboard operation throughout. Filament, the administration interface, has not been verified for WCAG 2.2 AA in this use, so the end of phase 1A includes an audit of the dashboard's core screens with keyboard, screen reader and zoom testing and a fix list. Where a screen cannot be made accessible, an accessible alternative path is provided or the screen is replaced. Documents published for download are checked against document 20 and carry an accessibility status in the media library.

---

## 12. Privacy design under POPIA

This section translates documents 10 and 22 into build terms. It is not legal advice, and the Information Officer decides.

| POPIA theme | Platform design |
|---|---|
| Accountability | The Information Officer owns the processor register, retention schedule, consent texts and data requests screen. Role templates include the Information Officer with read access to consent, requests, retention flags and audit, and none to restricted content. |
| Processing limitation and minimality | Fields exist only with a recorded purpose. No identity numbers. No special personal information from the web. Data inventory reviewed at each phase. |
| Purpose specification | Every consent and form states the purpose in plain language; data is not reused for another purpose without a new basis. |
| Further processing | Research use of operational data needs an ethics approval (document 11) and de-identification. Marketing use of children's data is prohibited. |
| Information quality | People can update their own profile and request correction. |
| Openness | Privacy notice (document 10) linked from every form; the notice states what the platform collects. |
| Security safeguards | This document. |
| Data subject participation | My SAYMHA export, correction and deletion requests, with response deadlines tracked in the data requests list. |
| Children (sections 34 and 35) | Processing of a child's information with the prior consent of a competent person, usually a guardian, recorded before a learner record exists, with the child's own agreement in language they understand. |
| Transfers outside the Republic (section 72) | Core data stays on South African hosting. Any processor outside the country (an email or backup service, for example) is evaluated against section 72 before selection, minimised, and recorded. The default is to prefer South African locations for personal data and to send abroad only what is needed. |
| Operators | Written agreements with every processor, recorded in the register, before any personal data is sent. |
| Breach notification | An incident process (section 16) that supports notifying the Information Regulator and affected people as soon as reasonably possible, as the Act requires; the Information Officer decides and sends. |
| Retention and destruction | Retention class and review date on every table; scheduled flags; approved deletion run; backups age out on the stated cycle. |

The platform does not rely on consent as the only basis where another is more suitable (for example a legal duty to keep a financial record); the basis for each field is recorded in the data inventory. Legal registrations and regulator filings remain outside this project's scope, as you directed, but the design duties above are built in.

---

## 13. Safeguarding in the platform

1. **No safeguarding content in the platform.** Concerns, disclosures and referral details are never entered into a form, note field or file in the platform. The interface says so wherever staff might be tempted to use a free-text field, and offers the safeguarding procedure link. The platform may hold a single reference number if the Safeguarding Lead asks, with no link to a person.
2. **Adults only hold accounts.** Under-18s do not sign in. Youth members and learners are records entered and managed by adults after guardian consent.
3. **Guardian consent first.** No learner record without a recorded consent; withdrawal removes the record and notifies holders of copies within the period in the privacy procedure.
4. **Minimum fields.** First name or code, age band or grade, school, language, attendance. Access needs only as adjustments with consent.
5. **No contact between sponsors and children.** Sponsor a Child is designed so that the platform cannot facilitate it. No child profile, photograph, name or school is linked to a sponsor.
6. **No public exposure.** Learner data and images of children never reach a public page. Public pages use image-specific consent and avoid identifying locations.
7. **No free text from minors.** No comment boxes, chat or open forms for under-18s.
8. **No tracking on youth pages.** No advertising pixels, cross-site trackers or analytics profiling.
9. **Volunteer gating.** Placement in a role with children needs the safeguarding learning, induction, screening status (from the registers named in document 7) and supervision recorded, as separate gates.
10. **Safe messaging.** Notifications never contain detail about a person's circumstances, and the platform does not present itself as a clinical or crisis service. Every page carries the Help now route.
11. **Reporting duty.** If a staff member learns of a risk to a child through the platform, document 7 applies at once: report the same day to the Safeguarding Lead. The platform does not replace that duty.

---

## 14. Backups and recovery

| Item | Design |
|---|---|
| Layers | The host's daily off-site backups; the platform's own nightly encrypted database and file backups to a second location; a weekly full set kept longer; a monthly set kept for the period set in document 22 for the records concerned. Retention lengths are proposals to be confirmed. |
| Recovery targets (proposal) | Lose no more than one day of records; restore the service within two working days. These match the daily backups and the cron design and need your confirmation. |
| Testing | A restore to staging after every phase and each quarter. A backup that has not been restored is not counted as a backup. |
| Backup security | Encrypted before leaving the host; keys held by two named people; access to the backup location uses two-factor; deletion of personal data takes effect in backups when they age out, which the privacy notice states. |
| Exports | Temporary, encrypted if personal, deleted after download or a short period. |
| Disaster | Documented steps to rebuild the platform from the repository, the environment file and the latest backup on a new host, rehearsed once before G3. |

---

## 15. Payment security

- Hosted checkout only. The card form is the provider's page; no card number, expiry date, security code or card token is typed into, passed through or stored in SAYMHA's platform, database, logs or backups.
- The platform stores the amount, purpose, payer name and email, provider reference and status.
- Status is changed only by a verified provider notification, never by a browser redirect alone.
- A failed or pending payment never grants access to a course or event.
- Refunds need a second approver and are recorded with a reason.
- Monthly reconciliation of the platform's records with the provider's settlement report.
- Not storing card data reduces SAYMHA's burden under card industry rules but does not remove every provider requirement. Provider terms are read before onboarding and any obligations recorded. No compliance status is claimed.

---

## 16. Incident response

A short written plan is a phase 1B deliverable and is tested once before G3.

1. **Detect.** From monitoring, a user report, a staff report or a provider alert.
2. **Contain.** Disable the affected account, role or feature; rotate keys and passwords; take a copy of the logs before changing anything.
3. **Assess.** What data, whose, how many, was it children's, was it encrypted. The Information Officer leads; you and, where children are concerned, the Safeguarding Lead are told at once.
4. **Notify.** The Information Officer decides and handles notification of the Information Regulator and affected people, as soon as reasonably possible. Templates are prepared in advance.
5. **Recover.** Restore from a clean backup if needed, apply the fix on staging first, release with your approval.
6. **Learn.** A short written review, a change to the plan or the code, and an entry in the decision log.

Contact roles, not named individuals, are written into the plan; the names are kept in the sealed emergency record.

---

## 17. Testing and independent review

| Test | When |
|---|---|
| Unit and workflow tests for every action | With each feature, in continuous integration |
| Permission matrix tests | Every build |
| Architecture tests (module boundaries) | Every build |
| Automated accessibility checks (axe-core) on templates | Every build |
| Performance budget check | Every build |
| Dependency vulnerability scan | Every build and monthly |
| Manual keyboard and screen-reader pass | End of 1A and each later phase |
| Restore test | Each phase and quarterly |
| Staff phishing and sign-in drill | Before G3 and yearly |
| Independent security review of the application and its configuration | Before school partners, researchers or any minor data, and again before payments (G6). Quote needed. |

---

## 18. What is deliberately not claimed

- No claim of POPIA certification, ISO or SOC compliance, PCI certification, accreditation, or an audit pass. None exists as a result of this design.
- No claim that the platform is a clinical, counselling or crisis service. It is not, and says so.
- No claim that certificates are SAQA or NQF accredited.
- No telephone numbers, addresses or registration numbers are supplied by this design. Help directory entries are empty until a person verifies each.
- No security measure is described as complete before it has been built and tested; every item here is a design commitment until its phase delivers it.
