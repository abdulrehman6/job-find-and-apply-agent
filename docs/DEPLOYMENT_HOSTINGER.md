# Deploy JobPilot on Hostinger shared hosting

JobPilot is a Laravel 11 app. On shared hosting there is no Docker, Redis, queue daemon, or Node. One cron job runs the scheduler. The scheduler drains a few queued tasks per minute and continues any discovery run that is still in progress.

Build the CSS on your own computer before you upload. The server does not have Node.

## 1. PHP in hPanel

1. Open hPanel → Websites → your site → Advanced → PHP Configuration.
2. Choose PHP 8.2 or newer.
3. Enable `mbstring`, `openssl`, `pdo_mysql`, `curl`, `xml`, `fileinfo`, and `zip`.
4. Set `memory_limit` to `256M`, `max_execution_time` to `120`, and `upload_max_filesize` and `post_max_size` to `4M`.

## 2. MySQL

1. hPanel → Databases → MySQL Databases.
2. Create a database, a user, and a password.
3. Add the user to the database with all privileges.
4. Write down the database name, user, password, and host. The host is usually `localhost`.

## 3. Get the code onto the server

The GitHub repo is private: `https://github.com/abdulrehman6/job-find-and-apply-agent`.

### Option A — hPanel Git

1. On GitHub, open the repo → Settings → Deploy keys → Add deploy key.
2. Paste a read-only public key you generated with `ssh-keygen -t ed25519 -C "hostinger-jobpilot"`.
3. In hPanel → Git, connect the repository and set the branch to `main`.
4. Deploy. Note the folder hPanel created.

### Option B — SSH

```bash
cd ~
git clone git@github.com:abdulrehman6/job-find-and-apply-agent.git jobpilot
cd jobpilot
git checkout main
```

If GitHub asks for a password, use a personal access token or the deploy key. Do not put the token in the repo.

## 4. Where the files go

Put the Laravel project **outside** `public_html`. Only the `public` folder should be on the web.

Recommended layout:

```text
/home/USER/domains/DOMAIN/jobpilot/          ← the whole app
/home/USER/domains/DOMAIN/public_html        ← symlink to jobpilot/public
```

```bash
mv public_html public_html_backup
ln -s /home/USER/domains/DOMAIN/jobpilot/public public_html
```

Use this layout. The `.env` file, the CV, and the database credentials stay out of the document root.

If the host cannot change the document root or use a symlink, keep the project one level above `public_html` and copy `public/` into `public_html`, then edit `public_html/index.php` so the paths point at the project:

```php
require __DIR__.'/../jobpilot/vendor/autoload.php';
$app = require_once __DIR__.'/../jobpilot/bootstrap/app.php';
```

Do not leave `.env` inside `public_html`.

## 5. Install and migrate

SSH:

```bash
cd /home/USER/domains/DOMAIN/jobpilot
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=AdminSeeder
php artisan db:seed --class=ProfileSeeder
php artisan db:seed --class=SettingsSeeder
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`storage:link` only exposes `storage/app/public`. CVs stay in `storage/app/private`.

If SSH is not available, run `composer install --no-dev --optimize-autoloader` on your computer and upload the `vendor` folder. Then run the artisan commands from hPanel's PHP terminal if it has one.

## 6. The server `.env`

Create `.env` on the server. Never commit it.

Start from `.env.example`. Set:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://your-domain`
- the MySQL values from step 2
- `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`
- SMTP values
- `ADMIN_EMAIL` and `ADMIN_PASSWORD`
- `GEMINI_API_KEY` or `GROQ_API_KEY`
- `JSEARCH_API_KEY` if you want JSearch

Every variable is listed, with a comment, in `.env.example`.

## 7. Permissions

```bash
chmod -R 775 storage bootstrap/cache
```

The PHP user must be able to write those two directories. Do not chmod the whole project to 777.

## 8. Cron

hPanel → Advanced → Cron Jobs → one job, every minute:

```bash
* * * * * /usr/bin/php /home/USER/domains/DOMAIN/jobpilot/artisan schedule:run >> /dev/null 2>&1
```

Find the PHP binary with SSH:

```bash
which php
php -v
```

Use the binary that prints PHP 8.2 or newer. On some plans it is `/opt/alt/php82/usr/bin/php`.

That single cron line is the only background process. It starts discovery at the time you set in Settings, continues unfinished batches, expires old approvals, sends the digest, and runs `queue:work --stop-when-empty --max-time=50` so mail goes out without a daemon.

## 9. HTTPS

hPanel → SSL → install Let's Encrypt. Then in `.env` set `APP_URL` to the `https://` address. JobPilot forces HTTPS when `APP_ENV=production`.

## 10. Mail

Create a mailbox in hPanel, for example `jobs@your-domain`.

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=jobs@your-domain
MAIL_PASSWORD=the-mailbox-password
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=jobs@your-domain
MAIL_FROM_NAME=JobPilot
```

```bash
php artisan jobpilot:test-mail
```

Read the inbox. If it fails, try port `587` and `MAIL_ENCRYPTION=tls`.

## 11. First run

Dry-run is on by default. Real application emails are not sent.

```bash
php artisan jobpilot:run --dry-run
```

Then:

1. Open the site and log in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`.
2. Change the password on the Profile page.
3. Upload your CV (PDF, max 2 MB).
4. Confirm a job appears, or read Run logs if a source failed because a key is missing.
5. Open an approval email and press the button on the confirmation page. A scanner that only opens the link does not approve anything.
6. When the letter and the CV look right, turn Dry-run off in Settings.

## 12. Updates, rollback, backups, and problems

### Update

```bash
cd /home/USER/domains/DOMAIN/jobpilot
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

CSS is already in `public/build`. Do not run `npm` on the server.

### Rollback

```bash
git log --oneline -5
git checkout <previous-commit-hash>
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
```

Prefer `git checkout v1.0.0` if you tagged a known good release. Take a database backup before migrating.

### Backups

- hPanel → Databases → Backups, on a daily schedule.
- Or SSH, with the password supplied by the environment and not written into the repo:

```bash
mysqldump -u DB_USER -p DB_NAME > ~/jobpilot-$(date +%F).sql
```

- `php artisan jobpilot:backup` writes a SQL file under `storage/app/private/backups/`.

### Troubleshooting

| What you see | What to check |
| --- | --- |
| 500 error | `storage/logs/laravel.log`. `APP_DEBUG=false` hides the reason in the browser on purpose. |
| Blank page | `storage` and `bootstrap/cache` must be writable. Re-run `php artisan config:clear`. |
| Cron does nothing | The PHP path in the cron line. `which php` and `php -v` must be 8.2+. |
| Mail never arrives | `php artisan jobpilot:test-mail`. Port 465/ssl or 587/tls. The From address must be the mailbox. |
| Permission denied | `chmod -R 775 storage bootstrap/cache`. |
| Timeout | Discovery runs in batches of 5. Leave the every-minute cron in place and click Run now again, or wait. |
| Approval link says invalid | `APP_URL` must be the https address you actually use. Run `php artisan config:cache` after changing it. |
