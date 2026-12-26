/* أزهار فلوريستا storefront — menu page (Baianati).
   Ported from the approved prototype (prototype/menu.js). Same UX and behaviour as Baianati Platform's /menu
   (source/platform-pages/menu.*.html): sticky category tabs ("All" first), every category as a section, scroll-spy that
   follows the section under the tab bar, collapsible sections with counts, unavailable items grouped and disabled,
   cards with + that turns into − n +, the item sheet and the cart bar (shop.js).
   Levels (Step 4h): /menu shows the categories first; /menu#cat-137 shows that category. Sections are server-rendered
   (resources/views/pages/menu.blade.php); this file only shows, hides and updates them. */
import { P, $, $$, t, lang, toast, addDirect, decProduct, openItem, onCart, plainQty } from "./shop.js";

const catGrid = $("#catGrid"), catBar = $("#catBar"), crumb = $("#crumb"), sections = $("#sections"), empty = $("#empty");
const cats = $$(".msec").map(s => ({ id: +s.dataset.sec, name: s.dataset.name, el: s }));
const catIds = new Set(cats.map(c => c.id));
let query = "";
let route = { cat: null };

/* ---------- levels ---------- */
function parseRoute() {
  const m = location.hash.match(/^#cat-(\d+)/);
  route = { cat: m && catIds.has(+m[1]) ? +m[1] : null };
}
function renderLevels() {
  const c = route.cat ? cats.find(x => x.id === route.cat) : null;
  const showCats = !query && !c;
  catGrid.hidden = !showCats; catBar.hidden = showCats; sections.hidden = showCats;
  crumb.hidden = !!query || !c;
  if (c) crumb.innerHTML = `<a href="#">${t("crumb_root")}</a><span aria-hidden="true">›</span><b></b>`, $("b", crumb).textContent = c.name;
  applySearch();
}
function go(hash) { if (location.hash !== hash && !(hash === "#" && !location.hash)) location.hash = hash; else onRoute(); }
function onRoute() {
  parseRoute(); renderLevels();
  // A category opens with its tab bar under the header; going back to the categories returns to the top
  const y = route.cat ? catBar.getBoundingClientRect().top + scrollY - navBottom() : 0;
  if (route.cat || scrollY > y) scrollTo({ top: Math.max(0, y), behavior: "auto" });
}
addEventListener("hashchange", onRoute);

/* ---------- search (filters rows inside the sections; platform data-search-text) ---------- */
function priceRange() {
  const min = parseFloat($("#pfMin").value), max = parseFloat($("#pfMax").value);
  return { min: Number.isFinite(min) ? min : 0, max: Number.isFinite(max) ? max : Infinity };
}
function applySearch() {
  let shown = 0;
  const one = !query && route.cat, range = priceRange();
  cats.forEach(({ id, el: sec }) => {
    if (one && id !== route.cat) { sec.hidden = true; return; }
    let n = 0;
    $$(".row", sec).forEach(r => {
      const price = +r.dataset.price, inRange = price >= range.min && price <= range.max;
      const ok = (!query || r.dataset.search.includes(query)) && inRange;
      r.hidden = !ok; if (ok) n++;
    });
    const g = $(".na-group", sec);
    if (g) { g.hidden = !$$(".na-list .row", g).some(r => !r.hidden); if (query && !g.hidden) g.classList.add("open"); }
    sec.hidden = !n; shown += n;
  });
  empty.hidden = shown > 0 || (!query && !route.cat);
  spy();
}
let searchTimer = 0;
const search = $("#search");
search.addEventListener("input", e => { clearTimeout(searchTimer); searchTimer = setTimeout(() => { query = e.target.value.trim().toLowerCase(); renderLevels(); }, 200); });
["#pfMin", "#pfMax"].forEach(s => $(s).addEventListener("input", () => renderLevels()));
$("#pfClear").addEventListener("click", () => { $("#pfMin").value = ""; $("#pfMax").value = ""; renderLevels(); });
$("#searchForm").addEventListener("submit",e => { e.preventDefault(); query = search.value.trim().toLowerCase(); renderLevels(); if (query) scrollToKey("all"); });
// The header search opens /menu?q=TEXT; on this page it filters in place
document.addEventListener("submit", e => {
  const f = e.target.closest(".hdr-search, .nd-search"); if (!f) return;
  const q = $("input", f).value.trim(); if (!q) return;
  e.preventDefault(); $("#navDrawer")?.open && $("#navDrawer").close();
  search.value = q; query = q.toLowerCase(); renderLevels(); scrollToKey("all", true);
});

/* ---------- scroll-spy (platform: syncActiveCategoryFromScroll / activateCategoryTab) ---------- */
let active = "all", lock = null, lockTimer = 0, raf = 0, scrolled = false, endTimer = 0;
const navBottom = () => Math.max(0, ...["#hdr", "#tableBar"].map(s => $(s)).filter(el => el && !el.hidden).map(el => el.getBoundingClientRect().bottom));
const stickyOffset = () => navBottom() + catBar.offsetHeight + 12;
function markTab(key, slide = true) {
  active = String(key);
  $$(".cat-tab").forEach(b => { const on = b.dataset.tab === active; b.classList.toggle("on", on); if (on) b.setAttribute("aria-current", "true"); else b.removeAttribute("aria-current"); });
  if (!slide) return;
  const strip = $("#catTabs"), tab = $(`.cat-tab[data-tab="${active}"]`);
  if (!tab) return;
  const sr = strip.getBoundingClientRect(), tr = tab.getBoundingClientRect();
  if (tr.left < sr.left + 8 || tr.right > sr.right - 8) strip.scrollBy({ left: (tr.left + tr.width / 2) - (sr.left + sr.width / 2), behavior: "smooth" });
}
function sync() {
  raf = 0;
  if (!query) { const k = route.cat ? String(route.cat) : "all"; if (k !== active) markTab(k); return; }
  if (lock) { if (active !== lock) markTab(lock); return; }
  const line = stickyOffset() + 16;
  let key = "all";
  if (scrolled) for (const { id, el } of cats) { if (el.hidden) continue; if ($(".msec-h", el).getBoundingClientRect().top <= line) key = String(id); else break; }
  if (key !== active) markTab(key);
}
function spy() {
  if (scrollY > 8) scrolled = true;
  if (!raf) raf = requestAnimationFrame(sync);
  clearTimeout(endTimer); endTimer = setTimeout(() => { cancelAnimationFrame(raf); sync(); }, 140);
}
addEventListener("scroll", spy, { passive: true });
addEventListener("resize", spy);
function scrollToKey(key, instant) {
  key = String(key);
  const target = key === "all" ? $("#allAnchor") : $(`#cat-${key}`);
  if (!target) return;
  lock = key; clearTimeout(lockTimer); lockTimer = setTimeout(() => { lock = null; spy(); }, instant ? 50 : 1100);
  markTab(key);
  if (key !== "all" && target.classList.contains("closed")) { target.classList.remove("closed"); $(".msec-h", target).setAttribute("aria-expanded", "true"); }
  const y = target.getBoundingClientRect().top + scrollY - stickyOffset();
  scrollTo({ top: Math.max(0, y), behavior: instant ? "auto" : "smooth" });
}

/* ---------- cards: + / − n + follow the cart ---------- */
function actHTML(id) {
  const p = P[id], q = plainQty(id);
  if (!p || !p.available) return `<span class="na-tag">${t("unavailable")}</span>`;
  if (!q) return `<button class="add-btn" type="button" data-add="${id}" aria-label="${t("add_aria")}">+</button>`;
  return `<span class="mini-step"><button type="button" data-dec="${id}" aria-label="${t("qty_dec")}">−</button><b>${q}</b><button type="button" data-add="${id}" aria-label="${t("qty_inc")}">+</button></span>`;
}
onCart(() => $$("[data-act-for]").forEach(el => { el.innerHTML = actHTML(+el.dataset.actFor); }));

/* ---------- clicks ---------- */
document.addEventListener("click", e => {
  const tab = e.target.closest("[data-tab]");
  if (tab) { if (query) { query = ""; search.value = ""; } go(tab.dataset.tab === "all" ? "#" : `#cat-${tab.dataset.tab}`); return; }
  const add = e.target.closest("[data-add]");
  if (add) { addDirect(+add.dataset.add); return; }
  const dec = e.target.closest("[data-dec]");
  if (dec) { decProduct(+dec.dataset.dec); return; }
  const col = e.target.closest("[data-collapse]");
  if (col) {
    const sec = col.closest(".msec"), closed = !sec.classList.contains("closed");
    sec.classList.toggle("closed", closed); col.setAttribute("aria-expanded", String(!closed));
    setTimeout(spy, 320); return;   // platform: re-sync after the 320 ms collapse
  }
  const na = e.target.closest("[data-na]");
  if (na) { const g = na.closest(".na-group"), on = !g.classList.contains("open"); g.classList.toggle("open", on); na.setAttribute("aria-expanded", String(on)); }
});
$("#catPrev").addEventListener("click", () => $("#catTabs").scrollBy({ left: (lang === "ar" ? 1 : -1) * 260, behavior: "smooth" }));
$("#catNext").addEventListener("click", () => $("#catTabs").scrollBy({ left: (lang === "ar" ? -1 : 1) * 260, behavior: "smooth" }));

/* ---------- start: deep links from the home page, old /product links and the header search ---------- */
const qs = new URLSearchParams(location.search);
parseRoute();
const q0 = (qs.get("q") || "").trim();
if (q0) { search.value = q0; query = q0.toLowerCase(); }
renderLevels();
if (route.cat) requestAnimationFrame(onRoute);
else if (q0) requestAnimationFrame(() => scrollToKey("all", true));
const item = +qs.get("item");
if (item) { if (P[item]?.available) openItem(item); else toast(t("gone")); }
