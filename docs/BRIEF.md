# أزهار فلوريستا (Florista Flowers): Brief (Step 3, discovery)

Prepared by Baianati, 21 Dec 2026.

Sources read:
- `source/admin-audit.md`: **still the empty template** (every value is a `<placeholder>`). Nothing was read from the shop admin. Wherever this brief needs an admin value, it uses what the live storefront itself reveals (the checkout page carries the shop's checkout settings as JSON), then `baianati-reference/platform-features.md`. Each such point is marked *(storefront)* or *(platform default)*.
- `source/products.xlsx`: **not provided** (not in `source/` or anywhere nearby). The live `/menu` catalogue JSON is the only product source; no export check was possible.
- Live storefront `https://florista.baianati.com`, Arabic and English, read with curl (server-rendered; English through the site's own locale-toggle link and a cookie jar): `/home`, `/menu`, `/about`, `/contact`, `/checkout`, `/terms`, `/privacy`, plus product pages `/product/rose-368` and `/product/details/2855`. GET requests only: nothing was added to a cart, no code requested, no form sent. Saved in `source/platform-pages/` (`<page>.<ar|en>.html`, plus `.txt` text of the content pages).
- Instagram `@flo_rista1`, opened in a visible browser window: bio, 10 highlights and the 12 latest posts (captions are public; no sign-in was needed). Nothing was liked, followed, commented or messaged.

The menu data is in `data/menu.json`; downloaded media are listed in `assets/MANIFEST.json`.

---

## 1. Brand

### Name
- Logo lockup: **"Flò.Rista"** (a dot over the o and a full stop between the parts), with "flower shop & home garden" under it.
- Storefront and Instagram: **أزهار فلوريستا / Florista Flowers**; tagline under the footer logo: **«للمناسبات والزهور» / "Events & Flowers"**.
- Body copy (terms, privacy): «فلوريستا» / "Florista".
- The shop front in almost every product photo carries the sign "Flò.Rista" with «أزهار» above it.

### Logo
`assets/brand/logo.jpg`: 1600 × 1554 JPEG, **no transparency**. It is a round sticker: a white disc with sage watercolour washes and pink watercolour flowers (lilies and cosmos) at the sides; at the top a pink line emblem (a figure/flower inside a circle); the wordmark "Flò.Rista" in a pink high-contrast serif; "flower shop & home garden" in dark grey serif; a thin sage rule; then the two phone numbers 0777388085 / 0797359626 in a sage condensed sans. The outer square is grey (#BAC0BE), not transparent.

It is a print sticker, not a web logo: the phone numbers are part of the artwork, and at favicon or header size only the emblem and the wordmark would read. Later steps need a clean wordmark and emblem (redrawn or cut out, without the numbers and the grey corners).

### Colours (measured from the logo pixels)
| Role | Value | Where it comes from |
|---|---|---|
| Brand pink | **#E8507A** (range #D84874 emblem – #EC577D wordmark) | Wordmark and emblem |
| Petal pink | **#F0B8BC** | Watercolour flowers |
| Sage green | **#839E7B** | Phone numbers, leaves |
| Sage mist | **#BBCBC1** | Watercolour wash |
| Ink grey | **#525150** | "flower shop & home garden" |
| White | #FFFFFF | Disc |
| Admin primary | #8f2481 (plum) | Storefront setting `--color-primary`; not in the logo |
| Admin secondary | #f59ed5 (light pink) | Storefront setting `--color-secondary` |

The admin colours are not the platform default #F47B3F: the shop picked a plum and a light pink, but neither matches the logo. The photography backs up the logo: almost every product is shot on a pale marble counter in front of the cream shop front with the pink "Flò.Rista" sign, pink and white wrapping, scattered yellow petals, daylight. Instagram has the same soft look: pink/white wraps, natural light, the shop interior.

### Fonts
- Storefront: **Cairo** and **Tajawal** (Google Fonts, free), plus the platform's **Loew Next Arabic** Bold (commercial, served from `/fonts/`; not downloaded).
- Logo: a high-contrast serif (wordmark and tagline) and a condensed sans (numbers); artwork only, no font files.

### Tone
Warm, personal, emoji-rich Jordanian Arabic on Instagram; plain Modern Standard Arabic on the site.
- Instagram bio: «تنسيق زهور صناعي - طبيعي · تزين حفلات صالات مزارع بلاكين · مسكة عروس · تزين سيارات» (artificial and fresh flower arranging; decorating parties, halls, farms, balconies; bridal bouquets; car decoration).
- Post lines: «بصمتنا بكل باقة» ("our touch in every bouquet"), «اقرب مكان للورد والقلب» ("the closest place to flowers and the heart"), «يوجد خدمة توصيل 🚗», «كل طرق الدفع متاحة 💴», «#النرجس و جمالو».
- Site about page: fresh flowers every morning, fast and safe delivery, a custom design for every occasion, easy payment; "50+" designs.
- Instagram: 1,914 followers, 1,776 posts; posts daily (bouquets, vases, baby arrangements, reels). Highlights match the 10 menu categories one to one: ورد احمر · مسكة عروس · فازة ورد · زينة سيارات · سلة قش ورد 🧺 · تنسيقات بيبي · بوكسات ورد · باقات تخرج 🎓 · شنطة ورد · ستاند افتتاح.

### Contact facts
- Phones (both also on the logo): **0797359626** and **0777388085**. The call button offers both. WhatsApp button: `wa.me/9620797359626`.
- Email: florista@gmail.com
- Address: site shows only the plus code **"GVH8+GV9, Irbid, Jordan"**; the Instagram bio gives **«اربد - دوار اليوسفي - بجانب مسجد المختار»** (Irbid, Al-Yousefi roundabout, next to Al-Mukhtar Mosque).
- Instagram: instagram.com/flo_rista1 · Facebook: facebook.com/share/1YTXqjhrxE/ · Threads: @flo_rista1.

---

## 2. Pages on the current storefront

| Page | URL | What is on it |
|---|---|---|
| Home | `/home` | Header (logo, nav: Home, Categories, Products, Our branches, About, Contact; language toggle; account menu; wishlist; cart; call button with two numbers). **No banner slider.** "Product categories" grid (10 round images) · "About the store" block with 4 bullets on a photo background · "Products" grid of all products with filters, wishlist hearts and "no reviews yet" · footer (logo, tagline, contact, categories, quick links, contact form) |
| Menu | `/menu` | Title, search, sticky category tabs with round images ("الكل" first), 10 sections + a last section «منتجات أخرى / More items» for products with no category; item cards; item sheet; floating cart bar |
| Categories | `/categories`, `/categories/{id}` | Linked from nav |
| Product | `/product/{slug}` | Image, category, name, reviews, description, price, "Any special requests? Add a note", quantity, Add to cart, reviews, suggested items. No prep time shown (0 for all) |
| Branches | `/manage-branches` | In the nav; no branch data seen |
| About | `/about` | Hero, «تعرّف على متجرنا أكثر!», 4 value cards (fresh flowers daily, fast and safe delivery, design for every occasion, easy payment), "50+" stat |
| Contact | `/contact` | «التواصل معنا», social links, email, two phones, address (plus code), contact form (first name, last name, phone, email, message) |
| Checkout | `/checkout` | Cart → Confirm & pay → Payment (section 4) |
| Terms / Privacy | `/terms`, `/privacy` | Short shop-specific texts in both languages (saved) |
| Account | sign-in sheet, `/profile`, My orders, wishlist | WhatsApp-code sign-in; a leftover email + password registration form is also in the page code |
| Floating | every page | WhatsApp button, "Rate your order" pop-up, "Service package / Pickup location" context bar, "Product added to cart" toast |

Language: Arabic RTL by default; the 🌐 / "English" link switches the session to English.

---

## 3. Menu structure

10 visible categories, in menu-tab order (home grid order in brackets). Counts are what `/menu` shows today → what `data/menu.json` lists after the decisions in section 8.

| # | Category AR / EN on the site | EN in menu.json | Items today → new | Prices on the platform (JOD) |
|---|---|---|---|---|
| 1 (5) | شنطة ورد / Floral-adorned bag | Flower Bags | 33 → 33 | 20–50, all real |
| 2 (8) | باقات تخرج / Graduation Bouquets | Graduation Bouquets | 15 → 15 | 14 of 15 at 5 |
| 3 (2) | بوكسات ورد / Flower boxes | Flower Boxes | 61 → 61 | 58 of 61 at 5 |
| 4 (6) | مسكة عروس / Bridal Bouquet | Bridal Bouquets | 27 → 27 | 19 of 27 at 5; named ones 25–40 |
| 5 (1) | سلة قش ورد / Straw basket | Straw Flower Baskets | 99 → 73 | 20–120; 17 copies at 5 → 4 are hidden |
| 6 (9) | زينة سيارات / Car Accessories | Car Decoration | 13 → 12 | 8 at 5; named ones 50–250 |
| 7 (3) | فازة ورد / Flower vase | Flower Vases | 44 → 45 | 42 at 5 → 4, 2 at 5 |
| 8 (4) | ورد أحمر / Red rose | Red Roses | 39 → 39 | 31 at 5 → 4; 6 at 25–100 → 4 |
| 9 (7) | تنسيقات بيبي / Newborn baby flower arrangements | Newborn Arrangements | 24 → 24 | 10–75, all real |
| 10 (10) | ستاند أفتتاح / Floral Opening Ceremony Stand | Opening Stands | 6 → 7 | 3 at 5; named ones 75–120 |
| — | منتجات أخرى / More items (no category) | (emptied) | 4 → 0 | 0, 5, 70, 75 |

365 products in the catalogue; all are on `/menu` today (no "active but hidden" products, no hidden categories). After section 8: **336 listed, 29 hidden**.

- **No product has options** (no sizes, colours, add-ons, card message). The only per-item input is the free-text note (up to 250 characters).
- **Prep time is 0 for all 365.** Stock counters are placeholders (10000 or 1000), except #2855 (0).
- **Discounts:** 97 products show a sale price on the platform (struck-through regular price); all sale prices are 4 JOD.
- **Filters:** none defined (every product has an empty filter list).

---

## 4. Ordering channels and flow today

admin-audit.md is empty, so this section comes from the checkout page's own settings object (`window.__psCheckout`, saved in `source/platform-pages/checkout.ar.html`) and the platform rules.

### 4.1 Channels
| Channel | State | Source |
|---|---|---|
| **Home delivery** («توصيل سريع») | ON (`delivery.available: true`); label "توصيل خلال ٣٠–٤٥ دقيقة"; Google Maps address sheet (search, use my location, building*, street*, apartment*, floor*, directions) | storefront |
| **Pickup from the branch** («استلام من الفرع») | ON, "بدون رسوم توصيل" | storefront |
| **Table QR at sales units** | Supported (`qr_session_ttl_minutes: 30`); `checkoutQrDineIn: false`; whether the shop has any sales units or QR codes is not known | storefront + platform |
| **Car / street sales unit** | Car type / car colour fields are in the checkout page (shown only for a street unit); use unknown | storefront + platform |

A flower shop with no tables is unlikely to use table QR. That can only be confirmed from the admin (sales units, order data).

### 4.2 Delivery pricing
Delivery is quoted by the server (`/product-store/checkout/delivery-quote`) from the Google driving distance between the store pin and the customer's map pin. **The bands (km ranges, fees, flat fee or per km) are not visible from the storefront** and must come from the admin (Delivery management). Messages show that an address outside the bands is blocked («التوصيل غير متاح لموقعك»). Start point: the store location; the storefront address is GVH8+GV9, Irbid (Al-Yousefi roundabout).

### 4.3 Flow from item to order
1. **Browse**: `/menu` or the home grid. Cards show image, name, short description and price (struck-through regular price where there is a sale price).
2. **Item sheet / product page**: image, description, price, «هل لديك طلبات خاصة؟ — إضافة ملاحظة» (note), quantity, «إضافة إلى السلة» → toast «تم إضافة المنتج إلى السلة!».
3. **Cart** (`/checkout`, steps «سلة التسوق → التأكيد والدفع → الدفع»): lines, subtotal, coupon, product discounts, per-person fee lines (OFF), shipping cost, expected delivery time, amount due → «متابعة الطلب».
4. **Sign-in**: full name + phone → «إرسال الرمز» → code by **WhatsApp** → «تسجيل الدخول»; the account is created automatically («يُنشأ حساب جديد تلقائياً بعد التحقق»). *(storefront)*
5. **Confirm & pay**: delivery or pickup, address, order notes (optional), coupon, payment:
   - **Cash on delivery/pickup** («الدفع عند الاستلام»): ON (`cod: true`).
   - **Visa on delivery/pickup**: **OFF** (`cod_visa: false`).
   - **CliQ**: ON (`click: true`). Shown: alias **MZY87 / AHLI BANK** and the account holder name; the customer attaches the transfer receipt; "the order is confirmed after the management review".
   - **Online card**: shown as «غير متوفر حالياً» (`card: false`, `tenant_gateway_configured: false`, no gateway).
   - «التأكيد والدفع» → success screen with reference code, expected preparation, «تتبع الطلبات».
6. **Table-session extras**: per-person fee OFF (`qrPersonCount.enabled: false`, 0). Call the waiter, QR pop-up texts, welcome pop-up: unknown (admin).
7. **After the order**: "My orders" for the customer; the team side (live operations screen, statuses Pending → Confirmed → Processing → Ready → On the way → Completed / Cancelled) is the platform standard; how the team uses it is unknown (admin).

### 4.4 Volume
Unknown: needs the admin (orders, last 30 days, channels seen in real orders).

---

## 5. What exists but is not used (as far as the storefront shows)

| Feature | State today |
|---|---|
| Home banner slider | None set up (no banners) |
| Product options | None on any product |
| Prep time | 0 on every product |
| Online card payment | Not available, no gateway |
| Visa on delivery/pickup | OFF |
| Per-person fee for QR orders | OFF (0) |
| Reviews / "Rate your order" | ON; every product shows "no reviews yet" |
| Wishlist | Heart buttons everywhere; its labels are untranslated keys (section 7) |
| Product filters | Panel shown, no filter values defined |
| Branches page | In the nav, no branch data |
| Email + password registration | Left in the page code; not a platform path (sign-in is WhatsApp code only) |
| Coupons | Field on checkout; coupons unknown (admin) |
| Contact form | Present; submissions unknown (admin) |
| Stock counts | Placeholders (10000 / 1000) |
| Sales units, table QR, street units | Supported by the checkout; use unknown (admin) |

---

## 6. Assets downloaded (`assets/`)

| Folder | Files | Notes |
|---|---|---|
| `brand/` | `logo.jpg` (1600 × 1554, no transparency) | Also the favicon on the platform |
| `banners/` | `home-about-bg.jpg`, `footer-bg.jpg`, `about-hero.jpg`, `about-image.jpg`, `contact-hero.jpg` | 1075–1280 px wide. `about-image` = `footer-bg` and `about-hero` = `home-about-bg` (same files uploaded twice) |
| `categories/` | 10 × `{slug}.webp` | ≈ 1008 × 1561 portrait; the same image is used for the home grid and the menu tab |
| `products/` | 364 × `{id}.webp` | Portrait, mostly 768–1086 px wide × 1190–1593 px tall; #2855 has no image |

Every file, its CDN URL, size and use is in `assets/MANIFEST.json` (including which files are byte-identical). Originals were not modified. No Instagram media was downloaded.

---

## 7. Data check

### 7.1 Sources compared
- **Export vs storefront:** not possible (no `products.xlsx`).
- **Arabic vs English catalogue:** same 365 products, same prices, images, categories and availability. Only texts differ.
- **Products orderable but not on the menu:** none. **Hidden categories:** none (the only extra section is the platform's "More items" for 4 products with no category).
- **Meal vs sandwich prices:** not applicable (no meals or bundles in this shop); the matching check here is the placeholder prices in 7.2.

### 7.2 Problems inside the data (resolved or flagged in section 8)
1. **Placeholder names:** 348 of 365 products are named "Rose" (332) / "rose" (15) / "aa"·«شش» (1) in both languages, usually with the description "Rose". Only 16 products have real names and descriptions (8 bridal bouquets, 4 car decorations, 3 stands and a centerpiece; #2855 is named after its SKU).
2. **Placeholder prices:** on the menu, **183 of 336** listed products cost 5 JOD or show "5 → 4 JOD" while the photo is a full arrangement (vases, boxes, baskets of 20–50 flowers; their real-priced siblings cost 20–120). Six red-rose products show regular 25–100 JOD with a "sale" price of 4. Flagged per product; **no price changed**.
3. **Duplicates (same photo file):** 50 groups.
   - 10 have the same category and price (straw baskets) and are true duplicates.
   - 18 pair a placeholder-priced copy (5 → 4) with a real-priced copy (straw baskets; one copy sits in Car Decoration).
   - 22 have the same photo but different real prices, or different categories (for example #2751 / #2761 / #2813 at 25 / 35 / 30).
   - 3 more pairs have near-identical photos (#2957/#2958, #2980/#2981, #3028/#3029).
4. **No category:** #2783 (70 JOD, straw-basket photo), #2902 Lily & Gerbera stand (75), #3007 (5, roses on a gold vase), #2855 (empty test product: SKU as name, price 0, no image, stock 0, shown as unavailable).
5. **Test product name:** #2685 «شش» / "aa" in Flower Vases.
6. **Category names:** the English ones are singular, inconsistent or odd ("Floral-adorned bag", "Car Accessories", "Newborn baby flower arrangements", "Floral Opening Ceremony Stand"); Arabic «ستاند أفتتاح» has a wrong hamza.
7. **Text errors in the named products:** English mistranslations ("Sinter Base", "pull of rose", "scent", "car tow", "aluminum and methicaria", "Handle"); English missing lines that the Arabic has (advance-booking note, matricaria, acrylic letters, pearls); Arabic spelling (ه/ة, منريكاريا, لوويزيانا, باقاتتين).
8. **Product URLs** are `rose-N` for nearly every product (slugs built from the placeholder name).

### 7.3 Template leftovers found
| Where | Language | Text |
|---|---|---|
| About page heading | EN only | "Learn more about **Tarkhineh**!" (AR is correct: «تعرّف على متجرنا أكثر!») |
| Home "about the store" block | EN only | "**Tarkhineh Restaurant Chain**. Hospitality is one of the oldest traits of the **UAE**… served the UAE for over twenty years… healthy cuisine" + bullets "High-quality food / Experienced, skilled staff / A varied menu / Pleasant, clean atmosphere" (AR is generic shop text) |
| Contact page | EN only | "**Restaurant** location" (AR: «عنوان المتجر») |
| Wishlist buttons | both | Untranslated keys as labels: `saas::app.product-store.wishlist.save` (783×), `.saved`, `.remove`, `.removed`, `.error`, `.login_required`; `saas::components.navbar` |
| Home "about the store" | AR | Generic platform text («نقدّم لك تجربة تسوق سهلة عبر الإنترنت…»), not about flowers |
| About stat | both | "50+" designs: plausible; kept only if the design needs it |
| Checkout | both | "توصيل خلال ٣٠–٤٥ دقيقة" / platform label; real time = drive time + prep time |

---

## 8. Parity rules and decisions

Rule (CLAUDE.md "Parity first"): the new site does what Baianati Platform does today for this shop; something changes only when the sources show it is broken or unused, recorded from / to / why. No price is changed. **admin-audit.md is empty**, so parity items marked *(admin)* are provisional: they follow the storefront settings and the platform default and must be checked against the audit when it is filled.

### 8.1 Parity: the new site does the same as today
| Area | What the new site does |
|---|---|
| Channels | **Home delivery** and **pickup from the branch** (no fee). Table QR and street (car) sales units stay supported by the build (as in JO LION), seeded with **no** sales units until the audit shows any *(admin)* |
| Delivery pricing | ON. Google driving distance from the store pin, bands with a fee each; outside the bands checkout is blocked; arrival time = drive time + prep time. **Band values and charging mode come from the admin** *(admin)*; seeded as an empty band table that blocks delivery until filled |
| Sign-in | Every customer: full name + phone + one-time code by WhatsApp; account created automatically; no registration page |
| Payments | **Cash on delivery/pickup** · **CliQ** (alias **MZY87 / AHLI BANK**, account holder name as shown at checkout, receipt upload, admin enters the reference and confirms or rejects with a reason) · **Online card** shown as "not available" until a gateway is configured · **Visa on delivery: OFF** (supported, switched off) |
| Table session | Per-person fee OFF (supported). Call the waiter and QR pop-ups: off until the audit says otherwise *(admin)* |
| Order statuses | Pending → Confirmed → Processing → Ready → On the way → Completed, or Cancelled |
| Live orders | Live operations screen (web admin and the Android app) with sound, "receiving orders" switch, Accept / Cancel / Details, Print, as in JO LION |
| Catalog | Several categories per product, hidden categories, active-but-hidden products, options (checkbox / radio / select with prices; none used today), sale price shown as a discount, CSV / Excel import and export |
| Other | Note per item (250 characters), coupons module, order rating, contact form, notifications, reports, dashboard |

### 8.2 Changes from today (from / to / why)
| Area | From | To | Why |
|---|---|---|---|
| Brand colour | Admin #8f2481 plum / #f59ed5 light pink | Logo pink **#E8507A** with sage **#839E7B** (final palette in DESIGN.md) | The admin colours do not appear in the logo or the photos |
| Logo | Round print sticker with phone numbers | Clean wordmark "Flò.Rista" + emblem for the web, made in the design step; the sticker kept as a reference | Numbers and grey corners do not work in a header or favicon |
| Brand name | Mixed | Full **أزهار فلوريستا / Florista Flowers**; lockup **Flò.Rista**; tagline «للمناسبات والزهور» / "Events & Flowers" | As on the site, logo and Instagram |
| Storefront font | Loew Next Arabic (commercial) + Cairo / Tajawal | Free web fonts chosen in DESIGN.md | No licence needed |
| Template leftovers | Tarkhineh / UAE / restaurant texts (EN), `saas::` keys, generic AR about text | Florista texts in both languages, written from the about page and Instagram | Another shop's template text |
| Placeholder names | 348 products called "Rose" | "<category item> No. n" (for example «سلة قش ورد رقم 12» / "Straw Flower Basket No. 12"), numbered per category in menu order; placeholder descriptions "Rose" emptied | Identical names make the menu, the cart and the orders unreadable. Proper names can be written later in the new admin |
| Duplicates (same photo, category, price) | 10 copies listed | Later copy hidden (`listed_on_menu: false`, `available: false`) | Same product twice |
| Duplicates with a placeholder price | 18 copies at 5 → 4 JOD next to a real-priced copy | Placeholder copy hidden; real-priced copy kept | Same photo; the real price is on the other copy. No price changed |
| Same photo, different real price | 22 groups | Kept, flagged in `flags` | They may be different sizes; no source says which is right |
| No category | 4 products in "More items" | #2902 → Opening Stands, #2783 → Straw Flower Baskets, #3007 → Flower Vases, #2855 hidden | Placed by what the product is; #2855 is an empty test entry |
| Test name | #2685 «شش» / "aa" | Numbered like the others | Test text |
| Category names | Site EN names, «ستاند أفتتاح» | Flower Bags, Graduation Bouquets, Flower Boxes, Bridal Bouquets, Straw Flower Baskets, Car Decoration, Flower Vases, Red Roses, Newborn Arrangements, Opening Stands; «ستاند افتتاح» | Consistent plural English; spelling |
| Named product texts | Mistranslations and spelling (7.2 #7) | Fixed; English now has every line the Arabic has | Spelling and translation |
| Unused storefront parts | Empty Branches page, filters with no values, wishlist with broken labels | Hidden at launch; can be switched on | Unused |
| Old URLs | `/product/rose-N` | New slugs from the new names; `old_url` kept in menu.json for 301 redirects | Readable URLs; old links keep working |

Every menu edit is also in the item's `changes` array in `data/menu.json` (361 products and 9 categories carry one).

### 8.3 Data decisions that keep today's behaviour
- **Prices:** all 365 prices stay as on the platform. `price` = the platform regular price; `sale_price` = the platform's lower price, shown as a discount as today.
- **Prep time 0:** kept (the new site shows no prep time when it is 0, as today).
- **No options:** kept; the note field stays the only per-item input.

### 8.4 Not answered by any source (defaults in use, not blocking)
1. **The admin audit was empty in Step 3 (answered in 8.5).** Delivery bands, sales units / QR, call the waiter, QR pop-up texts, coupons, statuses in use, order volume and channels in real orders are unknown. Default: the values in 8.1 (from the storefront settings), with delivery blocked until bands are entered. Needed before Step 5 (site build); asked of Baianati below.
2. **Placeholder prices (183 listed products at 5 or 5 → 4 JOD, 6 at "25–100 → 4").** Default: kept exactly as today (parity, prices are never changed), flagged in `menu.json` and listed in the new admin so the shop can correct them; the new site does not hide them. Asked of Baianati below.
3. **CliQ account holder name:** visible at checkout; not written into project files. Default: Baianati copies it from the platform admin when the shop is set up.
4. **WhatsApp sender for sign-in codes:** platform level. Default: a WhatsApp Business (Cloud API) sender owned by Baianati, as in JO LION.
5. **Domain and redirect:** Default: a 301 redirect from florista.baianati.com to the new domain, keeping path and query (product links shared on Instagram and WhatsApp keep working through `old_url`).

### 8.5 Step 4: the filled admin audit, and the prototype's differences from the platform

**The admin audit is now filled** (`source/admin-audit.md`), so 8.4 #1 is answered and these values replace the provisional ones in 4 and 8.1:

| Area | Audit value (now used) |
|---|---|
| Orders | 0 orders ever; no channel seen in real orders |
| Delivery | ON. Bands: 0–6 km **2.00 JOD**, 6–10 km **3.00 JOD**, 10–150 km **5.00 JOD**, flat fee per band; beyond 150 km blocked |
| Pickup | ON |
| Table QR / car units | Supported but **not used** (no sales units) |
| Payments | Cash ON · CliQ ON (MZY87 / AHLI BANK) · Visa on delivery OFF · card ON in settings but **no gateway**, so shown "not available" (as today) |
| Table session | Per-person fee switch ON at **0.00** (charges nothing, so no fee line); QR pop-up texts empty and welcome pop-up OFF; call the waiter ON |
| Other | WhatsApp float ON; no coupons; contact messages are all spam; navbar phone has a typo (0797356926, the real number is 0797359626) |

Differences between the prototype (and so the new site) and the platform's ordering screens. Everything not listed here behaves as on the platform (scroll-spy offsets, 1100 ms tab click lock, + / − on the plain line only, counts, sheet, toast and checkout wording).

| Area | From (platform) | To (prototype) | Why |
|---|---|---|---|
| Category loading | Menu sections load in batches while scrolling | All 10 sections rendered at once, images `loading="lazy"` | 336 small cards; one page keeps scroll-spy and deep links exact |
| Section count | «33 منتجات» | «33 منتجاً» (Arabic number agreement) | Grammar |
| Note modal | Close button labelled in English in the Arabic page; placeholder is a food example | «إغلاق»; placeholder «مثال: اسم على الشريطة، لون الورق، موعد التسليم» | Untranslated label; a flower shop's notes are about ribbons and delivery time |
| Wishlist hearts | On every card, with `saas::` keys as labels | Hidden | Broken and unused (BRIEF 8.2) |
| Icons | Platform icon font | Inline SVG | No extra font download |
| Prep time | Hidden at 0 | Hidden at 0 (kept); success screen shows "—" | Parity |
| Delivery card | "توصيل خلال ٣٠–٤٥ دقيقة" | «توصيل سريع» with "from 2.00 JOD" | The real time is drive time + prep; the lowest band fee is known now |
| Map | Google Maps address sheet | Map placeholder + a demo distance slider (0.5–160 km) that applies the real bands | Prototype only; the site uses Google Maps as today |
| Checkout steps | «سلة التسوق → التأكيد والدفع → الدفع» | First two steps only | The third step is the card gateway, which the shop does not have (the platform hides it too) |
| CliQ holder name | Shown at checkout | "as set in the store settings" | The name is not written into project files (8.4 #3); the site reads it from settings |
| QR pop-up | Shown when texts exist | Not shown | Texts empty, pop-up OFF |
| Table option on the home page | n/a (no story) | Table card shown only inside a QR session | No sales units today |
| Call button | Navbar phone with the typo | Call chooser with both real numbers (0797359626, 0777388085) | Typo fix; the chooser itself is platform UX |
| Home page | Banner-less product grid | Scroll story (6 scenes, `data/scenes.json`), with a new `occasions` layout listing the 10 categories | CLAUDE.md: the story is the only new experience |
| Texts | Mixed formal and colloquial | Standard Arabic in all shop texts | One voice for the brand |

### 8.6 Homepage Showcase (added 2026-12-22, Baianati's request)
From: Baianati Platform has no owner-managed photo gallery on the home page. To: a **Homepage Showcase**: the shop owner uploads bouquet photos with a name and description (Arabic, optional English), publishes or hides each one, reorders them, edits text, replaces photos and deletes them; the home page shows the published ones, in that order, in a gallery between the scroll story and the occasions teaser (hidden while none is published). Why: requested by Baianati so the shop can show new bouquets without technical help. It adds a feature and removes nothing; menu categories and items are untouched.

- Prototype (Step 4): `prototype/showcase-admin.html` (dashboard page), `showcase.js` (store), `showcase-home.js` (gallery). Data lives in the browser's IndexedDB only, so it is per browser and not shared between devices.
- Real site (Step 5–7), to build:
  - Table `showcase_bouquets`: `id`, `name_ar` (required, ≤ 80), `name_en` (nullable, ≤ 80), `description_ar`, `description_en` (nullable, ≤ 300), `image_path` (required), `is_published` (bool, default true), `sort` (int), timestamps.
  - Filament resource "Homepage Showcase" (Arabic label «معرض الصفحة الرئيسية»): image upload (JPG/PNG/WebP, ≤ 20 MB, stored on the public disk and resized to ≤ 1600 px WebP), the fields above, a publish toggle in the table, drag-to-reorder (`reorderable('sort')`), edit, delete with confirmation.
  - Home page Blade section reads published rows ordered by `sort`; same layout as the prototype. Cached and cleared on every save/delete.
  - API (Sanctum) for the app later: list / create / update / delete / reorder, if the dashboard app should manage it too.

### 8.7 Product & image management (added 2026-12-22, Baianati's request)
From: products are managed in the Baianati Platform admin; the prototype showed the platform menu read-only. To: a **Products** page in the shop owner's dashboard: add a product (one or more photos, Arabic name required, English name, price, optional price before discount, optional short description, category, published, available); edit names, prices, descriptions and photos (add, remove, choose the card photo); move between categories; hide / show; available / not available; delete; restore an original product. Published products appear in their category on the menu with the same card as every other product. Why: requested by Baianati so the owner can manage the menu without a developer. Parity: everything the platform menu does stays; the data from the platform (data/menu.json → data.js) is not changed.

- There are no subcategories (the platform has none), so a product gets one of the 10 categories.
- Prototype (Step 4): `prototype/products-admin.html` + `products-admin.js`; `catalog.js` keeps the owner's changes in the browser's IndexedDB (`florista_catalog` / `products`) and applies them on top of `data.js` before the menu, home page and checkout scripts run. New products get ids from 900001. Per browser only.
- Real site (Step 5–7), to build:
  - The existing `products` / `categories` tables from the data import (Step 5) are the ones the owner edits; add `is_hidden` (bool) next to `is_available`, and a `product_images` table (`product_id`, `path`, `sort`) for several photos (first = card photo).
  - Filament `ProductResource` (Arabic labels): multiple image upload (JPG/PNG/WebP ≤ 20 MB, reorderable, stored on the public disk, resized to ≤ 1400 px WebP), name AR/EN, price, price before discount (must be higher than the price), description AR/EN, category select, published and available toggles in the table, filters by category and status, delete with confirmation (soft delete so orders keep their product).
  - The storefront menu, item sheet (photo gallery when there are several), cart and checkout read the same tables; published = not hidden; unavailable products stay in the "not available right now" group, as on the platform.
  - API (Sanctum) for the dashboard app: the same actions, if the app should manage products too.

### 8.8 Homepage Management: main image and featured banners (added 2026-12-22, Baianati's request)
From: the home page photos come only from data/scenes.json (the story) and cannot be changed without a developer. To: a **Homepage Management** page in the owner's dashboard, separate from products and from the bouquet gallery (§8.6): upload images; choose one as the **main image** (shown full-screen behind the shop name in the first scene, with an optional title and promo text as a small caption); every other published image is a **featured banner** in a carousel right after the story (optional title and promo text, a «تصفّح المنيو» button when there is text); hide / publish, reorder, edit, replace the photo, delete; «الرجوع إلى الصورة الأصلية» puts the story's own photo back. Why: requested by Baianati so the owner can change the home page (new bouquet today, seasonal collection tomorrow) on their own. The story, its texts and data/scenes.json stay unchanged; without owner images the home page looks exactly as before.

- Prototype (Step 4): `prototype/homepage-admin.html` + `homepage-admin.js`; `home-media.js` stores images in this browser's IndexedDB (`florista_home` / `media`, resized to at most 2000 px, WebP); `app.js` swaps the first scene's poster (and turns off its video) when a main image is set; `home-banners.js` renders the carousel. Live updates between open tabs (BroadcastChannel `fl_home`).
- Real site (Step 5–7), to build: table `home_media` (`id`, `image_path`, `title_ar`, `title_en`, `text_ar`, `text_en`, `is_published`, `is_hero`, `sort`, timestamps; at most one `is_hero`, enforced in the model); images on the public disk, resized to ≤ 2000 px WebP; Filament page «إدارة الصفحة الرئيسية» (upload, reorder by drag, publish toggle, "make main image" action, delete with confirmation); the home page Blade view reads the main image into the first scene and renders the banner carousel; cache cleared on save so the change is live at once.


### 8.9 Categories levels, advance bookings and homepage sections (added 2026-12-22, Step 4h, Baianati's request)
**Categories («أصناف»).** From «المنيو» to «أصناف» everywhere: Baianati's request. Three levels: categories → subcategories (only when a category has any) → products. The platform has no subcategories, so today every category opens its products; `products.sub_ar` / `sub_en` (nullable) let the owner add them later. Step 5: a nullable `subcategory` on products (or a `subcategories` table if the owner starts using them heavily), routes `/categories`, `/categories/{cat}`, `/categories/{cat}/{sub}`.

**Advance bookings.** From: none on the platform. To: appointments for زينة سيارات (142) and ستاند افتتاح (146). Why: Baianati's request; these are made for a date and time. Rules: slots from the working hours (default every day 10:00–22:00, 60 minutes, 1 booking per slot shop-wide), up to 60 days ahead, at least 3 hours' notice; blocked days/slots; statuses pending → confirmed → done, or rejected / cancelled; only pending and confirmed hold a slot. Step 5:
- `bookings` (ref, product_id, date, time, name, phone, notes, status, history json, timestamps); the slot check runs in a transaction with a lock (`lockForUpdate` on the slot's rows) so capacity is never exceeded.
- `booking_settings` (one row: days json, slot_minutes, capacity, horizon_days, notice_hours, categories) and `booking_blocks` (date, time nullable = whole day, reason).
- Filament resource "Bookings" (list, filters, actions confirm/reject/done/cancel/reschedule, settings page, blocks); API endpoints for the app; push to the app for a new booking, like a new order.

**Homepage sections.** After the story: slider, featured bouquets, shop by occasion, best sellers, bouquet gallery, photo strip, reviews, why Florista; the owner orders, hides and titles them and picks the products. Occasion → category: graduation 138, weddings 140, newborns 145, openings 146, birthdays 139, anniversaries 144 (no new categories). Reviews: only what the owner shows; customers' reviews arrive hidden (the platform has 0 reviews; none are invented). Step 5:
- `home_settings` (draft json, published json, published_at); preview at `/?preview=1` for signed-in staff only.
- `reviews` (name, rating 1–5, text, source customer/owner, approved, sort); a rate limit on the public form.
- Filament page "Homepage" with the same tabs as the prototype.


**Update 2026-12-22 (Step 4i).** Customers type the booking date (DD/MM/YYYY, no calendar); it is validated (format, real date, not past, inside the booking window, open and unblocked day) and stored as typed (`date_text`) next to the parsed date. New status `suggested`: the shop proposes another slot, which is held (it counts as active) until the customer accepts (→ confirmed) or the shop rejects; the first request is kept (`requested_date`, `requested_time`). Step 5: add these columns to `bookings`, and the same validation in a Form Request.


### 8.10 Homepage entrance and «أصناف» (added 2026-12-22, Step 4j, Baianati's request)
Order of the homepage: entrance (cross-fading bouquet photos; text and buttons from the first scenes.json scene) → «أصناف» (all categories, the categories page's tiles) → the story from its second scene → the owner's sections. The first downward scroll on the entrance glides to «أصناف»; then normal scrolling. Entrance photos: the owner's main image and published homepage images, otherwise the shop's own category photos (`img/entrance/`, from `assets/categories/`), each linking to its category. The second slider is hidden by default. Step 5: the same order in the Blade home page; the entrance reads the `home_media` table.


### 8.11 Homepage = entrance → «أصناف» → «طرق الطلب» (added 2026-12-22, Step 4l, Baianati's request)
The homepage has exactly three sections. This replaces the homepage parts of 8.9 and 8.10: no scroll story, featured / best sellers / occasions / gallery / reviews / why sections on the homepage, and no section settings or reviews in the owner's dashboard. «طرق الطلب»: the "channels" scene text from scenes.json, delivery / pickup choices, WhatsApp, phones, Instagram, Facebook, address, advance booking note. Step 5: build only these three in the Blade homepage; the owner manages the entrance images (home_media). The reviews and home-settings tables of 8.9 are not needed.


### 8.12 Shopping navigation and homepage collections (added 2026-12-22, Step 4q, Baianati's request)
Replaces 8.11's three-section homepage. Header: logo, search, cart, and a row with the 10 categories, each with a dropdown (subcategories from the products' «القسم الفرعي», photo, products, «عرض الكل»); below 1024 px a ☰ drawer from the right with expandable categories. Homepage: entrance → «أصناف» → «مختارات فلوريستا» (owner-picked in Homepage Management; default: first product of each category) → «مجموعاتنا» (a row per category) → «طرق الطلب». Booking stays only on categories 142 and 146. Step 5: build the header and drawer as a Blade component shared by every storefront page; store the featured list in the home settings table.


### 8.13 Occasions, best sellers, reviews (added 2026-12-22, Step 4r, Baianati's request)
Homepage: entrance → «ما هي المناسبة؟» (wedding 140, graduation 138, new baby 145, opening 146, love 144) → «أصناف» → «الأكثر مبيعاً» → «مختارات فلوريستا» → «شو بيحكوا زبائننا؟» → «مجموعاتنا» → «طرق الطلب». Header has no «اطلب الآن» / «طرق الطلب» links; ordering is unchanged elsewhere. Step 5: best sellers = sum of order_items quantity in completed orders (show from 3 orders, top 10); reviews table with approved flag (customer form + owner entry; platform parity: order reviews).


### 8.14 Final homepage adjustments (added 2026-12-22, Step 4s, Baianati's request)
Homepage: entrance (no buttons) → «ما هي المناسبة؟» (… «حب» 144) → «أصناف» → «الأكثر مبيعاً» → «مختارات فلوريستا» → «شو بيحكوا زبائننا؟» (3 approved reviews at most) → «طرق الطلب». «مجموعاتنا» is not on the homepage.

### 8.15 Management and admin in the phone app (added 2026-12-26, Baianati's request)
From: two roles, staff for the orders and the owner for everything, with products managed on the web only. To: the owner is the admin; each staff account ("management") has 11 switches; products, pictures, reviews and sales are managed in the app; accounts, permissions and the change log are in «لوحة الأدمن», which asks for the password again and locks after 10 idle minutes. Why: Baianati's request.
- Existing staff keep what they had; a new account starts with nothing. The last admin cannot be disabled or downgraded.
- A new product is a draft until both names, both descriptions and a price exist. A product in an order is hidden, never deleted.
- Reviews can be approved, hidden and answered, never written or changed. There are none today.
- Unchanged on the website: the design, one picture a product, no replies, and stock that does not stop sales.
