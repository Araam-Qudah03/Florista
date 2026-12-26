/* أزهار فلوريستا storefront — the garden behind every page (the Florista UI package's .site-garden).
   The photo drifts up and down as the page scrolls, from -9 % to +9 % of its height, as in the package.
   Reduced motion: the garden stays still. */
import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

const garden = document.querySelector(".site-garden");
const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;

if (garden && !reduced) {
  gsap.registerPlugin(ScrollTrigger);
  gsap.fromTo(
    garden,
    { yPercent: -9 },
    {
      yPercent: 9,
      ease: "none",
      scrollTrigger: { trigger: document.body, start: "top top", end: "bottom bottom", scrub: 0.55 },
    },
  );
}
