# أزهار فلوريستا — Migration Log

## Step 1 — project folder set up

- Shop: أزهار فلوريستا (short name: florista)
- Current store: https://florista.baianati.com
- Instagram: https://www.instagram.com/flo_rista1
- Date: 2026-12-21

What was done:
- Copied baianati-reference/ from the Desktop into this folder (read-only).
- Created CLAUDE.md and .gitignore from the reference templates.
- Created source/, incoming-ui/ and docs/; created source/admin-audit.md from the template.
- Filled in the shop name, short name and Instagram link in CLAUDE.md and source/admin-audit.md.

Tools (all were already installed; winget installed nothing):
- Git for Windows 2.56.0.windows.4
- Node.js v26.13.0 (npm 11.20.0)
- Python 3.9.13 (Anaconda)
- winget v1.30.320

---

## Step 2 — Admin audit

**Date:** 2026-12-21 (done after the Step 3 entry below was written; Step 3 ran first with an empty audit)

### Prompt (in full)

> Step 2: the admin audit. Read CLAUDE.md first, then baianati-reference/jolion/source/admin-audit.md as the model of a complete audit.
>
> 1. Install Playwright with its Chromium browser if it is missing. Open a visible browser window at the shop's admin (the store link in CLAUDE.md + /admin) and tell me in Arabic to sign in myself in that window. Never ask me for the password and never type it yourself. Wait until I say I signed in.
> 2. Read the admin yourself, read-only: open every page in the order of the sections in source/admin-audit.md, open every settings form, and read the values inside the fields (inputs, toggles, selects), not only the page text. This includes every delivery band, the checkout options and pop-up texts, CliQ (copy the full account holder name), call the waiter, the store's map pin, and the live operations screen.
> 3. Read the orders, not only the settings: which channels are really used, and open one order of each type (delivery, pickup, table, car). Take the table codes and the highest table numbers from real orders.
> 4. Never click save, submit, delete, accept, cancel or any switch: only navigate, open and read.
> 5. Export the products to Excel from the admin's products page and save the file as source/products.xlsx.
> 6. Fill source/admin-audit.md from what you read: replace every <...>, write "OFF" or "not used" where that is the answer, and never guess. Leave out customer names, phones and addresses. Close the browser when you finish.
> 7. Give me a short Arabic summary of what the shop uses (channels, delivery bands, payments, sign-in), and add the Step 2 entry to docs/MIGRATION-LOG.md.

### What was produced
- `source/admin-audit.md`: filled from 25 admin pages, with the values of every settings field (delivery bands, checkout switches, pop-up texts, CliQ, storefront settings, map pin, live screen).
- `source/products.xlsx`: the admin's own product export (Products → Export → XLSX → Download), 373 rows.

### Key findings
- **0 orders ever** (store orders, order board, Sales → Orders and the all-time sales report are all empty). 2 customers, 0 orders each. So no channel is proven by order data, no order detail could be opened, and there are no table codes.
- Delivery ON, 3 bands with a flat fee each: 0–6 km 2 JOD, 6–10 km 3 JOD, 10–150 km 5 JOD.
- Payments: cash ON, CliQ ON (alias MZY87 / AHLI BANK, full holder name copied), card ON but no gateway, Visa on delivery OFF.
- Call the waiter ON; QR per-person fee switch ON at 0.00; QR pop-up texts empty; welcome pop-up OFF.
- 371 products (365 active, 6 disabled), 10 visible categories, no options, no prep times.
- Navbar phone 0797356926 differs from every other phone field (0797359626): likely a typo. Navbar logo text "Website Rent" is a template leftover.
- 8 contact submissions, all spam.

### How it was done
- Playwright 1.66.1 for Node, installed in the session scratchpad with npm (pip could not find a Python wheel for Anaconda Python 3.9).
- Playwright's bundled Chromium could not be started on this machine (`spawn UNKNOWN` / "Permission denied" on chrome.exe); the visible window was opened with the installed **Microsoft Edge** instead (`channel: 'msedge'`) and a remote-debugging port.
- The user signed in themself in that window. Scripts then connected over CDP and only navigated (GET) and read page text plus every input, checkbox, select and textarea value. The only click was the products Export → Download (a file download; nothing saved on the shop). Product status counts came from the admin grid's own JSON (GET).
- The browser was closed at the end.

