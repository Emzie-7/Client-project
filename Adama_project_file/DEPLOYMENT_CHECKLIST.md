# VIP FARM Deployment Checklist

## Current Standard Structure

- `app/` - core application logic
- `auth/` - login and signup entry pages
- `public/css/` - stylesheet assets
- `web_pages/` - main portal pages
- `templates/` - shared layout partials
- `views/` - rendered page views
- `database_docs/` - SQL setup files

Note:
- `logic_&_php_files/` and `login_and_signup_pages/` still exist as compatibility shims so older local links do not break during transition.

## Free Hosting Preparation

1. Choose a PHP + MySQL host.
   Examples: InfinityFree or another PHP/MySQL-compatible host.
2. Create the MySQL database on the host.
3. Import `database_docs/database_full_setup.sql`.
4. Upload the project files.
5. Point the web root to this project folder if the host allows it.
6. Update `.env` with production database credentials.
7. Update `.env` mail values for the real farm sender account.
8. Set the live domains:
   - `vipfarm.com`
   - `system.vipfarm.com`

## Required `.env` Review

Check these before going live:

- `DB_HOST`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`
- `APP_CUSTOMER_HOSTS`
- `APP_INTERNAL_HOSTS`
- `SMTP_HOST`
- `SMTP_PORT`
- `SMTP_USERNAME`
- `SMTP_PASSWORD`
- `SMTP_ENCRYPTION`
- `MAIL_FROM`

Recommended host values:

```env
APP_CUSTOMER_HOSTS=vipfarm.com,www.vipfarm.com
APP_INTERNAL_HOSTS=system.vipfarm.com,www.system.vipfarm.com
```

## Domain Behavior

- Customer domain opens customer login flow
- Staff domain opens admin/worker system login flow

## Final Pre-Launch Checks

1. Customer signup works
2. Customer login works
3. Staff login works
4. Order placement works
5. Payment confirmation works
6. Receipt notification works
7. Maintenance mode works
8. Dashboard loads
9. SMTP sends real mail
10. HTTPS is active
