/* أزهار فلوريستا prototype — home page bouquet gallery (Baianati).
   Shows the bouquets the shop owner published in the "Homepage Showcase" dashboard (showcase-admin.html), in the
   owner's order. Hidden while nothing is published. Updates live when the dashboard changes (showcase.js). */
(() => {
  "use strict";
  const S = window.FLShowcase;
  const { $, esc, t } = FL;
  FL.strings({
    ar: { sc_eyebrow: "معرض المحل", sc_title: "من تنسيقاتنا", sc_sub: "باقات مختارة من أعمال المحل", sc_menu: "تصفّح الأصناف" },
    en: { sc_eyebrow: "Our gallery", sc_title: "From our atelier", sc_sub: "Bouquets picked from the shop's work", sc_menu: "Browse categories" }
  });
  const name = b => (FL.lang === "en" && b.name_en) ? b.name_en : b.name_ar;
  const desc = b => (FL.lang === "en" && b.desc_en) ? b.desc_en : b.desc_ar;
  let items = [], urls = new Map();

  function urlOf(b) {
    const k = `${b.id}:${b.updated}`;
    if (!urls.has(k)) urls.set(k, URL.createObjectURL(b.image));
    return urls.get(k);
  }
  function render() {
    const sec = $("#showcase");
    sec.hidden = !items.length;
    if (!items.length) return;
    $("#scEyebrow").textContent = t("sc_eyebrow"); $("#scTitle").textContent = t("sc_title"); $("#scSub").textContent = t("sc_sub");
    $("#scGrid").innerHTML = items.map((b, i) => `
      <li class="sc-item">
        <button class="sc-card" data-sc="${esc(b.id)}" aria-label="${esc(name(b))}">
          <span class="sc-img"><img src="${urlOf(b)}" alt="${esc(name(b))}" loading="lazy" decoding="async"></span>
          <span class="sc-no" aria-hidden="true">${String(i + 1).padStart(2, "0")}</span>
          <span class="sc-name">${esc(name(b))}</span>
          ${desc(b) ? `<span class="sc-desc">${esc(desc(b))}</span>` : ""}
        </button>
      </li>`).join("");
  }
  async function load() {
    try { items = await S.published(); } catch (e) { console.error("Showcase could not be read", e); items = []; }
    render();
    if (window.ScrollTrigger) ScrollTrigger.refresh();   // the section above the footer changed height
  }
  // Large view of one bouquet
  document.addEventListener("click", e => {
    const c = e.target.closest("[data-sc]"); if (!c) return;
    const b = items.find(x => x.id === c.dataset.sc); if (!b) return;
    FL.ensure("showcaseSheet", "sheet sc-sheet");
    FL.openSheet("#showcaseSheet", `
      <button class="sheet-x" data-close aria-label="${t("close")}">✕</button>
      <div class="sc-big"><img src="${urlOf(b)}" alt="${esc(name(b))}"></div>
      <div class="sc-big-t"><h2>${esc(name(b))}</h2>${desc(b) ? `<p>${esc(desc(b))}</p>` : ""}
        <a class="btn primary sm" href="menu.html">${t("sc_menu")}</a></div>`);
  });
  S.onChange(load);
  FL.onLang(render);
  load();
})();
