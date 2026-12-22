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

## Step 4c — Menu redesign 2: a completely new menu look (prototype)

### Prompt (in full)
> Redesign the entire menu interface from scratch based on the reference image provided.
>
> IMPORTANT: The current menu design has NOT changed, and this is not acceptable.
>
> I want a completely new visual design for:
>
> * The main menu screen.
> * All main menu categories.
> * The subcategory screens.
> * The menu cards, icons, layout, spacing, typography, and visual elements.
>
> Do NOT keep the existing menu layout or simply make minor adjustments.
>
> Strict requirements:
>
> 1. Preserve all existing category names exactly as they are.
> 2. Preserve every existing branch and its subcategories.
> 3. Do not delete, rename, add, or rearrange any menu content.
> 4. Change the visual design only, not the content or functionality.
> 5. Follow the reference image’s overall design direction, with a more luxurious, elegant, and professional appearance.
> 6. Make sure the new design is actually implemented across every menu screen, not just the homepage.
>
> I expect to see a visibly different and fully redesigned menu, not the same old design.

### What was produced
- A new look for every menu screen: the menu page (hero, category bar, every category section, cards, unavailable group) and the item sheet. Details in `docs/DESIGN.md` → "Menu page look (redesign 2)".
- `prototype/menu.html`: `menu-page` body class, Aref Ruqaa font, hero markup. `prototype/menu.js`: text-only tabs, centred section heading with the brand emblem, new card markup. `prototype/styles.css`: the menu and item-sheet blocks rewritten.
- Content unchanged and checked: 11 tabs ("All" + 10 categories in the same order), 10 sections, 336 products, same names, descriptions and prices. There are still no subcategories (the platform has none), so "subcategory screens" are the category sections.

| From (4b) | To (4c) | Why |
|---|---|---|
| Cream page | Blush-to-cream page with soft glows | Reference's soft pink atelier mood |
| Pills with round category photos | Text-only pills, ink when active | As in the reference; calmer and more elegant |
| Left-aligned section title | Centred title under the brand emblem, count between hairlines, round collapse button | More luxurious, clearly new |
| Arched photo with shadow, + on the photo | Feathered oval photo on a white glow; number + emblem line; outline + next to the price | As in the reference |
| Tajawal item names | Display type (Amiri / Playfair) names | Editorial, premium feel |
| Kicker subtitle | Aref Ruqaa calligraphy subtitle | The reference's calligraphic accent line |
| White item sheet, photo on blush block | Blush sheet, oval feathered photo, centred text | The item sheet matches the new menu |

### Checks (visible browser pane)
- 375 × 812, 768 × 1024, 1366 × 860: hero, pills, centred headings, 2 / 3 / 4-column grid.
- + becomes − 1 + and the cart bar appears; tapping a card opens the new item sheet; tapping «ستاند افتتاح» lands its heading under the bar and marks that tab. No new console errors.

### Problems and fixes
| Problem | Fix |
|---|---|
| The user saw no change after 4b | The live Baianati store is never changed; the new design exists only in the prototype (`http://127.0.0.1:8766/prototype/menu.html`). 4b was also too close to the old look; 4c redraws every menu element |
| A line-drawn flower on the cards read as a second "+" | Replaced with the brand's pink emblem |
| Calligraphic subtitle cramped beside the photo on phones | Subtitle spans the full width under title and photo |

### For the next shop's migration
- When a shop asks for a redesign "like this picture", change every visible element on the first pass (background, tabs, headings, cards, buttons, sheet), not only the layout; small layout changes read as "nothing changed".
- Tell the user where to see the prototype (local address), and that the live platform store does not change.

## Step 4d — Home page → new menu, and the Homepage Showcase (prototype)

### Prompt (in full)
> I need you to implement the following updates to my flower shop website. Please follow all instructions carefully.
>
> 1. Connect the New Menu to the Homepage
>
> The new menu design and its items have already been implemented, but there is still a problem with the homepage navigation.
>
> Currently, when visitors navigate from the homepage to the menu, the OLD menu opens instead of the NEW redesigned menu.
>
> I need you to:
>
> * Connect the homepage directly to the new menu.
> * Replace all old menu links, buttons, and navigation routes with the new menu.
> * Ensure that clicking on the menu from anywhere on the homepage opens the new menu immediately.
> * Remove all remaining references and connections to the old menu.
> * Make sure the new menu works correctly on desktop and mobile.
>
> 2. Add a Homepage Flower Showcase Management Feature
>
> I want the shop owner to have full control over the flower bouquets and products displayed on the website’s homepage.
>
> Add a new section inside the shop owner’s dashboard called “Homepage Showcase”.
>
> The shop owner must be able to:
>
> * Upload photos of new flower bouquets.
> * Add a name and description for each bouquet.
> * Display selected bouquets directly on the website’s homepage.
> * Edit bouquet names and descriptions.
> * Replace or update bouquet photos.
> * Delete bouquets.
> * Choose which bouquets are visible on the homepage.
> * Hide or publish bouquets whenever needed.
> * Rearrange the display order of bouquets.
>
> 3. Homepage Display
>
> Create an elegant, luxurious, and visually attractive flower gallery on the homepage.
>
> * Display the bouquets selected by the shop owner.
> * Use high-quality images with an elegant layout.
> * Make the gallery responsive on mobile and desktop.
> * Ensure that any changes made by the shop owner appear on the actual customer-facing website.
> * Allow the shop owner to update the showcased bouquets at any time without needing technical assistance.
>
> 4. Important Implementation Requirements
>
> * Do not redesign the entire website.
> * Do not change the existing menu categories, names, items, branches, or their content.
> * Do not delete any existing functionality.
> * Do not make unnecessary changes to unrelated sections.
> * Preserve the current website identity, branding, and overall design direction.
> * Make sure all new features are connected to the actual backend and database.
> * Image uploads must be functional, saved, and displayed correctly.
> * All buttons and dashboard controls must work, not just look functional.
>
> FINAL REQUIREMENT:
>
> I want both updates fully implemented and working:
>
> 1. The homepage must open the NEW menu instead of the old one.
> 2. The shop owner must be able to upload, manage, and showcase flower bouquet photos directly on the homepage through the dashboard.
>
> Please implement and test both features without breaking anything that already works.

