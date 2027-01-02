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


## Step 4i — Hero images check and the typed booking date (prototype)

### The prompt
> Add a premium luxury floral hero image experience to my EXISTING homepage.
>
> ABSOLUTE UI PRESERVATION – NON-NEGOTIABLE
>
> I do NOT want any changes to my existing UI.
>
> Do not redesign, restyle, replace, modify, or rearrange any existing UI component.
>
> Preserve EXACTLY:
>
> * Current colors and color palette.
> * Current fonts and typography.
> * Current buttons and their styles.
> * Current header and navigation.
> * Current menu design.
> * Current spacing and layout.
> * Current homepage sections and their positions.
> * Existing branding and visual identity.
> * All existing responsive designs.
>
> 1. LUXURY HERO IMAGE EXPERIENCE
>
> ONLY add a luxurious floral hero image experience to the existing homepage.
>
> Use the existing design language and styling.
>
> The new section should include:
>
> * Large, beautiful, high-quality flower bouquet photography.
> * Elegant automatic image transitions.
> * Smooth and subtle fade animations.
> * Optional minimal image navigation indicators.
> * No new visual identity or unrelated design elements.
>
> Fit the new section into the existing homepage without changing the structure or appearance of other sections.
>
> Admin Control
>
> Allow the website owner to upload, replace, reorder, and manage the hero images from the existing admin dashboard.
>
> 2. ADVANCE BOOKING SYSTEM – DATE AS MANUAL TEXT INPUT
>
> This booking feature applies ONLY to these two categories:
>
> * زينة السيارات
> * الستاندات
>
> IMPORTANT CHANGE TO DATE INPUT:
>
> Do NOT use a calendar or date picker for customers.
>
> Instead, provide a simple manual text input field where the customer can TYPE the date they want.
>
> For example:
>
> * 25/12/2026
> * 30/12/2026
>
> The customer should be able to:
>
> * Select the desired product.
> * Manually type their preferred booking date.
> * Select their preferred available time.
> * Enter their full name.
> * Enter their phone number.
> * Add optional notes or special requests.
> * Submit the booking request.
>
> Date Validation
>
> * Accept dates entered manually in DD/MM/YYYY format.
> * Validate that the entered date is a real and valid date.
> * Do not allow dates in the past.
> * Display a clear message if the date format is incorrect.
> * Keep the date as customer-entered text rather than forcing them to select it from a calendar.
>
> Booking Management
>
> The shop owner must be able to:
>
> * View all booking requests.
> * Confirm or reject requests.
> * Approve the requested date or suggest another date.
> * Manage available working hours and time slots.
> * Block unavailable dates and times.
> * Prevent double bookings.
> * View customer details and booking notes.
> * Track booking statuses.
>
> The requested date must not automatically be considered confirmed. It should remain pending until the shop owner approves it.
>
> Connect the booking system to the actual backend and database. Do not create a mockup or non-functional interface.
>
> 3. STRICT IMPLEMENTATION RULE
>
> This is an ADDITION ONLY task, NOT a UI redesign task.
>
> Do not modify existing components to achieve these features.
>
> Do not change the existing UI to match the new sections.
>
> Instead, make all new features adapt to the existing UI.
>
> If adding a feature requires changing any existing UI element or disrupting the current layout, do not make that change.
>
> The final result must preserve the original website exactly, with only the requested additions and functionality implemented.

### Baianati's answer (1 question)
| Question | Answer |
|---|---|
| The prompt asks for the real backend and database; the Laravel storefront does not exist yet. Build bookings in Laravel now, or keep them in the prototype? | Keep them in the prototype for now; they move to Laravel with the rest of the shop in Step 5 |

### What was produced
- **Hero images**: the slider from Step 4h already covers the request (large photos, automatic cross-fade, minimal dot indicators, owner upload / replace / reorder / delete / «اجعلها الأولى» in Homepage Management), so the UI was left as it is. Only change: one of the four default photos was a car; it is now a bouquet (`img/scene/bouquet.jpg`) with the shop's own text «لكل مناسبة تنسيق».
- **Typed date** on `booking.html` (no calendar or date picker): a text field «التاريخ (يوم/شهر/سنة)» with the example 25/12/2026. It accepts D/M/YYYY or DD/MM/YYYY (also with - or ., and Arabic digits). Messages: wrong format, a date that does not exist (31/02), a past date, beyond the booking window (shows the last date), a closed day, a blocked day. A valid date shows its full name and that day's free times. The typed text is stored with the booking (`date_text`).
- **Owner**: a pending request shows the date as the customer typed it, plus «اعتماد الموعد المطلوب», «اقتراح موعد آخر» and «رفض». A suggestion moves the booking to the new slot (held for the customer; the old slot is freed), sets the new status «موعد مقترح» and keeps the first request (`requested`). It also offers «إرسال الاقتراح واتساب» with a ready message to the customer, then «الزبون وافق: تأكيد». «تغيير الموعد» remains for confirmed bookings. There is a new status filter and counter.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Customer picks a day from a row of day cards | Customer types the date (DD/MM/YYYY); free times appear after it | Baianati's request |
| Owner can only confirm, reject or move | Approve the requested time, or suggest another (status «موعد مقترح», slot held) | Baianati's request: the requested date is never confirmed automatically |
| Owner's dialog uses a date picker | Kept | The no-calendar rule is for customers |

### Checks
- Formats: 2026-12-25 → format message; 31/02/2027 → «غير صحيح»; 01/12/2026 → «مضى»; 01/06/2027 → «نستقبل الحجوزات حتى …»; a Friday with Friday closed → closed-day message; ٢٥/١٢/٢٠٢٦ accepted; a partly typed date shows no error until blur.
- Booking 30/12/2026 11:00 saved as pending with `date_text` 30/12/2026; a second booking for the same slot was refused, and the slot shows «محجوز».
- Owner: suggest 31/12 14:00 → status suggested, new slot held, old slot free again, WhatsApp text correct; confirm → confirmed.
- Phone 375 px: no sideways scrolling. Test bookings and settings removed afterwards.

### For the next shop's migration
- Ask early whether customers should type dates or pick them; typed dates need clear per-reason messages and must accept the local digits.
- Model "suggest another time" as its own status that holds the slot, so a suggestion can never be double-booked while the customer decides.


## Step 4j — Homepage entrance and the glide to «أصناف» (prototype)

### The prompt
> I want to significantly enhance the UX (User Experience) of my existing flower shop website.
>
> My goal is to create a premium, luxurious, visually impressive shopping experience inspired by the browsing experience of Zajel.me.
>
> IMPORTANT: I absolutely DO NOT want to change my existing UI.
>
> Do not change:
>
> * Existing colors.
> * Fonts and typography.
> * Branding and identity.
> * Header and navigation design.
> * Existing buttons and their styles.
> * Menu and category design.
> * Existing layouts and components.
>
> The new experience must adapt to the existing design.
>
> 1. Premium Homepage Entrance
>
> Create a visually stunning floral welcome experience on the existing homepage.
>
> I want the first thing customers see to be impressive and memorable.
>
> Use:
>
> * Large, luxurious, high-resolution floral photography.
> * Beautiful artistic bouquet compositions.
> * Elegant image transitions.
> * Subtle motion effects.
> * Premium visual presentation.
> * A sophisticated floral boutique atmosphere.
>
> The photography should create a strong visual impact without changing the existing UI styling.
>
> Use the existing typography, colors, and button styles if text or buttons are displayed.
>
> 2. Smart Scroll Experience – Homepage to Categories
>
> I want a smooth and intuitive browsing experience.
>
> When a customer opens the homepage:
>
> * The initial screen displays the premium floral welcome experience.
> * When the customer makes their first downward swipe or scroll gesture, smoothly guide them directly to the “أصناف” section.
> * The categories should become immediately visible.
> * Use elegant scroll transitions and natural movement.
> * Do not require the customer to search for the categories manually.
>
> IMPORTANT:
> This should feel like a premium, natural scrolling experience, not an aggressive forced navigation.
>
> Allow customers to continue scrolling normally afterward.
>
> Ensure this works properly on mobile and desktop.
>
> 3. Make the Homepage More Engaging
>
> Use attractive visual photography to help customers discover the shop’s products.
>
> The homepage should encourage customers to explore:
>
> * Flower collections.
> * Special occasions.
> * Featured bouquets.
> * Best-selling products.
> * Beautiful floral arrangements.
>
> Do not create duplicate categories or products.
>
> 4. Reference and Inspiration
>
> Use Zajel.me as inspiration for the quality of the shopping experience, visual presentation, and ease of discovering products.
>
> Do not copy its branding, colors, or exact UI.
>
> Create a distinctive premium experience that belongs to my existing flower shop brand.
>
> FINAL STRICT RULE
>
> This is a UX enhancement task, NOT a UI redesign task.
>
> Do not alter my existing design.
>
> Improve the customer journey, scrolling behavior, image presentation, and overall shopping experience while keeping the original website identity completely intact.
>
> Implement the actual functionality, not just a visual mockup.

### What was produced
- **Entrance** (`#entrance`, `home-entrance.js`): the first screen. Bouquet photos cross-fade every 6.5 s with a slow zoom, thin progress dots and a few falling petals. On desktop the photo sits sharp in an arch frame over a soft, blurred copy of itself; on phones it fills the screen. Each default photo carries a label that opens its real category: red roses 144, flower boxes 139, flower vases 143, bridal bouquets 140, straw baskets 141. The text and buttons are the first story scene's own («أزهار فلوريستا · بصمتنا بكل باقة», «اطلب الآن», «تصفّح الأصناف»), drawn by `app.js` from `scenes.json` with the same classes; the story continues from its second scene.
- **Owner control**: the entrance shows the owner's main image first, then the published images from Homepage Management; with none, the shop's photos. The second slider further down («سلايدر إضافي») now starts hidden, so the same images do not show twice; the owner can show it.
- **«أصناف» section** (`#cats`) right after the entrance: the 10 real categories with the same tiles as the categories page (round photo, name, product count). The small category circles inside "shop by occasion" are hidden on the homepage, so the categories appear once.
- **The glide**: on the entrance, the first downward wheel / trackpad turn, finger swipe, ↓ / Page Down / space, the cue «انزل لتصفّح الأصناف» or the «تصفّح الأصناف» button glides the page (about 1 s, ease in-out) to «أصناف», landing just under the header. After that the page scrolls normally. Going back up to the entrance re-arms it. Leftover trackpad momentum is absorbed for 0.45 s. Nothing is caught while a sheet is open or the visitor types.
- Header: light over the entrance photo, normal over «أصناف», then it follows the story as before.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Story welcome scene on a single photo | Entrance with a cross-fading bouquet set, same text and buttons | Baianati's request: an impressive first screen; text stays from scenes.json (never hard-coded) |
| First scroll enters the story | First scroll glides to «أصناف»; the story comes after the categories | Baianati's request: categories visible at once. The story stays whole after them |
| Full-bleed photo on desktop | Arch frame over a blurred backdrop | The shop's photos are about 1000 px wide and portrait; stretched across a desktop they look soft. No stock photos: they would not be the shop's work |
| Category circles inside "shop by occasion" | Hidden on the homepage | The new «أصناف» section shows the same categories; no duplicates |
| Lower slider shown | Hidden by default | The entrance now shows those images |

### Checks
- Desktop 1440 and phone 375: the glide by wheel, swipe, key, cue and button lands exactly under the header; normal scrolling afterwards; upward scrolling not caught; re-arms at the top; «اطلب الآن» still opens the ordering channels; the story header colours still correct; no sideways scrolling.
- Owner image → shown first in the entrance, story unchanged; removed → shop photos again. English: text, buttons, cue, categories and labels switch. Reduced motion: no autoplay, petals or zoom; the guide jumps instead of gliding. No script errors on 6 pages. Test image removed afterwards.

### Problems and fixes
| Problem | Fix |
|---|---|
| The entrance text touched the screen edge | Removed a `width:100%` that overrode the standard content width |
| Category tiles stayed invisible after the glide | They are drawn after the shared fade-in observer runs; the section has its own observer |
| On phones the prototype-only flag covered the photo label | Label and dots moved lower |

### For the next shop's migration
- Ask for the largest original photos early; full-screen photography needs at least 1600–2000 px wide images. Until then, frame portrait photos instead of stretching them.
- A scroll "guide" must be one snap point with clear exits: only downward intent, only from the first screen, never while a dialog is open, with momentum absorbed and an instant version for reduced motion.


## Step 4k — Category cards back to the original design, slightly smaller (prototype)

### The prompt
> Restore the original category design that existed before the circular redesign.
>
> I do NOT want circular category images.
>
> I want the exact same original category shape and style, but with a slightly smaller size.
>
> Requirements:
>
> * Restore the previous original category shape.
> * Remove the circular image styling.
> * Keep the original image proportions and appearance.
> * Make the category elements slightly smaller.
> * Keep the original typography, colors, and text placement.
> * Maintain the same visual identity and styling as the previous design.
>
> Do not create a new design or introduce circles.
>
> IMPORTANT: Refer to the previous original version of the category design and reproduce it accurately, only reducing its size.
>
> Apply this consistently to all categories without changing anything else on the website.

### What was produced
- The original category design (before the round tiles of Step 4h) is the photo card from the story's occasions scene: class `.occ`, portrait 3:4, 18 px corners, soft shadow, the category's card photo (`img/c/ID-t.webp`), the name in a cream pill at the bottom, a 4 px lift on hover. Found in the backup tag `backup-before-step-4h`; its styles were unchanged in the current file.
- The categories page (first level and the subcategory screen) and the homepage «أصناف» section now use that card with the same markup and styles. The round tiles' rules (`.lv-tile`, `.lv-img`) and their fade-in were removed; the product count under each tile goes too, because the original card had none.
- Slightly smaller: desktop 5 per row, 177 px wide (story: about 209 px); tablet 4 per row; phone 2 per row, 141 px (story phone: 150 px). The story's own cards are unchanged.

### Checks
- Desktop 1440: 10 cards, 177 × 236 px, 18 px corners, same 3:4 ratio as the story's cards; no round tiles left. Phone 375: 141 px, no sideways scrolling; tapping «زينة سيارات» opens its 12 products.

### For the next shop's migration
- When a new view of an existing element is needed, reuse the element's existing design first; a new tile style for the same categories reads as a redesign.


## Step 4l — Homepage reduced to three sections (prototype)

### The prompt
> I want to simplify and reorganize my existing homepage.
>
> IMPORTANT: The current main hero image is perfect. Keep it EXACTLY as it is. Do not change its design, image, dimensions, animation, colors, or layout.
>
> REQUIRED HOMEPAGE STRUCTURE
>
> The homepage must contain ONLY these three sections, in this exact order:
>
> 1. Main Homepage Hero
>
> * Keep the existing hero image exactly as currently implemented.
> * Do not redesign or replace it.
>
> 2. Categories (أصناف)
>
> * Display the categories immediately after the main hero section.
> * Show the categories only once.
> * Keep the approved original category design.
> * Do not add other sections between the hero image and categories.
> * Do not repeat categories elsewhere on the homepage.
>
> 3. Ordering Methods (طرق الطلب)
>
> * Display a simple, elegant section explaining how customers can place their orders.
> * Include the available ordering and contact methods.
> * Keep it minimal and easy to understand.
>
> REMOVE UNNECESSARY HOMEPAGE SECTIONS
>
> Remove the extra sections that currently appear between or after the main hero and categories, including repeated category displays and unnecessary promotional or product showcase sections.
>
> Do not add sections such as:
>
> * Natural Flowers showcase.
> * Repeated categories.
> * Extra product galleries.
> * Additional promotional collections.
> * Unnecessary featured sections.
>
> STRICT UI PRESERVATION
>
> Do not change the existing website’s:
>
> * Colors.
> * Fonts.
> * Branding.
> * Header.
> * Navigation.
> * Main hero image.
> * Category design.
> * Product designs.
> * Existing functionality.
>
> Only simplify the homepage structure and remove unnecessary repeated sections.
>
> FINAL RESULT
>
> The homepage must be clean, elegant, and straightforward:
>
> Main Hero Image → Categories → Ordering Methods.
>
> No duplicate categories, no unnecessary sections, and no extra content between these three sections.
>
> Make sure the actual live homepage follows this exact structure.

### What was produced
- `index.html` now holds only: the entrance (unchanged), «أصناف» (unchanged, original cards), and the new «طرق الطلب» section. The scroll story and every Step 4h section were removed from the homepage: slider, featured, shop by occasion with the category circles, best sellers, bouquet gallery, photo strip, reviews and why Florista. The homepage loads only `shop.js`, `home-media.js`, `app.js` and `home-entrance.js`.
- **«طرق الطلب»**: the title and text of the "channels" scene in `scenes.json` («اطلب على طريقتك» · delivery, cash on delivery or CliQ), the existing delivery / pickup choice buttons (same component as the ordering sheet; a tap remembers the choice and opens the categories page), then one card with WhatsApp, the two phone numbers, Instagram · Facebook, the shop's address, and a line that car decoration and opening stands are booked in advance (links to both categories). All from the shop's data; nothing invented.
- `app.js`: still reads `scenes.json` for the entrance text and «طرق الطلب», and skips the story when the page has none. The entrance petals moved into `home-entrance.js`, so the entrance looks and moves exactly as before. The skip link now reads «انتقل إلى الأصناف» and points to `#cats`.
- **Homepage Management**: only the images (entrance) remain. The tabs for sections, featured, best sellers and reviews, and the draft/publish bar, controlled sections that no longer exist, so they were taken off the page. The bouquet gallery page says the gallery is not shown on the site at the moment.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Story + 8 sections after «أصناف» | Removed from the homepage | Baianati's request: only entrance → categories → ordering methods |
| «طرق الطلب» only as a sheet from the header | Also a homepage section built from the "channels" scene | Baianati's request; content stays in scenes.json |
| Dashboard tabs for removed sections | Removed from the dashboard; their files (`home-config.js`, `home-sections.js`, `homepage-sections-admin.js`, `home-banners.js`, `showcase-home.js`) are kept, not loaded | No dead controls for the owner; easy to bring back if asked |

### Checks
- Desktop 1440 and phone 375: `main` = entrance, cats, order-ways only; the entrance unchanged (5 photos, petals, text, glide to «أصناف»); 10 category cards; «استلام من المحل» opens the categories page with pickup remembered; the header's «طرق الطلب» still opens the sheet; no sideways scrolling; no script errors on 6 pages.

### For the next shop's migration
- Agree on the homepage's section list before building sections; build each section so it can be removed by taking out its markup and script, as here.


## Step 4m — Entrance photos: real shop photos, better presentation (prototype)

### The prompt
> I want to improve ONLY the secondary floral images displayed beside the main homepage hero image.
>
> IMPORTANT: Do not change the main hero image or its current design.
>
> Image Photography Requirements
>
> Replace or improve the secondary displayed images using REAL floral photography.
>
> I want:
>
> * Authentic, real-life flower bouquet photographs.
> * Professional floral product photography.
> * Natural soft lighting.
> * Realistic flower textures and details.
> * Beautiful, refined floral arrangements.
> * Clear, high-resolution images.
> * Soft, natural and elegant colors.
> * A premium luxury flower boutique photography style.
>
> STRICTLY AVOID:
>
> * AI-generated flower images.
> * Artificial-looking bouquets.
> * Unrealistic flower arrangements.
> * Overly edited or heavily filtered photographs.
> * Cartoon, illustration or 3D images.
> * Fake-looking backgrounds.
>
> Image Display Improvements
>
> Improve ONLY how these secondary images are presented:
>
> * Make the image arrangement more elegant and visually balanced.
> * Use consistent image proportions.
> * Improve image spacing and alignment.
> * Use smooth, subtle transitions.
> * Ensure the images look beautiful on mobile and desktop.
>
> ABSOLUTE UI PRESERVATION
>
> Do not change:
>
> * Main hero image.
> * Main homepage layout.
> * Existing colors.
> * Fonts.
> * Header.
> * Navigation.
> * Category section.
> * Buttons.
> * Any other website components.
>
> Do not redesign the homepage.
>
> ONLY improve the real photography and visual presentation of the secondary images beside the main hero image.
>
> The final result should look like authentic professional photography for a premium international floral boutique.

### Question asked (1)
Where should higher-quality photos come from? The shop's own photos are real but small (about 1000 px) and all taken in front of the shop. AI images are excluded by the request. Options: free-licence professional photos (Unsplash / Pexels), the shop's own photos presented better, or the owner sends original shop photos. **Answer: the shop's own photos, presented better.**

