# Vendor Foundation

## Scope

This phase introduces the first multi-vendor domain foundation. It does not yet add catalog, inventory, cart, checkout, order, payment, or fulfillment tables.

## Existing stack retained

- Laravel 13.46.x
- PHP 8.4+ runtime (the lock file requires PHP >= 8.4.1)
- Livewire 4.4.x is already present in `composer.lock`; no Composer package change is required for this phase.
- MySQL-compatible schema
- Spatie Laravel Permission 8.6.x
- Existing Sanctum, Scout, Media Library, Brick Money, PHPUnit, Pint, and Larastan setup

## Domain ownership

- `Domain/Sellers`: vendors, memberships, vendor statuses, and vendor policies.
- `Domain/Identity`: customer addresses.
- `Application/Sellers`: vendor creation DTO and Action.
- `Support/Tenancy`: scoped Spatie permission-team context helper.
- `Http/Requests/Sellers`: HTTP validation boundary for vendor creation.

## Vendor isolation

The database is shared. Each vendor-owned record introduced in later phases must carry `vendor_id` and be queried through an authorized vendor scope. Catalog products remain platform-level records; seller listings and inventory are vendor-owned.

Spatie Teams uses `vendor_id` as its team key. Role definitions are global (`roles.vendor_id = NULL`) while each user's role assignment is attached to the active vendor in `model_has_roles.vendor_id`.

Every permission check that changes the active vendor context must restore the previous context and clear the user's cached `roles` and `permissions` relations. Use `VendorPermissionContext` rather than manually setting the registrar in controllers or Livewire components.

## Migration order

1. Existing migrations are preserved.
2. The duplicate Sanctum migration dated `2026_12_09_221118` is retained as a no-op; the earlier `2026_12_08_024028` migration is the sole owner of `personal_access_tokens`.
3. Create `vendors`.
4. Add Spatie Teams columns to permission tables.
5. Create `vendor_memberships`.
6. Create `addresses`.

The Teams upgrade follows Spatie's documented schema changes, with one deliberate security adjustment: existing unscoped pivot assignments receive sentinel `vendor_id = 0`, not `1`. Since real vendor IDs begin at `1`, legacy assignments cannot accidentally grant permissions inside the first vendor. Review and explicitly remap any legacy assignments after the migration if they should belong to a specific vendor.


## Known limitations

- There is no vendor onboarding UI or active-vendor session selector yet.
- There is no platform-admin bypass in `VendorPolicy` yet; platform-wide administration will be added as a separate authorization boundary.
- Address default uniqueness is enforced by a future address-management Action using a transaction, not by a cross-database partial unique index.
- Vendor document verification, tax profiles, payout details, catalog, inventory, and checkout are planned for later development.