Question asked (no source answers it; there is no backend before Step 5): build the showcase in the real stack now, in the prototype only, or record it for Step 5? Baianati's answer: **in the prototype only**. The real version (MySQL + Filament) is specified in BRIEF §8.6 for Step 5.

### 1. Home page → new menu
- Finding: there is only one menu page. All 23 menu links on the home page (header, skip link, story buttons, occasion tiles, teaser, "see the whole menu") already pointed to `menu.html`. The "old menu" was the browser's **stale cached copy**: `python -m http.server` sends no cache headers, so the browser reused an old `menu.html`, which loaded the old `styles.css?v=2` and `menu.js?v=1`. The home page and checkout also still asked for `styles.css?v=2`. A server from 2026-12-21 was still listening on port 8765 (left running; not started in this session).
- Fix: `prototype/tools/serve.py`, a threaded server that sends `Cache-Control: no-cache, must-revalidate` on every file; `.claude/launch.json` now runs it on **port 8770** (a fresh address with no stale copies in any browser). Every page loads the same versions (`?v=6`) of `styles.css`, `data.js`, `shop.js` and its page script.
- Checked: home → skip link → `menu.html` with the new design (375 × 812); home → «مسكة عروس» occasion tile → `menu.html#cat-140`, landed under the tab bar with that tab active (1366 × 860).

### 2. Homepage Showcase (prototype)
- `prototype/showcase-admin.html` + `showcase-admin.js`: the owner's dashboard page «معرض الصفحة الرئيسية / Homepage Showcase»: upload by click or drag-and-drop (photo resized in the browser to ≤ 1600 px WebP), Arabic name (required) and English name, Arabic and English description, a "shown on the home page" switch, a list with ↑ ↓ reorder, publish / hide, edit (with photo replacement) and delete with a confirmation.
- `prototype/showcase.js`: the store, IndexedDB (`florista_proto` / `showcase`) with photos as Blobs; changes are broadcast so an open home page updates at once.
- `prototype/showcase-home.js` + a section in `index.html`: the gallery «من تنسيقاتنا» between the story and the occasions teaser; large view in a sheet with «تصفّح المنيو». Hidden while nothing is published.
- `styles.css`: gallery and dashboard blocks appended. `docs/DESIGN.md` and `docs/BRIEF.md` §8.6 updated.
- Checked (browser pane, two tabs): empty submit → «اختر صورة للباقة.»; 3 uploads saved (WebP 20–63 KB) and shown on the home page in order; hide #2, move #3 up, edit #1 (name, description, new photo) → the open home page updated without a reload; data kept after reloading the dashboard; large view opens; 3 columns at 1366 px, swipe row at 375 px; dashboard usable at 375 px; delete asks «حذف «…»؟ لا يمكن التراجع عن الحذف.» and the home page section hides when nothing is left. The 3 test bouquets were deleted after the test, so the showcase starts empty.

### Problems and fixes
| Problem | Fix |
|---|---|
| "Old menu" from the home page | Stale browser cache, not an old page: no-cache server on a fresh port, one asset version on every page |
| No backend exists before Step 5 | Asked Baianati; prototype uses IndexedDB, Step 5 spec in BRIEF §8.6 |
| `fetch()` of some `.jpg` files is reset in the browser pane, also with the new server (intermittent; WebP always fine) | Tests use WebP files. Owner uploads are read from the file picker in the browser, not over the network, so they are not affected. The home page's own JPEG scene posters can still fail now and then in this pane: existing since Step 4 |
| Count text «3 باقة» | Arabic number agreement as on the menu: «باقة واحدة / باقتان / 3 باقات / 11 باقة» |
| Dashboard texts first written in colloquial Arabic | Rewritten in standard Arabic (Step 4 rule) |

### For the next shop's migration
- Start the prototype with a no-cache server from day one (`prototype/tools/serve.py`) and keep one asset version across all pages; otherwise a redesign "does not show" when visitors arrive from another page.
- A request that needs a database during the prototype step: ask once whether to start the real stack early; if not, prototype it in IndexedDB and write the real table and Filament resource into the BRIEF right away.
- Convert scene posters to WebP too; JPEGs were the only files that failed in the browser pane on Windows.

## Step 4e — Product cards: name and price centred, price badge (prototype)

