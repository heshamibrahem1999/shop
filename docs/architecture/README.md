# Shop Architecture

Shop is a Laravel modular monolith using a DDD / Clean Architecture hybrid.
It is not a microservices system.

## Layer boundaries

- Domain: business rules, domain models, events, value objects and invariants.
- Application: use-case Actions, DTOs and Queries.
- Infrastructure: external integrations and technical adapters.
- HTTP: controllers, Form Requests, API Resources and middleware.
- Support: shared technical primitives only.

## Dependency rules

1. Domain must not depend on HTTP controllers or vendor SDKs.
2. Application Actions coordinate use cases and domain behavior.
3. Infrastructure implements external integrations.
4. Controllers stay thin; validation belongs in Form Requests.
5. Use Eloquent relationships and eager loading to prevent N+1 queries.
6. Add repositories only when they provide a real abstraction.
7. Cross-domain collaboration must be explicit through Actions, contracts or events.
8. Heavy work belongs in queued Jobs.

## Marketplace invariants

- Internal primary keys remain BIGINT.
- Public-facing identifiers use ULIDs through App\Support\Models\HasPublicId.
- Models using HasPublicId require a unique public_id ULID column.
- Product is the catalog definition; Vendor Listing / Offer is seller-specific.
- Vendor-owned data must be seller-scoped and protected by Policies.
- Orders preserve item, price, tax and address snapshots.
- Inventory reservation and order placement use transactions and row locking.
- Payment, checkout and webhook entry points must be idempotent.
- Money calculations use Brick Money / exact decimal arithmetic.

## Local development baseline

- PHP 8.4.14 (locked dependencies require PHP >= 8.4.1).
- Laravel 13.x.
- MySQL database: shop.
- Local queue, cache and sessions: database drivers.
- Scout local driver: collection until a production search engine is selected.
- PHPUnit is the test runner.
- Pint formats PHP; Larastan checks application code.
- Tailwind CSS 4 and Vite build frontend assets.
- Horizon is deferred to Linux / WSL2 / Docker because native Windows PHP lacks pcntl and posix.
