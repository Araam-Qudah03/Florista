# أزهار فلوريستا (Florista Flowers): Home Page Storyboard

Prepared by Baianati, 21 Dec 2026 (Step 4). Look and motion: `docs/DESIGN.md`. Prototype: `prototype/index.html`. Story data: `data/scenes.json`.

> **The final scenes, videos, timings and motion come ready in the external UI package** (`incoming-ui/`, see CLAUDE.md, "External home-page UI"). This storyboard is the stand-in until then: the page already renders it from `data/scenes.json` with poster images from `assets/`. When the package arrives it is mapped into the same file, and every button below keeps pointing at real items, categories and channels.

## How the page works
The home page is one long scroll over a **sticky full-screen stage**. Each scene shows a photo (later a scroll-scrubbed clip), and the next one **cross-fades** in. A **text panel** slides in for each scene. A thin **pink progress bar** under the header shows how far the story has gone. After scene 6 the page releases into a short **occasions teaser** and the footer. The menu, the item sheet, the cart bar and the checkout are **separate pages** with Baianati Platform's UX (`menu.html`, `checkout.html`); the story only links to them and shares the same cart.

Structure, engine and pacing follow `baianati-reference/jolion` (Step 2 / 2b). Brand, copy and photos are Florista's own.

### Scroll budget
One beat = 29 % of the screen height of scrolling (`beat_vh` in `scenes.json`).

| Scene | Layout | Theme | Beats | Text panel visible (beats from scene start) |
|---|---|---|---|---|
| 1 Welcome | hero | dark | 0 – 7 | −1 – 4 |
| 2 Fresh every morning | caption | dark | 7 – 14 | 2 – 5.5 |
| 3 For every occasion | occasions | studio | 14 – 23 | 0 – 8 |
| 4 The bride's bouquet | item | studio | 23 – 30 | 1 – 6.5 |
| 5 The bride's car | feature | studio | 30 – 37 | 1 – 6.5 |
| 6 Order your way | channels | dark | 37 – 43 | 1 – end |
| → Occasions teaser, footer | normal page | | after 43 | |

Header (always on top): wordmark · nav (Home, Menu, How to order) · AR/EN · call · cart with count · **Order now** · progress bar.

### Copy rules
- Arabic first (RTL), English second.
- Only facts from the sources: product names, descriptions and prices from `data/menu.json`; channels, fees and payments from `source/admin-audit.md` / `docs/BRIEF.md`; brand lines from the shop's own about page and Instagram. No stats, no "best in Irbid", no prep times (all 0).
- Lines reused from the shop: «بصمتنا بكل باقة», «ورود طازجة يومياً», «تنسيق خاص لكل مناسبة», «يوجد خدمة توصيل 🚗», «للمناسبات والزهور».

### Why there is no "build your bouquet" scene
No product has options (BRIEF §3: no sizes, colours, add-ons or card message; the note field is the only per-item input). A builder would have to invent choices, which the rules forbid. Scene 3 lets the guest **choose the occasion** instead (the 10 real categories), and scenes 4–5 show **real named items** with their real prices.

---

