# Assad Wings Tours and Travel

Laravel, Inertia and React website for Zanzibar tours, Tanzania safaris, transfers, flight quote enquiries and administration.

## Local development

Use PHP 8.4.1 or later, Composer, Node.js, npm and MySQL. For a fresh checkout, copy `deploy/env.production.example` to `.env`, set `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `SESSION_SECURE_COOKIE=false` and `MAIL_MAILER=log`, and fill in the local MySQL database and user. Set or remove the optional `ADMIN_EMAIL` and `ADMIN_PASSWORD` values before seeding.

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
php artisan serve
```

Use `npm run dev` in a second terminal for frontend development. The PHP test suite requires the Composer development dependencies and `pdo_sqlite`.

## Production

See [the cPanel deployment guide](DEPLOYMENT.md).
