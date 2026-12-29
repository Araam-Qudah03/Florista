/* أزهار فلوريستا storefront — shared ordering layer (Baianati).
   Cart calls, item sheet, note box, cart bar, toast, call chooser, dialogs and the QR table session.
   Ported from the approved prototype (prototype/shop.js). Behaviour follows Baianati Platform's /menu page
   (baianati-reference/platform-ux.md, source/platform-pages/menu.*.html); the cart now lives in the server session
   and every price is checked there. Language is switched on the server (/locale/{ar|en}). */

const CFG = window.FL_CONFIG || {};
const catalog = CFG.catalog || { categories: [], products: [] };
export const P = Object.fromEntries(catalog.products.map(p => [p.id, p]));
export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => [...r.querySelectorAll(s)];
export const fmt = n => (Math.round(n * 100) / 100).toFixed(2);
export const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
export const t = (k, vars) => {
  const s = (CFG.strings && CFG.strings[k]) ?? k;
  return vars && typeof s === "string" ? s.replace(/:(\w+)/g, (m, x) => (x in vars ? vars[x] : m)) : s;
};
export const lang = CFG.locale || "ar";
export const money = n => `${fmt(n)} ${t("jod")}`;
// Price as on the platform: the sale price, with the regular price struck through when there is one
export const priceHTML = (p, unit = p.price) => `${p.regular ? `<s class="was" aria-label="${t("was")}">${money(p.regular)}</s> ` : ""}<b>${money(unit)}</b>`;
export const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;

/* ---------- cart (server session) ---------- */
let state = CFG.cart || { count: 0, subtotal: 0, subtotal_label: money(0), qty: {} };
const cartHooks = [];
const csrf = () => $('meta[name="csrf-token"]')?.content || "";

async function api(method, url, body) {
  let res;
  try {
    res = await fetch(url, {
      method,
      credentials: "same-origin",
      headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf(), "X-Requested-With": "XMLHttpRequest" },
      body: body ? JSON.stringify(body) : undefined
    });
  } catch {
    toast(t("error")); return { errors: { _: [t("error")] } };
  }
  const data = await res.json().catch(() => ({}));
  if (res.status === 422) return { errors: data.errors || {}, message: data.message };
  if (!res.ok) { toast(t("error")); return { errors: { _: [t("error")] } }; }
  setState(data);
  return { state: data };
}
function setState(next) {
  state = { ...state, ...next, qty: next.qty || {} };
  renderCartUI();
  cartHooks.forEach(f => f(state));
}
export const onCart = f => cartHooks.push(f);
export const cartState = () => state;
// Platform menuSimpleCartQty: the card stepper shows only the plain line of the item (no options, no note)
export const plainQty = id => +(state.qty?.[id] || 0);
export const addLine = (id, qty = 1, values = [], note = "") => api("POST", CFG.routes.lines, { product_id: id, qty, values, note });
export const decProduct = id => api("POST", `${CFG.routes.decrement}/${id}/decrement`);
const firstError = errors => Object.values(errors || {}).flat()[0] || t("error");

// Platform addMenuProductDirectly: items with options open the sheet; plain items go straight in.
export async function addDirect(id) {
  const p = P[id];
  if (!p || !p.available) return;
  if (p.options.length) { openItem(id); return; }
  const r = await addLine(id, 1);
  toast(r.state ? t("added") : firstError(r.errors));
}

// The checkout (Livewire) announces cart changes so the header badge follows
window.addEventListener("cart-updated", e => { const s = e.detail?.state || e.detail?.[0]?.state; if (s) setState(s); });

// Signing in at checkout renews the security token: this page and Livewire both read it from the meta tag
window.addEventListener("csrf-renewed", e => $('meta[name="csrf-token"]')?.setAttribute("content", e.detail.token));

/* ---------- toast ---------- */
let toastTimer;
export function toast(msg) {
  const el = $("#toast"); if (!el) return;
  el.textContent = msg; el.classList.add("on");
  clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove("on"), 2400);
}

/* ---------- dialogs ---------- */
// Open animation is CSS ("sheet-in"). Never tween a <dialog> with GSAP: it drops out of the modal top layer
// (JO LION Step 2 lesson).
export function openSheet(sel, html, keepOthers) {
  if (!keepOthers) $$("dialog[open]").forEach(d => d !== $(sel) && d.close());
  const d = $(sel);
  if (html != null) d.innerHTML = html;
  if (!d.open) d.showModal();
  return d;
}
export const closeAll = () => $$("dialog[open]").forEach(d => d.close());
document.addEventListener("click", e => {
  if (e.target.closest("[data-close]")) e.target.closest("dialog")?.close();
  else if (e.target.matches("dialog")) e.target.close(); // backdrop click
});
export function ensure(id, cls) {
  if ($("#" + id)) return;
  const d = document.createElement("dialog"); d.id = id; d.className = cls; document.body.appendChild(d);
}

