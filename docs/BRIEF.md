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

### 8.16 Advance bookings on the site, and the app's new look (added 2026-12-28, Baianati's request)
From: a booking link that opened WhatsApp. To: the bookings of 8.9 (with its Step 4i update), built on the site, in the web admin and in the app. What was decided while building:
- Settings are kept with the other shop settings (`booking.*`), not in a `booking_settings` table. Why: one place for every setting.
- Capacity is guarded by one lock for all bookings, not by locked rows. Why: a free time has no row to lock.
- No new permission: `orders.view` sees bookings, `orders.status` confirms, suggests, moves and closes days, `orders.cancel` rejects and cancels. Why: the same people do both, and the 11 switches stay simple. Hours and limits: the owner, on the web.
- One visitor (address) can send 5 requests an hour. Why: a request holds a time for everyone.
- An unanswered request holds its time until the shop answers, also after the day has passed.
- Adding the product to the cart stays possible next to booking. Why: parity with the platform.
- (Changed in 8.42.) In the app a new booking rings for 8 seconds when the app is open; an order still rings until it is accepted. With the app closed both arrive with the same sound.
- The app never sends the WhatsApp message itself: it opens the chat with the text ready.
- App look: the same colours and logo. The shop status is a coloured sign, an order is a ticket with a coloured head, today's sales are one panel, and the site's arch shapes the icons, booking dates and sign-in. The account name moved into the account menu.

### 8.17 Expected delivery time, fast delivery, Baianati's logo and live updates (added 2026-12-28, Baianati's request)
- Expected time. From: "drive time (Google)" with no number, and a fixed "30–45 minutes" label. To: preparation + a fixed part + distance × minutes per kilometre, as a range. Why: the distance is known at checkout, the real drive time is not until the Google key is set.
- The time is counted from the moment the shop accepts the order, then shown as a time of day; it is set again when the driver leaves. Why: a promise that runs while nobody has seen the order is false.
- Fast delivery. From: every delivery was called «توصيل سريع». To: only addresses up to 20 km from the shop; others are «توصيل». "The same area" is read as inside these 20 km, because an address has no area field.
- Fast delivery is automatic and costs nothing extra. Why: no source gives a price for it.
- Fast delivery has one time that the owner writes as customers see it (from–to minutes), whatever the distance inside the area; it starts as the platform's own 30–45 minutes. The first version worked it out per kilometre; changed on Baianati's request («الادمن بحددها»). Farther addresses keep the calculation, with starting numbers not given by the shop: 45 minutes + 1.5 per km. The owner changes them in the web admin, «التوصيل».
- Logo: at the end of every page of the storefront, the team's screens and the web admin, and in the app on the sign-in and «الإدارة» screens. It stands on the page with no plate (Baianati's choice; the first version had a white one): white letters and a lighter purple on dark pages, its own colours on light ones. Not on printed receipts.
- Live updates. From: the team's screens every 5 s, tracking every 10 s. To: 2 s and 3 s, «طلباتي» every 5 s, the web admin's lists every 3–5 s; the app takes its pace from the site. Why not a websocket: the hosting has no server for it (config/shop.php).

### 8.18 Loyalty points (added 2026-12-28, Baianati's request)
- From: no points (the platform sells a loyalty card in some packages; this shop has none). To: a points programme the owner controls.
- Every number is the owner's, in the web admin, «نقاط الولاء»: points per JOD, how many points are worth how much, smallest balance, largest discount, expiry, on/off. It is off with empty values, and cannot be turned on without the first three. Why: Baianati's decision, «التحديدات من صلاحية الادمن».
- Points are earned when an order is completed, on what was paid for the products. Delivery fees neither earn nor get a discount. Why: before that an order can still be cancelled.
- At checkout the customer ticks one box to use them. The largest allowed amount is used. Points of a cancelled order come back.
- Expiry counts from the last change of the customer's points, not per point. Why: one date a customer can understand.
- The owner can add or take points on the customer's page, with a reason. Every change is kept with its order, person and time, and cannot be edited.
- An order keeps the points and discount it was placed with when the owner changes the numbers later.
- Only customers signed in at checkout with their phone have points. Orders completed before it is turned on earn none.

