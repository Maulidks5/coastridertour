# Coast Rider Tour Company Limited on cPanel

## Before the first deployment

- Confirm the website hostname and enable SSL in cPanel. Set the site's document root to the project's `public` directory where possible. If cPanel uses `public_html`, the deploy script publishes the static assets there and creates a `storage` link to the application's uploaded media directory.
- Select PHP 8.4.1 or later for both the website and CLI. Enable `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `dom`, `curl`, `iconv`, `gd` and `zip`. Composer checks the remaining requirements from the lock file.
- Confirm the production database name and user in cPanel. Back up the live database and uploads before deployment. Restore any imported database into a separate staging database first and verify its migration history, catalog, uploads and administrator accounts before cutover.

## First deployment

1. Clone the Coast Rider GitHub repository from cPanel Terminal, outside the public web root. The Git repository includes the compiled `public/build` assets. If GitHub requires authentication, configure repository access in cPanel before cloning.

   ```bash
   mkdir -p ~/repositories
   cd ~/repositories
   git clone --branch main https://github.com/Maulidks5/coastridertour.git coast-rider
   ```

   The release archive is an alternative for hosting accounts without Git access.
2. Create the private environment file and set its permissions.

   ```bash
   cd ~/repositories/coast-rider
   install -m 600 deploy/env.production.example ~/.coast-rider.env
   ```

3. Edit `~/.coast-rider.env`. Set the following deployment values, then set the actual SMTP host and add the database and mailbox passwords directly on the server. Remove the sample `ADMIN_EMAIL` and `ADMIN_PASSWORD` lines for the imported database. If this is a new application environment, leave `APP_KEY` blank. Preserve the existing key if the application has already run in production.

   ```dotenv
   APP_URL=https://coastridertour.com
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=CPANEL_DATABASE_NAME
   DB_USERNAME=CPANEL_DATABASE_USER
   ```

4. Check `php artisan migrate:status` against the intended database once the environment and dependencies are in place. If any pending migration creates a table already present, reconcile the schema and migration history on staging before proceeding. Deploy after verifying the imported database.

   ```bash
   bash deploy/cpanel-deploy.sh
   ```

   The `--seed-initial-catalog` option is for an empty database. Set `CPANEL_PHP_BIN` or `CPANEL_COMPOSER_BIN` if your host uses different paths. If changing environment values later, edit the application's production `.env` and rerun the deployment script to refresh the config cache.

## Publish future updates

On your Mac, review `git status --short` and `git diff` from the project folder. The script rebuilds the frontend, stages all non-ignored changes, commits them, and pushes `main`.

```bash
bash scripts/git-push-update.sh "Describe the update"
```

On cPanel, back up `CPANEL_DATABASE_NAME` and uploaded files under `storage/app/public` before applying the update. The deploy script keeps `/storage/...` URLs live by linking both Laravel's `public/storage` path and the cPanel document root's `storage` path to that uploaded-media directory. Run the following from the existing production checkout:

```bash
cd ~/repositories/coast-rider
bash deploy/cpanel-update.sh
```

If the update script itself has not reached cPanel yet, bootstrap it with one fast-forward pull:

```bash
git pull --ff-only origin main
bash deploy/cpanel-deploy.sh
```

## Background mail delivery

The production template uses Laravel's database queue and secure SMTP on `the configured SMTP server`. Configure a supervised queue worker if available. On cPanel, one alternative is a cron entry like the following, using the actual paths and the host's `flock` command:

```cron
* * * * * cd ~/repositories/coast-rider && flock -n storage/framework/queue-worker.lock /opt/cpanel/ea-php84/root/usr/bin/php artisan queue:work --stop-when-empty --tries=3 --timeout=90 >> storage/logs/queue-worker.log 2>&1
```

## Verify before opening the site to customers

- Check HTTPS and `/up`, then open the homepage, tours, safaris, transfers and contact pages.
- Sign in with the production owner account. Confirm that only authorized staff have admin access.
- Submit controlled test enquiries and verify that office notifications arrive at `info@coastridertour.com`. Verify any customer confirmation and PDF link using a controlled test address.
- Verify catalog prices, booking confirmations and media links. Confirm the approved public phone or WhatsApp details if the business will use those channels.
- Remove the initial admin password from the production environment files after confirming first sign-in. Preserve the app key. Archive or remove the release archive from the host after deployment.

## Instagram homepage feed

Create a Meta app with Instagram Login for the Coast Rider professional account. Authorize the app with `instagram_business_basic` and set `INSTAGRAM_ACCESS_TOKEN` in the server's `.env`. Refresh Laravel's configuration cache after changing the token.

Run `php artisan instagram:refresh` to load the first posts. When Laravel's `schedule:run` is called every minute by the server scheduler, the Instagram feed refreshes every 30 minutes. Add `#CoastRiderUpdates` to the captions of feed posts that should appear on the homepage.

Renew the token before it expires. If a refresh fails, the website keeps the previously saved post links and image URLs.
