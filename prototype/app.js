/* أزهار فلوريستا home page prototype (Baianati): the scroll story. Nothing here sends an order or a message.
   Engine ported from baianati-reference/jolion/prototype/app.js. Ordering (cart, item sheet, cart bar, language,
   table session) is shared with the menu and checkout pages: prototype/shop.js. The menu is its own page,
   prototype/menu.html (Baianati Platform's UX). */
(() => {
  "use strict";
  const { D, P, $, $$, fmt, t, nm, ds, money, priceHTML, qs, esc } = FL;
  const clamp = v => Math.min(1, Math.max(0, v));

  FL.strings({
    ar: {
      skip: "تخطَّ القصة إلى المنيو", see_menu: "شوف المنيو",
      total: "المجموع", add_to_bag: "أضف للسلة", options_needed: "اختر الخيارات المطلوبة أولاً", required: "مطلوب",
      make_meal: "خليها وجبة", plain: "بدون إضافات", meal: "وجبة", qty: "الكمية",
      ch_delivery: "توصيل للبيت", ch_delivery_l: "الرسوم حسب المسافة: من {f} د.أ",
      ch_pickup: "استلام من المحل", ch_pickup_l: "بدون رسوم توصيل · إربد، دوار اليوسفي",
      ch_table: "على طاولتك", ch_table_on: "طاولتك جاهزة",
      ch_title: "كيف تحب أن تطلب؟", ch_pick_then_menu: "اختر طريقة الطلب، ثم اختر تنسيقك من المنيو.",
      menu_h: "تسوّق حسب المناسبة", menu_teaser: "كل التنسيقات في صفحة واحدة — اختر مناسبة أو تصفّح القائمة كاملة.", full_menu: "شوف المنيو كامل"
    },
    en: {
      skip: "Skip the story to the menu", see_menu: "See the menu",
      total: "Total", add_to_bag: "Add to cart", options_needed: "Pick the required options first", required: "Required",
      make_meal: "Make it a meal", plain: "No extras", meal: "Meal", qty: "Quantity",
      ch_delivery: "Home delivery", ch_delivery_l: "Fee by distance: from {f} JOD",
      ch_pickup: "Pickup from the shop", ch_pickup_l: "No delivery fee · Irbid, Al-Yousefi roundabout",
      ch_table: "At your table", ch_table_on: "Your table is set",
      ch_title: "How would you like to order?", ch_pick_then_menu: "Pick one, then choose your arrangement from the menu.",
      menu_h: "Shop by occasion", menu_teaser: "Every arrangement on one page — pick an occasion or see the whole menu.", full_menu: "See the whole menu"
    }
  });
  const lang = () => FL.lang;

  /* ---------- state ---------- */
  const session = FL.session;
  const state = {
    channel: session ? (session.street ? "street" : "table") : (sessionStorage.getItem("fl_channel") || null),
    build: { on: {}, pick: {} }, qty: {}
  };

  /* ---------- story panels: every scene comes from data/scenes.json ---------- */
  // ?scenes=draft previews data/scenes-draft.json (a package mapping not yet made live). Only data/scenes-*.json files.
  const draft = (qs.get("scenes") || "").match(/^[a-z0-9-]{1,40}$/);
  const SCENES_URL = draft ? `../data/scenes-${draft[0]}.json` : "../data/scenes.json";
  let story = null;   // { cfg, total, scenes: [{ def, el, panel, img, video, a, z, pa, pz }] }
  let BUILD = null;   // set up from the first scene with layout "build" (none for this shop: no product has options)
  const tx = o => (o && (o[lang()] ?? o.ar)) || "";
  const warned = new Set();
  const warn = msg => { if (!warned.has(msg)) { warned.add(msg); console.warn("scenes.json: " + msg); } };
  const visibleCats = () => D.categories.filter(c => D.products.some(p => p.cat === c.id && p.available));
  const okProduct = id => { const ok = !!(P[id] && P[id].available); if (!ok) warn(`product ${id} is missing or unavailable on the menu; skipped`); return ok; };
  const okCategory = id => { const ok = visibleCats().some(c => c.id === id); if (!ok) warn(`category ${id} is not on the menu; skipped`); return ok; };

  function buttonHTML(b) {
    const prod = b.action === "item" || b.action === "add_item";
    if (prod && !okProduct(b.product)) return "";
    const arg = b.action === "scene" ? `data-scene="${b.scene || ""}" data-at="${b.at || 0}"`
      : b.action === "menu" ? `data-cat="${b.category != null && okCategory(b.category) ? b.category : ""}"`
      : prod ? `data-product="${b.product}"` : "";
    return `<button class="btn ${b.style === "outline" ? "outline" : "primary"}" data-act="${b.action}" ${arg}>${tx(b.label)}</button>`;
  }
  const btnRow = (bs, first = "") => (bs && bs.length) || first ? `<div class="btn-row">${first}${(bs || []).map(buttonHTML).join("")}</div>` : "";

  /* build-your-order (kept from the engine for a future package; needs real products with options) */
  function setupBuild(def) {
    const c = def.build || {};
    if (!okProduct(c.base)) return null;
    const rows = [];
    if (c.meal && okProduct(c.meal)) rows.push({ key: "meal", id: c.meal, delta: () => P[c.meal].price - P[c.base].price, label: () => t("make_meal") });
    (c.addons || []).filter(okProduct).forEach(id => rows.push({ key: "a" + id, id, delta: () => P[id].price, label: () => nm(P[id]), req: P[id].options.find(g => g.required) || null }));
    return { scene: def.id, base: c.base, meal: c.meal, rows };
  }
  const isOn = r => !!state.build.on[r.key];
  const pickOf = r => r.req && r.req.values.find(v => v.id === state.build.pick[r.key]);
  const buildMain = () => (state.build.on.meal ? BUILD.meal : BUILD.base);
  const buildTotal = () => P[buildMain()].price + BUILD.rows.filter(r => r.key !== "meal" && isOn(r)).reduce((s, r) => s + r.delta() + (pickOf(r)?.price || 0), 0);
  function buildPanelHTML(d) {
    if (!BUILD) return "";
    const rows = BUILD.rows.map(r => {
      const on = isOn(r);
      let h = `<button class="opt" data-b="${r.key}" aria-pressed="${on}"><span class="nm">${r.label()}</span><span class="pr">+${fmt(r.delta())}</span><span class="ck">${on ? "✓" : "+"}</span></button>`;
      if (r.req && on) {
        const g = r.req, pick = state.build.pick[r.key];
        h += `<div class="sauces">${pick == null ? `<span class="need">${nm(g)} (${t("required")})</span>` : ""}${g.values.map(v => `<button class="sauce" data-b="${r.key}" data-v="${v.id}" aria-pressed="${pick === v.id}">${nm(v)}</button>`).join("")}</div>`;
      }
      return h;
    }).join("");
    return `<h2 class="d-l">${tx(d.text?.title)}</h2><div class="build-rows">${rows}</div>
      <div class="build-total"><span>${t("total")}</span> <b>${money(buildTotal())}</b></div>${btnRow(d.buttons)}`;
  }

  /* item: a real product with its real name, description and price; add to cart with a quantity */
  const qtyOf = id => state.qty[id] || 1;
  function itemPanelHTML(d) {
    const it = d.item || {};
    if (!okProduct(it.product)) return "";
    const p = P[it.product], q = qtyOf(p.id);
    return `${d.text?.title_accent ? `<p class="kicker">${tx(d.text.title_accent)}</p>` : ""}<h2 class="d-l">${tx(d.text?.title) || esc(nm(p))}</h2>
      ${ds(p) ? `<p class="lead desc">${esc(ds(p))}</p>` : ""}
      <div class="hero-buy"><span class="tag-price">${priceHTML(p, p.price * q)}</span>
        <div class="stepper" aria-label="${t("qty")}"><button class="ghost" data-act="qty" data-product="${p.id}" data-d="-1" aria-label="${t("qty_dec")}">−</button><span>${q}</span><button class="ghost" data-act="qty" data-product="${p.id}" data-d="1" aria-label="${t("qty_inc")}">+</button></div></div>
      ${btnRow(d.buttons, `<button class="btn primary" data-act="add_scene" data-scene="${d.id}">${t("add_to_bag")}</button>`)}`;
  }
  function addFromScene(d) {
    const it = d.item || {};
    const p = P[it.product];
    if (!p) return;
    if (p.options.length) { FL.openItem(p.id); return; }
    FL.addLine(p.id, qtyOf(p.id), []);
    FL.toast(t("added"));
  }

  /* occasions: the shop's real categories as photo tiles, each opening the menu at that category */
  function occasionsPanelHTML(d) {
    const ids = (d.occasions?.categories || []).filter(okCategory);
    const tiles = ids.map(id => { const c = D.categories.find(x => x.id === id);
      return `<a class="occ" href="menu.html#cat-${id}"><img src="${c.tile}" alt="" loading="lazy" width="330" height="440"><span>${esc(nm(c))}</span></a>`; }).join("");
    return `<h2 class="d-l">${tx(d.text?.title)}</h2>${d.text?.body ? `<p class="lead">${tx(d.text.body)}</p>` : ""}<div class="occ-grid">${tiles}</div>${btnRow(d.buttons)}`;
  }

  const textPanel = (tag, cls) => d => `<${tag} class="${cls}">${tx(d.text?.title)}</${tag}>${d.text?.body ? `<p class="lead">${tx(d.text.body)}</p>` : ""}${btnRow(d.buttons)}`;
  const PANEL_HTML = {
    hero: d => `<h1 class="d-xl"><span>${tx(d.text?.title)}</span>${d.text?.title_accent ? ` <em>${tx(d.text.title_accent)}</em>` : ""}</h1>${d.text?.body ? `<p class="lead">${tx(d.text.body)}</p>` : ""}${btnRow(d.buttons)}${d.text?.cue ? `<p class="cue">${tx(d.text.cue)}</p>` : ""}`,
    caption: textPanel("h2", "d-l"),
    feature: textPanel("h2", "d-l"),
    build: buildPanelHTML,
    item: itemPanelHTML,
    occasions: occasionsPanelHTML,
    channels: d => `<h2 class="d-l">${tx(d.text?.title)}</h2>${d.text?.body ? `<p class="lead">${tx(d.text.body)}</p>` : ""}<div class="ways">${waysHTML()}</div>${btnRow(d.buttons)}`
  };
  function renderStory() {
    if (!story) return;
    story.scenes.forEach(s => {
      const f = PANEL_HTML[s.def.layout];
      if (!f) warn(`scene "${s.def.id}" has unknown layout "${s.def.layout}"; its panel stays empty`);
      s.panel.innerHTML = f ? f(s.def) : "";
    });
  }
  $("#stage").addEventListener("click", e => {
    const b = e.target.closest("[data-b]");
    if (!b || !BUILD) return;
    const k = b.dataset.b;
    if (b.dataset.v) state.build.pick[k] = +b.dataset.v;
    else { state.build.on[k] = !state.build.on[k]; if (!state.build.on[k]) delete state.build.pick[k]; }
    renderStory();
  });

  /* ---------- channels (admin-audit: delivery ON, pickup ON; table QR and car units supported but not used) ---------- */
  const ICON = {
    delivery: '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 15V9l2-4h9l3 4h2a2 2 0 0 1 2 2v4"/><circle cx="7" cy="16.5" r="2"/><circle cx="17" cy="16.5" r="2"/><path d="M9 16.5h6M3 9h14"/></svg>',
    pickup: '<svg width="30" height="30" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>',
    table: '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/></svg>'
  };
  const minFee = Math.min(...D.shop.delivery_bands.map(b => b[2]));
  function waysHTML() {
    const tableOn = session && !session.street;
    return [
      ["delivery", t("ch_delivery"), t("ch_delivery_l").replace("{f}", minFee)],
      ["pickup", t("ch_pickup"), t("ch_pickup_l")],
      tableOn && ["table", `${t("ch_table")} — ${FL.tableLabel()}`, t("ch_table_on")]
    ].filter(Boolean).map(([k, a, b]) => `<button class="way" data-ch="${k}" aria-pressed="${state.channel === k}">${ICON[k]}<span><b>${a}</b><small>${b}</small></span><span class="arr" aria-hidden="true">→</span></button>`).join("");
  }
  // Delivery or pickup is remembered and preselected at checkout (the platform asks for it there); then the menu opens.
  function chooseChannel(k) {
    state.channel = k;
    if (!session) sessionStorage.setItem("fl_channel", k);
    FL.closeAll(); goMenu();
  }
  document.addEventListener("click", e => { const w = e.target.closest("[data-ch]"); if (w) chooseChannel(w.dataset.ch); });
  function openChannels() {
    FL.openSheet("#channelSheet", `<div class="sh-in"><div class="sh-top"><h2 class="sh-h" id="chTitle">${t("ch_title")}</h2><button class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <p class="hint">${t("ch_pick_then_menu")}</p><div class="ways">${waysHTML()}</div></div>`);
  }

  /* ---------- occasions teaser after the story (the menu is its own page) ---------- */
  function renderTeaser() {
    $("#teaserCats").innerHTML = [...visibleCats()].sort((a, b) => a.home_sort - b.home_sort)
      .map(c => `<a class="tz-cat" href="menu.html#cat-${c.id}"><span><img src="${c.img}" alt="" width="72" height="72" loading="lazy"></span>${esc(nm(c))}</a>`).join("");
  }

  /* ---------- navigation ---------- */
  function jumpToScene(id, at = 0) {
    if (!story) return;
    const s = story.scenes.find(x => x.def.id === id);
    if (staticMode) { (s || story.scenes[0]).el.scrollIntoView({ behavior: "smooth" }); return; }
    const beat = s ? s.a + at * (s.z - s.a) : 0;
    scrollTo({ top: $("#story").offsetTop + beat * beatPx(), behavior: reduced ? "auto" : "smooth" });
  }
  const goMenu = cat => { location.href = "menu.html" + (cat ? `#cat-${cat}` : ""); };
  document.addEventListener("click", e => {
    if (e.target.closest("[data-open=channels]")) { openChannels(); return; }
    const a = e.target.closest("[data-act]"); if (!a) return;
    e.preventDefault();
    const d = a.dataset;
    switch (d.act) {
      case "channels": openChannels(); break;
      case "bag": location.href = "checkout.html"; break;
      case "menu": goMenu(d.cat ? +d.cat : null); break;
      case "item": FL.openItem(+d.product); break;
      case "add_item": FL.addDirect(+d.product); break;
      case "scene": jumpToScene(d.scene, +d.at || 0); break;
      case "qty": state.qty[d.product] = Math.max(1, qtyOf(+d.product) + +d.d); renderStory(); break;
      case "add_scene": { const s = story.scenes.find(x => x.def.id === d.scene); if (s) addFromScene(s.def); break; }
      default: warn(`unknown button action "${d.act}"`);
    }
  });

  /* ---------- story engine (scroll length, fades, video scrub: all from scenes.json) ---------- */
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const conn = navigator.connection || {};
  const slow = conn.saveData || /(^|-)(2g|3g)$/.test(conn.effectiveType || "") || (navigator.deviceMemory && navigator.deviceMemory <= 2) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2);
  const staticMode = reduced || qs.has("static");
  const useVideo = !staticMode && !slow && !qs.has("novideo");
  if (staticMode) document.documentElement.classList.add("static");
  else gsap.registerPlugin(ScrollTrigger);
  const beatPx = () => innerHeight * ((story && story.cfg.beat_vh) || 29) / 100;
  const bgMix = window.gsap ? gsap.utils.interpolate("#2A2226", "#FBF7F2") : () => "";
  // How a poster moves while its scene has no video (local = 0..1 through the scene)
  const STILL = {
    push: l => `scale(${1.04 + l * 0.1}) translate3d(${(l - .5) * -2}%,0,0)`,
    float: l => `translate3d(0,${(1 - l) * 4}%,0) scale(${0.94 + l * 0.08})`,
    tilt: l => `translate3d(0,${(1 - l) * 4}%,0) scale(${0.94 + l * 0.08}) rotate(${(l - .5) * 4}deg)`
  };

  function buildStage(cfg) {
    story = { cfg, total: 0, scenes: [] };
    const stage = $("#stage");
    let a = 0;
    cfg.scenes.forEach((def, k) => {
      const m = def.media || {};
      const el = document.createElement("div");
      el.className = `scene ${def.theme === "studio" ? "studio" : "dark"} l-${def.layout}${m.poster || m.video ? "" : " no-media"}`;
      el.dataset.scene = def.id;
      el.innerHTML = `<div class="media${m.fit === "contain" ? " framed" : ""}">${m.poster ? `<img src="${m.poster}" alt="" ${k ? 'loading="lazy"' : 'fetchpriority="high"'}>` : ""}${m.video && useVideo ? `<video muted playsinline preload="auto"></video>` : ""}</div><div class="panel panel-${def.layout}"></div>`;
      stage.appendChild(el);
      const z = a + (+def.beats || 6), p = def.panel || { in: 0, out: z - a };
      story.scenes.push({ def, el, a, z, pa: a + p.in, pz: a + p.out, panel: $(".panel", el), img: $(".media img", el), video: $(".media video", el) });
      a = z;
    });
    story.total = a;
    $("#story").style.setProperty("--beats", a);
    document.documentElement.style.setProperty("--beat", (cfg.beat_vh || 29) + "vh");
  }

  const pending = new Map();
  function seek(v, time) {
    pending.set(v, time);
    if (!v.seeking && Math.abs(v.currentTime - time) > 0.001) v.currentTime = time;
  }
  // Each clip is downloaded whole and played from a Blob URL, so scrubbing works on servers without HTTP Range
  // (JO LION Step 2b lesson). The first two clips load at once; each later clip loads when the scene before it shows.
  function setupVideos() {
    const mobile = matchMedia("(max-width: 820px)").matches;
    story.scenes.forEach((s, k) => {
      const v = s.video; if (!v) return;
      const m = s.def.media;
      const fail = why => { warn(`video for scene "${s.def.id}" did not load (${why}); the poster stays`); v.remove(); s.video = null; };
      v.addEventListener("loadedmetadata", () => { v.parentElement.classList.add("has-video"); render(cur_b); }, { once: true });
      v.addEventListener("error", () => fail("decode"), { once: true });
      v.addEventListener("seeked", () => { const t2 = pending.get(v); if (t2 != null && Math.abs(v.currentTime - t2) > 0.001) v.currentTime = t2; });
      s.loadVideo = () => {
        if (s.loading) return; s.loading = true;
        fetch((mobile && m.video_mobile) || m.video)
          .then(r => { if (!r.ok) throw new Error("HTTP " + r.status); return r.blob(); })
          .then(b => { if (s.video) v.src = URL.createObjectURL(b); })
          .catch(e => fail(e.message));
      };
      if (k < 2) s.loadVideo();
    });
  }

  let cur_b = 0, onStory = true;
  function render(b) {
    cur_b = b;
    const S = story.scenes, last = S.length - 1, fps = story.cfg.fps || 24;
    let st = 0;
    S.forEach((s, k) => {
      const local = clamp((b - s.a) / (s.z - s.a));
      let op = k ? clamp((b - s.a + 0.3) / 0.6) : 1;
      if (k < last && b > s.z + 0.3) op = 0;
      s.el.style.opacity = op;
      s.el.classList.toggle("on", op > 0.001);
      if (op > 0) { s.loadVideo && s.loadVideo(); S[k + 1]?.loadVideo?.(); }   // this clip (after a jump) and the next one, in time
      st = st * (1 - op) + (s.def.theme === "studio" ? op : 0);   // later scenes cover earlier ones
      const v = s.video, m = s.def.media || {};
      if (v && v.parentElement.classList.contains("has-video")) {
        if (op > 0 && v.readyState >= 1) {
          const t0 = +m.start || 0, t1 = m.end != null ? +m.end : v.duration - 0.05;
          seek(v, Math.round((t0 + local * (t1 - t0)) * fps) / fps);
        }
      } else if (s.img) {
        s.img.style.transform = (STILL[m.still_motion] || STILL.push)(local);
      }
      const po = Math.min(clamp((b - s.pa) * 2), clamp((s.pz - b) * 2));
      s.panel.style.opacity = po;
      s.panel.style.transform = `translate3d(0,${(1 - po) * 40}px,0)`;
      s.panel.style.pointerEvents = po > 0.5 ? "auto" : "none";
    });
    $("#stage").style.background = bgMix(st);
    // Header follows the stage: light text over dark photo scenes, ink over light scenes and after the story
    document.documentElement.classList.toggle("hdr-on-dark", onStory && st < 0.5);
    $("#progress").style.width = clamp(b / story.total) * 100 + "%";
  }

  function heroCaption(h) {
    const el = story.scenes[0].el;
    let cap = $(".hero-cap", el);
    const title = h && ((FL.lang === "en" && h.title_en) || h.title_ar), text = h && ((FL.lang === "en" && h.text_en) || h.text_ar);
    if (!title && !text) { cap && cap.remove(); return; }
    if (!cap) { cap = document.createElement("p"); cap.className = "hero-cap"; el.appendChild(cap); }
    cap.innerHTML = `${title ? `<b>${esc(title)}</b>` : ""}${text ? `<span>${esc(text)}</span>` : ""}`;
  }

  async function initStory() {
    let cfg;
    try {
      const r = await fetch(SCENES_URL, { cache: "no-cache" });
      if (!r.ok) throw new Error("HTTP " + r.status);
      cfg = await r.json();
      if (!Array.isArray(cfg.scenes) || !cfg.scenes.length) throw new Error("no scenes");
    } catch (err) {
      console.error("The story could not load data/scenes.json; the page shows the occasions and the menu link only.", err);
      $("#story").hidden = true;
      return;
    }
    // Owner's main image (Homepage Management, home-media.js): shown as the first scene's photo instead of the
    // scenes.json poster, with its optional title / promo text as a caption. scenes.json itself is not changed.
    const first = cfg.scenes[0], storyPoster = first.media?.poster || null;
    const own = window.FLHome ? await FLHome.hero().catch(() => null) : null;
    if (own) first.media = { ...(first.media || {}), poster: FLHome.src(own.image), video: null, video_mobile: null };
    buildStage(cfg);
    heroCaption(own);
    if (window.FLHome) FLHome.onChange(async () => {
      const h = await FLHome.hero().catch(() => null), img = story.scenes[0].img;
      if (img) img.src = h ? FLHome.src(h.image) : storyPoster;
      heroCaption(h);
    });
    if (window.FLHome) FL.onLang(async () => heroCaption(await FLHome.hero().catch(() => null)));
    const bdef = cfg.scenes.find(s => s.layout === "build");
    BUILD = bdef ? setupBuild(bdef) : null;
    renderStory();
    if (staticMode) { story.scenes.forEach(s => s.el.classList.add("on")); return; }
    if (useVideo) setupVideos();
    const lerp = cfg.scroll_lerp || 0.38;
    let target = 0, smooth = 0, raf = 0;
    const tick = () => {
      const d = target - smooth;
      smooth = Math.abs(d) < 0.002 || Math.abs(d) > 9 ? target : smooth + d * lerp;
      render(smooth);
      raf = smooth === target ? 0 : requestAnimationFrame(tick);
    };
    ScrollTrigger.create({
      trigger: "#story", start: "top top", end: "bottom bottom",
      onUpdate: self => { target = self.progress * story.total; if (!raf) raf = requestAnimationFrame(tick); },
      onToggle: self => { onStory = self.isActive || self.progress < 1; render(cur_b); },
      onRefresh: self => { target = smooth = self.progress * story.total; render(smooth); }
    });
    render(0);
    ScrollTrigger.refresh();
  }

  /* ---------- boot ---------- */
  function bump() { if (!reduced && window.gsap) gsap.fromTo(".bag-count", { scale: 1 }, { scale: 1.25, duration: .15, yoyo: true, repeat: 1, ease: "back.out(3)" }); }
  FL.onLang(() => { document.title = `${lang() === "ar" ? D.shop.name_ar : D.shop.name_en} — ${lang() === "ar" ? D.shop.tagline_ar : D.shop.tagline_en}`; renderStory(); renderTeaser(); if (window.ScrollTrigger && !staticMode) ScrollTrigger.refresh(); });
  FL.onCart(bump);
  FL.applyLang();
  FL.maybeQrPop();
  initStory();
  if (location.hash === "#ways") openChannels();
})();
