# أزهار فلوريستا — Admin Audit (Baianati Platform)

Read by Baianati on 21 Dec 2026 from the shop admin (florista.baianati.com/admin), including the values inside every settings form. **This file is the source of truth for how the shop is set up and used today.** Read-only: nothing was saved, switched or submitted. No customer names, phones or addresses in this file.

**Headline: the shop has never received an order on Baianati Platform** (0 orders, all time). Every "used" answer below therefore comes from the settings; no channel is proven by order data.

## Shop
- Store type: product store · channel: florista · theme: default · admin account name "florista flower"
- Store / branch location (delivery start point): "GVH8+GV9, Irbid, Jordan" (plus code), map pin at 32.529470, 35.867269 (Irbid, Al-Yousefi roundabout area, as on the storefront). The same pin is stored in Delivery management and Contact info
- Contact: phone and WhatsApp 0797359626 (wa.me/9620797359626, also the floating WhatsApp button, ON) · second phone 0777388085 · florista@gmail.com · instagram.com/flo_rista1 · facebook.com/share/1YTXqjhrxE/ · address "GVH8+GV9, Irbid, Jordan"
- Navbar phone field holds **0797356926** (digits "56926" vs "59626" in every other field): very likely a typo of 0797359626
- Site title: "أزهار فلوريستا" / "Florista Flowers"; tagline "للمناسبات والزهور" / "Events & Flowers"
- Template leftover: navbar logo text "إيجار الموقع" / "Website Rent" (shown only when the logo image is removed; it is not)

## Ordering channels
| Channel | How it works today |
| --- | --- |
| Home delivery | ON (Delivery management and Checkout options). Priced by 3 driving-distance bands, flat fee per band (below). No delivery orders exist |
| Pickup from the branch | ON (always available on the platform), no fee. No pickup orders exist |
| Table QR at sales units | Not used: no orders, so no table names or numbers. Settings still carry table-session options (call the waiter ON, per-person fee switch ON at 0.00) |
| Car / street sales unit | Not used: no orders |

## Delivery pricing (Delivery management)
- Home delivery: **ON** ("Home delivery available" checked)
- Start point: the store location above (GVH8+GV9, Irbid; 32.529470, 35.867269). Distance = Google driving distance; arrival time = Google driving time + prep time
- Bands (3, none overlapping):

| From km | To km | Price per km (JOD) | Fixed fee for band | Status |
| --- | --- | --- | --- | --- |
| 0 | 6 | 0 | on, 2 JOD | Delivery available |
| 6 | 10 | 0 | on, 3 JOD | Delivery available |
| 10 | 150 | 0 | on, 5 JOD | Delivery available |

- Beyond the last band (over 150 km): outside every band, so checkout is blocked
- How the fee is charged: **flat fee for the whole band** ("Flat fee?" checked on all three, price per km 0). Example: 8 km pays 3 JOD; 40 km pays 5 JOD

## Checkout options
| Option | State |
| --- | --- |
| Card payment | ON in settings, but **no gateway configured** ("No payment gateway is configured yet"); Payment gateway form empty (PayTabs selected by default, no profile ID or keys). Customers see it as not available |
| Visa on delivery / pickup | **OFF** |
| Cash on delivery / pickup | ON |
| Home delivery | ON |
| Per-person fee for QR orders | Switch ON, **charge 0.00** per person (so no fee is added; the head-count pop-up may still be asked on QR sessions) |
| QR order pop-up text | All four fields empty (title and message, AR and EN); checkout explanation AR and EN empty |
| Checkout and order-page labels | All empty, so platform defaults are used (Checkout & Orders and Labels tabs) |

## Customer sign-in
- Name + phone + one-time code by WhatsApp; the account is created automatically, stored as phone.<number>.<hash>@tenant-17.local (seen on the 2 customer records). 2 customers, 0 orders each

## CliQ
- **ON** · Alias: **MZY87 / AHLI BANK** · Account holder name: **MAHMOUD Zaki Yousef Okasha** (full value of the field)
- Flow (platform): customer uploads the receipt; admin enters the reference and approves, or rejects with a reason. 0 CliQ payments so far

## Storefront settings
- Brand colours: primary **#8f2481** (plum), secondary **#f59ed5** (light pink), not the platform defaults
- Call the waiter: **ON**
- QR welcome pop-up: **OFF** (title "أهلاً بك" / "Welcome", button "متابعة" / "Continue", the platform defaults)
- Floating WhatsApp button: ON
- Navbar: Home / Products / Contact (AR "الرئيسية / المنتجات / اتصل بنا"); "Our Branches" link ON with default texts; no branches content filled
- Home layout: section order categories, about, products (all three shown)
- Other content tabs filled: site title and tagline, footer links and social links, terms and privacy (Florista's own text, AR and EN), about page features (fresh daily flowers, fast and safe delivery, custom floral design, easy payment options) and one stat "50+"; about page image is a stock Unsplash restaurant photo. Search page title default. Menu page, contact page copy, homepage about texts: empty (platform defaults)

## Orders and operations
- Number of orders and since when: **0, ever** (Store Orders, Order Management, Sales → Orders and the all-time sales report since 2020 all empty) · last 30 days: 0 orders, 0.00 JOD
- Channels seen in real orders: none
- Statuses used: none in use. Available: Pending (new order), Confirmed, Processing (Preparing), Ready, On the way, Completed, Cancelled
- Live operations screen ("Process Management"): Live, "Accepting orders" switch on, sound bell; 0 active orders, 0 call-waiter requests
- Order detail (one order of each type opened): **not possible, no orders exist** (delivery, pickup, table and car all have none)
- Orders list: filter by status, customer and table; export CSV and Excel; import; create by hand. Notifications: 0

## Catalog
- 371 products in the admin: **365 active, 6 disabled**; all type "simple"; no cost price, no prep time, no customizable options (option types used: none); stock 10000 or 1000. 97 rows have a sale price of 4.000 JOD
- 10 categories, all visible in the menu, positions 1–10: Floral-adorned bag (36), Graduation Bouquets (15), Flower boxes (62), Bridal Bouquet (27), Straw basket (99), Car Accessories (14), Flower vase (44), Red rose (39), Newborn baby flower arrangements (25), Floral Opening Ceremony Stand (6). No hidden category
- Export: source/products.xlsx (373 rows; 6 without a category). Filters management: 6 platform filters, all inactive

## Other modules
- Coupons: none · Reviews: order reviews ON on the storefront, 0 reviews · Banners: 0 · Contact messages: 8 listed (counter shows 6), **all spam** ("SCAM SERVICE" links, Nov–Dec 2026) · Reports: sales, customers, products available, all at 0 · Dashboard: about 335 visitors in the last 30 days

## Not visible in this shop admin
- Sales units and tables (platform level): none seen; no table codes exist because there are no orders
- WhatsApp sender for sign-in codes: platform level
- QR link format: /?table=…&source=qr, 30-minute table session
