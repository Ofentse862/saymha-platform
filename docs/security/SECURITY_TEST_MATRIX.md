# Security test matrix

| Requirement | Component | Route | Permission | Test | Result | Gap |
|---|---|---|---|---|---|---|
| Login throttling, no enumeration | AuthController | POST /login | guest | AuthFlowTest, Tier1HardeningTest | Pass | Distributed attack on shared host not simulated |
| Registration limits, captcha, password policy | AuthController, StrongPassword | POST /register | guest | Tier1HardeningTest | Pass | Real hCaptcha and HIBP unverified |
| Password reset single use, session wipe | PasswordController | POST /reset-password | guest | PasswordResetTest | Pass | |
| Password change invalidates sessions | PortalController | POST /my-saymha/settings/password, /sign-out-others | auth | SecurityAuditRegressionTest SEC-05 | Pass | Remember-me cookie replay not tested |
| Suspension ends sessions | EnsureAccountActive, AdminController::setStatus | POST /admin/users/{id}/status | users.manage | AdminTest | Pass | |
| Google linking, state, suspension, 2FA | GoogleController | /auth/google/* | guest | GoogleSignInTest | Pass | Socialite state exercised only with fakes |
| Staff 2FA, replay | TwoFactorController, EnsureStaff | /two-factor, /admin | staff | TwoFactorTest, SEC-03, SEC-04 | Pass | Brute force limit is per user (5 per 5 min) plus route throttle |
| Admin gate cookie, idle timeout, IP allowlist | AdminAccess | /admin/* | staff | Tier1HardeningTest | Pass | Real IP behind proxy needs TRUSTED_PROXIES check on host |
| Role boundaries | AdminController and others | all /admin | per config/permissions.php | SEC-07, SEC-08, PermissionsAndAdminConsoleTest | Pass | Only GET routes in the matrix; POST routes covered by per-controller tests |
| Object-level access | ApplicationController, PortalController | /my-saymha/* | owner | SEC-10 | Pass | Course, lesson and certificate IDOR covered by LearningTest only |
| Reviewer scope | ApplicationReviewController | /admin/applications/* | review.* | SEC-09 | Pass | |
| Upload validation | ApplicationController | POST /my-saymha/applications/{id}/edit/{step} | owner | SEC-13 | Pass | Oversize and malformed PDF structure not tested |
| Document download | ApplicationReviewController::document | /admin/applications/{id}/document/{field} | review.* | SEC-09, ApplicationWorkflowTest | Pass | Applicant self-download route does not exist |
| Payment verification, signature, idempotency | Paystack, PaymentController | /webhooks/paystack, /payments/callback | | PaystackTest, PaymentLifecycleTest, SEC-01, SEC-02 | Pass | Concurrency not exercised |
| Refund authorisation | AdminController::refund | POST /admin/payments/{id}/refund | finance.refund | PaymentLifecycleTest, SEC-02 | Pass | |
| Volunteer hours | PortalController, VolunteerAdminController | hours routes | volunteers.manage | VolunteerOperationsTest | Pass | Concurrency not exercised |
| Certificates | Learning, LearningController | /verify/{ref} | public | LearningTest | Pass | Unique index absent (SAY-10) |
| CSV export permissions | AdminController, VolunteerAdminController | *.csv | export.* | SEC-07, AdminTest | Pass | |
| Audit log protection | AdminController::audit_log | /admin/audit | audit.view | SEC-07 | Pass | No before/after values; no DB-level immutability |
| Security headers | SecurityHeaders | all | | Tier2HeadersTest | Pass | Not checked against the live host |
