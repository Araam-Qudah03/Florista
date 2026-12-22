/* أزهار فلوريستا prototype — shared ordering layer (Baianati).
   Cart, item sheet, note box, cart bar, toast, call chooser, header, language and the QR table session.
   Behaviour follows Baianati Platform's /menu page (baianati-reference/platform-ux.md,
   source/platform-pages/menu.*.html); only the look is Florista's. Nothing here sends an order or a message. */
(() => {
  "use strict";
  const D = window.FL_DATA;
  const P = Object.fromEntries(D.products.map(p => [p.id, p]));
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fmt = n => (Math.round(n * 100) / 100).toFixed(2);
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  /* ---------- language (shared strings; pages add their own with FL.strings) ---------- */
  const T = {
    ar: {
      proto: "نموذج تجريبي — لا يتم إرسال أي طلب",
      book_btn: "احجز موعداً مسبقاً", book_hint: "اختر التاريخ والوقت المناسبين لك، ويؤكّد المحل حجزك.",
      nav_home: "الرئيسية", nav_menu: "أصناف", nav_order_ways: "طرق الطلب", order_now: "اطلب الآن",
      jod: "د.أ", min: "د", close: "إغلاق", call: "اتصل بنا", call_pick: "اختر رقماً للاتصال",
      call_waiter: "استدعاء الجرسون", waiter_sent: "نموذج: بالموقع الحقيقي بيوصل طلب الجرسون للفريق.",
      table: "طاولة", street_unit: "طلبات السيارة",
      // item sheet: wording as on the platform
      add_item: "إضافة الصنف", options_h: "خيارات المنتج", optional: "اختياري", none: "بدون",
      prep: "مدة التحضير", required_err: "يرجى تعبئة جميع خيارات التخصيص المطلوبة.",
      note_q: "أي طلبات خاصة؟", note_add: "إضافة ملاحظة", note_edit: "تعديل",
      note_ph: "مثال: اسم على الشريطة، لون الورق، موعد التسليم", note_save: "حفظ الملاحظة",
      note_long: "يجب ألا تتجاوز الملاحظة 250 حرفاً.",
      added: "تم إضافة المنتج إلى السلة!", unavailable: "غير متوفر",
      view_cart: "عرض السلة", qty_dec: "إنقاص الكمية", qty_inc: "زيادة الكمية", add_aria: "إضافة",
      was: "السعر قبل الخصم"
    },
    en: {
      proto: "Prototype — no order is ever sent",
      book_btn: "Book an appointment", book_hint: "Pick the date and time that suit you; the shop confirms your booking.",
      nav_home: "Home", nav_menu: "Categories", nav_order_ways: "How to order", order_now: "Order now",
      jod: "JOD", min: "min", close: "Close", call: "Call us", call_pick: "Choose a number to call",
      call_waiter: "Call the waiter", waiter_sent: "Prototype: on the real site the waiter call reaches the team.",
      table: "Table", street_unit: "Car orders",
      add_item: "Add item", options_h: "Product options", optional: "optional", none: "None",
      prep: "Preparation time", required_err: "Please complete all required customization options.",
      note_q: "Any special requests?", note_add: "Add a note", note_edit: "Edit",
      note_ph: "e.g. a name on the ribbon, wrapping colour, delivery time", note_save: "Save note",
      note_long: "Product note must be 250 characters or fewer.",
      added: "Product added to cart!", unavailable: "Not available",
      view_cart: "View cart", qty_dec: "Decrease quantity", qty_inc: "Increase quantity", add_aria: "Add",
      was: "Price before discount"
    }
  };
  let lang = localStorage.getItem("fl_lang") || "ar";
  const t = k => T[lang][k] ?? T.ar[k] ?? k;
  const nm = o => (lang === "ar" ? o.name_ar : o.name_en);
  const ds = p => (lang === "ar" ? p.desc_ar : p.desc_en);
  const money = n => `${fmt(n)} ${t("jod")}`;
  // Price as on the platform: the sale price, with the regular price struck through when there is one
  const priceHTML = (p, unit = p.price) => `${p.regular ? `<s class="was" aria-label="${t("was")}">${money(p.regular)}</s> ` : ""}<b>${money(unit)}</b>`;
  const langHooks = [];

  /* ---------- QR table / sales-unit session (kept for the whole visit) ---------- */
  // The shop has no sales units today (admin-audit); the build keeps the platform's support for them.
  const qs = new URLSearchParams(location.search);
  function parseTable(raw, source) {
    const n = (raw.match(/(\d+)/) || [])[1] || "";
    return { raw, n, street: /street|car/i.test(raw), qr: source === "qr" };
  }
  let session = null;
  if (qs.get("table")) {
    session = parseTable(qs.get("table"), qs.get("source"));
    sessionStorage.setItem("fl_table", JSON.stringify(session));
  } else {
    try { session = JSON.parse(sessionStorage.getItem("fl_table") || "null"); } catch { session = null; }
  }
  const tableLabel = () => !session ? "" : session.street ? `${t("street_unit")} · ${session.n}` : `${t("table")} ${session.n}`;

  /* ---------- cart (localStorage, shared by home, menu and checkout) ---------- */
  let cart;
  try { cart = JSON.parse(localStorage.getItem("fl_cart") || "[]").filter(l => P[l.id]); } catch { cart = []; }
  const cartHooks = [];
  const saveCart = () => { localStorage.setItem("fl_cart", JSON.stringify(cart)); cartHooks.forEach(f => f()); renderCartUI(); };
  const optVal = (p, s) => p.options.find(g => g.id === s.g)?.values.find(v => v.id === s.v);
  const unitPrice = l => P[l.id].price + l.sel.reduce((a, s) => a + (optVal(P[l.id], s)?.price || 0), 0);
  const linePrice = l => unitPrice(l) * l.qty;
  const selText = l => l.sel.map(s => optVal(P[l.id], s)).filter(Boolean).map(nm).join(" · ");
  const plainKey = id => id + "|[]|";
  function addLine(id, qty, sel = [], note = "") {
    const key = id + "|" + JSON.stringify(sel) + "|" + note;
    const ex = cart.find(l => l.key === key);
    if (ex) ex.qty += qty; else cart.push({ key, id, qty, sel, note });
    saveCart();
  }
  function setQty(key, qty) {
    const i = cart.findIndex(l => l.key === key);
    if (i < 0) return;
    if (qty <= 0) cart.splice(i, 1); else cart[i].qty = qty;
    saveCart();
  }
  const count = () => cart.reduce((a, l) => a + l.qty, 0);
  const subtotal = () => cart.reduce((a, l) => a + linePrice(l), 0);
  // Platform menuSimpleCartQty: the card stepper shows only the plain line of the item (no options, no note).
  // A line added from the sheet with a note is a separate cart line and is not counted on the card.
  const plainQty = id => cart.find(l => l.key === plainKey(id))?.qty || 0;
  // Platform changeMenuSimpleProductQty(-1): lowers the plain line; removes it at 1.
  function decProduct(id) {
    const l = cart.find(x => x.key === plainKey(id));
    if (l) setQty(l.key, l.qty - 1);
  }
  // Platform addMenuProductDirectly: items with options open the sheet; plain items go straight in.
  function addDirect(id) {
    const p = P[id];
    if (!p || !p.available) return;
    if (p.options.length) { openItem(id); return; }
    addLine(id, 1); toast(t("added"));
  }

  /* ---------- toast ---------- */
  let toastTimer;
  function toast(msg) {
    const el = $("#toast"); if (!el) return;
    el.textContent = msg; el.classList.add("on");
    clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove("on"), 2400);
  }

  /* ---------- dialogs ---------- */
  // Open animation is CSS (styles.css "sheet-in"). Never tween a <dialog> with GSAP: it re-inserts the
  // element, which drops it out of the modal top layer (JO LION Step 2 lesson).
  function openSheet(sel, html, keepOthers) {
    if (!keepOthers) $$("dialog[open]").forEach(d => d !== $(sel) && d.close());
    const d = $(sel); d.innerHTML = html;
    if (!d.open) d.showModal();
    return d;
  }
  const closeAll = () => $$("dialog[open]").forEach(d => d.close());
  document.addEventListener("click", e => {
    if (e.target.closest("[data-close]")) e.target.closest("dialog")?.close();
    else if (e.target.matches("dialog")) e.target.close(); // backdrop click
  });
  function ensure(id, cls) {
    if ($("#" + id)) return;
    const d = document.createElement("dialog"); d.id = id; d.className = cls; document.body.appendChild(d);
  }

  /* ---------- item sheet (platform: openMenuProductSheet / updateMenuSheetTotal / addActiveMenuProductToCart) ---------- */
  let cur = null;   // { p, qty, note }
  // Step 4h: advance booking (date + time slot) for these categories only: Car Decoration, Opening Stands
  const BOOK_CATS = [142, 146];
  function openItem(id) {
    const p = P[id];
    if (!p || !p.available) return;
    ensure("itemSheet", "sheet item-sheet"); ensure("noteModal", "sheet small note-modal");
    cur = { p, qty: 1, note: "" };
    // Option groups render as on the platform if the admin ever adds options (none today)
    const groups = p.options.map(g => {
      const single = g.type !== "checkbox";
      const vals = g.values.map(v => `<label class="choice"><input type="${single ? "radio" : "checkbox"}" name="g${g.id}" value="${v.id}" data-price="${v.price}"><span>${esc(nm(v))}</span>${v.price ? `<span class="x">+ ${money(v.price)}</span>` : ""}</label>`).join("");
      const none = single && !g.required ? `<label class="choice"><input type="radio" name="g${g.id}" value="" checked><span>${t("none")}</span></label>` : "";
      return `<div class="og" data-g="${g.id}" data-req="${g.required}">
        <div class="og-h"><span>${esc(nm(g))}</span>${g.required ? `<span class="req-star" aria-hidden="true">*</span>` : `<span class="og-hint">(${t("optional")})</span>`}</div>
        ${none}${vals}<p class="og-err" hidden>${t("required_err")}</p></div>`;
    }).join("");
    const d = openSheet("#itemSheet", `
      <button class="sheet-x" data-close aria-label="${t("close")}">✕</button>
      ${(p.imgs || []).length > 1
        ? `<div class="is-img is-gal" tabindex="0" aria-label="${esc(nm(p))}">${p.imgs.map((u, i) => `<img src="${u}" alt="${esc(nm(p))} ${i + 1}">`).join("")}</div><p class="is-gal-n" aria-hidden="true">${p.imgs.length} ⟷</p>`
        : `<div class="is-img"><img src="${p.img}" alt="${esc(nm(p))}"></div>`}
      <div class="is-body">
        <h2 class="is-title" id="itemName">${esc(nm(p))}</h2>
        ${ds(p) ? `<p class="is-desc">${esc(ds(p))}</p>` : ""}
        <div class="is-price" id="isPrice"></div>
        ${BOOK_CATS.includes(p.cat) ? `<a class="is-book" href="booking.html?item=${p.id}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><span><b>${t("book_btn")}</b><small>${t("book_hint")}</small></span><i aria-hidden="true">‹</i></a>` : ""}
        ${groups ? `<h3 class="is-opts-h">${t("options_h")}</h3><form id="itemForm">${groups}</form>` : ""}
        <div class="note-row"><span class="note-q"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><span><b>${t("note_q")}</b><small id="noteSum"></small></span></span>
          <button type="button" class="btn soft xs" id="noteOpen">${t("note_add")}</button></div>
      </div>
      <div class="sh-foot">
        <div class="stepper"><button class="ghost" id="iMinus" aria-label="${t("qty_dec")}">−</button><span id="iQty">1</span><button class="ghost" id="iPlus" aria-label="${t("qty_inc")}">+</button></div>
        <button class="btn primary" id="iAdd"></button>
      </div>`);
    d.setAttribute("aria-labelledby", "itemName");
    d.onchange = e => { e.target.closest(".og")?.classList.remove("err"); const er = e.target.closest(".og")?.querySelector(".og-err"); if (er) er.hidden = true; updItem(); };
    $("#iMinus", d).onclick = () => { cur.qty = Math.max(1, cur.qty - 1); updItem(); };
    $("#iPlus", d).onclick = () => { cur.qty++; updItem(); };
    $("#noteOpen", d).onclick = openNote;
    $("#iAdd", d).onclick = addCurrent;
    $(".is-body", d).scrollTop = 0;
    updItem();
  }
  function itemUnit() {
    return cur.p.price + $$("#itemSheet input:checked").reduce((a, i) => a + (+i.dataset.price || 0), 0);
  }
  function updItem() {
    const p = cur.p, u = itemUnit();
    // Prep time shows only when above 0, as on the platform (0 for every item today)
    $("#isPrice").innerHTML = `<span class="price-row">${priceHTML(p, u)}</span>${p.prep ? `<span class="prep">⏱ ${t("prep")}: ${p.prep} ${t("min")}</span>` : ""}`;
    $("#iQty").textContent = cur.qty;
    $("#iAdd").textContent = `${t("add_item")} • ${money(u * cur.qty)}`;
    $("#noteSum").textContent = cur.note;
    $("#noteOpen").textContent = cur.note ? t("note_edit") : t("note_add");
  }
  function addCurrent() {
    const d = $("#itemSheet"); let firstErr = null; const sel = [];
    $$(".og", d).forEach(g => {
      const picked = $$("input:checked", g).filter(i => i.value);
      const bad = g.dataset.req === "true" && !picked.length;
      g.classList.toggle("err", bad); $(".og-err", g).hidden = !bad;
      if (bad && !firstErr) firstErr = g;
      picked.forEach(i => sel.push({ g: +g.dataset.g, v: +i.value }));
    });
    if (firstErr) { firstErr.scrollIntoView({ behavior: "smooth", block: "center" }); return; }
    addLine(cur.p.id, cur.qty, sel, cur.note);
    d.close(); toast(t("added"));
  }
  // Note box (platform psMenuProductNoteModal: 250 characters, counter, Close / Save)
  function openNote() {
    const m = openSheet("#noteModal", `<div class="sh-in"><h3 class="nm-title">${t("note_q")}</h3>
      <textarea id="noteDraft" maxlength="250" placeholder="${t("note_ph")}">${esc(cur.note)}</textarea>
      <div class="count"><span id="noteCount">${cur.note.length}</span>/250</div>
      <div class="nm-actions"><button class="btn outline sm" data-close>${t("close")}</button><button class="btn primary sm" id="noteSave">${t("note_save")}</button></div></div>`, true);
    const ta = $("#noteDraft", m);
    ta.oninput = () => { $("#noteCount", m).textContent = ta.value.length; };
    $("#noteSave", m).onclick = () => {
      if (ta.value.length > 250) { toast(t("note_long")); return; }
      cur.note = ta.value.trim(); m.close(); updItem();
    };
    ta.focus();
  }

  /* ---------- call chooser (platform psCallSheet: "اختر رقماً للاتصال" with both numbers) ---------- */
  function openCall() {
    ensure("callSheet", "sheet small");
    openSheet("#callSheet", `<div class="sh-in"><div class="sh-top"><h2 class="sh-h">${t("call_pick")}</h2><button class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      ${D.shop.phones.map(n => `<a class="btn soft block call-row" href="tel:${n}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg><span dir="ltr">${n}</span></a>`).join("")}
      <button class="btn outline sm block" data-close>${t("close")}</button></div>`);
  }
  document.addEventListener("click", e => { if (e.target.closest(".call-btn")) { e.preventDefault(); openCall(); } });

  /* ---------- header, cart bar, table bar ---------- */
  const BAG = '<svg width="20" height="20" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>';
  function renderCartUI() {
    const n = count();
    $$(".bag-count").forEach(el => { el.textContent = n; el.hidden = !n; });
    const bar = $("#cartBar");
    if (bar) {
      bar.classList.toggle("on", n > 0);
      bar.setAttribute("aria-hidden", n > 0 ? "false" : "true");
      bar.tabIndex = n > 0 ? 0 : -1;
      bar.innerHTML = `<span class="cb-main">${BAG}${t("view_cart")}</span>
        <span class="cb-meta"><span class="cb-count">${n}</span><b>${money(subtotal())}</b></span>`;
    }
    document.documentElement.classList.toggle("has-cart", !!(bar && n > 0));
  }
  function renderTableBar() {
    const bar = $("#tableBar");
    if (!bar || !session) return;
    bar.hidden = false;
    document.documentElement.classList.add("has-table");
    bar.innerHTML = `<span>${session.street ? "🚗" : "🌷"} ${tableLabel()}</span>${D.shop.call_waiter && !session.street ? `<button class="btn outline xs" id="waiterBtn">${t("call_waiter")}</button>` : ""}`;
    $("#waiterBtn")?.addEventListener("click", () => toast(t("waiter_sent")));
  }
  // QR pop-up: shown once per visit on a QR arrival only when the admin has a text. The shop's texts are empty
  // (admin-audit), so nothing shows; the hook stays so the real site can switch it on from settings.
  function maybeQrPop() {
    const q = D.shop.qr_popup;
    if (!q || !session || session.street || !session.qr || sessionStorage.getItem("fl_qr_seen")) return;
    sessionStorage.setItem("fl_qr_seen", "1");
    ensure("qrPop", "sheet small");
    openSheet("#qrPop", `<div class="sh-in"><img src="img/brand/emblem-pink.png" alt="" width="56" height="53" style="margin:0 auto 10px">
      <h2 class="sh-h">${esc(q.title)}</h2><p class="hint">${esc(q.text)}</p><button class="btn primary block" data-close>OK</button></div>`);
  }
  function applyLang() {
    document.documentElement.lang = lang;
    document.documentElement.dir = lang === "ar" ? "rtl" : "ltr";
    $$("[data-i18n]").forEach(el => { el.textContent = t(el.dataset.i18n); });
    $$("[data-i18n-ph]").forEach(el => { el.placeholder = t(el.dataset.i18nPh); });
    $$("[data-i18n-aria]").forEach(el => { el.setAttribute("aria-label", t(el.dataset.i18nAria)); });
    $$(".lang").forEach(b => { b.textContent = lang === "ar" ? "EN" : "ع"; });
    renderTableBar(); renderCartUI();
    langHooks.forEach(f => f());
  }
  document.addEventListener("click", e => {
    if (e.target.closest(".lang")) { lang = lang === "ar" ? "en" : "ar"; localStorage.setItem("fl_lang", lang); closeAll(); applyLang(); }
  });
  function footer() {
    const set = (id, f) => { const el = $("#" + id); if (el) f(el); };
    set("footPhones", el => { el.innerHTML = D.shop.phones.map(n => `<a href="tel:${n}" dir="ltr">${n}</a>`).join(" · "); });
    set("footMail", el => { el.textContent = D.shop.email; el.href = "mailto:" + D.shop.email; });
    set("footIg", el => { el.href = D.shop.instagram; }); set("footFb", el => { el.href = D.shop.facebook; });
    set("footWa", el => { el.href = D.shop.whatsapp; }); set("waFloat", el => { el.href = D.shop.whatsapp; });
    set("footAddr", el => { el.textContent = lang === "ar" ? D.shop.address_ar : D.shop.address_en; });
    set("footTag", el => { el.textContent = lang === "ar" ? D.shop.tagline_ar : D.shop.tagline_en; });
  }
  langHooks.push(footer);

  window.FL = {
    D, P, $, $$, fmt, esc, money, priceHTML, t, nm, ds, qs,
    get lang() { return lang; },
    strings(add) { Object.keys(add).forEach(k => Object.assign(T[k], add[k])); },
    onLang(f) { langHooks.push(f); }, onCart(f) { cartHooks.push(f); },
    get session() { return session; }, tableLabel,
    get cart() { return cart; }, addLine, setQty, decProduct, addDirect, count, subtotal, plainQty, linePrice, unitPrice, selText,
    clearCart() { cart = []; saveCart(); },
    openItem, openSheet, closeAll, ensure, toast, applyLang, maybeQrPop, openCall
  };
})();
