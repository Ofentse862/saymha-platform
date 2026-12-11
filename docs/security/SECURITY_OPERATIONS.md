# Security operations

## Secret rotation
Rotate immediately if a secret appears in a repository, a chat, a screenshot or an email.
1. Paystack: dashboard, API keys, generate new secret; update `.env`; run `php artisan config:cache`; confirm one test payment in test mode first. The webhook signature key is the same secret.
2. Google OAuth: Cloud Console, credentials, reset the client secret; update `.env`.
3. hCaptcha: dashboard, new secret.
4. `APP_KEY`: rotating signs everyone out and invalidates encrypted values (TOTP secrets, session payloads). Staff will have to enrol TOTP again (see staff recovery). Do it only after a suspected key leak, with a backup.
5. Database password: change in cPanel, then `.env`.
Record who rotated what and when, not the values.

## Backups
`php artisan saymha:backup` output must sit outside the web root with mode 600. It contains personal data and applicant documents: treat it as the live database. Keep a copy off the server, encrypted (`gpg -c` or an encrypted archive). Test a restore on a non-production copy each quarter.

## Monitoring
- Review the audit log (`/admin/audit`) weekly for role changes, suspensions, refunds and exports.
- Review `storage/logs/laravel.log` for `csp.violation` and repeated 419, 429 and 403 responses.
- Watch for Paystack payments in `paid` with no enrolment or relationship (finance page).
- Subscribe to Laravel and Composer security advisories; run `composer audit` monthly (the Security workflow does it weekly).

## Incident response
1. Contain: suspend the affected account (`/admin/users/{id}`); this ends its sessions at once. If the host account is suspect, change the cPanel password and revoke SSH keys.
2. Preserve: copy logs and the audit log before changing anything.
3. Assess: which records were reachable (check the role's permissions in `config/permissions.php`).
4. Rotate: the secrets above as relevant.
5. Notify: POPIA section 22 requires notifying the Information Regulator and affected people as soon as reasonably possible after a compromise of personal information. The founder decides and sends; this document does not do so.
6. Review and add a regression test.

## Account compromise (public user)
Suspend, delete other sessions (suspension does this), require password reset, review recent payments, applications and hours.

## Staff account recovery (lost authenticator)
There is deliberately no self-service reset: an email-based reset would be an easier route to an administrator account than the password plus authenticator it replaces.
1. A different super administrator confirms the person's identity out of band (phone call to a known number or in person).
2. With cPanel database access, run on the users table for that account only: `update users set totp_secret = null, totp_confirmed_at = null where id = <id>;` The person signs in and enrols a new authenticator on the next visit.
3. Record the reason and the approver in the audit trail by adding a note to the incident log.
If the only super administrator is locked out, the same query is run by whoever holds cPanel access.

## Vulnerability disclosure
`/.well-known/security.txt` points to the contact page. Acknowledge within 5 working days, fix by severity, credit if asked. Do not pursue good-faith reporters.

## Security maintenance
- Monthly: `composer audit`, `composer outdated --direct`, review CI results.
- Per release: full test suite, `tools/scan-secrets.sh`, header check on production.
- Quarterly: restore test, role review (who holds which role), remove unused staff accounts.
- Yearly: repeat this audit, including the live-host items that could not be tested here.
