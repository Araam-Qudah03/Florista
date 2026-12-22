# أزهار فلوريستا (Florista Flowers): Design System

Prepared by Baianati, 21 Dec 2026 (Step 4). Taken from the shop's logo (`assets/brand/logo.jpg`, `assets/banners/contact-hero.jpg`), its product photography (`assets/products/`, `assets/categories/`) and its Instagram (@flo_rista1, read in Step 3). Not taken from the platform admin colours (#8f2481 / #f59ed5, BRIEF §8.2) and not from JO LION. Used by `prototype/` now and by the Laravel storefront (Tailwind tokens) later.

## 1. Brand cues (what we build on)
| Cue | Where it comes from | How the site uses it |
|---|---|---|
| Wordmark **Flò.Rista** in a pink high-contrast serif | Logo sticker, `contact-hero.jpg`, the shop sign in every product photo | Header and footer logo. Cut from `contact-hero.jpg` as a clean transparent PNG (`prototype/img/brand/wordmark-*.png`), recoloured to the brand pink and to white. No phone numbers, no grey corners (BRIEF §8.2) |
| Line emblem (a figure / flower in a circle) | Top of the logo | Favicon and app icon; small mark on the QR pop-up (`emblem-*.png`, `favicon.png`) |
| Pink + sage watercolour on white | Logo disc and `contact-hero.jpg` | Pink for brand and action, sage for calm accents, soft "wash" gradients behind light sections |
| Cream shop front, white marble counter, daylight | Every product and category photo | Light pages (cream), photos shown **as shot** (cover, rounded), never cut out or blended: the shop front is part of the brand |
| Pink and white wraps, ribbons, scattered petals | Photos, Instagram | Thin ribbon-like dividers, pill shapes, a petal-shaped tag for prices on the home page |
| Voice: warm, short, a little Jordanian | Instagram («بصمتنا بكل باقة», «اقرب مكان للورد والقلب», «يوجد خدمة توصيل 🚗») and the about page | Headlines reuse the shop's own lines; body copy plain Arabic; no invented claims |

## 2. Colour
| Token | Hex | Use | Contrast |
|---|---|---|---|
| `rose` | **#E8507A** | The logo pink: wordmark, emblem, large display accents (≥ 24 px), icons, progress bar, focus ring, active tab ring | 3.4:1 on `cream`, so never for body text |
| `rose-deep` | **#B8345C** | Primary buttons (white text), prices and links on light | White on it 5.7:1 · on `cream` 5.3:1 |
| `rose-ink` | #A12C51 | Pressed / hover of primary, error-free emphasis | White on it 7.0:1 |
| `petal` | #F0B8BC | Watercolour petal: tags, selected tint, soft fills | `ink` on it 8.7:1 |
| `blush` | #FBEDEE | Light pink surface: cart bar capsule, notes, item-sheet photo frame | `ink` on it 13:1 |
| `sage` | #839E7B | Leaves: decorative lines, icons, dots (never text on light: 2.8:1) | |
| `sage-deep` | **#55704F** | Secondary accent text, "free" labels, success | On `cream` 5.2:1 · white on it 5.5:1 |
| `mist` | #BBCBC1 | Watercolour wash: borders of calm cards, gradient stops | |
| `ink` | **#2B2627** | Main text | On `cream` 14:1 |
| `stone` | #6B6264 | Secondary text | On `cream` 5.5:1, on white 5.9:1 |
| `cream` | **#FBF7F2** | Page background (the shop front) | |
| `white` | #FFFFFF | Cards, sheets | |
| `dusk` | #2A2226 | Story stage behind photo scenes, footer | `cream` on it 14.5:1 |
| `line` | rgba(43,38,39,.12) | Hairlines and card borders on light | |

Rules: pink is **brand and action**. Buttons use `rose-deep` with white text; the lighter logo `rose` is kept for the logo, large display words and lines, because white on it is only 3.6:1. Sage is the quiet second colour and is never a button fill except "free" / success marks. The admin colours plum #8f2481 and light pink #f59ed5 are not used (BRIEF §8.2).

