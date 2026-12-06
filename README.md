# Restaurant Management System

A complete restaurant back office and ordering system built with Laravel, Blade and Bootstrap-based admin UI. Four staff roles (admin, waiter, cashier, kitchen), a public QR menu, table reservations, offers, billing and a REST API.

Built from a five week plan: weeks 1-4 are the web application, week 5 is the API layer.

## Tech stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel Framework **13.45.0** (`laravel/framework ^13.17`), PHP 8.4 |
| Views | Blade, server rendered, no Node build step |
| UI kit | Tabler 1.8.1 (Bootstrap 5 based) with the RTL stylesheet, vendored in `public/vendor` |
| Charts | Chart.js 4.6.2 (vendored) |
| Database | MySQL for normal use, SQLite out of the box so it runs anywhere |
| Auth | Laravel session auth for the web, Laravel Sanctum 4 tokens for the API (24 hour expiry) |
| QR codes | `bacon/bacon-qr-code` (SVG for the page, PNG rendered with GD for printing) |
| PDF | `barryvdh/laravel-dompdf` |
| Languages | English and Arabic, full RTL layout, per-user language switch |

No paid services, no hosted dependencies and no external assets are needed: CSS, JS and fonts are served from the repository.

## What each week produced

**Week 1 - foundation and authentication**
- Laravel project, database schema (sections, categories, subcategories, menu items, tables, offers, reservations, orders, order items, bills, settings, waiter calls).
- Authentication with **no public registration**: staff accounts are created by an admin only. Login is rate limited (5 attempts per minute), inactive accounts are refused.
- Four roles with route middleware: `admin`, `waiter`, `cashier`, `kitchen_staff`. Each role lands on its own dashboard; admins can open every area.
- Admin staff management (create, edit, deactivate, reset password), profile page, language switch (EN/AR with RTL).

**Week 2 - hierarchical menu, tables and QR codes**
- Three level menu: section -> category -> subcategory -> item, each level managed from the admin panel with ordering, Arabic names and active flags.
- Menu items with price, preparation time, availability, tags (vegetarian, vegan, spicy, chef special, popular) and image upload.
- Tables with number, type (public/private), capacity range, location and status. Private tables can only be booked in advance.
- A QR code per table: SVG on screen, 1000px PNG download, printable A4 sheet with every table's code. Scanning opens the public menu for that table and validates the token.
- Public menu (no login) grouped by section, with offers applied and a "call waiter" action.

**Week 3 - orders, kitchen and reservations**
- Waiter order taking: pick a table, capture guest name/phone/party size, add items with quantity and per-item special instructions, live totals with offers, tax and service charge applied.
- Place order -> auto-printed kitchen order ticket (KOT) on an 80mm layout.
- Kitchen display board with two columns (pending, preparing), elapsed time with urgency colouring, auto refresh every 15 seconds, start/ready actions, today's history.
- Reservations: immediate (walk-in now) or scheduled, duration 60/90/120 minutes, automatic table assignment with conflict detection, arrival check-in that opens an order, cancel and no-show.
- Waiter dashboard: available tables, own active orders, open waiter calls, today's reservations.

**Week 4 - offers, billing and reports**
- Item-specific offers: percentage or fixed discount, date range, time window, selected days, chosen items, active toggle, "show on menu" flag. The best applicable offer per item is applied automatically at menu display, order taking and billing.
- Billing: generate a bill from a ready/served order, pay by cash/card/UPI/other, change calculation for cash, thermal 80mm receipt, void with an admin password and a recorded reason. Paying closes the order and frees the table.
- Reports: daily sales (hourly chart, payment breakdown, top items, top waiters), monthly (daily trend, month over month change, category sales), custom range with a comparison range, popular items (best sellers, slow movers, never ordered, filters by section/category/subcategory, sort by revenue/quantity/orders), offers performance, table utilization. CSV and PDF export.
- Settings: restaurant name (EN/AR), phone, address, currency, tax %, service charge %, delivery fee, opening hours.

**Week 5 - REST API**
- Token authentication (`/api/login`, `/api/logout`, `/api/user`, profile and password updates) with Sanctum, 24 hour token expiry.
- Full resource coverage for sections, categories, subcategories, menu items, tables, offers, reservations, orders, kitchen queue, bills, reports and QR lookup.
- Uniform response envelope: `{"success": true, "data": ..., "message": ...}` and `{"success": false, "message": ..., "errors": ...}`.
- Role middleware on the API too: staff endpoints need a token, admin-only endpoints need the admin role.

## Demo accounts

The database is seeded with demo staff, so the app is usable immediately after setup. **Password for all of them: `password`**