### 8.19 The admin menu in the app (added 2026-12-28, Baianati's request)
- «لوحة الأدمن». From: a line in the account menu that opened a page. To: three lines at the top corner of the home screen that open a side menu, like the site's categories menu on a phone. Only the admin has it; everything in it asks for the admin's password as before.
- It reaches everything: accounts and permissions, the change log, products, categories, reviews, sales, the shop's settings (delivery prices and times, loyalty points, payment, booking times, site) and the whole web panel. Settings open the web admin's page inside the app. Why: one form to maintain, not two.
- The admin decides for each account what its «الإدارة» tab holds. The account form now has two groups, «الطلبات والحجوزات» and «ماذا يظهر في تبويب الإدارة».
- Categories. From: the admin's only. To: a permission, `categories.manage`, off for every account until the admin turns it on. Why: it was the only tool of the tab the admin could not hand over. Deleting stays with the admin.

### 8.20 Order privacy, the panel's second password, fast delivery wording, user guide (2026-12-28, Baianati's request)
- Each customer sees only their own orders, in «طلباتي» and on the tracking page; anyone else gets "not found", also with the link. Added: «تسجيل الخروج» for a shared device (the address goes too), an open tracking page stops when another customer signs in, and the browser keeps no copy of these pages.
- **Replaced on 2027-01-02 (Baianati):** no WhatsApp code for now. Customers order with name and phone on the live site too, and a profile belongs to the device (a cookie), so a typed phone number never opens another customer's orders or points. Before that:
- Still needed before going live: the WhatsApp code at sign-in. Without it a customer is known only by the phone typed. The live site refuses sign-in until the code exists, so this cannot leak there; local and test builds accept any phone.
- «لوحة الأدمن» in the app. From: email and password again, and a lock after 10 idle minutes. To: opens directly for the signed-in admin. Baianati chose this after being told that whoever holds the admin's unlocked phone can change accounts, passwords and prices. Signing in to the app and to the web admin still needs the password, and the site still refuses every non-admin account. The unlock routes stay for older builds.
- Fast delivery is told only for addresses up to 20 km. The about page's general promise «توصيل سريع وآمن» became «توصيل آمن».
- User guide (since 8.46 site/resources/guide/user-guide-ar.pdf), in Arabic because the shop's team reads it.

### 8.21 Google Maps at checkout (2026-12-28, Baianati's request)
- From: a demo distance slider. To: the platform's address sheet with the Google map: search, "use current location", and a pin in the middle while the map moves. The slider stays only on local builds without keys.
- The site itself asks Google for the driving distance (Routes API) and sets the fee. The browser sends only the pin, so nobody can lower the fee by changing the distance.
- If Google does not answer, the address is not saved and the customer gets a message. No straight-line guess: it is shorter than the road and would charge too little.
- The pin is saved with the order: "open in maps" in the app and in the web admin leads the driver to it.
- Two keys, in site/.env only: `GOOGLE_MAPS_BROWSER_KEY` (Maps JavaScript API and Places API (New), limited to the site's addresses) and `GOOGLE_MAPS_SERVER_KEY` (Routes API and Places API (New), limited to the server's IP address once live). Both are needed, and the Google project needs billing.
- The browser gives the current location only on https or localhost, so that button does not work on the Wi-Fi test address.

### 8.22 Delivery prices (2026-12-28, Baianati)
- From: 0–6 km 2 JOD, 6–10 km 3 JOD, 10–150 km 5 JOD. To: inside Irbid 3 JOD, Amman 5 JOD, set as 0–10 km 3 JOD and 10–150 km 5 JOD.
- Why 10 km: the edges of Irbid measured on Google (Bait Ras, Hakama, Al-Husn, Aydoun) are 3.6–9.7 km by road, and the old band already ended there. Amman's centre is 85.5 km.
- Places between the two, such as Ramtha (15.5 km), Ajloun and Jerash, keep the 5 JOD they paid before. The admin can change the bands in the delivery settings.

