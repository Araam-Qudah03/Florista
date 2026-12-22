/* أزهار فلوريستا prototype — homepage sections (Baianati, Step 4h).
   Renders the sections after the story from the owner's settings (home-config.js): featured bouquets, shop by
   occasion, best sellers, the moving photo strip, customer reviews and "why Florista", and applies the owner's order,
   visibility and titles to every section (the slider and the bouquet gallery draw themselves). index.html?preview=1
   shows the unpublished draft. Motion (all off with reduced motion): fade-in as sections enter, a slowly moving photo
   strip, a few falling petals in two sections while they are on screen, gentle hover on cards. */
(() => {
  "use strict";
  const C = window.FLHomeCfg, S = window.FLShowcase;
  const { D, P, $, $$, esc, t, nm, qs, priceHTML } = FL;
  FL.strings({
    ar: {
      hs_eb_featured: "مختارات", hs_prev: "معاينة: هذه التغييرات غير منشورة بعد، ولا يراها الزبائن.", hs_back: "العودة إلى لوحة المحل",
      rv_add: "شاركنا رأيك", rv_first: "شاركنا رأيك بتنسيقاتنا، وسيظهر بعد مراجعة المحل.", rv_title: "رأيك يهمّنا",
      rv_name: "اسمك", rv_rating: "تقييمك", rv_text: "رأيك", rv_send: "إرسال", rv_thanks: "شكراً لك! سيظهر رأيك بعد مراجعة المحل.",
      rv_err: "اكتب اسمك ورأيك (10 أحرف على الأقل).", rv_stars: n => `${n} من 5`,
      oc_graduation: "تخرّج", oc_wedding: "أعراس", oc_newborn: "مواليد", oc_opening: "افتتاح", oc_birthday: "أعياد ميلاد", oc_anniversary: "ذكرى سنوية"
    },
    en: {
      hs_eb_featured: "Picks", hs_prev: "Preview: these changes are not published yet; customers do not see them.", hs_back: "Back to the dashboard",
      rv_add: "Share your opinion", rv_first: "Tell us what you think of our arrangements; it appears after the shop reviews it.", rv_title: "Your opinion matters",
      rv_name: "Your name", rv_rating: "Your rating", rv_text: "Your review", rv_send: "Send", rv_thanks: "Thank you! Your review appears after the shop approves it.",
      rv_err: "Enter your name and your review (at least 10 characters).", rv_stars: n => `${n} of 5`,
      oc_graduation: "Graduation", oc_wedding: "Weddings", oc_newborn: "Newborns", oc_opening: "Openings", oc_birthday: "Birthdays", oc_anniversary: "Anniversaries"
    }
  });
  const tr = (k, ...a) => { const s = t(k); return typeof s === "function" ? s(...a) : s; };
  const preview = qs.get("preview") === "1";
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const catOf = Object.fromEntries(D.categories.map(c => [c.id, c]));
  // Occasions lead to existing categories (no new categories): placement decided in Step 4h, see BRIEF §8.9
  const OCCASIONS = [
    { k: "graduation", cat: 138 }, { k: "wedding", cat: 140 }, { k: "newborn", cat: 145 },
    { k: "opening", cat: 146 }, { k: "birthday", cat: 139 }, { k: "anniversary", cat: 144 }
  ].filter(o => catOf[o.cat]);
  let cfg = null, reviews = [];
  const txt = (key, f) => { const v = (cfg.texts[key] || {}); return (FL.lang === "en" && v[f + "_en"]) || v[f + "_ar"] || ""; };

  /* ---------- product card: the same template and classes as the categories pages (menu.js) ---------- */
  function actHTML(p) {
    if (!p.available) return `<span class="na-tag">${t("unavailable")}</span>`;
    const q = FL.plainQty(p.id);
    if (!q) return `<button class="add-btn" data-hadd="${p.id}" aria-label="${t("add_aria")} ${esc(nm(p))}">+</button>`;
    return `<span class="mini-step"><button data-hdec="${p.id}" aria-label="${t("qty_dec")}">−</button><b>${q}</b><button data-hadd="${p.id}" aria-label="${t("qty_inc")}">+</button></span>`;
  }
  const cardHTML = (p, i) => `
    <article class="row${p.available ? "" : " na"}" data-id="${p.id}" data-reveal style="--d:${Math.min(i, 7) * 70}ms">
      <button class="row-open" data-hopen="${p.id}" ${p.available ? "" : "disabled"} aria-label="${esc(nm(p))}"></button>
      <div class="row-img"><img src="${p.img}" alt="" loading="lazy" decoding="async" width="220" height="340">
        <span class="row-no" aria-hidden="true">${String(i + 1).padStart(2, "0")}</span>
        <span class="row-act" data-hact="${p.id}">${actHTML(p)}</span></div>
      <div class="row-body"><h3>${esc(nm(p))}</h3><span class="row-price">${priceHTML(p)}</span></div>
    </article>`;
  // Until the owner picks featured bouquets: the first available product of each category, in the home order
  const autoFeatured = () => [...D.categories].sort((a, b) => (a.home_sort ?? 99) - (b.home_sort ?? 99))
    .map(c => D.products.find(p => p.cat === c.id && p.available)).filter(Boolean).slice(0, 8).map(p => p.id);
  const productsOf = ids => ids.map(id => P[id]).filter(Boolean);

  /* ---------- sections ---------- */
  function heads(sec, key) {
    $$("[data-t]", sec).forEach(el => {
      const f = el.dataset.t, v = f === "eyebrow" ? (key === "featured" ? t("hs_eb_featured") : "") : txt(key, f);
      if (f === "title" && !v && key === "occasions") return;   // keep the page's own title
      el.textContent = v; el.hidden = !v;
    });
  }
  function renderProducts(key, ids) {
    const sec = $(`[data-key="${key}"]`), list = productsOf(ids);
    sec.dataset.empty = list.length ? "" : "1";
    heads(sec, key);
    $("[data-list]", sec).innerHTML = list.map(cardHTML).join("");
  }
  function renderOccasions() {
    const sec = $("#menu"); heads(sec, "occasions");
    $("#occasions").innerHTML = OCCASIONS.map((o, i) => {
      const c = catOf[o.cat];
      return `<a class="oc-tile" href="menu.html#cat-${c.id}" data-reveal style="--d:${i * 80}ms">
        <span class="oc-img"><img src="${c.img}" alt="" loading="lazy" decoding="async" width="320" height="400"></span>
        <span class="oc-t"><b>${t("oc_" + o.k)}</b><small>${esc(nm(c))} ‹</small></span></a>`;
    }).join("");
  }
  async function renderGallery() {
    const sec = $("#galleryStrip"); heads(sec, "gallery");
    let pics = [];
    try { pics = (await S.published()).map(b => ({ src: URL.createObjectURL(b.image), alt: (FL.lang === "en" && b.name_en) || b.name_ar })); } catch {}
    // Until the gallery has enough photos: the shop's own photos (story scenes and category pictures)
    if (pics.length < 6) pics = pics.concat(["img/scene/bouquet.jpg", "img/scene/flower-wall.jpg", "img/scene/bridal-3024.jpg", "img/scene/car-3106.jpg", "img/scene/straw-basket.jpg",
      ...D.categories.map(c => c.img)].map(src => ({ src, alt: "" }))).slice(0, 14);
    const one = pics.map(p => `<figure class="gs-item"><img src="${p.src}" alt="${esc(p.alt)}" loading="lazy" decoding="async" width="300" height="380"></figure>`).join("");
    $("[data-list]", sec).innerHTML = one + (reduced ? "" : `<span class="gs-dup" aria-hidden="true">${one}</span>`);
    sec.dataset.empty = "";
  }
  const stars = n => `<span class="rv-stars" role="img" aria-label="${tr("rv_stars", n)}">${"★".repeat(n)}<i>${"★".repeat(5 - n)}</i></span>`;
  function renderReviews() {
    const sec = $("#reviews"), shown = reviews.filter(r => r.approved);
    heads(sec, "reviews");
    $("[data-list]", sec).innerHTML = shown.length ? shown.map((r, i) => `<figure class="rv-card" data-reveal style="--d:${Math.min(i, 5) * 80}ms">
        ${stars(r.rating)}<blockquote>${esc(r.text)}</blockquote><figcaption>${esc(r.name)}</figcaption></figure>`).join("")
      : `<p class="muted rv-first">${t("rv_first")}</p>`;
    $("#rvAdd").textContent = t("rv_add");
    sec.dataset.empty = "";
  }
  const ICONS = [
    `<path d="M12 21c0-6 0-9 0-9M12 12c-3 0-5-2-5-5 3 0 5 2 5 5Zm0 0c3 0 5-2 5-5-3 0-5 2-5 5Zm0-2c-1.5-2-1.5-4 0-6 1.5 2 1.5 4 0 6Z"/>`,
    `<path d="M12 3l2.2 5.3L20 9l-4.3 3.8L17 19l-5-3-5 3 1.3-6.2L4 9l5.8-.7L12 3Z"/>`,
    `<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-.01M17 19a2 2 0 1 0 0-.01"/>`,
    `<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>`
  ];
  function renderWhy() {
    const sec = $("#why"); heads(sec, "why");
    $("[data-list]", sec).innerHTML = cfg.why.map((w, i) => `<li data-reveal style="--d:${i * 90}ms"><span class="why-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[i % ICONS.length]}</svg></span>
      <b>${esc((FL.lang === "en" && w.title_en) || w.title_ar)}</b><p>${esc((FL.lang === "en" && w.text_en) || w.text_ar)}</p></li>`).join("");
    sec.dataset.empty = cfg.why.length ? "" : "1";
  }
  // Owner's order and visibility; empty sections (no best sellers picked yet) stay out
  function arrange() {
    const box = $("#homeSections");
    cfg.order.forEach(k => { const sec = $(`[data-key="${k}"]`, box); if (sec) box.appendChild(sec); });
    $$("[data-key]", box).forEach(sec => {
      const k = sec.dataset.key, off = !!cfg.hidden[k] || sec.dataset.empty === "1";
      sec.classList.toggle("hs-off", off);
      if (!["slider", "showcase"].includes(k)) sec.hidden = off;
    });
  }
  async function renderAll() {
    renderProducts("featured", cfg.featured.length ? cfg.featured : autoFeatured());
    renderProducts("bestsellers", cfg.bestsellers);
    renderOccasions(); renderReviews(); renderWhy();
    await renderGallery();
    arrange(); reveal(); petals();
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  }
  async function load() {
    try { [cfg, reviews] = await Promise.all([C.forPage(preview), C.reviews()]); }
    catch (e) { console.error("Homepage settings could not be read; defaults are shown", e); cfg = C.DEFAULT; reviews = []; }
    await renderAll();
    if (preview) { const b = $("#previewBar"); b.hidden = false; b.innerHTML = `<span>${t("hs_prev")}</span><a href="homepage-admin.html">${t("hs_back")}</a>`; }
  }

  /* ---------- motion ---------- */
  let io = null;
  function reveal() {
    const items = $$("[data-reveal]:not(.in)");
    if (reduced || !("IntersectionObserver" in window)) { items.forEach(el => el.classList.add("in")); return; }
    document.documentElement.classList.add("rv-on");
    if (!io) io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); } }), { rootMargin: "0px 0px -8% 0px", threshold: 0.12 });
    items.forEach(el => io.observe(el));
  }
  // A few petals drift down in the featured and reviews sections, only while the section is on screen
  let pio = null;
  function petals() {
    if (reduced) return;
    $$(".petal-field").forEach(f => {
      if (!f.childElementCount) f.innerHTML = Array.from({ length: 7 }, (_, i) =>
        `<i style="--x:${(i * 14 + 6) % 100}%;--s:${0.6 + (i % 3) * 0.25};--t:${11 + (i % 4) * 3}s;--dl:-${i * 2.3}s;--r:${(i % 2 ? 1 : -1) * (120 + i * 25)}deg"></i>`).join("");
      if (!pio) pio = new IntersectionObserver(es => es.forEach(e => e.target.classList.toggle("petals-on", e.isIntersecting)), { threshold: 0 });
      pio.observe(f.parentElement);
    });
  }

  /* ---------- clicks: cards and reviews ---------- */
  document.addEventListener("click", e => {
    const add = e.target.closest("[data-hadd]"); if (add) { FL.addDirect(+add.dataset.hadd); return; }
    const dec = e.target.closest("[data-hdec]"); if (dec) { FL.decProduct(+dec.dataset.hdec); return; }
    const open = e.target.closest("[data-hopen]"); if (open && !open.disabled) { FL.openItem(+open.dataset.hopen); return; }
    if (e.target.closest("#rvAdd")) openReview();
  });
  FL.onCart(() => $$("[data-hact]").forEach(el => { el.innerHTML = actHTML(P[+el.dataset.hact]); }));
  function openReview() {
    FL.ensure("reviewSheet", "sheet small rv-sheet");
    const d = FL.openSheet("#reviewSheet", `<form class="sh-in rv-form" id="rvForm" novalidate>
      <div class="sh-top"><h2 class="sh-h">${t("rv_title")}</h2><button type="button" class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <label class="field"><span>${t("rv_name")}</span><input id="rvName" maxlength="40" autocomplete="name"></label>
      <fieldset class="rv-rate"><legend>${t("rv_rating")}</legend>${[5, 4, 3, 2, 1].map(n => `<input type="radio" name="rvR" id="rvR${n}" value="${n}" ${n === 5 ? "checked" : ""}><label for="rvR${n}" aria-label="${tr("rv_stars", n)}">★</label>`).join("")}</fieldset>
      <label class="field"><span>${t("rv_text")}</span><textarea id="rvText" rows="4" maxlength="400"></textarea></label>
      <p class="adm-err" id="rvErr" hidden></p>
      <button class="btn primary block" type="submit">${t("rv_send")}</button></form>`);
    $("#rvForm", d).onsubmit = async ev => {
      ev.preventDefault();
      const name = $("#rvName", d).value.trim(), text = $("#rvText", d).value.trim(), rating = +($("input[name=rvR]:checked", d) || {}).value || 5;
      if (name.length < 2 || text.length < 10) { const er = $("#rvErr", d); er.textContent = t("rv_err"); er.hidden = false; return; }
      await C.saveReview({ name, text, rating, source: "customer", approved: false });
      FL.closeAll(); FL.toast(t("rv_thanks"));
    };
  }

  C.onChange(load);
  if (S) S.onChange(() => cfg && renderGallery().then(() => { arrange(); if (window.ScrollTrigger) ScrollTrigger.refresh(); }));
  FL.onLang(() => { if (cfg) renderAll(); });
  load();
})();