## 3. Type
Free Google Fonts, self-hosted in the Laravel build. The platform's paid Loew Next Arabic is dropped (BRIEF §8.2).

| Role | Arabic | Latin | Why |
|---|---|---|---|
| Display (titles, product names on the home page, prices in the story) | **Amiri** 700 (400 for long lines) | **Playfair Display** 600 (italic for accents) | High-contrast serifs like the Flò.Rista wordmark; Amiri is a classic Naskh with the same thick–thin rhythm |
| Text / UI | **Tajawal** 400 / 500 / 700 | Tajawal (its Latin) | Already used by the shop's storefront; clear on phones; one family for both scripts |

Arabic is the default (`dir="rtl"`, `lang="ar"`); English switches the whole page (`dir="ltr"`). Arabic is never letter-spaced; Latin display is set in sentence case (no caps lock, it is a florist, not a burger bar). Western digits in prices in both languages, as the shop does today ("40.00 د.أ" / "40.00 JOD").

### Type scale (mobile → desktop, `clamp`)
| Token | Size | Line height | Use |
|---|---|---|---|
| `display-xl` | clamp(44px, 8vw, 104px) | 1.05 (AR 1.3) | Scene 1 title |
| `display-l` | clamp(36px, 5.4vw, 72px) | 1.08 (AR 1.35) | Scene titles |
| `display-m` | clamp(28px, 3.4vw, 46px) | 1.15 (AR 1.4) | Page titles, item-sheet name |
| `title` | 20px | 1.3 | Section titles on ordering pages (Tajawal 700) |
| `body-l` | clamp(17px, 1.2vw, 20px) | 1.65 | Scene text |
| `body` | 16px | 1.6 | UI text, descriptions |
| `small` | 13px | 1.5 | Hints, counts, legal |
| `price` | Tajawal 700, 17–20px (lists) · Playfair/Amiri 28–34px (story) | 1 | Prices |

Amiri sits low and tall; Arabic display lines get the larger line height above.