### Prompt (in full)
> I want to update the design of ALL product cards across the entire website.
>
> Product Card Layout
>
> For every bouquet and flower product, I want the following layout:
>
> 1. Display the product image at the top.
> 2. Place the product name directly underneath the image, perfectly centered.
> 3. Place the product price directly below the name, also perfectly centered.
> 4. Give the price a subtle, elegant background badge to make it stand out.
> 5. Keep the price badge simple, minimal, and luxurious, without heavy borders, shadows, or unnecessary decorations.
>
> Example Layout:
>
> [ Product Image ]
>
>     شنطة ورد 1
>     [ 15 JD ]
>
> Apply to ALL Products
>
> This is extremely important:
>
> * Apply this design to EVERY product, not just the first product.
> * Apply it across ALL menu categories and subcategories.
> * Apply it to all bouquets, flower arrangements, and other products.
> * Apply it to existing products and any new products added in the future.
> * Ensure every product card follows exactly the same alignment and styling.
> * Make sure the design works correctly on both desktop and mobile screens.
>
> Design Requirements
>
> * Product names must always be centered.
> * Prices must always be centered directly below product names.
> * The price background should be soft, elegant, and visually consistent with the website’s branding.
> * Maintain equal spacing and consistent alignment across all product cards.
> * Keep the overall appearance clean, premium, modern, and luxurious.
>
> IMPORTANT — DO NOT:
>
> * Change any product names.
> * Change any prices.
> * Change or replace product images.
> * Delete or rearrange menu categories.
> * Modify the menu structure.
> * Change unrelated website sections or functionality.
>
> Final instruction: Implement this as a GLOBAL design update for every product card throughout the entire website. Do not apply it to only one product, one category, or one page. Test all categories and subcategories to ensure the change is applied everywhere.

