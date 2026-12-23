/* أزهار فلوريستا prototype — homepage entrance and the glide to «أصناف» (Baianati, Step 4j).
   The first screen: large bouquet photos that cross-fade with a slow zoom, the welcome text and buttons of the first
   story scene (scenes.json, drawn by app.js into #enText), a few falling petals. Photos: the owner's main image and
   published images (Homepage Management) when there are any, otherwise five of the shop's own bouquet photos, each
   leading to its real category.
   Scrolling: while the visitor is on the entrance, the first downward wheel, swipe or key glides the page to the
   «أصناف» section (#cats); after that the page scrolls normally. Scrolling back up to the entrance re-arms it.
   Reduced motion: no autoplay, zoom, petals or parallax; the guide to «أصناف» jumps instead of gliding. */
(() => {
  "use strict";
  const H = window.FLHome;
  const { D, $, $$, esc, t, nm } = FL;
  FL.strings({
    ar: { en_cue: "انزل للتصفّح", en_label: "صور من أعمالنا", en_go: "الصورة", cats_eyebrow: "تسوّق", cats_h: "أصناف", cats_sub: "اختر الصنف لتشاهد كل منتجاته.", cats_all: "تصفّح كل الأصناف" },
    en: { en_cue: "Scroll to browse", en_label: "Photos of our work", en_go: "Photo", cats_eyebrow: "Shop", cats_h: "Categories", cats_sub: "Pick a category to see all its products.", cats_all: "Browse all categories" }
  });
  const ent = $("#entrance"), cats = $("#cats");
  // Step 4r: the glide lands on the first section after the entrance («ما هي المناسبة؟» now; «أصناف» before)
  const next = () => { let el = ent.nextElementSibling; while (el && (el.hidden || el.tagName !== "SECTION")) el = el.nextElementSibling; return el || cats; };
  if (!ent || !cats) return;
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const catOf = Object.fromEntries(D.categories.map(c => [c.id, c]));
  // The shop's own bouquet photos (assets/categories, web copies in img/entrance) with the category each shows
  const DEFAULTS = [
    { name: "red-roses", cat: 144 }, { name: "flower-boxes", cat: 139 }, { name: "flower-vases", cat: 143 },
    { name: "bridal-bouquets", cat: 140 }, { name: "straw-baskets", cat: 141 }
  ].filter(x => catOf[x.cat]).map(x => ({ src: `img/entrance/${x.name}.webp`, bg: `img/entrance/${x.name}-bg.webp`, cat: x.cat }));
  let slides = [], idx = 0, timer = 0;

  /* ---------- photos ---------- */
  async function load() {
    let own = [];
    try { own = (await H.all()).filter(r => r.published).sort((a, b) => (b.hero ? 1 : 0) - (a.hero ? 1 : 0)); } catch {}
    slides = own.length ? own.map(r => { const src = H.src(r.image); return { src, bg: src, title_ar: r.title_ar, title_en: r.title_en }; }) : DEFAULTS;
    idx = Math.min(idx, slides.length - 1);
    render();
  }
  const pick = (r, k) => (FL.lang === "en" && r[k + "_en"]) || r[k + "_ar"] || "";
  function chip(r) {
    if (r.cat) return `<a class="en-chip" href="menu.html#cat-${r.cat}">${esc(nm(catOf[r.cat]))} <span aria-hidden="true">‹</span></a>`;
    const ti = pick(r, "title");
    return ti ? `<span class="en-chip">${esc(ti)}</span>` : "";
  }
  function render() {
    $("#enBg").innerHTML = slides.map((r, i) => `<img src="${r.bg}" alt="" class="${i === idx ? "on" : ""}" decoding="async">`).join("");
    $("#enSlides").innerHTML = slides.map((r, i) => `<figure class="en-slide${i === idx ? " on" : ""}" aria-roledescription="slide" aria-label="${i + 1} / ${slides.length}" ${i === idx ? "" : 'aria-hidden="true"'}>
      <img src="${r.src}" alt="${r.cat ? esc(nm(catOf[r.cat])) : esc(pick(r, "title"))}" ${i ? 'loading="lazy"' : 'fetchpriority="high"'} decoding="async" width="1008" height="1560">${chip(r)}</figure>`).join("");
    $("#enDots").hidden = slides.length < 2;
    $("#enDots").innerHTML = slides.map((_, i) => `<button type="button" aria-label="${t("en_go")} ${i + 1}" ${i === idx ? 'aria-current="true"' : ""}><i></i></button>`).join("");
    $("#enDots").classList.remove("run"); void $("#enDots").offsetWidth;
    restart();
  }
  function go(n) {
    if (!slides.length) return;
    idx = (n + slides.length) % slides.length;
    $$("#enSlides .en-slide").forEach((s, i) => { const on = i === idx; s.classList.toggle("on", on); if (on) s.removeAttribute("aria-hidden"); else s.setAttribute("aria-hidden", "true"); });
    $$("#enBg img").forEach((s, i) => s.classList.toggle("on", i === idx));
    $$("#enDots button").forEach((b, i) => { if (i === idx) b.setAttribute("aria-current", "true"); else b.removeAttribute("aria-current"); });
    const dots = $("#enDots"); dots.classList.remove("run"); void dots.offsetWidth;
    restart();
  }
  // 6.5 s a photo; stops while the entrance is off screen, the tab is hidden, or the visitor points at the photo
  let visible = true, hover = false;
  function restart() {
    clearInterval(timer);
    const run = !reduced && slides.length > 1 && visible && !hover;
    $("#enDots").classList.toggle("run", run);
    if (run) timer = setInterval(() => { if (!document.hidden) go(idx + 1); }, 6500);
  }
  $("#enDots").addEventListener("click", e => { const b = e.target.closest("button"); if (b) go([...b.parentElement.children].indexOf(b)); });
  const frame = $(".en-frame");
  frame.addEventListener("mouseenter", () => { hover = true; restart(); });
  frame.addEventListener("mouseleave", () => { hover = false; restart(); });
  new IntersectionObserver(es => { visible = es[0].isIntersecting; restart(); }).observe(ent);

  /* ---------- «أصناف»: the real categories as the original category photo cards (.occ), as on the categories page ---------- */
  const countText = n => FL.lang !== "ar" ? `${n} ${n === 1 ? "item" : "items"}` : n === 1 ? "منتج واحد" : n === 2 ? "منتجان" : n <= 10 ? `${n} منتجات` : `${n} منتجاً`;
  function renderCats() {
    $("[data-c=eyebrow]", cats).textContent = t("cats_eyebrow");
    $("[data-c=title]", cats).textContent = t("cats_h");
    $("[data-c=sub]", cats).textContent = t("cats_sub");
    $("[data-c=all]", cats).textContent = t("cats_all");
    $("#catsGrid").innerHTML = [...D.categories].sort((a, b) => a.sort - b.sort).map((c, i) => {
      const n = D.products.filter(p => p.cat === c.id && p.available).length;
      return n ? `<a class="occ" href="menu.html#cat-${c.id}"><img src="${c.tile || c.img}" alt="" loading="lazy" decoding="async" width="330" height="440"><span>${esc(nm(c))}</span></a>` : "";
    }).join("");
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  }

  /* ---------- the glide: entrance → «أصناف» ---------- */
  const hdrH = () => ($("#hdr") || {}).offsetHeight || 0;
  const target = () => Math.round(next().getBoundingClientRect().top + scrollY - hdrH());
  const onEntrance = () => scrollY < target() - 4;
  const ease = x => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
  let gliding = false, quietUntil = 0;
  function glide() {
    if (gliding) return;
    const from = scrollY, to = target();
    if (reduced) { scrollTo({ top: to, behavior: "instant" }); return; }
    gliding = true;
    const dur = Math.min(1300, Math.max(800, Math.abs(to - from) * 0.9)), t0 = performance.now();
    const step = now => {
      const k = Math.min(1, (now - t0) / dur);
      scrollTo({ top: from + (to - from) * ease(k), behavior: "instant" });
      if (k < 1) requestAnimationFrame(step); else { gliding = false; quietUntil = performance.now() + 450; }
    };
    requestAnimationFrame(step);
  }
  const busy = () => !!document.querySelector("dialog[open]");
  // Wheel and trackpad: the first downward turn on the entrance glides; the trackpad's leftover momentum is absorbed
  addEventListener("wheel", e => {
    if (e.ctrlKey || busy() || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
    if (gliding || (performance.now() < quietUntil && e.deltaY > 0)) { e.preventDefault(); return; }
    if (e.deltaY > 0 && onEntrance()) { e.preventDefault(); glide(); }
  }, { passive: false });
  // Touch: a swipe up (page moves down) that starts on the entrance glides
  let y0 = 0, x0 = 0, armed = false;
  addEventListener("touchstart", e => { const p = e.touches[0]; y0 = p.clientY; x0 = p.clientX; armed = !busy() && onEntrance(); }, { passive: true });
  addEventListener("touchmove", e => {
    if (gliding) { e.preventDefault(); return; }
    if (!armed) return;
    const p = e.touches[0], dy = y0 - p.clientY, dx = Math.abs(p.clientX - x0);
    if (dy > 8 && dy > dx) { armed = false; e.preventDefault(); glide(); }
    else if (dy < -8 || dx > 12) armed = false;
  }, { passive: false });
  // Keyboard: down arrow, Page Down, space
  addEventListener("keydown", e => {
    if (busy() || e.altKey || e.ctrlKey || e.metaKey || e.target.closest("input,textarea,select,[contenteditable],button,a,dialog")) return;
    if ((e.key === "ArrowDown" || e.key === "PageDown" || (e.key === " " && !e.shiftKey)) && onEntrance()) { e.preventDefault(); glide(); }
  });
  // The cue and the welcome's «تصفّح الأصناف» button glide too (before app.js would open the categories page)
  ent.addEventListener("click", e => {
    const b = e.target.closest("#enCue, [data-act=menu]:not([data-cat]), [data-act=menu][data-cat='']");
    if (!b) return;
    e.preventDefault(); e.stopPropagation(); glide();
  });

  /* ---------- while scrolling: header colours over the photo, a gentle parallax ---------- */
  let raf = 0;
  const inner = $(".en-inner");
  function onScroll() {
    raf = 0;
    const h = ent.offsetHeight, y = scrollY;
    document.documentElement.classList.toggle("hdr-on-entrance", ent.getBoundingClientRect().bottom > hdrH() + 1);
    $("#enCue").classList.toggle("gone", y > 40);
    if (reduced || y > h) return;
    const p = Math.min(1, y / h);
    inner.style.transform = `translate3d(0,${p * 70}px,0)`;
    inner.style.opacity = String(1 - p * 0.65);
  }
  addEventListener("scroll", () => { if (!raf) raf = requestAnimationFrame(onScroll); }, { passive: true });
  addEventListener("resize", () => { if (!raf) raf = requestAnimationFrame(onScroll); });

  // A few petals drift down over the entrance while it is on screen (the same petals as before; Step 4l moved them here
  // from home-sections.js, which the homepage no longer loads)
  function petals() {
    const f = $(".petal-field", ent);
    if (reduced || !f) return;
    if (!f.childElementCount) f.innerHTML = Array.from({ length: 7 }, (_, i) =>
      `<i style="--x:${(i * 14 + 6) % 100}%;--s:${0.6 + (i % 3) * 0.25};--t:${11 + (i % 4) * 3}s;--dl:-${i * 2.3}s;--r:${(i % 2 ? 1 : -1) * (120 + i * 25)}deg"></i>`).join("");
    new IntersectionObserver(es => ent.classList.toggle("petals-on", es[0].isIntersecting), { threshold: 0 }).observe(ent);
  }
  petals();

  $("#enCue").textContent = t("en_cue");
  ent.setAttribute("aria-label", t("en_label"));
  FL.onLang(() => { $("#enCue").textContent = t("en_cue"); ent.setAttribute("aria-label", t("en_label")); render(); renderCats(); });
  if (H) H.onChange(load);
  renderCats();
  load();
  onScroll();
})();
