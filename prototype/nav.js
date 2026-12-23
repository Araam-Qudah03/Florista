/* أزهار فلوريستا prototype — shopping navigation (Baianati, Step 4q).
   Shared by every storefront page (index, menu, checkout, booking), loaded right after shop.js.
   - Desktop / laptop (>= 1024 px): the header gets a wide search field and a second row with the shop's 10 categories
     (exact names, the owner's order). Each category opens a dropdown: its subcategories (the products' «القسم الفرعي»
     from the Products dashboard, when the owner has set any), its photo and product count, six of its products and
     «عرض الكل». Hover, keyboard focus or a first tap opens it; Escape closes it.
   - Phones and tablets (< 1024 px): a ☰ button opens a drawer from the right (inline-start, so it follows RTL) with
     search, the categories one under another, each expandable to its subcategories and products, and the ordering /
     contact / language links. The desktop row is never squeezed in.
   Links: category -> menu.html#cat-ID, subcategory -> menu.html#cat-ID/sub-NAME, product -> the item sheet
   (menu.html?item=ID where the sheet is not on the page). Search -> menu.html?q=TEXT. Everything comes from the
   catalogue (data.js + the owner's edits); nothing is hard-coded. */
(() => {
  "use strict";
  const { D, P, $, $$, esc, t, nm, priceHTML } = FL;
  const hdr = $("#hdr");
  if (!hdr) return;

  FL.strings({
    ar: { nv_all: "كل الأصناف", nv_menu: "القائمة", nv_close: "إغلاق القائمة", nv_view_all: "عرض الكل", nv_subs: "الأقسام",
      nv_from: "من هذا الصنف", nv_count: n => `${n} منتج`, nv_search_ph: "ابحث عن منتجك…", nv_search: "بحث",
      nv_open: n => `عرض أقسام ${n}`, nv_call: "اتصل بنا", nv_wa: "واتساب", nv_lang: "English", nv_cats: "الأصناف",
      nv_book: "يُحجز بموعد مسبق" },
    en: { nv_all: "All categories", nv_menu: "Menu", nv_close: "Close menu", nv_view_all: "View all", nv_subs: "Sections",
      nv_from: "From this category", nv_count: n => `${n} products`, nv_search_ph: "Search for a product…", nv_search: "Search",
      nv_open: n => `Show ${n}`, nv_call: "Call us", nv_wa: "WhatsApp", nv_lang: "العربية", nv_cats: "Categories",
      nv_book: "Booked in advance" }
  });
  const tr = (k, ...a) => { const s = t(k); return typeof s === "function" ? s(...a) : s; };
  const BOOK = [142, 146];
  const cats = [...D.categories].sort((a, b) => (a.sort ?? 0) - (b.sort ?? 0));
  const items = c => D.products.filter(p => p.cat === c.id && p.available);
  const subsOf = c => {
    const seen = new Map();
    items(c).forEach(p => { if (p.sub_ar && !seen.has(p.sub_ar)) seen.set(p.sub_ar, (FL.lang === "en" && p.sub_en) || p.sub_ar); });
    return [...seen].map(([key, label]) => ({ key, label }));
  };
  const catHref = c => `menu.html#cat-${c.id}`;
  const subHref = (c, s) => `menu.html#cat-${c.id}/sub-${encodeURIComponent(s.key)}`;
  const ICON = {
    search: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
    burger: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
    close: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>'
  };
  document.documentElement.classList.add("has-cats");

  /* ---------- header: ☰, search, category row ---------- */
  const logo = $(".hdr-logo", hdr), oldNav = $(".hdr-nav", hdr), actions = $(".hdr-actions", hdr);
  // Step 4r: «اطلب الآن» and «طرق الطلب» are not header links any more. Ordering itself is unchanged: the hero buttons,
  // the homepage «طرق الطلب» section, index.html#ways, the cart and checkout still open the same ordering choices.
  $$(".hdr-cta", hdr).forEach(el => el.parentNode.removeChild(el));
  const burger = document.createElement("button");
  burger.className = "ghost nv-burger"; burger.type = "button";
  burger.setAttribute("aria-controls", "navDrawer"); burger.setAttribute("aria-expanded", "false");
  logo.before(burger);
  const search = document.createElement("form");
  search.className = "hdr-search"; search.setAttribute("role", "search"); search.action = "menu.html";
  logo.after(search);
  const searchBtn = document.createElement("button");
  searchBtn.className = "ghost nv-search-btn"; searchBtn.type = "button";
  actions.prepend(searchBtn);
  const row = document.createElement("nav");
  row.className = "hdr-cats"; row.id = "hdrCats";
  hdr.append(row);

  const prodLink = p => `<a class="nv-prod" href="menu.html?item=${p.id}" data-item="${p.id}"><img src="${p.img}" alt="" loading="lazy" decoding="async" width="56" height="56"><span><b>${esc(nm(p))}</b><small>${priceHTML(p)}</small></span></a>`;

  function renderRow() {
    row.setAttribute("aria-label", t("nv_cats"));
    row.innerHTML = `<ul class="hc-list">
      <li><a class="hc-link hc-all" href="menu.html">${t("nv_all")}</a></li>
      ${cats.map(c => {
        const list = items(c), subs = subsOf(c);
        return `<li class="hc-item" data-cat="${c.id}">
          <a class="hc-link" href="${catHref(c)}" aria-haspopup="true" aria-expanded="false" aria-controls="hcDrop${c.id}">${esc(nm(c))}<i class="hc-chev" aria-hidden="true"></i></a>
          <div class="hc-drop" id="hcDrop${c.id}">
            <div class="hc-drop-in">
              <a class="hc-feat" href="${catHref(c)}"><img src="${c.tile}" alt="" loading="lazy" decoding="async" width="330" height="440"><span><b>${esc(nm(c))}</b><small>${tr("nv_count", list.length)}${BOOK.includes(c.id) ? ` · ${t("nv_book")}` : ""}</small></span></a>
              <div class="hc-col">
                ${subs.length ? `<p class="hc-h">${t("nv_subs")}</p><ul class="hc-subs">${subs.map(s => `<li><a href="${subHref(c, s)}">${esc(s.label)}</a></li>`).join("")}</ul>` : ""}
                <p class="hc-h">${t("nv_from")}</p>
                <div class="hc-prods">${list.slice(0, 6).map(prodLink).join("")}</div>
                <a class="btn primary sm hc-more" href="${catHref(c)}">${t("nv_view_all")} (${list.length})</a>
              </div>
            </div>
          </div></li>`;
      }).join("")}
    </ul>`;
  }
  function renderBits() {
    burger.setAttribute("aria-label", t("nv_menu")); burger.innerHTML = ICON.burger;
    searchBtn.setAttribute("aria-label", t("nv_search")); searchBtn.innerHTML = ICON.search;
    const v = $("input", search)?.value || new URLSearchParams(location.search).get("q") || "";
    search.innerHTML = `<input type="search" name="q" value="${esc(v)}" placeholder="${t("nv_search_ph")}" aria-label="${t("nv_search")}" enterkeyhint="search"><button type="submit" aria-label="${t("nv_search")}">${ICON.search}</button>`;
  }

  /* dropdowns: hover with a short intent delay, focus, first tap on touch screens; one open at a time */
  let openLi = null, hoverT = 0;
  function setOpen(li) {
    if (openLi === li) return;
    if (openLi) { openLi.classList.remove("open"); $(".hc-link", openLi).setAttribute("aria-expanded", "false"); }
    openLi = li;
    if (li) { li.classList.add("open"); $(".hc-link", li).setAttribute("aria-expanded", "true"); }
  }
  row.addEventListener("pointerover", e => {
    if (e.pointerType === "touch") return;
    const li = e.target.closest(".hc-item");
    clearTimeout(hoverT); hoverT = setTimeout(() => setOpen(li), li && openLi ? 0 : 90);
  });
  row.addEventListener("pointerleave", e => { if (e.pointerType === "touch") return; clearTimeout(hoverT); hoverT = setTimeout(() => setOpen(null), 160); });
  row.addEventListener("focusin", e => setOpen(e.target.closest(".hc-item")));
  row.addEventListener("focusout", e => { if (!row.contains(e.relatedTarget)) setOpen(null); });
  let lastPointer = "mouse";
  row.addEventListener("pointerdown", e => { lastPointer = e.pointerType; });
  row.addEventListener("click", e => {
    const top = e.target.closest(".hc-item > .hc-link");
    if (top && lastPointer === "touch" && openLi !== top.parentElement) { e.preventDefault(); setOpen(top.parentElement); return; }
    if (e.target.closest("a")) setOpen(null);
  });
  document.addEventListener("click", e => { if (openLi && !row.contains(e.target)) setOpen(null); });
  document.addEventListener("keydown", e => { if (e.key === "Escape" && openLi) { const a = $(".hc-link", openLi); setOpen(null); a.focus(); } });
  addEventListener("scroll", () => { if (openLi && lastPointer === "touch") setOpen(null); }, { passive: true });

  /* ---------- drawer (phones and tablets) ---------- */
  const dr = document.createElement("dialog");
  dr.className = "nv-drawer"; dr.id = "navDrawer";
  document.body.append(dr);
  const expanded = new Set();
  function renderDrawer() {
    dr.setAttribute("aria-label", t("nv_menu"));
    dr.innerHTML = `
      <div class="nd-head">
        <a class="nd-logo" href="index.html"><img src="img/brand/wordmark-pink.png" alt="Flò.Rista" width="110" height="28"></a>
        <button class="ghost nd-close" type="button" aria-label="${t("nv_close")}">${ICON.close}</button>
      </div>
      <form class="nd-search" role="search" action="menu.html"><input type="search" name="q" placeholder="${t("nv_search_ph")}" aria-label="${t("nv_search")}" enterkeyhint="search"><button type="submit" aria-label="${t("nv_search")}">${ICON.search}</button></form>
      <nav class="nd-nav" aria-label="${t("nv_cats")}">
        <a class="nd-top" href="index.html">${t("nav_home")}</a>
        <a class="nd-top" href="menu.html">${t("nv_all")}</a>
        <p class="nd-h">${t("nv_cats")}</p>
        <ul class="nd-list">${cats.map(c => {
          const list = items(c), subs = subsOf(c), open = expanded.has(c.id);
          return `<li class="nd-cat${open ? " open" : ""}" data-cat="${c.id}">
            <div class="nd-row"><a href="${catHref(c)}"><img src="${c.tile}" alt="" loading="lazy" width="40" height="40"><span>${esc(nm(c))}<small>${tr("nv_count", list.length)}</small></span></a>
              <button class="nd-tog" type="button" aria-expanded="${open}" aria-controls="ndSub${c.id}" aria-label="${esc(tr("nv_open", nm(c)))}"><i aria-hidden="true"></i></button></div>
            <div class="nd-sub" id="ndSub${c.id}"><div class="nd-sub-in">
              ${subs.map(s => `<a class="nd-sublink" href="${subHref(c, s)}">${esc(s.label)}</a>`).join("")}
              ${list.slice(0, 3).map(prodLink).join("")}
              <a class="nd-more" href="${catHref(c)}">${t("nv_view_all")} (${list.length}) ‹</a>
            </div></div></li>`;
        }).join("")}</ul>
      </nav>
      <div class="nd-foot">
        <button class="nd-top call-btn" type="button">${t("nv_call")}</button>
        <a class="nd-top" href="${esc(D.shop.whatsapp)}" target="_blank" rel="noopener">${t("nv_wa")}</a>
        <button class="nd-top lang" type="button">${t("nv_lang")}</button>
      </div>`;
  }
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  function openDrawer(focusSearch) {
    if (dr.open) return;
    renderDrawer();
    dr.showModal(); burger.setAttribute("aria-expanded", "true");
    document.documentElement.classList.add("nd-lock");
    requestAnimationFrame(() => requestAnimationFrame(() => dr.classList.add("in")));
    if (focusSearch) setTimeout(() => $(".nd-search input", dr).focus(), reduced ? 0 : 260); else $(".nd-close", dr).focus();
  }
  function closeDrawer() {
    if (!dr.open) return;
    dr.classList.remove("in"); burger.setAttribute("aria-expanded", "false");
    document.documentElement.classList.remove("nd-lock");
    setTimeout(() => dr.open && dr.close(), reduced ? 0 : 280);
  }
  burger.addEventListener("click", () => openDrawer(false));
  searchBtn.addEventListener("click", () => openDrawer(true));
  dr.addEventListener("cancel", e => { e.preventDefault(); closeDrawer(); });
  dr.addEventListener("close", () => { dr.classList.remove("in"); document.documentElement.classList.remove("nd-lock"); burger.setAttribute("aria-expanded", "false"); });
  dr.addEventListener("click", e => {
    if (e.target === dr || e.target.closest(".nd-close")) return closeDrawer();
    const tog = e.target.closest(".nd-tog");
    if (tog) {
      const li = tog.closest(".nd-cat"), id = +li.dataset.cat, on = !li.classList.contains("open");
      li.classList.toggle("open", on); tog.setAttribute("aria-expanded", on);
      on ? expanded.add(id) : expanded.delete(id);
      return;
    }
    // a link or an action inside the drawer: close it first (the language button re-renders the drawer itself)
    if (e.target.closest("a, [data-open], .call-btn")) closeDrawer();
  });
  addEventListener("resize", () => { if (dr.open && innerWidth >= 1024) closeDrawer(); });

  /* product links open the item sheet in place (shop.js); search goes to the categories page */
  document.addEventListener("click", e => {
    const a = e.target.closest("[data-item]");
    if (!a || e.metaKey || e.ctrlKey) return;
    e.preventDefault(); setOpen(null);
    const go = () => FL.openItem(+a.dataset.item);
    dr.open ? (closeDrawer(), setTimeout(go, reduced ? 0 : 300)) : go();
  });
  document.addEventListener("submit", e => {
    const f = e.target.closest(".hdr-search, .nd-search"); if (!f) return;
    const q = $("input", f).value.trim();
    e.preventDefault();
    if (!q) return $("input", f).focus();
    location.href = `menu.html?q=${encodeURIComponent(q)}`;
  });

  function render() { renderBits(); renderRow(); if (dr.open) renderDrawer(); }
  render();
  FL.onLang(render);
})();
