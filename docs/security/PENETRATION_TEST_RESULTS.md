# Penetration test results

All tests ran locally on SQLite with synthetic users, faked Paystack and faked storage. Nothing was sent to production or to Paystack. "Pre-existing" means the control held before any change in this branch.

| Test | Method | Result |
|---|---|---|
| PT-01 Route inventory | `php artisan route:list --json` (130 routes). Every `/admin` route is under `auth, verified, admin.access, staff`; each action checks a permission | Reviewed. `RecordController`, `ApplicationReviewController` check inside helpers (`cfg`, `authorise`) |
| PT-02 Role-to-route matrix | `test_role_to_route_matrix`: six staff roles request other roles' admin areas directly | Pass, pre-existing |
| PT-03 Role self-promotion | `test_only_users_manage_can_change_roles` | Pass, pre-existing |
| PT-04 Reviewer scope | Membership reviewer requests a research application: detail, document, action | Pass, pre-existing |
| PT-05 BOLA/IDOR | User B requests User A's application (show, edit, submit, withdraw), receipt, pay, volunteer-hour delete | Pass, pre-existing |
| PT-06 Refunded replay | Callback for refunded payment | **Failed before fix**, passes now (SAY-01) |
| PT-07 Refund double count | Admin partial refund then `refund.processed` webhook | **Failed before fix** (SAY-02) |
| PT-08 TOTP replay | Same code twice | **Failed before fix** (SAY-04) |
| PT-09 Session invalidation | Other-session rows after sign-out-others | **Failed before fix** (SAY-05) |
| PT-10 Private disk routes | `PUT/GET /storage/...` | **Failed before fix** config assertion (SAY-07) |
| PT-11 Upload content | PHP source named `paper.pdf` uploaded as a real file | Rejected, pre-existing (`mimes:pdf` reads content). Valid PDF stored under random 24-character name |
| PT-12 Webhook signature | Existing `PaystackTest` and `PaymentLifecycleTest` (missing and bad signature, replay, amount mismatch) | Pass |
| PT-13 CSRF | Existing `Tier1HardeningTest`, `Tier2HeadersTest`: POSTs without token return 419; webhook and CSP report are the only exceptions | Pass |
| PT-14 Open redirect | Existing `SafeRedirect` tests with absolute, protocol-relative, backslash and control-character targets | Pass |
| PT-15 Google linking | Code review of `GoogleController`: verified-email claim required, unverified local account refused, suspended refused, no `2fa_ok` set | Pass by review plus existing `GoogleSignInTest` |
| PT-16 Injection sinks | `grep` for `{!!`, `DB::raw`, `whereRaw`, `unserialize`, `exec`: three `{!!` uses (layout head, programme chip attribute, lesson markdown with `html_input=strip`, `allow_unsafe_links=false`); `selectRaw` uses constants only | No injection found |
| PT-17 CSV injection | `Csv::cell` prefixes `= + - @ tab CR` | Pass, pre-existing |
| PT-18 Dependency audit | `composer audit` | No advisories. `npm audit` not run: dev-only tooling, no lockfile |
| PT-19 Secret scan | Pattern scan of all tracked files and the last 40 commits (live and test key shapes, Google client secret, AWS, private keys, GitHub tokens) | No matches. Pattern scan only; entropy-based scanners (gitleaks, trufflehog) were not run |
| PT-20 Mutation check | Source changes stashed, new tests rerun | 8 of 13 new tests fail without the fixes; 5 pass because they confirm controls that already held |

## Not run
OWASP ZAP, Burp, Semgrep, PHPStan/Larastan, Trivy, live header and TLS checks, DNS checks, concurrent-request tests on MariaDB, real hCaptcha, real HIBP, real Paystack sandbox. Reasons: no host access, restricted network, and the instruction not to touch production.
