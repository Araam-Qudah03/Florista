/* أزهار فلوريستا prototype — advance bookings store (Baianati, Step 4h).
   Customers reserve a product of a booking category (Car Decoration 142, Opening Stands 146) for a date and a time
   slot; the owner confirms, rejects, reschedules, sets working hours and blocks slots (bookings-admin.html).
   Prototype: this browser's IndexedDB ("florista_bookings"); the real site (Step 5) uses MySQL with a unique
   (date, time, seat) index so two bookings can never take the same slot.

   Settings: { cats, slotMinutes, capacity, horizonDays, noticeHours, days: { 0..6: { open, from, to } } }
   Block:    { id, date: "YYYY-MM-DD", time: "HH:MM" | null (whole day), reason }
   Booking:  { id, ref, productId, product_ar, product_en, cat, price, date, time, name, phone, notes,
               status: pending | suggested (shop proposed another time, waiting for the customer) | confirmed | rejected | cancelled | completed,
               date_text: the date exactly as the customer typed it, requested: { date, time } the customer's first choice, history: [{ at, status, note }], created, updated }
   A slot is taken when it holds `capacity` bookings that are pending or confirmed. Creating and rescheduling count the
   slot again inside the same IndexedDB write transaction, so two tabs (or two customers) cannot both take it. */