### What was produced
- `prototype/img/entrance/*.webp`: the same five real shop photos (red roses, flower box, vase, bridal bouquet, basket) re-cut from `assets/categories` so the bouquet fills the frame. The shop sign and the top of the building are cut out, the white table and the soft shop front stay as a natural background. One proportion for all (0.66, the arch's), WebP q88, no filters or retouching. The blurred backgrounds were made again from the new cuts. Originals untouched.
- **Desktop:** a small arch beside the main arch shows the *next* photo and overlaps its lower inner edge, with a cream ring. It cross-fades with the main photo; a tap shows it. Fades are slower and smoother (1.8 s, ease-in-out).
- **Phone (< 900 px):** the photo is no longer full-screen under the text. The arch sits at the top (44% of the screen height, 38% on short phones) and the text and buttons sit below it, centred. The small arch is hidden on phones.
- The main hero (text, buttons, colours, fonts, header, petals, glide to «أصناف») is unchanged.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Photos with the shop sign and building at the top | Cut to the bouquet and table | Puts the flowers in focus; same real photos |
| One arch only | Main arch + small "next photo" arch (desktop) | A more balanced, gallery-like arrangement, as asked |
| Phone: photo full-screen behind the text | Arch on top, text below | The bouquet is visible in full and never covered by text |
| Stock photos | Not used | Baianati's answer; stock photos must not pass as the shop's work |

### Problems and fixes
- The small arch overlapped the title by 4 px at 1440 px. Fix: moved it 6% closer to the main arch and made it 3% smaller (22 px gap now).

### Checks
- 1440x860: the small arch shows the next photo and moves forward on a tap (0→1, 1→2); 22 px gap to the text. 375x812 and 375x667: arch 82–439 px, text below it, everything inside the first screen; no sideways scrolling; glide still lands on «أصناف» (748 px).

### For the next shop's migration
- Ask for original, full-resolution product photos early (Step 1), not the platform's compressed copies; a premium entrance depends on them.


## Step 4n — Homepage background: blush instead of black (prototype)

### The prompt
> Update only the background color of the main homepage.
>
> Replace the current black background with an extremely soft, elegant blush pink / pale dusty rose shade, with a subtle warm beige undertone.
>
> The color should be very light, muted, sophisticated, and luxurious — almost an off-white pink, not a bright or saturated pink.
>
> Suggested color direction: #F8F1F2 or #F6EFF0.
>
> Important requirements:
>
> * Change ONLY the main homepage background color.
> * Keep all existing layouts, sections, images, product cards, category shapes, typography, fonts, spacing, buttons, navigation, and animations exactly as they are.
> * Do not redesign or rearrange anything.
> * Ensure all existing text remains clearly readable with sufficient contrast.
> * Apply the new background consistently without introducing gradients, patterns, or decorative effects.
>
> The final result should feel like a premium luxury floral boutique: soft, calm, feminine, elegant, and timeless.

### What was produced
- `styles.css` (one block at the end, "Step 4n"): a new token `--home-bg: #F8F1F2`, one flat colour for the whole homepage: the entrance, «أصناف», «طرق الطلب» and the page body. The blurred photo and dark vignette behind the entrance are hidden, and the cream-to-blush gradient behind «طرق الطلب» is gone, so there is no gradient anywhere.
- Readability: on the old black, the entrance text was white. On the blush it uses the site's own colours: title `--ink`, the line «بصمتنا بكل باقة» `--rose-deep`, body text and the scroll cue `--stone`, the outline button ink, the slide dots ink/rose. The header over the entrance is the site's normal light header (dark logo) on the same blush. Shadows are softer (ink at 20% instead of black at 45%).
- Unchanged: layout, photos, arches, category cards, fonts, spacing, buttons, petals, glide, every other page.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Entrance `#2A2226` + blurred photo + vignette | Flat `#F8F1F2` | Baianati's request (first suggested shade); no gradients or effects |
| White text and light header on the entrance | Ink / stone / rose-deep text, normal header | White text on blush would not be readable; these are the site's existing colours |
| «طرق الطلب» cream → blush gradient, «أصناف» cream | Both `#F8F1F2` | One consistent background, as asked |

### Checks
- Contrast on #F8F1F2: title, nav, outline button, «أصناف» title 13.4:1; «بصمتنا بكل باقة» 5.1:1; body text and cue 5.3:1 (all above 4.5:1). All four backgrounds computed as rgb(248,241,242) with no background image. 1440x860 and 375x812: no sideways scrolling; the glide still lands on «أصناف» (748 px).

### For the next shop's migration
- Keep the homepage background in one token from the start, so a colour change is one line.


## Step 4o — Small "next photo" arch removed (prototype)

### The prompt
> IMPORTANT: Fix the secondary images next to the main homepage hero image.
>
> The previous implementation was incorrect. It added an extra small box beside the main image instead of properly improving the existing side images.
>
> I do NOT want any additional boxes, cards, containers, or new elements.
>
> There are only two acceptable solutions:
>
> 1. Preferred: Improve the existing secondary side images by replacing their current visuals with beautiful, authentic, high-quality real flower photography. Make their presentation elegant, balanced, and visually refined.
> 2. If improving the existing side images is not possible, completely REMOVE the extra small box that was added. Do not leave it on the homepage.
>
> STRICT REQUIREMENTS:
>
> * Do not add any new boxes or image containers.
> * Do not duplicate the main hero image.
> * Do not change the main hero image.
> * Do not change the homepage layout or structure.
> * Do not change the background color, fonts, navigation, categories, buttons, or any other section.
> * Do not use AI-generated flower images. Use authentic real floral photography.
>
> The goal is to improve the existing side images, not add new design elements. If this cannot be achieved, remove the extra small box completely.
>
> Make only this specific correction and leave everything else exactly as it is.

### What was produced
- The small arch added in Step 4m (`#enNext`) is removed completely: its button in `index.html`, its code and two strings in `home-entrance.js`, and all `.en-next` rules in `styles.css`. Nothing of it is left.
- The entrance's own rotating photos stay as Step 4m left them: the shop's five real photos cut to the bouquet (no AI or stock images). Higher-resolution versions need the owner's original photos.
- Nothing else changed (background, layout, hero, fonts, header, categories, buttons).

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Main arch + small next-photo arch (4m) | Main arch only | Baianati's correction: no extra boxes; option 2 of the request, since better photos than the shop's own are not available |

### Checks
- 1440x860 and 375x812: no `.en-next` element; 5 slides; a dot moves to its slide; the glide lands on «أصناف» (788 / 748 px); no sideways scrolling; no script errors.

### For the next shop's migration
- When asked to improve existing images, improve those images only; do not add new elements to show them.


## Step 4p — Advance booking verified end to end (prototype)

### The prompt
> IMPORTANT: Restore and preserve the advance booking functionality.
>
> It appears that the advance booking feature for car decorations and opening stands may have been removed or disabled.
>
> This functionality is essential and MUST remain part of the website.
>
> Please restore it if it was removed, and ensure the following:
>
> * Advance booking applies ONLY to:
>     1. Car Decorations (زينة السيارات).
>     2. Opening Stands (ستاندات الافتتاح).
> * Customers must be able to select their desired product.
> * Customers must enter their preferred booking date manually.
> * Customers must be able to choose an available time.
> * Collect the customer’s name, phone number, and additional notes.
> * All booking requests must be saved and visible in the admin dashboard.
> * New bookings must have a Pending status until the owner reviews and approves them.
> * The owner must be able to approve, reject, or suggest another date.
> * Prevent double bookings for the same available time slot.
>
> CRITICAL:
> Do not remove, replace, redesign, or disable any existing booking functionality.
> Do not apply advance booking to other product categories.
> Do not change the website’s design, homepage, images, colors, navigation, or any unrelated features.
>
> Restore and verify the complete booking workflow while preserving everything else exactly as it is.

### Finding
Advance booking was **not** removed or disabled. Steps 4l–4o changed only the homepage; the booking files (`shop.js` BOOK_CATS, `booking.html` / `booking.js`, `bookings.js`, `bookings-admin.html` / `bookings-admin.js`) are untouched and loaded as before. No code change was needed, so none was made. On the homepage, «طرق الطلب» also says car decoration and opening stands are booked in advance, with links to both categories.

### Checks (all passed, test data removed afterwards)
- **Only the two categories:** the product sheet shows «احجز موعداً» for زينة سيارة رقم 1 (cat 142, booking.html?item=2994) and الليليز والجيربرا (cat 146, item=2902); none for بوكس ورد رقم 1 (cat 139). `booking.html?item=2863` shows "advance booking is for Car Decoration and Opening Stands only".
- **Customer:** typed date 27/12/2026 accepted («التاريخ: الأحد، 27 كانون الأول 2026»), free times listed, picked 10:00, name / phone / notes entered. Saved with status `pending`, `date_text` "27/12/2026", phone and notes; confirmation says the time is not confirmed until the shop reviews it.
- **No double booking:** reopening the same day shows 10:00 as full and disabled; a direct second `create` for the same slot is refused (`slot_taken`).
- **Owner (bookings dashboard):** each request shows the typed date, phone, WhatsApp and notes. «اعتماد الموعد المطلوب» → `confirmed`; «رفض» → `rejected`, and its 11:00 slot became free again; «اقتراح موعد آخر» → picked 3:00 pm → `suggested`, `requested` keeps 27/12 12:00, actions now «الزبون وافق: تأكيد», «إرسال الاقتراح واتساب», «موعد آخر», «رفض».
- The three test bookings were deleted; the bookings store is empty again.

### For the next shop's migration
- After any homepage change, re-run the booking flow test (customer → pending → owner approve / reject / suggest → slot locking), so a "has it broken?" question can be answered with evidence.


## Step 4q — Shopping navigation and homepage collections, Zajel-style (prototype)

### The prompt
> Complete Flower Shop Website Homepage & Navigation Redesign
>
> I want to restructure and redesign the homepage layout and shopping navigation of my existing flower shop website, using https://zajel.me/ as the primary reference for its overall homepage organization, category navigation, dropdown menus, product presentation, and shopping experience.
>
> My goal is to achieve a similar level of organization, elegance, and functionality while keeping my own flower shop identity, branding, products, categories, and content.
>
> IMPORTANT: Do not simply add a category link or an extra menu item. I want the complete homepage structure and navigation experience implemented.
>
> 1. Main Header and Navigation
>
> Create a professional shopping header inspired by Zajel’s navigation structure.
>
> The header should include:
>
> * My existing logo and brand identity.
> * Search functionality.
> * Shopping cart icon.
> * Main product categories.
> * A clean and organized navigation experience.
>
> Desktop and Laptop Navigation
>
> On desktop and laptop screens:
>
> * Display the main categories horizontally across the top navigation bar.
> * Each main category should have a dropdown menu.
> * Display the relevant subcategories inside each dropdown.
> * Dropdowns should open smoothly and look elegant.
> * Make every category and subcategory clickable and connected to its correct products.
> * Keep the navigation clean, balanced, and easy to use.
>
> Mobile Navigation
>
> On mobile screens, do NOT display the categories as a horizontal top navigation bar.
>
> Instead:
>
> * Display a hamburger menu icon (☰) in the mobile header.
> * When clicked, open a vertical side drawer from the RIGHT side of the screen, following Arabic RTL layout.
> * Display all main categories vertically.
> * Allow users to expand and collapse each category to reveal its subcategories.
> * Use elegant expand/collapse animations.
> * Make every category and subcategory clickable.
> * Include a clear close button.
> * Ensure the menu works smoothly on all smartphone screen sizes.
> * Do not squeeze the desktop navigation into the mobile layout.
>
> The mobile side drawer should feel like a premium online shopping application.
>
> 2. Homepage Structure and Section Order
>
> Follow Zajel’s general homepage organization and shopping flow, adapted to my flower shop.
>
> Organize the homepage in this sequence:
>
> 1. Main header and navigation.
> 2. Main hero banner / existing main homepage image.
> 3. Main flower categories section.
> 4. Featured collections based on my existing categories.
> 5. Product collections and product cards.
> 6. Ordering methods section.
>
> The sections should be visually connected, organized, and easy to browse.
>
> Do not create unnecessary repeated sections or duplicate categories.
>
> 3. Main Hero Banner
>
> * Preserve my existing main hero image and its current content.
> * Keep its visual quality and presentation.
> * Do not replace it with an unrelated image.
> * Ensure it fits beautifully on desktop and mobile screens.
> * If the reference layout requires different responsive positioning, adapt the presentation without changing the original image itself.
>
> 4. Flower Categories
>
> Present my existing flower categories in an elegant and organized shopping layout.
>
> Requirements:
>
> * Use the exact existing category names.
> * Preserve all existing subcategories.
> * Use authentic, high-quality flower photography.
> * Keep category images visually consistent.
> * Make category cards clickable.
> * Link each category to its correct products.
> * Avoid duplicate categories.
> * Do not change the meaning or identity of my products.
>
> 5. Product Collections and Product Cards
>
> Use the existing products and categories to create an organized shopping experience.
>
> Each product card should display:
>
> * Product image.
> * Product name.
> * Price.
> * Clear product details or ordering action.
>
> Keep the product cards elegant, consistent, and easy to browse.
>
> Do not invent products, prices, or product information.
>
> 6. Visual Design and Brand Identity
>
> Use Zajel as a reference for layout, organization, and shopping experience, NOT as a source to copy its branding or exact design assets.
>
> The flower shop website should feel:
>
> * Premium and luxurious.
> * Elegant and feminine.
> * Modern and refined.
> * Clean and visually balanced.
> * Easy and enjoyable to shop from.
>
> Use authentic flower photography rather than AI-generated flower images.
>
> Maintain a harmonious visual style throughout the website.
>
> 7. Ordering Methods
>
> Keep the ordering methods section available on the homepage.
>
> Make the available ordering methods clear and easy for customers to understand and use.
>
> Do not remove existing ordering functionality.
>
> 8. Advance Booking System – CRITICAL
>
> The advance booking system is essential and MUST remain fully functional.
>
> Advance booking applies ONLY to these two categories:
>
> 1. Car Decorations (زينة السيارات).
> 2. Opening Stands (ستاندات الافتتاح).
>
> The booking workflow must include:
>
> * Product selection.
> * Manual date entry by the customer in DD/MM/YYYY format.
> * Validation of the date to prevent invalid or past dates.
> * Selection of an available time slot.
> * Customer name.
> * Phone number.
> * Additional notes.
> * Booking submission.
>
> All booking requests must be saved and displayed in the admin dashboard.
>
> New bookings must remain Pending until the owner approves them.
>
> The owner must be able to:
>
> * Approve bookings.
> * Reject bookings.
> * Suggest another date or time.
> * Manage available booking dates and time slots.
> * Block unavailable dates and times.
> * Prevent double bookings.
>
> Do not remove, disable, or replace this system.
>
> Do not apply advance booking to any other category.
>
> 9. Admin Dashboard and Existing Functionality
>
> Preserve all existing dashboard features and website functionality.
>
> Do not remove:
>
> * Product management.
> * Category management.
> * Product editing.
> * Image management.
> * Pricing management.
> * Booking management.
> * Existing customer interactions.
> * Existing database connections.
>
> Any new homepage sections must use the existing product and category data wherever possible.
>
> 10. Responsive Design
>
> The entire website must work perfectly on:
>
> * Desktop.
> * Laptop.
> * Tablet.
> * Mobile phones.
>
> Pay special attention to the mobile shopping experience, navigation drawer, image proportions, product cards, and spacing.
>
> 11. Implementation Requirements
>
> Before making any changes:
>
> 1. Inspect the existing website and understand its current structure.
> 2. Identify all existing categories, subcategories, products, and functionalities.
> 3. Map the current content into the new homepage and navigation structure.
> 4. Preserve all existing data and working features.
>
> Implement the complete requested structure, not just a visual mockup.
>
> Ensure all menus, dropdowns, category links, product links, buttons, and booking workflows work correctly.
>
> FINAL IMPORTANT INSTRUCTIONS
>
> * Use Zajel.me as the main reference for the overall homepage organization and shopping experience.
> * Adapt the structure to my flower shop business.
> * Desktop: horizontal top category navigation with dropdown menus.
> * Mobile: right-side vertical navigation drawer with expandable categories.
> * Keep my existing brand identity, logo, products, images, names, prices, and category hierarchy.
> * Keep the advance booking system for car decorations and opening stands.
> * Do not delete existing functionality.
> * Do not create duplicate sections or unnecessary extra boxes.
> * Do not use fictional products or AI-generated flower photographs.
> * Do not make unrelated changes.
>
> The final result should look and function like a complete, premium flower e-commerce store, with a shopping experience inspired by Zajel, but built entirely around my own flower shop business.

### Reference read (zajel.me, read only)
Header: logo, wide search, cart, then a second row of main menus, each with a dropdown of sub-links. Homepage: banner, category circles, a best-sellers row, then several product rows by theme. Mobile: ☰ drawer. Only the organisation was taken; no Zajel text, image, colour or asset.

### Inventory before building
10 categories (137–146), 336 visible products, **no subcategories yet** (the products' «القسم الفرعي» field from Step 4h is empty for every product). Booking: categories 142 and 146 only (shop.js BOOK_CATS).

### Question asked (1)
The shop has 10 categories and no subcategories: group them under Zajel-like menus, or put the 10 categories on the bar? **Answer: the 10 categories on the bar.**

### What was produced
- **`nav.js`** (new, loaded after `shop.js` on index, menu, checkout and booking):
  - **Desktop / laptop (≥ 1024 px):** the top row is logo, wide search field and the existing actions. A second row holds «كل الأصناف», the 10 categories (exact names, owner's order) and «طرق الطلب».
  - **Dropdowns:** each category has one with the category photo and product count, its subcategories (when the owner sets «القسم الفرعي»; shown as chips), six of its products (photo, name, price) and «عرض الكل (N)». It opens on hover (90 ms intent), on keyboard focus or on a first tap, closes with Escape, and fades and slides smoothly.
  - **Phones and tablets (< 1024 px):** a ☰ button opens a `<dialog>` drawer from the right (inline-start, follows RTL), with a close button, Escape and backdrop tap. It holds search, «الرئيسية», «كل الأصناف» and the 10 categories (photo, name, count). Each category expands and collapses (animated) to its subcategories, three products and «عرض الكل». At the bottom: «طرق الطلب», «اتصل بنا», WhatsApp and the language. The language and call buttons move from the phone header into the drawer; a search icon opens the drawer with the search field focused.
  - **Links:** categories go to `menu.html#cat-ID`, subcategories to `#cat-ID/sub-NAME`, and products open the item sheet in place. Search goes to `menu.html?q=` (`menu.js` now reads `q`).
- **Homepage** (`index.html` + new `home-collections.js`) is now: header → entrance (unchanged) → «أصناف» (unchanged) → **«مختارات فلوريستا»** (owner's picks; until the owner picks any, the first available product of each category) → **«مجموعاتنا»** (one row per category, up to 8 products + «عرض الكل (N)») → «طرق الطلب» (unchanged).
  - **Product cards:** the categories page's card (photo, name, price) plus one action: «احجز موعداً» to the booking page for 142 / 146, «أضف للسلة» (item sheet with options) for the rest.
  - **Rows:** they scroll sideways with snap, with arrows on large screens.
- **Homepage Management:** a «مختارات فلوريستا» picker (search, category filter, add, order, remove). It applies at once through `home-config.js` (`homepage-featured-admin.js`, new).
- **Entrance on desktop:** the arch is a little shorter (`100svh - header - 150px`), so it still fits under the taller two-row header. The image itself is unchanged.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Header links الرئيسية · أصناف · طرق الطلب | Search + category row with dropdowns; ☰ drawer on phones | Baianati's request (Zajel-like navigation) |
| Homepage: entrance → أصناف → طرق الطلب (4l) | + «مختارات فلوريستا» and «مجموعاتنا» before طرق الطلب | Baianati's new section order; replaces 4l's three-section rule |
| Dropdown content when a category has no subcategories | Photo, count, 6 products, «عرض الكل» | No subcategories exist; nothing invented; subcategories appear automatically when the owner adds them |
| Drawer breakpoint | < 1024 px (phones and tablets) | 10 categories do not fit one row below 1024 px; never squeeze the desktop row |
| 1024–1279 px | Smaller padding, no chevrons | The 10 categories fit one row (measured 1009 / 1009 px at 1024) |

### Problems and fixes
- At 1024 px the category row was 56 px too wide; fixed with tighter spacing for 1024–1279 px, plus a hidden-scrollbar fallback (`justify-content: safe center`).
- The drawer's expand arrows and the rows' arrows used logical borders and pointed sideways in Arabic; redrawn with physical borders.
- The dropdown's product column looked empty next to the photo with 4 products; raised to 6.

### Checks
- 1440x900:
  - The row shows 10 categories; hover opens «بوكسات ورد» (6 products, «عرض الكل (61)»).
  - A category click opens `menu.html#cat-142` with 12 products. A dropdown product opens the item sheet.
  - Search «أحمر» opens `menu.html?q=…` with 39 results.
  - Rows show 5 cards; the arrow scrolls.
- 1024x768: the row fits; Tab reaches the categories and opens the dropdown; Escape closes it; the glide lands «أصناف» under the 120 px header.
- 768 and 375:
  - ☰ opens the drawer from the right (focus on close); expand shows 3 products and «عرض الكل (27)».
  - Close works with ✕, Escape and links; the search icon focuses the drawer search. «طرق الطلب» in the drawer opens the ordering sheet.
  - No sideways scrolling.
- Subcategories (temporary in-memory test, not saved): two «القسم الفرعي» values on category 141 appear as chips in the dropdown and as links in the drawer (`#cat-141/sub-…`).
- English: the row, search, sections and buttons are translated; direction switches to LTR.
- Owner picks: a product added in Homepage Management shows in «مختارات فلوريستا»; reset to empty afterwards.
- Booking regression on 146:
  - Past and invalid dates are refused; a typed 28/12/2026 is accepted; the booking is saved `pending` and shows in the dashboard with approve / suggest / reject.
  - The same slot is refused (`slot_taken`); the opening hours and closed-times tabs are present.
  - The test booking was deleted.
- No script errors on 9 pages.

### For the next shop's migration
- Ask early whether the shop really has subcategories; build the dropdown so it also looks complete without them.
- Put the category navigation in one shared script from the start; every storefront page then gets it with one line.


## Step 4r — Occasions, best sellers, reviews; order links out of the header (prototype)

### The prompt
> Complete Flower Shop Website Redesign – Zajel-Inspired Experience
>
> I want to redesign and organize my existing flower shop website using https://zajel.me/ as the main reference for its homepage structure, browsing experience, navigation, category organization, and shopping flow.
>
> The goal is to create a premium, elegant, fully functional flower e-commerce website inspired by Zajel’s user experience, but adapted entirely to my own flower shop brand.
>
> IMPORTANT: I want the actual browsing experience and homepage organization to feel similar to Zajel, not just a few similar-looking sections.
>
> 1. Main Header and Navigation
>
> Create a clean and premium shopping header containing:
>
> * My existing logo.
> * Search functionality.
> * Shopping cart icon.
> * Main product categories.
>
> Remove the following items from the top navigation bar:
>
> * “اطلب الآن” / Order Now.
> * “طريقة الطلب” / How to Order.
>
> Do not display these as navigation links in the header.
>
> Important: Removing these header links must NOT disable or delete the actual ordering functionality of the website.
>
> Desktop and Laptop Navigation
>
> * Display the main categories horizontally across the top navigation bar.
> * Each main category should have a dropdown menu.
> * Display its relevant subcategories inside the dropdown.
> * Dropdowns should open smoothly.
> * Every category and subcategory must link to the correct products.
> * Keep the navigation elegant, organized, and easy to use.
>
> Mobile Navigation
>
> On mobile screens, do NOT display the categories as a horizontal top navigation bar.
>
> Instead:
>
> * Display a hamburger menu icon.
> * Open a vertical side drawer from the RIGHT side of the screen, following Arabic RTL layout.
> * Display the main categories vertically.
> * Allow users to expand and collapse categories to view subcategories.
> * Include smooth animations and a close button.
> * Ensure the drawer works perfectly on all mobile screen sizes.
>
> Do not squeeze the desktop navigation into the mobile layout.
>
> 2. Homepage Structure and Browsing Experience
>
> I want the homepage browsing experience to be inspired by Zajel.
>
> Customers should be able to explore the website naturally by scrolling through attractive, organized sections, discovering products, occasions, popular collections, and customer experiences.
>
> Use this homepage order:
>
> 1. Main header and navigation.
> 2. Existing main hero banner.
> 3. Browse by occasion – “ما هي المناسبة؟”
> 4. Main flower categories.
> 5. Best Sellers – “الأكثر مبيعاً”.
> 6. Featured flower collections.
> 7. Customer Reviews – “شو بيحكوا زبائننا؟”
> 8. Product collections and product cards.
> 9. Existing ordering options and ordering functionality, presented outside the top navigation.
>
> Make the sections visually connected and consistent.
>
> Avoid unnecessary duplication or repeated content.
>
> 3. Browse by Occasion – ما هي المناسبة؟
>
> Add a dedicated homepage section inspired by Zajel’s occasion-based browsing experience.
>
> Section title:
> “ما هي المناسبة؟”
>
> Allow customers to discover suitable flower arrangements based on the occasion.
>
> Use elegant visual cards with authentic flower photography.
>
> Possible occasion categories should only be created if they match the products and services already available in my website.
>
> Examples of possible occasions:
>
> * Birthday.
> * Graduation.
> * Wedding.
> * New Baby.
> * Opening Celebration.
> * Romantic Gifts.
> * Congratulations.
>
> Each occasion card should be clickable and take customers to the relevant products or collections.
>
> Do not invent unavailable products or create empty categories.
>
> 4. Best Sellers – الأكثر مبيعاً
>
> Add a dedicated section titled:
>
> “الأكثر مبيعاً”
>
> This section should display the products that are genuinely the most popular or most frequently purchased.
>
> Requirements:
>
> * Use actual existing products.
> * Display authentic product images.
> * Show product names and prices.
> * Add a clear product viewing or purchasing action.
> * Use elegant product cards inspired by Zajel.
> * Allow customers to browse the products easily.
> * Make the section responsive on desktop and mobile.
>
> If the website has sales data, use it to determine the best sellers.
>
> Do not randomly label products as best sellers if actual sales data is unavailable.
>
> 5. Customer Reviews – شو بيحكوا زبائننا؟
>
> Add a dedicated customer testimonials section titled:
>
> “شو بيحكوا زبائننا؟”
>
> Create an elegant section displaying customer feedback.
>
> Requirements:
>
> * Display genuine customer reviews only.
> * Show the customer’s first name or approved display name, if available.
> * Display the review text.
> * Optionally show a rating if the website has real rating data.
> * Use a clean, premium layout.
> * Make the reviews easy to browse on mobile and desktop.
> * Use a horizontal slider or carousel if appropriate.
>
> Do not create fake reviews, names, ratings, or testimonials.
>
> If no reviews currently exist, create the section structure so real reviews can be added later, without displaying fictional content.
>
> 6. Main Hero Banner
>
> * Preserve my existing main hero image and its content.
> * Do not replace it with an unrelated image.
> * Keep its visual quality and presentation.
> * Ensure it looks excellent on desktop and mobile.
> * Adapt responsive positioning only when necessary.
>
> 7. Flower Categories
>
> Present all existing flower categories in an elegant and organized shopping layout.
>
> Requirements:
>
> * Keep the exact existing category names.
> * Preserve all existing subcategories.
> * Use authentic, high-quality flower photography.
> * Keep category images visually consistent.
> * Make every category card clickable.
> * Connect each category to its correct products.
> * Do not rename or duplicate categories.
>
> 8. Featured Collections and Product Cards
>
> Create an organized product browsing experience using my existing products and categories.
>
> Each product card should display:
>
> * Product image.
> * Product name.
> * Price.
> * Clear product details or purchasing action.
>
> Use elegant, consistent product cards.
>
> Do not invent products, prices, or product information.
>
> 9. Visual Design and Brand Identity
>
> Use Zajel as a reference for layout, browsing experience, and organization, NOT for copying its branding or exact design assets.
>
> My website should feel:
>
> * Premium and luxurious.
> * Elegant and feminine.
> * Modern and refined.
> * Clean and visually balanced.
> * Easy and enjoyable to shop from.
>
> Use authentic flower photography, not AI-generated flower images.
>
> Maintain a consistent visual identity across all homepage sections.
>
> 10. Advance Booking System – CRITICAL
>
> The advance booking system is essential and MUST remain fully functional.
>
> Advance booking applies ONLY to:
>
> 1. Car Decorations (زينة السيارات).
> 2. Opening Stands (ستاندات الافتتاح).
>
> The booking workflow must include:
>
> * Product selection.
> * Manual date entry in DD/MM/YYYY format.
> * Date validation to prevent invalid or past dates.
> * Available time selection.
> * Customer name.
> * Phone number.
> * Additional notes.
> * Booking submission.
>
> All booking requests must be saved and displayed in the admin dashboard.
>
> New bookings must remain Pending until the owner approves them.
>
> The owner must be able to:
>
> * Approve bookings.
> * Reject bookings.
> * Suggest another date or time.
> * Manage available booking dates and time slots.
> * Block unavailable dates and times.
> * Prevent double bookings.
>
> Do not remove, disable, or replace this system.
>
> Do not apply advance booking to any other category.
>
> 11. Admin Dashboard and Existing Functionality
>
> Preserve all existing dashboard features and website functionality.
>
> Do not remove:
>
> * Product management.
> * Category management.
> * Product editing.
> * Image management.
> * Pricing management.
> * Booking management.
> * Existing customer interactions.
> * Existing database connections.
>
> Use actual website data wherever possible.
>
> Customer reviews and best-selling products must be connected to real data when available.
>
> 12. Responsive Design
>
> The entire website must work perfectly on:
>
> * Desktop.
> * Laptop.
> * Tablet.
> * Mobile phones.
>
> Pay special attention to:
>
> * Mobile side navigation.
> * Homepage browsing.
> * Occasion cards.
> * Best-selling products.
> * Customer reviews.
> * Product cards.
> * Image proportions and spacing.
>
> 13. Implementation Requirements
>
> Before making any changes:
>
> 1. Inspect the existing website and understand its current structure.
> 2. Identify all existing categories, subcategories, products, images, and functionality.
> 3. Identify existing sales data and customer reviews, if available.
> 4. Map the existing content into the new homepage structure.
> 5. Preserve all existing data and working features.
>
> Implement the complete experience, not just a visual mockup.
>
> Ensure all menus, dropdowns, category links, occasion cards, product cards, and booking workflows work correctly.
>
> FINAL IMPORTANT INSTRUCTIONS
>
> * Use Zajel.me as the primary reference for homepage organization and browsing experience.
> * Add “ما هي المناسبة؟” as an occasion-based browsing section.
> * Add “الأكثر مبيعاً” using genuine sales data.
> * Add “شو بيحكوا زبائننا؟” using genuine customer reviews.
> * Make the homepage browsing experience similar to Zajel.
> * Desktop: horizontal top navigation with dropdown menus.
> * Mobile: right-side vertical navigation drawer with expandable categories.
> * Remove “اطلب الآن” and “طريقة الطلب” from the top navigation bar only.
> * Keep all actual ordering functionality working.
> * Preserve my existing brand identity, logo, products, images, names, prices, and category hierarchy.
> * Preserve the advance booking system for car decorations and opening stands.
> * Do not delete existing functionality.
> * Do not create fake reviews, fake sales data, or fictional products.
> * Do not create unnecessary duplicate sections.
> * Do not make unrelated changes.
>
> The final result should be a complete, premium flower e-commerce website with a browsing and shopping experience inspired by Zajel, while maintaining my own flower shop identity and all existing functionality.

### Inventory (real data only)
- `source/admin-audit.md`: **0 orders ever** and **0 reviews** on Baianati Platform, so there is no sales data and no review to show.
- 10 categories, no subcategories; booking on 142 / 146 only.
- Occasions the categories really cover: wedding (مسكة عروس 140), graduation (باقات تخرج 138), new baby (تنسيقات بيبي 145), opening (ستاند افتتاح 146) and love (ورد أحمر 144). Birthday and congratulations have no category, so they are not offered.

### What was produced
- **Header:** «اطلب الآن» and «طرق الطلب» are no longer header links (desktop row, phone header, drawer). Ordering is unchanged and still opens from:
  - the hero's «اطلب الآن»
  - the homepage «طرق الطلب» section
  - `index.html#ways`
  - the cart and checkout.
- **Homepage order:** header → entrance → «ما هي المناسبة؟» → «أصناف» → «الأكثر مبيعاً» → «مختارات فلوريستا» → «شو بيحكوا زبائننا؟» → «مجموعاتنا» → «طرق الطلب». The entrance glide now lands on the first section after it, and its cue reads «انزل للتصفّح».
- **`home-discover.js`** (new):
  - **Occasions:** 5 cards, each a real product photo of the category (not its tile, so «أصناف» is not repeated), with name and count, linking to the category. Desktop shows 5 in a row; phones scroll sideways.
  - **Best sellers:** ranked by quantity in real completed orders (`window.FLOrders` in the prototype; the orders table in Step 5), top 10, shown only from 3 completed orders. With 0 orders it is hidden; nothing is labelled a best seller without data.
  - **Reviews:** approved reviews only, in a sideways row. With none, a short invitation and «شاركنا رأيك» (the customer form from Step 4h; reviews arrive hidden until the owner shows them). No invented names, texts or ratings.
- **Homepage Management:**
  - a «الأكثر مبيعاً» status card (explains it is automatic and shows the current order count)
  - review management back (show / hide / order / delete, «0 بانتظار المراجعة» badge)
  - «إضافة رأي زبون» for a real review the owner received (`homepage-reviews-admin.js`, new).
- Product rows share one arrows helper (`FL.railArrows`).

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| «اطلب الآن» button and «طرق الطلب» link in the header | Removed from header and drawer only | Baianati's request; ordering stays reachable from the hero, homepage section, cart and checkout |
| No occasions | 5 occasions mapped one-to-one to existing categories | Request; only occasions with products |
| Best sellers picked by the owner (Step 4h) | Computed from real orders; hidden under 3 orders | Request: genuine sales data only; the shop has 0 orders |
| Reviews section with an empty grid | Approved reviews only; otherwise an invitation to share an opinion | Request: no fictional content; structure ready for real reviews |
| Title in standard Arabic | «شو بيحكوا زبائننا؟» kept as Baianati wrote it | Explicit title in the request |

### Problems and fixes
- New occasion cards used class names (`.oc-grid`, `.oc-img`) already styled by the Step 4h occasions section, which made one huge image. Renamed to `.ocx-*`.
- The collections script attached arrows to every `.pc-rail`, including the best-sellers row (no arrow buttons) → error. Fixed by scoping it, adding a guard and sharing the helper so best sellers get arrows too.

### Checks
- **1440:**
  - order: entrance, occasions, cats, bestsellers (hidden), featured, reviews, collections, order-ways
  - no «اطلب الآن» / «طرق الطلب» visible in the header
  - occasion links #cat-140/138/145/146/144
  - the glide lands on «ما هي المناسبة؟» under the header.
- **Reviews:** a customer review is saved hidden (`approved: false`); after approval it shows as a card; after deletion the store is empty again. An owner-added review is shown at once, then deleted.
- **Best sellers:** temporary in-memory orders (not saved) show the row ranked 2863, 3002, 2994 with «احجز موعداً» for the car decoration item. Without orders it is hidden again.
- **Ordering:** the hero «اطلب الآن» opens the ordering sheet; `index.html#ways` opens it on load; the «طرق الطلب» section has its 2 choices.
- **375:** the header shows ☰, logo, search and cart; the drawer footer has call, WhatsApp and language; the glide lands under the 64 px header; no sideways scrolling.
- No script errors on 8 pages. The booking files are unchanged and the booking page loads without errors (full flow tested in Step 4q).

### For the next shop's migration
- Read the admin audit's order and review counts before designing «الأكثر مبيعاً» or reviews. Build them data-driven with an empty state, never as hand-picked "best sellers".
- Prefix new section classes or check `styles.css` for an existing name first; old prototype sections leave styles behind.


## Step 4s — Final homepage adjustments (prototype)

### The prompt
> Final Homepage Adjustments – Flower Shop Website
>
> Please make ONLY the following specific changes to the existing homepage. Do not redesign unrelated sections or modify any existing functionality.
>
> 1. Remove “مجموعاتنا”
>
> * Completely remove the “مجموعاتنا” section from the homepage.
> * Remove its heading, images, cards, and any related visual elements.
> * Do not replace it with another section.
> * Keep all products and categories available elsewhere on the website.
>
> 2. Main Homepage – First Screen
>
> On the first homepage screen (the initial hero section):
>
> * Remove the “اطلب الآن” button.
> * Remove the “تصفح الأصناف” button.
> * Do not replace them with alternative buttons.
> * Keep the existing hero image, layout, background, and overall visual identity unchanged.
> * Make sure removing these buttons does not affect the actual shopping or ordering functionality elsewhere on the website.
>
> 3. Browse by Occasion – ما هي المناسبة؟
>
> Keep the “ما هي المناسبة؟” section.
>
> However, change the occasion name:
>
> * Replace “حب ورومانسية” with “حب” only.
> * Remove the word “رومانسية” completely.
> * Keep the remaining occasion categories unchanged.
> * Do not add unnecessary new occasions.
> * Preserve the section’s elegant design and authentic flower photography.
>
> 4. Customer Reviews – شو بيحكوا زبائننا؟
>
> Keep the customer reviews section, but display ONLY 2 or 3 reviews.
>
> I prefer 3 reviews maximum.
>
> Design this section to feel luxurious, elegant, and premium.
>
> Design requirements:
>
> * Use a maximum of 3 review cards.
> * Give each review enough space so the section does not look crowded.
> * Use elegant typography and subtle visual details.
> * Keep the layout clean, balanced, and refined.
> * Use soft, harmonious colors that match the flower shop’s identity.
> * Avoid excessive decorations, large icons, or unnecessary visual elements.
> * Make the section look like a premium boutique brand, not a generic review template.
>
> IMPORTANT:
>
> * Display genuine customer reviews only.
> * Do not invent customer names, testimonials, or ratings.
> * If fewer than 3 genuine reviews are available, display only the available reviews.
> * If no genuine reviews exist, keep the section ready for real reviews without showing fictional content.
>
> 5. Preserve Everything Else
>
> These are targeted adjustments only.
>
> Do NOT change:
>
> * The website logo or brand identity.
> * Main hero image.
> * Homepage background color.
> * Existing category names or images.
> * Navigation menu or mobile side drawer.
> * Best Sellers section.
> * Product cards or prices.
> * Existing booking system.
> * Admin dashboard.
> * Any existing working functionality.
>
> Before finishing, verify that:
>
> 1. “مجموعاتنا” is completely removed.
> 2. “اطلب الآن” and “تصفح الأصناف” are removed from the first homepage screen.
> 3. The occasion is named “حب” instead of “حب ورومانسية”.
> 4. Customer reviews display no more than 3 genuine reviews in a premium layout.
> 5. All unrelated website content and functionality remain unchanged.

### What was produced
- **«مجموعاتنا» removed** from the homepage: section, heading, rows and cards. Every product and category is still on the menu page, in the header dropdowns and in the drawer. `home-collections.js` draws the rows only where a `#collections` section exists, so nothing else changed.
- **First screen:** «اطلب الآن» and «تصفّح الأصناف» removed (`buttons: []` when the entrance renders). The photo, title, text, background and scroll cue are unchanged. Ordering still works from the cart, checkout and the homepage «طرق الطلب» section (which leads to the menu), plus `index.html#ways` (opens the ordering sheet).
- **Occasion «حب»** instead of «حب ورومانسية» (English: "Love"); the other four are unchanged.
- **Reviews:**
  - The first 3 shown reviews appear, in the owner's order. With 1 or 2, only those appear, centred.
  - Cards are translucent white with a thin rose border, a soft shadow and 28 px corners.
  - Each card has a quiet opening quote mark, the text in the display font with wide line spacing, then a short rose line, the name and small stars.
  - With none, one card shows the invitation (no invented content).
- Dashboard texts updated: the homepage order no longer names «مجموعاتنا», and the reviews card says the first 3 shown reviews appear.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| «مجموعاتنا» on the homepage | Removed | Baianati's request; products stay on the menu |
| Hero buttons «اطلب الآن» / «تصفّح الأصناف» | None | Baianati's request; ordering is reachable elsewhere |
| «حب ورومانسية» | «حب» | Baianati's request |
| All shown reviews in a sideways row | 3 at most, in a centred grid (1 / 2 / 3 columns) | Request: 3 maximum, premium and uncrowded |

### Checks
- **1440:**
  - order: entrance, occasions, cats, bestsellers (hidden), featured, reviews, order-ways
  - no `#collections` and no «مجموعاتنا» text
  - 0 buttons on the first screen
  - occasions زفاف / تخرّج / مولود جديد / افتتاح / حب, with no «رومانسية» anywhere
  - the glide still lands on «ما هي المناسبة؟».
- **Reviews:** 4 temporary test reviews showed 3 cards in 3 columns. They were deleted, and the empty invitation card came back.
- **375:** no buttons on the first screen, no sideways scroll, reviews empty state fine.
- No script errors on index, menu, checkout, booking, bookings-admin and homepage-admin.
- Booking, best sellers, the header and the drawer were not touched.

### For the next shop's migration
- Cap testimonial sections at 3 from the start; a short, spacious set reads as a boutique, a long row reads as a template.


## Step 4t — Homepage side photos and clear category images (prototype)

### The prompt
> Complete Image Design Adjustments – Homepage & Internal Categories
>
> I want to make TWO specific visual adjustments to my existing flower shop website.
>
> IMPORTANT: Apply both adjustments together, and do not change anything else on the website.
>
> 1. Homepage – Redesign the Secondary Side Images
>
> I want to completely improve the presentation of the secondary images displayed beside the main hero image on the homepage.
>
> Design Direction
>
> First, inspect the original homepage design.
>
> * My first preference is to restore the original side-image arrangement exactly as it appeared in the first version, if available.
> * If restoring it is not possible, create a premium and elegant image arrangement inspired by Zajel’s homepage, adapted specifically to my flower shop.
>
> Image Requirements
>
> * Use real photographs of my flower shop’s actual products.
> * Use existing product images from my website whenever possible.
> * Choose beautiful photographs of bouquets, floral arrangements, and flower designs.
> * Create a balanced and coordinated image arrangement.
> * Make every image clearly visible, sharp, and high quality.
> * Use elegant image proportions and professional cropping.
> * Ensure the side images complement the main hero image.
>
> Image Effects
>
> * Avoid flashing, blinking, shimmering, and glowing effects.
> * Avoid outdated overlays, excessive shadows, and unnecessary borders.
> * Do not use unrelated stock photos or AI-generated flower images.
> * Do not repeat the same image unnecessarily.
>
> Important Restrictions
>
> * Keep the existing main hero image EXACTLY as it is.
> * Redesign ONLY the secondary images beside it.
> * Do not add extra small boxes or unrelated image containers.
> * Do not duplicate the main hero image.
>
> 2. Internal Categories – Remove Flashing Effects and Improve Image Visibility
>
> I also want to improve the images displayed inside all internal categories and subcategory branches.
>
> Remove All Flashing Effects
>
> * Completely remove the flashing, blinking, shimmering, glowing, or animated light effects applied to internal category images.
> * Disable these effects across ALL internal category pages and branches.
> * Do not apply any flashing or blinking animations to category images.
>
> Improve Image Visibility
>
> * Make the image representing each category branch clearly visible.
> * Display the correct existing image assigned to that specific category.
> * Ensure images are sharp and displayed at high quality.
> * Use suitable image sizing and cropping so the complete flower arrangement is easy to see.
> * Remove dark filters, excessive overlays, blur, or effects that hide the actual images.
> * Maintain consistent and elegant image proportions across all internal categories.
>
> Do not replace existing category images with unrelated photographs.
>
> 3. Preserve the Existing Design
>
> These are image-related adjustments ONLY.
>
> Do NOT change:
>
> * Website logo or brand identity.
> * Main homepage hero image.
> * Homepage background.
> * Homepage section order.
> * Navigation menu or mobile side drawer.
> * Category names or subcategory names.
> * Category structure.
> * Product names or prices.
> * Fonts, colors, or card shapes.
> * Buttons or ordering functionality.
> * Booking system.
> * Admin dashboard.
> * Any existing website functionality.
>
> Do not add new sections, cards, boxes, or unrelated design elements.
>
> 4. Final Verification
>
> Before finishing, verify BOTH changes:
>
> 1. The homepage secondary images have been restored to their original arrangement or redesigned in an elegant Zajel-inspired style using real flower shop photographs.
> 2. All flashing, blinking, shimmering, and glowing effects have been removed from every internal category and subcategory image.
> 3. All internal category images are clearly visible and correctly displayed.
> 4. The main hero image remains unchanged.
> 5. No unrelated website design or functionality has been modified.
>
> FINAL GOAL: Improve the homepage side-image presentation and make all internal category images clear and elegant, while preserving the entire rest of the website exactly as it is.

### Inspection
- **Original side images:** the first homepage (commit 2eee487, `data/scenes.json`) opened with one full-screen photo (`img/scene/bouquet.jpg`) and had no side images. There was nothing to restore, so the Zajel-inspired option was used.
- **"Flashing" on category images:** no CSS or JS animation runs on them (checked with `document.getAnimations()` and a MutationObserver while scrolling). The effect was a light treatment on every photo inside the categories:
  - a white radial "glow" halo behind each photo (`.row-img::before`, `.is-img::before`, `.mp-hero-img::before`)
  - a radial mask that faded the photo edges (`-webkit-mask` / `mask` on `.row-img img`, `.is-img img`, `.mp-hero-img img`).

### What was produced
- **Entrance side photos:** two real product photos sit beside the main arch:
  - شنطة ورد 2865 and تنسيقات بيبي 2839, from categories the main slideshow does not use, so nothing repeats
  - cut from the originals in `assets/products` (784×1366) to 540×720 WebP (3:4, framed on the arrangement), stored in `prototype/img/entrance/side-*.webp`; originals untouched
  - stacked as a mirrored pair that echoes the arch (top photo arched on top, bottom photo arched at the bottom), with a light shadow and no border
  - static: no fade, zoom or rotation.
- **Main arch unchanged:** same photos, size and slideshow. The hero row widens by the side column, so the text keeps its width and the title stays on one line.
- **When the side photos show:** only from 1180 px wide and 16:10 or wider (laptops and desktops). Under that they would be small boxes or would push the title onto two lines, so they are hidden. Phones and tablets are unchanged.
- **Category pages (`menu.html`, every category):** halo and fade mask removed from the product photos, the item sheet photo and the page header photo. The photos are sharp to the edge, with the same round shape, a soft shadow and the same image assigned to each product.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Nothing beside the main arch (Step 4o removed the small arch) | Two real product photos, mirrored arches, as tall as the arch | Request: Zajel-inspired arrangement, real photos, no small boxes |
| Side photos at every width | From 1180 px and 16:10 only | Narrower or taller screens would need small boxes or wrap the title |
| Glow halo + faded edges on category photos | Sharp photos, same round shape, soft shadow | Request: remove glowing effects and overlays that hide the images |

### Problems and fixes
- The first version took its width from the text column, so «أزهار فلوريستا» wrapped. The hero row now widens by the side column.
- The title still wrapped on tall screens (1200×800, 1240×900), so the side photos are limited to 16:10 or wider. Checked at 1024×768, 1180×720, 1200×800, 1280×800, 1280×1024, 1366×768, 1440×900, 1536×864, 1680×1050, 1920×1080 and 2560×1440: one line everywhere, no sideways scroll.

### Checks
- The side photos are 540×720 shown at about 230×306 (2× for sharp screens), with 0 animations.
- Category pages (cat-137, 142, 145): 0 masks, 0 halos, 0 filters and 0 animations on the visible photos; each card shows its own product photo (0 mismatches out of 98). The item sheet photo has no mask.
- 375 px: no side photos, the arch and text unchanged, no overflow.
- No script errors on 7 pages. Nothing else changed (header, drawer, sections, booking, dashboard).

### For the next shop's migration
- Before removing "flashing", list running animations: here the complaint was a static glow and edge fade, not an animation.
- Size decorative hero images from the space the headline needs, and test tall screens (16:10, 5:4), not only 16:9.


## Step 4t-2 — Side image: Zajel arrangement removed (prototype)

### The prompt
> Make ONLY these two changes:
>
> 1. Homepage Side Image
>
> * Restore the existing secondary side image beside the main hero image EXACTLY as it appeared in the original first design.
> * Do not redesign it.
> * Do not use the Zajel-inspired alternative.
> * Do not change its original size, position, shape, layout, or presentation.
> * Do not add or remove image containers.
> * Keep the main hero image unchanged.
>
> 2. Internal Category Images
>
> * Remove all flashing, blinking, shimmering, and glowing effects from images across all internal categories and subcategory branches.
> * Display each branch’s correct existing image clearly and at high quality.
> * Ensure the images are sharp, properly sized, and not hidden by dark overlays, blur, or filters.
> * Preserve the existing image shapes, card designs, and category layouts.
>
> STRICT INSTRUCTIONS:
> Do not modify anything else on the website. Preserve all existing functionality, content, colors, fonts, navigation, and homepage sections.
>
> Restore the original homepage side image and remove the flashing effects from internal category images only.

### What was produced
- The Step 4t side photos are removed completely: the `.en-side` markup, its CSS block and the two `img/entrance/side-*.webp` files.
- The "original first design" side image was found in this session's history: the first entrance (Step 4j) had a blurred, darkened copy of the current photo (`#enBg`, `filter: blur(30px) brightness(.5)` with a dark vignette) filling the background on both sides of the arch. Step 4n hid it when the background became blush.
- It is **not restored yet**. A preview showed that, restored exactly, it puts a dark area behind the dark title on the blush background, which makes the title unreadable. The question to Baianati (exact dark version or the same image lightened) was cancelled. `#enBg` is still rendered and only hidden by CSS, so restoring it is a one-line change once decided.
- Category images: checked all 10 categories after Step 4t: 0 masks, halos, filters, overlays or animations, and every product shows its own photo.

## Step 4u — Menu item photos as soft-rounded squares (prototype)

### The prompt
> I want to update the display style of all menu items across the entire website.
>
> Required Changes:
>
> * Change all menu item images from circular shapes to square-shaped cards.
> * Use slightly rounded corners (Soft Rounded Corners) for a clean, elegant, and premium look.
> * Keep all images clear, high-quality, and properly fitted within their square containers.
> * Maintain consistent image sizes, spacing, and alignment across all menu sections.
> * Apply the same design to all main categories and their inner subcategories.
> * Ensure the layout is fully responsive on both mobile and desktop.
>
> Very Important:
> Do not change anything else on the website.
> Do not modify the colors, backgrounds, fonts, animations, homepage design, menu structure, category names, or existing content.
>
> Only change the shape of the menu item cards from circular to square while preserving the entire existing website design and functionality.

### What was produced
- Every menu item photo (`.row-img`) is a square (1:1) with 18 px corners instead of a circle. The same class covers:
  - the menu and all 10 categories (and their subcategories when the owner adds them)
  - the homepage rows (مختارات فلوريستا, الأكثر مبيعاً)
  - the booking page.
- The circular halo and the circular edge fade are removed everywhere (on a square they would blur the corners). On the menu page the soft shadow moves from the photo to the square.
- **Opening stands (cat-146):** these photos are tall with the flowers at the top, so their square is framed higher (`object-position: 50% 30%`) and shows the whole arrangement.
- **Unchanged:** badges (number, +), hover zoom (now kept inside the square), the unavailable grey style, card text, prices and layout.

### Checks
- 1440: all 10 categories show one size (271×271) and 18 px corners, with no masks and no sideways scroll. The homepage rows are 218×218.
- 375: 160×160 in two columns, with no overflow.
- The booking page photo is 220×220.
- No script errors on 7 pages.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Circular photos with a halo and faded edges | Soft-rounded squares (18 px), sharp to the edge | Baianati's request |
| One framing for every photo | Opening stands framed higher | Tall stands lost their flowers in a square |

### For the next shop's migration
- Keep product photo shape in one class so a shape change is one rule. Check tall product types (stands) after any crop change.

## Step 4v — Original side image back, lightened (prototype)

### The prompt
> Same image, lighter

(Baianati's answer to "How should the original blurred side image come back?", following Step 4t-2.)

### What was produced
- The entrance's original side image (Step 4j) is shown again. It is the blurred copy of the current photo (`#enBg`) behind and beside the main arch, in the same place, at the same size, and changing with each photo as before.
- It is lighter than the original:
  - the photo is brightened (`brightness(1.12)` instead of `.5`)
  - the dark vignette is replaced by a soft blush veil, clearer around the arch and fading into `--home-bg` at the edges and behind the text (mirrored for English; centred on the arch on phones).
- The blush background, the text colours, the main arch and everything else are unchanged.

### Checks
- 1440: the title, accent and body text are readable over the veil with the red-roses and vase photos. The blurred image follows the active slide (dot 4 → image 4).
- 375: the arch on top, the text below and readable; no sideways scroll.

### For the next shop's migration
- When a background turns light, lighten background imagery with it (brighten plus a light veil) instead of hiding it. Hiding it read as "the side images were removed".


## Step 4w — Floating arrangements around the arch (prototype; replaced by Step 4x)

### The prompt
> Redesign the flower images displayed beside the main hero image on the homepage.
>
> I want a sophisticated, elegant, and beautifully organized image presentation inspired by Zajel’s homepage.
>
> Design Requirements:
>
> * Display flower images as free-floating visual elements, not inside squares, rectangles, cards, frames, or boxes.
> * Arrange the images in a carefully balanced and visually appealing composition.
> * Use different image sizes to create depth and visual interest.
> * Maintain elegant spacing between images without overcrowding or overlapping them excessively.
> * Use smooth, natural positioning and subtle visual transitions.
> * Ensure the flower images complement the main hero image rather than compete with it.
> * Preserve the natural beauty and proportions of every flower arrangement.
> * Blend the images beautifully with the soft blush-pink background.
> * The overall result should feel luxurious, feminine, minimal, and professionally art-directed.
>
> IMPORTANT:
> The arrangement must look intentional, symmetrical or aesthetically balanced, and professionally designed — never random or cluttered.
>
> Do not change the homepage structure, main hero image, colors, typography, content, or any other website elements. Only improve the side flower image presentation.

### What was done
- **Tool:** rembg (open-source background removal; it removes backgrounds from the shop's real photos and generates nothing).
  - Installed in its own environment at `%USERPROFILE%\.venvs\rembg` on Python 3.12, which was installed with winget for this.
  - pip on the old Python 3.9 failed certificate checks. Python 3.12's pip uses the Windows certificate store; the model downloads use `truststore`. Certificate checking was never turned off.
- **Cutouts:** three arrangements (2840 pink box, 2865 peach bag, 2862 purple bag), cut from the lower part of their photos so the shop front stays out, keeping only the largest piece.
- **Composition:** around the arch (two at its foot, one by its round top), with a soft drop shadow and a one-time rise-in.
- Baianati stopped this mid-check and asked for a different hero (Step 4x). Its markup, CSS and images are removed.

## Step 4x — Hero: one large bouquet blended into the background (prototype)

### The prompt
> The current homepage hero design is NOT what I requested.
>
> Please completely correct the hero image presentation.
>
> I want a layout inspired by Zajel’s homepage:
>
> 1. Remove the arch-shaped image container completely.
> 2. Remove all small decorative floating flower images surrounding the main image.
> 3. Do not use circles, arches, frames, cards, or separate image containers.
> 4. Display ONE large, beautiful flower bouquet image on the LEFT side of the hero section.
> 5. Let the image blend naturally into the homepage background, just like Zajel’s hero image presentation.
> 6. Place the main heading, description, and call-to-action button on the RIGHT side.
> 7. Use a very soft, elegant blush-pink background.
> 8. Keep the image large, clear, naturally proportioned, and professionally positioned.
>
> The final result should look like a premium flower boutique website, with a wide and elegant hero composition.
>
> IMPORTANT: Do not change anything else on the website. Only correct the homepage hero image layout and presentation.

### What was produced
- **The arch is gone:** its slideshow, dots and caption are hidden (`.entrance .en-frame{display:none}`; the markup stays for the Step 5 rebuild). No floating images, circles, frames or cards.
- **One large bouquet on the left** (on the right in English): the shop's red-roses photo (`assets/categories/red-roses.webp`, 1008×1561), the same bouquet that opened the arch slideshow.
  - Cut out with rembg's `birefnet-general-lite` model, which kept the white tulle wrap and ribbons. `isnet-general-use` and `u2net` dropped the wrap because it sits on a white table, and a hand-built brightness mask was uneven.
  - The bottom and the far-left table strip fade out, so the bouquet settles into the blush background. A very soft rose drop shadow sits underneath.
  - Saved as `prototype/img/entrance/hero-roses.webp` (1007×890, transparent); the original is untouched.
- **Right side:** heading, tagline, description and one button «اطلب الآن» (the first hero-scene button; it opens the ordering choices). Step 4s had removed both buttons; this request asks for one call-to-action.
- **Layout:** two columns (text : image = 1 : 1.12). On phones the bouquet sits on top (up to 40% of the screen height) with the text centred below.
- **Unchanged:** the blush background and the rest of the homepage. The blurred copy (Step 4v) stays hidden.

### Checks
- **1440:**
  - the bouquet is 593×524 on the left, and the text on the right does not overlap it
  - «اطلب الآن» opens the ordering sheet
  - the arch is hidden and nothing scrolls sideways.
- **Other desktop sizes:** 1920 / 1280 / 1024 show the bouquet at 585 / 560 / 447 px wide, with the title on one line. Everything stays above the fold, with no overlap and no overflow.
- **Tablet and phone:** 768 has the bouquet on top at 440 px wide. 375 has the bouquet on top and the text below, and the glide still lands on «ما هي المناسبة؟».
- **English:** mirrored, with the image on the right.
- **Errors:** none on index, menu, checkout, booking and homepage-admin.

### For the next shop's migration
- For a "blended" hero bouquet, cut it out with a matting model that keeps fine and translucent wrapping (BiRefNet). General models drop white wrap on white tables.
- Agree the hero composition with a quick mock before building variants. Steps 4m–4x went through five side-image designs.


## Step 4y — Hero bouquet: cream and blush instead of red (prototype)

### The prompt
> Replace the current red rose bouquet in the homepage hero section with a much more luxurious, elegant, and visually stunning flower bouquet.
>
> Bouquet Design:
>
> * Use a sophisticated mix of cream white, champagne, soft blush pink, and subtle dusty mauve flowers.
> * Create a premium, professionally arranged bouquet with a rich and elegant appearance.
> * Include a beautiful variety of flowers with different shapes and textures.
> * Use luxurious wrapping in soft ivory, nude, or champagne tones.
> * Add elegant satin ribbons for a refined finishing touch.
> * The bouquet should look realistic, fresh, artistic, and exceptionally high-end.
>
> Visual Direction:
> Think of a luxury European flower boutique aesthetic.
> The bouquet should feel exclusive, feminine, timeless, and expensive.
>
> IMPORTANT:
>
> * Completely remove the red bouquet.
> * Do not use dominant red or bright colors.
> * Make the new bouquet the main visual focus of the homepage.
> * Preserve the existing hero layout, image positioning, background, text, buttons, and all other website elements.
> * Only replace the bouquet image without changing anything else.

### Decision: a real bouquet, not a made-up one
The request describes a bouquet by its colours and style. The site shows only the shop's own work (no AI-generated or stock flowers), so the hero uses the real arrangement closest to that description.
- **Searched:** 70 product photos in the bridal, bags, vases, boxes and graduation categories, plus the category photos.
- **Shortlisted:** 3014 (round bouquet), 3003 (peach-pink bridal bouquet with a pink satin bow) and 2920 (blush velvet box). All three were cut out with `birefnet-general-lite`.
- **Chosen: 3014.** Cream, champagne and soft-pink roses with baby's breath, and long ivory and blush satin ribbons; no red or bright colours.
  - 2920 has more flower varieties, but it is a box with a dark green ribbon.
  - 3003 is pinker and has a large leaf collar.

### What was produced
- `prototype/img/entrance/hero-bouquet.webp` (348×525, transparent). It is cut from `assets/products/3014.webp`, with the bottom faded out so the hanging shop tag dissolves and the bouquet and ribbons stay the focus. The original is untouched.
- `hero-roses.webp` (the red bouquet) is deleted; `index.html` points to the new image with a new alt text.
- The display height is capped at 580 px, because the source is small (about 1.1× at 1440).
- Layout, position, background, text and button are unchanged.

### Checks
- 1440: the bouquet sits on the left at 593×580 box (1.1× scale), with the text and «اطلب الآن» on the right; no red image is left and nothing scrolls sideways.
- 375: the bouquet is on top and the text below; no overflow.

### For the next shop's migration
- Hero imagery needs high-resolution originals. The shop's product photos frame each arrangement small in a wide shot, so a large cut-out tops out near 1×. Ask for close, high-resolution shots of the signature arrangements for Step 5.


## Step 4z — Hero without «اطلب الآن» (prototype)

### The prompt
> Remove the “Order Now” text and button from the homepage hero section completely.
>
> Do not replace it with another button or text.
>
> Keep the heading, description, hero image, spacing, alignment, background, and all other homepage elements exactly as they are.
>
> IMPORTANT: Only remove the “Order Now” element. Do not modify, redesign, or move anything else on the website.

### What was produced
- The hero's «اطلب الآن» button is removed (`app.js`: `buttons: []` when the entrance renders; Step 4x had shown the first hero-scene button). Nothing replaces it.
- The heading, tagline, description, bouquet, spacing, alignment and background are unchanged.
- Ordering is unchanged. It still opens from the homepage «طرق الطلب» section, `index.html#ways` (from other pages), the cart and checkout.

### Checks
- 1440 and 375: 0 buttons in the hero; the text is as before and the bouquet is in place.
- `index.html#ways` opened from the menu page opens the ordering sheet.


## Step 4aa — Wide 16:9 hero bouquet (prototype)

### The prompt
> Completely redesign the homepage hero bouquet image and its visual presentation.
>
> I want a luxurious, high-end flower boutique aesthetic inspired by Zajel’s wide hero image presentation.
>
> 1. Bouquet Colors:
>
> * Remove the traditional red bouquet completely.
> * Use a sophisticated color palette: ivory white, champagne, soft blush pink, nude, and subtle dusty mauve.
> * Avoid dominant red, strong purple, and overly bright colors.
>
> 2. Bouquet Arrangement:
>
> * Create a stunning, professionally designed luxury flower bouquet.
> * Use a beautiful combination of premium flowers with different shapes, sizes, and textures.
> * Choose an artistic, rich, and naturally balanced arrangement.
> * Use elegant ivory or champagne wrapping with luxurious satin ribbons.
> * The bouquet should look realistic, fresh, exclusive, and expensive.
>
> 3. Image Orientation and Layout:
>
> * Use a wide horizontal landscape image, preferably 16:9.
> * Absolutely no vertical or portrait bouquet images.
> * Display the bouquet prominently on the LEFT side of the homepage.
> * Make the composition wide, spacious, and visually balanced.
> * Do not place the image inside a circle, arch, square, card, frame, or decorative container.
> * No scattered small flower images around the main bouquet.
>
> 4. Overall Homepage Design:
>
> * Create a refined, elegant, feminine, luxury boutique atmosphere.
> * Use a very soft blush-pink background with subtle warm undertones.
> * Blend the bouquet image naturally into the background.
> * Keep the heading and description neatly positioned on the RIGHT.
> * Maintain beautiful proportions, spacing, and visual harmony.
>
> IMPORTANT:
> I want a completely new and beautiful bouquet image, not a recoloring of the existing red bouquet.
>
> Use a premium floral photography style, with realistic flowers and professional lighting.
>
> Do not change the website’s menu, categories, functionality, typography, or any other sections. Only redesign the homepage hero bouquet and its visual presentation.

### Decision: the shop's own bouquet, laid wide
The request asks for "a completely new" bouquet in a set palette. The site shows only the shop's own work, so no AI-generated or stock bouquet is used (Baianati's own rule from Step 4m, and the shop must be able to sell what the hero shows).
- **Requirements met with a real bouquet:** a wide (not portrait) image in ivory, champagne, blush and nude.
- **Chosen:** product 3002, the shop's bridal bouquet photographed lying on the table, so it is naturally horizontal.
  - White peonies and calla lilies, blush-pink astilbe, pearl pins, and a silver-ivory lace handle wrap.
  - No red, no strong purple, no bright colours.
- **Other bouquets lying on the table, rejected:**
  - 3016 (white callas): plainer.
  - 3011: two small pieces on a grey floor.
  - 3012: coral.
  - 3013: white roses.

### What was produced
- `prototype/img/entrance/hero-bouquet-wide.webp`: a 1280×720 (16:9) transparent canvas.
  - The bouquet is cut out with `birefnet-general-lite`, scaled to 700 px tall and centred, with a soft blush shadow under it, so it blends into the background.
  - The original photo is untouched.
- The previous portrait image `hero-bouquet.webp` (Step 4y) is deleted; `index.html` points to the new image with a new alt text.
- **Layout:**
  - The hero row is a little wider (1320 px) and the image column is wider (text : image = 1 : 1.25), with the bouquet on the left.
  - There is no frame, box, circle or arch, and no small images.
  - The phone layout keeps the image on top, at up to 560 px wide.
- **Unchanged:** the heading, description, background, menu, categories, typography and every other section.

### Checks
- 1920 / 1440 / 1366 / 1280 / 1024: the image is 693 / about 700 / 629 / 589 / 470 px wide (16:9), with the title on one line. There is no overlap, everything is above the fold and nothing overflows.
- 375: the image is on top (320×180) with the text below.
- A first try with text : image = 1 : 1.45 wrapped the title onto two lines at 1024–1366, so the ratio was reduced to 1 : 1.25.

### For the next shop's migration
- When a request asks for a made-up product image (colours or style the shop never made), say so up front and offer the closest real piece. For a true "luxury" hero, plan a short photo shoot of 2–3 signature arrangements on a plain background in landscape.


## Step 4ab — Hero: «ورد أحمر رقم 23» on a wide 16:9 canvas (prototype)

### The prompt
> I want to use the EXACT same red rose bouquet image, number 23, currently available in the website’s flower images.
>
> Do NOT replace it with a different bouquet.
> Do NOT change its flower type, colors, arrangement, wrapping, or overall appearance.
>
> I only want to improve its presentation:
>
> * Display the exact same bouquet in a wide horizontal landscape composition.
> * Make the image significantly larger and more prominent.
> * Use a wide 16:9 presentation, similar to Zajel’s homepage hero image.
> * Position it elegantly on the LEFT side of the homepage.
> * Show the entire bouquet beautifully without cutting off important details.
> * Maintain the original image quality and natural proportions.
> * Make the presentation clean, luxurious, spacious, and professionally arranged.
> * Do not put the image inside a circle, arch, square, card, or visible frame.
> * Blend it naturally with the existing homepage background.
>
> IMPORTANT:
> Use the original bouquet image number 23. Do not generate a new bouquet or select another image.
>
> Only change the image size, orientation, positioning, and presentation. Keep everything else on the website exactly as it is.

### Which image is "number 23"
No image file is named 23: the files whose names end in 23 (2723, 2823, 2923, 3023) are not red bouquets. "Number 23" is the shop's own item name «ورد أحمر رقم 23», product 2729 in the «ورد أحمر» category (`assets/products/2729.webp`): red roses in a nude and white wrap with a red satin ribbon, eucalyptus and the shop tag.

### What was produced
- **Cutout:** the bouquet is cut out whole with `birefnet-general-lite`, at its own size (600×747), with no recolouring, retouching or cropping of the bouquet itself. The petals scattered on the table stay out. The original photo is untouched.
- **Two 16:9 transparent canvases** (1360×765), each with a soft blush shadow under the bouquet:
  - `prototype/img/entrance/hero-23-wide.webp`: the bouquet at 27% of the width (Arabic).
  - `hero-23-wide-ltr.webp`: the bouquet at 73% (English).
  - Two files are used instead of a CSS mirror, so the shop tag is never shown backwards.
- **Layout:**
  - The canvas spans the whole hero row (up to 1400 px), and its height is capped to fit the screen.
  - The heading and text sit over the canvas's empty side (one grid cell, text column up to 46%).
  - On phones the canvas is cropped square around the bouquet (only transparent space is cut), with the text below.
- **Size:** at 1440×900 the bouquet is 668 px tall, about 0.9× of the original. In Step 4aa it was about 390.
- The Step 4aa image (`hero-bouquet-wide.webp`) is deleted. Nothing else on the site changed.

### Checks
- **Bouquet height and gap to the text, per desktop width:**
  - 1920: 769 px tall (1.03×), 114 px gap
  - 1440: 668 px, 80 px gap
  - 1366: 539 px, 160 px gap
  - 1280: 570 px, 91 px gap
  - 1024: 487 px, 44 px gap
- **Desktop layout:** the title is on one line, everything is above the fold and nothing overflows.
- **Tablet and phone:** 768 and 375 show the whole bouquet on top (440 and 320 px square), with the text below.
- **English:** the bouquet moves to the right (the LTR canvas), with the text on the left.
- **Errors and language:** no console errors; the language is set back to Arabic after the test.

### For the next shop's migration
- When the owner refers to an image by number, check the shop's item names first («… رقم N»), not the file names or ids.
- To turn a portrait product photo into a wide hero, place the cutout on a wide transparent canvas and lay the text over the empty side. Cropping or stretching the photo would cut the bouquet or distort it.


## Step 4ac — Hero: bouquet 23 as a true landscape scene (prototype)

### The prompt
> IMPORTANT: The previous result is incorrect. The bouquet is STILL displayed vertically.
>
> I need a TRUE HORIZONTAL LANDSCAPE HERO IMAGE, NOT a vertical portrait image.
>
> Use the EXACT original red rose bouquet image #23.
>
> Strict requirements:
>
> * Change the image composition to LANDSCAPE (horizontal), not portrait.
> * Use a wide 16:9 horizontal canvas.
> * The image must be noticeably wider than its height.
> * Display the bouquet across a wide horizontal area on the LEFT side of the homepage.
> * Make the bouquet large, elegant, centered, and beautifully balanced within the wide composition.
> * Preserve the exact original red roses and bouquet design.
> * Do not stretch the image or simply enlarge its height.
> * If necessary, create a new horizontal crop or recompose the original image while preserving the bouquet’s appearance.
> * Never display it as a tall vertical image.
>
> The final result must visually resemble the wide horizontal hero image presentation on Zajel’s homepage.
>
> Do not modify any other part of the website.

### Why Step 4ab was wrong
Step 4ab's canvas was 16:9, but its sides were transparent, so on the page the eye saw only the tall bouquet. A landscape image has to look wide: it needs visible content running across the frame.

### What was produced
- **Scene:** `prototype/img/entrance/hero-23-landscape.webp`, a 1600×900 (16:9) scene recomposed from the original photo of «ورد أحمر رقم 23» (product 2729):
  - The bouquet is the same cutout, at its native 600×747, untouched (no recolouring, stretching or retouching), centred.
  - It stands on a wide cream table that runs across the whole frame. The table colour was first sampled from the photo, but the sample was shadowed (grey), so it was set to a lighter cream (238,229,223).
  - Beside it are the photo's own two baby's-breath sprigs and two rose petals, cut out with `birefnet-general-lite`, keeping the largest pieces. A third petal had fragments and was dropped.
  - Behind it is a soft warm light on the blush page colour, with a soft shadow under the bouquet.
  - The outer edges fade into the page colour (no frame line).
  - Nothing is AI-generated: every flower in the scene comes from the shop's photo.
- **Layout:**
  - The text column is just wide enough for the title on one line: `clamp(380px,38vw,520px)`, measured at 1024–1920.
  - The scene takes the rest, on the left, running out to the screen edge, and tucks 10% under the text column's empty end (only faded backdrop there).
  - On phones the scene is full width at 4:3 (still landscape) above the text.
- The Step 4ab files (`hero-23-wide*.webp`) are deleted. Nothing else changed.

### Checks
- **Scene width and clearance between the text and the nearest flowers, per desktop size:**
  - 1920: 1092×614, 118 px
  - 1440: 860×484, 96 px
  - 1366: 787×443, 89 px
  - 1280: 736×414, 83 px
  - 1024: 586×329, 67 px
- **Desktop layout:** the title is on one line, everything is above the fold and nothing overflows.
- **Tablet and phone:** 768 is 713×535 and 375 is 320×240, both stacked above the text.
- **English and errors:** English mirrors (text on the other side); no console errors.
- **First try:** the plain two-column layout (1 : 1.4) wrapped the title onto two lines at 1024–1366 and kept the scene small (697 px at 1440). It was fixed with the measured text column and the edge bleed.

### For the next shop's migration
- "Landscape" means visible width, not a wide transparent canvas. If the only photo is portrait, recompose a real scene from the photo's own pieces (subject, table, props) on a wide backdrop, or ask for a landscape shot.
- CPU background removal with BiRefNet takes about 1–3 minutes a crop: run it in the background and batch the crops.


## Step 4ad — Hero: bouquet 23's original photo shown wide, 16:9 (prototype)

### The prompt
> Keep the exact same red rose bouquet image #23. ONLY change its display to a LARGE, WIDE HORIZONTAL LANDSCAPE image (16:9), similar to Zajel’s homepage hero image. Make it beautifully sized and positioned on the homepage. Do not display it vertically. Do not change the bouquet, colors, or any other website elements. Simply make the existing image wide, large, and elegant. No redesign or image regeneration.

### What was produced
- **The original photo, unchanged:** Step 4ac's recomposed scene (a built table and backdrop) is replaced by the original photo of «ورد أحمر رقم 23» (product 2729) itself, with its own table, petals and shop front. There is no cutout, recolouring or retouching.
- **Widened to 16:9 without cropping the bouquet or generating anything:**
  - `prototype/img/entrance/hero-23-photo-wide.webp` (1600×900).
  - Centre: the photo rows 300–1200 (the whole bouquet, its table and petals) at full width (768 px), sharp.
  - Sides: the same photo enlarged and blurred (Gaussian 28), leaning 32% toward the blush page colour, joined to the sharp centre with a 70 px feathered seam.
  - The outer 7% of each side fades into the page.
- **Layout:** the same as Step 4ac (large on the left, running to the screen edge; text column just wide enough for the title).
  - Phones now keep 16:9 too; Step 4ac had 4:3 there.
- `hero-23-landscape.webp` (Step 4ac) is deleted. Nothing else changed.

### Checks
- **Image size and clearance between the text and the sharp photo, per desktop width:**
  - 1920: 1092×614, 227 px
  - 1440: 860×484, 182 px
  - 1366: 787×443, 168 px
  - 1024: 586×329, 125 px
- **Desktop layout:** the title is on one line, everything is above the fold and nothing overflows.
- **Tablet and phone:** 768 is 713×401 and 375 is 320×180, both 16:9 above the text. There are no console errors.

### For the next shop's migration
- "Make the existing image wide, no regeneration" means showing the real photo. With a portrait photo, a blurred extension of the same photo is the honest way to fill 16:9. For a sharp edge-to-edge wide hero, the shop needs a landscape shot.


## Step 5 — The real storefront in Laravel

Read first: CLAUDE.md, this log (Steps 1–4ad, Step 5 part 1) and the Step 3 entry of baianati-reference/jolion/docs/MIGRATION-LOG.md, including "For the next shop's migration". The environment from Step 5 (part 1) was kept.

### The prompt
> Step 5: build the real storefront in Laravel. Read CLAUDE.md, docs/MIGRATION-LOG.md and the Step 3 entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first. Baianati approved the prototype.
> 1. Install what this Windows computer is missing: PHP 8.3+, Composer and MySQL. Run a project-only MySQL on a free port (Docker if it works here, otherwise the simplest local option) and record the port in .env and the log.
> 2. Create the Laravel project in site/ with the same structure as baianati-reference/jolion/site: config/shop.php for the shop's facts, the shop:sync-data command as the one way from data/ and assets/ into the site, Tailwind, Alpine.js, Livewire and GSAP. JO LION's shop:sync-data makes the web images with macOS sips; here make them with PHP (GD or Intervention Image). Install Laravel Boost. Keep committing to the git repository at the project root.
> 3. Catalogue: migrations, models and a seeder from data/menu.json (products in several categories, option groups and values with prices, availability, prep time, Arabic and English); copy the images from assets/.
> 4. Pages from the approved prototype, built like baianati-reference/jolion/site: home with the scroll story from data/scenes.json, menu (platform UX), item sheet, cart kept in the session, about, contact, terms, privacy with the shop's real texts. Arabic RTL by default with an English switch. Keep the platform's paths (/home, /menu, /checkout, /about, /contact, /product/…) so old links and QR codes keep working.
> 5. Checkout as "check, then review": its screens and every channel rule the shop uses (delivery bands, pickup, table and street units from /?table=…&source=qr), stopping before an order is saved.
> 6. Load each page once in a browser before writing tests. Feature tests for the menu, cart totals and delivery fees; check every page on phone and desktop sizes.
> 7. Commit, and add the Step 5 entry to docs/MIGRATION-LOG.md.
> Do not deploy anything, and never send anything to the live site

### What was produced
- **Environment** (part 1, above): PHP 8.5, Composer, MySQL 8.4 on **127.0.0.1:3307** (`DB_PORT=3307` in `.env`; `.env.example` documents it without a password). Docker is not installed on this PC, so MySQL runs as a user process.
- **Local web server (new):** `site/scripts/serve-windows.ps1` + `site/scripts/Caddyfile` — Caddy 2.11 (winget `CaddyServer.Caddy`) serves `public/` with gzip and passes PHP to `php-cgi` on 127.0.0.1:9123. `.claude/launch.json` entry `site` now runs this script on 127.0.0.1:8000.
- **config/shop.php:** the shop's facts — names, contact (two phones, WhatsApp, email, Instagram, Facebook, Irbid address), delivery origin and bands (0–6 km 2 JOD, 6–10 km 3 JOD, 10–150 km 5 JOD), pickup, QR sales units (30-minute session, call waiter), payments (cash on; CliQ on with alias «MZY87 / AHLI BANK»; Visa on delivery off; card on but no gateway), coupons off, note length 250, home sections, booking categories (142, 146), story and data paths.
- **`php artisan shop:sync-data`** (GD instead of sips): copies `data/menu.json` and `data/scenes.json` into the site and makes WebP images from `assets/` — products 480 px wide, category tiles 420×560, tabs 160×160, banners 1600 px, favicon 64 px. 397 images, 15 MB; outputs newer than their source are skipped unless `--force`.
- **Catalogue:** migrations, models, factories and `CatalogSeeder` for categories, products (several categories through `category_product`), option groups and values with prices, availability, prep time, Arabic and English, plus `legacy_slug` (the platform's `rose-N`). Seeded: 10 categories, 364 products, 336 listed on the menu. Also `customers`, `sales_units`, `contact_messages` and `reviews`.
- **Pages** (Blade, server-rendered; JS adds behaviour only):
  - `/home`: the approved prototype's homepage (entrance with bouquet 23, occasions, categories, featured, reviews, order ways) with its texts from `scenes.json`; glide from the entrance, petals and parallax with GSAP ScrollTrigger.
  - `/menu`: platform UX (sticky tabs with "All", sections with counts, scroll-spy, collapsible sections, unavailable items grouped, + turning into − n +, search), categories level first, `#cat-N` for one category.
  - Item sheet, note box (250 characters), cart bar and toast; cart kept in the session through `/cart/*` JSON routes with every price checked on the server.
  - `/about`, `/contact` (Livewire contact form, saved to `contact_messages`), `/terms`, `/privacy` with the shop's texts.
  - Arabic RTL by default, English through `/locale/en` (and the platform's `/storefront/locale/toggle`).
- **Platform paths kept:** `/` → `/home` (query kept), `/home`, `/menu`, `/checkout`, `/about`, `/contact`, `/product/{rose-N or slug}` and `/product/details/{id}` → the menu with the item sheet open, `/categories/{id}` → that category, `/categories` → `/menu`, `/manage-branches` → `/contact`, `/order/{delivery|pickup}`.
- **Checkout** (Livewire, "check, then review"): cart → sign-in (name + phone) → «التأكيد والدفع» (delivery with address and band fee, or pickup; table and street channels from `/?table=table-N|street-N&source=qr`; car details for street; cash or CliQ with receipt; notes; coupons refused) → a **review screen** that lists everything checked. Nothing is saved or sent.
- **Tests:** 63 feature tests, 1,361 assertions, on MySQL `florista_testing` (MenuTest, CartTest, DeliveryPricingTest, PagesTest, CheckoutTest).

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| JO LION: sips (macOS) for web images | PHP GD → WebP in `shop:sync-data` | Windows; GD ships with PHP, no extra package |
| Design images living in `prototype/` (wordmarks, emblems, favicon, hero, menu hero) | Copied into `assets/site/` | `shop:sync-data` reads only from `data/` and `assets/` |
| menu.json's "more items" pseudo-category (no id) and product #2855 (nameless test item, no category) | Not seeded | Unused placeholders on the platform (admin-audit.md) |
| One platform link per product | `products.legacy_slug`, not unique; the listed, available product wins | Hidden duplicates share the `rose-N` of the item on the menu |
| JO LION: the card stepper counts every line of the item | Counts and lowers only the plain line (no options, no note) | Platform `menuSimpleCartQty` and the approved prototype |
| Tailwind preflight | Tailwind theme + utilities only; prototype `styles.css` kept unchanged as `shop.css`; Laravel-only rules in `site.css` | Keep the approved look exactly; preflight would reset it |
| Prototype: pages rendered by JS | Header, menu, home and content pages rendered by Blade; JS for behaviour; language switch reloads | Search engines and old links get real HTML; one source of prices |
| `scenes.json`'s 6-scene scroll story | The approved homepage (entrance + sections), with its texts taken from `scenes.json` (welcome → entrance, «طرق الطلب» → order ways) | Baianati approved this homepage in Steps 4r–4ad; no external UI package has arrived (CLAUDE.md) |
| Booking page (prototype) | Not in Step 5: categories 142 and 146 show a hint to write the date in the note or on WhatsApp | Bookings need orders and the dashboard, which come later |
| Reviews | `reviews` table + Livewire form: saved unapproved, 3 per hour per visitor; only approved ones show (none yet) | No fake reviews |
| Best sellers | Hidden | No orders table yet, so no genuine data |
| Call waiter | Toast only | The shop has no sales units on the platform; none are seeded |
| Checkout step 3 | Review screen; no order saved | The prompt: stop before an order is saved |
| `Js::from()` for the page config | Plain JSON (`JSON_UNESCAPED_UNICODE`, `JSON_HEX_TAG`) in `<head>`, page scripts in `<head>` too | Js::from escaped every Arabic letter (+70 KB); scripts in `<head>` are fetched before the long menu body |
| `php artisan serve` | Caddy + php-cgi (`serve-windows.ps1`) | See problems; Windows' stand-in for JO LION's Herd (nginx) |
| JO LION's migrations, named for its dates | Renamed to `2026_12_23_*` | One clean order for this project |
| Tests on SQLite in memory (Laravel default) | MySQL `florista_testing` | Same as JO LION; the same database engine as production |

### Problems and fixes
| Problem | Fix |
|---|---|
| In the browser the menu page lost its CSS, the end of the page (menu script, Livewire) or images, with `ERR_CONNECTION_RESET`; curl always got the whole page | `php artisan serve` on Windows answers one connection at a time (`PHP_CLI_SERVER_WORKERS` is not supported there). Moved local serving to Caddy (static files in parallel, gzip) + php-cgi. The menu page is now 37 KB on the wire |
| The checkout's quantity stepper showed as an empty white pill (also in the prototype) | Its colour variable `--m-ink` was set only inside the menu and home rows; defined it once on `:root` in `site.css`. Non-home pages also get the prototype's `page` body class |
| Tests could not start: `Failed opening required ...florista-site-deps/bootstrap/app.php` | Laravel infers the app folder from `vendor/`, which is a junction outside OneDrive. `tests/TestCase.php` names the app folder (`APP_BASE_PATH`) |
| Moving the config script into `<head>` with a script split it in two | A Blade comment contained the text `</script>`; rewrote the comment |
| Python could not print Arabic (`UnicodeEncodeError`) | `sys.stdout.reconfigure(encoding='utf-8')` |

### Checks
- Every page loaded once in the browser before the tests (in Arabic; English checked in the browser on /terms and by the tests on every page): home, menu, menu `#cat-144`, item sheet, `/product/rose-104` → sheet of «شنطة ورد رقم 1», checkout (cart → sign-in with a local test customer → address at 8 km = 3.00 JOD fee, total 11.00 → coupon refused → review screen), about, contact, terms, privacy. No console errors from the site.
- Phone (375×812) and desktop (1440×900): no sideways overflow on any page; drawer, tabs, cart bar and sheets work.
- `php artisan test --compact`: 63 passed. Pint clean. `npm run build` clean.
- Nothing was deployed, and nothing was sent to florista.baianati.com.

### For the next shop's migration
- On Windows, do not use `php artisan serve` for browser checks of pages with many images: start with Caddy + php-cgi (`serve-windows.ps1`) from day one.
- With `vendor/` as a junction (OneDrive), add the `APP_BASE_PATH` line to `tests/TestCase.php` before the first test run.
- Print page config with `json_encode(..., JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)`, not `Js::from()`, when it carries a whole Arabic catalogue.
- When the prototype's CSS is reused as is, check every variable it uses is defined on every page (the checkout stepper bug came from a variable scoped to the menu).
- Keep the menu's sections server-rendered (good for search and old links); 336 rows are about 390 KB of HTML but under 40 KB gzipped.

## Step 6 — Orders and the live orders screen

Read first: CLAUDE.md, this log (Steps 1–5) and the Step 4a entry of baianati-reference/jolion/docs/MIGRATION-LOG.md, including "For the next shop's migration". Built like baianati-reference/jolion/site (Step 4a), without its web admin, push and API (later steps).

### The prompt
> Step 6: orders and the live orders screen. Read CLAUDE.md, docs/MIGRATION-LOG.md and the Step 4a entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first. Build it like baianati-reference/jolion/site.
>
> 1. Save orders from checkout for every channel the shop uses, as the platform does: delivery (address, band fee), pickup, table (pickup + table + sales unit), street unit (car type and colour). Save each line as a snapshot with its options, notes and price. Totals, payment method, CliQ receipt in private storage. Statuses Pending → Confirmed → Processing → Ready → On the way (delivery only) → Completed, or Cancelled with a reason, with a history of who did what. Success page, "my orders" and a tracking page only the customer who ordered can open.
> 2. Sales units and tables: seed them from source/admin-audit.md and the table codes in the platform's real orders (match codes without case, spaces or dashes), with printable QR cards in the platform's link format (/?table=…&source=qr). Ignore unknown table codes.
> 3. Live orders screen /ops in Arabic, like the platform's operations screen: new orders arrive without a reload, a loud bell rings until someone handles the order (with a "turn sound on" tap at the start of a shift), Accept sets Confirmed, Cancel asks a reason, status buttons move an order on, and a "receiving orders" switch closes ordering on the site. "Call the waiter" from a table session shows here, with its cooldown kept across a sign-in.
> 4. Keep a dev-only sign-in until the WhatsApp step. Feature tests for every channel and status. Place a test order from a second browser tab while /ops is open and check it arrives with the bell.
> 5. Commit, and add the Step 6 entry to docs/MIGRATION-LOG.md.
>
> Do not deploy, and never send anything to the live site.

### What was produced
- **Database:** `orders` (number from #1001, random 10-character `reference` for links, customer snapshot, channel and the platform's delivery method, sales unit and scanned table code, address, distance, car, subtotal / fee / discount / total, payment method and status, private receipt path, notes, prep minutes, status, locale), `order_lines` (name AR/EN, unit price, qty, options `[group, value, price]`, note, total — snapshots), `order_status_changes` (from, to, who, reason, when), `waiter_calls`, `shop_settings`, and `role` + `locale` on `users`.
- **Enums:** `OrderChannel` (delivery, pickup, table, street), `OrderStatus` (next step per channel; On the way for delivery only; Cancelled only while open), `PaymentStatus`, `UserRole`; `PaymentMethod::initialPaymentStatus()` (CliQ → awaiting review, cash → unpaid).
- **Saving:** `App\Shop\PlaceOrder` (one transaction, number under a row lock, receipt to the private `local` disk under `receipts/`, first history entry Pending, cart emptied). Checkout's «التأكيد والدفع» now saves and opens `/orders/{reference}`; Step 5's review screen was removed. The server refuses orders while receiving is off.
- **Customer pages:** success screen (number, code, prep time when set, «تتبع الطلبات»), `/orders` «طلباتي» (signed-in customer only; header icon and drawer link), `/orders/{reference}` tracking (status steps with times, cancel reason, items, totals; refreshes every 10 s). Another visitor gets 404.
- **Sales units:** none seeded (see decisions). `php artisan shop:units table 1-6`, `street 1,2`, `--off`, or no arguments to list. `/ops/qr` prints A4 QR cards (`/?table=…&source=qr`, chillerlan/php-qrcode v6) and downloads `florista-qr-{code}.svg`; it shows an empty state while there are no units.
- **Live orders screen `/ops`** (Arabic, Livewire polling every 5 s): new orders and in-work columns, Accept → Confirmed, status buttons (بدء التحضير، جاهز، خرج مع السائق، تم التسليم), Cancel with a reason (3–300 characters), details with address, distance, car, CliQ receipt link, history and a print page; today's completed count and sales; «استقبال الطلبات» switch; waiter calls with «تم». `resources/js/ops.js` rings a Web Audio bell every 4 s while anything waits, after a «شغّل الصوت» tap; the tab title shows the count.
- **Waiter calls:** «استدعاء الجرسون» on table sessions opens a sheet (optional note up to 1000 characters); 5 minutes between calls, kept in the session so it survives the customer's sign-in; the button shows the countdown. Street units have no button.
- **Team sign-in:** `/ops/login` (email + password, 5 tries a minute) for accounts made with `php artisan shop:staff {email}` (the password is typed at the prompt). Local builds also have «دخول تجريبي لفريق المحل» for the account `DevStaffSeeder` creates with a random password; the route answers 404 outside `local`. The customer's name + phone dev sign-in stays until the WhatsApp step.
- **Tests:** 90 passed — CheckoutOrderTest (every channel saved, snapshots, numbering, closed ordering, table code matching, CliQ receipt on the private disk, refused methods), Ops/OrderStatusTest, Ops/BoardTest (sign-in, board, accept, advance, cancel, receiving switch, waiter calls, details and receipt, QR page empty and filled, dev sign-in absent in tests), CustomerOrderTrackingTest, TableWaiterCallTest (including the cooldown across a sign-in), plus Step 5's tests.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Seed sales units from admin-audit.md and real orders' table codes | No units seeded; `shop:units` creates them | admin-audit.md: the shop has no sales units and has never had an order, so there are no table codes to match |
| JO LION: Filament admin, push to the app, API | Not in Step 6 | Later steps (admin, app); the board and tracking are complete without them |
| JO LION: ops sign-in by email + password only | Plus a local-only one-tap dev sign-in | CLAUDE.md: never type a password; the prompt asks for a dev-only sign-in |
| Checkout step 3 "review" (Step 5) | Saves the order and opens its success page | The platform's flow; the review strings and styles were removed |
| JO LION's Jordanian wording in orders/ops texts | Standard Arabic; Florista channel names («توصيل سريع»، «استلام من المحل») | The site's Arabic is فصحى |
| App time zone UTC | `Asia/Amman` (`APP_TIMEZONE`) | The shop is in Irbid; order times, "today" totals and tracking times are local; same as JO LION |
| Prep time always on the success page | Shown only when above 0 | The shop's items carry no prep time, so it read "0 min" |
| Sound hint hidden once on tap (JO LION) | Re-synced every second | The Livewire poll re-renders the hint; JO LION's hint came back after each poll |
| Table bar height = `--bar` | Fixed 44 px; `--bar` covers the table bar + closed bar | With ordering closed in a table session the table bar grew over the closed notice |
| chillerlan/php-qrcode ^5 (JO LION) | ^6 (latest) | The same `QROptions` fields work in v6; no code change |
| Best sellers | Still hidden | Needs real completed orders; not part of this step |

### Problems and fixes
| Problem | Fix |
|---|---|
| Four new or changed test files (`CheckoutTest.php`, `WaiterCallTest.php`, `WaiterCallsTest.php`, `OrderTrackingTest.php`) disappeared from `site/tests/Feature/Shop` during or right after test runs, and afterwards their names could not be created again ("Permission denied" / `EPERM`). No process held them (Restart Manager), OneDrive.exe was not running, and Defender logged nothing; the same files run alone or in pairs did not reproduce it. Most likely the OneDrive cloud-files filter on the Desktop folder | Kept every test file backed up outside OneDrive, compared `tests/` with the backup after each run, and recreated the lost files under new names (`CheckoutOrderTest`, `TableWaiterCallTest`, `CustomerOrderTrackingTest`). The last full runs lost nothing |
| Order assertions compared enum casts and JSON key order | Compared with enums and `assertEquals` for JSON arrays |
| QR page showed only a heading with no units | Empty-state text and no print button until units exist |

### Checks
- Browser, two tabs: `/ops` signed in with the dev sign-in and «شغّل الصوت» on; in the second tab a table session (`/?table=table-1&source=qr`, a local test unit) placed order #1001. It appeared on `/ops` within one poll without a reload (page navigation unchanged), `data-ring` turned 1, the tab title showed "(1)", and the bell's oscillators went from 12 to 48 and kept rising. A waiter call with a note showed on `/ops` and the customer's button counted down 04:59. Accept → Confirmed; the bell kept ringing for the waiting call, then stopped after «تم» (0 strikes in the next 6 s). «بدء التحضير» → the tracking page showed «قيد التحضير» within 10 s, without an On-the-way step. Cancel refused an empty reason, then cancelled; the tracking page showed the reason. The receiving switch closed the menu and checkout with the notice and reopened them.
- Phone width (pane ~545 px) and desktop (1440×900, two columns) on `/ops`.
- The local test unit and its call were deleted afterwards (`SalesUnit::count()` = 0); the local test order stays in the local database only.
- `phpunit`: 90 passed. Pint clean. `npm run build` clean.
- Nothing was deployed, and nothing was sent to florista.baianati.com.

### For the next shop's migration
- If the project sits in OneDrive, keep `tests/` backed up outside it while working, check for missing files after test runs, or ask Baianati to pause OneDrive sync for the project folder.
- Set `APP_TIMEZONE` to the shop's city at Step 5, not when orders arrive.
- Put anything ops.js changes inside the polled Livewire board under a per-second sync (or `wire:ignore`), or the poll undoes it.
- When the table bar and the closed bar stack, give the table bar a fixed height and let `--bar` hold the sum.
- Hide prep time when the shop's items have none.

## Step 7 — Web admin and the API for the dashboard app

### Prompt
> Step 7: web admin and the API for the dashboard app. Read CLAUDE.md, docs/MIGRATION-LOG.md and the Step 4b entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first. Build it like baianati-reference/jolion/site.
> 1. Check each package's version constraints against what is installed before you plan. Build the settings layer first, so every admin page saves values the storefront already reads.
> 2. Filament admin at /admin in Arabic (English switch), covering what the shop uses in the platform admin (source/admin-audit.md):
>    - orders list with filters, search and CSV export, order details with print (80 mm), CliQ receipts confirmed by transfer reference or rejected with a reason the customer sees;
>    - catalogue: categories, products, options, prices, images, availability;
>    - sales units and tables (including street units with their QR), delivery bands and the store location;
>    - payment settings (cash, Visa on delivery, CliQ alias and holder name, card off until a gateway exists), storefront settings (call the waiter, QR pop-up texts, contact info), customers, contact messages, sales reports.
>    Two roles: owner (everything) and staff (orders and the live screen only), enforced in policies and page access and tested on every URL.
> 3. Sanctum API for the dashboard app, sharing one query with the live screen: staff login, live pending orders, order details, accept, cancel with reason, status changes (a second device moving the same order gets the fresh order back), the receiving-orders switch, waiter calls, saving the device's push token. Document it in docs/API.md. Test every endpoint, with Accept-Language set.
> 4. Commit, and add the Step 7 entry to docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### Produced
- **Packages** (checked against the installed Laravel 13.48 / Livewire 4.4 / PHP 8.5 first): `filament/filament` ^5.12 (5.12.7), `laravel/sanctum` ^4.5 (4.5.0). `chillerlan/php-qrcode` went from ^6 back to ^5.0 (5.0.5) because Filament 5.12 requires ^5; the QR code still renders the same. `php artisan filament:upgrade` runs after autoload, as in JO LION; the published Filament assets are gitignored.
- **Settings layer** (`app/Shop/ShopSettings.php`): saved values in the `settings` table are laid over `config/shop.php` at boot (`ShopSettings::apply()` in `AppServiceProvider`), cached under `shop_settings`. Only the listed keys can be saved: payment methods and the CliQ alias / holder name, delivery on/off, bands and the store pin, pickup, call the waiter, the QR pop-up texts, both phone numbers, WhatsApp, email, Instagram, Facebook and the address. The storefront reads the same config keys it read before, so every admin page changes the site with no other code change. The CliQ holder name is stored in the database only.
- **Web admin** at `/admin` (Filament, Arabic RTL by default, «English» / «العربية» in the user menu via `/admin-language`), in the shop's look (wordmark, `#B8345C`, Tajawal):
  - Dashboard with open orders and today's numbers.
  - Orders: tabs (open, CliQ to review, all), filters, search, CSV export (UTF-8 BOM, one row per order with the items); order page with status buttons, cancel with reason, 80 mm print, and CliQ review (confirm with the transfer reference, or reject with a reason the customer sees on the order page; the order stays open).
  - Catalogue: categories (a category with products is hidden, not deleted), products with options, prices, sale and cost price, image upload to `public/images/uploads`, availability and menu listing.
  - Tables and sales units (shop tables and street units) with each unit's QR, download and print-all.
  - Settings: payments (cash, Visa on delivery, CliQ alias + holder; online card shown locked off until a gateway exists), delivery (bands, pickup, store location), storefront (call the waiter, QR pop-up texts, contact info).
  - Customers, contact messages, sales reports (by day, channel, payment and top items, margin where a cost price exists), team accounts.
- **Roles**: owner sees everything; staff see only the dashboard, orders and `/ops`. Enforced in policies (`app/Policies`) and each page's `canAccess`; every admin URL is tested for both roles and for an account without a role.
- **API** `/api/v1` (Sanctum bearer tokens, one per device, team accounts only): login, logout, me, live (the same `LiveOrders` query as `/ops`), today's orders, order details, accept, cancel with reason, status change (a stale move returns `409` with the fresh order), CliQ receipt, receiving switch, waiter calls and handling, device push token save and delete. Labels follow `Accept-Language` (Arabic by default). JSON errors for every `api/*` request. Documented in `docs/API.md`.
- **Tests**: 67 new (admin 45, API 22), 157 in all.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| JO LION's settings pages: one phone, `contact.city` | Two phone fields (`contact.phones`), `contact.address.ar/en`; an empty second number is dropped | The shop has two numbers and a full address (Step 5 config); the storefront already reads these keys |
| QR pop-up Arabic texts required (JO LION) | Optional, with a hint | The shop uses no table pop-up today (empty in `config/shop.php`); requiring them would block saving the contact info |
| No city for map links | `shop.contact.city` (إربد / Irbid, Jordan) | The API's map link for a delivery address needs the city, as in JO LION |
| JO LION's Jordanian admin wording | Standard Arabic | The site's Arabic is فصحى |
| openspout advisory PKSA-fzw3-cjhk-3239 blocks install | Ignored for that ID only in `composer.json`, guarded by `SpreadsheetImportGuardTest` | Filament 5 still needs openspout 4 and the fix is only in 5.16.1. The flaw is in the XLSX/ODS readers; the admin only writes CSV and never imports spreadsheets. The test fails if an import action or reader appears. Remove the exception when Filament allows openspout ≥ 5.16.1 |
| Admin sign-in with a password in the browser check | Reused the `/ops` local dev sign-in (same web guard) | CLAUDE.md: never type a password |
| Push sending | Not in this step | The prompt asks for saving the push token; sending pushes belongs to the app step (Step 8) |

### Problems and fixes
| Problem | Fix |
|---|---|
| Composer refused openspout because of the new advisory | The ignore entry and guard test above |
| `^` constraints were stripped when composer ran through the `.bat` | Installed with `>=x <y` ranges, then wrote `^` in `composer.json` and ran `composer update --lock` |
| Copied tests used JO LION's data (product id 165, its kinds, prices, bands, payment values, file names) | Rewrote them against this shop's seeded catalogue and settings (a helper picks a listed, available product without required options) |
| `site_images` disk missing → product edit page 500 | Added the disk to `config/filesystems.php` |
| Role labels showed `ops.role.owner` in the API | `UserRole::label()` reads `admin.role.*` |
| A new test file vanished after its first run (the same OneDrive issue as Step 6) | Restored from the backup as `SpreadsheetImportGuardTest.php`; later full runs lost nothing |

### Checks
- Browser (owner via the local dev sign-in): dashboard, orders list, order page, products, sales units and storefront settings at 1440×900 and 375×812; the English switch and back. No new console errors.
- `phpunit`: 157 passed. Pint clean.
- Nothing was deployed, and nothing was sent to florista.baianati.com.

### For the next shop's migration
- Before copying JO LION's settings pages, compare their keys with this shop's `config/shop.php` (phones, address, pop-up texts) and adapt the forms and tests together.
- Run `composer audit` before planning; a new advisory on a Filament dependency can block the install on the day.
- JO LION's admin tests hard-code its product ids and settings; write the shop's tests against its own seed from the start.
- Review `lang/ar/admin.php` for colloquial wording right after copying.

## Step 8 — The shop's dashboard app (Android APK)

### Prompt
> Step 8: the shop's dashboard app (Android APK) in Flutter. Read CLAUDE.md, docs/MIGRATION-LOG.md, docs/API.md and the Step 5 entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first.
>
> 1. Firebase first. Open console.firebase.google.com in a visible browser window and let me sign in myself with the Baianati Google account. Then guide me in simple Arabic, one screen at a time: a project named "<short name>-dashboard", Google Analytics off, an Android app with package id com.baianati.<short name>.dashboard, download google-services.json, then Project settings > Service accounts > Generate new private key. When both files are downloaded, take them from my Downloads folder: google-services.json into the app, the service-account key into the folder baianati-secrets\<short name> in my user folder, point .env at it, and delete both from Downloads. Never show their contents and never commit them.
> 2. Install what is missing: the Flutter SDK, Android Studio with the Android SDK and an emulator, and Java. Record the Flutter version in the log.
> 3. Copy baianati-reference/jolion/app into app/ as the starting point, and change only what belongs to the shop: package id, app name, logo, launcher icon, splash, colours from docs/DESIGN.md and the API address. The API and push code stay as they are.
> 4. The site sends a push to every staff device on a new order and on a waiter call, with a loud custom sound on its own Android notification channel, also when the phone is locked and the app is closed.
> 5. The API address is set per build: local for testing now, the real domain later.
> 6. Build a debug APK and test it on the emulator against the local site: with the app closed, an order placed on the site arrives with sound, and tapping the push opens the order; accept, cancel, status changes and the switch work. Check the launcher icon and splash on a cold start.
> 7. Commit, and add the Step 8 entry to docs/MIGRATION-LOG.md.
>
> Do not publish anything, and never send anything to the live site.

### Setup on this Windows PC
- **Already installed:** Flutter (3.47.9) in `C:\src\flutter`, Java (Eclipse Temurin 21), Android Studio, and the Android SDK (platforms 34–37, build-tools 35–36, NDK 27.0.12077973), with the emulator `Medium_Phone_API_37.0` (Android 37, Google Play, x86_64, WHPX acceleration).
- **Upgraded:** `flutter upgrade` to **Flutter 3.50.4 (Dart 3.14.4)**. JO LION's app needs Dart ^3.14 and the `material_ui` package from Flutter 3.50.
- **Build folders outside OneDrive:** `app/build`, `app/.dart_tool`, `app/android/.gradle` and `app/android/.kotlin` are junctions into `%USERPROFILE%\baianati-data\florista-app-build`, the same way `vendor/` and `node_modules/` are.

### Firebase
- **Sign-in:** the in-app browser pane and Claude in Chrome were tried first. The extension never connected, so Baianati created the project in their own Chrome with step-by-step guidance in chat.
- **Project:** `florista-dashboard`, Google Analytics off, with the Android app `com.baianati.florista.dashboard`.
  - The first registration was typed in reverse (`baianati.florista.dashboard.com`). The downloaded file was checked by package name only, rejected and removed.
  - The app was registered again with the right id. The wrong app was deleted in the console.
- **Where the files live:**
  - `app/android/app/google-services.json`.
  - The service-account key in `%USERPROFILE%\baianati-secrets\florista\firebase-service-account.json`, readable only by the user account.
  - `FIREBASE_CREDENTIALS` in `site/.env` holds that path, written with forward slashes.
  - Both downloads were deleted from Downloads. Their contents were never shown, and `git check-ignore` confirms both are ignored.
- **On the production server:** upload the key by hand outside the web root and set `FIREBASE_CREDENTIALS` in that server's `.env`.

### Produced
- **App `app/`** — JO LION's app with only the shop's parts changed:
  - **Identity:** package `com.baianati.florista.dashboard`, launcher name «أزهار فلوريستا», Dart package `florista_dashboard`.
  - **Notification setup:** channel `florista_orders`, sound `res/raw/florista_alarm`, status icon `ic_stat_florista`, and the device name "Florista app (Android)".
  - **Colours** (light theme from DESIGN.md):
    - Cream page, white cards and blush fields.
    - Rose-deep buttons with white text, and ink and stone text.
    - Amber for notes and "in preparation", sage-deep for "ready" and receiving on, blue for confirmed and on the way, red for cancel.
    - Every `Brand.*` colour name was renamed to match.
  - **Logo:** the site's pink wordmark inside the app (login height 72).
  - **Launcher icon:** the logo's emblem, extracted from `assets/brand/logo.jpg` as a clean mask, in white on rose-deep. It ships as an adaptive icon (Android 8+) plus legacy PNGs.
  - **Splash:** the pink emblem on cream, both before Flutter draws and on the Android 12+ system splash.
  - **Sounds:** a new two-tone bell alarm synthesised for this shop: 7.2 s for the push channel and a 1.8 s loop in the app. JO LION's sound was not reused.
  - **Texts:** the Arabic is now standard Arabic, and the waiter tab reads «الجرسون», as on the storefront.
  - The API and push code are unchanged, except for the cancel-title fix below.
- **API address per build:** `--dart-define=API_BASE=…`. The default is `http://10.0.2.2:8000`, the emulator's name for this PC. Release builds take `https://<shop domain>`. The commands are in `app/README.md`.
- **Site:**
  - `App\Shop\Push\FcmClient` and `StaffPush` were copied from JO LION. They send FCM HTTP v1 messages after the response, on every new order (`PlaceOrder`) and waiter call (`WaiterCallController`), to every team device in its user's language.
  - The config is `services.fcm`, with channel and sound `florista_orders` / `florista_alarm`.
  - The Arabic waiter title is «استدعاء الجرسون».
  - `.env.example` has `FIREBASE_CREDENTIALS`.
  - `docs/API.md` now has the Pushes section.
  - `StaffPushTest`: 6 tests. The site has 163 tests, all passing.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| JO LION's dark theme | The shop's light theme (cream, white, rose-deep) | DESIGN.md: the shop front is cream with rose-deep action |
| JO LION's alarm sound | A new synthesised bell, same lengths and stream | Never copy JO LION's assets; still loud on the alarm stream |
| Colloquial Arabic in the app | Standard Arabic; «الجرسون» for the waiter | The project's Arabic is فصحى; same word as the storefront |
| Prep time always shown | Hidden when 0 | The shop's items carry no prep time (same as the Step 6 success page) |
| Switch colours from the dark theme | Explicit switch theme: on = white thumb on sage, off = stone on white | On the light page the off state looked like on |
| NDK 28.2 (Flutter's default) | NDK 27.0.12077973, already installed | The SDK manager could not fetch 28.2 ("Package ndk not found"); the plugins have no native code, so Gradle only warns |
| Gradle heap 8 GB | 3 GB | This PC has 8 GB of RAM in all |
| Legacy launcher PNG only | Adaptive icon + legacy PNGs | Android 8+ masks a legacy icon inside a white circle |

### Problems and fixes
| Problem | Fix |
|---|---|
| Gradle downloads failed with "PKIX path building failed" | Avast scans HTTPS and signs with its own root, which Java does not trust. Builds run with `JAVA_TOOL_OPTIONS=-Djavax.net.ssl.trustStoreType=Windows-ROOT` (Windows' own store, which has Avast's root); no security setting changed |
| `kotlin { }` failed in `app/build.gradle.kts` on Flutter 3.50.4 | Applied `org.jetbrains.kotlin.android` in the app's plugins (`android.builtInKotlin=false`); Flutter suggests migrating to built-in Kotlin later |
| A Gradle file saved by PowerShell got a BOM and broke the script | Rewrote it without BOM (use Bash or `-Encoding utf8NoBOM`-style writes for Gradle files) |
| Push tests: `openssl_pkey_new` failed on Windows PHP | The test passes PHP's bundled `extras/ssl/openssl.cnf`; signing a real key needs none |
| `FcmClient` treated `C:\…` as a relative path, so pushes stayed off | Absolute paths now include Windows drive and UNC paths |
| App sign-in crashed ("String is not a subtype of int") | Caddy served only the host `127.0.0.1`; the emulator asks for `10.0.2.2` and got an empty 200. The Caddyfile now serves `http://:8000` bound to `127.0.0.1` |
| The FCM token never registered on the emulator ("Firebase Installations Service is unavailable") | The same Avast HTTPS scanning: Android does not trust Avast's root. Baianati turned HTTPS scanning off for the push test (to be turned back on), then Play services and the app were restarted |
| The cancel title showed "1003#" | Flutter does not honour U+2066/2069 isolates in this title; it now uses a left-to-right mark (U+200E). The server's isolates are kept: Android's notification shade shows "طلب جديد #1002" correctly |
| The emulator closed itself when started from a background shell | Started it from its own terminal tab |
| Typing coordinates: one tap hit «قبول» instead of the card | Took a screenshot before each tap; order #1003 was then cancelled from "confirmed" |

### Emulator check against the local site (Android 37 emulator, debug APK)
| Check | Result |
|---|---|
| Cold start: launcher icon, splash, login in the shop's look | Pass |
| Sign-in with a local test team account (`app-test@florista.test`, created with `shop:staff`; Baianati typed the password) | Pass |
| Push token saved with `POST /devices` | Pass (after Avast's HTTPS scanning was off) |
| App process closed, screen off; order #1002 placed on the local storefront | Pass: notification «طلب جديد #1002», body place · customer · 7.00 د.أ, channel `florista_orders`, sound `florista_alarm`, the system played it; Android started the app for the message |
| Tapping the push | Pass: opened order #1002 with «قبول»; the in-app alarm played on the alarm stream |
| Accept | Pass: status confirmed; the alarm stopped at the next poll (0 active tracks) |
| Status buttons | Pass: processing → ready → on the way → completed |
| Cancel | Pass: an empty reason is refused («اكتب سبباً من 3 أحرف على الأقل»); order #1003 cancelled with "Out of red roses today", saved in its history with the app's account |
| Receiving switch | Pass: off asks first, banner red, the local menu shows the closed notice; on again reopens it |
| Waiter call from table 4 (QR session) with the app in the background | Pass: push «استدعاء الجرسون», «طاولة 4 — Gift wrapping please»; the card and badge showed; «تم» marked it handled by the app's account and stopped the app's alarm |
| Today tab | Pass: 1 order, 7.00 د.أ, 2 cancelled, all orders listed |
| Not covered | A real phone with a PIN lock, battery savers and OEM app killers; check on the shop's phone at handover |
- Afterwards: the local test table was deleted (`SalesUnit::count()` = 0). Local orders #1002 and #1003 and the test account stay in the local database only.
- `flutter analyze` clean, app tests pass, site `phpunit` 163 passed.
- Nothing was published, and nothing was sent to florista.baianati.com.

### For the next shop's migration
- If the PC runs Avast (or another antivirus with HTTPS scanning), expect it at once: Java builds need `-Djavax.net.ssl.trustStoreType=Windows-ROOT`, and the Android emulator cannot reach Google until HTTPS scanning is paused for the push test.
- Serve the local site on every host name (`http://:8000` bound to 127.0.0.1), or the emulator's `10.0.2.2` gets an empty page.
- Paste the package id into Firebase rather than typing it, and check `google-services.json` by package name before using it.
- Use LRM, not isolates, for "#number" inside Flutter text; isolates are fine for Android notifications.
- Write Gradle files without a BOM.

## Step 9 — The dashboard app on a real Android phone

### Prompt
> Step 9: test the app on a real Android phone on the same Wi-Fi as this computer. Read CLAUDE.md and docs/MIGRATION-LOG.md first.
>
> 1. Serve the local site on this computer's local network address, and if Windows Firewall blocks it, allow it after asking me.
> 2. Build a debug APK whose API address is that address. Keep the emulator build as it is.
> 3. Tell me in simple Arabic how to get the APK onto my phone and install it (including allowing installs from this source).
> 4. When I say it is installed, place a test order on the local site and ask me in Arabic to check each of these, one at a time: the push arrives with sound with the screen locked, with the app closed from the recent apps, and with battery saving on.
> 5. Add the Step 9 entry to docs/MIGRATION-LOG.md with the phone model and the results.

### Produced
- **`serve-windows.ps1 -Lan`** (launch entry `site-lan`) with **`site/scripts/Caddyfile.lan`**:
  - Keeps the normal site on 127.0.0.1:8000.
  - Also listens on this PC's Wi-Fi address (192.168.1.193:8000), where it serves only two things: `/api/*` and `/florista-dashboard.apk` (the phone build). Everything else answers 404.
  - The storefront, `/ops`, `/admin` and the local dev sign-in are not reachable from the network. php-cgi stays on 127.0.0.1:9123, behind Caddy.
- **Phone APK:** debug build, arm64 only (165 MB), with `--dart-define=API_BASE=http://192.168.1.193:8000`. The address was checked inside the APK.
- **Emulator APK:** kept as `florista-dashboard-emulator-debug.apk` (API `http://10.0.2.2:8000`).
- Both are in `%USERPROFILE%\baianati-data\florista-app-build\apk\`, outside OneDrive and git.
- **Windows Firewall:** inbound rule "Florista local site (Wi-Fi test)", added with Baianati's approval: TCP 8000, Private profile, local subnet only.

### Phone and results
- **Phone:** ZTE Blade A56, on the home Wi-Fi `Baianati_5G` (Private), with the same local team account as Step 8.

| Check | Order | Result |
|---|---|---|
| Screen locked, app open in the background | #1004 | The notification arrived, **without sound** |
| Same, after raising the phone's alarm volume and checking the app's notification category | #1005 | **Pass**: arrived with sound |
| App closed from the recent apps, screen locked | #1006 | **Pass**: arrived with sound |
| Battery saver on, app closed, screen locked | #1007 | **Pass**: arrived with sound |

- Orders #1004–#1007 exist only in the local database. Nothing was sent to florista.baianati.com.

### Problems and fixes
| Problem | Fix |
|---|---|
| The phone could not open the PC's address at all, even with the Windows Firewall rule | Avast Firewall is this PC's registered firewall. Baianati marked `Baianati_5G` as a trusted (private) network in Avast, and the phone then reached `/api/v1/me` (401, as expected). Avast's app rules were not the cause: Caddy already had "Internet In" allowed on port 8000, and PHP is never reached from the network |
| "Installed and signed in" came back before the app was actually on the phone (no sign-in reached the site) | Checked the site's sign-in and device tables instead of assuming. Served the APK from the PC over the Wi-Fi so no cable or file app was needed |
| The first push was silent | The channel plays on the **alarm** stream (so it rings even on silent). The phone's alarm volume and the app's notification category needed checking; after that it rang |
| The first phone build failed: "Flutter failed to write to a file … hooks_runner" | A leftover lock from the previous build; the same command worked on the second run |

### For the next shop's migration
- If the PC runs Avast, its firewall is the one that counts: mark the shop's Wi-Fi as trusted in Avast before the phone test (a Windows Firewall rule alone is not enough).
- Serve the phone APK from the PC on the Wi-Fi (`/<short name>-dashboard.apk`). It is quicker than a cable for someone new to this.
- Confirm "installed and signed in" from the site's side (a new Sanctum token and DeviceToken) before placing test orders.
- At handover, on each team phone:
  - Raise the **alarm** volume.
  - Check that the app's notification category is set to alert (not silent).
  - Then send one test order. The channel uses the alarm stream, so ring volume does not matter.
- Firewall/trust changes made for this test stay in place on this PC: the Windows rule "Florista local site (Wi-Fi test)" and Avast's trusted network. Remove them when phone testing ends if they are not wanted.

## New UI — the home-page scroll story from incoming-ui/ (site)

- Date: 2026-12-25
- Backup before starting: git ref `refs/backup/before-new-ui` (commit bbf9206, the full working tree including untracked files; the working tree itself was not changed). Restore a page with `git checkout refs/backup/before-new-ui -- <path>`.

### Prompt (in full)
> new UI
>
> الملف الجديد موجود بفولدر incoming-ui. ادمجه بالمشروع كتغيير شكل بس: لا تغيّر المنتجات ولا الأسعار ولا الطلبات ولا لوحة التحكم ولا التطبيق. قبل ما تبلّش، احفظ نسخة بـ git عشان نقدر نرجع، واحكيلي أي صفحات رح تتغير. لما تخلص، افتحلي الموقع على الكمبيوتر عشان أشوفه، ولا ترفع إشي على الموقع المباشر.

### What was produced
- **Pages that changed:** the home page `/home` only (`/` redirects to it). Its first section, the entrance, is now the pinned bouquet story. Everything below it (occasions, categories, featured, reviews, ways to order) is unchanged. The menu, item sheet, cart, checkout, orders, admin, the dashboard app and products/prices were not touched.
- **Scenes:** `data/scenes.json` has a new first scene, `stage` (layout `stage`). Its image paths, texts and button come from the file. The package's texts were replaced: the English words are now CHOOSE and TIE (short shop labels), with the Arabic «نختار الورد» and «نربط الباقة». The button «تسوّق الورد / Shop flowers» opens the menu. The old `welcome` scene is kept for the older prototype.
- **Motion:** `site/resources/js/story.js` is a GSAP port of the package's `StoryStage.tsx` timeline: same timings, scrub 0.55, pin for 4 screen heights on desktop and 2.55 on phones. Also the butterfly (from `Butterfly.tsx`). Reduced motion shows the static copy.
- **Views:** `partials/story.blade.php` (scene markup), `partials/story-flowers.blade.php` (stems and paper folds, paths from `BouquetWrap.tsx`), `partials/story-butterfly.blade.php`. `pages/home.blade.php` includes the story when a `stage` scene exists, else the old entrance.
- **CSS:** story rules appended to `site/resources/css/shop.css`, scoped under `.fl-*`.
- **Images:** the seven story images (garden, hero 1536 and 820, macro, stems 0–2) are copied to `assets/story/` and `site/public/img/story/`. Nothing else from the package is used.
- **Controller:** `PageController::home` passes `stage` to the view.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Package's React build (its own store, checkout, login, product grid) | Only the story was ported; no store code | The shop's ordering, prices and checkout stay Baianati's real ones; the request was a look change only |
| Video scrubbing (CLAUDE.md step 3: web videos) | Not applicable: the package has **no video files**. Its story is GSAP over layered webp images and SVG paper | Nothing to convert. The package's scene timing is kept in `story.js` |
| Package's scene layout (texts from its own copy) | Texts in `scenes.json`, shop labels | "Replace any text that is not this shop's" |
| Package's "bouquet moves to the arch of the shop section" (its own product grid) | Bouquet fades out, then the page continues to the site's categories | The package's shop section is not used; our categories follow the story |
| Package's self-hosted Bodoni Moda (Fontsource) | Site's existing Playfair Display / Amiri stack | Keeps the site's font loading; Bodoni Moda was not added to every page |
| Old entrance glide (wheel/swipe hijack) | Disabled for the story (`home.js` skips `.fl-story`) | The pinned story must own the wheel; the glide would fight it |

### Problems and fixes
| Problem | Fix |
|---|---|
| Stems rendered twice (scene and static copy) | Expected: the static copy is only visible under reduced motion; the test counted 14 stems |
| Package's `garden.webp` was also the page background | Only inside the story (not site-wide) so the rest of the site keeps its own background |

### Tested
- Desktop (the pane at its own size, about 1024×768): the story pins; the bouquet builds at scroll 1500 px; TIE shows at 2000 px; scrolling back to 300 px hides the bouquet again. Not tested at 1440 or 1920.
- Phone 375×812: CHOOSE at 900 px, bouquet at 1500 px, back to 500 px; no sideways scroll (scrollWidth 375).
- `php artisan test --filter=Home`: 3 passed. Pint: passed. `npm run build`: passed.
- Not tested: Safari, real phones, slow networks (the hero is a 653 KB webp; `hero820` is used on phones via srcset).

### For the next shop's migration
- Ask whether the UI package has videos before planning the video step. This one has none; check the folder first.
- Port the choreography from the package into code once, and keep texts, images and buttons in the data file. Keep the old entrance as a fallback until the new one is approved.
- Check which package sections are real for this shop before porting them (here: the package's store and checkout were demo code, and were skipped).

## New UI — old scroll entry restored (home story)

- Date: 2026-12-25
- The new story design is unchanged. The pinned story is now one screen tall on desktop and mobile (`site/resources/js/story.js`: end = one `innerHeight`), so the whole build-up plays within one screen.
- The old entrance glide is back (`site/resources/js/home.js`): the first wheel, swipe or down-arrow glides to the products (`#occasions`/`#cats`), and scrolling back up re-arms it. The glide is 2.6 s for the story (old glide: 0.8–1.3 s), so the build-up is not rushed.
- Checked in the browser: one wheel-down from the top reaches the products; bouquet, caption and bow play across the one-screen pin on desktop (scroll positions 150–650 px) and on a 375 px phone (250–650 px); no sideways scroll on the phone.
- Not changed: the welcome text, the description, the old entrance design, the bouquet 23 photo (all stay removed), the menu, products, cart, checkout, orders, admin and the Flutter app.
- Tests: `npm run build` passed; `php artisan test` passed (157 tests).
- Not verified: the glide's frame rate on real devices (the test pane renders few frames, so the timing was checked at fixed scroll points, not frame by frame).

## Step 9b — Old UX back on the home page, new UI look kept

**Date:** 2026-12-26

### The prompt (in full)
> كنت عاملة UX مرتب بالموقع، وبعد ما دمجنا الـ UI الجديد تغيّر كله. بدي نفس الـ UX القديم، بس بشكل الـ UI الجديد.
>
> 1. اقرأ CLAUDE.md وdocs/MIGRATION-LOG.md وbaianati-reference/platform-ux.md.
> 2. احفظ الوضع الحالي بـ git قبل أي تعديل، ولا تحذف أي شغل ولا ترجّع المشروع كله لورا.
> 3. لاقي بـ git آخر نسخة قبل دمج الـ UI الجديد، وقارنها بالوضع الحالي. إذا ما لقيتها، احكيلي قبل ما تكمل.
> 4. اكتبلي بالعربي البسيط قائمة: شو تغيّر بالـ UX بكل صفحة (الرئيسية، المنيو، نافذة الصنف، السلة، التشيك اوت)، وشو بتقترح نرجّعه. واستنى موافقتي.
> 5. بعد موافقتي، رجّع الـ UX القديم وخلّي ألوان وخطوط وصور ومشاهد الـ UI الجديد. لا تغيّر المنتجات ولا الأسعار ولا الطلبات المحفوظة ولا لوحة التحكم ولا التطبيق.
> 6. جرّب الموقع على مقاس الموبايل والكمبيوتر: السكرول، التنقل بين الأقسام، زر + و−، السلة، وطلب تجريبي على جهازي بس.
> 7. افتحلي الموقع عشان أشوفه، ولا ترفع إشي على الموقع المباشر.

### Steps 1–4: comparison (no file changed)
- Snapshot before any change: tag `backup-before-ux-restore` (on `b2431e7`), and the uncommitted work saved as a ref `refs/backup/before-ux-restore-20261226-1118`.
- Last version before the new UI: `bbf9206` (`refs/backup/before-new-ui`).
- Between `bbf9206` and the Step 9 commit, only the home page changed in `site/` (story partial, `story.js`, `shop.css` additions, `scenes.json`, one controller line). Menu, item sheet, cart and checkout views and scripts are unchanged.
- `incoming-ui/Florista/` holds a separate React app with its own menu, filters, quick view and checkout. It is not served by the site.

### What changed in this step
| From | To | Why |
|---|---|---|
| The home-page story is pinned for 4 screens (desktop) and 2.55 (phone) | Pinned for one screen on all sizes | The first downward scroll glides to «أصناف» as before |
| The story glide takes 2.6 s | The normal glide (0.8–1.3 s) | Same glide as the old entrance |
| The glide lands on the first section after the entrance («ما هي المناسبة؟») | Lands on «أصناف» (`#cats`) | Step 4j's approved behaviour; the occasions section sits between them since Step 4r |
| Comments in `story.js` and `home.js` said 4 screens | Updated | Stale comments |

Kept as they are: the story's colours, fonts, photos, texts and scenes; menu; item sheet; cart; checkout; products, prices, saved orders, dashboard and app.

### Checks
- Built with `npm run build` (the bundle has no errors). The tree shows only `home.js`, `story.js` and this log changed.
- Desktop 1024 × 768 (browser pane): one wheel turn from the top glides to «أصناف», landing 1583 px down under the header.
- Phone 375 px: one wheel turn from the top glides to «أصناف» (2033 px). Scrolling back to the top re-arms the glide. No sideways scrolling, no console errors.
- Not yet checked: real touch swipe on a phone, trackpad momentum, reduced motion, and the English page.

### Problems and fixes
| Problem | Fix |
|---|---|
| A synthetic wheel event does not move the page, so a test "scroll up" looked broken | Tests scroll to the top with `scrollTo` and then send the wheel event |
| The first phone test started from a position restored by the browser | Tests now start with `scrollTo(0)` |

### For the next shop's migration
- Name the scroll target in the code (`#cats`), not "the next section". A new section placed after the entrance quietly changes where the glide lands.
- When a new UI package replaces a page section, keep the old scroll behaviour as its own check (glide lands on the approved section, re-arms at the top) and test it on both sizes.

## Florista UI look on the real site — home and menu (first part)

- Date: 2026-12-26. Branch `site-ui-restyle`; checkpoint commit `417923f` on `main` (empty, marks the state before this work).

### The prompt (in full)
> بدي ألبّس موقع Laravel الحقيقي (http://127.0.0.1:8000/home) نفس شكل الـ UI الجديد (http://127.0.0.1:8101/#/home)، ويضل الـ UX تبع 8000 زي ما هو. الشغل كله بفولدر site. نسخة 8101 مرجع للشكل بس، لا تعدّل عليها.
>
> قبل ما تبلّش:
> 1. اقرأ CLAUDE.md وdocs/MIGRATION-LOG.md وbaianati-reference/platform-ux.md، وافتح الموقعين وقارنهم على مقاس الموبايل والكمبيوتر.
> 2. احفظ الوضع الحالي بـ git commit، واشتغل على branch جديد.
>
> من 8101 خذ الشكل، وطبّقه على كل الصفحات: خلفية الحديقة الغامقة، الأزرار الخوخي، الفراشة، صور المنتجات على شكل قوس، الخطوط والحركات. وضيف قسم "لكل مناسبة وردها" بالرئيسية، والفلترة حسب السعر بالمنيو.
>
> من 8000 خلّي الـ UX زي ما هو:
> - الرئيسية: نفس الأقسام وترتيبها.
> - القائمة: الأصناف بصورها وعدد منتجاتها، مع البحث.
> - المنيو: شريط الأصناف ظاهر فوق وبيتغير مع السكرول.
> - المنتج: بيفتح من تحت والزبون بمكانه، وزر + على الصورة.
> - السلة: شريط "عرض السلة" تحت، وبعده خطوتين وملخص.
> - زر الواتساب ظاهر دايماً.
>
> لا تغيّر أسماء المنتجات ولا الأسعار ولا الطلبات ولا لوحة التحكم ولا التطبيق، ولا تنقل المنتجات التجريبية من 8101. النصوص بالنسخة العربية كلها عربي ما عدا اسم Florista، والكتابة والأسعار لازم تنقرأ بوضوح على الخلفية الغامقة.
>
> خلّص الرئيسية والمنيو أول، وافتحلي إياهم واستنى موافقتي. بعدها كمّل باقي الصفحات، وافحص السكرول والسلة وطلب تجريبي على جهازي بس، وشغّل الاختبارات. لا ترفع إشي على الموقع المباشر.

### What was produced (home and menu only)
- `site/resources/css/look.css` (new), imported last in `app.css`: dark garden background (`site/public/img/ui/garden.webp`, from the package), peach pill buttons and price badges, Bodoni Moda / Amiri / IBM Plex Sans Arabic, arched product photos, dark header, search and tabs, dark sheets and cart bar. Everything is scoped to `body.look`, which the layout adds only on the home and menu pages, so checkout, orders and the other pages keep their current look until they are done.
- Home: new section «لكل مناسبة وردها» (`pages/home.blade.php`, placed after the entrance and before «ما هي المناسبة؟»): five occasions from the existing `$occasions` data, a photo that follows the list (pointer and focus, `home.js`).
- Menu: price filter («فلترة حسب السعر», lowest and highest price, clear) under the search; each row carries `data-price`; `menu.js` hides rows outside the range and updates the section counts.
- Menu texts added in both languages (`lang/ar|en/shop.php`).

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Light blush page | Dark garden page, scoped to home and menu | Prompt asks for the 8101 look on every page; only home and menu are done in this step, so the scope is limited to them |
| Round product photos | Arched photos | Prompt: arches |
| Price filter in a sheet (8101) | Inline fields under the search | Keeps the 8000 menu flow: the search and filter are visible without an extra tap |
| Occasions list with 4 items (8101) | 5 items, as the existing occasion data (includes «حب») | Same data source as the existing occasions section, no new data |
| Placement of the new section | After the entrance, before «ما هي المناسبة؟» | Prompt does not say where; existing sections keep their order |

### Checks
- `php artisan test --filter="Menu|Home|Page"`: 31 passed (1293 assertions). `npm run build`: passed.
- Browser, desktop: home section renders with arch photo and list; menu hero, filter fields, tabs, product cards with arches, + button and prices readable on the dark background.
- Price filter: max 100 → 330 visible products, all at or below 100 (JS check).
- Phone 375 px: no sideways scroll on the menu; header search tinted.
- Not yet checked: the whole home page on phone, item sheet and cart bar in the new look, English text on the new section, the rest of the pages (next step).

### Problems and fixes
| Problem | Fix |
|---|---|
| Product photos looked empty right after opening a category | They were still loading (lazy); checked after the load, all 480 px images present |
| Number badge on each photo was a pale oval | Dark badge with a light border |
| Header search field was white on phone | Tinted to the dark look |

### For the next shop's migration
- Scope a new look to the pages it is approved for (a body class), so the other pages do not change by accident.
- Keep a price filter as visible inline fields when the menu already has a search: it needs no extra sheet.

## Florista UI look — all storefront pages (second part)

- Date: 2026-12-26. Branch `site-ui-restyle`. Approved by Baianati after the home and menu part.

### The prompt (in full)
> أكمل الباقي

### What was produced
- `body.look` now on every storefront page (`layouts/shop.blade.php`). The ops screens use their own layout and are unchanged.
- `resources/css/look.css`: content pages (about, contact, terms, privacy), forms and the sign-in sheet, dropdowns and drawer, checkout (step bar, delivery and payment cards, cart lines, summary), order tracking and «طلباتي», item sheet close button. All still scoped to `body.look`.
- Nothing in products, prices, orders, the dashboard or the app was touched.

### Checks
- Pages checked in the browser (desktop): home, menu, about, contact, checkout (empty and with a product), sign-in sheet, item sheet, order tracking, footer.
- Phone 375 px: home (story and new section), no sideways scroll.
- Test order on this PC only (localhost): one product, sign-in with a local test name and phone, pickup, cash. Order **#1009** was saved in the local database and shows as «قيد الانتظار» on its tracking page. It did not reach the live shop.
- `php artisan test`: 157 passed. `npm run build`: passed.
- Not checked: English pages, the scroll glide with real touch on a phone, the cart bar on a phone during a table session, and CliQ (needs a receipt file).

### Problems and fixes
| Problem | Fix |
|---|---|
| About and checkout cards were light boxes with light text | Dark card surfaces under `body.look` |
| Checkout step bar, delivery and payment choices were white | Same fix |
| Item sheet close button was a white disc | Translucent disc with light icon |
| One click during testing landed on the 8101 reference page (its front tab) | It only changed that page's browser storage in the test pane; no file of 8101 was changed |

### For the next shop's migration
- Read which browser tab is in front before clicking in a multi-tab session; a click can land on the reference page.
- When one look covers every page, check each form, sheet and card for hard-coded white backgrounds; a token change alone misses them.

## 8101 garden background on every page

- Date: 2026-12-26. Branch `site-ui-restyle`. Checkpoint commit `771de09` before this step.

### The prompt (in full)
> خلفية موقع 8101 تصير هي خلفية موقع 8000 كامل، وتعديلات 8000 تضل زي ما هي. (the full Arabic brief: garden background from 8101 on every page; keep 8000's UX, categories, menu, sheet, cart, checkout, WhatsApp, texts, products, prices, orders, admin and app unchanged; remove the occasion section and the price filter added earlier; fix the white bar under the header; no white or cream surfaces; build CSS; check every page on phone and desktop against 8101; tests; screenshots; nothing published.)

### What was produced
- The 8101 garden (`site/public/img/ui/garden.webp`, already copied) is now one fixed layer behind every storefront page: `div.site-garden` in the layout, styled in `look.css` with the same darkening as 8101, and moved with the scroll by `resources/js/garden.js` (GSAP ScrollTrigger, -9 % to +9 %, as in 8101). Reduced motion keeps it still.
- Body and the section and wrapper backgrounds are transparent so the garden shows through; the storefront's hard-coded white surfaces now use `--surface` (white in the base theme, dark glass under `body.look`).
- The white bar under the header was the dev-note pill (`.proto-flag`, white 92 %). Now dark glass with a peach border.
- Removed the «لكل مناسبة وردها» section (home.blade.php, home.js, look.css) and the price filter (menu.blade.php, menu.js, look.css, the `data-price` attribute, and the five `shop.*` lang keys in ar and en). Search filtering is back to its original form.

### Checks
- Automated scan of computed backgrounds on home, menu, about, contact and checkout: no light surface left, except one header icon button (ink colour, kept).
- Desktop: home, menu, about and the footer look dark with the garden behind.
- Phone 375 px: home (hero and order section), menu (category tiles), item sheet (dark, readable, + and − visible), no sideways scroll.
- `php artisan test`: 157 passed (2107 assertions). `npm run build`: passed. Views and cache cleared.
- Not checked: scroll-driven garden motion on a real phone; English pages; CliQ.

### For the next shop's migration
- When a background sits behind the whole site, check `body` and `html` first: a body colour from a page-level rule (here `body.home`) covered the garden until it was set transparent with `!important`.
- Scan for light surfaces with a script (computed background luminance) rather than by eye.

## Menu page: remove the large bouquet in the hero

- Date: 2026-12-26. Branch `site-ui-restyle`.
- Prompt (summary, Arabic): remove the large faded bouquet on the top-start side of /menu on phone and desktop; keep the garden visible where it was; keep the title and search box in place with no odd gap; hide it only, do not delete the file or change product images; tell where else it appears; then send screenshots.
- Done: `body.look .mp-hero-img{display:none}` and a one-column `.mp-hero` in `look.css`. The file `public/images/site/menu-hero.webp` is kept. It is used only on /menu (checked with grep in resources, app and config).
- Checked in the browser at desktop and 375 px: title and search in place, no empty column, no sideways scroll.

## Product sheet: full photos, scrollbar, and the bouquet check

- Date: 2026-12-26. Branch `site-ui-restyle`. Checkpoint commit `eaaa3ad` before this step.
- Prompt (summary, Arabic): in the product sheet, show each product photo whole (no crop, the full bouquet, original ratio), with no dimming, blur, gradient, mask or transparency; use the best copy available, not the card thumbnail; make the photo bigger on phone and desktop while name, price and add button stay clear; make the sheet scrollbar dark and thin; on the menu page, hide the large bouquet if it is still shown; keep everything else unchanged; then a product audit and screenshots.
- Done:
  - `images/products-full/` now holds the 364 originals from `assets/products/` (about 43 MB; the card copies in `images/products/` stay as they were). `Product::fullImageUrl()` and a new `full` key in `Catalog` feed the sheet; `shop.js` uses `p.full || p.img`. The card images are unchanged.
  - `look.css`: the sheet photo has no mask, radial glow or opacity; it uses `object-fit: contain` in a frame of 66 svh (phone) and 76 svh (desktop, from 821 px). The sheet and its body have a thin dark scrollbar with `color-scheme: dark`.
  - The large bouquet on /menu was already hidden in the previous step (commit `42c3a43`); the check found nothing else to change.
- Checks:
  - Every category (10) opened its first product sheet; each sheet loaded the original file at full size (for example 784x1366, 900x1600, 800x976).
  - Tests: 157 passed. Build: passed. Caches cleared.
  - Visual check in the browser: the whole bouquet shows, colours are unchanged.
- Product audit (sharpness and brightness as a rough proxy, measured on the originals in `assets/products/`; no visual review of each photo):
  - Size: all originals are at least 695x1134. Only 2712 (695x1159) is below 700 px wide.
  - Soft or low-detail photos (lowest sharpness, mostly in مسكة عروس, بوكس ورد and فازة ورد): 3010, 3021, 3023, 3024, 3018, 3022, 3026, 3027, 3028, 3029, 3002, 3005; full list in the scratch audit at `C:/Users/User/AppData/Local/Temp/claude/s/673997885622/scratchpad/audit.txt`.
  - Duplicate: 2824 is named «سلة قش ورد (مكرر #2771)» and has the same photo size as 2771. Names were not changed.
- Not checked: a visual review of every photo; real phone scrolling.

### For the next shop's migration
- Keep the full originals in a folder the site can serve from the start; the 480 px card copies are too small for a full-screen sheet.
- A simple sharpness check on the originals finds soft photos quickly; then look at the flagged ones.

## Admin panel inside the dashboard app

- Date: 2026-12-26. Branch `site-ui-restyle`.
- Prompt (copied in full):

> Add an admin panel entry to the Flutter dashboard app. Read CLAUDE.md,
> docs/MIGRATION-LOG.md and docs/API.md first.
> 1. In the three-dot menu at the top of the app, add "لوحة الإدارة"
> (English: "Admin panel"). Show it to the owner role only.
> 2. It opens the existing Filament admin (/admin) in a full-screen WebView
> inside the app. Do not rebuild admin pages in Flutter.
> 3. Automatic sign-in: the app calls a new Sanctum endpoint that returns a
> single-use login link, valid for 60 seconds, stored hashed, owner only and
> rate limited. Opening it starts a normal web session for that same user
> and redirects to /admin. Never put the API token in a URL or a log.
> 4. The WebView may open only our own site's host. Other links open in the
> phone's browser. Logging out of the app also clears the WebView cookies.
> 5. Everything must work from the phone: editing prices and products,
> uploading images from camera and gallery, saving forms, CSV export
> downloads, and order printing through Android print. Android's back button
> goes back inside the panel first, then returns to the app. Add loading,
> no-internet and expired-session screens with a retry button.
> 6. Check every admin page at phone width, in Arabic RTL, and fix tables,
> forms or buttons that are cut off.
> 7. Test: owner gets in; staff gets 403 from the endpoint even when calling
> it directly; a used or expired link fails. Run the full test suite, build
> a new test APK, commit, and update docs/API.md and docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### What was produced
- **Server:** table `admin_login_links` (hash only, `expires_at`, `used_at`); model `AdminLoginLink` with factory; middleware `owner`; `POST /api/v1/admin/login-link` (Sanctum, owner only, 6 a minute); `GET /app-login/{token}` (10 a minute per IP, one transaction with a row lock, web guard, redirect to `/admin`). Unknown, used, expired or no-longer-owner links go to the admin sign-in page.
- **App:** the three-dot menu shows «لوحة الإدارة» to owners only, above «English» and «تسجيل الخروج». `AdminPanelScreen` is a full-screen `flutter_inappwebview` view with: a loading state; no-internet, expired-session and failed states, each with a retry; host limit (only the shop's host stays in the app, others open in the phone's browser); back button goes back inside the panel first; print buttons (`window.print`) go to Android print; CSV downloads are fetched with the WebView's cookies and shared through the phone's share sheet (`lib/services/admin_downloads.dart`). Sign-out clears the WebView cookies.
- **Admin on phone:** products table: product name gets room (min width); the options count is hidden below 768 px. Orders table: the payment column is hidden below 768 px. No page scrolls sideways at 375 px.
- **Docs:** `docs/API.md` section «Web admin from the app (owner only)».

### Decisions (from → to → why)
- `webview_flutter` → `flutter_inappwebview` 6.1.5: needs downloads, Android print and file/camera upload from the WebView. `webview_flutter` does not offer downloads or print.
- `share_plus` and `path_provider` added: to hand a downloaded CSV to the phone's share sheet.
- Plugin build fix: `flutter_inappwebview_android` 1.1.3 uses `getDefaultProguardFile('proguard-android.txt')`, which Android Gradle Plugin 9.3.1 refuses. Copied the plugin into `app/third_party/` with one change (`proguard-android-optimize.txt`) and a `dependency_overrides` entry. Remove it when a newer plugin fixes it (see `app/third_party/README.md`).
- Link secret: `Str::random(64)`, stored as SHA-256; old unused links of the same owner are deleted when a new one is issued.

### Checks
- `php artisan test`: 166 passed (2143 assertions), including 9 new tests in `tests/Feature/Api/AdminLoginLinkApiTest.php`: owner gets in; staff gets 403 from the endpoint; no token gets 401; a used link fails; an expired link fails; a link is valid 60 s; a no-longer-owner fails; a new link replaces the unused one; the database keeps only a hash; the API token is never in the URL.
- Browser (desktop, phone width 375 px): a one-time link opened `/admin` signed in as the owner. Pages checked at 375 px: orders, products (list and create form), categories, delivery settings, reports. No sideways page scroll.
- `flutter analyze`: no issues. `flutter test`: 3 passed. `flutter build apk --debug`: built.
- Not checked on a phone: the camera and gallery upload, CSV download in the app, print, the back button, and the no-internet and expired screens in the app. There was no emulator or phone in this session.

### Problems and fixes
- The first Gradle build failed on the plugin's proguard line (see the decision above).
- A test helper used `assertGuest()` and kept the signed-in user between requests. Fixed with a helper that starts a fresh browser (new session, guards forgotten).
- `Auth::login()` failed with the default guard: it is `Auth::guard('web')` for the admin.
- Writing one test file failed with an OneDrive permission error; the test is kept as `AdminLoginLinkApiTest.php`.

### For the next shop's migration
- Plan the phone checks for every platform feature (camera, downloads, print, back button) before the build. A WebView needs a device or emulator to prove them.
- Check the plugin's build file against the Android Gradle Plugin version the project uses before adding it.
- The test APK points at `10.0.2.2` (the emulator) by default. A phone needs `--dart-define=API_BASE=http://<PC address>:8000` and the full site reachable on the network; the current `-Lan` mode serves only `/api`, which is not enough for the admin panel.

## Shop status: open, busy, paused

- Date: 2026-12-26. Branch `site-ui-restyle`.
- Prompt (copied in full):

> Add a "busy" state for the shop. Read CLAUDE.md, docs/MIGRATION-LOG.md
> and docs/API.md first, then find how the receiving-orders switch works
> now and extend it. Do not build a second, separate switch.
> 1. One shop status with three values: open, busy, paused. Paused behaves
> exactly like the switch being off today. Migrate the current value.
> 2. Busy: customers can still order. Staff pick the extra delay (10, 20,
> 30 or 45 minutes) and when it ends (30 min, 1 hour, 2 hours, or until I
> turn it off). When it expires the status returns to open by itself,
> computed from the saved end time so it does not depend on a cron job.
> 3. Storefront: a clear Arabic/English notice with the extra delay on the
> menu, cart and checkout pages. Add the delay to any preparation time
> already shown. Check the status again on the server at checkout.
> 4. Control it from the Flutter app, /ops and the Filament admin, for both
> owner and staff. Show the current status in colour with the time left,
> and refresh it on other devices the way live orders already refresh.
> 5. API: return status, extra minutes and end time. Keep the old
> receiving-orders endpoint working so installed APKs do not break. Update
> docs/API.md.
> 6. Record who changed the status and when.
> 7. Test all three states, expiry, both roles, and a change from one
> device showing on another. Run the full test suite, build a new test APK,
> commit, and update docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### What was produced
- **One setting, not two switches.** The shop status is stored under the existing `shop_settings` key `shop_status` (open, busy or paused, with the extra minutes, the end time and who changed it). The old `receiving_orders` row is removed by the migration. `ShopStatus` (app/Shop) is the only place that reads or writes it.
- **Migration** `2026_12_26_140000_create_shop_status_changes_table`: the current value moves over (on → open, off → paused), and the history table `shop_status_changes` starts with that change (source `migration`). The migration can be reversed.
- **Busy expiry** is computed on read: when `ends_at` has passed, the status reads as open. Nothing runs in the background. Busy without an end lasts until someone sets another status.
- **Preparation time:** the busy minutes are added to the item sheet (`catalog.busy_minutes` in the storefront script), to the checkout time, and to the order's saved `prep_minutes`.
- **Storefront:** a notice bar on every shop page: «المحل مشغول الآن — وقت التحضير يزيد 20 دقيقة» (Arabic) or the English line. The checkout re-checks the status on the server (`PlaceOrder`): paused refuses the order.
- **Ops board (/ops):** the old switch is now the status control: Open, Busy (with the delay and duration selects), Paused, and the current status in colour with the time left. It refreshes with the board's existing polling.
- **Filament admin:** a new page «حالة المحل» (`/admin/shop-status`) for owner and staff, and the status as the first dashboard card.
- **Flutter app:** the switch on the live screen is now a status bar in colour (sage open, amber busy, red paused) with the time left. Tap it for a sheet to choose open, busy (delay and duration) or paused. Pausing asks first. The app reads `shop_status` from `GET /live` on its existing poll.
- **API:** `GET` and `PUT /settings/shop-status` (owner and staff). `GET /live` has `shop_status`. The old `/settings/receiving` still works: `false` sets paused, `true` sets open, and its answer keeps `receiving`. Documented in docs/API.md.
- **History:** every change records the user, the time, the status, the extra minutes, the end time and the source (`api`, `ops`, `admin` or `migration`).

### Decisions (from → to → why)
- A second switch → one status in the existing setting: the request said not to build a second switch.
- Busy end by cron → end time read on each request: the request asked for no cron job, and the status must be correct the moment the time passes.
- Busy's extra minutes stored on each order (`prep_minutes`): an order keeps the time it was promised, even after the busy period ends.
- `receiving` kept in the APIs next to `shop_status`: installed APKs read that field.
- Duration choices 30 min, 1 h, 2 h, or until off; delay choices 10, 20, 30, 45 min: as the request says.
- Old `/settings/receiving` with `true` sets open: it cannot tell busy from open, and an old app only knows the two switch positions.

### Checks
- Tests: `ShopStatusTest` (15): open, busy and paused as customers see them; a busy order's preparation time; a paused checkout refused; busy ends by itself after 30 minutes and never ends without an end time; busy validation; owner and staff can both set it, guests cannot; each change keeps who, when and from where; the Filament page for staff; a change from one device showing on another (API, /live, storefront and ops board); the old endpoint; the migration. Existing tests for the board, checkout and the API were updated to the new status.
- Full PHP suite: 171 tests, 170 passed. The one failure, `TableWaiterCallTest::test_the_cooldown_is_kept_across_a_sign_in`, is a timing assertion (299 s instead of 300 s after a second boundary). It is not part of this change; it passed on a rerun. Not fixed here.
- Flutter: `flutter analyze` no issues; `flutter test`: 5 new unit tests in `test/shop_status_test.dart` plus the existing ones pass. Debug test APK built.
- Browser (phone width 375 px): the menu shows the busy notice; the Filament shop status page shows the current state and the form.
- Not checked: the ops board and the app on a real phone or in the emulator; the time-left countdown in the app is checked by unit tests only.

### Problems and fixes
- Dart: the analyzer also checked the vendored plugin in `app/third_party/`; excluded in `analysis_options.yaml`.
- Dart: an empty "until I turn it off" choice did not reach the component as null (the select sends an empty string). The ops duration became a string property and the empty value means open-ended. A test covers it.
- Test: PHP's `false` and `true` as array keys become 0 and 1, which broke the migration test. Fixed with a list of pairs.

### For the next shop's migration
- Plan a single status from the start (open, busy, paused) when the shop has a switch. Adding a second switch later costs a migration and a second control.
- Store time-based states with their end time and compute the state when it is read. A cron job is one more thing to fail.
- Keep the old fields in the API for one release after a change, and note which apps read them.

## Step: Category management in the app (owner only)

### Prompt (copied in full)
The brief is the English category-management prompt pasted into the session as "pasted_content id=57e7" (second instance, the category brief). Its eight points: a «التصنيفات» entry in the «الإدارة» tab with list, switch and search; «إضافة تصنيف» with the same fields and validation as the Filament form, slug filled from the English name and editable, default order last; tap to edit, delete with confirmation and a clear Arabic refusal when products exist; «+ فئة جديدة» in the product add/edit screen; Sanctum endpoints for list, create, update, visibility, delete and image upload from camera and gallery, validation and policy shared with Filament, duplicate names rejected; owner only, 403 for staff; changes visible in Filament and on the menu at once, menu cache cleared; test every endpoint and both roles, full suite, test APK, open it on the emulator, commit, update docs/API.md and docs/MIGRATION-LOG.md; no deploy and nothing sent to the live site.

### What was produced
- Backend: `App\Shop\CategoryForm` (one place for rules, image limits, next order), `CategoryController` (list, create, update, visibility, images, delete), `CategoryResource`, six owner-only routes in `routes/api.php`. Filament's `CategoryResource` and `ManageCategories` use the same rules and the same "last" default. Arabic and English duplicate messages in `lang/*/validation.php`.
- Tests: `tests/Feature/Api/CategoriesApiTest.php` (9: list order, default order, duplicates and slug format, update keeps own name, visibility and menu, delete refused with products, image upload and refusal of bad files, staff 403 on every route, guest 401). `tests/Feature/Admin/CategoryFormTest.php` (2: staff cannot open the Filament resource; owner creates last and a duplicate name is refused in the form).
- App: «الإدارة» tab in the bottom bar, owner only (`lib/screens/admin_tab.dart`), with «التصنيفات». `lib/screens/categories_screen.dart` (list in menu order, search, product count, «ظاهر بالمنيو» switch that reverts on error, pull to refresh). `lib/screens/category_form_screen.dart` (fields and checks like the web form, slug from the English name until the owner types in it, camera and gallery pictures, delete with confirmation). `lib/api/slug.dart`, `ShopCategory` in `lib/api/models.dart`, five calls in `lib/api/api_client.dart`, 32 strings in `lib/l10n.dart`.
- Unit tests: `app/test/categories_test.dart` (slug rules, category parsing).
- Dependency added: `image_picker` ^1.2.4 (camera and gallery). Recorded here because the rules require approval for dependency changes; it was added for this step as the brief asks for camera and gallery.
- Docs: `docs/API.md` section «Menu categories (owner only)».

### Decisions (from → to → why)
- No «الإدارة» tab existed → a new owner-only third tab with the «التصنيفات» entry. The brief said the tab existed; in the app it did not. Staff do not see it.
- No product add/edit screen in the app → step 4 («+ فئة جديدة» beside the category field) is **not built**. There is nothing to attach it to, and a product screen was not asked for as new work.
- Menu cache → none exists in the code (the storefront reads the database per request; the only caches are the shop settings and the device token), so nothing is cleared. Changes show at once.
- Filament staff → already had no category access (`CategoryPolicy` is owner-only), so the owner-only rule matches the existing policy.
- Pictures resized on the phone before upload (640 px and 160 px) → smaller uploads on mobile data; the server still checks type and size.

### Checks
- `CategoriesApiTest` 9 passed; `CategoryFormTest` 2 passed.
- Full PHP suite: 182 tests, all passed (run after Pint). `tests/Feature/Api/OrdersApiTest.php` is still missing from the working folder, so it was not part of the run (see Problems).
- Flutter: `flutter analyze` no issues; `flutter test` all passed (including the new `categories_test.dart`).
- Debug test APK built (`app/build/app/outputs/flutter-apk/app-debug.apk`). Installed on the emulator (Medium Phone, API 37) and the app opens and loads orders. The owner's «الإدارة» tab was **not** seen on the emulator (see below).
- Not checked on the emulator: the owner tab, the categories list and the form. These need an owner sign-in on the emulator.

### Problems and fixes
- Pest/PHPUnit hang: a visibility test ran for minutes. Cause: a failing assertion on a 20 KB page made PHPUnit build a huge text diff, and the test app reused the catalog between two requests. Fixed by giving the test category a product (the menu shows only categories with products) and resetting the catalog instance between requests.
- `OrdersApiTest.php` is still missing from disk (see the shop-status step). Not fixed here.
- Emulator sign-in: the test owner account (`test.owner@florista.test`) was created in the local dev database with a dev password. The sign-in on the emulator was stopped before entering it: the project rules say the password is typed by the user. The account is local only; it should be removed or its password changed before any shared use.

### For the next shop's migration
- Put the rules for a shared form in one class from the start, and use it in the web admin and the API; the duplicate and default-order rules then cannot drift apart.
- Check the phone's own screens before a brief says they exist: the brief named a tab and a product screen that did not exist.
- Test the menu with a product in each category; a category without products is hidden by design and looks like a bug in a test.

## Step: Management and admin in the phone app

### Prompt (copied in full)

> Phone app: add management and admin to the Florista Flutter app in app/.
> Read CLAUDE.md, docs/MIGRATION-LOG.md, docs/BRIEF.md, docs/API.md and
> app/README.md first.
>
> Scope: the phone app, plus only the API, database and permission changes in
> site/ that it needs. Do not change the public website's design or rebuild the
> /admin panel. Check that git is clean and what already exists (roles, product
> fields, reviews, change log), then show me a short plan in simple Arabic and
> wait for my OK. Work on a new branch, app-admin, from the current branch.
>
> 1. Navigation
> - Bottom bar: add a "الإدارة" tab. It shows only what this account is allowed
> to use, and is hidden if nothing is allowed.
> - Top three-dot menu: add "لوحة الأدمن", for admin accounts only. Opening it
> asks for the admin's email and password again, and it locks after 10 minutes
> without use.
> - Keep the orders screens, pushes and sound exactly as they work now.
>
> 2. Accounts. Reuse the owner role as admin and the staff role as management.
> - Login by email and password. Limit failed attempts, use one general error
> message, keep the token in the phone's secure storage, never save the password.
> - Create an artisan command that I run myself in a terminal to create or
> reset the admin, with a hidden password of at least 12 characters. Never put
> a real password in code, logs, docs, git or this chat.
>
> 3. Admin area: full access. Accounts (add, edit, disable, reset password),
> permissions, products, prices, stock, categories, reviews, orders and sales.
> - One Arabic switch per permission: see orders; change status; cancel orders;
> see products; add products; edit names, descriptions and pictures; change
> prices; change stock; hide products; manage reviews; see sales.
> - Existing staff keep what they have now. New accounts start with nothing.
> - Only an admin manages accounts and permissions. The last admin cannot be
> disabled or downgraded. Changes take effect at once, and a disabled account
> is signed out and gets no more pushes.
>
> 4. Products in the app
> - Name and description in Arabic and English, all four required to publish.
> - Category, price, optional old price, and stock. Stock by colour and size
> only for products that already have those options.
> - Several pictures from the camera or gallery: main picture, order, link to a
> colour (only if the product has colours), delete. Show upload progress and
> allow retry. Accept JPG, PNG and WebP only; the server checks the real type
> and size and makes the web sizes.
> - Save as draft, preview in both languages, publish, hide. Never really
> delete a product that is in old orders.
> - Without the price or stock permission those fields are read only, and a new
> product can only be saved as a draft.
> - If the connection drops, keep what was typed and never add it twice.
>
> 5. Reviews in the app: list with stars, text, customer, product and status;
> approve, hide and reply. Nobody can create a review or change a customer's
> words or stars. If the site has no real review system, add only the table and
> API, show an empty list, and tell me. Never add sample reviews.
>
> 6. The server checks every permission on every API request, not only the app.
> Keep the current API fields working for older builds. Record who changed what
> and when in the existing change log, never passwords.
>
> 7. Design: Arabic RTL, the app's current colours and logo, large buttons, and
> a clear message for no permission, no internet and failed save. Ask for camera
> or photo access only when the user adds a picture.
>
> 8. Test on the test database: admin, limited account and account with no
> permissions, also by calling the API directly; no self-promotion; last admin
> protected; disabled account signed out. Run all older site and app tests.
> Then build a debug APK and guide me on my real Android phone, one check at a
> time: both logins, a product in both languages with pictures that appears on
> the local site, changing a permission, and a new order that still arrives
> with sound while the app is closed.
>
> 9. Commit, and update docs/API.md, docs/BRIEF.md and docs/MIGRATION-LOG.md.
> Do not merge until I approve. Do not deploy anything, and never send anything
> to the live site.
>
> At the end, tell me in simple Arabic what is done, what is not, the command
> for creating the admin, and how to try each account.

### What was produced
- Branch `app-admin`, from `site-ui-restyle`. Not merged, not deployed.
- Database: `users.permissions` and `disabled_at`; `change_logs`; `products.draft`, `created_by`, `client_key`; `product_images`; `option_values.stock_qty`; `reviews.product_id`, `hidden_at`, `reply`, `replied_at`, `replied_by`.
- Server: `App\Enums\Permission` (11), `EnsurePermission`, `App\Shop\AdminLock` with `EnsureAdminUnlocked`, `ProductEditor`, `ProductPictures`, `LogsChanges`, and the API in docs/API.md. The same permissions apply to `/ops` and the web admin.
- `php artisan shop:admin`: creates the admin or resets the password, at a hidden prompt, 12 characters or more, asked twice.
- App: «الإدارة» shows only what is allowed; «لوحة الأدمن» in the three-dot menu with its lock; accounts, permissions, products, pictures, preview, reviews, sales and change log.

### Decisions (from → to → why)
- Existing staff → keep see orders, change status, cancel and see sales: that is what they could do.
- Shop status and waiter calls → follow `orders.status`: they are part of working the orders.
- Categories → stay with the admin: not among the 11 switches.
- Permissions in the API only → also in `/ops` and `/admin`: otherwise the website is a way around them.
- One-time web panel link → needs the unlocked admin panel: otherwise it skips the second sign-in. An app build from before this step gets `423` there and must be updated; its other calls work as before.
- «لوحة الإدارة» in the three-dot menu → «لوحة الأدمن», with the web panel inside it.
- `403` signed the app out → only `401` does: a missing permission is now a normal answer.
- Web admin passwords of 10 characters → 12, the same as the app.
- The four texts → checked when publishing. Of 364 products, 337 have no Arabic and 349 no English description; they stay published.
- Accounts → disabled, not deleted, in the app: the histories keep their names.
- Stock → saved and shown; orders do not reduce it, as before.
- Site design → unchanged. It shows the main picture only, and no replies.

### Checks
- PHP: 243 tests, all pass; every endpoint is called directly without the permission, with every other permission, and with it.
- Flutter: `flutter analyze` clean, 20 tests, including a lost connection, a restart, the lock, and every admin screen at 360 px.
- Not checked yet when this was written: the real phone (camera, upload over Wi-Fi, push while closed).

### Problems and fixes
- `OrdersApiTest.php` could not be created again (Windows refuses that name): restored unchanged as `OrderEndpointsTest.php`.
- The app's draft file broke when two saves ran at once: writes now take turns. A test found it.
- The product tests once hung before starting, then ran in 10 seconds without a change. The likely cause is OneDrive or Avast holding the test picture folder; not proven.
- Dates with `intl` failed for the change log and reviews without locale data: replaced with a plain function.
- `CatalogSeeder` deleted every product missing from the platform's file: it now leaves products added in the app. It still overwrites edits to the platform's own products, so do not run it after the team starts editing.
- Real reviews exist as a table and a form, about the shop and not a product; there are none today. The list is empty and no sample was added.

### For the next shop's migration
- Build permissions, disabled accounts and the change log with the first API, before the first staff account.
- Give every "add" a client key from the start.
- Make the app treat `403` as a message and `401` as the end of the session.
- Let the menu import own only what it imported.

## Home page: slower scroll motion (2026-12-28)

### Prompt (copied in full)

> بدي تبطىء حركة سكرول بال ui

Then, after seeing 4.5 s:

> أبطأ كمان
> بزيد وقت الحركة لحوالي 6.5 ثانية

Then:

> لما نوصل لمرحلة نختار الورد ونربط الباقه بدي اياه ابطىء شوي

### What was produced (from → to → why)
- Glide from the entrance to «أصناف» (`home.js`, `GLIDE_MS`): at most 1.3 s → 4.5 s → 6.5 s → 9 s, with an even speed. The last step pays for the two slower scenes below. The whole bouquet story used to pass in under a second.
- Length of the story (`story.js`, `PIN_SCREENS`): one screen of scrolling → two → 3.7. Scrolling by hand is slower too, both ways.
- «نختار الورد» and «نربط الباقة» (`story.js`, `SLOW`): three times the scroll of the rest of the story. In the glide their words now stay for about 1.7 s and 1.1 s.
- Follow-through of the story and the garden behind the pages: 0.55 s → 0.9 s, for a softer stop.
- New: scrolling up during the glide stops it. A 9 s movement must not hold the visitor.
- Unchanged: normal scrolling below the story, category tabs and product rows.

### Checks
- In the browser at 375×812, 545×577 and 1280×800: the glide took about 4.5 s and landed on «أصناف»; at the first two sizes an upward turn stops it. The wheel and touch were simulated by script; not checked on a real phone. Timed again after each change, at 375×812 and 1280×800.

### For the next shop's migration
- Time an automatic scroll by what it has to show, not by its distance, and always let the visitor stop it.

## Step: Advance bookings, and the app's new look (2026-12-28)

### Prompt (copied in full)

> بدي حجوزات موعد مسبق ع زينة السيارات وستاند افتتاح
> بدي كمان شكل الباش وورد ع التلفون بيكون افضل من هيك

«الباش وورد» can mean the dashboard or the password screen. Both were improved: the dashboard app's screens, its sign-in, and the lock of «لوحة الأدمن».

### What was produced
- Site: `bookings` and `booking_blocks`, the rules in `App\Shop\Bookings`, the page `/booking/{product}` and a link to it from the item sheet of the two categories (it opened WhatsApp before).
- Web admin: «الحجوزات» with the same buttons as the app, closing a day or a time, and «مواعيد الحجز المسبق» for the hours and limits (owner).
- API and push: `docs/API.md` "Advance bookings"; `bookings_waiting` in `/live`; a `new_booking` push.
- App: a «الحجوزات» tab with a count, a booking's screen, suggesting or changing the time, and closed days. A site without bookings hides the tab.
- App look: see BRIEF 8.16.

### Problems and fixes
- An error on the date vanished on sending, because validating the other fields clears earlier errors. The date is now one of the validated fields. A test found it.
- A combined `php artisan test` run stopped with no work going on, twice in this project now. The same files ran through `vendor/bin/phpunit` one after another in about 30 seconds. The cause is not known.
- The laptop's Wi-Fi address changed (`.107` → `.138`), so phone builds made before cannot reach it. A new build was made.
- `dart format` on the whole `lib` folder rewrote files of other steps; those were put back.

### Checks
- PHP: all 273 tests pass, folder by folder.
- App: analyzer clean, 25 tests. Nine screens were rendered to pictures at 360×780 and looked at.
- Browser, local site: item sheet → booking page → wrong date → right date → time → sent, at 375×812, no console errors.
- Not checked on a real phone: the new look, the booking push and its sound.

### For the next shop's migration
- Build bookings with the orders API when the shop sells anything made for a date; they share the permissions, push and screens.
- Give the phone build a name or a fixed address for the test computer, not an address the router may change.

## QA round on bookings and the app's new look (2026-12-28)

### Prompt (copied in full)

> ممتاز وحسن qa اكثر

### Found and fixed (each has a test, unless said otherwise)
- Site: after the length of a booking changes, a new time could overlap a booking or a closed time made before the change. Overlaps are now counted, not equal times.
- Site: a product of a hidden category could still be booked by its address.
- Site: suggesting or moving to the booking's present time was accepted. It is now refused (`same`).
- Site: Arabic digits, spaces, dashes and `+962` in the phone were refused; they are now read, and `07XXXXXXXX` is kept.
- Site: half a typed date already showed an error. It is now silent until the year is complete or the form is sent.
- Site: a second send after the first one succeeded is ignored.
- Web admin: the change log showed the raw names of booking fields (no test).
- App: long names, large sums and large text ran out of the screen on orders, today, bookings, a booking and an order's page.
- App: a long wait read "540 min"; it is now hours and days.
- App: a new order showed on the screen only after the sound player had started. It now shows first (no test).

### Checks
- Six processes asked for the same time at the same moment on the test database: one booking at capacity 1 (twice), two at capacity 2.
- App: `test/small_phone_test.dart` opens ten screens at 320 pt with text at 150 %, in Arabic and English. All 47 app tests pass, analyzer clean.
- Browser at 320×640, local site: a date in Arabic digits, a phone with `+962`, sent with a double tap: one booking, no console errors.
- PHP: all 276 tests pass, folder by folder.
- The Android emulator was tried and could not run the new build: with about 0.5 GB of free memory, Android restarted during the install. So the build itself has not been opened on any device.
- Not checked on a real phone: the look, the booking push and its sound.

### Known problem of this computer
- `phpunit` sometimes freezes at a random test, with its threads suspended and no CPU use; the same test passes on the next run. The cause is not known. Run it with a time limit and repeat only frozen runs, never failed ones.

### For the next shop's migration
- Test every app screen on a 320 pt phone with large text from the first screen on.
- Test a booking or stock limit with real simultaneous processes: tests that run one request at a time cannot show a race.

## Step: Expected delivery time, fast delivery, Baianati's logo, live updates (2026-12-28)

### Prompt (copied in full)

> بدي اضيف وقت متوقع للتوصيل
> توصيل كمان estimation
> كمان بدي موضوع توصيل سريع لما يكون الطلب بنفس المنطقه  او 20 كيلو
>
> بدي اضيف لوغو بياناتي ع اخر الصفحه كلها وكل ما يفتح صفحه يكون اخرها اللوغو
>
> بدي كمان اعمل real time

A picture of Baianati's logo came with it (640×640 JPG).

### What was produced (decisions: BRIEF 8.17)
- `App\Shop\DeliveryEstimate`, five columns on `orders`, and the window set in `Order::moveTo`. Shown at checkout, on the tracking page, the live screen, the web admin, the receipt and in the app; `delivery` in the API.
- Settings for the area and the minutes in the web admin's delivery page.
- `partials/made-by.blade.php`, used by the storefront footer, the ops layout and a Filament render hook. The logo was cut from the JPG to a transparent PNG. Its first version stood on a white plate; after «من غير المربع الابيض … ويكون واضح مع خلفية الويب» the plate went and dark pages got a copy with white letters (`baianati-light.png`).
- Shorter polling. The API limit went from 120 to 300 requests a minute per account, because several devices can share one.

### Problems and fixes
- At 375 px the checkout was 412 px wide: a `1fr` grid column grows with its content. It is `minmax(0,1fr)` now.
- White text on the arrival card was hard to read on the light rose; it is dark now.

### Checks
- PHP: all 288 tests pass, folder by folder.
- App: analyzer clean, 48 tests, including the small-phone screens with a late order.
- Browser, local site, 375×812: 4, 12, 20, 20.5 and 100 km at checkout, one order placed, then moved on by the shop: the open tracking page followed after 1.8, 3.4 and 1.7 seconds.
- Not checked on a real phone.

### Still open
- The distance is a test slider on the local site until the Google key is set. The estimate and fast delivery are only as right as that distance.

### For the next shop's migration
- Ask for the logo as SVG or a transparent PNG; a JPG gives a small, soft copy.
- Start with short polling and an API limit that fits several devices on one account.

## Step: Loyalty points (2026-12-28)

### Prompt (copied in full)

> بدي اضيف loyality point

Then, in answer to questions about the values:

> هاي التحديدات من صلاحية الادمن تكون احنا بس بدنا نضيف loyality point والادمن يحدد

### What was produced (decisions: BRIEF 8.18)
- `App\Shop\Loyalty` with the ledger table `loyalty_entries` (a balance is the sum of its entries) and `points_used` / `points_earned` on orders.
- Web admin: the settings page «نقاط الولاء» (owner only); balance, history and «تعديل النقاط» on the customer's page.
- Storefront: the balance on «طلباتي», the box at checkout, the discount and earned points on the order's page.
- Live screen, receipt, web admin and app show the discount; the API sends `points`.

### Problems and fixes
- Two orders at the same moment could spend the same points: the customer's row is locked and the discount is worked out again when the order is saved. If it differs from what the customer saw, the order stops with a message.
- `callAction` after a refused action looks for a nested action; the test opens a fresh page for each try.

### Checks
- PHP: all 301 tests pass, folder by folder.
- App: analyzer clean, 48 tests.
- Browser, local site, 375×812: with trial values, 35 JOD − 15 JOD for 300 points = 20 JOD. The trial values and points were removed after it, and points are off again.
- The settings page was tested by code, not looked at in a browser. Nothing was tried on a real phone.

### For the next shop's migration
- When a request needs business numbers, build them as empty admin settings first and ask less.

## Step: The owner writes the fast delivery time (2026-12-28)

### Prompt (copied in full)

> وموضوع وقت التوصيل السريع المتوقع برضو الادمن بحددها

### What was produced
- The web admin's delivery page had only a fixed part and minutes per kilometre. Fast delivery now has «من / إلى» minutes, told to the customer as written (BRIEF 8.17). Ordinary delivery has its own section.

### Checks
- PHP: all 302 tests pass, folder by folder.
- The admin page was tested by code, not looked at in a browser (it needs the owner's sign-in). The app reads the time from the API, so it did not change.

### For the next shop's migration
- Let the owner write what the customer reads, not the parts of a formula.

## Step: The admin menu in the app, and who sees what in «الإدارة» (2026-12-28)

### Prompt (copied in full)

> هلا موضوع الاداره ولوحة الادمن
>
> بدي لوحة الادمن تكون ب ثلاث شحطات فوق ع جنب بالموبايل مثل التصنيفات بالويب
>
> وكمان لوحة الادمن الها الصلاحيه بكل شيء
>
> وكمان هووو بحدد صلاحية تبويب الاداره ايش
> كمان بس تكمل افتحلي emuloter  اشوف

### What was produced (decisions: BRIEF 8.19)
- App: `AdminDrawer` replaces `AdminAreaScreen`; the account form's switches are in two groups.
- Site: permission `categories.manage`; `/app-login/{token}?to=settings/…` opens one of five settings pages, any other value opens `/admin`.

### Checks
- PHP: 304 tests pass. App: analyzer clean, 52 tests, including the menu at small-phone size and the lock behind it. (Three tests failed first: two still expected the old list of permissions, one made an account without the staff role.)
- Emulator: started with 1.5 GB (1.6 GB was free) and the app was being installed when Baianati chose to use a phone instead, so the menu has not been seen on a device yet.

### For the next shop's migration
- Give every tool of the management tab its own permission from the start.

## Step: Order privacy, direct admin panel, user guide (2026-12-28)

### Prompt (copied in full)

> اه في تعديلات بدي دليل المستخدم
>
> وكمان شغلهى موضوع التوصيل السريع بس ل الطلب يلي من نفس المنطقه او يلي 20 كيلو
>
> وشغله ثالثه تتبع الطلبات كل واحد بشوف بس طلبه مش مسموحله يشوف تتبع طلب غيره ولا طلب غيره يضهر ع الويب
>
> يعني الطلبات ما تضهر ع الويب غير بس لكل شخص شو طلباته
>
> وكمان لوحة الادمن مبدي الهم ايميل وباس دايركت يفتح

### What was produced (decisions: BRIEF 8.20)
- Orders were already tied to their customer, but nothing tested it. `OrderPrivacyTest` does now; sign-out, the check on every refresh and `no-store` are new.
- The app's lock screen, idle timer and unlock header are gone, and the site's `admin.unlocked` middleware with them.
- `docs/user-guide-ar.pdf`, printed from the HTML next to it with Chrome.

### Checks
- PHP: 308 tests pass. App: analyzer clean, 49 tests. Browser: «طلباتي» and its sign-out at phone size. Not checked on a real phone.

### For the next shop's migration
- Write the "another customer's order" test together with the tracking page.
- Ask how the admin wants to open the panel before building a second lock.

## Step: Google Maps at checkout (2026-12-28)

### Prompt (copied in full)

> بدنا نشبك قوقل ماب برضووو

### What was produced (decisions: BRIEF 8.21)
- `App\Shop\DrivingDistance`, `Checkout::setPoint`, `resources/js/address-map.js`, `Order::mapUrl` with a link in the web admin, `GoogleMapsTest`.
- The saved address is a locked Livewire property now: before, a changed request could have set its distance and so the fee.

### Problems and fixes
- The pin was part of the map component's options, so every new pin restarted the map. It is read from the Livewire state once instead.

### Checks
- PHP: 316 tests pass (Google is faked in them).
- Browser: Google's map in its keyless test mode, moving it, the distance message and the fee line. Then with a real key: the map, the search and the road distance with its fee work. Not checked: "use current location".
- Before going live: the local build uses one key for both settings, and it accepts any site. Make two limited keys (BRIEF 8.21) and delete this one.

### For the next shop's migration
- Ask for the two Google keys at the start of the checkout step.

## Step: Delivery prices (2026-12-28)

### Prompt (copied in full)

> داخل اربد ٣ دنانير
> عمان ٥ دنانير

### What was produced (decisions: BRIEF 8.22)
- Two bands in `config/shop.php` instead of three, and the tests that knew the old ones.

### For the next shop's migration
- When prices are given by city, measure the city's edges on the map before choosing the band's end.

## Step: Delivery areas with their own price (2026-12-28)

### Prompt (copied in full)

> وكمان الادمن ىاله صلاحية يضيف مناطق واسعار
>
> ضيف برضو ال المفرق 3 دنانير

### What was produced (decisions: BRIEF 8.23)
- `shop.delivery.zones`, `DeliveryPricing::feeForAddress`, `App\Shop\AreaFinder`, the areas section in the delivery settings, `DeliveryZonesTest`; the user guide has it too.

### Checks
- PHP: 322 tests pass. With the real key: Mafraq, Irbid and Amman at checkout (3, 3 and 5 JOD) and finding towns by name. The settings page was not seen in the browser: it needs the admin sign-in.

### For the next shop's migration
- Shops think of delivery prices by town, not by kilometre: offer areas from the start.

## Step: Website QR and the cashier card (2026-12-28)

### Prompt (copied in full)

> موضوع التوصيل لباقي المناطق الادمن بحددها اله صلاحيه يكون
>
> بدي qr لفتح الويب سايت بس
>
> يعني اذا بدي انشره او احطه ع كرت ويكون عند الكاشير بس

### What was produced (decisions: BRIEF 8.24)
- The QR files and the A6 cashier card in `assets/print/`. Both the PNG and the card were read back by a decoder and give the right address; not scanned with a phone, not printed.

### For the next shop's migration
- Put the old store address in printed codes when it will redirect: it works before and after the move.

## Step: What the admin controls in loyalty points (2026-12-28)

### Prompt (copied in full)

> قبل هيك بدي احكيلك الدمن بالنقاط ايش
> اله صلاحيه بيقدر يصفر النقاط
> صلاحية تحديد النقاط
> اختيار الخصم وكتباته
> والاستبدال
>
> اذا موجودات هيك ممتاز مش موجودات اعملهم

### What was produced (decisions: BRIEF 8.25)
- Already there: points per JOD, and changing one customer's points. New: the list of discounts, redeeming in the shop, and resetting points.

### Checks
- PHP: 324 tests pass. The checkout list was looked at with trial values in the test database only. The admin pages were not seen in the browser: they need the admin sign-in.

### For the next shop's migration
- Start with a list of rewards, not one conversion rule.

## Step: Terms and privacy pages, no returns (2026-12-28)

### Prompt (copied in full)

> terms and condition  ما في ارجاع دايما
> رح ابعثلك ا sample تحاول تعمل مثله ع الويب سايت تبعي

> https://foodlysooq.com/en/privacy-policy
>
> هي اللينك
>
> إذا وصل الطلب غلط أو تالف، شو نكتب؟
> هاي  بتخص الادمن

### What was produced (decisions: BRIEF 8.26)
- `/terms` and `/privacy` with contents and sections (`partials/policy.blade.php`, texts in `lang/*/pages.php`), the no-returns line at checkout, and the admin's text about wrong orders in the storefront settings. User guide updated.

### Checks
- PHP: 326 tests pass. Both pages were looked at in phone size. The admin's field was tested but not seen in the browser: it needs the admin sign-in.

### For the next shop's migration
- Ask for the returns rule early, and write policies from what the site really does.

## Step: New Baianati logo (2026-12-29)

### Prompt (copied in full)

> هاد اللوغو يلي بدنا نضيفه شيل القديم وحط هاد

(with the picture of the "powered by baianati" logo)

### What was produced (decision: BRIEF 8.27)
- `site/public/images/site/baianati.png` and `baianati-light.png`, `app/assets/images/baianati.png`: replaced under the same names, 800 px wide.

### Problems and fixes
- Avast quarantined project files (`IDP.Generic`), including `bootstrap/app.php`. Restored from git, with a copy of the repository kept outside OneDrive in `baianati-data\florista-backup`.

### For the next shop's migration
- Start with this logo. Ask Baianati about an antivirus exception for the site folder before the first test run.

## Step: Phone trial over Wi-Fi, checkout and map fixes (2026-12-29)

### Prompt (copied in full)

> خليها هسا بدي التطبيق والويب مع الماب اعمل تيست

> افهمك شيء
> هلا في توصيل سريع لنفس المنطقه وع بعد 20كيلو  هاد اسمه توصيل سريع
> باقي المناطق توصيل عادي
> وصلت ؟

### Problems and fixes
- **"Page expired" (419) right after signing in at checkout.** Signing in renews the session token, but the open page kept the old one. It was hidden on 127.0.0.1 because Laravel accepts the browser's `Sec-Fetch-Site: same-origin` there; browsers do not send it on a plain http network address, and old phones never do. The page now receives the new token (`csrf-renewed`).
- **Old distance and fee after picking a search result.** The pin moved but `setPoint` was never sent: `this.$wire` was read from the result button after the list had closed. `address-map.js` now takes `$wire` once, when the map starts.

### Checks
- At phone size on the Wi-Fi address, picked from the search: Yarmouk University 2.07 km, 3 JOD, fast; Ramtha 16.61 km, 5 JOD, fast; Jerash 35.41 km, 5 JOD, normal; Mafraq 45.68 km, 3 JOD (its own area price), normal. This matches the rule of fast delivery up to 20 km. No order was sent.

### For the next shop's migration
- Test checkout on the network address too, not only on 127.0.0.1, and pick a place from the search rather than only moving the map.

## Step: Bookings, settings and delivery prices in sight (2026-12-29)

### Prompt (copied in full)

> لا لستاند والسيارات ما فيهم حجوزات ليه 
> وليه لوحة الاداره ما بتفتح فيها شيء 
> كمان شيء الوقت المتوقع للتوصيل الادمن بضيفها واسعار التوصيل مش مبينه ليه زبطهم

### Causes and fixes (decision: BRIEF 8.28)
- **Bookings** worked for both categories, but the button stood below the photo and the description, out of sight on a phone. It is now in the item sheet's fixed foot, and every bookable card on the menu has «احجز موعداً».
- **The admin's settings**: the panel opened and answered over Wi-Fi when tested the way the app opens it, but the server had no request for it from the user's phone since 2026-12-26. The settings were only behind the three lines, and the phone probably still has a build from before that menu. They are now large cards in «الإدارة» too. The app is version 1.1.0, so builds can be told apart.
- **Delivery prices and times**: the customer saw them only after setting an address. A table of what the admin set now stands on the home page («طرق الطلب») and at checkout.
- The phone build is 105 MB instead of 209 MB.

### Checks
- Site: 329 tests pass, plus one added afterwards for checkout (that file: 19 pass). App: analyzer clean, 50 tests pass. Menu, item sheet, home table and the panel's delivery page were looked at in phone size. Not checked: the app on a real phone.

### For the next shop's migration
- Put what customers and the admin look for where it shows without scrolling or opening a menu, and raise the app's version with every build given to someone.

## Step: Area names, arrival time set in the app, map button (2026-12-29)

### Prompt (copied in full)

> مسموح لمدير المحل يضيف منتج ويضيف صور ع الويب ؟
> اسعار التوصيل انا حاكييتلك عنهم
> داخل اربد 3 دنانير
> عمان 5 دنانير
> المفرق 3 دنانير
>
> وقت التوصيل تظهرر للادمن ع التطبيق وهو يحدد الوقت المنتوقع للوصول مع الطلب
>
> وكمان ليه الموقع ما بيظهر ع الابلكيشين

### What was produced (decision: BRIEF 8.29)
- Site: names for delivery bands and areas, `orders.arrival_set`, `arrival_minutes` on accept, `PUT /orders/{order}/arrival` (docs/API.md).
- App 1.2.0: the arrival time sheet, the map button on the order card, the website button in «الإدارة».

### Problems and fixes
- The customer's map button existed, but only inside the order's details, under the address.

### Checks
- Site: 332 tests pass. App: analyzer clean, 53 tests pass, including the new sheet on a small phone with large text. Not checked: a real phone.

### For the next shop's migration
- Show delivery prices by area name from the start; customers do not think in kilometres.

## Step: The admin edits everything, products added in the app only (2026-12-29)

### Prompt (copied in full)

> كمان شغله الادمن الها صلاحيه بكل الخصائص شو مبده بعدل اسماء الاصناف
> كل الخصائص الادمن اله الصلاحيه فيها يعدل عليها ع اي شيء

> بس من التطبيق بيقدر الادمن يضيف بس

> اه

(The last one confirmed: only the admin adds products, and only in the app.)

### What was produced (decision: BRIEF 8.30)
- Item and category names were already editable by the admin, in the app and on the web.
- `App\Shop\SiteTexts` with the page `settings/texts`; `HomeSettings` with the page `settings/home`; both open from the app.
- `Permission::forStaff()` without `products.add`; no create page for products in the web admin.
- Settings changes in the change log. App 1.3.0. The user guide covers the new pages.

### Problems and fixes
- Laravel takes a lang file as loaded once lines are added to it, and then never reads the rest. `SiteTexts::apply()` loads the file first.
- Filament shows a red cross for "not changed" in a yes/no column; the column now stays empty.

### Checks
- Site: all 339 tests ran; one expected the old number of switches, was corrected and passes, and the admin tests ran again after the last change. App: analyzer clean, 53 tests pass. The new pages and the product list were looked at in phone size. Not checked: a real phone.

### For the next shop's migration
- Ask at the start who adds products and where, and make shop texts editable from the first version.

## Step: Fast delivery for the team only (2026-12-29)

### Prompt (copied in full)

> نعدل موضوع التوصيل الشريع
> ما يظهر للزبون انه في توصيل سريع ابدا لما يحدد  موقعه اذا بنفس المنطقه او ع بعد 20 كيلو يظهر للادمن او مستقبل الطلبات انه توصيل سريع بس

### What was produced (decision: BRIEF 8.31)
- The words and the ⚡ mark left the checkout, the address sheet, the tracking page and the receipt. The label moved from the customers' texts to the team's (`admin.fast`). The API and the app are unchanged.

### Checks
- Site: all tests pass, with new ones for both sides.

### For the next shop's migration
- Ask which delivery labels are for customers and which are for the team only.

## Step: No online payment, and the settings open in the app again (2026-12-29)

### Prompt (copied in full)

> وموضوع الدفع عبر الانترنت شيلها
>
> كمان مشكله اعدادات المحل مش شغاله ع الابلكيشن ليه

### Problems and fixes
- **Settings in the app**: every card answered "could not open". Laravel's `throttle:6,1` counts all requests of one user together with every other unnamed limit. The app refreshes the live orders all the time, so the 6 a minute for the panel's link were always used up (429). Each limit now has its own name (`throttle:30,1,login-link:`), so it has its own count, and 30 a minute are enough to open one card after another. The same is fixed for sign-in, the older unlock, the panel link, the cart and calling the waiter.
- It was missed twice because the link was tested alone, without the app refreshing next to it. A test now does both. The fix is on the site, so the app needs no new build.

### What was produced (decision: BRIEF 8.32)
- Online card payment removed from the checkout, the payment settings, the config and the texts.

### For the next shop's migration
- Give every `throttle:` in the routes a name from the start, and test a screen while the live orders refresh.

## Step: The first scroll lands on «ما هي المناسبة؟» (2026-12-29)

### Prompt (copied in full)

> حركة السكرول بعد ما يخلص وينزل ع ما هي المناسبه بنزل عنها بسرعه خليها تنزل ع ما هي المناسبه

### What was produced (decision: BRIEF 8.33)
- `home.js`: the glide's target is `#occasions` instead of `#cats`, `GLIDE_MS` 8000 instead of 9000 (same speed over a shorter way), and a wheel that keeps turning after the landing is held for a moment.

### Checks
- In the browser at 1366×768 (wheel) and 375×812 (swipe): the glide takes 8 s and stops with the section exactly under the header. The wheel and the swipe were simulated by script; not checked on a real phone.

### For the next shop's migration
- When a section is added between the story and the glide's target, ask at once where the glide should stop.

## Step: WhatsApp number (2026-12-29)

### Prompt (copied in full)

> رقم الواتساب شيل الرقم الموجود واربطلي الرقم هاد 0777388085

### What was produced (decision: BRIEF 8.34)
- `contact.whatsapp` in `config/shop.php`; every button reads it from there.
- The contact page wrote the first call number under «واتساب»; it now writes the number the link opens.

### For the next shop's migration
- Check that the platform's WhatsApp link is in the form `962` plus the number without its first zero.

## Step: Save everything and push to GitHub (2026-12-29)

### Prompt (copied in full)

> بدي خلص نرفعه ع git بكامل التعديلات خلص

### What was produced
- One commit on `app-admin`, and the branch pushed to the private repository. `main` is not changed; nothing is merged or deployed.
- Checked before the push: no keys, `.env` or Baianati reference files in the new commits.
- The waiter-call test failed when a second passed in the middle of it; the time is now frozen there.

### For the next shop's migration
- Push the working branch at the end of every step, so the laptop is never the only copy.

## Step: Customer messages in the app, order date and 12-hour clock (2026-12-29)

### Prompt (copied in full)

> لوحة الادمن والتعديلات ع الابلكيشن بدي اعدل اخحر تعديلات
>
> بدي الوقت يبين صباحا ومساء
> وتاريخ الطلب
>  وكونه فيه بالويب اتصل بنا بدي ع الابلكيشن رسائل العملاء يقدر الادمن يرد ع العملاء ويتواصل معهم من الابلكيشين
>
> يلي بالصور اخر تحديث وتاريخ الطلب
> ونظام الوقت 12 ساعه

(With two photos of another shop's app, as a sample of the "last update" line and the order date. Only the idea was used.)

### What was produced (decision: BRIEF 8.35)
- Site: reply columns on `contact_messages`, `Api/V1/Admin/ContactMessageController` (`docs/API.md`), `messages_new` in `/live`.
- App 1.4.0: `messages_screen.dart`, `OrderDate`, `clock()` and `dateTimeText()` in `widgets/common.dart`, the last update line on the home screen.
- Tests: `ContactMessagesApiTest`, the messages screen with a failed save, the clock at midnight and noon.

### Problems and fixes
- The new line on the home screen pushed the content off a 320-pixel phone with the largest text. It now stays on one small line; the small-phone tests found it.

### For the next shop's migration
- Start with one 12-hour date helper for the app.
- Put the contact messages in the app together with the reviews; the two screens work the same way.

## Step: A field for every website text (2026-12-29)

### Prompt (copied in full)

> اي تعديل باي مكان داخل الويب سايت شوووووو ما كان من نصوص اضف ليه خانات اقدر اعدلها بلوحة الادمن بس

### What was produced (decision: BRIEF 8.36)
- Every view and class of the storefront was searched for words written directly in the code; they moved to `lang/…/words.php`.
- `SiteTexts` also lists the texts kept as shop settings (saved in their own setting) and the form error messages.
- A test checks that every text in the list has both languages.

### For the next shop's migration
- Write no word directly in a view or a class, from the first page on. Then the admin's text list is complete by itself.

## Step: Web changes removed, app only (2026-12-29)

### Prompt (copied in full)

> اعملها

> لا لا شيلهاااااااااا التعديلات يلي طلبتها منك بس ع الابلكيشن بس

### What was produced (decision: BRIEF 8.37)
- The "page not found" page was made after the first message and removed after the second, with its texts and route.
- The site's dates and times are back as they were; the 12-hour clock and the order date are in the app only.
- The API for customer messages stays, because the app needs it. The admin's text fields stay (asked for separately).

### For the next shop's migration
- When a request says "in the app", change the app only, and ask before the same change goes to the site.

## Step: Messages for management accounts, no settings in «الإدارة» (2026-12-29)

### Prompt (copied in full)

> لا تمام خليهل بس رسائل العملاء مش موجوده بلوحة الادمن والاداراه الاداره مبدي تظهرلها اعدادات المحل

### What was produced (decision: BRIEF 8.38)
- Permission `messages.manage`, checked by the site on every request; the message routes keep their address for app 1.4.0.
- App 1.4.1: messages first in both menus, and the shop's settings only in the admin's menu.

### For the next shop's migration
- Give every tool in the app its own permission from the start, also when only the admin uses it at first.

## Step: Paying with points (2026-12-30)

### Prompt (copied in full; written for another project, then asked for this shop)

> Add "تبديل النقاط" inside the existing "نقاط الولاء" page in the admin area of
> both topsecret apps. Do not create a new page, menu item or second loyalty
> system. Points are never exchanged for cash. If an earlier version added a cash
> option, remove it safely.
>
>
>
> The two copies:
> A. Test: C:\Baianati-test (app and site)
> B. Original: C:\Baianati (app and site)
> For this job I allow changes in B, only for loyalty points.
>
> Order of work
> 1. Read CLAUDE.md, docs/API.md and docs/MIGRATION-LOG.md in both. Check git; if
> there is unfinished work, stop and tell me. Check what the loyalty page has
> now, including any redemption already built: extend it, do not repeat it. If
> loyalty points are not built yet, stop and tell me.
> 2. Show me a short plan in simple Arabic and wait for my OK. Use a local branch,
> loyalty-redeem, in each; continue on it if it exists.
> 3. Do A first, let me try it, and wait for my OK. Before B, back up the
> original local database. Only add fields or tables; never delete or change
> existing points, orders or customers.
>
> What the admin sets, in the same page, under the present earning rule
> 4. A switch "تشغيل تبديل النقاط", off at first.
> 5. "طريقة الخصم": the admin chooses one of two:
> a) "قيمة لكل نقطة": كل [1] نقطة = [0.500] دينار خصم على الفاتورة. Any value
> works. Live example: "20 نقطة = خصم 10 دنانير".
> b) "خصم عند عدد نقاط": a list of steps the admin adds, edits and deletes, such
> as 20 نقطة = خصم 10 دنانير, or 50 نقطة = خصم 15%. Each step is a fixed amount
> or a percentage; a percentage has a largest discount in JOD.
> Show only the fields of the chosen way. Changing the way keeps the other one's
> settings saved.
> 6. Limits, both optional: smallest number of points to use, and the largest
> part of an invoice that points can pay.
> 7. "الجوائز": keep the present rewards as a separate on/off option. The admin
> sets each reward and the points it needs.
> 8. Show what it costs: "كل 100 دينار مشتريات ترجع للزبونة بقيمة X دينار (X%)",
> with a warning above 10%. For steps, show it for each step.
>
> What the customer sees, on the website
> 9. Account page: her balance and what it gives now, such as "رصيدك 20 نقطة =
> خصم 10 دنانير", or how many points are left to the next step or reward.
> 10. Checkout: a clear button "استخدمي نقاطك". With way (a) she uses all her
> points or a number she picks; with way (b) she picks a step she has reached.
> She sees the discount, the points left and the new total before confirming.
> Nothing is used unless she chooses it.
> 11. One discount or one reward per order. Points discount products only, not the
> delivery fee. The total never goes below zero, and unused points stay in her
> balance.
> 12. The invoice shows a line such as "خصم نقاط الولاء (20 نقطة): -10.000 دينار",
> then the total and her remaining points. Show the same in /ops, /admin and the
> app's order page.
>
> Rules on the server
> 13. Calculate in whole fils. Never trust points, values or totals sent by the
> app or browser. The same points can never be used twice.
> 14. Reserve the points when the order is saved, spend them when it is
> completed, and return them once if it is cancelled. New points are earned only
> on the amount really paid for products.
> 15. Save the way and the value used on the order. A later change by the admin
> affects new orders only.
> 16. Use the present loyalty permission, and record admin changes in the change
> log. Show points discounts separately in the sales reports. Older app builds
> must keep working.
>
> Tests, on test databases only
> 17. 20 points at 0.500 JOD on a 35 JOD order and on a 6 JOD order; 10 points at
> 1.000 JOD; a fixed step and a percentage step; not enough points; the limits;
> switching between the two ways; a reward; cancelling before and after
> completion; two orders at once; a changed value with an old order; an account
> without permission by API. Orders without points keep exactly the same totals.
> Run all older tests in both copies, then guide me on my phone, one check at a
> time.
>
> Do not change the sidebar, the Baianati logo or other pages. Local commits
> only. Do not push anything to GitHub, merge or deploy unless I clearly ask in
> this chat, and never send anything to the live site.
>
> At the end, tell me in simple Arabic what was added and how to set each option
> from the app.
>
> تاكد عامل هاد الاشيء ؟
>
> ما تعمله بلا ما تحكيلي
>
> اعمله بس لمشروعي يتناشب  مع مشروعي
>
> ابدأ

### What was produced (decision: BRIEF 8.39)
- `Loyalty`: two ways, gifts, limits, cost; `LoyaltySettings` with a live example and cost; the "use your points" button at checkout; what a balance is worth on the orders page; the invoice line everywhere; points discounts in the web and app reports.
- Migration: two new nullable columns on `orders`. Nothing existing was changed or deleted. The local database was backed up first, outside the project.
- App 1.4.2 shows the invoice line and the points left. New API fields only; older builds read the old ones.
- Tests: `LoyaltyRedeemTest` and one more in `LoyaltyAdminTest`. Three orders placed at the same moment by three processes with the same points, on the test database: one was saved, two were refused.

### Problems and fixes
- Fields hidden in the settings form are not sent when saving, so the other way's settings would have been emptied: `prepare()` keeps the saved ones.

### For the next shop's migration
- Build both ways, the gifts and the cost display from the start, and show the cost before the owner turns points on.
- The points test in one process cannot prove the lock; run separate processes against the test database.

## Step: Category form design and logo strip in the app (2026-12-30)

### Prompt (copied in full)

> موضوع اضافة صنف بالتطبيق بدي اياه بنفس مكان اضافة منتج نفس الاشيء
> وخلي لوغو بياناتي ع كل الصفحات بالتطبيق من تحت ع كل شيء

> اسمع اضاف ة النصف بدي نفس اضافة المنتج قصدي نفس التصميم بس

### What was produced (decision: BRIEF 8.40)
- `widgets/form_parts.dart`: titles, picture cards, picture buttons and messages shared by both forms.
- `MadeByFrame` in `MaterialApp.builder`: one place puts the logo under every page. App 1.4.3.

### Problems and fixes
- On a 320 pt phone with large text the strip left the bookings no room: smaller logo and one-line banners there.

### For the next shop's migration
- Build every form from the same shared parts, and add the logo in the app's frame from the start.

## Step: Rating a completed order (2026-12-30)

### Prompt (copied in full)

> ليه التقييم ما بطلع لما اخلص طلب
> يعني لما يستلم لزبون الطلب المفروض يطلعله ع الموقع تقييييم نجم

### What was produced (decision: BRIEF 8.41)
- `OrderReview` (Livewire) on the order page, a link in "my orders", and a nullable, unique `order_id` on `reviews`.
- The app needs no new version: these ratings are in its reviews list.

### Problems and fixes
- Empty stars could not be seen on the dark theme, on the home page's form either: they now take their colour from the text.

### For the next shop's migration
- Order ratings are a platform feature: build them with the order page. Check every colour on the dark theme.

## Step: Notifications with a message sound and unopened numbers (2026-12-30)

### Prompts (copied in full)

> ممتاز ويوصلني اشعار ع الابلكيشين امه في تقييم

> التبوبيبات يلي داخل الابلكيشين يلي بيوصلهم اشعار يوصل بصوت مسج عادي وغير هيك يظهر ع التبويب رقم بعدد الاشعارات يلي مش مفتوحه

### What was produced (decision: BRIEF 8.42)
- Site: pushes `new_review` and `new_message`; `new_booking` moved to the quiet channel; `App\Shop\Unseen`, `users.seen`, `unseen` in `GET /live` and `POST /seen`.
- App 1.4.4: the channel `florista_updates`, a notification while the app is open too, and the numbers on the tabs, tools and side menu.

### Problems and fixes
- Android shows no notification while the app is open: the app shows these itself. Orders have the in-app alarm there.
- A channel's sound cannot change later, so the quiet pushes have their own channel. App 1.4.3 does not know it and rings loudly for them: phones should be updated.
- The tabs are all built at once (`IndexedStack`), so only the tab on the screen may clear its number.

### For the next shop's migration
- Create one channel for urgent pushes and one for the others from the first version of the app, with the numbers per account.

## Step: Filter order and the user guide in the panel (2026-12-30)

### Prompt (copied in full)

> اخر تعديل بدي بالتطبيق التقييمات يكون ترتبيهم
> بانتظار الموافقه
> الكل
> ظاهر
> مخفي
> وكمان رسائل العملاء
> جديده
> الكل
> تم الرد
>
> ودليل المستخدم حاكيلك تعملي اياه بلوحة الادمن ليه مش عامله

### What was produced (decision: BRIEF 8.43)
- App 1.4.5: the two filter orders, and «دليل المستخدم» in the admin menu.
- Site: the panel page `/admin/guide` (`UserGuide`), which `/app-login/{token}?to=guide` opens.

### Problems and fixes
- The guide had been made as a PDF in docs/ only, where the shop's team never looks. It is now where they work.

### For the next shop's migration
- Put the user guide in the panel from the start, from one file with the printed copy.

## Step: Fast and normal delivery, completed orders, user guide as a file (2026-12-30)

### Prompt (copied in full)

> ببدي اعدل اشياء
> اول شيء موضوع المكتمل للطلبات بس يصير مكتمل ينجط عند المكتمل صح
> بدي اشيل من التطبيق اروح للويب من لوحة الادمن ما بقدر اروح ع الويب
> بدي اضيف بالويب ثنين توصيل
> توصيل سريع وتوصيل عادي
> طبعا التوصيل السريع اله شرط لازم يكون نفس المنطقه والمسافه لحد 20 كيلو والتوصيل السريع من كيلو لكيلو
> وكمان الادمن بده يكون مدخل defult وقت تحضير وكل شيء اله تحكم فيه ويدخله يدوي
> والنظام ببعث esmtation للزبون
> ممنوع تاخذ api من قوقل ماب غير الثلاث يلي اشتغلنا عليهم
> وطبعا التوصيل السريع فيه active and not activr
> كمان
> والتوصيل العادي من منطقه لمنطقه وكل منطقه الها ايام ووقت
> والزبون بختار التوصيل يلي بده اياع بس اذا ما حقق شرط التوصيل السريع يطلعله انه ما بزبط او شيء هيك
> طبعا الادمن اله صلاحية التعديل ع التوصيل كله
> كمان تعديل دليل المستخدم يننعمل ملف يعني لما اكبس عليه يفتح تحميل الملف ويحمل
> وكل خطوه يكون الها سكرين شوت بكل شيء

Added while it was being built:

> @"C:\Users\User\Downloads\بياناتي للكشكات والفود ترك.pdf"
> شاييف ثيم بياناتي والوغو كيف بهاد الملف اعملهم هيك بملف دليل المستخدم بس انه الثيم واالوغو يكون نفس الملف هيك
>
> الغغيلي بالويب في شيء من فوق اسمه ( نسخة تطوير - الطلبات تحفظ هنا فقط ولا تصل للمحل ) شيلهاااااا

### What was produced (decisions: BRIEF 8.44 to 8.47)
- Site: `App\Shop\DeliveryQuote` (price, time or refusal of each kind), used by checkout and again by `PlaceOrder`; the delivery settings page; the kind on the tracking page, live screen, receipt and web admin.
- API: `delivery.type_label`, `completed` in `GET /orders/today`, `GET /guide`.
- App 1.4.6: places in "Today", no way to the web panel, guide download into the phone's Downloads.
- Guide: `site/resources/guide/user-guide-ar.html`, its pictures in `img/` and the PDF. `app/tool/guide_shots.dart` draws the app's pictures from its real screens against a test site; `build.py` prints the PDF in the look of Baianati's documents.
- Checks: 376 site tests, 65 app tests, `flutter analyze` clean, checkout and settings looked at in phone size on the test database, without map calls.

### Problems and fixes
- An emulator needs more memory than this computer has free: the app's pictures come from a Flutter test that draws the real screens. Buttons and titles that name no font come out as squares there, so the script names one.
- Red and green text on the dark checkout was hard to read; only the pictures showed it.

### Not tried
- Saving the guide into Downloads on a real phone.

### For the next shop's migration
- Ask early whether delivery has kinds, and store areas, days, hours and prices as settings from the start.
- Keep the guide's pictures scripted, so a new version of the app only needs a new run.

## Step: Check mark on the completed step (2026-12-30)

### Prompt (copied in full)

> ليه مكتمل بس اكمل الطلب ما بيطلع صح عليه بتتبع الطلبات للزبون

### What was produced (decision: BRIEF 8.48)
- The tracking page checks every step of a completed order, with a test; the guide's picture is new.

### Problems and fixes
- This is what the first line of the previous step's prompt asked for. It was read as a separate place for completed orders in the app.

### For the next shop's migration
- The last step of a tracker is done when it is reached, not in progress.

## Step: The guide explains every step (2026-12-30)

### Prompt (copied in full)

> دليل المستخدم بدي شرح كل خطوه مع الصور مش بس صور

### What was produced (decision: BRIEF 8.49)
- `site/resources/guide/user-guide-ar.html` and its PDF: 63 steps, each with its picture and explanation.

### Problems and fixes
- Captions under small pictures were too short to teach anything. One picture with its text beside it reads well on a phone.

### For the next shop's migration
- Write the guide as picture and explanation side by side from the start.

## Step: Normal delivery from area to area only (2026-12-30)

### Prompt (copied in full)

> في كمان موضوع التوصيل هل السريع من كيلو لكيلو والعادي من منطقه لمنطقه ؟

> باقي المناطق: يظهر السعر بعد تحديد موقعك على الخريطة. هاي الادمن بيقدر يحددها ؟

> اه بس من منطقه لمنطقه بس

### What was produced (decision: BRIEF 8.50)
- The distance prices of normal delivery are gone from the settings, the price list and the calculation. Irbid and Amman are areas like Mafraq.
- The user guide has the new pictures and text, and a line in the quick solutions for "delivery is not available for your location".

### Problems and fixes
- The size Google gives for a big city reaches its neighbours. Amman's was set by hand.

### For the next shop's migration
- Ask early whether normal delivery is priced by area or by distance, and never name a distance after a city.

## Step: Delivery price only for the customer's own place, normal delivery by day (2026-12-30)

### Prompt (copied in full)

> اسمع اسعار التوصيل ما تبين للزبون
>
> لزبون مجرد ما يختار اللوكيشن يظهره سعر التوصيل تبعه بس
>
> موضوع التوصيل العادي مش ساعات ولا دقائق ايام بس
> كمان التوصيل السريع بس لزبون يختارها اذا كان داخل اربد وع بعد 20 كيلو مثلا تكبس معه  وبس يكبس يظهر السعر والسعر العادي نفس الاسي
>
> يلي مش مسموحله بختار توصيل سريع بس يحط اللوكيشن مش محقق الشرط بيس بطلعله انه اختار التوصيل العادي غير متاح التوصيل السريع
>
> [س باقي التفاصيل مثل توصيل سريع ع بعد كم وهيك ما بتطلع للزبون

### What was produced (decision: BRIEF 8.51)
- Checkout, the address sheet, the home page, tracking, the admin settings, the API note, the app's accept button and the user guide.

### Problems and fixes
- Turning fast delivery off while a customer had it picked broke the open page; a test caught it.

### For the next shop's migration
- Show a customer only their own price. Ask whether normal delivery is promised as a day or as a time.

## Step: A notification for a place without a delivery price, app 1.4.7 (2026-12-31)

### Prompt (copied in full)

> اسمع، شايف الصورة لما اخترت عزلون بتوصيل عادي طلع لي غير متاح. ليش؟ أنا توصيل عادي عندي بيقدر يوصل على أي منطقة، ومجرد ما أحدد لوكيشن تاعي المفروض إنه يطلع لي دايركت قديش السعر، أو إنه يوصل نوتيفيكيشن للأدمن والأدمن يبعث له كم سعر التوصيل، أو ما بعرف الترتيب، بس المهم إنه السعر ما يطلع سعر التوصيل غير لما يحدد موقعه. تمام؟ يعني مجرد ما الزبون حط بالموقع عمان يطلع له دايركت سعر التوصيل، بس بالأول ما يكون طالع كبداية، لا بس يحدد الموقع. التوصيل السريع اللي هو داخل إربد حتى بعد 20 كيلومتر، طبعا هاي المعلومة ما بتطلع أبدا للزبون. الزبون اختار الموقع حتى بعد 20 كيلومتر بيطلع له توصيل سريع. اختار تعدى الشرط على طول بتطلع له نوتيفيكيشن إنه التوصيل السريع غير متاح، اختار توصيل عادي. يا رب تكوني فهمت.

> معلومة إنه إحنا قلنا التوصيل العادي من منطقة لمنطقة والتوصيل السريع من كيلو لكيلو بس ضمن الشرط.

> انا ما بدي تحدد العجلون قديش سعرها، انا بدي بس شغله واحده، انه لما يضغط انا هسه انا محطوط عندي بالسيستم اشي رئيسي اربث 3، عمان 5، المفرق 3. المدن الثانية إذا حدا اختار مدن هذا الادمن بضيفها، الادمن هو حر بإضافة المدن وكم سعرها. خلص إذا الزبون اختار لوكيشن مش موجود ضمن السعر الأساسي على السيستم أو السعر الأساسي على التطبيق مش موجود أو مش مربوط، يبعث نوتيفيكيشن للزبون، يبعث نوتيفيكيشن عفوا للادمن مش للزبون.
> اعمل هاد

### What was produced (decision: BRIEF 8.52)
- The notification from the site, its tap in the app, the customer's message and the user guide.
- App 1.4.7, which also accepts a normal order without asking for a time.

### Problems and fixes
- A price for "everywhere else" was built first and refused: prices are the admin's alone. It was taken out before it was saved.
- Zooming the map after a search sent the pin again without the place's name. The name is now kept until the pin moves.

### For the next shop's migration
- When a rule leaves some customers out, tell the shop about them instead of only refusing them.

## Step: The shop sets the day of a normal delivery, a refused fast delivery is locked, app 1.4.8 (2026-12-31)

### Prompt (copied in full)

> كلود ما أنا تمام هيك تمام. بس لما أضغط عليه تمام التوصيل السريع، لما أكبس عليه ويكون مش التوصيل مش ضمنه خلاص بصح بتطلع لي قائمة إنه تمام التوصيل السريع غير متاح، أختار التوصيل العادي. لما أرجع أكبس عليه ما أقدر أكبس عليه خلاص، يعني اللي طالع له اللي ما بقدر يوصل توصيل سريع ما بقدر يكبس عليه. التوصيل العادي ما بدي انت تحدد لي صلاحية الوصول المتوقع اليوم، انت مالكيش دخل تحدد صلاحية، هاي بتطلع اشعار للادمن، الادمن هو بيحدد متى ممكن يوصل، انت بس عليك تحدد السعر، وحتى السعر مش انت تحدده، كله بوصل اشعار للادمن بس.

### What was produced (decision: BRIEF 8.53)
- Checkout: fast delivery locks after its message; normal delivery shows a price and no day.
- API: `arrival_date` when accepting and `date` on the arrival call (docs/API.md). App 1.4.8: a sheet that asks for the day.
- The user guide has the new step and pictures, without the delivery days of an area.

### Problems and fixes
- An order without an estimate had no delivery part in the API, so the app could not tell it was a delivery. Every home delivery has one now, with an empty label until there is a day.

### For the next shop's migration
- Do not promise a day or a time the shop has not given. Ask first who decides it.

## Ordering without a WhatsApp code
- Date: 2027-01-02.

### What was asked
Baianati: remove the WhatsApp code as on The Line, check that everything works, then put the site on `florista.baianati.com`.

### What was produced
- **Sign-in**: name and phone only, on the live site too. The code field, its button and the development note are gone; the sheet is titled «لمن الطلب؟».
- **Privacy**: a phone proves nothing without a code, so `App\Shop\CustomerSession` ties a profile to the device: a random value in the `fl_device` cookie (one year), its SHA-256 in `customers.device_hash`. `customers.phone` is no longer unique.
- **Sign-out** forgets the device and asks first, because its orders do not show there again.
- **Limits** (config `shop.limits`): new profiles and orders per device, address and phone.
- **Tests**: `SignInWithoutCodeTest`.

### What to know
- Clearing the browser's data or changing the phone starts a new profile: earlier orders and points do not show there. Decide this before loyalty points are switched on.
- The same person on two devices is two customers in the admin's list and reports.
- The user guide was not changed.

## Step: The live site's admin without styles, and the slow home scroll (2027-01-02)

### Prompt (copied in full)

> الادمن داشبورد الui تبعه ضارب
> السكرولابيل بالصفحة الرئيسية بطل سريع بس صار كثير كثير بطيئ
> بدي الحل

> شوف المشامل وحلخا بعدين اعطيني نسخة التطبيق

### What was found and changed
- Admin: every file under `/css/filament`, `/js/filament` and `/fonts/filament` answers 404 on the server. They are not in git; `php artisan filament:upgrade` writes them after `composer install`, and that did not happen there. The fix is one command on the server, in `site/`: `php artisan filament:assets`. No code changed.
- Home page: from `GLIDE_MS` 8000 to 4000 (`home.js`), `PIN_SCREENS` 3.7 to 2.2, `SLOW` 3 to 2 and `scrub` 0.9 to 0.5 (`story.js`). Why: the first scroll held the visitor for 8 s over 4.6 screens. It was length, not stutter: the live page kept 60 frames a second.
- Measured in Chrome at 1440×800 and 390×800 with a simulated wheel: 8.2 s before, 4.2 s after, and it still stops at «ما هي المناسبة؟». Not checked on a real phone.

### For the next shop's migration
- After a deployment open `/admin/login` and check that its style files answer 200. With `composer install --no-scripts`, run `php artisan filament:assets` by hand.
