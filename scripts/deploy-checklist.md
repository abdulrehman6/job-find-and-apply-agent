# JobPilot deploy checklist

- [ ] PHP 8.2+ with mbstring, openssl, pdo_mysql, curl, xml, fileinfo, zip
- [ ] memory_limit 256M, max_execution_time 120, upload 4M
- [ ] MySQL database and user created
- [ ] Code is outside `public_html`; only `public` is on the web
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `.env` created on the server, `APP_DEBUG=false`, `APP_URL` is https
- [ ] `php artisan key:generate`
- [ ] `php artisan migrate --force`
- [ ] Seed admin, profile, and settings
- [ ] `php artisan storage:link`
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] `storage` and `bootstrap/cache` writable
- [ ] Cron every minute: `php artisan schedule:run`
- [ ] SSL on, and a test mail succeeded
- [ ] CV uploaded, dry-run checked, then dry-run turned off on purpose