## Scene 1: Welcome (dark)
**Poster:** `bouquet.jpg` (the shop's pink-and-white bouquet in lilac wrap, from `assets/banners/about-hero.jpg`), slow push-in.

**Panel (start side, large):**
- AR: title «أزهار فلوريستا», accent «بصمتنا بكل باقة» · text «تنسيق ورد طبيعي وصناعي في إربد، لكل مناسبة. توصيل أو استلام من المحل.»
- EN: title "Florista Flowers", accent "Our touch in every bouquet." · text "Fresh and artificial flower arrangements in Irbid, for every occasion. Delivery or pickup from the shop."
- Cue: «↓ انزل وابدأ القصة» / "↓ Scroll to start"

| Button | Goes to |
|---|---|
| «اطلب الآن» / "Order now" (primary) | Opens the **channel sheet** (delivery / pickup) → then `menu.html` |
| «شوف المنيو» / "See the menu" (outline) | `menu.html` |

## Scene 2: Fresh every morning (dark)
**Poster:** `flower-wall.jpg` (buckets of roses in the shop, from `assets/banners/footer-bg.jpg`), push.

**Panel (caption, lower start side):**
- AR: «ورود طازجة يومياً» · «نختار الورد كل صباح لتبقى باقتك نضرة وتدوم أطول.»
- EN: "Fresh flowers, every day" · "We choose our flowers every morning, so your bouquet stays fresh for longer."

No buttons (a breathing scene).

## Scene 3: For every occasion (studio, light)
**Media:** none in the stand-in (a cream watercolour wash). The UI package may add a clip.

**Panel (full width):** title «لكل مناسبة تنسيق» / "An arrangement for every occasion" · text «تنسيقات مصممة بذوق لتناسب مناسبتك وتعبّر عن مشاعرك.» / "Arranged with care to suit your occasion and say what you feel."

Ten occasion tiles, the shop's own categories in its home-page order (`home_sort`), each with its category photo:

| Tile (AR / EN) | Category id | Goes to |
|---|---|---|
| سلة قش ورد / Straw Flower Baskets | 141 | `menu.html#cat-141` |
| بوكسات ورد / Flower Boxes | 139 | `menu.html#cat-139` |
| فازة ورد / Flower Vases | 143 | `menu.html#cat-143` |
| ورد أحمر / Red Roses | 144 | `menu.html#cat-144` |
| شنطة ورد / Flower Bags | 137 | `menu.html#cat-137` |
| مسكة عروس / Bridal Bouquets | 140 | `menu.html#cat-140` |
| تنسيقات بيبي / Newborn Arrangements | 145 | `menu.html#cat-145` |
| باقات تخرج / Graduation Bouquets | 138 | `menu.html#cat-138` |
| زينة سيارات / Car Decoration | 142 | `menu.html#cat-142` |
| ستاند افتتاح / Opening Stands | 146 | `menu.html#cat-146` |

## Scene 4: The bride's bouquet (studio, light)
**Poster:** product photo of **#3024 «سحر البيوني الطبيعي» / "Natural Peony Magic"** (Bridal Bouquets, 40.00 JOD), float.

**Panel (start side):** the item's real name, description and price from `menu.json`:
- AR: «مسكة عروس من ورد البيوني الطبيعي مع أوكاليبتوس طبيعي، بتشطيب أنيق من شريط دانتيل…» (full text from the menu)
- EN: "Fresh Peony Bridal Bouquet with Fresh Eucalyptus, elegantly finished with a lace ribbon…"
- Price tag 40.00 د.أ · quantity − 1 +

| Button | Goes to |
|---|---|
| «أضف للسلة» / "Add to cart" (primary) | Adds #3024 × quantity to the shared cart; toast «تم إضافة المنتج إلى السلة!»; cart bar appears |
| «كل مسكات العروس» / "All bridal bouquets" (outline) | `menu.html#cat-140` |

## Scene 5: The bride's car (studio, light)
**Poster:** product photo of **#3106 «زينة سيارة العروس بتنسيق ورد انسيابي»** (Car Decoration, 250.00 JOD), float.

**Panel:**
- AR: «زينة سيارة العروس» · «من سحبة جوري وبيبي بريث ناعمة، لحد زينة كاملة بالورد من مقدمة السيارة لمؤخرتها.»
- EN: "The bride's car" · "From a soft garland of roses and baby's breath to a full floral design from the front of the car to the back."
(Both lines summarise the real items #3101 and #3106.)

| Button | Goes to |
|---|---|
| «سحبة الجوري والبيبي بريث» / "Rose & baby's breath garland" (primary) | Opens the **item sheet** of #3101 (50.00 JOD) |
| «كل زينة السيارات» / "All car decorations" (outline) | `menu.html#cat-142` |

## Scene 6: Order your way (dark)
**Poster:** the straw-basket category photo (the shop front with a basket of roses), push.

**Panel:** title «اطلب على طريقتك» / "Order your way" · text «يوجد خدمة توصيل 🚗 · الدفع نقداً عند الاستلام أو عبر CliQ.» / "We deliver 🚗 · Pay cash on delivery or by CliQ." Channel cards from the shop's live settings (`source/admin-audit.md`):

| Card (AR / EN) | Line under it | Goes to |
|---|---|---|
| «توصيل للبيت» / "Home delivery" | «الرسوم حسب المسافة: من 2 د.أ» / "Fee by distance: from 2 JOD" (bands 0–6 km 2 JOD, 6–10 km 3 JOD, 10–150 km 5 JOD) | Sets channel = delivery (preselected at checkout) → `menu.html` |
| «استلام من المحل» / "Pickup from the shop" | «بدون رسوم توصيل · إربد، دوار اليوسفي» / "No delivery fee · Irbid, Al-Yousefi roundabout" | Sets channel = pickup → `menu.html` |
| «على طاولتك» / "At your table" | Only inside a QR table session (`?table=…&source=qr`): shows the table and goes to the menu | The shop has no sales units today (admin-audit: table QR and car units not used), so the card is hidden otherwise |

Street (car) sales units never show on the home page; the checkout asks for car type and colour only inside a street-unit session (parity).

---

## After the story
- **Occasions teaser:** title «تسوّق حسب المناسبة» / "Shop by occasion", the 10 category circles (→ `menu.html#cat-<id>`) and «شوف المنيو كامل» / "See the whole menu".
- **Footer:** wordmark, tagline «للمناسبات والزهور» / "Events & Flowers", address (Irbid, Al-Yousefi roundabout), both phones, email, Instagram, Facebook, WhatsApp; floating WhatsApp button (ON in the admin).
- **Ordering:** menu, item sheet, cart bar and checkout keep Baianati Platform's UX on their own pages (`DESIGN.md` §5); items added in the story go into the same cart.
