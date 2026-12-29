/* أزهار فلوريستا storefront — home page (Baianati).
   Ported from the approved prototype (prototype/home-entrance.js, home-collections.js, home-discover.js):
   - the entrance: the first downward wheel, swipe or key glides to the first section; scrolling back up re-arms it;
     a few falling petals; a gentle parallax (GSAP ScrollTrigger). Reduced motion: no petals or parallax, and the
     glide jumps.
   - product rows that scroll sideways with arrows on larger screens;
   - the «شاركنا رأيك» sheet (Livewire ReviewForm).
   The sections themselves are server-rendered (resources/views/pages/home.blade.php). */
import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { $, $$, reduced, openSheet, onCart } from "./shop.js";
import "./story.js";

gsap.registerPlugin(ScrollTrigger);

// The entrance (the story «.fl-story» in story.js) glides to «ما هي المناسبة؟» on the first down-scroll
const ent = $("#entrance");
const hdrH = () => ($("#hdr") || {}).offsetHeight || 0;

/* ---------- the glide: entrance → the next section ---------- */
// How long the glide takes: long enough to see the bouquet being built on the way
const GLIDE_MS = 8000;
if (ent) {
  // the glide lands on «ما هي المناسبة؟» (#occasions); on the section after it, «أصناف», when there are no occasions
  const next = () => { const occasions = $("#occasions"); if (occasions && !occasions.hidden) return occasions; let el = ent.nextElementSibling; while (el && (el.hidden || el.tagName !== "SECTION")) el = el.nextElementSibling; return el; };
  const target = () => { const n = next(); return n ? Math.round(n.getBoundingClientRect().top + scrollY - hdrH()) : 0; };
  const onEntrance = () => scrollY < target() - 4;
  // a soft start and stop with an even middle, so no part of the story rushes past
  const RAMP = 0.15;
  const rise = x => (x * x) / (2 * RAMP * (1 - RAMP));
  const ease = x => (x < RAMP ? rise(x) : x > 1 - RAMP ? 1 - rise(1 - x) : (x - RAMP / 2) / (1 - RAMP));
  let gliding = false, quietUntil = 0, quietEnd = 0;
  // turning back up during the glide hands the page back to the visitor
  const stopGlide = () => { gliding = false; };
  function glide() {
    if (gliding || !next()) return;
    const from = scrollY, to = target();
    if (reduced) { scrollTo({ top: to, behavior: "instant" }); return; }
    gliding = true;
    // shorter when the glide starts part of the way down
    const dur = Math.max(1200, GLIDE_MS * Math.min(1, (to - from) / to)), t0 = performance.now();
    const step = now => {
      if (!gliding) return;
      const k = Math.min(1, Math.max(0, (now - t0) / dur));
      scrollTo({ top: from + (to - from) * ease(k), behavior: "instant" });
      if (k < 1) requestAnimationFrame(step); else { gliding = false; quietUntil = performance.now() + 450; quietEnd = quietUntil + 900; }
    };
    requestAnimationFrame(step);
  }
  const busy = () => !!document.querySelector("dialog[open]");
  // Wheel and trackpad: the first downward turn on the entrance glides; the trackpad's leftover momentum is absorbed
  addEventListener("wheel", e => {
    if (e.ctrlKey || busy() || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
    if (gliding && e.deltaY < 0) { stopGlide(); return; }
    const now = performance.now();
    if (gliding || (now < quietUntil && e.deltaY > 0)) {
      e.preventDefault();
      // a wheel that is still turning after the landing must not run past the section; at most quietEnd
      if (!gliding) quietUntil = Math.min(quietEnd, Math.max(quietUntil, now + 200));
      return;
    }
    if (e.deltaY > 0 && onEntrance()) { e.preventDefault(); glide(); }
  }, { passive: false });
  // Touch: a swipe up that starts on the entrance glides
  let y0 = 0, x0 = 0, armed = false;
  addEventListener("touchstart", e => { const p = e.touches[0]; y0 = p.clientY; x0 = p.clientX; armed = !busy() && onEntrance(); }, { passive: true });
  addEventListener("touchmove", e => {
    const p = e.touches[0], dy = y0 - p.clientY, dx = Math.abs(p.clientX - x0);
    if (gliding && dy < -8) { stopGlide(); return; }
    if (gliding) { e.preventDefault(); return; }
    if (!armed) return;
    if (dy > 8 && dy > dx) { armed = false; e.preventDefault(); glide(); }
    else if (dy < -8 || dx > 12) armed = false;
  }, { passive: false });
  // Keyboard: down arrow, Page Down, space
  addEventListener("keydown", e => {
    if (busy() || e.altKey || e.ctrlKey || e.metaKey || e.target.closest("input,textarea,select,[contenteditable],button,a,dialog")) return;
    if (gliding && ["ArrowUp", "PageUp", "Home", "Escape"].includes(e.key)) { stopGlide(); return; }
    if ((e.key === "ArrowDown" || e.key === "PageDown" || (e.key === " " && !e.shiftKey)) && onEntrance()) { e.preventDefault(); glide(); }
  });
  $("#enCue")?.addEventListener("click", e => { e.preventDefault(); glide(); });

  /* header colours over the entrance, the cue, and a gentle parallax */
  const cue = $("#enCue");
  const onScroll = () => {
    document.documentElement.classList.toggle("hdr-on-entrance", ent.getBoundingClientRect().bottom > hdrH() + 1);
    cue?.classList.toggle("gone", scrollY > 40);
  };
  addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  if (!reduced) {
    gsap.to(".en-inner", { y: 70, opacity: 0.35, ease: "none", scrollTrigger: { trigger: ent, start: "top top", end: "bottom top", scrub: true } });
  }

  /* a few petals drift down while the entrance is on screen */
  const field = $(".petal-field", ent);
  if (!reduced && field) {
    field.innerHTML = Array.from({ length: 7 }, (_, i) =>
      `<i style="--x:${(i * 14 + 6) % 100}%;--s:${0.6 + (i % 3) * 0.25};--t:${11 + (i % 4) * 3}s;--dl:-${i * 2.3}s;--r:${(i % 2 ? 1 : -1) * (120 + i * 25)}deg"></i>`).join("");
    new IntersectionObserver(es => ent.classList.toggle("petals-on", es[0].isIntersecting), { threshold: 0 }).observe(ent);
  }
}

/* ---------- product rows: arrows on larger screens when the row overflows ---------- */
$$(".pc-rail").forEach(r => {
  const w = r.parentElement, prev = $(".prev", w), next = $(".next", w);
  if (!prev || !next) return;
  const rtl = getComputedStyle(r).direction === "rtl";
  const upd = () => {
    const max = r.scrollWidth - r.clientWidth, x = Math.abs(r.scrollLeft);
    prev.hidden = max < 4 || x < 4; next.hidden = max < 4 || x > max - 4;
  };
  const by = dir => r.scrollBy({ left: (rtl ? -1 : 1) * dir * r.clientWidth * 0.85, behavior: reduced ? "auto" : "smooth" });
  prev.onclick = () => by(-1); next.onclick = () => by(1);
  r.addEventListener("scroll", upd, { passive: true });
  new ResizeObserver(upd).observe(r);
  upd();
});

/* ---------- «شاركنا رأيك» ---------- */
$("#rvAdd")?.addEventListener("click", () => openSheet("#reviewSheet"));

/* ---------- the cart badge gives a small bounce when something is added ---------- */
onCart(() => { if (!reduced) gsap.fromTo(".bag-count", { scale: 1 }, { scale: 1.25, duration: 0.15, yoyo: true, repeat: 1, ease: "back.out(3)" }); });
