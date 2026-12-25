# Verification report

Tested the built dist/index.html from disk with Playwright and Microsoft Edge on Windows. No deployment, live transactions, OTP requests or message submissions were made.

| Check | Result |
| --- | --- |
| npm run lint, TypeScript and Vite production build | Passed. Vite reports ignored Lucide use-client directives in the browser bundle. |
| 360 × 800, 390 × 844, 768 × 1024, 1440 × 900, 1920 × 1080 | Arabic and English hero and full menu captured. Verified menu width, 2/3/5 columns, all ten cards and CTA scroll target. |
| Navigation | Enter, Escape, focus restoration and preserved position at six forward/reverse scroll stops. Touch-emulated menu taps through 768px. |
| Reduced motion | Pin removed. Quick view language change retains note and quantity. |
| Product links | All 365 SKU routes resolve to their intended record. Verified all ten featured IDs, stock, categories and photos. |
| Catalog | Arabic normalization, stock selection, reset to 365, sort state on Back, multi-photo gallery, unavailable product and wishlist tested. Required option validation tested with an isolated fixture. |
| Bag and checkout | Quantity edit, deletion, reload persistence, local sign-in, address, review, failure, retry and a single order after confirmation reload passed. |
| Fault handling | Missing image fallback, offline indication, unknown path, zero unexpected HTTP requests and zero uncaught browser errors in main suite. |
| Back navigation | Restored listing to 1326 px on desktop and 2546 px on mobile. |

Local file samples in extra.mjs reported initial LCP 988 ms and CLS 0.0313 at 1440, and 308 ms and 0.0077 at 390. These single early observations do not establish field performance. INP, network delivery, physical phones, assistive technology, other browser engines and live backend behavior remain unverified. Review the production dependencies in handoff.md.

Run npm test after npm run build. See extra.mjs for supplemental checks and screenshots for captured layouts.
