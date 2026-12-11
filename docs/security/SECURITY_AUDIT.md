# SAYMHA security audit

Date: 11 December 2026. Repository: Ofentse862/saymha-platform, `main` at `e467647`. Remediation branch: `security/comprehensive-hardening`.

## 1. Scope and honesty statement

This is a source-code audit with local, synthetic-data penetration testing of the Laravel application. It is **not** an assessment of the live site, the hosting provider, DNS, TLS or email authentication: none of those were reachable or authorised from the audit environment. It does not certify the platform as secure. Findings are in `VULNERABILITY_REGISTER.md`; the tests are in `PENETRATION_TEST_RESULTS.md`; fixes are in `SECURITY_REMEDIATION.md`; the final tally is in `SECURITY_VERIFICATION_REPORT.md`.

## 2. Method

1. Branch from `main`; existing state clean (no uncommitted work to preserve).
2. Route inventory with `php artisan route:list --json` (130 routes; routes are registered in `routes/web.php` and one in `bootstrap/app.php`).
3. Read: all controllers, admin controllers, middleware, models (fillable lists), `Paystack`, `Refunds`, `Learning`, `SafeRedirect`, `Totp`, `Csv`, `config/permissions.php`, filesystem and session configuration, CI workflows.
4. Grepped every Blade and PHP file for known dangerous sinks.
5. Wrote 13 regression tests, ran them with and without the fixes, then ran the whole suite.
6. Ran `composer audit` and a credential pattern scan of the working tree and recent history.

## 3. Architecture map

Modular Laravel 13 monolith on shared cPanel hosting (LiteSpeed, PHP 8.3, MariaDB). Public Blade pages; an account portal (`/my-saymha`); staff console (`/admin`); Paystack integration; learning module; volunteer operations; applications engine for membership, volunteer and research. See `SECURITY_ARCHITECTURE.md`.

## 4. Highest-risk surfaces (in order examined)

1. Payments and refunds (financial integrity): two real defects found.
2. Staff authentication and 2FA: one configuration weakness, one replay defect.
3. Session lifecycle: one defect.
4. Administrative permissions and object-level access: no defect found.
5. File upload and private documents: no exploitable defect; one housekeeping fix and one surface reduction.
6. Learning, volunteer hours, certificates: concurrency weaknesses only.
7. Injection, CSRF, redirects, CSV: no defect found.

## 5. Admin route-to-permission matrix

