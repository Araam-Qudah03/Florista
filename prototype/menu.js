/* أزهار فلوريستا prototype — menu page (Baianati).
   Same UX and behaviour as Baianati Platform's /menu (source/platform-pages/menu.*.html): sticky category tabs
   ("All" first), every category as a section on one page, scroll-spy that follows the section under the tab bar and
   slides the tab bar, tap a tab to scroll to its section, collapsible sections with item counts, unavailable items
   grouped and disabled, list-row cards with + that turns into − n +, the item sheet and the cart bar (shop.js). */
(() => {
  "use strict";
  const { D, P, $, $$, esc, t, nm, ds, qs, priceHTML } = FL;

  FL.strings({
    ar: {
      mp_title: "أصناف", mp_sub: "تصفّح تنسيقاتنا واختر ما يعبّر عنك", search_ph: "ابحث عن منتجك…", search_btn: "بحث",
      all: "كل الأصناف", no_found: "لم يتم العثور على منتجات.", page_title: "أصناف",
      cats_h: "اختر الصنف", subs_h: "اختر القسم", other_sub: "منتجات أخرى", crumb_root: "أصناف"
    },
    en: {
      mp_title: "Categories", mp_sub: "Browse our arrangements and pick the one that speaks for you", search_ph: "Search for a product…", search_btn: "Search",
      all: "All categories", no_found: "No products found.", page_title: "Categories",
      cats_h: "Choose a category", subs_h: "Choose a section", other_sub: "Other products", crumb_root: "Categories"
    }
  });

  // Counts orderable items only, as the platform does (data-product-count; unavailable ones get their own group line).
  // Platform wording ("33 منتجات", "منتج واحد غير متوفر حالياً") with Arabic number agreement (BRIEF §8.5).
  function countText(n) {
    if (FL.lang !== "ar") return `${n} ${n === 1 ? "item" : "items"}`;
    return n === 1 ? "منتج واحد" : n === 2 ? "منتجان" : n <= 10 ? `${n} منتجات` : `${n} منتجاً`;
  }
  function naText(n) {
    if (FL.lang !== "ar") return `${n} ${n === 1 ? "item" : "items"} not available right now`;
    return n === 1 ? "منتج واحد غير متوفر حالياً" : n === 2 ? "منتجان غير متوفرين حالياً"
      : n <= 10 ? `${n} منتجات غير متوفرة حالياً` : `${n} منتجاً غير متوفر حالياً`;
  }

  const cats = D.categories.filter(c => D.products.some(p => p.cat === c.id));
  const catOf = Object.fromEntries(cats.map(c => [c.id, c]));
  const itemsOf = c => D.products.filter(p => p.cat === c.id);
  const collapsed = new Set();     // sections the guest closed
  const naOpen = new Set();        // unavailable groups the guest opened
  let query = "";

  /* ---------- levels (Step 4h): categories -> subcategories -> products ----------
     menu.html            first screen: the main categories only
     menu.html#cat-137    a category: its subcategories when it has any, otherwise its products
     menu.html#cat-137/sub-<name>  the products of one subcategory ("sub-" alone = products without a subcategory)
     Subcategories come from the owner's Products dashboard (product field sub_ar); the platform has none. */
  const subKey = p => p && p.sub_ar ? encodeURIComponent(p.sub_ar) : "";
  const subName = p => (FL.lang === "en" && p.sub_en) || p.sub_ar || "";
  function subsOf(c) {
    const m = new Map();
    itemsOf(c).forEach(p => { const k = subKey(p); if (!m.has(k)) m.set(k, { key: k, name: k ? subName(p) : t("other_sub"), items: [] }); m.get(k).items.push(p); });
    const list = [...m.values()];
    return list.some(x => x.key) ? list.sort((a, b) => (a.key ? 0 : 1) - (b.key ? 0 : 1)) : [];
  }
  let route = { cat: null, sub: null };
  function parseRoute() {
    const m = location.hash.match(/^#cat-(\d+)(?:\/sub-(.*))?$/);
    route = m && catOf[+m[1]] ? { cat: +m[1], sub: m[2] === undefined ? null : m[2] } : { cat: null, sub: null };
  }
  const tileImg = items => (items.find(p => p.available) || items[0] || {}).img || "";
  function renderLevels() {
    const searching = !!query, c = route.cat ? catOf[route.cat] : null, subs = c ? subsOf(c) : [];
    const showCats = !searching && !c, showSubs = !!(!searching && c && subs.length && route.sub === null);
    $("#catGrid").hidden = !showCats; $("#catBar").hidden = showCats; $("#crumb").hidden = searching || !c;
    $("#subGrid").hidden = !showSubs; $("#sections").hidden = showCats || showSubs;
    if (showCats) {
      $("#catGrid").innerHTML = `<h2 class="lv-h">${t("cats_h")}</h2><div class="lv-grid">` + cats.map(k => {
        const its = itemsOf(k), n = its.filter(p => p.available).length;
        return `<a class="occ" href="#cat-${k.id}"><img src="${k.tile || k.img || tileImg(its)}" alt="" loading="lazy" decoding="async" width="330" height="440"><span>${esc(nm(k))}</span></a>`;
      }).join("") + `</div>`;
    }
    if (c) {
      const sub = route.sub !== null ? subs.find(x => x.key === route.sub) : null;
      $("#crumb").innerHTML = `<a href="#">${t("crumb_root")}</a><span aria-hidden="true">›</span>` +
        (sub ? `<a href="#cat-${c.id}">${esc(nm(c))}</a><span aria-hidden="true">›</span><b>${esc(sub.name)}</b>` : `<b>${esc(nm(c))}</b>`);
    }
    if (showSubs) {
      $("#subGrid").innerHTML = `<h2 class="lv-h">${esc(nm(c))}<small>${t("subs_h")}</small></h2><div class="lv-grid">` + subs.map(x =>
        `<a class="occ" href="#cat-${c.id}/sub-${x.key}"><img src="${tileImg(x.items)}" alt="" loading="lazy" decoding="async" width="330" height="440"><span>${esc(x.name)}</span></a>`).join("") + `</div>`;
    }
    applySearch();
  }
  function go(hash) { if (location.hash !== hash && !(hash === "#" && !location.hash)) location.hash = hash; else onRoute(); }
  function onRoute() {
    parseRoute(); renderLevels();
    // A category opens with its tab bar under the header; going back to the categories returns to the top
    const y = route.cat ? $("#catBar").getBoundingClientRect().top + scrollY - navBottom() : 0;
    if (route.cat || scrollY > y) scrollTo({ top: Math.max(0, y), behavior: "auto" });
  }
  addEventListener("hashchange", onRoute);

  /* ---------- render ---------- */
  function actHTML(p) {
    if (!p.available) return `<span class="na-tag">${t("unavailable")}</span>`;
    const q = FL.plainQty(p.id);
    if (!q) return `<button class="add-btn" data-add="${p.id}" aria-label="${t("add_aria")} ${esc(nm(p))}">+</button>`;
    return `<span class="mini-step"><button data-dec="${p.id}" aria-label="${t("qty_dec")}">−</button><b>${q}</b><button data-add="${p.id}" aria-label="${t("qty_inc")}">+</button></span>`;
  }
  // Search text as on the platform (data-search-text): name, description and category, both languages
  const searchText = p => [p.name_ar, p.name_en, p.desc_ar, p.desc_en, catOf[p.cat]?.name_ar, catOf[p.cat]?.name_en].join(" ").toLowerCase();
  // Menu card (2026-12-22): photo on top, then the name and, right under it, the price in a soft badge, both centred.
  // The item's place in its section ("01") and the + / stepper sit on the photo so name and price stay together.
  // One template for every product, so every category (and any product added later) gets the same card.
  // Same data, actions and item sheet as the platform's list row.
  const rowHTML = (p, i) => `
    <article class="row${p.available ? "" : " na"}" data-id="${p.id}" data-search="${esc(searchText(p))}">
      <button class="row-open" data-open="${p.id}" ${p.available ? "" : "disabled"} aria-label="${esc(nm(p))}"></button>
      <div class="row-img"><img src="${p.img}" alt="" loading="lazy" decoding="async" width="220" height="340">
        <span class="row-no" aria-hidden="true">${String(i + 1).padStart(2, "0")}</span>
        <span class="row-act" data-act-for="${p.id}">${actHTML(p)}</span></div>
      <div class="row-body">
        <h3>${esc(nm(p))}</h3>
        <span class="row-price">${priceHTML(p)}</span>
        ${ds(p) ? `<p>${esc(ds(p))}</p>` : ""}
      </div>
    </article>`;
  function renderTabs() {
    $("#catTabs").innerHTML = `<button class="cat-tab" data-tab="all"><span>${t("all")}</span></button>` +
      cats.map(c => `<button class="cat-tab" data-tab="${c.id}"><span>${esc(nm(c))}</span></button>`).join("");
    markTab(active, false);
  }
  function renderSections() {
    $("#sections").innerHTML = cats.map(c => {
      const all = itemsOf(c), on = all.filter(p => p.available), off = all.filter(p => !p.available);
      const open = !collapsed.has(c.id);
      return `<section class="msec${open ? "" : " closed"}" id="cat-${c.id}" data-sec="${c.id}">
        <button class="msec-h" data-collapse="${c.id}" aria-expanded="${open}" aria-controls="secList-${c.id}">
          <span class="msec-t"><img class="msec-mark" src="img/brand/emblem-pink.png" alt="" width="30" height="28"><span class="msec-title">${esc(nm(c))}</span><span class="msec-count">${countText(on.length)}</span></span>
          <span class="chev" aria-hidden="true"></span></button>
        <div class="msec-body" id="secList-${c.id}"><div class="msec-in">
          ${on.map(rowHTML).join("")}
          ${off.length ? `<div class="na-group${naOpen.has(c.id) ? " open" : ""}">
            <button class="na-h" data-na="${c.id}" aria-expanded="${naOpen.has(c.id)}"><span>${naText(off.length)}</span><span class="chev" aria-hidden="true"></span></button>
            <div class="na-list">${off.map((p, i) => rowHTML(p, on.length + i)).join("")}</div></div>` : ""}
        </div></div></section>`;
    }).join("");
    applySearch();
  }
  function renderActs() { $$("[data-act-for]").forEach(el => { el.innerHTML = actHTML(P[+el.dataset.actFor]); }); }

  /* ---------- search (filters rows inside the sections; tabs stay) ---------- */
  function applySearch() {
    let shown = 0;
    const one = !query && route.cat;   // one category (or one subcategory) on screen
    $$(".msec").forEach(sec => {
      let n = 0;
      if (one && +sec.dataset.sec !== route.cat) { sec.hidden = true; return; }
      $$(".row", sec).forEach(r => {
        const ok = query ? r.dataset.search.includes(query) : route.sub === null || subKey(P[+r.dataset.id]) === route.sub;
        r.hidden = !ok; if (ok) n++;
      });
      if (one) { const cnt = $(".msec-count", sec); if (cnt) cnt.textContent = countText($$(".msec-in > .row:not([hidden])", sec).length); }
      const g = $(".na-group", sec);
      if (g) { g.hidden = !$$(".na-list .row", g).some(r => !r.hidden); if (query && !g.hidden) g.classList.add("open"); }
      sec.hidden = !n; shown += n;
    });
    $("#empty").hidden = shown > 0 || (!query && !route.cat) || !$("#subGrid").hidden;
    $("#empty").textContent = t("no_found");
    spy();
  }
  let searchTimer = 0;
  $("#search").addEventListener("input", e => { clearTimeout(searchTimer); searchTimer = setTimeout(() => { query = e.target.value.trim().toLowerCase(); renderLevels(); }, 200); });
  $("#searchForm").addEventListener("submit", e => { e.preventDefault(); query = $("#search").value.trim().toLowerCase(); renderLevels(); if (query) scrollToKey("all"); });

  /* ---------- scroll-spy (platform: bindMenuScrollCategorySync / syncActiveCategoryFromScroll / activateCategoryTab) ---------- */
  // getMenuStickyOffset = header (+ QR bar) + tab bar + 12 px. A section is active once its header passes
  // offset + 16 px. "All" stays active until the guest has scrolled (> 8 px) and the first header has passed.
  let active = "all", lock = null, lockTimer = 0, raf = 0, scrolled = false;
  const navBottom = () => Math.max(0, ...["#hdr", "#tableBar"].map(s => $(s)).filter(el => el && !el.hidden).map(el => el.getBoundingClientRect().bottom));
  const stickyOffset = () => navBottom() + $("#catBar").offsetHeight + 12;
  function markTab(key, slide = true) {
    active = String(key);
    $$(".cat-tab").forEach(b => { const on = b.dataset.tab === active; b.classList.toggle("on", on); if (on) b.setAttribute("aria-current", "true"); else b.removeAttribute("aria-current"); });
    if (!slide) return;
    // Slide the tab bar sideways only when the active tab is not fully visible (platform: 8 px margin, centred)
    const strip = $("#catTabs"), tab = $(`.cat-tab[data-tab="${active}"]`);
    if (!tab) return;
    const sr = strip.getBoundingClientRect(), tr = tab.getBoundingClientRect();
    if (tr.left < sr.left + 8 || tr.right > sr.right - 8) {
      strip.scrollBy({ left: (tr.left + tr.width / 2) - (sr.left + sr.width / 2), behavior: "smooth" });
    }
  }
  function sync() {
    raf = 0;
    if (!query) { const k = route.cat ? String(route.cat) : "all"; if (k !== active) markTab(k); return; }   // levels: the tab is the open category
    if (lock) { if (active !== lock) markTab(lock); return; }   // click lock pins the tapped tab
    const line = stickyOffset() + 16;
    let key = "all";
    if (scrolled) {
      for (const sec of $$(".msec:not([hidden])")) {
        if ($(".msec-h", sec).getBoundingClientRect().top <= line) key = sec.dataset.sec; else break;
      }
    }
    if (key !== active) markTab(key);
  }
  // Every scroll asks for a sync on the next frame; a 140 ms scroll-end timer syncs once more directly (platform),
  // so the tab is right where frames are throttled.
  let endTimer = 0;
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
    // Lock the spy on the tapped tab while the smooth scroll runs (platform: 1100 ms click lock)
    lock = key; clearTimeout(lockTimer); lockTimer = setTimeout(() => { lock = null; spy(); }, instant ? 50 : 1100);
    markTab(key);
    if (key !== "all") {
      if (target.hidden) return;
      if (collapsed.has(+key)) { collapsed.delete(+key); target.classList.remove("closed"); $(".msec-h", target).setAttribute("aria-expanded", "true"); } // platform expandMenuCategory
    }
    // A category lands with its header under the tab bar; "All" goes to the top of the list (platform menu-all-anchor)
    const y = target.getBoundingClientRect().top + scrollY - stickyOffset();
    scrollTo({ top: Math.max(0, y), behavior: instant ? "auto" : "smooth" });
  }

  /* ---------- clicks ---------- */
  document.addEventListener("click", e => {
    const tab = e.target.closest("[data-tab]");
    if (tab) { if (query) { query = ""; $("#search").value = ""; } go(tab.dataset.tab === "all" ? "#" : `#cat-${tab.dataset.tab}`); return; }
    const add = e.target.closest("[data-add]");
    if (add) { FL.addDirect(+add.dataset.add); return; }
    const dec = e.target.closest("[data-dec]");
    if (dec) { FL.decProduct(+dec.dataset.dec); return; }
    const open = e.target.closest("[data-open]");
    if (open && !open.disabled) { FL.openItem(+open.dataset.open); return; }
    const col = e.target.closest("[data-collapse]");
    if (col) {
      const id = +col.dataset.collapse, sec = col.closest(".msec");
      if (collapsed.has(id)) collapsed.delete(id); else collapsed.add(id);
      sec.classList.toggle("closed", collapsed.has(id)); col.setAttribute("aria-expanded", !collapsed.has(id));
      setTimeout(spy, 320); return;   // platform: re-sync after the 320 ms collapse
    }
    const na = e.target.closest("[data-na]");
    if (na) {
      const id = +na.dataset.na, g = na.closest(".na-group");
      if (naOpen.has(id)) naOpen.delete(id); else naOpen.add(id);
      g.classList.toggle("open", naOpen.has(id)); na.setAttribute("aria-expanded", naOpen.has(id));
    }
  });
  // Desktop arrows slide the tab bar
  $("#catPrev").addEventListener("click", () => $("#catTabs").scrollBy({ left: (FL.lang === "ar" ? 1 : -1) * 260, behavior: "smooth" }));
  $("#catNext").addEventListener("click", () => $("#catTabs").scrollBy({ left: (FL.lang === "ar" ? -1 : 1) * 260, behavior: "smooth" }));

  FL.onCart(renderActs);
  FL.onLang(() => { document.title = `${FL.lang === "ar" ? D.shop.name_ar : D.shop.name_en} — ${t("page_title")}`; renderTabs(); renderSections(); renderLevels(); });
  parseRoute();
  FL.applyLang();
  FL.maybeQrPop();

  // Deep links from the home page: menu.html#cat-140 opens at that section; menu.html?item=3101 opens the item sheet
  if (route.cat) requestAnimationFrame(onRoute);
  // Step 4q: the header search (every page) opens menu.html?q=TEXT with the results
  const q0 = (qs.get("q") || "").trim();
  if (q0) { $("#search").value = q0; query = q0.toLowerCase(); renderLevels(); requestAnimationFrame(() => scrollToKey("all")); }
  const item = +qs.get("item");
  if (item && P[item]) FL.openItem(item);
})();
