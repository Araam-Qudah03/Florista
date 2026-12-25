# Florista

Extract this entire archive. Open **dist/index.html** in Edge or Chrome. Keep its sibling files and assets together. No server or internet access is required to browse the store. The root index.html belongs to the Vite source.

Arabic opens first. Use EN in the header to switch languages. Scroll through the bouquet, open Menu at any time or use Shop flowers. The eye opens a product preview. The shopping bag persists in local storage where permitted.

## Test checkout

Use fictional details only. Select a product, add it to the bag, view the bag and continue. Enter a name and 8–15 digits, then enter the displayed local code 246810. Enter a test address, choose cash or simulated CliQ and review. Try the failure control to see the retained cart and retry action. No messages, charges, uploads or orders are sent. Contact links can open external apps. Signing out clears the test account. Clear site data to reset the bag and language as well.

## Development

Built with Node 26, npm, Vite, React, TypeScript and GSAP. Run npm ci, npm run dev, npm run lint, npm run build and npm test from this folder. The tests launch installed Microsoft Edge through Playwright. Set CHANNEL=chrome for the main suite with Chrome instead. Run node extra.mjs with Edge to refresh campaign plates and additional checks. Both test scripts read the file build.

- src/main.tsx contains the storefront components and navigation. StoryStage.tsx owns animation and cleanup.
- src/adapter.ts provides inventory checks and demonstration values. products.json contains the public snapshot. featured.json holds the ten editable SKU IDs in category order. routes.json resolves bare storefront URLs.
- src/locale.ts, policies.json and localized component strings supply copy.
- docs/routes.md lists page contracts and products. docs/assets.json indexes source images by ID. docs/handoff.md covers interactions, asset rights and integration. docs/QA.md records test scope. screenshots contains the visual checks.

This archive is a review build. Read the integration limits before using any part of it in production.
