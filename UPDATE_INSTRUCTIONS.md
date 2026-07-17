# RS8 Asset Management - Login Update

## Included
- Secure login and logout using Laravel authentication
- Session regeneration after login
- Remember Me support
- Authentication middleware for dashboard and management modules
- Public QR scan page for asset tags
- Admin account seeder
- User dropdown and logout controls

## Install / Update

1. Back up the current project and database.
2. Replace the project files with this updated copy.
3. Confirm the `.env` database settings.
4. Run:

```bash
composer install
php artisan migrate --seed
php artisan optimize:clear
```

If the tables already exist, `php artisan migrate --seed` will only run pending migrations and refresh the seeded admin account.

## Default Administrator

- Email: `admin@rs8.com`
- Password: `RS8Admin@2026`

Change the password after confirming that login works. Do not keep the default password on a public production server.
