/* أزهار فلوريستا prototype — owner's product changes (Baianati).
   data.js holds the menu as pulled from Baianati Platform and is never edited. The shop owner's changes from the
   Products dashboard (products-admin.html) are kept in this browser's IndexedDB (database "florista_catalog",
   store "products") and applied on top of data.js before any page script runs, so the menu, item sheet, cart,
   checkout and story all see the same catalogue. The real site (Step 5) keeps products in MySQL instead.

   Record (one per changed or new product):
     { id, isNew?, deleted?, name_ar, name_en, desc_ar, desc_en, price, regular, cat, available, hidden,
       images?: [string | Blob], updated }
   images: the product's photos in order (the first is the card photo); a string is an existing image path, a Blob
   is an uploaded photo. A record without images keeps the original photo.

   Pages load: data.js → catalog.js → FLCatalog.boot([...scripts]) */
(() => {
  "use strict";
  const DB = "florista_catalog", STORE = "products", NEW_ID_FROM = 900001, MAX_SIDE = 1400;
  const D = window.FL_DATA;
  const BASE = JSON.parse(JSON.stringify(D.products));   // untouched copy of the platform menu
  const baseIds = new Set(BASE.map(p => p.id));
  let dbp = null;
  function db() {
    if (!dbp) dbp = new Promise((res, rej) => {
      const r = indexedDB.open(DB, 1);
      r.onupgradeneeded = () => { if (!r.result.objectStoreNames.contains(STORE)) r.result.createObjectStore(STORE, { keyPath: "id" }); };
      r.onsuccess = () => res(r.result);
      r.onerror = () => rej(r.error);
    });
    return dbp;
  }
  async function tx(mode, fn) {
    const d = await db();
    return new Promise((res, rej) => {
      const t = d.transaction(STORE, mode), s = t.objectStore(STORE);
      let out; const r = fn(s);
      if (r) r.onsuccess = () => { out = r.result; };
      t.oncomplete = () => res(out);
      t.onerror = t.onabort = () => rej(t.error);
    });
  }
  const chan = "BroadcastChannel" in window ? new BroadcastChannel("fl_catalog") : null;
  const hooks = [];
  const changed = () => { chan && chan.postMessage("changed"); hooks.forEach(f => f()); };
  if (chan) chan.onmessage = () => hooks.forEach(f => f());

  const records = async () => (await tx("readonly", s => s.getAll())) || [];
  const get = id => tx("readonly", s => s.get(id));
  async function put(rec) { rec.updated = Date.now(); await tx("readwrite", s => s.put(rec)); changed(); return rec; }
  async function drop(id) { await tx("readwrite", s => s.delete(id)); changed(); }
  async function newId() { const ids = (await records()).filter(r => r.isNew).map(r => r.id); return ids.length ? Math.max(...ids) + 1 : NEW_ID_FROM; }

  /* ---------- merge: base menu + owner's records ---------- */
  const urlCache = new WeakMap();
  const src = x => { if (typeof x === "string") return x; if (!urlCache.has(x)) urlCache.set(x, URL.createObjectURL(x)); return urlCache.get(x); };
  const FIELDS = ["name_ar", "name_en", "desc_ar", "desc_en", "price", "regular", "cat", "sub_ar", "sub_en", "available", "hidden"];
  // Returns the catalogue as products. withHidden: also hidden products (dashboard). Deleted ones are never returned.
  function merge(recs, withHidden) {
    const by = new Map(recs.map(r => [r.id, r]));
    const out = [];
    for (const b of BASE) {
      const r = by.get(b.id);
      if (r?.deleted) continue;
      const p = { ...b, hidden: false, imgs: [b.img] };
      if (r) {
        FIELDS.forEach(k => { if (r[k] !== undefined) p[k] = r[k]; });
        if (!p.name_en) p.name_en = p.name_ar;
        if (r.images?.length) { p.imgs = r.images.map(src); p.img = p.imgs[0]; }
        p.changed = true;
      }
      if (withHidden || !p.hidden) out.push(p);
    }
    recs.filter(r => r.isNew && !r.deleted).sort((a, b) => a.id - b.id).forEach(r => {
      const imgs = (r.images || []).map(src);
      const p = { id: r.id, cat: r.cat, name_ar: r.name_ar, name_en: r.name_en || r.name_ar, desc_ar: r.desc_ar || "", desc_en: r.desc_en || "",
        price: r.price, regular: r.regular || null, prep: 0, available: r.available !== false, hidden: !!r.hidden,
        img: imgs[0] || "img/brand/emblem-pink.png", imgs, options: [], isNew: true };
      if (withHidden || !p.hidden) out.push(p);
    });
    return out;
  }

  // Applies the owner's changes to FL_DATA, then loads the page scripts in order
  async function boot(scripts, opts = {}) {
    try { D.products = merge(await records(), !!opts.withHidden); }
    catch (e) { console.error("Owner product changes could not be read; showing the original menu.", e); }
    for (const s of scripts) {
      await new Promise((res, rej) => { const el = document.createElement("script"); el.src = s; el.onload = res; el.onerror = rej; document.body.appendChild(el); });
    }
  }

  // Resizes an uploaded photo (longest side 1400 px) and re-encodes it as WebP (JPEG where WebP encoding is missing)
  async function prepareImage(file) {
    if (!file || !/^image\//.test(file.type)) throw new Error("not_image");
    if (file.size > 20 * 1024 * 1024) throw new Error("too_big");
    const bmp = await createImageBitmap(file);
    const k = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
    const c = document.createElement("canvas");
    c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
    c.getContext("2d").drawImage(bmp, 0, 0, c.width, c.height);
    bmp.close && bmp.close();
    const enc = type => new Promise(r => c.toBlob(r, type, 0.86));
    let blob = await enc("image/webp");
    if (!blob || blob.type !== "image/webp") blob = await enc("image/jpeg");
    return blob;
  }

  window.FLCatalog = {
    BASE, isBase: id => baseIds.has(id), records, get, put, drop, newId, merge, boot, prepareImage, src,
    onChange: f => hooks.push(f)
  };
})();
