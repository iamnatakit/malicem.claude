# Malicem CRM

A CRM built on Symfony 7.4 LTS: companies, contacts and a deal pipeline, behind a login.

## Setup

Needs PHP 8.3+ with the `intl` and `pdo_sqlite` extensions, and [Composer](https://getcomposer.org).

```bash
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:user:create you@example.com   # asks for a password
php -S localhost:8000 -t public
```

Then open http://localhost:8000. There is no public sign-up; add each user with `app:user:create`.

## Configuration

Defaults are in `.env`. Override them in `.env.local`, which git ignores.

| Variable | Purpose |
| --- | --- |
| `DATABASE_URL` | SQLite file by default; `.env` has PostgreSQL and MySQL examples |
| `APP_CURRENCY` | Currency code for all deal amounts, `THB` by default |
| `APP_SECRET` | Must be set to a long random value in production |

In production, also set `APP_ENV=prod` and run `php bin/console asset-map:compile` on each deploy.

## How it works

- The interface is in Thai. Page text is in `templates/`, `src/Form/` and `src/Enum/DealStage.php`; validation and sign-in messages are in `translations/`.
- Dates are shown with Buddhist years but stored, and usually entered, with Gregorian years. The browser controls the date field.
- Error pages come from `templates/bundles/TwigBundle/Exception/error.html.twig`. In dev, preview them at `/_error/404`.
- Every signed-in user can see and edit every record. There are no per-user permissions yet.
- Deals move through Lead, Qualified, Proposal and Negotiation, and end as Won or Lost (`src/Enum/DealStage.php`).
- Deleting a company or contact keeps its related records and only removes the link.

## Tests

```bash
php bin/phpunit
```

Tests use an in-memory database, so they need no setup.
