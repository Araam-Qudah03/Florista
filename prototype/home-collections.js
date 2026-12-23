/* أزهار فلوريستا prototype — homepage product sections (Baianati, Step 4q).
   After «أصناف»: «مختارات فلوريستا» (the products the owner picks in Homepage Management; until the owner picks any,
   the first available product of each category), then «مجموعاتنا»: one row per category with up to 8 of its
   products and «عرض الكل». Cards use the categories page's product card (photo, name, price) plus one clear action:
   «احجز موعداً» for Car Decoration / Opening Stands (booking page), «أضف للسلة» for everything else (the item sheet,
   which handles options). Rows scroll sideways with snap; arrows on larger screens. Data: catalogue + home-config.js. */
(() => {
  "use strict";
  const { D, P, $, $$, esc, t, nm, priceHTML } = FL;
  if (!$("#featured")) return;
  FL.strings({
    ar: { ft_eyebrow: "مختارات", ft_h: "مختارات فلوريستا", ft_sub: "تنسيقات اختارها المحل لك",
      cl_eyebrow: "تسوّق", cl_h: "مجموعاتنا", cl_sub: "تنسيقات من كل صنف، تصفّحها واطلب مباشرة.",
      pc_add: "أضف للسلة", pc_book: "احجز موعداً", pc_all: n => `عرض الكل (${n})`, pc_prev: "السابق", pc_next: "التالي" },
    en: { ft_eyebrow: "Picks", ft_h: "Florista picks", ft_sub: "Arrangements picked by the shop",
      cl_eyebrow: "Shop", cl_h: "Our collections", cl_sub: "Arrangements from every category: browse and order right away.",
      pc_add: "Add to cart", pc_book: "Book an appointment", pc_all: n => `View all (${n})`, pc_prev: "Previous", pc_next: "Next" }
  });
  const tr = (k, ...a) => { const s = t(k); return typeof s === "function" ? s(...a) : s; };
  const BOOK = [142, 146];
  const cats = [...D.categories].sort((a, b) => (a.sort ?? 0) - (b.sort ?? 0));
  const items = c => D.products.filter(p => p.cat === c.id && p.available);
  let picks = [];

  const card = p => `
    <article class="row pc" data-id="${p.id}">
      <button class="row-open" data-pc-open="${p.id}" aria-label="${esc(nm(p))}"></button>
      <div class="row-img"><img src="${p.img}" alt="" loading="lazy" decoding="async" width="220" height="340"></div>
      <div class="row-body">
        <h3>${esc(nm(p))}</h3>
        <span class="row-price">${priceHTML(p)}</span>
        ${BOOK.includes(p.cat) ? `<a class="pc-cta" href="booking.html?item=${p.id}">${t("pc_book")}</a>` : `<button class="pc-cta" type="button" data-pc-open="${p.id}">${t("pc_add")}</button>`}
      </div>
    </article>`;
  const rail = (list, label) => `<div class="pc-rail-wrap">
      <button class="pc-arrow prev" type="button" aria-label="${t("pc_prev")}" hidden></button>
      <div class="pc-rail" role="list" aria-label="${esc(label)}">${list.map(card).join("")}</div>
      <button class="pc-arrow next" type="button" aria-label="${t("pc_next")}" hidden></button></div>`;

  function featuredList() {
    const chosen = picks.map(id => P[id]).filter(p => p && p.available);
    return chosen.length ? chosen : cats.map(c => items(c)[0]).filter(Boolean);
  }
  function render() {
    const fl = featuredList();
    $("#featured").innerHTML = `<div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">${t("ft_eyebrow")}</p><h2 class="d-m" id="ftTitle">${t("ft_h")}</h2><p class="muted hs-sub">${t("ft_sub")}</p></div>
      ${rail(fl, t("ft_h"))}</div>`;
    // Step 4s: «مجموعاتنا» is no longer on the homepage; it is drawn only where a #collections section exists
    if ($("#collections")) $("#collections").innerHTML = `<div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">${t("cl_eyebrow")}</p><h2 class="d-m" id="clTitle">${t("cl_h")}</h2><p class="muted hs-sub">${t("cl_sub")}</p></div>
      ${cats.map(c => { const list = items(c); return list.length ? `<section class="coll" aria-labelledby="coll${c.id}">
        <div class="coll-h"><h3 id="coll${c.id}">${esc(nm(c))}</h3><a class="coll-all" href="menu.html#cat-${c.id}">${tr("pc_all", list.length)} <span aria-hidden="true">‹</span></a></div>
        ${rail(list.slice(0, 8), nm(c))}</section>` : ""; }).join("")}</div>`;
    $$("#featured .pc-rail, #collections .pc-rail").forEach(arrows);
  }

  /* arrows: shown on larger screens when the row overflows; scroll by about one screen of cards */
  function arrows(r) {
    const w = r.parentElement, prev = $(".prev", w), next = $(".next", w);
    if (!prev || !next || r.dataset.arrows) return;
    r.dataset.arrows = "1";
    const rtl = getComputedStyle(r).direction === "rtl";
    const upd = () => {
      const max = r.scrollWidth - r.clientWidth, x = Math.abs(r.scrollLeft);
      prev.hidden = max < 4 || x < 4; next.hidden = max < 4 || x > max - 4;
    };
    const by = dir => r.scrollBy({ left: (rtl ? -1 : 1) * dir * r.clientWidth * .85, behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
    prev.onclick = () => by(-1); next.onclick = () => by(1);
    r.addEventListener("scroll", upd, { passive: true });
    new ResizeObserver(upd).observe(r);
    upd();
  }
  FL.railArrows = arrows;   // Step 4r: the best-sellers row (home-discover.js) uses the same arrows
  document.addEventListener("click", e => { const b = e.target.closest("[data-pc-open]"); if (b) FL.openItem(+b.dataset.pcOpen); });

  async function load() {
    try { picks = window.FLHomeCfg ? (await FLHomeCfg.published()).featured || [] : []; } catch { picks = []; }
    render();
  }
  window.FLHomeCfg && FLHomeCfg.onChange(load);
  FL.onLang(render);
  load();
})();
