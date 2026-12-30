# Shop API v1

Base URL: `/api/v1`. All responses are JSON. Money is always integer
minor units plus a currency code (`price_minor: 2500`, `currency:
"EGP"` means EGP 25.00). Product, store, category and order ids in
responses are public ULIDs; products and stores can also be addressed
by slug.

Send `Accept-Language: ar` for Arabic labels and formatted prices,
or `en` for English. Without the header, a signed-in user's saved
language is used.

Rate limits: 120 requests/minute per user or IP; token issuing is
limited to 10/minute per email + IP. Validation failures return
`422` with an `errors` object keyed by field.

## Authentication (Sanctum tokens)

Issue a token:

```http
POST /api/v1/auth/token
Content-Type: application/json

{"email": "buyer@example.com", "password": "password", "device_name": "phone"}
```

```json
{
  "token": "1|…",
  "token_type": "Bearer",
  "user": {"id": 2, "name": "Demo Buyer", "email": "buyer@example.com",
           "account_type": "buyer", "locale": "en", "email_verified": true}
}
```

Use it as `Authorization: Bearer <token>`. `GET /api/v1/auth/me`
returns the current user; `DELETE /api/v1/auth/token` revokes the
token used for the request.

## Catalog (public)

- `GET /api/v1/products` — paginated (`data`, `links`, `meta`).
  Filters: `q`, `category` (slug), `store` (slug), `deals=1`,
  `in_stock=1`, `min_price_minor`, `max_price_minor`, `min_rating`,
  `sort` (`newest|price_asc|price_desc|rating|name`), `per_page`
  (max 50).

  ```http
  GET /api/v1/products?q=headphones&in_stock=1&sort=price_asc
  ```

- `GET /api/v1/products/{id-or-slug}` — one product with store,
  category, rating, image URL/srcset and flash-deal state. Products
  with options also carry `has_variants`, `option_groups` (each with
  its values) and `variants` (id, SKU, label, price and stock per
  combination).
- `GET /api/v1/categories` — active categories with product counts.
- `GET /api/v1/stores` — active stores, paginated.
- `GET /api/v1/stores/{id-or-slug}` — one store. Stores carry
  `is_on_vacation`, `vacation_message` and `vacation_until`; while a
  store is on vacation its products are absent from product lists
  and cannot be added to a cart or checked out.

## Cart (signed in)

- `GET /api/v1/cart` — items, count and totals grouped by currency.
- `POST /api/v1/cart/items` — `{"product_id": "<ulid-or-slug>",
  "quantity": 2}`. For a product with options, add
  `"variant_id": "<variant ulid>"` (from the product detail);
  omitting it is a `422`. Stock limits are enforced per variant.
- `PATCH /api/v1/cart/items/{product}` — `{"quantity": 3}`
  (`0` removes the line). Include `variant_id` for variant lines.
- `DELETE /api/v1/cart/items/{product}` — remove the line; pass
  `?variant_id=<variant ulid>` for a variant line.

Every cart response returns the full updated cart.

Discounts stack in a fixed order: coupon first (only order groups
priced in the coupon currency), loyalty points second (capped at
the configured share of the subtotal, 20% by default, and by the
buyer's balance), gift card last (only groups in the card
currency; it can also cover shipping, and a partial spend keeps
the remaining balance). Loyalty points and gift cards are funded
by the marketplace, so they do not reduce store earnings; a coupon
does. Points are earned when an order is delivered.

## Checkout and orders (signed in, verified email)

```http
POST /api/v1/checkout
Authorization: Bearer <token>
Content-Type: application/json

{
  "address": {
    "recipient_name": "Demo Buyer", "phone": "+201000000000",
    "country_code": "EG", "state": "Alexandria", "city": "Alexandria",
    "address_line_1": "12 Corniche Road", "save": true
  },
  "coupon_code": "WELCOME10",
  "loyalty_points": 120,
  "gift_card_code": "GIFT-XXXX",
  "notes": "Ring the bell"
}
```

Or pass `"address_id": "<saved address ulid>"` instead of `address`.
Cash on delivery. A cart spanning several stores creates one order
per store; the response is `201` with the created orders.

- `GET /api/v1/orders` — your orders, paginated, newest first.
- `GET /api/v1/orders/{id}` — one of your orders (others return 404).
- `POST /api/v1/orders/{id}/cancel` — cancel a pending order; stock
  is returned.

## Wishlist (signed in)

- `GET /api/v1/wishlist` — saved products.
- `POST /api/v1/wishlist` — `{"product_id": "<ulid-or-slug>"}` (idempotent).
- `DELETE /api/v1/wishlist/{product}` — remove (idempotent).
