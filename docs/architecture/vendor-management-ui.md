# Vendor Management UI

## Scope

This milestone adds the first usable web flow on top of the completed Vendor Foundation:

- Session login and registration using Laravel's existing `web` guard.
- Authenticated vendor workspace routes.
- Vendor list / store switcher.
- Vendor onboarding through the existing `CreateVendorAction`.
- Vendor dashboard backed by real vendor and membership records.
- Vendor access checks through the existing `VendorPolicy`.

No database migration or Composer dependency change is required.

## Routes

| Method | URI | Name | Access |
|---|---|---|---|
| GET | `/` | `home` | Guest/auth redirect |
| GET | `/login` | `login` | Guest |
| GET | `/register` | `register` | Guest |
| POST | `/logout` | `logout` | Authenticated |
| GET | `/vendor` | `vendor.index` | Authenticated |
| GET | `/vendor/create` | `vendor.create` | Authenticated |
| GET | `/vendor/{vendor}/dashboard` | `vendor.dashboard` | Authenticated + vendor policy |

Vendor route model binding uses the existing `public_id` route key.

## Domain boundaries

- Livewire components handle presentation and request-level validation.
- `CreateVendorAction` remains the only path used by the onboarding UI to create a vendor and owner membership.
- `VendorPolicy` authorizes access to each vendor dashboard.
- `VendorPermissionContext` remains the only helper for switching Spatie permission-team context.
- Vendor index queries are constrained to active memberships belonging to the authenticated user.
- The dashboard re-authorizes the vendor on every Livewire render/request.

## Authentication scope and production checklist

This milestone adds a minimal first-party session login and registration flow using Laravel's configured `web` guard. Login attempts are rate-limited. Passwords are stored through the existing `User` model's hashed cast.

Before production, add and test:
- Email verification and verified-email enforcement for seller onboarding.
- Password reset UI and notification delivery.
- Registration abuse protection and CAPTCHA/risk controls where appropriate.
- Security review of session, cookie, HTTPS and mail configuration.

Do not treat the initial auth UI as a complete production identity suite.

## Explicitly deferred

- Vendor profile editing.
- Vendor document uploads and KYC review.
- Employee invitations and invitation token lifecycle.
- Vendor role assignment UI.
- Product catalog, inventory, orders, payments and fulfillment.
- Public storefront routes and public seller listings.

Employee invitations require a dedicated invitation table with hashed, expiring tokens and single-use acceptance. The membership table alone is not an invitation system.

## Data integrity and security

- No new migration is included.
- No `.env`, credentials, dependency directories or generated build output is included.
- Public vendor URLs use ULIDs, not internal integer IDs.
- Vendor membership and policy checks are repeated on server requests; hiding a link in Blade is not an authorization control.
- Dashboard member queries eager-load users to avoid N+1 queries.
