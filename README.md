# RoadSter Logistics

RoadSter Logistics is a demo Japanese used-car export and shipping platform for Uganda and East Africa.

## Requirements

- PHP 8.2 or newer
- Composer
- MySQL
- XAMPP or an equivalent local web server

## Setup

```bash
composer install
copy .env.example .env
```

Create a MySQL database named `roadster`, then configure `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=roadster
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
```

```bash
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Open `http://127.0.0.1:8000`.

## Wasmer deployment

The root `Anybuild` configuration uses Wasmer's Laravel provider, PHP 8.4, and `npm run build`. PHP 8.4 matches the locked Symfony dependencies. It preserves the configured startup command and sets the post-deploy migration to run non-interactively:

```bash
php artisan migrate --force
```

For Wasmer's managed database, the app uses `DB_NAME` first and falls back to Laravel's `DB_DATABASE` for local setups.

The startup command uses Bash to run package discovery, migrations, and the repeat-safe demo seeder before starting the app on port 8080.

Wasmer also stores a Start command in the application's Build and Deployment settings. If it still contains the Laravel preset command, replace it with the following and save; saved settings apply only to subsequent deployments:

```bash
bash -c 'php artisan package:discover --ansi && php artisan migrate --force && php artisan db:seed --force && exec php -S 0.0.0.0:8080 -t public'
```

## Demo credentials

All accounts use password `password`.

| Role | Email |
|---|---|
| Super admin | admin@roadster.com |
| Inventory manager | inventory@roadster.com |
| Sales | sales@roadster.com |
| Finance | finance@roadster.com |
| Logistics | logistics@roadster.com |
| Buyer | mugisha@example.com |

## Scheduler

```text
* * * * * cd /path/to/RoadSter\ Logistics && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled commands:

- `php artisan roadster:expire-holds` every 5 minutes
- `php artisan roadster:watchlist-changes` hourly

## Features

- Public marketplace, filtering, vehicle details, and landed-cost calculator
- Manual reservation holds and printable invoices
- Manual payment proof upload and finance verification
- Shipment milestones, documents, and public order tracking
- Role-based dashboards and staff portals
- CSV inventory import, freight/country settings, users, and audit log
- Uganda/Kenya/Tanzania localization and USD/UGX display toggle

## Assumptions

The platform is a demo. Payments are manual and no real money is charged. The default exchange rate is UGX 3,700 per USD. Import duties and port handling are not included.

## Future work

Real payment gateways, SMS or WhatsApp sending, and server-side PDF generation are out of scope.
