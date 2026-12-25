# Malicem CRM

A CRM built on Symfony 7.4 LTS: companies, contacts, a deal pipeline and email, behind a login.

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
| `APP_TIMEZONE` | Time zone for displayed times, `Asia/Bangkok` by default |
| `MAILER_DSN` | The email service, see [Email](#email). By default emails are discarded |
| `MAILER_FROM` | Sender address, on a domain verified with that service |
| `APP_SECRET` | Must be set to a long random value in production |

In production, also set `APP_ENV=prod` and run `php bin/console asset-map:compile` on each deploy.

## How it works

- The interface is in Thai. Page text is in `templates/`, `src/Form/` and `src/Enum/DealStage.php`; validation and sign-in messages are in `translations/`.
- Dates are shown and entered with Buddhist years but stored with Gregorian years (`src/Form/BuddhistDateType.php`).
- Error pages come from `templates/bundles/TwigBundle/Exception/error.html.twig`. In dev, preview them at `/_error/404`.
- Every signed-in user can see and edit every record of their own tenant. There are no per-user permissions yet.
- Deals move through Lead, Qualified, Proposal and Negotiation, and end as Won or Lost (`src/Enum/DealStage.php`).
- Deleting a company or contact keeps its related records and only removes the link.

## Email

Users email a contact from the contact's page. The app stores the email, queues it with Symfony Messenger, and a worker sends it with Symfony Mailer. Every tenant sends from `MAILER_FROM` under its own name, and replies go to the user who wrote the email.

**1. Choose an email service** by setting `MAILER_DSN` in `.env.local` or the server environment. Any service with SMTP works:

```bash
MAILER_DSN=smtp://USER:PASSWORD@smtp.example.com:587   # URL-encode special characters in the password
MAILER_FROM=crm@your-domain.com
```

To use a service's API instead, install its [Symfony package](https://symfony.com/doc/current/mailer.html#using-a-3rd-party-transport), such as `composer require symfony/amazon-mailer`, and use the DSN from its documentation. Verify your domain with the service (SPF and DKIM), or emails may land in spam.

**2. Test the connection**

```bash
php bin/console mailer:test you@example.com --from=crm@your-domain.com
```

**3. Keep a worker running.** Nothing is sent without it. In production, let systemd or Supervisor restart it:

```bash
php bin/console messenger:consume async --time-limit=3600 --memory-limit=128M
```

Run `php bin/console messenger:stop-workers` on each deploy so workers load the new code.

A failed email is retried three times over about seven minutes, then marked "ส่งไม่สำเร็จ" with a button to send it again. `php bin/console messenger:failed:show` shows the reason. "ส่งแล้ว" means the service accepted the email, not that it reached the inbox. Each tenant can send 200 emails per hour (`config/packages/rate_limiter.yaml`).

## Tenants

All tenants share one database. Each user belongs to one tenant, and each company, contact, deal and email has a `tenant_id`. Four layers keep tenants apart:

1. `TenantFilter`, a Doctrine filter that is always on, adds `tenant_id = ?` to every ORM query. With no tenant set, queries return nothing.
2. `TenantRequestListener` takes the tenant from the signed-in user, never from the URL or a form.
3. `TenantGuard` stamps new records with the current tenant and refuses writes that touch another tenant's records.
4. `TenantVoter`, used through `#[IsGranted]`, checks each record again before a controller acts on it. Other tenants' records answer 404.

When extending the app:

- A new entity with customer data must implement `TenantOwned` and use `TenantOwnedTrait`. A test fails if you forget.
- Commands must call `TenantContext::switchTo($tenantId)` before touching records. Messages sent through Messenger carry their tenant automatically (`TenantMiddleware`).
- In commands and message handlers, load records with `findOneBy()`, not `find()`. `find()` can return a record already in memory without applying the filter.
- Raw SQL bypasses the filter, so add the `tenant_id` condition yourself.

Upgrading a database from before tenants existed moves all its users and records into one tenant named "องค์กรหลัก". Back up first: this cannot be rolled back.

## Tests

```bash
php bin/phpunit
```

Tests use an in-memory database, so they need no setup.