| Role | Email | Name |
| --- | --- | --- |
| Admin | `admin@restaurant.test` | Mohamed Amr |
| Waiter | `waiter@restaurant.test` | Youssef Adel |
| Waiter | `waiter2@restaurant.test` | Hassan Ali |
| Cashier | `cashier@restaurant.test` | Mona Kamal |
| Kitchen staff | `kitchen@restaurant.test` | Karim Fathy |

Seeded demo data: 3 sections, 9 categories, 18 subcategories, 36 menu items with Arabic names, 12 tables (public, private and one in maintenance), 4 offers, 13 days of sales history, 40 paid bills, live orders in each kitchen state, 3 reservations and an open waiter call.

## Setup

Requirements: PHP 8.2+ with `pdo_sqlite` and `pdo_mysql`, Composer 2. No Node or npm is needed.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### SQLite (default, zero configuration)

```bash
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000 and sign in with one of the demo accounts above.

### MySQL

Uncomment and adjust the `DB_*` block in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_management
DB_USERNAME=root
DB_PASSWORD=
```

Then:

```bash
php artisan migrate --seed
php artisan storage:link   # menu item images
php artisan serve
```

Useful commands:

```bash
php artisan migrate:fresh --seed   # rebuild the demo database
php artisan test                   # run the test suite
```

## Roles and where they land

| Role | Area | What they can do |
| --- | --- | --- |
| Admin | `/admin` | Everything: staff, menu hierarchy, tables and QR codes, offers, orders, bills, reservations, reports, settings |
| Waiter | `/waiter` | Tables, order taking, kitchen tickets, reservations, marking orders served |
| Cashier | `/cashier` | Bills, payments, receipts, voids, daily revenue |
| Kitchen staff | `/kitchen` | Order board, start/ready, today's history |

The public menu at `/menu` and the table pages at `/table/{tableNumber}/{token}` need no login.

## Testing

The suite runs on SQLite in memory and covers the main flows:

```bash
php artisan test
```

- Order lifecycle end to end: waiter creates an order, adds items, places it, the kitchen starts and finishes it, the cashier generates the bill, takes cash payment, and the order closes with the table released.
- Role isolation: each role reaches its own area and is refused the others; guests are sent to login; there is no public registration; inactive staff cannot sign in.
- Public menu and table QR token validation.
- API: token login, guarded endpoints, admin-only staff registration, rejected credentials.

## API

Base URL `/api`. Authenticate with `POST /api/login` and send `Authorization: Bearer <token>`. The token expires after 24 hours (Sanctum `expiration` is set to 1440 minutes in `config/sanctum.php`).

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@restaurant.test","password":"password","device_name":"curl"}'
```


**admin/categories**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/admin/categories` |
| `DELETE` | `/api/admin/categories/{category}` |
| `PUT` | `/api/admin/categories/{category}` |

**admin/menu**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/admin/menu` |
| `DELETE` | `/api/admin/menu/{menuItem}` |
| `PUT` | `/api/admin/menu/{menuItem}` |
| `PUT` | `/api/admin/menu/{menuItem}/availability` |

**admin/offers**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/admin/offers` |
| `DELETE` | `/api/admin/offers/{offer}` |
| `PUT` | `/api/admin/offers/{offer}` |

**admin/sections**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/admin/sections` |
| `DELETE` | `/api/admin/sections/{section}` |
| `PUT` | `/api/admin/sections/{section}` |

**admin/subcategories**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/admin/subcategories` |
| `DELETE` | `/api/admin/subcategories/{subcategory}` |
| `PUT` | `/api/admin/subcategories/{subcategory}` |

**admin/tables**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/admin/tables` |
| `DELETE` | `/api/admin/tables/{table}` |
| `PUT` | `/api/admin/tables/{table}` |

**admin/users**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/admin/users` |
| `POST` | `/api/admin/users` |
| `DELETE` | `/api/admin/users/{user}` |
| `GET` | `/api/admin/users/{user}` |
| `PUT` | `/api/admin/users/{user}` |

**bills**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/bills` |
| `POST` | `/api/bills` |
| `GET` | `/api/bills/order/{order}` |
| `GET` | `/api/bills/{bill}` |
| `PUT` | `/api/bills/{bill}` |
| `POST` | `/api/bills/{bill}/payment` |
| `POST` | `/api/bills/{bill}/print` |
| `POST` | `/api/bills/{bill}/void` |

**categories**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/categories` |
| `GET` | `/api/categories/section/{section}` |
| `GET` | `/api/categories/{category}` |

**kitchen**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/kitchen/orders/history` |
| `GET` | `/api/kitchen/orders/pending` |
| `GET` | `/api/kitchen/orders/preparing` |
| `PUT` | `/api/kitchen/orders/{order}/ready` |
| `PUT` | `/api/kitchen/orders/{order}/start` |

**login**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/login` |