### What was produced
- Where product cards exist: only on the menu page; all 336 are built from one template (`menu.js` rowHTML), so the change covers every category and every product added later. The home page has no product grid (story scenes and the owner's bouquet gallery are not product cards; the gallery already centres its names and has no prices). The item sheet got the same price badge for consistency.
- `prototype/menu.js`: card order is now photo → name → price → description. The number and the + / stepper moved onto the photo so the price sits directly under the name.
- `prototype/styles.css`: card centred; price badge = `blush` pill, `rose-deep` text, no border or shadow; + is a white disc on the photo; item-sheet price in the same badge. Asset version `?v=7` on every page.
- `docs/DESIGN.md`: card spec updated.

| From | To | Why |
|---|---|---|
| Name start-aligned, number + emblem line between photo and name | Name centred directly under the photo; number on the photo | Requested layout |
| Price at the start of a footer, + at the end | Price centred right under the name in a soft blush badge; + on the photo | Requested; keeps add-to-cart working |
| Description between name and price | Description under the price | Price must sit directly below the name |
| Emblem mark on every card | Removed from the card (still above each section title) | Keeps the card minimal |

### Checks (visible browser pane)
- Script over all 336 cards (375 × 812): in all 10 categories (33, 15, 61, 27, 73, 12, 45, 39, 24, 7 cards) the name is centred under the photo and the price is centred directly under the name (±1.5 px); badge background #FBEDEE, no border, no shadow. 0 failures.
- 1366 × 860: 4 columns, same alignment; a sale item (فازة ورد رقم 1) shows the struck regular price inside the badge; + → − 1 + still works; the item sheet shows the badge. Test cart cleared afterwards.

### For the next shop's migration
- Keep every product card on one template from the start; a "change every card" request is then one edit plus a script check over all cards, not a page-by-page job.

## Step 4f — Product & image management in the owner's dashboard (prototype)

### Prompt (in full)
> I want to add a fully functional Product & Image Management feature to the shop owner’s dashboard.
>
> 1. Add New Products
>
> The shop owner must be able to add new flower bouquets and products directly from the dashboard without needing a developer.
>
> Provide an “Add New Product” button that allows the owner to:
>
> * Upload one or multiple product images.
> * Enter the product name.
> * Enter the product price.
> * Add a short product description (optional).
> * Select the appropriate existing menu category and subcategory.
> * Save and publish the product.
>
> 2. Manage Existing Products
>
> The shop owner must also be able to:
>
> * Edit product names and prices.
> * Replace or upload additional images.
> * Change product descriptions.
> * Move products between existing categories.
> * Delete products.
> * Hide or show products whenever needed.
> * Update product availability.
>
> 3. Automatic Website Integration
>
> This is very important:
>
> * Once the owner adds a product and publishes it, it must automatically appear in the selected category and subcategory on the customer-facing website.
> * Uploaded images must be saved permanently in the database or image storage system.
> * The new product must follow the existing product card design across the entire website.
> * The product image must appear at the top.
> * The product name must be centered underneath the image.
> * The price must be centered below the name with the same subtle, elegant background badge.
> * Newly added products must follow exactly the same design as all existing products.
>
> 4. Important Requirements
>
> * Make the feature fully functional, not just a visual interface.
> * Connect all upload, edit, delete, and publish actions to the actual backend and database.
> * Make image uploads work on mobile and desktop.
> * Allow the owner to manage products easily without technical knowledge.
> * Do not change existing product names, prices, images, categories, or menu structure.
> * Do not modify unrelated website sections.
>
> FINAL GOAL: The shop owner must have complete control over adding and managing flower products, and every published product must appear automatically in the correct place on the website with the existing unified design.

Default used (no question asked): **prototype only**, the same choice Baianati made for the Homepage Showcase in Step 4d; there is no backend before Step 5. The real version is specified in BRIEF §8.7.

### What was produced
- `prototype/catalog.js`: the owner's changes in IndexedDB (`florista_catalog` / `products`), one record per new or changed product (photos as Blobs or existing paths). `FLCatalog.boot()` applies them on top of `data.js`, then loads the page scripts, so menu, item sheet, cart, checkout and story all use the same catalogue. `data.js` / `data/menu.json` are untouched; deleting a record restores the original.
- `prototype/products-admin.html` + `products-admin.js`: the Products page (add / edit sheet with several photos, card-photo choice, name AR/EN, price, price before discount, category, description AR/EN, published, available; list with search, category and status filters; hide / show, available / not available, delete, restore original). Standard Arabic, Arabic number agreement.
- `menu.html`, `index.html`, `checkout.html`: scripts now load through `FLCatalog.boot()`; all assets `?v=8`.
- `shop.js`: the item sheet shows a swipe row when a product has several photos.
- `showcase-admin.html`: shared dashboard nav (Products · Homepage Showcase).
- `styles.css`: dashboard nav, Products page, photo row, item-sheet gallery.
- `prototype/tools/serve.py`: `protocol_version = "HTTP/1.1"` (see problems).
- `docs/BRIEF.md` §8.7, `docs/DESIGN.md` dashboard section.

### Checks (visible browser pane)
- No owner changes: menu 336 cards / 11 tabs, home 6 scenes and 10 teaser categories, checkout loads.
- Add: empty save → «أضف صورة واحدة على الأقل للمنتج.»; price before discount 10 < price 15 → refused; 2 photos (a WebP and a JPEG, both stored as WebP) + name + price 15 + description + «شنطة ورد» → saved; menu shows it as card 34 of «شنطة ورد» (count 34), same card classes, name and price centred, price under the name, blush badge; item sheet shows 2 swipeable photos; added to the cart; checkout line «TEST شنطة ورد جديدة 15.00 د.أ».
- Manage: edit an original product (name, price 50 → 55, extra photo, moved to «بوكسات ورد») → shown there with the new name and price; hide another → gone from the menu; mark a third unavailable → in «منتج واحد غير متوفر حالياً»; «شنطة ورد» count 31 (33 + 1 new − moved − hidden − unavailable).
- Delete a new product and an original one (both asked to confirm) → gone; «استرجاع الأصل» brought the edited product back exactly (name, price 50, category, 1 photo).
- All test changes removed afterwards: the catalogue is the original 336 products; test cart cleared. Desktop 1366 × 860 and phone 375 × 812.

### Problems and fixes
| Problem | Fix |
|---|---|
| After the switch to `catalog.js`, every page came up empty: `data.js` (88 KB) never finished loading | The real cause of the "JPEG resets" since Step 4: with HTTP/1.0 the Python server closed the socket after each file, and in the browser pane larger files were cut off (`ERR_CONNECTION_RESET`). Earlier `data.js` came from cache, so only JPEGs showed it. `serve.py` now speaks HTTP/1.1 (keep-alive): 24 of 24 downloads of `data.js` and all 5 scene JPEGs succeeded |
| Deleted or hidden products could break a saved cart | `shop.js` already drops cart lines whose product is missing; hidden products are left out of the customer catalogue the same way |
| Count text «336 منتجاً ظاهرة» | «336 منتجاً · الظاهر في المنيو: 336» |
| A heredoc with symbols (★, ⟷) failed in Python on Windows (no encoding declared) | Wrote the script to a file with `# -*- coding: utf-8 -*-` |

### For the next shop's migration
- Serve the prototype over HTTP/1.1 from the start (`prototype/tools/serve.py`); `python -m http.server` (HTTP/1.0) cuts off larger files in the desktop browser pane on Windows.
- Keep the imported menu read-only and put owner edits in a separate layer merged at load time; it keeps parity data safe and makes "restore original" free.
- In the real build, reuse the import's tables for the owner's product resource instead of a second product store.

## Step 4g — Homepage Management: main image and featured banners (prototype)

### Prompt (in full)
> Homepage Customization & Hero Image Management
>
> I want to give the shop owner full control over the website’s main homepage directly from the admin dashboard.
>
> This feature is completely separate from the menu and product management.
>
> The shop owner must be able to customize the actual homepage without needing a developer.
>
> 1. Main Homepage Image Management
>
> Create a dashboard section called “Homepage Management”.
>
> Allow the shop owner to:
>
> * Upload new bouquet photos to the homepage.
> * Choose a bouquet image to display as the main featured image (Hero Section).
> * Replace the current homepage main image with a new one.
> * Add multiple featured bouquet images.
> * Display selected images as promotional banners or featured collections.
> * Remove or hide images.
> * Change the order of displayed images.
> * Add a title or short promotional text to each featured image (optional).
>
> 2. Homepage Display
>
> When the shop owner uploads and publishes an image:
>
> * It should appear directly on the actual website homepage.
> * The main featured image should be displayed prominently and beautifully.
> * Multiple images should appear in an elegant image gallery or carousel.
> * The design must match the website’s existing branding and visual identity.
> * Images must look beautiful on both mobile and desktop.
>
> 3. Full Owner Control
>
> The shop owner should be able to change the homepage whenever they want.
>
> For example:
>
> * Today, they can display a new flower bouquet.
> * Tomorrow, they can replace it with another bouquet.
> * They can add a special seasonal collection.
> * They can remove old promotional images and upload new ones.
>
> All changes should be manageable directly through the dashboard.
>
> IMPORTANT
>
> * This is for the MAIN HOMEPAGE, not the menu.
> * Do not add these images only as regular products.
> * Do not place them only inside menu categories.
> * Do not redesign the entire website.
> * Preserve the existing homepage structure and branding.
> * Connect the feature to the actual backend and image storage.
> * Make sure uploaded and published images appear on the live customer-facing homepage.
>
> The goal is to give the shop owner the ability to independently control, update, and customize the main homepage images and featured content at any time.

Default used (no question asked): **prototype only**, as Baianati chose for the Homepage Showcase (Step 4d) and used for products (Step 4f); the real backend is specified in BRIEF §8.8 for Step 5.

### What was produced
- `prototype/home-media.js`: store for the owner's home images (IndexedDB `florista_home` / `media`; resize to ≤ 2000 px WebP; one main image at most; order; publish; live broadcast).
- `prototype/homepage-admin.html` + `homepage-admin.js`: «إدارة الصفحة الرئيسية» page (current main image, add / edit with optional titles and promo texts AR/EN, published and main-image switches, list with reorder, make main, hide / publish, edit, replace photo, delete, back to the original photo). Standard Arabic.
- `prototype/app.js`: when a main image is set, the first scene shows it instead of the scenes.json poster (video off for that scene) with an optional caption; updates live and on language switch. scenes.json is unchanged.
- `prototype/home-banners.js` + a `#banners` section in `index.html` after the story: carousel of the published banners (swipe, arrows, dots, auto-advance, RTL-aware), hidden when there are none.
- Dashboard nav on all three pages: Products · Homepage Management · Bouquet gallery. `styles.css` blocks for the caption, the carousel and the page; assets `?v=9`.
- `docs/BRIEF.md` §8.8, `docs/DESIGN.md` section.

### Checks (visible browser pane)
- Empty form → «اختر صورة أولاً.»; uploaded 3 JPEGs (stored as WebP, 126–248 KB): one as main image with title and text, one banner with title and text, one banner without text. Count «3 صور · البانرات المنشورة: 2».
- Home page, desktop 1366 × 860: the first scene shows the owner's photo (blob, loaded) with the caption; carousel with 2 slides, arrows and 2 dots; the text slide shows title, promo line and «تصفّح المنيو».
- Live, without reloading the home page: make another image main → photo and caption swap and the old main image becomes a banner; reorder → slide order follows; hide → slide gone; back to the original photo → story poster back, caption gone; delete all → carousel hidden.
- Phone 375 × 812: main image and caption fit above the buttons; slides 288 × 360 with the next one peeking; no horizontal overflow on the home page or the dashboard. No console errors.
- All test images removed afterwards; the home page is as before.

### Problems and fixes
| Problem | Fix |
|---|---|
| The first scene can carry a video in a future UI package, which would cover the owner's photo | When a main image is set, that scene's `video` / `video_mobile` are turned off for this page load |
| The gallery dashboard was titled «معرض الصفحة الرئيسية», easy to confuse with «إدارة الصفحة الرئيسية» | Renamed to «معرض الباقات» (page title, heading and nav) |
| Arrow keys in an RTL carousel | Left / Right follow the reading direction (`document.dir`) |

### For the next shop's migration
- Keep owner-editable home images in their own table and overlay them on the story at render time; never write them into scenes.json, so a new UI package can replace the story without losing the owner's images.
- Plan the three owner tools (products, home page images, gallery) as one dashboard nav from the start.

## Step 4 closed — Baianati approved the prototype

### Prompt (in full)
> Everything is now approved and finalized.
>
> Please save and permanently preserve the entire current website exactly as it is.
>
> * Confirm that all implemented changes are saved.
> * Make sure all features and functionality are working correctly.
> * Preserve the current design, colors, fonts, layouts, menu, homepage, images, and dashboard.
> * Do not make any additional design changes.
> * Do not remove, modify, or overwrite anything that has already been completed.
> * Make sure all changes are saved in the actual project and database, not just as temporary previews.
>
> IMPORTANT: Consider the current stage fully completed and approved.
>
> I want to move directly to the next stage of the project.
>
> Do not restart, redesign, or rebuild anything. Continue from the exact current state of the website and start the next task immediately.

### What was done
- All six prototype pages (home, menu, checkout, Products, Homepage Management, Bouquet gallery) loaded without errors; menu 336 products, home 6 scenes.
- Everything committed: `1dad80a` (Steps 4c–4g). The prototype is frozen as the approved design.
- There is no database yet: the owner's dashboard changes in the prototype live in each browser's storage. Saving them in a real database is what Step 5 builds (BRIEF §8.6–8.8).

## Step 5 (part 1) — development environment and the Laravel project

Started on the same prompt ("start the next task immediately"); JO LION's matching step is its Step 3 (the real storefront in Laravel).

### What was produced
- **PHP 8.5.14** (winget `PHP.PHP.NTS.8.5`), `php.ini` from `php.ini-development` with curl, fileinfo, gd, intl, mbstring, exif, openssl, pdo_mysql, sodium, zip; 512 MB memory, 25 MB uploads.
- **Composer 2.11.4** in `%USERPROFILE%\bin` (not on winget; official installer after its SHA-384 signature check).
- **MySQL 8.4.9** (winget `Oracle.MySQL`), run as the project's own server: config and data in `%USERPROFILE%\baianati-data\florista-mysql` (outside OneDrive), `127.0.0.1:3307` only, utf8mb4. Databases `florista` and `florista_testing`, user `florista`; root has a password. Passwords were generated and saved only in `%USERPROFILE%\baianati-secrets\florista\local-mysql.env` and `site/.env` (not in git).
- **site/**: Laravel 13.48, Livewire 4.4, Laravel Boost 2.11 (guidelines, 6 skills, MCP for Claude Code), `.env` with Arabic as the default locale and the MySQL connection; first migrations ran. `site/scripts/dev-windows.ps1` starts MySQL after a restart and checks the dependency links. `.claude/launch.json` entry `site` (`php artisan serve`, 127.0.0.1:8000); the welcome page loads.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| JO LION: Laravel Herd + DBngin / Docker MySQL (macOS) | winget PHP + Composer installer + MySQL 8.4 as a user process on port 3307 | Windows; no Docker on this PC; a user process needs no admin rights or service. Port 3307 keeps 3306 free for anything else (JO LION lesson) |
| JO LION: git initialised inside site/ | site/ is part of the project's one git repo | This project already has git at the root |
| `vendor/` and `node_modules/` inside site/ | Junctions to `%USERPROFILE%\baianati-data\florista-site-deps` | See problems: OneDrive locks new files. Code stays in site/ (OneDrive and git); only re-downloadable libraries live outside |

### Problems and fixes
| Problem | Fix |
|---|---|
| PHP could not open any https site (`certificate verify failed`) | Avast Web Shield re-signs https traffic with its own root, which Windows trusts but PHP does not. Built `%USERPROFILE%\bin\cacert-windows.pem` from the Windows trusted roots and set `curl.cainfo` / `openssl.cafile` to it. Nothing was turned off |
| `composer create-project` in OneDrive failed: `rename(...tmp.zip): Access is denied` twice | The same command outside OneDrive worked, so OneDrive locks freshly written files. Built the project outside, moved it into site/, and linked `vendor` / `node_modules` to a folder outside OneDrive; `composer require` inside site/ then worked |
| A new shell did not see `php` after the winget install | Used the full path in that shell; the PATH is set for new terminals |

### For the next shop's migration
- On Windows, check for an https-scanning antivirus first (look at the certificate chain of any https site from PowerShell); give PHP a CA file built from the Windows trusted roots.
- If the project folder is inside OneDrive, put `vendor/` and `node_modules/` outside it from the start (junctions), before the first `composer` or `npm` command.
- Keep MySQL data outside OneDrive too.


## Step 4h — Categories levels, advance bookings, homepage sections (prototype)

Backup first: git tag `backup-before-step-4h` on the clean tree after `739fdaa` (restore with `git checkout backup-before-step-4h -- prototype data`).

### The prompt
> New Website Development Phase – Flower Shop
>
> I want to implement a new development phase for my existing flower shop website.
>
> Before starting, please understand that the current website is already designed and approved.
>
> CRITICAL: DO NOT CHANGE THE EXISTING WEBSITE
>
> This is the most important requirement.
>
> * Do not redesign the website.
> * Do not rebuild existing pages.
> * Do not change the current colors, fonts, branding, or layouts.
> * Do not delete or modify existing products, images, names, or prices.
> * Do not remove existing functionality.
> * Do not overwrite completed work.
> * Do not change anything unrelated to the requested updates.
>
> I only want to ADD the following features and make the specific changes described below.
>
> Save a backup of the current working version before implementation.
>
> ⸻
>
> 1. Rename the Menu to “أصناف”
>
> Change the menu name to “أصناف” throughout the website.
>
> When visitors navigate from the homepage to “أصناف”, they should see ONLY the main categories.
>
> Important navigation structure:
>
> * First screen: Main categories only.
> * When clicking a main category: Display its subcategories.
> * When clicking a subcategory: Display the products inside it.
>
> Do not display all products and subcategories on the main categories screen.
>
> Preserve all existing category names, subcategory names, products, images, and prices.
>
> Make sure all navigation links open the correct new menu.
>
> ⸻
>
> 2. Advance Booking System
>
> I want to enable advance appointment bookings for these two categories:
>
> * زينة السيارات
> * الستاندات
>
> The booking system must allow customers to reserve a product for a specific date and time.
>
> Customer Booking Experience
>
> Customers should be able to:
>
> * Select the desired product.
> * Choose a specific date.
> * Select an available time slot.
> * Enter their name and phone number.
> * Add additional notes or special requests.
> * Submit their booking.
>
> Shop Owner Dashboard
>
> The owner must be able to:
>
> * View all incoming bookings.
> * Confirm or reject bookings.
> * Change booking dates and times.
> * Manage available dates and working hours.
> * Block unavailable time slots.
> * View customer information and booking details.
> * Track booking statuses.
>
> Prevent double bookings for the same unavailable time slot.
>
> Make this a fully functional booking system connected to the actual database.
>
> Do not enable appointment booking for other categories unless specifically requested.
>
> ⸻
>
> 3. Homepage Enhancements
>
> I want to add elegant and luxurious visual sections to the existing homepage, inspired by the presentation and shopping experience of Zajel.me.
>
> Use Zajel only as inspiration. Do not copy its branding, logo, images, or exact design.
>
> IMPORTANT: Add these elements without replacing or redesigning the existing homepage.
>
> A. Main Hero Image Slider
>
> Add a beautiful, large featured image slider to showcase flower bouquets.
>
> Requirements:
>
> * Display large, high-quality bouquet images.
> * Automatically transition between images.
> * Use smooth and elegant transitions.
> * Include manual navigation arrows or indicators.
> * Allow the shop owner to upload and replace images.
> * Allow the owner to add promotional titles and short descriptions.
> * Allow the owner to choose which image appears first.
>
> B. Featured Bouquets
>
> Add a section displaying selected bouquets chosen by the shop owner.
>
> * Display elegant product images.
> * Center the product name underneath each image.
> * Display the price underneath the name.
> * Use the existing subtle price background badge.
> * Keep the product card design consistent with the rest of the website.
>
> C. Shop by Occasion
>
> Add an elegant visual section for different occasions, such as:
>
> * Graduation.
> * Weddings.
> * Newborn celebrations.
> * Openings.
> * Birthdays.
> * Anniversaries.
>
> Each occasion should lead to its relevant existing category or products.
>
> Do not create duplicate categories.
>
> D. Best Sellers
>
> Add a section showcasing popular or owner-selected products.
>
> Allow the shop owner to manage which products appear in this section.
>
> E. Floral Gallery
>
> Add a beautiful visual gallery showcasing the shop’s actual flower arrangements.
>
> Allow the owner to upload, replace, remove, and rearrange the displayed images.
>
> F. Customer Reviews
>
> Add an elegant customer reviews section with ratings and testimonials.
>
> Allow the owner to manage which reviews appear.
>
> G. Why Choose Us
>
> Add a refined section highlighting the shop’s services and advantages.
>
> Keep it minimal, elegant, and consistent with the existing brand.
>
> ⸻
>
> 4. Elegant Animated Visual Elements
>
> I want the homepage to feel more alive and luxurious through subtle animations.
>
> Implement the following:
>
> 1. Smooth automatic image transitions in the main hero slider.
> 2. Subtle floating flower petals in selected areas of the homepage.
> 3. An elegant horizontal scrolling flower gallery.
> 4. Smooth fade-in effects when images and sections enter the screen.
> 5. Gentle hover effects on bouquet images and featured cards.
> 6. Smooth transitions between homepage sections.
>
> Animation requirements:
>
> * Keep all animations subtle and elegant.
> * Avoid excessive movement.
> * Do not make the website feel busy or distracting.
> * Optimize performance for mobile and desktop.
> * Respect reduced-motion accessibility preferences.
>
> ⸻
>
> 5. Homepage Management Dashboard
>
> Create a dedicated section in the existing admin dashboard called:
>
> “Homepage Management”
>
> Give the shop owner the ability to manage the homepage independently.
>
> The owner should be able to:
>
> * Upload new bouquet images.
> * Replace the main hero images.
> * Add promotional banners.
> * Edit homepage titles and descriptions.
> * Select featured bouquets.
> * Manage the floral gallery.
> * Choose which products appear in Best Sellers.
> * Show or hide homepage sections.
> * Change the order of displayed sections.
> * Publish and unpublish content.
> * Preview changes before publishing.
>
> All uploaded images must be saved in permanent storage.
>
> Once the owner publishes changes, they must appear on the actual customer-facing homepage.
>
> Do not make this dashboard a visual mockup. All controls must work.
>
> ⸻
>
> 6. Design and User Experience
>
> Maintain the existing flower shop identity.
>
> The additional elements should have:
>
> * A luxurious floral boutique aesthetic.
> * Elegant typography.
> * Beautiful real flower photography.
> * Refined spacing.
> * Smooth animations.
> * Premium image presentation.
> * Consistent product cards.
> * Responsive layouts for mobile and desktop.
>
> The new elements should complement the current website rather than make it look like a completely different website.
>
> ⸻
>
> 7. Technical Requirements and Final Testing
>
> Before completing the task:
>
> * Save and preserve the existing project.
> * Connect all new features to the actual backend and database.
> * Make sure image uploads work.
> * Make sure homepage changes are saved permanently.
> * Test the booking process from the customer’s side.
> * Test booking management from the owner’s dashboard.
> * Test all menu navigation levels.
> * Test all homepage animations on mobile and desktop.
> * Ensure existing features continue working.
> * Ensure no existing data or functionality is lost.
>
> FINAL AND MOST IMPORTANT INSTRUCTION
>
> I am NOT asking you to redesign my website.
>
> I am asking you to develop the existing website by adding the features listed above and making only the explicitly requested changes.
>
> Preserve everything that is already completed and working.
>
> Do not replace existing components unnecessarily.
>
> Do not make changes outside the scope of this request.
>
> Implement everything carefully, test it, and make sure the final result is fully functional.
>
> The existing website must remain intact while gaining these new capabilities.

### Baianati's answers (2 questions)
| Question | Answer |
|---|---|
| Build in the prototype or straight in Laravel? | Prototype first (browser storage); moved to Laravel in Step 5 |
| Subcategories: the platform has none | A category opens its products directly; the owner can add subcategories in the Products dashboard, and then the subcategory screen appears |

### Defaults used (no question asked)
- Booking hours every day 10:00–22:00, 1-hour slots, 1 booking per slot shop-wide, bookable up to 60 days ahead, at least 3 hours' notice. All editable by the owner.
- Featured bouquets until the owner picks: the first available product of each category in the home order (8). Best sellers: hidden until the owner picks (no sales data to rank honestly).
- Occasions → existing categories: graduation 138, weddings 140, newborns 145, openings 146, birthdays 139, anniversaries 144. No new categories.
- Reviews: the platform has 0 reviews, so none are invented. Customers send reviews from the home page; they arrive hidden; the owner shows them or adds reviews received on WhatsApp/Instagram.
- Section texts and the four "why Florista" points come from the shop's own story texts (scenes.json).
- Slider until the owner uploads images: four real shop photos with the story's texts.

### What was produced
- **«أصناف»** replaces «المنيو» in every visible text (nav, titles, buttons, dashboards, scenes.json); English "Categories". The categories page heading now reads «أصناف», and its subtitle is in standard Arabic.
- **Three levels** on `menu.html`: category tiles → (subcategory tiles when a category has any) → products. Hash routes `#cat-ID` and `#cat-ID/sub-…`, breadcrumb, back button works, search still covers everything. Products dashboard: subcategory fields (AR/EN) with suggestions.
- **Advance bookings** for زينة سيارات (142) and ستاند افتتاح (146): «احجز موعداً مسبقاً» in their item sheet → `booking.html` (day, free time slot, name, phone, notes → reference number, status «بانتظار التأكيد»). `bookings.js` keeps bookings, blocked slots and settings; the slot is re-counted inside the write transaction, so two customers can never take the same slot.
- **Bookings dashboard** (`bookings-admin.html`): list with search, status and period filters; confirm, reject, done, cancel, reopen; change date/time (taken slots disabled); customer phone and WhatsApp; history per booking; working hours per day, slot length, capacity, horizon, notice; block a whole day or one slot with a reason.
- **Homepage sections** after the story: large cross-fade slider (auto 6 s with progress dots, arrows, swipe, keyboard, pause on hover/focus/hidden tab), featured bouquets and best sellers with the unified card (adds to cart), shop by occasion (arch tiles), moving photo strip (bouquet gallery photos, else shop photos), customer reviews with stars and a «شاركنا رأيك» form, "why Florista". Motion: fade-in on enter, a few petals in two sections only while on screen, gentle hover; all off with reduced motion.
- **Homepage Management** now has tabs: sections (order, show/hide, titles AR/EN, why points), main image & slider («اجعلها الأولى»), featured, best sellers (search, add, order, remove), reviews (show/hide, add, delete, order). Sections and picks are a **draft** until «نشر»; «معاينة» opens `index.html?preview=1`; «تجاهل التغييرات». Images and reviews apply at once (stated on the page).

### Checks
- Menu levels: 10 tiles → category 142 (12 products, breadcrumb, tab) → back; search «تخرج» 18 results across categories.
- Booking: validation messages; booking saved and confirmed; double booking refused (two simultaneous attempts: one saved, one refused); reschedule onto a taken slot refused; reject frees the slot; Friday closed and 90-minute slots shown in the calendar; blocked slot shown as blocked.
- Homepage: draft not visible to customers, visible in preview, visible after publish; order/hide/title changes applied; best sellers appear only when picked; customer review hidden until shown; card adds to cart; owner image replaces the default slides; autoplay, arrows; reduced motion: no autoplay, petals, strip motion or fade-in.
- Phone 375 px: no sideways scrolling on any page; desktop 1366 px. No script errors on any of the 9 pages.
- All test bookings, settings, blocks, reviews, images and homepage settings were removed afterwards; products, prices and photos untouched.

### Problems and fixes
| Problem | Fix |
|---|---|
| The booking page scrolled sideways on phones | The days row widened its grid column; columns are now `minmax(0,1fr)` with `min-width:0` |
| The booking page jumped to the selected day | Scroll the days row horizontally only (no `scrollIntoView`) |
| The booking page wrote into a removed element after a booking was sent | Stop drawing when the form is gone |
| "Change appointment" offered the current slot | Disabled and labelled «الحالي» |
| Section visibility fought with scripts that toggle `hidden` themselves | The owner's choice uses a class (`hs-off`) |

### For the next shop's migration
- Ask early which categories need appointments; build the slot check inside the database transaction (Step 5: a unique index on date + time per active booking, or a locked count when capacity > 1).
- Give every homepage section a `data-key` from the start, so order, visibility and preview come for free.
- Never seed reviews; start with a "share your opinion" form and owner approval.
- Test every new page at 375 px for sideways scrolling: grid and flex children with scrolling rows need `min-width:0`.
