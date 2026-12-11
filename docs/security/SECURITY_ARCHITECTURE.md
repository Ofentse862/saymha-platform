# Security architecture

Describes what the code does today, as read during this audit.

**Authentication.** Email and password (bcrypt via the `hashed` cast) or Google through Socialite. Registration creates no role and no relationship. Passwords: 12 characters minimum, zxcvbn score 3 or higher against personal inputs, Have I Been Pwned range check that fails open. Login limits: 5 per minute per email and IP, 25 per hour per email, route throttle. Registration: 3 completed per IP per hour, hCaptcha when keys are set. Reset links use Laravel's broker (hashed, expiring, single use) and wipe the user's session rows.

**Sessions.** Database driver, encrypted, `__Host-` cookie name in production, Secure, HttpOnly, SameSite Lax. Sessions regenerate on login. `EnsureAccountActive` ends a suspended account's session on its next request, including remember-me recall. Password change and "sign out others" delete other session rows.

**Staff two-factor.** TOTP (RFC 6238, SHA-1, six digits, ±30 s), secret stored encrypted. `EnsureStaff` requires a confirmed secret and `2fa_ok` in the session. After a good code the app issues an `admin_gate` nonce in the session and a SameSite=Strict `__Host-` cookie holding an HMAC of it. `AdminAccess` adds an optional IP allowlist and a 20-minute idle limit. Accepted codes cannot be reused. In production the requirement cannot be disabled by configuration.

**Role-based access control.** `config/permissions.php` maps roles to permissions; `*` for super administrator. Controllers check permissions (not role names) on every action, independent of route middleware. Non-holders receive 404. Only a holder of `*` can grant or revoke `super_admin`; the last super administrator cannot be removed.

**Trust boundaries.** Internet to LiteSpeed host (outside application control); browser to Laravel (CSRF middleware, CSP with nonces, CORP/COEP); Laravel to Paystack (HTTPS with secret key; webhook accepted only with valid HMAC-SHA512 over the raw body, and every payment independently verified with Paystack before it is marked paid); Laravel to hCaptcha and HIBP (outbound only).

**Database access.** Eloquent with explicit `$fillable`. Privileged attributes (roles, status, google_id, totp fields) are not mass assignable. Raw SQL is limited to constant aggregate expressions. Uniqueness is enforced in the database for email, google_id, payment reference, member number, webhook event key, enrolment (user, course) and lesson completion.

**File storage.** Application PDFs are written to the private `local` disk under `applications/<id>/<random>.pdf`, type checked from content, 5 MB limit. They are served only by `ApplicationReviewController::document` after a kind-specific review permission check and a realpath prefix check. The framework's `/storage` serving of that disk is off.

**Payment processing.** Card data never reaches SAYMHA. Amount and currency are compared with Paystack's verify response. Settlement is locked and idempotent; refunded payments are final.

**Administrative security.** Every `/admin` route sits behind sign-in, verified email, IP allowlist, idle timeout, staff role, 2FA and the strict gate cookie. Exports are throttled and neutralise spreadsheet formulas. Mutations write to `audit_logs` with actor, subject and IP.
