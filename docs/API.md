# أزهار فلوريستا — Dashboard app API (v1)

Baianati. API for the shop team's dashboard app (Flutter, Android first). It covers what the web live orders
screen (`/ops`) does, plus saving the phone's push token.

- Base URL: `https://<shop domain>/api/v1`. Locally: `http://127.0.0.1:8000/api/v1`.
- Format: JSON. Send `Accept: application/json` on every request.
- Language: labels (`*_label`, item names, messages) are Arabic. Send `Accept-Language: en` for English.
- Permissions: every route needs one permission (see Accounts and permissions). The owner (admin) has them all.
- Auth: Laravel Sanctum bearer tokens, one token per device: `Authorization: Bearer <token>`.
  Only team accounts (role `owner` or `staff`) can sign in. Tokens do not expire; they end on logout, or when the
  account is disabled, deleted or gets a new password.
- Rate limits: sign-in allows 10 requests a minute per IP, and 5 wrong passwords a minute per email + IP
  (then `429`). Signed-in calls allow 300 a minute per account.
- Times are ISO 8601 in Asia/Amman (`2026-12-23T18:42:05+03:00`). Money is a number in JOD with up to 2 decimals.

## Errors

| Status | When | Body |
|---|---|---|
| 401 | No token, or the token was revoked | `{"message": "Unauthenticated."}` |
| 403 | The account may not do this. The session goes on: do not sign out | `{"message": "..."}` |
| 404 | Unknown order or waiter call | `{"message": "..."}` |
| 409 | The order changed on another device (already accepted, already moved, or closed) | `{"message": "...", "order": {Order}}` |
| 422 | Validation | `{"message": "...", "errors": {"field": ["..."]}}` |
| 429 | Too many requests | `{"message": "..."}` |

On `409`, show the message and replace the card with the `order` returned. This is the same rule as the web
screen: two phones can never move one order twice.

## Order statuses

`pending` → `confirmed` → `processing` → `ready` → (`on_the_way`, delivery only) → `completed`.
`cancelled` can be set from any open status, with a reason. The app never chooses freely: each order carries
`next_status` (or `null`) and `can_cancel`. Show one main button with `next_label`.

---

## Auth

### POST /auth/login

```json
{ "email": "team@example.com", "password": "…", "device_name": "Shop tablet" }
```

`201`:

```json
{
  "token": "12|Qm9…",
  "user": { "id": 3, "name": "Rami", "email": "team@example.com", "role": "staff", "role_label": "موظف", "locale": "ar" }
}
```

A wrong password or a non-team account answers `422` with `errors.email`.

### POST /auth/logout

Revokes this device's token only. `204`. Call `DELETE /devices` first, so the phone stops getting pushes.

### GET /me

`200`: `{ "data": {User} }`. Use it at app start to check the saved token.

`{User}` also has `permissions`: the list of what this account may do now (every one for the owner). `GET /live`
carries the same `{User}` in `user`, so a change by the admin reaches the app within one poll.

---

## Live screen

### GET /live

Everything the live screen shows, in one call. Ask again every `poll_seconds` (2) while the screen is open.
A push for a new order triggers an early refresh.

```json
{
  "receiving": true,
  "shop_status": { "status": "busy", "receiving": true, "extra_minutes": 20, "ends_at": "2026-12-26T19:30:00+03:00", "ends_in_seconds": 1500, "changed_at": "2026-12-26T19:00:00+03:00", "changed_by": "Layla", "server_time": "2026-12-26T19:05:00+03:00" },
  "counts": { "pending": 1, "working": 2, "waiter_calls": 1 },
  "pending": [ {Order} ],
  "working": [ {Order} ],
  "bookings_waiting": 1,
  "messages_new": 2,
  "unseen": { "bookings": 1, "reviews": 2, "messages": 0 },
  "waiter_calls": [ {WaiterCall} ],
  "poll_seconds": 2,
  "server_time": "2026-12-23T18:42:05+03:00"
}
```