### Problems and fixes
| Problem | Fix |
|---|---|
| `pip install playwright` found no distribution for Python 3.9 | Used Playwright for Node (Node 26 already installed) |
| Bundled Chromium blocked from starting | Drove the installed Edge through Playwright |
| No orders, so step 3 (one order per type, table codes) could not be done | Recorded as "not possible, no orders exist" in the audit; channels marked "not used" by orders and "ON" by settings |
| Export has 373 rows, admin list shows 371 | Both recorded; the admin grid count (365 active + 6 disabled) is the reference |
| Contact counter shows 6, list shows 8 | Both recorded; all are spam |

### For the next shop's migration
- Do the admin audit **before** discovery (Step 3); here the order was reversed and BRIEF.md now has provisional points to correct against the audit.
- Check the order count first: a shop with no orders changes what "parity" means (settings only, no channel proven by use).
- On Windows, expect Playwright's bundled Chromium to be blocked; use `channel: 'msedge'`.
- Read checkbox values next to their hidden "0" fields: the hidden input always says 0, the checkbox holds the real state.
- Compare every phone field with the others; small digit swaps happen.

---

## Step 3 — Discovery and data pull

**Date:** 2026-12-21

### Prompt (in full)

> Step 3: discovery and data pull. Read CLAUDE.md, everything in source/, baianati-reference/platform-features.md, and the Step 1 and Step 1.5 entries in baianati-reference/jolion/docs/MIGRATION-LOG.md first.
>
> 1. Read every page of the shop's current storefront (the store link in CLAUDE.md), in Arabic and in English: /home, /menu, /about, /contact, /checkout. GET requests only; use curl if a web fetch fails. Save the content pages (about, contact, terms, privacy) in both languages into source/platform-pages/. Open the shop's Instagram page (the link in CLAUDE.md) in a visible browser window and read the bio, highlights and recent posts for the brand's look, colours and wording; if Instagram asks for a sign-in, ask me to sign in myself in that window. Never like, follow, comment or message there.
> 2. The /menu page embeds the full catalogue as JSON: use it as the main source, and check it against source/products.xlsx. Look for products that are orderable but not listed on the menu, hidden categories, and meal prices that do not match their sandwich prices.
> 3. Download the logo, banners, category images and every product image into assets/.
> 4. Write data/menu.json in the same format as baianati-reference/jolion/data/menu.json (categories, products in several categories, Arabic and English names and descriptions, prices, prep time, options and values with prices, image paths, availability). Record every edit you make in a changes list with from / to / why. Never change a price.
> 5. Write docs/BRIEF.md following the structure of baianati-reference/jolion/docs/BRIEF.md: brand (measure the colours from the logo; the admin colour is often the platform default #F47B3F), pages, menu, the ordering flow, the shop's channels, delivery pricing, payments and sign-in from admin-audit.md, template leftovers found in either language, what exists but is not used, and the section "Parity rules and decisions" (from / to / why).
> 6. Add the Step 3 entry to docs/MIGRATION-LOG.md.
>
> Do not start building the site yet.

### What was produced
- `source/platform-pages/`: home, menu, about, contact, checkout, terms, privacy as `<page>.<ar|en>.html`, plus `.txt` text of about, contact, terms and privacy in both languages.
- `assets/`: logo (1600 × 1554 JPEG), 5 banner/background photos, 10 category images, 364 product images (`{id}.webp`); `assets/MANIFEST.json` maps every file to its CDN URL, size, use and byte-identical twins.
- `data/menu.json`: 10 categories (+ the emptied platform "More items" section), 365 products (336 listed, 29 hidden), JO LION format. Prices untouched; every other edit in a `changes` array (from / to / why); data warnings in `flags`.
- `docs/BRIEF.md`: brand (colours measured from the logo), pages, menu, ordering flow, channels, delivery, payments, sign-in, unused features, assets, data check, template leftovers, "Parity rules and decisions".

### How it was done
- curl with a cookie jar per language; English through the site's own `/storefront/locale/toggle` link (a GET that only sets the session language). All 7 pages returned 200 in both languages.
- Catalogue: `window.__menuProductCatalog` on `/menu` (365 products in both languages; `__menuProgressive.enabled` is false, so the page holds everything). Menu sections and tab order parsed from the section markup.
- Checkout settings: `window.__psCheckout` on `/checkout` gives delivery ON, cash ON, Visa on delivery OFF, CliQ ON (alias), card OFF/no gateway, per-person fee OFF, QR session 30 min. Delivery bands are quoted server-side and are not visible.
- Images downloaded with curl (8 parallel); duplicates found by MD5 (byte-identical) and a 16 × 16 difference hash (near-identical); a contact sheet was checked by eye to confirm the placeholder prices.
- Colours measured from the logo pixels with Pillow (median of masked regions).
- Instagram opened in the visible built-in browser: bio, highlights and the 12 latest post captions are public, so no sign-in was needed.
- Windows notes: Git Bash + Anaconda Python 3.9 (Pillow already installed); nothing new installed. `python -I` ignores `PYTHONIOENCODING`, so the scripts set UTF-8 output themselves (Windows console is cp1252).

### Problems and fixes
| Problem | Fix |
|---|---|
| `source/admin-audit.md` is still the empty template | Channels, payments and sign-in taken from the checkout page's settings JSON and the platform rules; every admin-only fact marked provisional in BRIEF 8 and asked of Baianati |
| `source/products.xlsx` does not exist | The menu JSON was the only product source; recorded in BRIEF and `_meta.sources` |
| 348 of 365 products are named "Rose" (placeholder) | Numbered names per category ("Straw Flower Basket No. 12" / «سلة قش ورد رقم 12»); placeholder descriptions emptied; recorded per product |
| 183 listed products have placeholder prices (5 JOD, or 5 → 4) | Never changed; flagged per product; question to Baianati |
| 50 groups of products share one photo file | 10 true duplicates and 18 placeholder-priced copies hidden; 22 differently-priced groups kept and flagged |
| 4 products with no category (platform "More items") | Placed by what they are, or hidden (empty test product) |
| No meals in this shop | The meal-vs-sandwich check does not apply; the equivalent check here was placeholder prices against real-priced siblings |
| Instagram sign-up pop-up | Escape closes it; captions read from each post's page meta; nothing clicked on the account |
| Logo is a print sticker with phone numbers, no transparency | Kept as is; a clean web wordmark is a design-step task (BRIEF 8.2) |

### For the next shop's migration
- Check that `source/admin-audit.md` is filled **before** Step 3; if it is a template, say so at the start and read the checkout page's settings JSON (`window.__psCheckout`) for what the storefront can show.
- On Bagisto-based catalogues, look for placeholder names and prices first (one name repeated across most products, one low price on full arrangements, "discounts" that all end at the same price). Shops that upload photos in bulk leave these.
- Hash product images (MD5 and a perceptual hash) to find duplicate products; a photo uploaded twice with two prices is common.
- The admin colour is not always #F47B3F: here it was a custom plum and pink that the logo does not use. Measure the logo anyway.
- Template leftovers here were again in English only (Tarkhineh, UAE, "Restaurant location"), plus untranslated `saas::` keys in both languages.
- Instagram captions are public on post pages even when the profile shows a sign-up pop-up; no sign-in was needed.

### Open questions raised
2 questions sent to Baianati on 2026-12-21 (admin audit; placeholder prices). Defaults in use are in BRIEF 8.4.

---

## Step 4 — Design direction and a clickable prototype

**Date:** 2026-12-21

### Prompt (in full)

> Step 4: design direction and a clickable prototype. Read CLAUDE.md, docs/BRIEF.md, data/menu.json, assets/, baianati-reference/platform-ux.md, and the Step 2, 2b and 2c entries in baianati-reference/jolion/docs/MIGRATION-LOG.md first.
>
> 1. Save the shop's live /menu and /checkout pages (Arabic, and English through the locale toggle) into source/platform-pages/, GET requests only; never submit anything there. Read their markup, CSS and inline scripts, and port the behaviour, not only the look: scroll-spy thresholds, the click lock after a tab tap, what + and − do, what is counted, and the exact wording.
> 2. docs/DESIGN.md: colours and fonts from the shop's logo and Instagram, type scale, buttons, cards and motion rules.
> 3. docs/STORYBOARD.md: the home-page scenes with Arabic and English text, buttons and where they go, following baianati-reference/jolion/docs/STORYBOARD.md. Use only real items, options and channels; check which items have options before planning a "build your item" scene. The final scenes, videos and motion come ready in the UI package.
> 4. A clickable prototype in prototype/, built like baianati-reference/jolion/prototype:
>    - index.html: the home page rendered from data/scenes.json (same format as baianati-reference/jolion/data/scenes.json). If a UI package is already in incoming-ui/, map it in as CLAUDE.md says; otherwise use the structure and GSAP ScrollTrigger motion of baianati-reference/jolion/prototype/index.html, with this shop's texts and poster images from assets/;
>    - menu.html: the platform's menu UX (sticky category tabs with images, all categories on one page, scroll-spy, list cards whose + turns into − 1 +, item sheet, floating cart bar);
>    - checkout.html: the platform's two steps with the shop's real channels and payment methods.
>    Keep the story and the ordering pages separate, with one shared cart and sheet module. Animate dialogs with CSS, never with GSAP. Check fixed bars (header, table bar, cart bar) on a 375 px wide screen.
> 5. Record every small difference from the platform in docs/BRIEF.md (from / to / why).
> 6. Check it once on phone and desktop sizes in a visible window (deep video testing waits for the UI package), then add the Step 4 entry to docs/MIGRATION-LOG.md.
> Do not create the Laravel project yet.

### What was produced
- `source/platform-pages/`: `menu.ar/en.html` and `checkout.ar/en.html` (saved by GET earlier the same day in Step 3, English through the locale toggle; reused, not fetched again). Their inline scripts and `window.__psCheckout` were read for behaviour and wording.
- `docs/DESIGN.md`: palette from the logo and Instagram (rose #E8507A, rose-deep #B8345C for buttons, petal, blush, sage #839E7B, cream, ink, dusk) with contrast ratios; Amiri / Playfair Display for display, Tajawal for text; type scale, spacing, buttons, cards, ordering screens, story components, motion and accessibility rules.
- `docs/STORYBOARD.md`: 6 scenes (welcome, fresh flowers, occasions, bridal bouquet #3024, bride's car #3106 / #3101, order your way) in Arabic and English with every button's target. No "build your item" scene: no product has options.
- `data/scenes.json`: JO LION format, plus a new `occasions` layout (the 10 category tiles in home order).
- `prototype/`: `index.html` (story, GSAP ScrollTrigger, still mode), `menu.html`, `checkout.html`; shared `shop.js` (cart, item sheet, note, toast, call chooser, cart bar, table bar, language), `menu.js`, `checkout.js`, `app.js`, `styles.css`; `tools/build-data.py` → `data.js` (10 categories, 336 products, shop settings from the audit); web images in `img/` (brand wordmark and emblem cut from a banner, 336 product WebPs, category thumbs and tiles, 5 scene posters). Originals in `assets/` untouched.
- `docs/BRIEF.md` 8.5: the filled admin audit's values and every difference from the platform (from / to / why).
- `.claude/launch.json`: `prototype` server (`python -I -m http.server 8765 --bind 127.0.0.1`).

### Checks (visible browser pane, 1440 × 900 and 375 × 812)
- Home: all 6 scenes render in Arabic and English; occasions grid fits both rows at 1440 × 900; adding the bridal bouquet from its scene fills the cart and shows the toast.
- Menu at 375 px: scroll-spy picks the right tab for all 10 sections forward and back, "All" at the top, the active tab always fully visible; each tab tap lands its header exactly under the tab bar; + becomes − 1 +, − back to +, cart bar hides at 0; sale prices struck through; item sheet with note (saved, "add • 60.00" for qty 2).
- Checkout at 375 px: step 1 shows "—" for shipping and time; sign-in sheet; delivery 4 km → 2.00, 8 km → 3.00, 40 km → 5.00, 155 km → «التوصيل غير متاح لموقعك.» and the button disabled; empty address fields marked; CliQ needs a receipt; pickup + cash → success screen, cart emptied; car unit requires car type and colour.
- QR table session at 375 px: header 0–64, table bar 64–108, tab bar from 108, cart bar at the bottom, WhatsApp button above it, no horizontal scroll.
- Console: no errors. Video was not tested (no UI package yet).

### Problems and fixes
| Problem | Fix |
|---|---|
| Admin audit now filled, but Step 3 BRIEF says it is empty | Audit values used (bands, payments, QR settings); BRIEF 8.4 #1 marked answered; values listed in 8.5 |
| Logo is a sticker JPEG with no transparency | Wordmark and emblem cut from the contact banner with Pillow, alpha from the pink pixels |
| Category images are tall photos with the shop sign at the top | Round thumbs cropped around 63 % of the height |
| Dark hero gradient covered the text when given `z-index` | Gradient kept on `.media::after` without `z-index` |
| Occasions grid cut off at 1440 × 900 | Grid width tied to the viewport height |
| `localhost:8765` very slow (one image took 19 s, one reset) | Server bound to 127.0.0.1 and opened at `http://127.0.0.1:8765` (localhost tried IPv6 first); images load in under 100 ms |
| Scroll-spy test gave wrong tabs in a hidden browser pane | Timers are throttled in a background page; showed the pane and re-ran: all correct |
| Some interface texts were colloquial («بنوصلك», «كيف بدك تطلب؟», «عشان») | Rewritten in standard Arabic |
| Windows: no `sips` | Pillow (Anaconda Python 3.9) for all image work; `python -m http.server` instead of Herd; scripts set UTF-8 output themselves |

### For the next shop's migration
- Re-read `source/admin-audit.md` at the start of every step; it may have been filled after the BRIEF was written.
- Bind the prototype server to 127.0.0.1 and open it at `127.0.0.1`, not `localhost`, on Windows.
- Show the browser pane before any scroll or timer test: a hidden pane throttles timers and gives false failures.
- Check every product for options before the storyboard: with none, a "build your item" scene does not apply; a category ("occasions") scene fills its place.
- Scan the interface strings for colloquial words before checking; the platform's Arabic is standard.
- Saved platform pages hold a session CSRF token and the platform's Google Maps browser key: both replaced with `REDACTED` in `source/platform-pages/` before the first commit. Redact them right after saving next time.

## Step 4b — Menu layout redesign (prototype)

### Prompt (in full)
The prompt came with a phone screenshot of a reference menu: a hero with a large faded bouquet photo and a big title, rounded category pills with the active one dark, and a two-column grid of products with arched photos, a number on each photo, name, short description, price and a round + / stepper.

> ENGLISH PROMPT — FLORISTA MENU REDESIGN
>
> I want you to redesign ONLY the main menu page/section of my existing FLORISTA website, using the attached reference image as the visual layout inspiration.
>
> VERY IMPORTANT: DO NOT CHANGE THE EXISTING WEBSITE IDENTITY OR DESIGN SYSTEM.
>
> This is a menu layout redesign only, NOT a website redesign.
>
> 1. Preserve the Existing Website
>
> * Keep the exact existing color palette.
> * Keep the current fonts and typography styles.
> * Keep the existing logo and branding.
> * Keep all existing visual elements, design language, and styling.
> * Do not change the header, footer, navigation, buttons, or any other website sections outside the menu.
> * Do not change any existing content, category names, product names, descriptions, prices, or images.
>
> 2. Redesign the Main Menu Layout
>
> Use the attached reference image as inspiration for the structure and arrangement:
>
> * Create an elegant and visually attractive main menu screen.
> * Add a beautiful hero section at the top, with a large floral image and a clear title and subtitle.
> * Display the main menu categories in a horizontal, elegant navigation bar with rounded category buttons.
> * Make the selected category visually clear using the website’s existing colors.
> * Display products and collections in a clean, organized grid layout, similar to the reference image.
> * Use attractive product image presentations, with clear product names, descriptions, and prices.
> * Keep the layout balanced, modern, premium, and easy to navigate.
>
> 3. Preserve the Existing Menu Hierarchy
>
> This is extremely important:
>
> My existing website already contains main menu categories, and each main category has its own existing subcategories and products.
>
> Keep the EXACT same:
>
> * Main menu categories.
> * Subcategories inside every main category.
> * Products inside each subcategory.
> * Existing category relationships and navigation structure.
>
> Do not delete, rename, merge, add, or replace any categories or subcategories.
>
> When a visitor selects a main category, display its existing subcategories. When they select a subcategory, display the products that already belong to it.
>
> 4. Responsive Design
>
> Make the redesigned menu work perfectly on:
>
> * Mobile phones.
> * Tablets.
> * Desktop screens.
>
> Ensure smooth navigation, clear spacing, beautiful image proportions, and a consistent experience across all screen sizes.
>
> 5. Final Instruction
>
> Before making any changes, inspect the existing website structure and menu hierarchy.
>
> Then redesign ONLY the menu interface to match the visual arrangement and presentation of the attached reference image.
>
> Do not rebuild the website. Do not modify existing functionality. Do not change the brand identity, colors, fonts, or content. Only improve the menu’s visual layout and presentation.
>
> The final result should look polished, elegant, premium, and professionally designed while still feeling like the exact same FLORISTA website.

### Inspection first
- The site is still the Step 4 prototype (`prototype/menu.html`, `menu.js`, `styles.css`); there is no `site/` yet.
- The hierarchy is flat: 10 categories, 336 listed products, each product in one category (`data/menu.json`, from the platform's catalogue). There are **no subcategories** on the platform or in the data. So nothing was added: the 10 categories, their order, their products and the tab → section navigation stay exactly as they are. The reference's text (titles, product names, prices) was not used.

### What was produced
- `prototype/menu.html`: a hero replaces the plain heading: eyebrow «المنيو», the existing title «قائمة المنتجات» and subtitle, the search field, and a large bouquet photo fading into the page.
- `prototype/menu.js`: the item card markup became a grid card (photo with its place number and the + / stepper on it, then name, description, price). Same data attributes, actions, item sheet, scroll-spy, collapse, search and unavailable group.
- `prototype/styles.css`: the menu block rewritten (hero, pill tabs, section titles in display type, 2 / 3 / 4-column grid, arched photos). Palette, fonts, header, footer, buttons and cart bar unchanged.
- `prototype/img/scene/menu-hero.webp` (869 × 880, 57 KB) made with Pillow from `img/scene/bouquet.jpg`; the JPEG stays.
- `docs/DESIGN.md`: ordering-screen note, menu hero, tab bar, section and card updated.

| From | To | Why |
|---|---|---|
| Plain page heading + search | Hero: eyebrow, display title, kicker subtitle, search, faded bouquet photo | Requested; layout from the reference, texts are the page's existing ones |
| List rows (photo on the side), max 900 px | Card grid, 2 / 3 / 4 columns, max 1180 px | Requested; follows the reference's grid |
| + / stepper in the row footer | + / stepper on the photo's end corner | A 2-column phone card is ~160 px wide: price and stepper do not fit side by side |
| No item number | «01, 02…» per section on the photo | From the reference; it is the item's place in its section, not new content |
| Section title Tajawal 22 px | Display type 24–30 px | Closer to the reference's elegant headings, still the existing fonts |
| One-line description | Up to two lines | Cards are narrower; two lines show more of the existing text |

Behaviour is the platform's as before (platform-ux parity): sticky tabs with "All" first, scroll-spy, tap to scroll, collapsible sections with counts, + → − n +, item sheet on tap, cart bar.

### Checks (visible browser pane)
- 375 × 812: hero photo beside the title, search full width, 2-column grid, + turns into − 1 + and the cart bar and toast appear; English mirrors correctly («Product list», "Flower Bags 33 items").
- 768 × 1024: 3 columns; 1366 × 860: 4 columns, desktop arrows on the tab bar.
- Tapping «ورد أحمر» lands its header under the tab bar and that tab ends active; tapping a card opens the item sheet.

### Problems and fixes
| Problem | Fix |
|---|---|
| Hero JPEG never painted: every `.jpg` request from the browser pane to the Python server was reset (curl got it fine; `.webp` was fine) | Hero served as WebP like all other prototype images |
| First screenshots showed the old layout | Browser cache; reloaded with a query string (CSS/JS versions also bumped) |
| Mid-scroll tabs flicker after a tap in the hidden pane | Smooth scroll started ~1.2 s late in a background page, after the 1100 ms click lock; it lands on the right tab. Existing behaviour, not changed |

### For the next shop's migration
- Check the real hierarchy before believing a prompt's description: this shop has no subcategories, so "keep the subcategories" meant keeping the flat structure.
- Serve every prototype image as WebP; JPEGs from `python -m http.server` were reset in the browser pane on this machine.
- For a 2-column phone grid, put the + / stepper on the photo, not next to the price.
