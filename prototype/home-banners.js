/* أزهار فلوريستا prototype — home page featured banners (Baianati).
   A carousel of the banners the owner published in Homepage Management (home-media.js), in the owner's order,
   right after the story. Hidden while there are none. Swipe / arrows / dots; auto-advances every 6 s (paused on
   hover, touch, focus, hidden tab and reduced motion). Updates live when the dashboard changes. */
(() => {
  "use strict";
  const H = window.FLHome;
  const { $, esc, t } = FL;
  FL.strings({
    ar: { bn_label: "مجموعات مميّزة", bn_prev: "السابق", bn_next: "التالي", bn_go: "الصورة", bn_menu: "تصفّح المنيو" },
    en: { bn_label: "Featured collections", bn_prev: "Previous", bn_next: "Next", bn_go: "Slide", bn_menu: "Browse the menu" }
  });
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const pick = (r, k) => (FL.lang === "en" && r[k + "_en"]) || r[k + "_ar"] || "";
  let items = [], idx = 0, timer = 0, paused = false;

  function render() {
    const sec = $("#banners");
    sec.hidden = !items.length;
    if (!items.length) return;
    sec.setAttribute("aria-label", t("bn_label"));
    $("#bnTrack").innerHTML = items.map((r, i) => {
      const title = pick(r, "title"), text = pick(r, "text");
      return `<li class="bn-slide" aria-roledescription="slide" aria-label="${i + 1} / ${items.length}">
        <img src="${H.src(r.image)}" alt="${esc(title)}" ${i ? 'loading="lazy"' : ""} decoding="async">
        ${title || text ? `<div class="bn-cap">${title ? `<h3>${esc(title)}</h3>` : ""}${text ? `<p>${esc(text)}</p>` : ""}<a class="btn primary sm" href="menu.html">${t("bn_menu")}</a></div>` : ""}
      </li>`;
    }).join("");
    const many = items.length > 1;
    $("#bnPrev").hidden = $("#bnNext").hidden = $("#bnDots").hidden = !many;
    $("#bnPrev").setAttribute("aria-label", t("bn_prev")); $("#bnNext").setAttribute("aria-label", t("bn_next"));
    $("#bnDots").innerHTML = items.map((_, i) => `<button type="button" data-dot="${i}" aria-label="${t("bn_go")} ${i + 1}"></button>`).join("");
    idx = Math.min(idx, items.length - 1);
    go(idx, true);
  }
  // Slides sit in a horizontal scroll-snap track; RTL scrolls to negative offsets, so use the slide's own position
  function go(i, instant) {
    if (!items.length) return;
    idx = (i + items.length) % items.length;
    const track = $("#bnTrack"), slide = track.children[idx];
    if (slide) track.scrollTo({ left: slide.offsetLeft - (track.clientWidth - slide.clientWidth) / 2, behavior: instant || reduced ? "auto" : "smooth" });
    [...$("#bnDots").children].forEach((d, k) => d.setAttribute("aria-current", k === idx ? "true" : "false"));
    restart();
  }
  function restart() {
    clearInterval(timer);
    if (reduced || items.length < 2) return;
    timer = setInterval(() => { if (!paused && !document.hidden) go(idx + 1); }, 6000);
  }
  // Keep idx in step when the guest swipes
  let st = 0;
  $("#bnTrack").addEventListener("scroll", () => {
    clearTimeout(st);
    st = setTimeout(() => {
      const track = $("#bnTrack"), mid = track.getBoundingClientRect().left + track.clientWidth / 2;
      let best = 0, bd = Infinity;
      [...track.children].forEach((c, k) => { const r = c.getBoundingClientRect(), d = Math.abs(r.left + r.width / 2 - mid); if (d < bd) { bd = d; best = k; } });
      if (best !== idx) { idx = best; [...$("#bnDots").children].forEach((d, k) => d.setAttribute("aria-current", k === idx ? "true" : "false")); restart(); }
    }, 120);
  }, { passive: true });
  const dir = () => (document.dir === "rtl" ? -1 : 1);
  $("#bnPrev").addEventListener("click", () => go(idx - 1));
  $("#bnNext").addEventListener("click", () => go(idx + 1));
  $("#bnDots").addEventListener("click", e => { const d = e.target.closest("[data-dot]"); if (d) go(+d.dataset.dot); });
  const sec = $("#banners");
  ["mouseenter", "focusin", "touchstart"].forEach(ev => sec.addEventListener(ev, () => { paused = true; }, { passive: true }));
  ["mouseleave", "focusout", "touchend"].forEach(ev => sec.addEventListener(ev, () => { paused = false; }, { passive: true }));
  sec.addEventListener("keydown", e => { if (e.key === "ArrowLeft") go(idx - dir()); if (e.key === "ArrowRight") go(idx + dir()); });

  async function load() {
    try { items = await H.banners(); } catch (e) { console.error("Home banners could not be read", e); items = []; }
    render();
    if (window.ScrollTrigger) ScrollTrigger.refresh();
  }
  H.onChange(load);
  FL.onLang(render);
  load();
})();