| Method | Route | Action | Permission checked in the action |
|---|---|---|---|
| GET | `/admin` | AdminController@overview | any staff (content filtered by permission) |
| GET | `/admin/applications` | ApplicationReviewController@index | review.<kind> (per application kind) |
| GET | `/admin/applications/{application}` | ApplicationReviewController@show | review.<kind> (per application kind) |
| GET | `/admin/applications/{application}/document/{field}` | ApplicationReviewController@document | review.<kind> (per application kind) |
| POST | `/admin/applications/{application}/{action}` | ApplicationReviewController@act | review.<kind> (per application kind) |
| GET | `/admin/audit` | AdminController@audit_log | audit.view |
| GET | `/admin/courses/{course}` | CourseContentController@show | learning.manage |
| POST | `/admin/courses/{course}/fee` | EnrolmentAdminController@fee | learning.manage |
| POST | `/admin/courses/{course}/lessons` | CourseContentController@saveLesson | learning.manage |
| POST | `/admin/courses/{course}/lessons/{lesson}` | CourseContentController@saveLesson | learning.manage |
| POST | `/admin/courses/{course}/lessons/{lesson}/delete` | CourseContentController@deleteLesson | learning.manage |
| POST | `/admin/courses/{course}/questions` | CourseContentController@saveQuestion | learning.manage |
| POST | `/admin/courses/{course}/questions/{question}` | CourseContentController@saveQuestion | learning.manage |
| POST | `/admin/courses/{course}/questions/{question}/delete` | CourseContentController@deleteQuestion | learning.manage |
| POST | `/admin/courses/{course}/settings` | CourseContentController@settings | learning.manage |
| GET | `/admin/enquiries` | AdminController@enquiries | enquiries.manage |
| POST | `/admin/enquiries/{enquiry}` | AdminController@enquiryStatus | enquiries.manage |
| POST | `/admin/enrolments/{enrolment}/result` | EnrolmentAdminController@result | learning.manage |
| GET | `/admin/finance` | AdminController@finance | finance.view |
| GET | `/admin/finance.csv` | AdminController@financeCsv | finance.export |
| GET | `/admin/learning` | EnrolmentAdminController@index | learning admin / export.learning |
| GET | `/admin/memberships` | AdminController@memberships | finance.view |
| POST | `/admin/payments/{payment}/refund` | AdminController@refund | finance.refund |
| GET | `/admin/records/{type}` | RecordController@index | content.manage |
| POST | `/admin/records/{type}` | RecordController@save | content.manage |
| GET | `/admin/records/{type}/new` | RecordController@form | content.manage |
| GET | `/admin/records/{type}/{record}` | RecordController@form | content.manage |
| POST | `/admin/records/{type}/{record}` | RecordController@save | content.manage |
| GET | `/admin/search` | AdminController@search | any staff (results filtered) |
| GET | `/admin/settings` | AdminController@settings | settings.manage |
| POST | `/admin/settings` | AdminController@saveSettings | settings.manage |
| POST | `/admin/settings/membership-fee` | AdminController@saveMembershipFee | settings.manage |
| POST | `/admin/settings/quote` | AdminController@saveQuote | settings.manage |
| GET | `/admin/users` | AdminController@users | users.view |
| GET | `/admin/users.csv` | AdminController@usersCsv | users.manage |
| GET | `/admin/users/{user}` | AdminController@user | users.view |
| POST | `/admin/users/{user}/role` | AdminController@setRole | users.manage |
| POST | `/admin/users/{user}/status` | AdminController@setStatus | users.manage |
| GET | `/admin/volunteers` | VolunteerAdminController@index | volunteers.manage |
| GET | `/admin/volunteers.csv` | VolunteerAdminController@csv | export.volunteers |
| POST | `/admin/volunteers/certificates/{certificate}/revoke` | VolunteerAdminController@revokeCertificate | volunteers.manage |
| GET | `/admin/volunteers/hours` | VolunteerAdminController@hours | volunteers.manage |
| POST | `/admin/volunteers/hours/{hour}/{decision}` | VolunteerAdminController@decideHours | volunteers.manage |
| GET | `/admin/volunteers/roles` | VolunteerAdminController@roles | volunteers.manage |
| POST | `/admin/volunteers/roles` | VolunteerAdminController@roleSave | volunteers.manage |
| GET | `/admin/volunteers/roles/new` | VolunteerAdminController@roleForm | volunteers.manage |
| GET | `/admin/volunteers/roles/{role}` | VolunteerAdminController@roleForm | volunteers.manage |
| POST | `/admin/volunteers/roles/{role}` | VolunteerAdminController@roleSave | volunteers.manage |
| POST | `/admin/volunteers/{relationship}/status` | VolunteerAdminController@setStatus | volunteers.manage |
| POST | `/admin/volunteers/{user}/certificate` | VolunteerAdminController@certificate | volunteers.manage |

Non-admin routes: every `/my-saymha/*` route is `auth, verified` and scopes queries or route-model-bound records to `user_id`. Public routes: pages, sitemap, search (throttled), enquiries (throttled), sponsor (throttled), verification endpoints (throttled, show first name and surname initial only), Paystack webhook (HMAC), CSP report (throttled).

## 6. ASVS 5.0 status (summary, not a full line-by-line mapping)

A full mapping of every ASVS 5.0 requirement was **not** produced. The table records the chapters examined and the honest state of each.

| Area | State |
|---|---|
| Authentication, passwords, MFA | Implemented and verified for staff TOTP, throttling, reset, session wipe. Partially: breach check fails open; no MFA for non-staff (by design) |
| Session management | Implemented and verified (regeneration, invalidation, cookie flags in config) |
| Access control | Implemented and verified for roles, ownership and reviewer scope; route-by-route POST coverage partial |
| Validation, sanitisation, encoding | Implemented; Blade escaping default; three raw outputs reviewed |
| File handling | Implemented and verified for type, naming, private storage; no malware scanning (missing) |
| Business logic and payments | Implemented and verified after SAY-01 and SAY-02; concurrency unverified on MariaDB |
| Configuration, headers, CSP | Implemented, verified in tests only; live host unverified |
| Logging and audit | Partially implemented (no before/after values; not tamper-proof at database level) |
| Data protection, POPIA | Partially: encryption at rest limited to TOTP secret and session payload; backups and retention not assessed |
| Dependencies and CI | Implemented after this audit |

## 7. Areas not tested
Live headers, TLS, HSTS, DNS, SPF, DKIM, DMARC, hosting file permissions, public exposure of `.env`, backups and logs on the host; real Paystack sandbox calls; real Google OAuth round trip; hCaptcha; MariaDB concurrency; load and availability; third-party scanners listed in the mandate. Dependencies in `vendor` were audited by advisory only, not by code review. Blade views were checked by sink search, not read in full.

## 8. Conclusion
The platform's existing access-control design is sound in every area tested: no role crossed another role's boundary, and no user reached another user's records. The real weaknesses were in state handling (payments and refunds), the second factor and session invalidation. These are fixed and covered by tests. Remaining risk sits mainly in host configuration and in concurrency behaviour that SQLite tests cannot show.
