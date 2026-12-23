/* أزهار فلوريستا prototype — homepage sections settings (Baianati, Step 4h).
   The owner's "Homepage Management" controls which sections show, their order, their titles, the featured and
   best-seller products, the "why us" points and the customer reviews. Two copies: "draft" (edited in the dashboard,
   seen with index.html?preview=1) and "published" (what customers see). Publishing copies draft → published.
   Prototype: this browser's IndexedDB ("florista_home_cfg": kv, reviews); the real site (Step 5) uses MySQL.

   Config: { order: [key], hidden: { key: bool }, texts: { key: { title_ar, title_en, sub_ar, sub_en } },
             featured: [productId], bestsellers: [productId], why: [{ title_ar, title_en, text_ar, text_en }] }
   Review: { id, name, rating 1–5, text, source: "customer" | "owner", approved, sort, created } */
(() => {
  "use strict";
  const DB = "florista_home_cfg";
  const SECTIONS = {
    slider: "سلايدر إضافي (نفس صور الواجهة)", featured: "باقات مختارة", occasions: "تسوّق حسب المناسبة", bestsellers: "الأكثر طلباً",
    showcase: "معرض الباقات", gallery: "شريط الصور المتحرك", reviews: "آراء الزبائن", why: "لماذا فلوريستا"
  };
  // Default texts come from the approved story (data/scenes.json) and the shop's own pages; nothing is invented.
  const DEFAULT = {
    order: ["slider", "featured", "occasions", "bestsellers", "showcase", "gallery", "reviews", "why"],
    hidden: { slider: true },   // Step 4j: the same images open the page in the entrance; the owner can still show this slider
    texts: {
      featured: { title_ar: "باقات مختارة", title_en: "Featured bouquets", sub_ar: "تنسيقات اختارها المحل لك", sub_en: "Arrangements picked by the shop" },
      occasions: { title_ar: "تسوّق حسب المناسبة", title_en: "Shop by occasion", sub_ar: "اختر مناسبتك، أو تصفّح كل الأصناف.", sub_en: "Pick your occasion, or browse every category." },
      bestsellers: { title_ar: "الأكثر طلباً", title_en: "Best sellers", sub_ar: "تنسيقات يحبّها زبائننا", sub_en: "Arrangements our customers love" },
      gallery: { title_ar: "من أعمالنا", title_en: "From our work", sub_ar: "", sub_en: "" },
      reviews: { title_ar: "آراء زبائننا", title_en: "What our customers say", sub_ar: "", sub_en: "" },
      why: { title_ar: "لماذا فلوريستا؟", title_en: "Why Florista?", sub_ar: "", sub_en: "" }
    },
    featured: [], bestsellers: [],
    why: [
      { title_ar: "ورود طازجة يومياً", title_en: "Fresh flowers every day", text_ar: "نختار الورد كل صباح لتبقى باقتك نضرة وتدوم أطول.", text_en: "We pick the flowers every morning so your bouquet stays fresh and lasts longer." },
      { title_ar: "لكل مناسبة تنسيق", title_en: "An arrangement for every occasion", text_ar: "تنسيقات مصممة بذوق لتناسب مناسبتك وتعبّر عن مشاعرك.", text_en: "Tasteful arrangements made for your occasion and your feelings." },
      { title_ar: "توصيل أو استلام", title_en: "Delivery or pickup", text_ar: "توصيل داخل إربد، أو استلام من المحل.", text_en: "Delivery in Irbid, or pickup from the shop." },
      { title_ar: "حجز مسبق", title_en: "Advance booking", text_ar: "احجز موعد زينة السيارة أو ستاند الافتتاح مسبقاً.", text_en: "Book your car decoration or opening stand in advance." }
    ]
  };
  const clone = o => JSON.parse(JSON.stringify(o));
  const fill = c => {
    const d = clone(DEFAULT), v = c || {};
    const order = (v.order || d.order).filter(k => SECTIONS[k]);
    d.order.forEach(k => { if (!order.includes(k)) order.push(k); });   // sections added later still appear
    return { ...d, ...v, order, hidden: { ...d.hidden, ...(v.hidden || {}) }, texts: Object.fromEntries(Object.keys({ ...d.texts, ...(v.texts || {}) }).map(k => [k, { ...(d.texts[k] || {}), ...((v.texts || {})[k] || {}) }])),
      featured: v.featured || [], bestsellers: v.bestsellers || [], why: v.why && v.why.length ? v.why : d.why };
  };

  let dbp = null;
  function db() {
    if (!dbp) dbp = new Promise((res, rej) => {
      const r = indexedDB.open(DB, 1);
      r.onupgradeneeded = () => {
        if (!r.result.objectStoreNames.contains("kv")) r.result.createObjectStore("kv", { keyPath: "key" });
        if (!r.result.objectStoreNames.contains("reviews")) r.result.createObjectStore("reviews", { keyPath: "id" });
      };
      r.onsuccess = () => res(r.result);
      r.onerror = () => rej(r.error);
    });
    return dbp;
  }
  async function tx(store, mode, fn) {
    const d = await db();
    return new Promise((res, rej) => {
      const t = d.transaction(store, mode), s = t.objectStore(store);
      let out; const r = fn(s);
      if (r) r.onsuccess = () => { out = r.result; };
      t.oncomplete = () => res(out);
      t.onerror = t.onabort = () => rej(t.error);
    });
  }
  const chan = "BroadcastChannel" in window ? new BroadcastChannel("fl_home_cfg") : null;
  const hooks = [];
  const changed = () => { chan && chan.postMessage("changed"); hooks.forEach(f => f()); };
  if (chan) chan.onmessage = () => hooks.forEach(f => f());

  const read = async key => ((await tx("kv", "readonly", s => s.get(key))) || {}).value;
  const published = async () => fill(await read("published"));
  const draft = async () => fill((await read("draft")) || (await read("published")));
  async function saveDraft(cfg) { await tx("kv", "readwrite", s => { s.put({ key: "draft", value: cfg, at: Date.now() }); }); changed(); }
  async function publish() { const d = await draft(); await tx("kv", "readwrite", s => { s.put({ key: "published", value: d, at: Date.now() }); s.delete("draft"); }); changed(); }
  async function discard() { await tx("kv", "readwrite", s => { s.delete("draft"); }); changed(); }
  async function hasDraft() { return !!(await read("draft")); }
  // What the home page shows: the draft in preview mode, otherwise the published copy
  const forPage = preview => preview ? draft() : published();

  /* reviews */
  const reviews = async () => ((await tx("reviews", "readonly", s => s.getAll())) || []).sort((a, b) => (a.sort ?? 0) - (b.sort ?? 0) || b.created - a.created);
  async function saveReview(r) {
    const list = await reviews(), now = Date.now();
    const rec = { approved: false, source: "customer", ...r, id: r.id || `r${now.toString(36)}${Math.random().toString(36).slice(2, 5)}`, created: r.created || now, sort: r.sort ?? (list.length ? Math.max(...list.map(x => x.sort ?? 0)) + 1 : 1) };
    rec.rating = Math.min(5, Math.max(1, Math.round(+rec.rating || 5)));
    await tx("reviews", "readwrite", s => { s.put(rec); }); changed(); return rec;
  }
  async function removeReview(id) { await tx("reviews", "readwrite", s => { s.delete(id); }); changed(); }
  async function moveReview(id, dir) {
    const list = await reviews(), i = list.findIndex(x => x.id === id), j = i + dir;
    if (i < 0 || j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j], list[i]];
    await tx("reviews", "readwrite", s => { list.forEach((x, k) => { x.sort = k + 1; s.put(x); }); }); changed();
  }

  window.FLHomeCfg = { SECTIONS, DEFAULT, published, draft, saveDraft, publish, discard, hasDraft, forPage, reviews, saveReview, removeReview, moveReview, onChange: f => hooks.push(f) };
})();
