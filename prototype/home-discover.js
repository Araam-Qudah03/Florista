/* أزهار فلوريستا prototype — homepage discovery sections (Baianati, Step 4r), Zajel-like browsing:
   - «ما هي المناسبة؟»: occasions the shop really serves, each tied to one existing category (OCCASIONS below; no
     occasion without products). Photo: a real product photo of that category (not the category tile, so it does not
     repeat «أصناف»).
   - «الأكثر مبيعاً»: ranked only from real orders (quantity sold). The shop has 0 orders (source/admin-audit.md), so
     the section stays hidden until orders exist. Prototype: window.FLOrders (none yet); Step 5: the orders table.
   - «شو بيحكوا زبائننا؟»: approved reviews only (home-config.js reviews: customers send them from this section, the
     owner approves or adds reviews received on WhatsApp / Instagram). With none approved, the section shows only an
     invitation to share an opinion; no invented names, texts or ratings. */
(() => {
  "use strict";
  const { D, P, $, $$, esc, t, nm, priceHTML } = FL;
  const C = window.FLHomeCfg;
  if (!$("#occasions")) return;
  FL.strings({
    ar: { oc_eyebrow: "تسوّق حسب المناسبة", oc_h: "ما هي المناسبة؟", oc_sub: "اختر مناسبتك لتشاهد التنسيقات المناسبة لها.",
      oc_wedding: "زفاف", oc_graduation: "تخرّج", oc_baby: "مولود جديد", oc_opening: "افتتاح", oc_love: "حب",
      oc_count: n => `${n} تنسيق`,
      bs_eyebrow: "الأكثر طلباً من زبائننا", bs_h: "الأكثر مبيعاً", bs_sub: "حسب الطلبات الفعلية في المحل.",
      rv_eyebrow: "آراء الزبائن", rv_h: "شو بيحكوا زبائننا؟", rv_sub: "آراء حقيقية من زبائن المحل.",
      rv_add: "شاركنا رأيك", rv_first: "لم تُنشر آراء بعد. إذا جرّبت تنسيقاتنا، شاركنا رأيك وسيظهر هنا بعد مراجعة المحل.",
      rv_title: "رأيك يهمّنا", rv_name: "اسمك (يظهر مع رأيك)", rv_rating: "تقييمك", rv_text: "رأيك", rv_send: "إرسال",
      rv_thanks: "شكراً لك! سيظهر رأيك بعد مراجعة المحل.", rv_err: "اكتب اسمك ورأيك (10 أحرف على الأقل).", rv_stars: n => `${n} من 5` },
    en: { oc_eyebrow: "Shop by occasion", oc_h: "What's the occasion?", oc_sub: "Pick your occasion to see the arrangements made for it.",
      oc_wedding: "Wedding", oc_graduation: "Graduation", oc_baby: "New baby", oc_opening: "Opening", oc_love: "Love",
      oc_count: n => `${n} arrangements`,
      bs_eyebrow: "Most ordered by our customers", bs_h: "Best sellers", bs_sub: "Based on the shop's actual orders.",
      rv_eyebrow: "Reviews", rv_h: "What our customers say", rv_sub: "Real reviews from the shop's customers.",
      rv_add: "Share your opinion", rv_first: "No reviews yet. If you have tried our arrangements, share your opinion; it appears here after the shop reviews it.",
      rv_title: "Your opinion matters", rv_name: "Your name (shown with your review)", rv_rating: "Your rating", rv_text: "Your review", rv_send: "Send",
      rv_thanks: "Thank you! Your review appears after the shop approves it.", rv_err: "Enter your name and your review (at least 10 characters).", rv_stars: n => `${n} of 5` }
  });
  const tr = (k, ...a) => { const s = t(k); return typeof s === "function" ? s(...a) : s; };
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const items = id => D.products.filter(p => p.cat === id && p.available);
  const BOOK = [142, 146];

  // Occasions the shop's own categories cover (decision recorded in MIGRATION-LOG, Step 4r). Birthday,
  // congratulations etc. have no matching category, so they are not offered.
  const OCCASIONS = [
    { key: "wedding", cat: 140 },      // مسكة عروس
    { key: "graduation", cat: 138 },   // باقات تخرج
    { key: "baby", cat: 145 },         // تنسيقات بيبي
    { key: "opening", cat: 146 },      // ستاند افتتاح
    { key: "love", cat: 144 }          // ورد أحمر
  ];
  function renderOccasions() {
    const list = OCCASIONS.map(o => ({ ...o, prods: items(o.cat) })).filter(o => o.prods.length);
    const sec = $("#occasions");
    sec.hidden = !list.length;
    sec.innerHTML = `<div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">${t("oc_eyebrow")}</p><h2 class="d-m" id="ocTitle">${t("oc_h")}</h2><p class="muted hs-sub">${t("oc_sub")}</p></div>
      <div class="ocx-grid">${list.map(o => { const ph = (o.prods[1] || o.prods[0]).img; return `
        <a class="ocx-card" href="menu.html#cat-${o.cat}">
          <span class="ocx-img"><img src="${ph}" alt="" loading="lazy" decoding="async" width="300" height="375"></span>
          <span class="ocx-label"><b>${t("oc_" + o.key)}</b><small>${tr("oc_count", o.prods.length)}</small></span>
        </a>`; }).join("")}</div></div>`;
  }

  /* best sellers: quantity sold per product in real orders; shown only with enough real data */
  const MIN_ORDERS = 3, MAX_ITEMS = 10;
  async function bestSellers() {
    const orders = window.FLOrders && FLOrders.completed ? (await FLOrders.completed()) || [] : [];
    if (orders.length < MIN_ORDERS) return [];
    const qty = new Map();
    orders.forEach(o => (o.items || []).forEach(l => qty.set(l.id, (qty.get(l.id) || 0) + (l.qty || 1))));
    return [...qty].filter(([id]) => P[id] && P[id].available).sort((a, b) => b[1] - a[1]).slice(0, MAX_ITEMS).map(([id]) => P[id]);
  }
  const card = p => `
    <article class="row pc" data-id="${p.id}">
      <button class="row-open" data-pc-open="${p.id}" aria-label="${esc(nm(p))}"></button>
      <div class="row-img"><img src="${p.img}" alt="" loading="lazy" decoding="async" width="220" height="340"></div>
      <div class="row-body"><h3>${esc(nm(p))}</h3><span class="row-price">${priceHTML(p)}</span>
        ${BOOK.includes(p.cat) ? `<a class="pc-cta" href="booking.html?item=${p.id}">${t("pc_book")}</a>` : `<button class="pc-cta" type="button" data-pc-open="${p.id}">${t("pc_add")}</button>`}</div>
    </article>`;
  async function renderBest() {
    const sec = $("#bestsellers"), list = await bestSellers();
    sec.hidden = !list.length;
    if (!list.length) { sec.innerHTML = ""; return; }
    sec.innerHTML = `<div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">${t("bs_eyebrow")}</p><h2 class="d-m" id="bsTitle">${t("bs_h")}</h2><p class="muted hs-sub">${t("bs_sub")}</p></div>
      <div class="pc-rail-wrap"><button class="pc-arrow prev" type="button" aria-label="${t("pc_prev")}" hidden></button>
        <div class="pc-rail" role="list" aria-label="${esc(t("bs_h"))}">${list.map(card).join("")}</div>
        <button class="pc-arrow next" type="button" aria-label="${t("pc_next")}" hidden></button></div></div>`;
    if (FL.railArrows) FL.railArrows($("#bestsellers .pc-rail"));
  }

  /* reviews */
  const stars = n => `<span class="rv-stars" role="img" aria-label="${tr("rv_stars", n)}">${"★".repeat(n)}<i>${"★".repeat(5 - n)}</i></span>`;
  async function renderReviews() {
    let all = [];
    try { all = C ? await C.reviews() : []; } catch { all = []; }
    const shown = all.filter(r => r.approved).slice(0, 3);   // Step 4s: 3 at most, in the owner's order
    $("#reviews").innerHTML = `<div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">${t("rv_eyebrow")}</p><h2 class="d-m" id="rvTitle">${t("rv_h")}</h2>${shown.length ? `<p class="muted hs-sub">${t("rv_sub")}</p>` : ""}</div>
      ${shown.length ? `<div class="rv-lux" data-n="${shown.length}" role="list">${shown.map(r => `<figure class="rv-lux-card" role="listitem">
          <span class="rv-lux-q" aria-hidden="true">“</span><blockquote>${esc(r.text)}</blockquote>
          <figcaption><i aria-hidden="true"></i><b>${esc(r.name)}</b>${r.rating ? stars(r.rating) : ""}</figcaption></figure>`).join("")}</div>`
        : `<p class="rv-lux-empty">${t("rv_first")}</p>`}
      <p class="rv-actions"><button class="btn outline sm" type="button" id="rvAdd">${t("rv_add")}</button></p></div>`;
  }
  function openReview() {
    FL.ensure("reviewSheet", "sheet small rv-sheet");
    const d = FL.openSheet("#reviewSheet", `<form class="sh-in rv-form" id="rvForm" novalidate>
      <div class="sh-top"><h2 class="sh-h">${t("rv_title")}</h2><button type="button" class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <label class="field"><span>${t("rv_name")}</span><input id="rvName" maxlength="40" autocomplete="given-name"></label>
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
  document.addEventListener("click", e => { if (e.target.closest("#rvAdd")) openReview(); });

  function renderAll() { renderOccasions(); renderBest(); renderReviews(); }
  C && C.onChange(renderReviews);
  FL.onLang(renderAll);
  renderAll();
})();
