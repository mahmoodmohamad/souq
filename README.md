# سوق — Souq

A Laravel storefront milestone: a catalogue with variants and per-variant stock, a cart, coupons, shipping zones and tax, orders with a status history, an admin panel, and a Sanctum API for a future mobile client. Arabic-first (RTL) with an English switch, prices in EGP.

![Storefront](docs/screenshots/home.png)

## What is in this milestone

| Area | Details |
| --- | --- |
| **Catalogue** | Products with nested categories (parent filter includes children), attributes and values, per-product gallery, search by name/SKU, filters by category, attribute value and price, sorting. |
| **Variants** | Every variant has its own SKU, price override and **stock**; the product shows "from" pricing and disables sold-out options. |
| **Cart** | Session cart for guests, user cart when signed in, merged on login. Quantity is checked against stock on every change. |
| **Coupons** | Percent or fixed amount, minimum subtotal, maximum discount, usage limit, start/end window. |
| **Shipping & tax** | Shipping zones with a per-zone cost and a free-shipping threshold; VAT is extracted from prices at the product's own rate. |
| **Payments** | A `PaymentGateway` interface with three calls (`name`, `initiate`, `verifyWebhook`). Ships with `FakeGateway` (default, no network, no keys) and `PaymobGateway` (Accept API + HMAC-SHA512 webhook verification). |
| **Orders** | `pending → paid → shipped → delivered`, plus `cancelled` from any live state. Every change writes a status-history row, and cancelling returns the stock. |
| **Stock** | Taken inside the order transaction with `lockForUpdate`, so two shoppers cannot buy the same last item. |
| **Admin** | Dashboard (revenue, pending orders, low stock), products with variant rows, categories, orders + status changes, coupons, shipping zones. |
| **API** | Sanctum tokens: register, login, catalogue, cart, coupon, checkout, orders. |
| **Quality** | Form Requests, an `OrderPolicy`, services for cart/pricing/orders/inventory, indexed migrations, demo seeders, 52 feature and unit tests, Pint, GitHub Actions. |

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Demo accounts (all data is invented):

```
admin@souq.test  / password   → /admin
demo@souq.test   / password   → storefront
```

## Payment gateways

Checkout never talks to a gateway directly; it asks `App\Services\Payments\GatewayManager` for the configured driver.

- **fake** (default): `SOUQ_PAYMENT_GATEWAY=fake`. No keys, no network. It signs its own webhook payload with the app key, so the "reject unsigned webhooks" path is real and tested. The fake payment screen lives at `/checkout/fake/{order}/{reference}`.
- **paymob**: set `PAYMOB_API_KEY`, `PAYMOB_INTEGRATION_ID`, `PAYMOB_IFRAME_ID`, `PAYMOB_HMAC_SECRET` and `SOUQ_PAYMENT_GATEWAY=paymob`. The gateway refuses to run while any of those is blank, so nothing ships with live credentials. **Its live calls are not exercised by the test suite** — only the fake gateway is.

Webhooks: `POST /webhooks/payments/{gateway}`. The signature is verified before anything is written, the update is idempotent, and CSRF is exempted for that path.

## API

`POST /api/login` returns a bearer token.

| Method | Endpoint |
| --- | --- |
| POST | `/api/register`, `/api/login` |
| GET | `/api/me` (auth) |
| GET | `/api/products`, `/api/products/{slug}`, `/api/categories` |
| GET/POST | `/api/cart` (auth) |
| PATCH/DELETE | `/api/cart/{item}` (auth) |
| POST | `/api/cart/coupon` (auth) |
| POST | `/api/checkout` (auth) |
| GET | `/api/orders`, `/api/orders/{order}` (auth) |
| POST | `/webhooks/payments/{gateway}` (public, signature verified) |

## Tests

```bash
php artisan test          # 52 tests, 146 assertions
vendor/bin/pint --test
```

Covered: catalogue visibility and parent-category filtering, cart limits against stock, coupon maths (percent, capped, fixed, minimum, expired, exhausted), shipping thresholds, tax extraction, checkout creating the order and taking stock atomically, checkout refusing when stock ran out after adding to cart, webhook signature rejection, a valid webhook marking the order paid, repeated webhooks staying idempotent, failed payments, the fake payment screen, order transitions including stock return on cancel, admin authorisation and CRUD, and the API surface including cross-customer order access.

CI runs the suite on PHP 8.4 with SQLite and checks Pint.

## Not in this milestone

- **No real payment is taken.** The fake gateway is the default; Paymob needs the merchant's own keys and a live account.
- **Product images are URLs**, not uploads — the admin form takes one URL per line. A media library with uploads and thumbnails is the next step.
- **No transactional email** (order confirmation, shipping notice) and no queue workers.
- **No refunds or partial cancellations**, no returns workflow, no multi-currency conversion (EGP is the store currency).
- Single store, single language pair, no per-product translations beyond `name_en` / `description_en`.

## License

MIT — see [LICENSE](LICENSE). Arabic README: [README.ar.md](README.ar.md).

---

## Live demo

- **Storefront:** https://souq.freedev.app/shop
- **Admin:** https://souq.freedev.app/admin — `admin@souq.test` / `password`
- **Customer account:** `demo@souq.test` / `password`

> Demonstration build only, not production-ready for customers. All data is fake and the payment gateway is `FakeGateway` — no real payments, no Paymob keys.

## Contribution

Designed and developed by Mahmoud, with AI tools used in parts of the writing and review stages, and outputs reviewed and verified.
