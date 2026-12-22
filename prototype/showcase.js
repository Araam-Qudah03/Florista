/* أزهار فلوريستا prototype — Homepage Showcase store (Baianati).
   The shop owner's bouquet gallery for the home page. In the prototype it lives in this browser's IndexedDB
   (database "florista_proto", store "showcase"): photos are kept as image Blobs, so uploads survive reloads.
   The real site (Step 5) moves the same fields to MySQL + storage, managed in the Filament dashboard.

   Record: { id, name_ar, name_en, desc_ar, desc_en, image: Blob, published: bool, sort: number, created, updated }
   Every change is broadcast ("fl_showcase") so an open home page updates at once. */
(() => {
  "use strict";
  const DB = "florista_proto", STORE = "showcase", MAX_SIDE = 1600;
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
  const chan = "BroadcastChannel" in window ? new BroadcastChannel("fl_showcase") : null;
  const hooks = [];
  const changed = () => { chan && chan.postMessage("changed"); hooks.forEach(f => f()); };
  if (chan) chan.onmessage = () => hooks.forEach(f => f());

  const bySort = (a, b) => a.sort - b.sort || a.created - b.created;
  async function all() { return ((await tx("readonly", s => s.getAll())) || []).sort(bySort); }
  async function published() { return (await all()).filter(x => x.published); }
  async function get(id) { return tx("readonly", s => s.get(id)); }

  async function save(item) {
    const now = Date.now();
    const list = await all();
    const rec = { ...item };
    if (!rec.id) { rec.id = `b${now.toString(36)}${Math.random().toString(36).slice(2, 6)}`; rec.created = now; rec.sort = list.length ? list[list.length - 1].sort + 1 : 1; }
    rec.updated = now;
    await tx("readwrite", s => s.put(rec));
    changed();
    return rec;
  }
  async function remove(id) { await tx("readwrite", s => s.delete(id)); changed(); }
  // Moves one bouquet up (-1) or down (+1) and renumbers the order 1..n
  async function move(id, dir) {
    const list = await all(), i = list.findIndex(x => x.id === id), j = i + dir;
    if (i < 0 || j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j], list[i]];
    await tx("readwrite", s => { list.forEach((x, k) => { x.sort = k + 1; s.put(x); }); });
    changed();
  }

  // Resizes an uploaded photo (longest side 1600 px) and re-encodes it as WebP (JPEG where WebP encoding is missing)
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

  window.FLShowcase = { all, published, get, save, remove, move, prepareImage, onChange: f => hooks.push(f) };
})();
