/* أزهار فلوريستا prototype — home page main image slider (Baianati; Step 4g carousel, Step 4h slider).
   Large slides that cross-fade with a slow zoom (Ken Burns), arrows, dots, swipe and keyboard; auto-advances every
   6 s, paused on hover, touch, focus, a hidden tab and reduced motion (then no zoom and no auto-advance).
   Slides: the banners the owner published in "Homepage Management" (home-media.js), in the owner's order (the first
   one shows first). Until the owner adds any, real shop photos from the story with the story's own texts. */
(() => {
  "use strict";
  const H = window.FLHome;
  const { $, esc, t } = FL;
  FL.strings({
    ar: { bn_label: "صور مميّزة", bn_prev: "السابق", bn_next: "التالي", bn_go: "الصورة", bn_menu: "تصفّح الأصناف", bn_book: "احجز موعداً" },
    en: { bn_label: "Featured images", bn_prev: "Previous", bn_next: "Next", bn_go: "Slide", bn_menu: "Browse categories", bn_book: "Book an appointment" }
  });
  // Shop photos and texts already approved in the story (data/scenes.json), used until the owner uploads slides
  const DEFAULT_SLIDES = [
    { src: "img/scene/flower-wall.jpg", title_ar: "ورود طازجة يومياً", title_en: "Fresh flowers every day", text_ar: "نختار الورد كل صباح لتبقى باقتك نضرة وتدوم أطول.", text_en: "We pick the flowers every morning so your bouquet stays fresh and lasts longer.", href: "menu.html" },
    { src: "img/scene/car-3106.jpg", title_ar: "زينة سيارة العروس", title_en: "Bridal car decoration", text_ar: "من سحبة جوري وبيبي بريث ناعمة، لحد زينة كاملة بالورد من مقدمة السيارة لمؤخرتها.", text_en: "From a soft line of roses and baby's breath to a full floral dress from bonnet to boot.", href: "menu.html#cat-142", book: true },
    { src: "img/scene/bridal-3024.jpg", title_ar: "مسكة عروس", title_en: "Bridal bouquets", text_ar: "", text_en: "", href: "menu.html#cat-140" },
    { src: "img/scene/straw-basket.jpg", title_ar: "اطلب على طريقتك", title_en: "Order your way", text_ar: "توصيل داخل إربد، أو استلام من المحل.", text_en: "Delivery in Irbid, or pickup from the shop.", href: "menu.html" }
  ];
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const pick = (r, k) => (FL.lang === "en" && r[k + "_en"]) || r[k + "_ar"] || "";
  let items = [], idx = 0, timer = 0, paused = false;

  function render() {
    const sec = $("#banners");
    sec.hidden = !items.length;
    if (!items.length) return;
    sec.setAttribute("aria-label", t("bn_label"));
    $("#bnTrack").innerHTML = items.map((r, i) => {
      const title = pick(r, "title"), text = pick(r, "text");
      return `<li class="bn-slide${i === idx ? " on" : ""}" aria-roledescription="slide" aria-label="${i + 1} / ${items.length}" ${i === idx ? "" : 'aria-hidden="true"'}>
        <img src="${r.image ? H.src(r.image) : r.src}" alt="${esc(title)}" ${i ? 'loading="lazy"' : 'fetchpriority="high"'} decoding="async">
        ${title || text ? `<div class="bn-cap">${title ? `<h3>${esc(title)}</h3>` : ""}${text ? `<p>${esc(text)}</p>` : ""}
          <span class="bn-btns"><a class="btn primary sm" href="${r.href || "menu.html"}" tabindex="${i === idx ? 0 : -1}">${t("bn_menu")}</a>${r.book ? `<a class="btn outline sm light" href="menu.html#cat-142" tabindex="${i === idx ? 0 : -1}">${t("bn_book")}</a>` : ""}</span></div>` : ""}
      </li>`;
    }).join("");
    const many = items.length > 1;
    $("#bnPrev").hidden = $("#bnNext").hidden = $("#bnDots").hidden = !many;
    $("#bnPrev").setAttribute("aria-label", t("bn_prev")); $("#bnNext").setAttribute("aria-label", t("bn_next"));
    $("#bnDots").innerHTML = items.map((_, i) => `<button type="button" data-dot="${i}" aria-label="${t("bn_go")} ${i + 1}" aria-current="${i === idx}"><i></i></button>`).join("");
    restart();
  }
  function go(i) {
    if (items.length < 2) return;
    idx = (i + items.length) % items.length;
    [...$("#bnTrack").children].forEach((s, k) => {
      const on = k === idx;
      s.classList.toggle("on", on);
      if (on) s.removeAttribute("aria-hidden"); else s.setAttribute("aria-hidden", "true");
      s.querySelectorAll("a").forEach(a => { a.tabIndex = on ? 0 : -1; });
    });
    [...$("#bnDots").children].forEach((d, k) => d.setAttribute("aria-current", k === idx ? "true" : "false"));
    restart();
  }
  // The active dot fills over the slide's time (CSS animation restarts with the class)
  function restart() {
    clearInterval(timer);
    const dots = $("#bnDots"); dots.classList.remove("run"); void dots.offsetWidth;
    if (reduced || items.length < 2) return;
    dots.classList.add("run");
    timer = setInterval(() => { if (!paused && !document.hidden) go(idx + 1); }, 6000);
  }
  const dir = () => (document.dir === "rtl" ? -1 : 1);
  $("#bnPrev").addEventListener("click", () => go(idx - 1));
  $("#bnNext").addEventListener("click", () => go(idx + 1));
  $("#bnDots").addEventListener("click", e => { const d = e.target.closest("[data-dot]"); if (d) go(+d.dataset.dot); });
  const sec = $("#banners");
  ["mouseenter", "focusin"].forEach(ev => sec.addEventListener(ev, () => { paused = true; sec.classList.add("paused"); }));
  ["mouseleave", "focusout"].forEach(ev => sec.addEventListener(ev, () => { paused = false; sec.classList.remove("paused"); }));
  sec.addEventListener("keydown", e => { if (e.key === "ArrowLeft") go(idx - dir()); if (e.key === "ArrowRight") go(idx + dir()); });
  // Swipe: a sideways drag of 40 px or more changes the slide (RTL-aware); vertical scrolling is left alone
  let sx = 0, sy = 0, swiping = false;
  sec.addEventListener("touchstart", e => { const p = e.touches[0]; sx = p.clientX; sy = p.clientY; swiping = true; paused = true; }, { passive: true });
  sec.addEventListener("touchend", e => {
    paused = false; if (!swiping) return; swiping = false;
    const p = e.changedTouches[0], dx = p.clientX - sx, dy = p.clientY - sy;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) go(idx + (dx < 0 ? 1 : -1) * dir());
  }, { passive: true });

  async function load() {
    let own = [];
    try { own = await H.banners(); } catch (e) { console.error("Home slides could not be read", e); }
    items = own.length ? own : DEFAULT_SLIDES;
    idx = Math.min(idx, items.length - 1);
    render();
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  }
  H.onChange(load);
  FL.onLang(render);
  load();
})();