### 8.23 Delivery areas with their own price (2026-12-28, Baianati)
- From: distance bands only. To: the admin adds areas by name with a price; the site finds the place and its size on Google Maps, and the size can be changed. Mafraq starts at 3 JOD.
- An address whose pin is inside an area pays that area's price, whatever the distance; where two areas overlap, the smaller one counts. Every other address pays by distance (8.22).
- An area is a circle around its centre, so its edges are not exact. Areas need the pin, so they do not work with the local demo slider.
- Admin only, as the other delivery settings. Finding an area uses the server key, which therefore needs Places API (New) as well as Routes API.

### 8.24 Website QR (2026-12-28, Baianati)
- `assets/print/`: `site-qr.png` (to share), `site-qr.svg` (for a print shop) and `cashier-card.pdf` (A6, the card at the cashier). The code only opens the site.
- Address: `https://florista.baianati.com`. It opens the current store today and, once the redirect of 8.4 #5 is on, the new site, so a printed card stays valid. That address and its redirect must therefore stay up after the move. For another address: `php assets/print/make.php https://…`, then print the card again (its address line too).
- Prices of the other delivery areas stay with the admin (8.23).

### 8.25 What the admin controls in loyalty points (2026-12-28, Baianati)
- From: one rule, N points = X JOD, spent as far as the basket allowed, with a smallest balance. To: a list of discounts the admin writes, each with its points, an amount or a percentage, and optional own words. The customer picks one at checkout, or keeps the points. The smallest balance is gone: each discount has its own points.
- A fixed discount larger than the basket (or than the largest percentage the admin set) cannot be picked, so nobody loses part of their points.
- Redeeming in the shop: the admin takes a discount's points on the customer's page and gives the discount at the cashier. The site makes no order for it.
- Reset to zero, for one customer or for all, with a reason and a confirmation. The history stays: who, when, why.
- Admin only, as before. Points were still off and empty, so no saved values had to be moved.

### 8.26 Terms and privacy pages, no returns (2026-12-28, Baianati)
- From: the shop's short texts from the platform, with nothing about returns. To: an introduction, contents and titled sections, in both languages. Why: Baianati's request, with foodlysooq.com as the model. Only its structure was followed; the texts are written for this shop and describe what this site does. Its sections on international shipping, identity documents, merchants and selling customer data were left out: they do not apply.
- Returns: none, and no refund once an order is prepared. Also said in one line under the confirm button, with a link.
- Wrong or damaged orders: the admin writes that text in both languages (Settings, storefront and contact). Default: contact the shop with a picture, and the shop decides.
- New statements beyond the old texts, to be confirmed before launch: Jordanian law, the Arabic text prevails, and customers may ask to see, correct or delete their data. The no-returns rule needs a legal check against Jordan's consumer protection law.

### 8.27 New Baianati logo (2026-12-29, Baianati)
- From: the earlier logo. To: the "powered by baianati" logo Baianati sent, everywhere the old one stood: storefront, team screens, web admin, app and user guide. Its white outline was removed so it stands on the page itself; dark pages use white letters and a lighter purple, as before. A little wider (200 px on the site) so "powered by" can be read.

### 8.28 Bookings, settings and delivery prices in sight (2026-12-29, Baianati)
- Booking. From: a button below the photo and description of a bookable item. To: a button on its menu card and in the fixed foot of its sheet. Adding it to the cart stays possible.
- Delivery. From: only "from 3 JOD" until the customer sets an address. To: the admin's areas, distance bands and expected times in one table, on the home page and at checkout. The time for farther addresses is "from", because it grows with the distance.
- App. From: shop settings only in the menu behind the three lines. To: also as cards in «الإدارة», for the admin only.

