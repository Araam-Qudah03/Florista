/* أزهار فلوريستا storefront — header behaviour (Baianati).
   Ported from the approved prototype (prototype/nav.js, Steps 4p–4r). The markup is server-rendered
   (resources/views/partials/header.blade.php); this file adds the dropdowns, the drawer and the search. */
import { $, $$, reduced } from "./shop.js";

const hdr = $("#hdr");
const row = $("#hdrCats");
const dr = $("#navDrawer");
const burger = $(".nv-burger");

/* dropdowns: hover with a short intent delay, focus, first tap on touch screens; one open at a time */
let openLi = null, hoverT = 0, lastPointer = "mouse";
function setOpen(li) {
  if (openLi === li) return;
  if (openLi) { openLi.classList.remove("open"); $(".hc-link", openLi).setAttribute("aria-expanded", "false"); }
  openLi = li;
  if (li) { li.classList.add("open"); $(".hc-link", li).setAttribute("aria-expanded", "true"); }
}
if (row) {
  row.addEventListener("pointerover", e => {
    if (e.pointerType === "touch") return;
    const li = e.target.closest(".hc-item");
    clearTimeout(hoverT); hoverT = setTimeout(() => setOpen(li), li && openLi ? 0 : 90);
  });
  row.addEventListener("pointerleave", e => { if (e.pointerType === "touch") return; clearTimeout(hoverT); hoverT = setTimeout(() => setOpen(null), 160); });
  row.addEventListener("focusin", e => setOpen(e.target.closest(".hc-item")));
  row.addEventListener("focusout", e => { if (!row.contains(e.relatedTarget)) setOpen(null); });
  row.addEventListener("pointerdown", e => { lastPointer = e.pointerType; });
  row.addEventListener("click", e => {
    const top = e.target.closest(".hc-item > .hc-link");
    if (top && lastPointer === "touch" && openLi !== top.parentElement) { e.preventDefault(); setOpen(top.parentElement); return; }
    if (e.target.closest("a")) setOpen(null);
  });
  document.addEventListener("click", e => { if (openLi && !row.contains(e.target)) setOpen(null); });
  document.addEventListener("keydown", e => { if (e.key === "Escape" && openLi) { const a = $(".hc-link", openLi); setOpen(null); a.focus(); } });
  addEventListener("scroll", () => { if (openLi && lastPointer === "touch") setOpen(null); }, { passive: true });
}

/* drawer (phones and tablets) */
function openDrawer(focusSearch) {
  if (!dr || dr.open) return;
  dr.showModal(); burger?.setAttribute("aria-expanded", "true");
  document.documentElement.classList.add("nd-lock");
  requestAnimationFrame(() => requestAnimationFrame(() => dr.classList.add("in")));
  if (focusSearch) setTimeout(() => $(".nd-search input", dr).focus(), reduced ? 0 : 260); else $(".nd-close", dr).focus();
}
function closeDrawer() {
  if (!dr || !dr.open) return;
  dr.classList.remove("in"); burger?.setAttribute("aria-expanded", "false");
  document.documentElement.classList.remove("nd-lock");
  setTimeout(() => dr.open && dr.close(), reduced ? 0 : 280);
}
if (dr) {
  burger?.addEventListener("click", () => openDrawer(false));
  $(".nv-search-btn")?.addEventListener("click", () => openDrawer(true));
  dr.addEventListener("cancel", e => { e.preventDefault(); closeDrawer(); });
  dr.addEventListener("close", () => { dr.classList.remove("in"); document.documentElement.classList.remove("nd-lock"); burger?.setAttribute("aria-expanded", "false"); });
  dr.addEventListener("click", e => {
    if (e.target === dr || e.target.closest(".nd-close")) { closeDrawer(); return; }
    const tog = e.target.closest(".nd-tog");
    if (tog) {
      const li = tog.closest(".nd-cat"), on = !li.classList.contains("open");
      li.classList.toggle("open", on); tog.setAttribute("aria-expanded", on);
      return;
    }
    if (e.target.closest("a, .call-btn")) closeDrawer();
  });
  addEventListener("resize", () => { if (dr.open && innerWidth >= 1024) closeDrawer(); });
  // A product link inside the drawer opens the item sheet: close the drawer first
  addEventListener("fl:open-item", () => { setOpen(null); if (dr.open) { dr.classList.remove("in"); dr.close(); } });
}

/* search: an empty search stays put; on the menu page menu.js filters in place */
document.addEventListener("submit", e => {
  const f = e.target.closest(".hdr-search, .nd-search"); if (!f) return;
  if (!$("input", f).value.trim()) { e.preventDefault(); $("input", f).focus(); }
});

export { hdr };
