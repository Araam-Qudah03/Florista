/* أزهار فلوريستا prototype — Homepage Management store (Baianati).
   The owner's home page images: one main image (hero, shown as the first scene's photo instead of the scenes.json
   poster) and featured banners (a carousel after the story). Separate from products and from the bouquet gallery.
   Prototype: this browser's IndexedDB (database "florista_home", store "media"); the real site (Step 5) uses MySQL +
   storage, managed in Filament.

   Record: { id, image: Blob, title_ar, title_en, text_ar, text_en, published: bool, hero: bool, sort, created, updated }
   At most one record has hero = true. Changes are broadcast ("fl_home") so an open home page updates. */
(() => {
  "use strict";
  const DB = "florista_home", STORE = "media", MAX_SIDE = 2000;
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
  const chan = "BroadcastChannel" in window ? new BroadcastChannel("fl_home") : null;
  const hooks = [];
  const changed = () => { chan && chan.postMessage("changed"); hooks.forEach(f => f()); };
  if (chan) chan.onmessage = () => hooks.forEach(f => f());

  const bySort = (a, b) => a.sort - b.sort || a.created - b.created;
  const all = async () => ((await tx("readonly", s => s.getAll())) || []).sort(bySort);
  const get = id => tx("readonly", s => s.get(id));
  // The main image: the published record marked hero (null = the story's own photo)
  const hero = async () => (await all()).find(x => x.hero && x.published) || null;
  // Banners: published records that are not the main image, in the owner's order
  const banners = async () => (await all()).filter(x => x.published && !x.hero);

  async function save(item) {
    const now = Date.now(), list = await all(), rec = { ...item };
    if (!rec.id) { rec.id = `h${now.toString(36)}${Math.random().toString(36).slice(2, 6)}`; rec.created = now; rec.sort = list.length ? list[list.length - 1].sort + 1 : 1; }
    rec.updated = now;
    if (rec.hero) rec.published = true;
    await tx("readwrite", s => {
      if (rec.hero) list.filter(x => x.hero && x.id !== rec.id).forEach(x => { x.hero = false; s.put(x); });
      s.put(rec);
    });
    changed();
    return rec;
  }
  async function setHero(id) { const r = await get(id); if (r) await save({ ...r, hero: true }); }
  async function clearHero() { const list = await all(); await tx("readwrite", s => list.filter(x => x.hero).forEach(x => { x.hero = false; s.put(x); })); changed(); }
  async function remove(id) { await tx("readwrite", s => s.delete(id)); changed(); }
  async function move(id, dir) {
    const list = await all(), i = list.findIndex(x => x.id === id), j = i + dir;
    if (i < 0 || j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j], list[i]];
    await tx("readwrite", s => list.forEach((x, k) => { x.sort = k + 1; s.put(x); }));
    changed();
  }
  // Resizes an uploaded photo (longest side 2000 px, enough for a full-screen hero) and re-encodes it as WebP
  async function prepareImage(file) {
    if (!file || !/^image\//.test(file.type)) throw new Error("not_image");
    if (file.size > 25 * 1024 * 1024) throw new Error("too_big");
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
  const urls = new WeakMap();
  const src = b => { if (!urls.has(b)) urls.set(b, URL.createObjectURL(b)); return urls.get(b); };

  window.FLHome = { all, get, hero, banners, save, setHero, clearHero, remove, move, prepareImage, src, onChange: f => hooks.push(f) };
})();