**logout**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/logout` |

**menu**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/menu` |
| `GET` | `/api/menu/search` |
| `GET` | `/api/menu/subcategory/{subcategory}` |
| `GET` | `/api/menu/{menuItem}` |

**offers**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/offers` |
| `GET` | `/api/offers/active` |
| `GET` | `/api/offers/item/{menuItem}` |
| `GET` | `/api/offers/{offer}` |

**orders**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/orders` |
| `POST` | `/api/orders` |
| `GET` | `/api/orders/table/{table}` |
| `DELETE` | `/api/orders/{order}` |
| `GET` | `/api/orders/{order}` |
| `PUT` | `/api/orders/{order}` |
| `POST` | `/api/orders/{order}/items` |
| `DELETE` | `/api/orders/{order}/items/{item}` |
| `PUT` | `/api/orders/{order}/items/{item}` |

**qr**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/qr/menu` |
| `GET` | `/api/qr/table/{table_number}/{token}` |

**register**

| Method | Endpoint |
| --- | --- |
| `POST` | `/api/register` |

**reports**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/reports/export` |
| `GET` | `/api/reports/offers-performance` |
| `GET` | `/api/reports/popular-items` |
| `GET` | `/api/reports/sales/custom` |
| `GET` | `/api/reports/sales/daily` |
| `GET` | `/api/reports/sales/monthly` |
| `GET` | `/api/reports/table-utilization` |

**reservations**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/reservations` |
| `POST` | `/api/reservations` |
| `GET` | `/api/reservations/date/{date}` |
| `DELETE` | `/api/reservations/{reservation}` |
| `GET` | `/api/reservations/{reservation}` |
| `PUT` | `/api/reservations/{reservation}` |
| `PUT` | `/api/reservations/{reservation}/arrive` |
| `PUT` | `/api/reservations/{reservation}/cancel` |
| `PUT` | `/api/reservations/{reservation}/no-show` |

**sections**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/sections` |
| `GET` | `/api/sections/{section}` |

**subcategories**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/subcategories` |
| `GET` | `/api/subcategories/category/{category}` |
| `GET` | `/api/subcategories/{subcategory}` |

**tables**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/tables` |
| `GET` | `/api/tables/available` |
| `POST` | `/api/tables/check-availability` |
| `GET` | `/api/tables/type/{type}` |
| `GET` | `/api/tables/{table}` |
| `GET` | `/api/tables/{table}/qrcode` |

**user**

| Method | Endpoint |
| --- | --- |
| `GET` | `/api/user` |
| `PUT` | `/api/user/password` |
| `PUT` | `/api/user/profile` |

Run `php artisan route:list --path=api` for the live list.

## Project layout

```
app/
  Http/Controllers/Admin        admin area controllers
  Http/Controllers/Waiter       waiter area
  Http/Controllers/Cashier      cashier area
  Http/Controllers/Kitchen      kitchen display
  Http/Controllers/Api          REST API
  Http/Controllers/Public       public menu and table pages
  Http/Middleware               EnsureUserHasRole, SetLocale
  Models                        User, Section, Category, Subcategory, MenuItem,
                                RestaurantTable, Offer, Reservation, Order,
                                OrderItem, Bill, Setting, WaiterCall
  Services                      NumberGenerator, OfferService, OrderService,
                                BillService, QrCodeService, ReservationService,
                                ReportService
database/migrations             16 migrations
database/seeders                settings, staff, menu, tables, offers, demo sales
lang/en, lang/ar                UI strings (664 keys each, both languages in sync)
resources/views                 Blade views per area
public/vendor                   Tabler and Chart.js, vendored
tests/Feature                   order flow, roles, public pages, API
```

## Notes and limitations

- **No live deployment.** This repository has not been deployed anywhere; run it locally with the steps above.
- **`/api/register` is admin only.** The plan lists registration among the auth endpoints, but the same plan says public registration is switched off and only admins create staff accounts, so the endpoint requires an admin token. Everything else follows the plan as written.
- **Kitchen ticket printing** opens the browser print dialog on an 80mm layout. It needs a printer selected in the browser; nothing is silently printed.
- **Menu images** are stored on the `public` disk, so `php artisan storage:link` is required for uploads to show.
- **PDF exports** use dompdf, which handles Latin and Arabic text through DejaVu Sans but does not shape Arabic script as elegantly as a browser print.
- Money is stored and calculated in a single currency set in settings; there is no multi-currency support.
- The seeded demo data is for demonstration only: names, phone numbers and sales are generated, not real customers.
