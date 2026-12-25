# Malicem CRM

A CRM built on Symfony 7.4 LTS: companies, contacts and a deal pipeline, behind a login.

## Setup

Needs PHP 8.3+ with the `intl` and `pdo_sqlite` extensions, and [Composer](https://getcomposer.org).

```bash
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:tenant:create "My Company"        # prints the tenant ID
php bin/console app:user:create you@example.com 1     # 1 is the tenant ID; asks for a password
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
- Dates are shown and entered with Buddhist years but stored with Gregorian years (`src/Form/BuddhistDateType.php`).
- Error pages come from `templates/bundles/TwigBundle/Exception/error.html.twig`. In dev, preview them at `/_error/404`.
- Every signed-in user can see and edit every record of their own tenant. There are no per-user permissions yet.
- Deals move through Lead, Qualified, Proposal and Negotiation, and end as Won or Lost (`src/Enum/DealStage.php`).
- Deleting a company or contact keeps its related records and only removes the link.

## Tenants

All tenants share one database. Each user belongs to one tenant, and each company, contact and deal has a `tenant_id`. Four layers keep tenants apart:

1. `TenantFilter`, a Doctrine filter that is always on, adds `tenant_id = ?` to every ORM query. With no tenant set, queries return nothing.
2. `TenantRequestListener` takes the tenant from the signed-in user, never from the URL or a form.
3. `TenantGuard` stamps new records with the current tenant and refuses writes that touch another tenant's records.
4. `TenantVoter`, used through `#[IsGranted]`, checks each record again before a controller acts on it. Other tenants' records answer 404.

When extending the app:

- A new entity with customer data must implement `TenantOwned` and use `TenantOwnedTrait`. A test fails if you forget.
- Commands and background jobs must call `TenantContext::switchTo($tenantId)` before touching records.
- Raw SQL bypasses the filter, so add the `tenant_id` condition yourself.

Upgrading a database from before tenants existed moves all its users and records into one tenant named "องค์กรหลัก". Back up first: this cannot be rolled back.

## Tests

```bash
php bin/phpunit
```

Tests use an in-memory database, so they need no setup.
