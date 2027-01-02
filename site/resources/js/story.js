/* أزهار فلوريستا — the home-page story (layout "stage" in data/scenes.json), from the external UI package "new UI".
   The pinned bouquet is a GSAP timeline scrubbed by the scroll (ScrollTrigger). Timings are the package's own:
   the pin lasts just over two screen heights on every device (PIN_SCREENS); the first glide from the entrance plays it and lands on «ما هي المناسبة؟».
   Reduced motion: no timeline, the static copy shows.
   The butterfly flies over the page with requestAnimationFrame and stays still under reduced motion.
   Rendered by resources/views/partials/story.blade.php. */
import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

gsap.registerPlugin(ScrollTrigger);

// How far the visitor scrolls to play the whole story, in screen heights: more is slower
const PIN_SCREENS = 2.2;

// «نختار الورد» and «نربط الباقة» (package times 32 to 75) take SLOW times the scroll of the rest of the story
const SLOW_FROM = 32, SLOW_TO = 75, SLOW = 2;
const at = t => t + (SLOW - 1) * Math.min(SLOW_TO - SLOW_FROM, Math.max(0, t - SLOW_FROM));
const span = (t, duration) => at(t + duration) - at(t);

const story = document.querySelector(".fl-story");

if (story) {
  const scene = story.querySelector(".fl-scene");
  const q = selector => Array.from(story.querySelectorAll(selector));
  const headerHeight = () => (document.getElementById("hdr") || {}).offsetHeight || 0;

  /* the header takes its light colours while the story is on screen */
  const updateHeader = () => {
    document.documentElement.classList.toggle("hdr-on-entrance", story.getBoundingClientRect().bottom > headerHeight() + 1);
  };
  addEventListener("scroll", updateHeader, { passive: true });
  updateHeader();

  const mm = gsap.matchMedia();
  mm.add(
    {
      desktop: "(min-width: 761px)",
      mobile: "(max-width: 760px)",
      motion: "(prefers-reduced-motion: no-preference)",
    },
    ctx => {
      if (!ctx.conditions.motion) return;
      const small = ctx.conditions.mobile;
      const tl = gsap.timeline({
        defaults: { ease: "none" },
        scrollTrigger: {
          id: "story",
          trigger: story,
          start: "top top",
          pin: scene,
          end: () => "+=" + innerHeight * PIN_SCREENS,
          scrub: 0.5,
          invalidateOnRefresh: true,
        },
      });
      const go = (selector, t, duration, vars) => tl.to(q(selector), { duration: span(t, duration), ...vars }, at(t));

      go(".fl-garden", 0, 26, { scale: 1.32, xPercent: -4, yPercent: -5 });
      go(".fl-garden", 26, 46, { scale: 1.08, xPercent: 4, yPercent: 3 });
      go(".fl-garden", 72, 28, { scale: 1.25, xPercent: -3, yPercent: -3 });
      go(".fl-hero", 0, 16, { scale: 1.12, yPercent: -3 });
      go(".fl-hero", 16, 10, { scale: 4.7, y: () => -innerHeight * 0.21, ease: "power2.in" });
      go(".fl-word", 10, 12, { scale: 1.2, opacity: 0 });
      go(".fl-macro", 24, 2, { opacity: 1, scale: 1.16 });
      go(".fl-hero", 26, 1, { opacity: 0 });
      go(".fl-macro", 29, 5, { opacity: 0, scale: 1.55 });
      go(".fl-composed", 32, 9, { opacity: 1, y: 0 });
      go(".fl-flowers", 32, 6, { opacity: 1, scale: 1 });

      q(".fl-stem").forEach((stem, i) => {
        const j = i - 3;
        tl.fromTo(
          stem,
          { rotation: j * 11, scale: 0.72, x: 0, y: 0 },
          {
            rotation: j * 2.1,
            scale: i % 2 ? 0.89 : 1,
            x: () => j * innerWidth * 0.123,
            y: () => Math.abs(j) * innerHeight * 0.033,
            duration: span(33 + i * 0.8, 13),
            ease: "power2.inOut",
          },
          at(33 + i * 0.8),
        ).to(
          stem,
          {
            x: 0,
            xPercent: -50,
            y: 0,
            width: () => Math.min(innerHeight * 0.46, innerWidth * 0.64) * 0.46,
            height: () => Math.min(innerHeight * 0.46, innerWidth * 0.64),
            bottom: () => innerHeight * (innerWidth / innerHeight < 0.71 ? 0.24 : 0.185),
            left: "50%",
            rotation: j * 12,
            scale: [0.93, 0.82, 1, 0.84, 1, 0.8, 0.91][i],
            duration: span(53 + i * 0.55, 8),
            ease: "power2.inOut",
          },
          at(53 + i * 0.55),
        );
      });

      go(".fl-composed", 53, 6, { opacity: 0, xPercent: -25 });
      go(".fl-bound", 57, 9, { opacity: 1, x: 0 });
      go(".fl-paper-back", 58, 5, { opacity: 1, y: 0, scale: 1, ease: "power2.out" });
      go(".fl-left-fold", 61, 5, { opacity: 1, rotationY: 0, rotation: 0, ease: "power2.out" });
      go(".fl-right-fold", 63, 5, { opacity: 1, rotationY: 0, rotation: 0, ease: "power2.out" });
      go(".fl-bow", 67, 3, { opacity: 1, scale: 1, ease: "back.out(1.25)" });
      go(".fl-bound", 73, 5, { opacity: 0, xPercent: 18 });
      go(".fl-cta", 73, 4, { autoAlpha: 0 });
      // the package carries the bouquet on to its shop section; here it simply settles away
      go(".fl-flowers", 75, 9, { opacity: 0, scale: 0.6, yPercent: -18 });
      go(".fl-scene", 76, 10, { autoAlpha: 0 });

      q(".fl-petal").forEach((petal, i) => {
        tl.to(
          petal,
          { xPercent: 90 * Math.sin(i), y: () => innerHeight * ((i % 3) + 1) * 0.22, rotation: 200 + i * 35, duration: span(0, 25) },
          0,
        )
          .fromTo(
            petal,
            { x: () => -innerWidth * 1.2, y: () => innerHeight * (0.3 - ((i * 7) % 10) / 12) },
            { x: () => innerWidth * 1.1, y: () => innerHeight * 0.34, immediateRender: false, rotation: 620, duration: span(25 + i * 0.44, 22) },
            at(25 + i * 0.44),
          )
          .fromTo(
            petal,
            { x: () => -innerWidth * 1.15, y: 0 },
            { x: () => innerWidth * 1.15, y: () => innerHeight * Math.cos(i) * 0.42, immediateRender: false, rotation: 990, duration: span(53 + i * 0.35, 20) },
            at(53 + i * 0.35),
          );
      });

      return undefined;
    },
    story,
  );

  addEventListener("load", () => ScrollTrigger.refresh());

  /* the butterfly */
  const insect = story.querySelector(".fl-butterfly");
  const reduce = matchMedia("(prefers-reduced-motion: reduce)");
  if (insect) {
    let frame = 0, elapsed = 0, last = performance.now(), offset = 0;
    const fly = now => {
      const dt = Math.min(50, now - last) / 1000;
      last = now;
      if (!document.querySelector("dialog[open]")) {
        elapsed += dt;
        offset += (scrollY / innerHeight - offset) * (1 - Math.exp(-dt * 3));
        const a = elapsed * 0.34 + offset * 1.18 + 0.9;
        const x = 0.5 + 0.39 * Math.sin(a) + 0.036 * Math.sin(5 * a);
        const y = 0.51 + 0.26 * Math.sin(2 * a + 2.9) + 0.075 * Math.sin(5 * a) + 0.018 * Math.cos(elapsed * 3.8);
        const dx = (0.39 * Math.cos(a) + 0.18 * Math.cos(5 * a)) * innerWidth;
        const dy = (0.52 * Math.cos(2 * a + 2.9) + 0.375 * Math.cos(5 * a)) * innerHeight;
        const heading = Math.atan2(dy, dx) + Math.PI / 2;
        insect.style.transform =
          "translate3d(" + x * innerWidth + "px," + y * innerHeight + "px,0) translate(-50%,-50%) rotate(" + heading +
          "rad) scale(" + (1 + 0.18 * Math.sin(3 * a)) + ")";
      }
      frame = requestAnimationFrame(fly);
    };
    const start = () => {
      cancelAnimationFrame(frame);
      if (!reduce.matches) frame = requestAnimationFrame(fly);
    };
    start();
    reduce.addEventListener("change", start);
  }
}