(() => {
  "use strict";
  const DB = "florista_bookings";
  const ACTIVE = ["pending", "suggested", "confirmed"];
  const DEFAULTS = {
    cats: [142, 146], slotMinutes: 60, capacity: 1, horizonDays: 60, noticeHours: 3,
    days: Object.fromEntries([0, 1, 2, 3, 4, 5, 6].map(d => [d, { open: true, from: "10:00", to: "22:00" }]))
  };
  let dbp = null;
  function db() {
    if (!dbp) dbp = new Promise((res, rej) => {
      const r = indexedDB.open(DB, 1);
      r.onupgradeneeded = () => {
        const d = r.result;
        if (!d.objectStoreNames.contains("bookings")) d.createObjectStore("bookings", { keyPath: "id" }).createIndex("slot", ["date", "time"]);
        if (!d.objectStoreNames.contains("blocks")) d.createObjectStore("blocks", { keyPath: "id" });
        if (!d.objectStoreNames.contains("meta")) d.createObjectStore("meta", { keyPath: "key" });
      };
      r.onsuccess = () => res(r.result);
      r.onerror = () => rej(r.error);
    });
    return dbp;
  }
  // Runs fn(stores) in one transaction; fn may return a value or a Promise-like IDB request chain result
  async function tx(names, mode, fn) {
    const d = await db();
    return new Promise((res, rej) => {
      const t = d.transaction(names, mode), stores = Object.fromEntries([].concat(names).map(n => [n, t.objectStore(n)]));
      let out;
      Promise.resolve(fn(stores, v => { out = v; })).catch(e => { try { t.abort(); } catch {} rej(e); });
      t.oncomplete = () => res(out);
      t.onerror = t.onabort = () => rej(t.error || new Error("aborted"));
    });
  }
  const req = r => new Promise((res, rej) => { r.onsuccess = () => res(r.result); r.onerror = () => rej(r.error); });

  const chan = "BroadcastChannel" in window ? new BroadcastChannel("fl_bookings") : null;
  const hooks = [];
  const changed = () => { chan && chan.postMessage("changed"); hooks.forEach(f => f()); };
  if (chan) chan.onmessage = () => hooks.forEach(f => f());

  /* ---------- dates ---------- */
  const pad = n => String(n).padStart(2, "0");
  const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const parseYmd = s => { const [y, m, d] = s.split("-").map(Number); return new Date(y, m - 1, d); };
  const toMin = hm => { const [h, m] = hm.split(":").map(Number); return h * 60 + m; };
  const toHm = m => `${pad(Math.floor(m / 60))}:${pad(m % 60)}`;

  /* ---------- settings and blocks ---------- */
  async function settings() {
    const r = await tx("meta", "readonly", (s, out) => req(s.meta.get("settings")).then(out));
    const v = r ? r.value : {};
    return { ...DEFAULTS, ...v, days: { ...DEFAULTS.days, ...(v.days || {}) } };
  }
  async function saveSettings(v) { await tx("meta", "readwrite", s => { s.meta.put({ key: "settings", value: v }); }); changed(); }
  const blocks = () => tx("blocks", "readonly", (s, out) => req(s.blocks.getAll()).then(out));
  async function addBlock(b) {
    const rec = { id: `b${Date.now().toString(36)}${Math.random().toString(36).slice(2, 5)}`, date: b.date, time: b.time || null, reason: b.reason || "" };
    await tx("blocks", "readwrite", s => { s.blocks.put(rec); }); changed(); return rec;
  }
  async function removeBlock(id) { await tx("blocks", "readwrite", s => { s.blocks.delete(id); }); changed(); }

  /* ---------- bookings ---------- */
  const all = async () => ((await tx("bookings", "readonly", (s, out) => req(s.bookings.getAll()).then(out))) || [])
    .sort((a, b) => (a.date + a.time).localeCompare(b.date + b.time) || a.created - b.created);
  const get = id => tx("bookings", "readonly", (s, out) => req(s.bookings.get(id)).then(out));
  const isBookable = (p, st) => !!p && (st || DEFAULTS).cats.includes(p.cat);

  // Every slot of a day with its state: free, full (booked), blocked, closed, past (too soon)
  function daySlots(date, st, bks, blk, excludeId) {
    const day = st.days[parseYmd(date).getDay()];
    if (!day || !day.open) return [];
    const dayBlocked = blk.some(b => b.date === date && !b.time);
    const earliest = Date.now() + st.noticeHours * 3600e3;
    const out = [];
    for (let m = toMin(day.from); m + st.slotMinutes <= toMin(day.to); m += st.slotMinutes) {
      const time = toHm(m), at = parseYmd(date).getTime() + m * 60e3;
      const taken = bks.filter(b => b.date === date && b.time === time && ACTIVE.includes(b.status) && b.id !== excludeId).length;
      const state = dayBlocked || blk.some(b => b.date === date && b.time === time) ? "blocked"
        : at < earliest ? "past" : taken >= st.capacity ? "full" : "free";
      out.push({ time, state, taken });
    }
    return out;
  }
  async function availability(date, excludeId) {
    const [st, bks, blk] = await Promise.all([settings(), all(), blocks()]);
    return daySlots(date, st, bks, blk, excludeId);
  }
  // The next bookable days (horizon) with how many free slots each has
  async function calendar(excludeId) {
    const [st, bks, blk] = await Promise.all([settings(), all(), blocks()]);
    const out = [], d0 = new Date(); d0.setHours(0, 0, 0, 0);
    for (let i = 0; i < st.horizonDays; i++) {
      const d = new Date(d0); d.setDate(d0.getDate() + i);
      const date = ymd(d), slots = daySlots(date, st, bks, blk, excludeId);
      out.push({ date, open: slots.length > 0, free: slots.filter(s => s.state === "free").length });
    }
    return out;
  }
  // Counts the slot again inside the write transaction; throws "slot_taken" when it is no longer free
  async function claim(s, st, blk, date, time, excludeId) {
    const day = st.days[parseYmd(date).getDay()];
    if (!day || !day.open) throw new Error("closed");
    const m = toMin(time);
    if (m < toMin(day.from) || m + st.slotMinutes > toMin(day.to) || (m - toMin(day.from)) % st.slotMinutes) throw new Error("closed");
    if (blk.some(b => b.date === date && (!b.time || b.time === time))) throw new Error("blocked");
    const same = await req(s.bookings.index("slot").getAll([date, time]));
    if (same.filter(b => ACTIVE.includes(b.status) && b.id !== excludeId).length >= st.capacity) throw new Error("slot_taken");
  }
  async function create(b) {
    const [st, blk] = await Promise.all([settings(), blocks()]);
    if (parseYmd(b.date).getTime() + toMin(b.time) * 60e3 < Date.now() + st.noticeHours * 3600e3) throw new Error("too_soon");
    const now = Date.now();
    const rec = { ...b, id: `bk${now.toString(36)}${Math.random().toString(36).slice(2, 6)}`, ref: "FL-" + String(now).slice(-6),
      status: "pending", history: [{ at: now, status: "pending", note: "" }], created: now, updated: now };
    await tx("bookings", "readwrite", async s => { await claim(s, st, blk, b.date, b.time); s.bookings.put(rec); });
    changed();
    return rec;
  }
  async function setStatus(id, status, note) {
    const [st, blk] = await Promise.all([settings(), blocks()]);
    await tx("bookings", "readwrite", async s => {
      const r = await req(s.bookings.get(id)); if (!r) throw new Error("missing");
      // Re-activating a rejected or cancelled booking needs its slot to be free again
      if (ACTIVE.includes(status) && !ACTIVE.includes(r.status)) await claim(s, st, blk, r.date, r.time, r.id);
      r.status = status; r.updated = Date.now(); r.history = [...(r.history || []), { at: r.updated, status, note: note || "" }];
      s.bookings.put(r);
    });
    changed();
  }
  async function reschedule(id, date, time) {
    const [st, blk] = await Promise.all([settings(), blocks()]);
    await tx("bookings", "readwrite", async s => {
      const r = await req(s.bookings.get(id)); if (!r) throw new Error("missing");
      await claim(s, st, blk, date, time, id);
      const note = `${r.date} ${r.time} → ${date} ${time}`;
      Object.assign(r, { date, time, updated: Date.now() });
      r.history = [...(r.history || []), { at: r.updated, status: r.status, note }];
      s.bookings.put(r);
    });
    changed();
  }
  // The shop proposes another date/time: the booking moves to that slot (held for the customer) and waits for their answer
  async function suggest(id, date, time) {
    const [st, blk] = await Promise.all([settings(), blocks()]);
    await tx("bookings", "readwrite", async s => {
      const r = await req(s.bookings.get(id)); if (!r) throw new Error("missing");
      await claim(s, st, blk, date, time, id);
      const note = `${r.date} ${r.time} → ${date} ${time}`;
      Object.assign(r, { requested: r.requested || { date: r.date, time: r.time }, date, time, status: "suggested", updated: Date.now() });
      r.history = [...(r.history || []), { at: r.updated, status: "suggested", note }];
      s.bookings.put(r);
    });
    changed();
  }
  async function remove(id) { await tx("bookings", "readwrite", s => { s.bookings.delete(id); }); changed(); }
  window.FLBookings = {
    DEFAULTS, ACTIVE, isBookable, settings, saveSettings, blocks, addBlock, removeBlock, suggest,
    all, get, availability, calendar, create, setStatus, reschedule, remove,
    ymd, parseYmd, onChange: f => hooks.push(f)
  };
})();
