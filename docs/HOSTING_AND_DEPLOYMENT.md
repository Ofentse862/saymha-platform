# Hosting and Deployment

Plan (as stated): Domains.co.za cPanel Basic, 25 GB, 2 GB RAM, 1 core, up to 10 MySQL databases. Nothing has been verified on the host.

## Verified from founder's phpMyAdmin screen (9 Dec 2026)
PHP 8.4.28 (meets the 8.3 requirement; Laravel 13 supports it, not yet run on it), MariaDB 11.4.14 (matches the recommended version), SSL not used on the local database socket (acceptable for localhost), extensions seen: mysqli, curl, mbstring. Server charset is latin1; the application must use utf8mb4 (set in `.env`/config before migrating). Still to confirm: pdo_mysql, openssl, tokenizer, xml, ctype, fileinfo, intl, zip, SSH, cron.

## To verify (needs a cPanel session or phpinfo from SAYMHA)
PHP 8.3 and extensions; MariaDB version; SSH and Git; cron; entry-process limit; inode limit; SMTP; SSL; Node (not required in production).

## Method
Git repository (private); staging subdomain first; build assets locally; deploy over Git or SFTP; run migrations; keep `.env` outside the web root; nightly database dump and file backup by cron; rollback by redeploying the previous tag and restoring the pre-deploy dump. The live site is not touched until the founder approves.

## Credentials
No cPanel, SSH or database passwords are to be placed in code or documents.

## Deployment procedure (staging first; production only with founder approval)
1. Create a subdomain (for example staging.saymha.org.za) and a MariaDB database and user in cPanel. Do not reuse the live site's folder.
2. Upload the `app` folder (without `vendor` and `.env`) by Git or SFTP. Point the subdomain document root at `app/public`.
3. Run `composer install --no-dev --optimize-autoloader` (needs SSH or Composer in cPanel; otherwise run it locally with the same PHP version and upload `vendor`).
4. Copy `.env.example` to `.env` and set APP_ENV=production, APP_DEBUG=false, APP_URL, database details, mail SMTP details from the domain mailbox, then `php artisan key:generate`.
5. `php artisan migrate --force` then `php artisan db:seed --force` (roles, courses, library).
6. Make `storage` and `bootstrap/cache` writable; keep `.env` and `storage` outside the public folder.
7. Cron, every minute: `* * * * * php /home/USER/app/artisan schedule:run`. This runs the nightly database backup (02:00). Copy `storage/app/private/backups` off the server regularly.
8. First administrator: register normally, verify the email, then `php artisan saymha:grant-role you@example.org super_admin`. On first visit to /admin the account sets up its authenticator app (second step).
9. Google sign-in: in Google Cloud Console create an OAuth client (Web application) with redirect URI `https://<domain>/auth/google/callback`; put the ID and secret in `.env`.
10. Paystack: put the keys in `.env`; in the Paystack dashboard set the webhook URL to `https://<domain>/webhooks/paystack`. Test with Paystack test keys before any live key.
11. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.

## Restoring a backup
Create an empty database, then `gunzip -c db-YYYYMMDD-HHMMSS.sql.gz | mysql -u USER -p DATABASE`. Uploaded files are under `storage/app/private`; restore the folder alongside the database. Rehearse a restore on staging before relying on it.

## Rollback
Keep the previous release folder. To roll back, point the document root at it and, if a migration ran, restore the pre-deploy dump taken immediately before deployment.