### 8.29 Area names, arrival time set by the team, customer's place (2026-12-29, Baianati)
- Prices for customers. From: a table by kilometres, with expected times. To: by area name: داخل إربد 3 JOD, عمان 5 JOD, المفرق 3 JOD. The fees and distances are unchanged (0–10 km, 10–150 km, the Mafraq area). A line under the table says that the price for other areas shows on the map. Each band has a name the admin can change; a band with no name is told by its distance. This replaces the times in the table of 8.28.
- Arrival time. From: calculated by the site only. To: the app asks for it when a delivery is accepted, starting from the site's estimate, and it can be changed until the order ends. The customer sees «حوالي 3:50 م». A time the team chose stays when the driver leaves. Anyone who may move orders (`orders.status`) sets it; changes are in the change log. Orders accepted on the web keep the site's estimate.
- Customer's place: a map button on the order card, not only in its details. «افتح موقع المتجر» in «الإدارة» opens the shop's website. "الموقع" could mean either, so both were added.
- Unchanged: product pages in the web admin are the owner's; staff add products and pictures in the app, with permission.

### 8.30 The admin edits everything; products are added in the app only (2026-12-29, Baianati)
- From: the shop's name, the home page's choices, the bookable categories and all texts were fixed in the code. To: two more admin-only pages, in the web admin and as cards in the app: «اسم المحل والصفحة الرئيسية» (name, tagline, picks, occasions, bookable categories, number of reviews) and «نصوص الموقع» (every text of the storefront, terms and privacy included, in both languages, with a way back to the original). Nothing changes until the admin saves something.
- Parts the site fills in, such as `:fee`, cannot be left out of a text. Texts are shown as typed, never as code.
- The tagline and the occasions' names are edited in the first page only, so they are not listed among the texts.
- Every change of settings is now in the change log. Payment details are logged as "changed" only.
- Adding products. From: the admin on the web and in the app, and staff with the `products.add` switch. To: the admin only, in the app only. The switch is gone; an account that had it can no longer add, and the web admin keeps editing. The API itself cannot tell the app from another program with the admin's sign-in. Staff with `products.edit` still edit products and pictures.
- Still not editable, on purpose: orders, bookings and points already recorded, products that were ordered (hide them instead), the last admin account. Logo and home-page pictures stay with Baianati.

### 8.31 Fast delivery is told to the team only (2026-12-29, Baianati)
> Replaced by 8.44: the customer picks fast or normal delivery.

- From: «توصيل سريع» shown to customers at checkout, in the address sheet, on the tracking page and on the printed receipt. To: never shown to customers. The team still sees ⚡ on the order in the app, the live orders screen and the web admin.
- The rule is unchanged (8.17, 8.20): it is automatic for addresses up to 20 km from the shop, which is also how "the same area" is read, and the admin can change the distance or turn it off.
- Customers still see the expected time. The printed receipt leaves the word out because it can go with the order to the customer.

### 8.32 No online payment (2026-12-29, Baianati)
- From: «الدفع عبر الإنترنت» shown at checkout as "not available", as on the platform, with a locked switch in the payment settings. To: gone from both. Why: there is no gateway, and Baianati asked for it.
- Cash, CliQ and Visa on delivery (the admin turns it on) are unchanged.

### 8.33 The first scroll lands on «ما هي المناسبة؟» (2026-12-29, Baianati)
- From: the glide after the bouquet story ran past «ما هي المناسبة؟» and stopped on «أصناف» (Step 4j). To: it stops on «ما هي المناسبة؟», under the header. A wheel that is still turning is held there for a moment (up to 1.35 s).
- The glide takes 8 s instead of 9, because the way is about a tenth shorter: the story keeps the speed that was approved.

