# Mail, DNS and edge runbook (host access required)

Nothing here can be applied from the code. Each step names where to do it. Do them in order; wait for the
check at the end of each step before moving on. Canonical address after this runbook: `https://saymha.org.za`.

## 0. Before anything: canonical host switch (apex)

The code now redirects `www` and `http` to `https://saymha.org.za` in `public/.htaccess`. Before deploying it:

1. cPanel > SSL/TLS Status: confirm `saymha.org.za` (not only `www`) has a valid AutoSSL certificate. Run AutoSSL if not.
2. Edit `.env` on the server: `APP_URL=https://saymha.org.za`. Clear config cache if one was built.
3. Google Cloud console > OAuth client: add redirect URI `https://saymha.org.za/auth/google/callback`.
4. Paystack dashboard: change the webhook URL to `https://saymha.org.za/webhooks/paystack` and the callback to the apex. A redirect would otherwise drop webhook POSTs.
5. Upload `public/.htaccess` and `public/robots.txt`. Test: `curl -I http://www.saymha.org.za/about` must give one 301 to `https://saymha.org.za/about`.

Session cookies are renamed (`__Host-` prefix), so everyone is signed out once on deploy.

## 1. DKIM (cPanel > Email Deliverability)

1. Open Email Deliverability, find `saymha.org.za`, press Manage.
2. If DKIM shows "Valid" nothing more is needed. If it shows a problem, press "Install the suggested record" (cPanel's own key, 2048-bit on current cPanel).
3. Selector note: cPanel signs with its own selector (normally `default`), not `dkim`. A record at `dkim._domainkey` would be published but never used to sign, so it adds nothing. Keep cPanel's selector unless the mail host is changed to a provider that issues a `dkim` selector.
4. Check: send a message to a Gmail address, open "Show original", confirm `DKIM: PASS` and `d=saymha.org.za`.

## 2. SPF

Current record is unknown from here. In your DNS zone (cPanel > Zone Editor, or the registrar/DNS host) the TXT record at `saymha.org.za` should be one line:

```
v=spf1 +a +mx include:<any approved sender, e.g. the hosting provider's SPF host> -all
```

Use exactly the mechanisms the Email Deliverability page recommends, then change the final `~all` to `-all`.
Only one SPF record may exist. Wait until DKIM passes (step 1) and a week of DMARC reports (step 3) show no legitimate sender failing SPF before switching `~all` to `-all`.

## 3. DMARC, staged

Create or edit the TXT record `_dmarc.saymha.org.za`. Replace `reports@saymha.org.za` with a real mailbox you read.

Stage A (now, observe only):
```
v=DMARC1; p=none; rua=mailto:reports@saymha.org.za; fo=1; adkim=s; aspf=s
```
Stage B (after DKIM passes and a week of clean aggregate reports):
```
v=DMARC1; p=quarantine; pct=100; rua=mailto:reports@saymha.org.za; ruf=mailto:reports@saymha.org.za; fo=1; adkim=s; aspf=s
```
Stage C (two clean weeks after Stage B; set a calendar reminder for the date you start Stage B):
```
v=DMARC1; p=reject; pct=100; rua=mailto:reports@saymha.org.za; ruf=mailto:reports@saymha.org.za; fo=1; adkim=s; aspf=s
```
Do not skip Stage A if the current policy is `none` or absent: jumping straight to quarantine can send real mail to spam.

## 4. MTA-STS and TLS-RPT

1. cPanel > Domains > Create a Domain: `mta-sts.saymha.org.za`, document root `public_html/mta-sts` (no redirect). Run AutoSSL for it.
2. Upload `docs/hardening/mta-sts/.well-known/mta-sts.txt` to `public_html/mta-sts/.well-known/mta-sts.txt`. Edit the `mx:` line to your MX host name(s) exactly as in your MX records (one `mx:` line per host). Keep `mode: testing` for two weeks.
3. DNS TXT `_mta-sts.saymha.org.za`: `v=STSv1; id=20261212000000` (change the id each time the policy file changes).
4. DNS TXT `_smtp._tls.saymha.org.za`: `v=TLSRPTv1; rua=mailto:reports@saymha.org.za`
5. After two weeks without TLS failure reports, set `mode: enforce` and bump the `id`.
6. Check: `https://mta-sts.saymha.org.za/.well-known/mta-sts.txt` loads, served as text/plain with a valid certificate.

This only protects mail if the MX host itself offers a valid TLS certificate for the name listed in `mx:`. Check with cPanel/host support before moving to `enforce`.

## 5. DNSSEC

DNSSEC is switched on at whoever hosts the DNS zone and then the DS record is given to the registry through the registrar (Domains.co.za for `.org.za`). Steps: ask the DNS host to enable DNSSEC and give you the DS record; add it in the registrar's DNSSEC section. Confirm first that the registrar and the `.org.za` registry accept DS records; if the registrar does not offer the screen, ask support. Do not add a DS record before the zone is signed: it takes the whole domain offline for validating resolvers.

## 6. IP allowlist for /admin

In the server `.env`: `ADMIN_ALLOWED_IPS=<office or home public IP>,<second IP>` (comma separated, CIDR allowed). Find your address at any "what is my IP" page, ideally a static one. Mobile data addresses change constantly: if you administer from a phone, leave the allowlist empty and rely on sign-in plus two-factor, or use a VPN with a fixed address. An empty value means no IP restriction. If you lock yourself out, edit `.env` in cPanel File Manager.

## 7. hCaptcha (registration form only)

Create a free account at hCaptcha, add the site `saymha.org.za`, then set `HCAPTCHA_SITE_KEY` and `HCAPTCHA_SECRET` in `.env`. With the keys empty the challenge is off.

## 8. Bot-challenge interstitial (Googlebot and Bingbot)

The application contains no bot-challenge page and never serves one to anyone. Any "checking your browser" or
CAPTCHA screen shown to crawlers comes from the host layer (commonly Imunify360 or a server WAF on shared cPanel hosting,
or a CDN if one is put in front). It cannot be changed from the code. Ask the host's support to:

1. Confirm whether Imunify360 (or another WAF) is active on the account and whether its CAPTCHA/"grey list" challenge is enabled.
2. Add verified search-engine crawlers (Googlebot, Bingbot) to the allowlist, matched by reverse DNS, not by user-agent text alone.
3. Keep the challenge, if they enable one, to sign-in and form posts, never to ordinary page requests.

Check after the change: Google Search Console > URL Inspection > "Test live URL" on `https://saymha.org.za/` must show the page as fetched, and the rendered HTML must not contain a challenge. Public pages are plain server-rendered HTML and need no JavaScript.