`bookings_waiting` is the number of booking requests nobody answered yet (0 without `orders.view`). It is not part of
the orders or their alarm. `messages_new` counts the contact page messages nobody read yet (0 without `messages.manage`).
`unseen` counts what arrived in each section since this account last opened it and nobody answered yet (0 without the
section's permission). `POST /seen` with `{ "section": "bookings" | "reviews" | "messages" }` sets its number to zero → `204`.

`shop_status` is the shop status (see "Shop status" below). `receiving` stays for apps installed before it.

`pending` lists orders waiting to be accepted, oldest first: play the loud sound while it is not empty.
`working` lists the other open orders (confirmed → on the way), oldest first.

### Order

```json
{
  "id": 41,
  "number": 1007,
  "reference": "k3j9x0aq2m",
  "created_at": "2026-12-23T18:40:11+03:00",
  "age_minutes": 2,
  "status": "pending",
  "status_label": "قيد الانتظار",
  "next_status": "confirmed",
  "next_label": "قبول",
  "can_cancel": true,
  "channel": "table",
  "channel_label": "طلب على الطاولة",
  "place": "طاولة 7",
  "sales_unit": { "id": 5, "name": "table-7", "label": "طاولة 7", "table_code": "table-7" },
  "customer": { "name": "Lina", "phone": "0790000000" },
  "payment": {
    "method": "cliq", "method_label": "CliQ",
    "status": "awaiting_review", "status_label": "بانتظار مراجعة إيصال CliQ",
    "reference": null, "note": null,
    "receipt_url": "https://…/api/v1/orders/k3j9x0aq2m/receipt"
  },
  "lines": [
    {
      "qty": 2, "name": "باقة جوري أحمر", "name_ar": "باقة جوري أحمر", "name_en": "Red roses bouquet",
      "options": [ { "group": "التغليف", "name": "ورق مخملي", "price": 0 } ],
      "options_text": "ورق مخملي",
      "note": "Happy birthday card",
      "unit_price": 25, "total": 50
    }
  ],
  "notes": "Deliver before noon",
  "prep_minutes": 0,
  "points": { "used": 0, "earned": 0, "label": null, "left": null },
  "delivery": {
    "express": true,
    "type_label": "توصيل سريع",
    "minutes_from": 30,
    "minutes_to": 45,
    "due_from": "2026-12-28T15:40:00+03:00",
    "due_to": "2026-12-28T15:55:00+03:00",
    "label": "بين 3:40 م و 3:55 م",
    "late": false
  },
  "totals": { "subtotal": 50, "delivery_fee": 0, "discount": 0, "total": 50 }
}
```

Fields that depend on the order:

- `channel`: `delivery`, `pickup`, `table` or `street`. `place` is `null` for pickup. `sales_unit` is `null`
  unless the order came from a table or street QR.
- `address` appears for delivery only: `building`, `street`, `apartment`, `floor`, `directions`, `distance_km`.
- `car` appears for street orders only: `type`, `color`.
- `points`: loyalty points `used` on the order (their discount is in `totals.discount`) and `earned` from it once completed; 0 when none.
  `label` is the invoice line, ready to show; `left` is the customer's balance after the order. Both are `null` when no points were used.
  A gift for points is a line of the order with a price of 0.
- `delivery`: the time told to the customer. `null` for other channels and for orders from before 28 December 2026. `due_from` and
  `due_to` are `null` until the shop accepts the order; `label` (ready to show) is `null` once the order is finished.
  `express` and `type_label` (ready to show) are the kind the customer picked, fast or normal. Normal delivery is told as a day:
  `due_from` and `due_to` are set when the order is placed, accepting keeps them, and `label` is the day without a time.
- `history` appears in `GET /orders/{reference}` and in the answers to the order buttons only. It lists
  `status`, `status_label`, `at`, `by` (team member name or `null`) and `reason` (cancel reason).
- `payment.status`: `unpaid`, `awaiting_review` (CliQ receipt uploaded), `paid` or `rejected`. CliQ receipts are
  confirmed or rejected in the web admin (Orders → CliQ tab); the app only shows them.

### WaiterCall

```json
{
  "id": 9,
  "sales_unit": { "id": 5, "name": "table-7", "label": "طاولة 7" },
  "note": "Bill please",
  "created_at": "2026-12-23T18:41:00+03:00",
  "age_minutes": 1
}
```

---

## Orders

`{order}` is the order's `reference`, not its number or id.

### GET /orders/today

Every order since midnight (shop time), newest first, all statuses, for the "Today" tab.

```json
{
  "date": "2026-12-20",
  "summary": { "orders": 14, "cancelled": 1, "open": 3, "sales": 96.25 },
  "data": [ {Order} ],
  "completed": [ {Order} ]
}
```

`completed`: the orders completed today, also those placed on an earlier day.

`orders` and `sales` leave out cancelled orders. Without `sales.view`, `sales` is `0` and `sales_hidden` (next to
`summary`) is `true`: do not show the number.

### GET /orders/{order}

`200`: `{ "data": {Order with history} }`.

### POST /orders/{order}/accept

Body optional, for a normal delivery: `{ "arrival_date": "2027-01-14" }`, the day the team chose, today or later (from app 1.4.8).
Body optional: `{ "arrival_minutes": 45 }` (5–1440), the arrival time the team chose for a fast delivery, counted from now;
without it the site's own estimate is used. Moves `pending` → `confirmed` and records who did it. `200`
`{ "data": {Order} }`, or `409`.

### PUT /orders/{order}/arrival

`{ "date": "2027-01-14" }` sets or changes the day of an accepted normal delivery. Every home delivery has `delivery`; its
`label` is null until there is an arrival to tell.

`{ "minutes": 60 }` (5–1440, from now). Changes the arrival time of an accepted fast delivery; needs `orders.status` and is
written to the change log. `200` `{ "data": {Order} }`; `409` before the order is accepted, after it ends, or when it is
not a fast delivery. The order's `delivery.set_by_shop` is `true` once the team has chosen the time.

### POST /orders/{order}/status

```json
{ "status": "processing" }
```

Allowed only when `status` equals the order's `next_status`. Otherwise the answer is `409` (for example a skipped
step, or `on_the_way` for a pickup order). `pending` and `cancelled` are refused with `422`; use accept and
cancel. `200` `{ "data": {Order} }`.

