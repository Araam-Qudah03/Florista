/* أزهار فلوريستا prototype — Homepage Management: «مختارات فلوريستا» picker (Baianati, Step 4q).
   The owner chooses and orders the products of the homepage's «مختارات فلوريستا» row. Changes apply at once
   (saved and published through home-config.js, like the entrance images). With nothing chosen, the homepage shows
   the first available product of each category. Same picker UI as Step 4h's, featured only. */
(() => {
  "use strict";
  const C = window.FLHomeCfg, D = window.FL_DATA;
  const $ = s => document.querySelector(s);
  const box = $('[data-pick="featured"]');
  if (!C || !box) return;
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const P = Object.fromEntries(D.products.map(p => [p.id, p]));
  const catName = id => (D.categories.find(c => c.id === id) || {}).name_ar || "";
  const money = n => `${(+n).toFixed(2)} د.أ`;
  function toast(msg) { const el = $("#toast"); if (!el) return; el.textContent = msg; el.classList.add("on"); clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("on"), 2200); }
  let cfg = null, q = "", cq = "";

  async function save(msg) { await C.saveDraft(cfg); await C.publish(); if (msg) toast(msg); }
  function render() {
    const chosen = cfg.featured.filter(id => P[id]);
    const ql = q.toLowerCase();
    const found = D.products.filter(p => !chosen.includes(p.id) && (!+cq || p.cat === +cq) && (!ql || [p.name_ar, p.name_en].join(" ").toLowerCase().includes(ql))).slice(0, 30);
    const opts = D.categories.map(c => `<option value="${c.id}" ${+cq === c.id ? "selected" : ""}>${esc(c.name_ar)}</option>`).join("");
    const keep = document.activeElement && box.contains(document.activeElement) ? document.activeElement.dataset.q : null;
    box.innerHTML = `
      <h3 class="hm-pick-h">المختارة (${chosen.length})</h3>
      ${chosen.length ? `<ol class="hm-chosen">${chosen.map((id, i) => { const p = P[id]; return `<li data-id="${id}"><span class="adm-no">${i + 1}</span><img src="${p.img}" alt="" width="48" height="48"><span class="hm-pn"><b>${esc(p.name_ar)}</b><small>${esc(catName(p.cat))} · ${money(p.price)}${p.available ? "" : " · غير متوفر (لا يظهر)"}</small></span>
        <span class="adm-actions"><button class="ghost" data-up ${i === 0 ? "disabled" : ""} aria-label="نقل للأعلى">↑</button><button class="ghost" data-down ${i === chosen.length - 1 ? "disabled" : ""} aria-label="نقل للأسفل">↓</button><button class="btn xs adm-del" data-rm>إزالة</button></span></li>`; }).join("")}</ol>`
        : `<p class="muted small">لم تختر منتجات بعد: يعرض القسم أول منتج متوفر من كل صنف.</p>`}
      <h3 class="hm-pick-h">أضف منتجات</h3>
      <div class="adm-tools"><input class="adm-search" type="search" data-q="text" value="${esc(q)}" placeholder="ابحث باسم المنتج…"><select data-q="cat"><option value="">كل الأصناف</option>${opts}</select></div>
      <ul class="hm-found">${found.map(p => `<li><img src="${p.img}" alt="" width="44" height="44"><span class="hm-pn"><b>${esc(p.name_ar)}</b><small>${esc(catName(p.cat))} · ${money(p.price)}</small></span><button class="btn soft xs" data-add="${p.id}">+ إضافة</button></li>`).join("") || `<li class="muted">لا توجد نتائج.</li>`}</ul>`;
    if (keep) { const el = box.querySelector(`[data-q="${keep}"]`); el.focus(); if (el.type === "search") el.setSelectionRange(el.value.length, el.value.length); }
  }
  box.addEventListener("click", async e => {
    const b = e.target.closest("button"); if (!b) return;
    const list = cfg.featured, id = +(b.closest("[data-id]") || {}).dataset?.id;
    if (b.dataset.add) { list.push(+b.dataset.add); return save("أُضيف المنتج إلى مختارات فلوريستا"); }
    const i = list.indexOf(id);
    if ("rm" in b.dataset) { list.splice(i, 1); return save("أُزيل المنتج"); }
    if ("up" in b.dataset && i > 0) { [list[i - 1], list[i]] = [list[i], list[i - 1]]; return save(); }
    if ("down" in b.dataset && i < list.length - 1) { [list[i + 1], list[i]] = [list[i], list[i + 1]]; return save(); }
  });
  box.addEventListener("input", e => { const f = e.target.dataset.q; if (!f) return; if (f === "text") q = e.target.value; else cq = e.target.value; render(); });
  async function load() { cfg = await C.published(); render(); }
  C.onChange(load);
  load();
})();
