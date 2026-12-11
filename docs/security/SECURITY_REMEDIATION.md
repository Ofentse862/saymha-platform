# Security remediation

Branch `security/comprehensive-hardening`. Every change is small and uses the existing architecture. No migration was added and none was run.

| ID | Change | Files |
|---|---|---|
| SAY-01 | Settle only pending or failed payments; re-check under `lockForUpdate`; restrict `/pay` to the same states | `app/Services/Paystack.php`, `app/Http/Controllers/PaymentController.php` |
| SAY-02 | Webhook records only the unrecorded shortfall; admin refund serialised by `Cache::lock('refund:<id>')` and re-reads state inside it | `PaymentController.php`, `Admin/AdminController.php` |
| SAY-03 | `require_staff_2fa` forced true when `APP_ENV=production` | `config/saymha.php` |
| SAY-04 | Accepted TOTP codes cached for 120 s and refused on reuse | `TwoFactorController.php` |
| SAY-05 | `dropOtherSessions()` deletes other session rows and rotates the remember token | `PortalController.php` |
| SAY-06 | Review action re-reads the application with `lockForUpdate` and re-checks status inside the transaction; `kind` and `status` filters cast to string | `Admin/ApplicationReviewController.php` |
| SAY-07 | `filesystems.disks.local.serve = false` | `config/filesystems.php` |
| SAY-08 | Quiz submission runs in a transaction holding the enrolment row; stored answers reduced to numeric choices for known questions | `app/Support/Learning.php` |
| SAY-09 | Hours submission locks the user row while checking the daily cap | `PortalController::logHours` |
| SAY-10 | `finish()` locks the enrolment row before issuing the certificate | `Learning.php` |
| SAY-11 | Replaced upload is deleted | `ApplicationController.php` |
| SAY-12, 13 | `main` added to test workflow; new `security.yml` (composer audit, credential scan, config checks, security regression tests); `tools/scan-secrets.sh` | `.github/workflows`, `tools/` |

Not changed on purpose: the permission architecture, authentication system, CSRF middleware, CSP, database layer and Paystack integration design. Each already enforced its intended boundary in the tests recorded in `PENETRATION_TEST_RESULTS.md`.

Recommended, not done: a unique index on `certificates.enrolment_id` after checking production for duplicates (a read-only query: `select enrolment_id, count(*) from certificates group by enrolment_id having count(*) > 1`).
