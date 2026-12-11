# Hosting and domain security checklist

Everything here needs the cPanel account, DNS zone or the founder. None of it was done or checked by this audit. The mail and DNS detail is in `docs/hardening/MAIL_AND_DNS_RUNBOOK.md`.

## Application configuration (production `.env`)
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://saymha.org.za`.
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_DRIVER=database`.
- [ ] `SAYMHA_REQUIRE_STAFF_2FA` unset (the code now forces it on in production).
- [ ] `ADMIN_ALLOWED_IPS` set to the administrators' fixed addresses or ranges, if they have them. This also protects first TOTP enrolment (SAY-16).
- [ ] `TRUSTED_PROXIES` set only if a proxy or CDN sits in front, so `request->ip()` is real.
- [ ] `HCAPTCHA_SITE_KEY` and `HCAPTCHA_SECRET` set.
- [ ] Paystack live keys set only after the apex webhook URL is updated.

## Files and server
- [ ] Web root is `public/` only; code in `/home/saymhao1/saymha`. Confirm `https://saymha.org.za/.env`, `/.env.backup`, `/storage/logs/laravel.log`, `/database/database.sqlite`, `/composer.json` return 404/403.
- [ ] `storage/` and `bootstrap/cache` writable by the account only, mode 750 or tighter; `.env` mode 600.
- [ ] Backups: where `saymha:backup` writes must not be under the web root; store a copy off the server; restrict who can download from cPanel.
- [ ] Run `php artisan config:cache` and `route:cache` after each deploy.
- [ ] Cron for the scheduler present; output mailed to a monitored address.
- [ ] Deployment: never run `migrate:fresh`; run migrations only after a verified backup.

## Domain, TLS and edge
- [ ] Certificate valid for the apex and `www`; automatic renewal on.
- [ ] 301 from `www` and http to `https://saymha.org.za` (rules are in `public/.htaccess`; confirm LiteSpeed honours them).
- [ ] HSTS present on the live response (sent by the app; check it reaches the browser).
- [ ] Confirm the host's Imunify360 or WAF does not challenge Googlebot, Bingbot or the Paystack webhook sender.
- [ ] Re-run a header and TLS check against production after deploy (securityheaders.com, SSL Labs).

## Email and DNS
- [ ] SPF `-all`, DKIM (cPanel selector `default`), DMARC staged none, quarantine, reject.
- [ ] MTA-STS and TLS-RPT; DNSSEC at the registrar.
- [ ] No unused subdomains or open services (FTP, phpMyAdmin public) exposed.

## Application fixes that still depend on the host
| Item | Why |
|---|---|
| SAY-16 first-enrolment protection | Needs fixed admin IPs |
| SAY-17 audit log immutability | Shared hosting gives one database user; ask for a second, insert-only user if available |
| SAY-10 unique index on certificates | Needs a database change and a backup |