/* ---------- item sheet (platform: openMenuProductSheet / updateMenuSheetTotal / addActiveMenuProductToCart) ---------- */
let cur = null;   // { p, qty, note }
const BOOK_CATS = CFG.bookingCategories || [];
const NOTE_MAX = CFG.noteMax || 250;
export function openItem(id) {
  const p = P[id];
  if (!p || !p.available) return;
  ensure("itemSheet", "sheet item-sheet"); ensure("noteModal", "sheet small note-modal");
  cur = { p, qty: 1, note: "" };
  // Option groups render as on the platform if the admin ever adds options (none today)
  const groups = p.options.map(g => {
    const single = g.type !== "checkbox";
    const vals = g.values.map(v => `<label class="choice"><input type="${single ? "radio" : "checkbox"}" name="g${g.id}" value="${v.id}" data-price="${v.price}"><span>${esc(v.name)}</span>${v.price ? `<span class="x">+ ${money(v.price)}</span>` : ""}</label>`).join("");
    const none = single && !g.required ? `<label class="choice"><input type="radio" name="g${g.id}" value="" checked><span>${t("none")}</span></label>` : "";
    return `<div class="og" data-g="${g.id}" data-req="${g.required}">
      <div class="og-h"><span>${esc(g.name)}</span>${g.required ? `<span class="req-star" aria-hidden="true">*</span>` : `<span class="og-hint">(${t("optional")})</span>`}</div>
      ${none}${vals}<p class="og-err" hidden>${t("required_err")}</p></div>`;
  }).join("");
  const d = openSheet("#itemSheet", `
    <button class="sheet-x" type="button" data-close aria-label="${t("close")}">✕</button>
    <div class="is-img"><img src="${p.full || p.img}" alt="${esc(p.name)}" decoding="async"></div>
    <div class="is-body">
      <h2 class="is-title" id="itemName">${esc(p.name)}</h2>
      ${p.desc ? `<p class="is-desc">${esc(p.desc)}</p>` : ""}
      <div class="is-price" id="isPrice"></div>
      ${groups ? `<h3 class="is-opts-h">${t("options_h")}</h3><form id="itemForm">${groups}</form>` : ""}
      <div class="note-row"><span class="note-q"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><span><b>${t("note_q")}</b><small id="noteSum"></small></span></span>
        <button type="button" class="btn soft xs" id="noteOpen">${t("note_add")}</button></div>
    </div>
    <div class="sh-foot">
      ${BOOK_CATS.includes(p.cat) ? `<a class="is-book" href="${esc(CFG.routes.booking)}/${p.id}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><span><b>${t("book_btn")}</b><small>${t("book_hint")}</small></span><i aria-hidden="true">${lang === "ar" ? "‹" : "›"}</i></a>` : ""}
      <div class="stepper"><button type="button" class="ghost" id="iMinus" aria-label="${t("qty_dec")}">−</button><span id="iQty">1</span><button type="button" class="ghost" id="iPlus" aria-label="${t("qty_inc")}">+</button></div>
      <button type="button" class="btn primary" id="iAdd"></button>
    </div>`);
  d.setAttribute("aria-labelledby", "itemName");
  d.onchange = e => { e.target.closest(".og")?.classList.remove("err"); const er = e.target.closest(".og")?.querySelector(".og-err"); if (er) er.hidden = true; updItem(); };
  $("#iMinus", d).onclick = () => { cur.qty = Math.max(1, cur.qty - 1); updItem(); };
  $("#iPlus", d).onclick = () => { cur.qty = Math.min(99, cur.qty + 1); updItem(); };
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
  // Prep time shows only when above 0, as on the platform; while the shop is busy the extra minutes are added
  const prep = (p.prep || 0) + (catalog.busy_minutes || 0);
  $("#isPrice").innerHTML = `<span class="price-row">${priceHTML(p, u)}</span>${prep ? `<span class="prep">⏱ ${t("prep")}: ${prep} ${t("min")}</span>` : ""}`;
  $("#iQty").textContent = cur.qty;
  $("#iAdd").textContent = `${t("add_item")} • ${money(u * cur.qty)}`;
  $("#noteSum").textContent = cur.note;
  $("#noteOpen").textContent = cur.note ? t("note_edit") : t("note_add");
}
async function addCurrent() {
  const d = $("#itemSheet"); let firstErr = null; const values = [];
  $$(".og", d).forEach(g => {
    const picked = $$("input:checked", g).filter(i => i.value);
    const bad = g.dataset.req === "true" && !picked.length;
    g.classList.toggle("err", bad); $(".og-err", g).hidden = !bad;
    if (bad && !firstErr) firstErr = g;
    picked.forEach(i => values.push(+i.value));
  });
  if (firstErr) { firstErr.scrollIntoView({ behavior: "smooth", block: "center" }); return; }
  const btn = $("#iAdd", d); btn.disabled = true;
  const r = await addLine(cur.p.id, cur.qty, values, cur.note);
  btn.disabled = false;
  if (r.state) { d.close(); toast(t("added")); } else toast(firstError(r.errors));
}
// Note box (platform psMenuProductNoteModal: 250 characters, counter, Close / Save)
function openNote() {
  const m = openSheet("#noteModal", `<div class="sh-in"><h3 class="nm-title">${t("note_q")}</h3>
    <textarea id="noteDraft" maxlength="${NOTE_MAX}" placeholder="${t("note_ph")}">${esc(cur.note)}</textarea>
    <div class="count"><span id="noteCount">${cur.note.length}</span>/${NOTE_MAX}</div>
    <div class="nm-actions"><button type="button" class="btn outline sm" data-close>${t("close")}</button><button type="button" class="btn primary sm" id="noteSave">${t("note_save")}</button></div></div>`, true);
  const ta = $("#noteDraft", m);
  ta.oninput = () => { $("#noteCount", m).textContent = ta.value.length; };
  $("#noteSave", m).onclick = () => {
    if (ta.value.length > NOTE_MAX) { toast(t("note_long")); return; }
    cur.note = ta.value.trim(); m.close(); updItem();
  };
  ta.focus();
}

/* ---------- call chooser, waiter, cart bar ---------- */
document.addEventListener("click", e => {
  if (e.target.closest(".call-btn")) { e.preventDefault(); openSheet("#callSheet"); }
});

/* ---------- call the waiter (table sessions; platform: optional note, 5 minutes between calls) ---------- */
const waiterBtn = $("#waiterBtn"), waiterSheet = $("#waiterSheet"), waiterForm = $("#waiterForm");
let waiterTimer = 0;
function waiterCooldown(seconds) {
  clearInterval(waiterTimer);
  let left = Math.max(0, seconds | 0);
  const label = waiterBtn.dataset.label || waiterBtn.textContent;
  waiterBtn.dataset.label = label;
  const paint = () => {
    const mmss = `${String(Math.floor(left / 60)).padStart(2, "0")}:${String(left % 60).padStart(2, "0")}`;
    waiterBtn.disabled = left > 0;
    waiterBtn.textContent = left > 0 ? `⏱ ${mmss}` : label;
    const wait = $("#waiterWait");
    wait.hidden = left <= 0;
    wait.textContent = t("waiter_wait", { t: mmss });
  };
  paint();
  if (left > 0) waiterTimer = setInterval(() => { left--; paint(); if (left <= 0) clearInterval(waiterTimer); }, 1000);
}
if (waiterBtn && waiterSheet) {
  fetch(CFG.routes.waiterStatus, { credentials: "same-origin", headers: { Accept: "application/json" } })
    .then(r => r.json()).then(d => waiterCooldown(d.cooldown_remaining_seconds)).catch(() => {});
  waiterBtn.addEventListener("click", () => { $("textarea", waiterForm).value = ""; openSheet("#waiterSheet"); });
  waiterForm.addEventListener("submit", async e => {
    e.preventDefault();
    let res, data = {};
    try {
      res = await fetch(CFG.routes.waiter, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf(), "X-Requested-With": "XMLHttpRequest" },
        body: JSON.stringify({ note: $("textarea", waiterForm).value })
      });
      data = await res.json().catch(() => ({}));
    } catch { toast(t("error")); return; }
    if (res.ok) { waiterSheet.close(); toast(data.message || t("waiter_sent")); }
    else toast(data.message || t("error"));
    if (data.cooldown_remaining_seconds) waiterCooldown(data.cooldown_remaining_seconds);
  });
}

function renderCartUI() {
  const n = state.count;
  $$(".bag-count").forEach(el => { el.textContent = n; el.hidden = !n; });
  const bar = $("#cartBar");
  if (bar) {
    bar.classList.toggle("on", n > 0);
    bar.setAttribute("aria-hidden", n > 0 ? "false" : "true");
    bar.tabIndex = n > 0 ? 0 : -1;
    const c = $("[data-cart-count]", bar), s = $("[data-cart-total]", bar);
    if (c) c.textContent = n;
    if (s) s.textContent = state.subtotal_label || money(state.subtotal);
  }
  document.documentElement.classList.toggle("has-cart", !!(bar && n > 0));
}

// The QR pop-up opens once per scan when the shop has a text (none today)
$$("dialog[data-open-on-load]").forEach(d => d.showModal());

// Product links anywhere (header dropdowns, drawer, home cards) open the item sheet in place
document.addEventListener("click", e => {
  const a = e.target.closest("[data-item], [data-open]");
  if (!a || e.metaKey || e.ctrlKey || a.disabled) return;
  const id = +(a.dataset.item || a.dataset.open);
  if (!P[id]) return;   // pages without the catalogue follow the link to the menu
  e.preventDefault();
  window.dispatchEvent(new CustomEvent("fl:open-item"));
  openItem(id);
});