### 8.34 WhatsApp number (2026-12-29, Baianati)
- From: `wa.me/9620797359626` (the platform's link, with an extra zero, so it did not open a chat). To: `wa.me/962777388085` (0777388085), on every WhatsApp button. The admin can change it in «الموقع والتواصل». The two call numbers are unchanged.

### 8.35 Customer messages in the app, order date, 12-hour clock (2026-12-29, Baianati)
- **Messages.** From: messages from «اتصل بنا» could only be read in the web admin. To: «الإدارة» > «رسائل العملاء» in the app: read, reply, call, mark as read, delete, with the number of new ones on the tab. For the admin only, as on the web.
- **Replies** are kept on the site with who wrote them and when, and in the change log. The site has no mail or WhatsApp service, so the app opens WhatsApp or email with the reply written and the admin presses send there. «تم الرد» means the reply was written, not that it was delivered.
- **Clock.** From: 24-hour times (18:54). To: 12-hour times with ص/م (AM/PM in English), and dates as 27/12/2026 in the app only (8.37).
- **Order date** («تاريخ الطلب») is on every order card and order page, and **«متصل · آخر تحديث»** is under the shop status.

### 8.36 Every website text has a field in the admin (2026-12-29, Baianati)
- From: «نصوص الموقع» held the texts of the pages, but not a few fixed words, the form error messages, the first scene's title, or the texts kept on other settings pages. To: all of them are in the same list, for the admin only: shop name, tagline, address, the wrong-order policy, the table pop-up, item counts, ص/م, the currency, Instagram / Facebook / WhatsApp, form errors and the picture description of the story.
- Texts that belong to one item stay with it: product, option and category names (Products, Categories), occasions (home page settings), delivery areas (delivery settings), reward names (loyalty settings).
- Not editable: Baianati's credit in the footer, pictures with writing in them (the logo), and the phone number example (07XXXXXXXX). The app's own texts and the team's screens are not website texts.

### 8.37 The changes of 8.35 are for the app only (2026-12-29, Baianati)
- The 12-hour clock and the date form of 8.35 were taken out of the web admin, the orders screen, the printed ticket and the customer's order pages, which look as before. The app keeps them. Arrival and booking times on the site were already 12-hour and stay so.
- The "page not found" page was made and then removed on request.
- The text fields of 8.36 stay: they were asked for the web admin.

### 8.38 Messages for the management accounts, settings only in the admin menu (2026-12-29, Baianati)
- **Messages.** From: for the admin only. To: also for a management account when the admin turns on «رسائل العملاء: القراءة والرد» in its permissions (off until then, like every permission). They come first in «الإدارة» and in «لوحة الأدمن». Only the admin deletes a message.
- **Shop settings.** From: in the «الإدارة» tab too, for the admin. To: only in «لوحة الأدمن» (the three lines), which management accounts do not have.

### 8.39 Paying with points: two ways, gifts and their cost (2026-12-30, Baianati)
- **Switch.** From: one switch for all of loyalty points. To: also «تشغيل تبديل النقاط», off at first (points were off in this shop, so nothing changed for customers). Points can be earned before they can be used.
- **Two ways.** From: discounts at a number of points only. To: «قيمة لكل نقطة» (every N points = X JOD; the customer uses all or some, in whole units) or «خصم عند عدد نقاط» (the existing list, unchanged; a percentage may have a largest discount in JOD). Only the chosen way's fields show, and the other's stay saved. The fewest points are for the first way only: in the second each step already has its number.
- **Gifts («الجوائز»).** Separate list and switch, off and empty at first. A gift is a line at 0 on the order, so /ops, the ticket and older app builds show it. One discount or one gift per order.
- **Cost.** The page says how much 100 JOD of purchases can give back at most, for each step, with a warning above 10%. Gifts are left out: the site does not know their cost.
- **Money.** Counted in whole fils, but values and discounts have two decimals like every price of this shop (the prompt's 10.000 is 10.00 here).
- **When points move.** Unchanged: taken when the order is saved, with the customer's row locked, and returned once when it is cancelled. The prompt's "reserve, then spend on completion" gives the same balance, and a completed order cannot be cancelled here.
- **Orders** keep the rule used (`points_rule`) and the points left (`points_left`). The invoice line «خصم نقاط الولاء (20 نقطة)» is on the order page, /ops, the ticket, the admin and the app.
- **Reports.** Discounts paid with points are a number of their own; sales were already counted after them.

### 8.40 The category form looks like the product form; Baianati's logo under every page of the app (2026-12-30, Baianati)
- **Category form.** From: a design of its own. To: the product form's: pictures first with the two large buttons, the names, part titles, a message on the form when saving fails, a large save button. The list has the same «+ إضافة» button as the products. The fields, checks and place in the app are the same.
- **Logo.** From: at the end of the sign-in page, «الإدارة» and the admin's menu. To: a strip under every page, sheet and dialog. It leaves while the keyboard is open, and is smaller on phones under 600 pt high. The app only; the site is unchanged.

### 8.41 "Rate your order" after it is completed (2026-12-30, Baianati)
- From: reviews only from «شاركنا رأيك» on the home page; Baianati Platform has order reviews on, and they were missing here. To: when the shop marks an order completed, its page shows five stars and an optional text by itself, and «طلباتي» shows «★ قيّم طلبك» on it.
- One rating for each order, from its own customer only. It goes to «التقييمات» in the app and is on the home page only after the shop approves it, with the first name only.

### 8.42 Notifications with a message sound, and numbers of what is unopened (2026-12-30, Baianati)
- From: only orders, bookings and waiter calls were pushed, all with the loud alarm, and a booking rang for 8 seconds in the open app; reviews and contact messages arrived without a sign. To: bookings, reviews and messages are pushed with the phone's usual message sound, on their own channel, to the accounts that may open them. A tap opens the booking, the reviews or the messages.
- Orders and waiter calls keep the loud alarm until they are handled: the shop must not miss an order, and Baianati asked before that their sound stays as it is.
- The numbers on "Bookings", "Admin", and "Reviews" and "Messages" inside it (and in the side menu) count what arrived since this account last opened that section and nobody answered yet. Opening the section clears it, for that account only. The number on "Orders" stays the orders waiting to be accepted.

### 8.43 Order of the review and message filters, user guide in the panel (2026-12-30, Baianati)
- App reviews. From: all, waiting, shown, hidden. To: waiting, all, shown, hidden. App messages. From: all, new, answered. To: new, all, answered. Each screen opens on the first one, because that is what needs the team.
- User guide. From: only a PDF in docs/. To: also the page «دليل المستخدم» in the web admin, and in the app's admin menu. The panel page and the PDF come from one file, site/resources/guide/user-guide-ar.html, so they cannot differ.

### 8.44 Fast and normal delivery, picked by the customer (2026-12-30, Baianati)
- From: one delivery, fast by itself up to 20 km and told to the team only. To: the customer picks «توصيل سريع» or «توصيل عادي» at checkout, each with its price and time.
- Fast: only while the admin has it on, inside the shop's area and up to 20 km by road, with prices from kilometre to kilometre. Otherwise the customer reads that it is not available for their address and picks normal. The server checks it again when the order is placed.
- Normal: from area to area. Each area may have delivery days and hours; the customer is told the next one. An area without them keeps the calculated time.
- Preparation: a default in minutes, used for every product without its own, and part of the time the customer sees.
- The admin edits all of it in «التوصيل: الأسعار والأوقات». No new Google API: only the three in use.
- Defaults, to be changed by the admin: "same area" is a circle around Irbid (16.5 km); fast prices equal what those distances already cost (0-10 km 3 JOD, 10-20 km 5 JOD); no area has days or hours yet; the default preparation is 0. None of these was invented.
- The "not available" message and the prices on the cards were dark red and green on the dark page; they are now light enough to read.

### 8.45 Completed orders have their own place, and the app does not lead to the web (2026-12-30, Baianati)
- "Today" in the app. From: one list. To: «المكتملة» (first), «قيد العمل», «الملغاة», with the count of each. An order completed today is there even when it was placed on an earlier day.
- From: the admin menu and the "Admin" tab opened the whole web panel. To: no such link. The settings still open inside the app, one page at a time, without the panel's menu. Reviewing a CliQ receipt stays on the web admin.

### 8.46 The user guide is a file (2026-12-30, Baianati)
- From: a page in the panel, text only. To: a tap downloads the PDF, from the app's admin menu and from the web admin. Every step has a picture. The pictures show a test shop with demo names, never real customers.
- The guide has the look of Baianati's own documents (purple corners, logo, light cards, page numbers), as Baianati asked. Their font (Janna LT) is not installed here, so the free Almarai stands in.

### 8.47 No "development build" strip on the site (2026-12-30, Baianati)
- From: local builds showed «نسخة تطوير — الطلبات تُحفظ هنا فقط ولا تصل للمحل» on every page. To: removed. Test orders still stay on this computer only.

### 8.48 A check mark on "completed" in the customer's tracking (2026-12-30, Baianati)
- From: the last step kept its number (6) after the order was completed. To: every step, "completed" too, shows ✓.

### 8.49 The guide explains every step beside its picture (2026-12-30, Baianati)
- From: a short line under each picture. To: beside each picture a title, what to press, what each field means, and what happens next or an example.

### 8.50 Normal delivery from area to area only (2026-12-30, Baianati)
- From: areas with their price, and every other address by distance (0–10 km "Inside Irbid" 3 JOD, 10–150 km "Amman" 5 JOD). To: areas only: Irbid 3 JOD, Amman 5 JOD, Mafraq 3 JOD. An address in no area cannot order normal delivery until the admin adds its area. Fast delivery stays from kilometre to kilometre. Why: Baianati asked for it; an address in Jerash was paying the "Amman" price.
- Sizes: Irbid 16.5 km around its centre, the same as the fast area. Amman 18 km: Google's box gives 40 km, which would take in Zarqa, Salt and Jerash. The admin changes both.
- Without the Google map (the demo slider) the area is guessed from the distance. With the map a pin is always required.
- Replaces the distance prices of 8.22 and 8.23.

### 8.51 Delivery prices only for the customer's own place, normal delivery told as a day (2026-12-30, Baianati)
- From: a list of all delivery prices and conditions on the home page and at checkout, and both prices for an address. To: no price and no condition until the customer sets the location; then only the price of the kind they picked. The distance is not shown to them either.
- From: "fast delivery is not available: only inside Irbid and up to 20 km". To: "not available for your location, pick normal delivery". The condition itself is unchanged and stays in the admin settings.
- From: normal delivery with hours, or a calculated time. To: the day only: "today", or the next delivery day with its date. The hours, the fixed time and the English name of an area are gone from the settings. Fast delivery keeps its time.
- Our choice: an area with no days picked is delivered every day, and an order placed on a delivery day is for the same day until midnight.
- In the app a normal order is accepted without asking for a time, and has no "change the arrival time" button.
- Replaces the price list of 8.22 and the hours of 8.44.

### 8.52 The admin is told about a place without a delivery price (2026-12-31, Baianati)
- The system's own prices stay Irbid 3 JOD, Amman 5 JOD and Mafraq 3 JOD. The admin adds any other place with its price. We set no price for other places: a 5 JOD price for them was tried and refused by Baianati.
- From: a customer in no area read "delivery is not available for your location", and the shop never knew. To: they read that their location has no price yet, and the admin gets a notification in the app with the customer's name and the place. A tap opens the delivery settings.
- The admin account alone gets it, because only it sets prices. It uses the phone's message sound, not the orders' alarm.
- The place is told by its name when the customer picked it from the search, otherwise by its distance from the shop: finding a name for any pin needs a Google service that is not in use here.
- Once per customer and place in 6 hours, and at most 5 places an hour per customer.

### 8.53 The shop sets the day of a normal delivery, and a refused fast delivery is locked (2026-12-31, Baianati)
- From: the site told the customer the day of a normal delivery ("today", or the next delivery day of the area). To: the customer sees the price only, and that the shop tells the day once it has the order. The team picks the day while accepting the order in the app, or later, and can change it; the customer sees it on the order's page. No day is picked for the team beforehand, and it does not change by itself when the driver leaves.
- From: delivery days per area in the settings. To: removed, because nothing is calculated from them any more. Replaces the days of 8.44 and 8.51.
- From: a customer outside the condition could pick fast delivery again and again. To: the first press shows "not available for your location, pick normal delivery", and then fast delivery is locked for that address. A new address starts again.
- The web live screen still accepts an order without asking for the day; the day is set in the app. Older app builds keep working: the order is accepted without a day.
- Fast delivery is unchanged: its price and time by the owner's settings, and the team can set the time.