## 4. Spacing, radius, shadow
- 4 px grid: 4 · 8 · 12 · 16 · 24 · 32 · 48 · 64 · 96.
- Gutter 20 px on phones, 6 % on desktop. Ordering pages max 1180 px (menu grid and checkout).
- Radius: buttons **999 px** (pill, like ribbons and the round sticker), cards **22 px**, sheets **26 px** (top corners on phones), inputs 14 px, photos inside cards 16 px.
- Shadow on light: `0 12px 32px rgba(43,38,39,.08)`; sheets `0 24px 60px rgba(43,38,39,.18)`. No hard borders on cards: a 1 px `line` border plus the soft shadow.
- Petal divider: a soft wavy SVG edge in `cream` between the story and the next section (replaces JO LION's saw-tooth).

## 5. Components
### Buttons
| Type | Look | Use |
|---|---|---|
| Primary | `rose-deep` fill, white Tajawal 700, 52 px (44 px min), pill | Order now, Add to cart, Continue, Confirm and pay |
| Outline | 1.5 px border in `ink` (light) / white (dark), transparent | See the menu, secondary actions |
| Soft | `blush` fill, `rose-deep` text | Note "Add a note", call chooser rows |
| Ghost / icon | no border, 44 × 44 px hit area | Cart, language, call, close, − / + |
| Disabled | 40 % opacity | Card payment, out-of-range delivery |
Hover: primary → `rose-ink`; outline → filled `ink` with `cream` text · Press: scale .97 · Focus: 3 px `rose` ring, 2 px offset.

### Ordering screens: Baianati Platform's UX in Florista's look
The menu, item sheet, cart bar and checkout keep the platform's layout and behaviour (`baianati-reference/platform-ux.md`, `source/platform-pages/menu.*.html`, `checkout.*.html`); only colours, type, radius, imagery and (since 2026-12-22) the menu's presentation change: a hero at the top and a card grid in place of list rows, with the same sections, tabs, actions and behaviour. Pages are light (`cream`) under a light glass header.

#### Header
64 px, `cream` at 90 % with blur and a hairline. Wordmark logo (30 px tall) on the start side · nav (Home, Menu, How to order) on desktop · AR/EN · call (opens the platform's two-number chooser «اختر رقماً للاتصال») · cart with count bubble (`rose-deep`) · on the home page "Order now". On the story the header turns transparent with white logo and icons over dark scenes, and gets a 2 px `rose` progress bar.

#### Menu hero (menu page)
Layout from the 2026-12-22 menu reference. Start side: a short `rose-deep` eyebrow with a hairline («المنيو / Menu»), the page title in display type (`d-l`: «قائمة المنتجات / Product list»), the existing subtitle in the `kicker` style (`rose-deep`), then the search field (white, 16 px radius, soft shadow). End side: a large bouquet photo (`img/scene/menu-hero.webp`, from the bouquet scene poster) that fades into the cream page through a radial mask. Phones: title block and photo side by side (photo 42 % wide), search full width underneath. Desktop: photo up to 440 px.

#### Category tab bar (menu page)
Sticky under the header (and the table bar in a QR session). Rounded pills 44 px tall: a 34 px round category photo + name; «الكل / All» first with a letter disc. Inactive: white, `line` border (`petal` on hover). Active: `ink` fill, `cream` text, soft shadow, 2 px `rose` ring round the photo. Scroll-spy and tab taps exactly as the platform (see BRIEF §8.5). Arrows 40 px on desktop only.

#### Menu section
Title (display type, 24–30 px) · count of orderable items in `stone` («33 منتجاً» / "33 items") · chevron to collapse. Unavailable items in a closed group at the end («منتج واحد غير متوفر حالياً»), shown in the same grid. None are unavailable today.

#### Menu card (item card)
Grid of cards: 2 columns on phones, 3 from 700 px, 4 from 1040 px. Photo 4:5 with an arched top (full round top, 22 px bottom corners), `cover`, soft shadow; on hover it lifts 3 px and the photo zooms 4 %. On the photo: the item's place in its section as a small `cream` pill («01», Playfair) on the start corner, and the round **+** (40 px, `rose-deep`, white, soft shadow) on the end corner. After the first add the + becomes the inline stepper (`ink` pill: − n +) in the same place. Under the photo: name (15–17 px, 700), up to two lines of description in `stone` (most items have none), price (Tajawal 700, `rose-deep`) with the regular price struck through in `stone` when there is a sale price. Tapping the card opens the item sheet; the card counts only the plain line of the item (no note), as the platform does.

#### Item sheet
White. Bottom sheet on phones, centred 560 px dialog on desktop. Photo on `blush` (contain, so the whole arrangement shows) with a round close button; name (display-m); description (line breaks kept: the named items list their flowers line by line); price with strike-through regular price; prep time only when above 0 (all are 0 today, so it never shows); «أي طلبات خاصة؟ — إضافة ملاحظة» opens the note box (250 characters, counter, Save). Footer: quantity stepper + full-width **«إضافة الصنف • total»**. No option groups today; the sheet still renders them if the admin adds options later.

#### Cart bar
Fixed at the bottom of the menu and home pages while the cart has items: `rose-deep` pill (max 620 px), white «عرض السلة / View cart» with a bag icon on the start side; a white capsule with the count and the total on the end side; slides up 0.25 s; opens the checkout. The WhatsApp button and the toast move up above it.

#### Checkout
Step bar (1 سلة التسوق → 2 التأكيد والدفع); the platform's hidden third step «الدفع» belongs to the card gateway, which the shop does not have, so it does not show. Cart lines (photo, name, note, unit price with strike-through, stepper, delete) and a summary card (subtotal, coupon, product discounts, shipping, estimated time, amount due). Sign-in sheet (name, phone, «إرسال الرمز», code). Step 2: delivery-method cards (توصيل سريع / استلام من الفرع; a table or car unit only inside a QR session), the address row and sheet, car fields for street units, order notes, coupon, payment cards (online card "not available", cash, CliQ with alias and receipt). Desktop: summary in a sticky 360 px side column.

### Story components (home page)
- **Occasion grid** (scene 3): the 10 categories as portrait photo tiles (3:4, 18 px radius) with the name on a cream label; tap → `menu.html#cat-<id>`. Two columns on phones (horizontal scroll strip), five on desktop.
- **Featured item** (scenes 4–5): photo in a rounded frame on the end side, panel on the start side with name, description lines, a petal-shaped price tag, quantity stepper and "Add to cart".
- **Channel card** (scene 6): icon (car / shop bag), title, one line of terms, arrow. Selected: `rose` border. A table card appears only inside a QR table session.

### Toast
Bottom centre, `ink` on white with a `rose` dot, 2.4 s, slides up 16 px; above the cart bar when it shows. After adding: «تم إضافة المنتج إلى السلة!» (platform wording).

## 6. Motion
Library: **GSAP + ScrollTrigger** for the scroll story only (storefront also uses Alpine for state). Dialogs and sheets animate with **CSS only** (JO LION lesson: GSAP re-inserts a `<dialog>` and drops it out of the top layer).

### Story stage (until the UI package defines its own motion)
- Sticky stage, 100 svh; scroll length in beats (1 beat = 29 % of the viewport height), per scene from `data/scenes.json`.
- **Video scrub** (when a package brings clips): `currentTime` follows scene progress between the scene's `start` and `end`, rounded to 1/24 s; scroll lerp 0.38; one pending seek at a time.
- **Cross-fade:** next scene fades in over 0.6 beat around its start.
- **Text panel:** opacity 0→1 and `y` 40→0 px, out reversed; window from `panel.in/out`.
- **Backdrop:** photo scenes (`dark`) sit on `dusk` with a soft dark gradient on the text side; light scenes (`studio`) ease the stage to `cream`. The header follows (white on dark, ink on light).
- **Poster motion while there is no video:** `push` (slow zoom 1.04→1.14 with a small pan), `float` (rise and grow), `tilt` (float with a small turn).
- **Progress bar:** 2 px `rose`, width = story progress.

### UI motion
| Element | Duration | Easing |
|---|---|---|
| Buttons, tabs | 150 ms | ease-out |
| Sheet / dialog in (CSS `sheet-in`) | 320 ms, slide 24 px + fade | cubic-bezier(.22,1,.36,1) |
| Section collapse | 280 ms (grid rows) | ease |
| Cart bar in | 250 ms | ease |
| Cart count bump | 300 ms, scale 1→1.25→1 | `back.out(3)` (GSAP, not on a dialog) |

## 7. Performance and fallbacks
- Web clips from the UI package: H.264, ≤ 1280 px (≤ 2.5 MB) and a 720 px phone file (≤ 1.2 MB), keyframe every ~6 frames, no audio, poster = first frame. Loaded whole as Blob URLs (scrubbing works on servers without HTTP Range).
- **Still mode** (posters, same panels, no video, no pinning) for `prefers-reduced-motion`, Save-Data or 2G/3G, `deviceMemory ≤ 2` or `hardwareConcurrency ≤ 2`, `?static`, or a clip that fails to load.
- Images: product photos 440 px WebP in the prototype (originals 768–1086 px stay in `assets/`); `loading="lazy"` on every menu photo (336 rows on one page); scene-1 poster ≤ 150 KB with `fetchpriority="high"`.
- Scene text is real HTML, never baked into video.

## 8. Accessibility
- All text pairs above meet WCAG AA (body ≥ 4.5:1, large ≥ 3:1).
- Targets ≥ 44 × 44 px (the 36 px stepper buttons sit in a 40 px pill with spacing); visible focus rings; dialogs are native `<dialog>` (focus trap, Esc closes).
- "Skip the story" link to the menu; `lang` and `dir` follow the language switch.
- Decorative photos have empty `alt` in lists (the name is next to them); the item sheet photo has the item name.