### POST /orders/{order}/cancel

```json
{ "reason": "Out of buns" }
```

`reason` is required, 3–300 characters, and the customer sees it on the order page. `200` `{ "data": {Order} }`,
or `409` when the order is already closed.

### GET /orders/{order}/receipt

The CliQ receipt file (JPEG, PNG, WebP or PDF), with the bearer token. `404` when there is none.

---

## Shop status

The shop has one status: `open`, `busy` or `paused`. It replaces the old "receiving orders" switch, which
moved over as follows: on became `open`, off became `paused`.

- `open`: takes orders as usual.
- `busy`: takes orders, and every order adds `extra_minutes` to its preparation time (the item sheet, the checkout
  time and the saved order's `prep_minutes` all include it). The busy period can end by itself: `ends_at` is saved, and
  after that time the status reads as `open` (no cron job). Without an end it lasts until someone sets another status.
- `paused`: takes no orders on the site (the old switch off): customers see the closed bar and checkout refuses the order.

Owner and staff can both change it. Every change is kept with who made it, when and from where (`source`: `api`,
`ops`, `admin` or `migration`).

### GET /settings/shop-status

`200`:

```json
{
  "status": "busy",
  "receiving": true,
  "extra_minutes": 20,
  "ends_at": "2026-12-26T19:30:00+03:00",
  "ends_in_seconds": 1500,
  "changed_at": "2026-12-26T19:00:00+03:00",
  "changed_by": "Layla",
  "server_time": "2026-12-26T19:05:00+03:00"
}
```

- `receiving`: `false` only when paused.
- `extra_minutes`: `null` unless busy. Allowed values: `10`, `20`, `30`, `45`.
- `ends_at` and `ends_in_seconds`: `null` when busy until someone turns it off, or not busy. Count the time left from
  `ends_in_seconds` when the response arrives, so the phone's clock does not matter.
- `changed_at` and `changed_by`: the last change.

### PUT /settings/shop-status

```json
{ "status": "busy", "extra_minutes": 20, "duration_minutes": 60 }
```

- `status`: required. `open`, `busy` or `paused`.
- For `busy`: `extra_minutes` is required (10, 20, 30 or 45). `duration_minutes` must be present: `30`, `60`, `120`,
  or `null` for until it is turned off.
- For `open` and `paused` the extra fields are ignored.

`422` for a wrong value. `200`: the same body as GET.

### Receiving orders switch (kept for installed apps)

### GET /settings/receiving

`200`: `{ "receiving": true, "status": "open", … }`, with the same fields as `GET /settings/shop-status`.

### PUT /settings/receiving

```json
{ "receiving": false }
```

`false` sets the status to `paused`; `true` sets it to `open`. `200`: the same body as GET, so `receiving` is `false`.
Apps that send this request keep working, but a busy status is cleared by `true`.

---

## Waiter calls

### GET /waiter-calls

`200`: `{ "data": [ {WaiterCall} ] }`, open calls only, newest first. Also included in `/live`.

### POST /waiter-calls/{id}/handle

Marks the call done and records who did it. `204`. Calling it again is harmless.

---

## Push token (Firebase Cloud Messaging)

### POST /devices

Call after sign-in, and whenever Firebase gives the app a new token.

```json
{ "token": "<FCM registration token>", "platform": "android", "device_name": "Shop tablet", "app_version": "1.0.0" }
```

`platform` is `android` or `ios`. One row is kept per token: if another account signs in on the same phone, the
token moves to that account. `201` when new, `200` when updated: `{ "id": 4, "platform": "android" }`.
Pushes are described below.

### DELETE /devices

```json
{ "token": "<FCM registration token>" }
```

Removes the token from this account. `204`.

---

## Web admin from the app (owner only)

### GET /guide

The user guide as a PDF file (`florista-user-guide.pdf`), for any signed-in account. The web admin has it at `/admin/guide`.

### POST /admin/login-link

No body. Owner only: a staff token gets `403`. Rate limit: 30 a minute per account (then `429`).

`201`:

```json
{
  "url": "https://<shop domain>/app-login/<single-use secret>",
  "expires_at": "2026-12-26T12:01:00+03:00",
  "expires_in": 60
}
```

- The link opens the web admin (`/admin`) already signed in as the same owner, then redirects there.
- Add `?to=` with `settings/delivery`, `settings/loyalty`, `settings/payments`, `settings/bookings`, `settings/storefront`, `settings/home`, `settings/texts` or `guide` to open that page. Any other value opens `/admin`.
- A link works **once** and for **60 seconds**. A new request replaces the owner's unused link.
- The database keeps only a SHA-256 hash of the secret. The secret is never logged and is not the API token.
- The app opens `url` in its full-screen WebView; links to other hosts open in the phone's browser.
- A used, expired or revoked link (or an owner who is no longer owner) goes to the admin sign-in page: the app
  shows the expired-session screen with a retry button, which asks for a new link.

---

## Menu categories (`categories.manage`)

All routes sit under `/api/v1` with Sanctum (`Authorization: Bearer <token>`). Without `categories.manage` every route answers `403`, and `DELETE` is the owner's only; no token gets `401`. The rules and the policy are shared with the web admin's category form (`App\Shop\CategoryForm`, `CategoryPolicy`), so both refuse the same things.

| Method | Path | What it does |
|---|---|---|
| GET | `/categories` | All categories in menu order (`sort`, then `id`) |
| POST | `/categories` | Create. `201` |
| PUT | `/categories/{id}` | Update names, slug, order, home order, visibility |
| PUT | `/categories/{id}/visibility` | Body `{"visible": true|false}` only |
| POST | `/categories/{id}/images` | Multipart `image` (menu picture) and/or `image_tab` (tab icon) |
| DELETE | `/categories/{id}` | Delete. `409` if the category has products |

Fields in each category: `id`, `slug`, `name_ar`, `name_en`, `visible`, `sort`, `home_sort`, `products_count`, `image_url`, `image_tab_url`, `can_delete`.

**Create/update body** (`name_ar`, `name_en`, `slug` required):
- `name_ar`, `name_en`: up to 255 characters, **unique** across categories. A duplicate gives `422` with the Arabic message «اسم التصنيف بالعربي مستخدم من قبل. اختر اسماً آخر.» (or the English-name message).
- `slug`: up to 255 characters, letters, digits, `-` and `_` only, unique. The app fills it from the English name; the owner may change it.
- `visible`: boolean, default `true`.
- `sort`, `home_sort`: optional whole numbers 0 to 65535. On create, an empty `sort` puts the category **last** (highest + 1). An update keeps `sort` when it is not sent.

**Delete:** a category with products is refused with `409` and the message «لا يمكن حذف تصنيف فيه منتجات. انقل منتجاته أو أخفِه.». Use visibility to hide it instead.

**Images:** at least one of `image` or `image_tab` is required. Types: jpg, jpeg, png, webp. Limits: `image` 4 MB, `image_tab` 2 MB. The app resizes on the phone first (640 px and 160 px). Files are stored on the `site_images` disk under `images/uploads/categories/`.

**Menu:** a visible category with at least one visible product appears on `/menu` and in the storefront at once; the storefront reads the database on each request, so there is no cache to clear.

---

## Advance bookings

Requests for car decoration and opening stands (`shop.booking_categories`). They use the orders' permissions.

| Call | Permission | What it does |
|---|---|---|
| `GET /bookings?show=open\|waiting\|all` | `orders.view` | Pages of 30. `open` (default): pending, suggested and confirmed, by day; `all`: newest first |
| `GET /bookings/{reference}` | `orders.view` | One booking |
| `GET /bookings/times?date=2027-01-10&booking={reference}` | `orders.view` | The day's times with `state`: `free`, `full`, `blocked`, `soon`. `booking` is the one being moved. The team needs no notice |
| `POST /bookings/{reference}/status` `{status}` | `orders.status`; `rejected` and `cancelled` need `orders.cancel` | Moves to a status listed in `next` |
| `PUT /bookings/{reference}/time` `{date, time, suggest}` | `orders.status` | Another free time. `suggest: true` holds it with the status `suggested` until the customer answers |
| `GET /bookings/blocks` | `orders.view` | Closed days and times from today |
| `POST /bookings/blocks` `{date, time?, reason?}` | `orders.status` | Closes a day, or one time of it, for new bookings |
| `DELETE /bookings/blocks/{id}` | `orders.status` | Opens it again |

A booking has `reference`, `product`, `date`, `time`, `day_label`, `time_label`, `requested_label` (the first time asked for,
when the shop moved it), `customer_name`, `customer_phone`, `notes`, `status`, `status_label`, `next` (the buttons this account
may press), `can_move`, `whatsapp_url` (with a ready message while `suggested`) and `history`.

A refusal is `422` with `message` and `reason` (`taken`, `blocked`, `blocked_day`, `closed`, `past`, `far`, `soon`, `busy`, `same`), or
`409` with `reason: stale` when another device changed the booking first. Hours and limits are set in the web admin only.

## Accounts and permissions

| Permission | Allows |
|---|---|
| `orders.view` | `/live` orders and calls, `/orders/*`, `/waiter-calls`, pushes |
| `orders.status` | accept, status, waiter call done, shop status and receiving |
| `orders.cancel` | cancel an order |
| `products.view` | list and open products |
| `products.add` | add a product. The owner's only: staff accounts never have it, and it is no longer one of the switches; a value sent by an older build is ignored |
| `products.edit` | names, descriptions, category, pictures of any product |
| `products.price` | `price`, `old_price` |
| `products.stock` | `stock_qty`, `available`, `option_stock` |
| `products.hide` | hide and show a published product |
| `categories.manage` | list, add, edit, show and hide categories; deleting stays with the owner |
| `reviews.manage` | reviews |
| `messages.manage` | customer messages: read, reply (only the owner deletes) |
| `sales.view` | `/sales`, and the day's sales in `/orders/today` |

A permission brings the one it needs (`orders.view` or `products.view`). Accounts and the change log are
the owner's only. The same permissions apply to `/ops` and the web admin. An order's `next_status` is `null` and
`can_cancel` is `false` for an account that may not use them, so older builds hide the buttons.

### POST /admin/unlock, DELETE /admin/unlock

For older builds only, which asked for the admin's password again: `{ "email": "…", "password": "…" }` → `201 { "unlock", "minutes" }`.
No route needs the secret any more; the routes below need the owner's token.

| Method | Path | What it does |
|---|---|---|
| GET | `/admin/accounts` | `data` (accounts) and `permissions` (`key`, `label`, `needs`) |
| POST | `/admin/accounts` | `name`, `email`, `role` (`owner`/`staff`), `password` (12+), `permissions` (default none) |
| PUT | `/admin/accounts/{id}` | the same without `password` |
| PUT | `/admin/accounts/{id}/password` | `password`; signs the account out everywhere |
| POST | `/admin/accounts/{id}/disable`, `/enable` | disabling signs out at once and stops pushes |
| GET | `/admin/messages?status=&page=` | with `messages.manage`: contact page messages, newest first; `status`: `new`, `replied` or none. Each has `id`, `name`, `phone`, `whatsapp` (for wa.me, null without a phone), `email`, `message`, `locale`, `new`, `reply`, `replied_by`, `replied_at`, `created_at` |
| POST | `/admin/messages/{id}/read` | marks it as read |
| PUT | `/admin/messages/{id}/reply` | `reply` (up to 1000). Keeps the reply and marks the message as read. It sends nothing: the app opens WhatsApp or email with the text |
| DELETE | `/admin/messages/{id}` | owner only: deletes it for good |
| GET | `/admin/changes?page=` | who changed what and when; a password is only ever "changed" |

The last active owner cannot be disabled, downgraded or deleted, and nobody disables or downgrades themselves (`422`).

## Products

| Method | Path | What it does |
|---|---|---|
| GET | `/products?search=&state=&category_id=&page=` | 30 a page; `state` is `draft`, `published` or `hidden` |
| GET | `/products/categories` | the categories for the form |
| GET | `/products/{id}` | one product with `images`, `options`, `missing` and `can` |
| POST | `/products` | adds a **draft**. `client_key` (UUID) is required |
| PUT | `/products/{id}` | only the fields sent change; a field without its permission → `403`, nothing saved |
| POST | `/products/{id}/publish` | needs content, price and stock permissions; `422` lists what is missing |
| PUT | `/products/{id}/visibility` | `{ "shown": false }` |
| DELETE | `/products/{id}` | owner only; `409` when it is in any order |
| POST | `/products/{id}/images` | multipart: `image`, `client_key`, optional `colour_id` |
| PUT | `/products/{id}/images` | `images: [{id, colour_id}]`, every picture in order; the first is the main one |
| DELETE | `/products/{id}/images/{imageId}` | the next picture becomes the main one |

- `price` is what the customer pays, `old_price` the struck-through one (optional, must be higher).
- Publishing needs both names, both descriptions and a price. Products published before this rule stay published.
- Repeating an add with the same `client_key` answers `200` with the first one: nothing is added twice.
- Pictures: JPG, PNG or WebP up to 12 MB and 40 megapixels, 12 a product. The content is checked, not the name; the
  site saves its own WebP sizes (640 and 1400 px), without the photo's hidden data.
- `option_stock: [{id, stock_qty}]` works only for colours and sizes the product already has. Orders do not reduce stock.

## Reviews and sales

| Method | Path | What it does |
|---|---|---|
| GET | `/reviews?status=&page=` | `status` is `pending`, `approved` or `hidden`; `product` is `null` for a review of the shop |
| POST | `/reviews/{id}/approve`, `/hide` | shows it on the site, or not |
| PUT | `/reviews/{id}/reply` | `{ "reply": "…" }`; empty removes it. The site does not show replies yet |
| GET | `/sales?days=1` | `1`, `7` or `30`: summary, daily, channels, best sellers. No margins or customers |

No route adds a review or changes its words or stars.

## Pushes

The site sends a Firebase Cloud Messaging push to every device saved with `POST /devices` whose account is active
and has `orders.view`, after the customer's response:

| `data.type` | When | Other `data` keys | Notification |
|---|---|---|---|
| `new_order` | An order is placed (any channel) | `order` (reference), `number` | "طلب جديد #1009", then the place · customer · total |
| `new_booking` | A customer sends a booking request | `booking` (reference) | "حجز موعد جديد", then the product · time · name |
| `new_review` | A customer rates an order or sends a review; only to accounts with `reviews.manage` | `review` (id) | "تقييم جديد ★★★★★", then the name and text |
| `new_message` | A customer sends the contact form; only to accounts with `messages.manage` | `message` (id) | "رسالة جديدة من زبون", then the name and text |
| `waiter_call` | A table asks for the waiter | `call` (id) | "استدعاء الجرسون", then the table and note |

Texts follow the account's language. On Android an order or a waiter call is high priority on the channel `florista_orders`
with the sound `florista_alarm` (`res/raw/florista_alarm`), so it rings with the app closed and the phone locked.
The others use the channel `florista_updates` with the phone's usual message sound.
The app creates both channels on first start. A token that Firebase reports as unregistered is deleted.
The server reads the service-account file from `FIREBASE_CREDENTIALS` in `.env` (an absolute path, kept outside
the project folder); when it is empty, no pushes are sent and everything else works.

## Typical app flow

1. Sign in: `POST /auth/login`, store the token securely, then `POST /devices`.
2. Live screen: `GET /live` every `poll_seconds`. Sound while `counts.pending > 0`.
3. Buttons: accept, `status` with `next_status`, or cancel with a reason. On `409`, show the message and use the
   returned order.
4. Waiter call: `POST /waiter-calls/{id}/handle`.
5. Shop status: `PUT /settings/shop-status` (open, busy with its extra minutes and duration, or paused). Read the new
   status from `shop_status` in `GET /live`.
6. Sign out: `DELETE /devices`, then `POST /auth/logout`.
