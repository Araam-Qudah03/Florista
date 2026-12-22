/* أزهار فلوريستا prototype — Homepage Management: sections, product picks, reviews, publish (Baianati, Step 4h).
   Every change here is saved at once as a draft (home-config.js); «معاينة» opens index.html?preview=1 with the draft,
   «نشر» makes it what customers see, «تجاهل التغييرات» drops the draft. Reviews apply at once (approve = shown).
   The images tab is homepage-admin.js (Step 4g). */
(() => {
  "use strict";
  const C = window.FLHomeCfg, D = window.FL_DATA;
  const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const P = Object.fromEntries(D.products.map(p => [p.id, p]));
  const catName = id => (D.categories.find(c => c.id === id) || {}).name_ar || "";
  const money = n => `${(+n).toFixed(2)} د.أ`;
  function toast(msg) { const el = $("#toast"); el.textContent = msg; el.classList.add("on"); clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("on"), 2200); }
  let cfg = null;

  /* ---------- tabs ---------- */
  document.querySelector(".hm-tabs").addEventListener("click", e => {
    const b = e.target.closest("[data-tab]"); if (!b) return;
    $$(".hm-tabs [data-tab]").forEach(x => { const on = x === b; x.classList.toggle("on", on); x.setAttribute("aria-selected", on); });
    ["sections", "images", "featured", "bestsellers", "reviews"].forEach(k => { $(`#tab-${k}`).hidden = k !== b.dataset.tab; });
  });

  /* ---------- draft / publish ---------- */
  async function save(msg) { await C.saveDraft(cfg); if (msg) toast(msg); }
  async function renderPub() {
    const draft = await C.hasDraft();
    $("#pubState").innerHTML = draft ? `<b>تغييرات غير منشورة</b> — راجعها بـ«معاينة» ثم اضغط «نشر» لتظهر للزبائن.` : `كل التغييرات منشورة. الصفحة الرئيسية تعرض الإعدادات الحالية.`;
    $("#pubBar").classList.toggle("dirty", draft);
    $("#publishBtn").disabled = $("#discardBtn").disabled = !draft;
  }
  $("#publishBtn").addEventListener("click", async () => { await C.publish(); toast("تم النشر: الصفحة الرئيسية محدّثة للزبائن"); });
  $("#discardBtn").addEventListener("click", async () => { if (!confirm("تجاهل كل التغييرات غير المنشورة والرجوع إلى الإعدادات المنشورة؟")) return; await C.discard(); toast("تم تجاهل التغييرات"); });

  /* ---------- sections ---------- */
  function renderSections() {
    $("#secList").innerHTML = cfg.order.map((k, i) => {
      const tx = cfg.texts[k], off = !!cfg.hidden[k], editable = !!tx;
      return `<li class="hm-sec${off ? " off" : ""}" data-k="${k}">
        <div class="hm-sec-h">
          <span class="adm-no">${i + 1}</span><b>${C.SECTIONS[k]}</b>
          <span class="adm-badge${off ? " grey" : ""}">${off ? "مخفي" : "ظاهر"}</span>
          <span class="adm-actions">
            <button class="ghost" data-mv="-1" ${i === 0 ? "disabled" : ""} aria-label="نقل للأعلى" title="نقل للأعلى">↑</button>
            <button class="ghost" data-mv="1" ${i === cfg.order.length - 1 ? "disabled" : ""} aria-label="نقل للأسفل" title="نقل للأسفل">↓</button>
            <button class="btn soft xs" data-vis>${off ? "إظهار" : "إخفاء"}</button>
          </span>
        </div>
        ${editable ? `<div class="hm-sec-f">
          <label class="field"><span>العنوان (عربي)</span><input data-f="title_ar" value="${esc(tx.title_ar)}" maxlength="50"></label>
          <label class="field"><span>العنوان (English)</span><input data-f="title_en" value="${esc(tx.title_en)}" maxlength="50" dir="ltr"></label>
          ${"sub_ar" in tx && k !== "gallery" && k !== "why" ? `<label class="field"><span>الوصف (عربي)</span><input data-f="sub_ar" value="${esc(tx.sub_ar)}" maxlength="120"></label>
          <label class="field"><span>الوصف (English)</span><input data-f="sub_en" value="${esc(tx.sub_en)}" maxlength="120" dir="ltr"></label>` : ""}
        </div>` : `<p class="muted small hm-sec-n">${k === "slider" ? "صور السلايدر ونصوصها من تبويب «الصورة الرئيسية والسلايدر»." : "صور المعرض من صفحة «معرض الباقات»."}</p>`}
      </li>`;
    }).join("");
  }
  $("#secList").addEventListener("click", async e => {
    const li = e.target.closest(".hm-sec"), b = e.target.closest("button"); if (!li || !b) return;
    const k = li.dataset.k, i = cfg.order.indexOf(k);
    if (b.dataset.mv) { const j = i + +b.dataset.mv; [cfg.order[i], cfg.order[j]] = [cfg.order[j], cfg.order[i]]; await save("تم تغيير الترتيب (غير منشور)"); }
    if ("vis" in b.dataset) { cfg.hidden[k] = !cfg.hidden[k]; await save(cfg.hidden[k] ? "سيُخفى القسم بعد النشر" : "سيظهر القسم بعد النشر"); }
  });
  let typing = 0;
  $("#secList").addEventListener("input", e => {
    const inp = e.target.closest("[data-f]"); if (!inp) return;
    cfg.texts[inp.closest(".hm-sec").dataset.k][inp.dataset.f] = inp.value.trim();
    clearTimeout(typing); typing = setTimeout(() => save(), 500);
  });

  /* ---------- "why Florista" points ---------- */
  function renderWhy() {
    $("#whyList").innerHTML = cfg.why.map((w, i) => `<fieldset class="hm-why-i" data-i="${i}"><legend>النقطة ${i + 1}</legend>
      <label class="field"><span>العنوان (عربي)</span><input data-w="title_ar" value="${esc(w.title_ar)}" maxlength="40"></label>
      <label class="field"><span>النص (عربي)</span><input data-w="text_ar" value="${esc(w.text_ar)}" maxlength="120"></label>
      <label class="field"><span>Title (English)</span><input data-w="title_en" value="${esc(w.title_en)}" maxlength="40" dir="ltr"></label>
      <label class="field"><span>Text (English)</span><input data-w="text_en" value="${esc(w.text_en)}" maxlength="120" dir="ltr"></label></fieldset>`).join("");
  }
  $("#whyList").addEventListener("input", e => {
    const inp = e.target.closest("[data-w]"); if (!inp) return;
    cfg.why = cfg.why.map((w, i) => i === +inp.closest("[data-i]").dataset.i ? { ...w, [inp.dataset.w]: inp.value.trim() } : w);
    clearTimeout(typing); typing = setTimeout(() => save(), 500);
  });

  /* ---------- product pickers (featured, best sellers) ---------- */
  const query = { featured: "", bestsellers: "" }, catQ = { featured: "", bestsellers: "" };
  function renderPick(key) {
    const box = $(`[data-pick="${key}"]`), chosen = cfg[key].filter(id => P[id]);
    const q = query[key].toLowerCase(), cq = +catQ[key];
    const found = D.products.filter(p => !chosen.includes(p.id) && (!cq || p.cat === cq) && (!q || [p.name_ar, p.name_en].join(" ").toLowerCase().includes(q))).slice(0, 30);
    const opts = D.categories.map(c => `<option value="${c.id}" ${+catQ[key] === c.id ? "selected" : ""}>${esc(c.name_ar)}</option>`).join("");
    const keep = document.activeElement && box.contains(document.activeElement) ? document.activeElement.dataset.q : null;
    box.innerHTML = `
      <h3 class="hm-pick-h">المختارة (${chosen.length})</h3>
      ${chosen.length ? `<ol class="hm-chosen">${chosen.map((id, i) => { const p = P[id]; return `<li data-id="${id}"><span class="adm-no">${i + 1}</span><img src="${p.img}" alt="" width="48" height="48"><span class="hm-pn"><b>${esc(p.name_ar)}</b><small>${esc(catName(p.cat))} · ${money(p.price)}${p.available ? "" : " · غير متوفر"}</small></span>
        <span class="adm-actions"><button class="ghost" data-up ${i === 0 ? "disabled" : ""} aria-label="نقل للأعلى">↑</button><button class="ghost" data-down ${i === chosen.length - 1 ? "disabled" : ""} aria-label="نقل للأسفل">↓</button><button class="btn xs adm-del" data-rm>إزالة</button></span></li>`; }).join("")}</ol>`
        : `<p class="muted small">لم تختر منتجات بعد.</p>`}
      <h3 class="hm-pick-h">أضف منتجات</h3>
      <div class="adm-tools"><input class="adm-search" type="search" data-q="text" value="${esc(query[key])}" placeholder="ابحث باسم المنتج…"><select data-q="cat"><option value="">كل الأصناف</option>${opts}</select></div>
      <ul class="hm-found">${found.map(p => `<li><img src="${p.img}" alt="" width="44" height="44"><span class="hm-pn"><b>${esc(p.name_ar)}</b><small>${esc(catName(p.cat))} · ${money(p.price)}</small></span><button class="btn soft xs" data-add="${p.id}">+ إضافة</button></li>`).join("") || `<li class="muted">لا توجد نتائج.</li>`}</ul>`;
    if (keep) { const el = box.querySelector(`[data-q="${keep}"]`); el.focus(); if (el.setSelectionRange && el.type === "search") el.setSelectionRange(el.value.length, el.value.length); }
  }
  $$("[data-pick]").forEach(box => {
    const key = box.dataset.pick;
    box.addEventListener("click", async e => {
      const b = e.target.closest("button"); if (!b) return;
      const list = cfg[key], id = +(b.closest("[data-id]") || {}).dataset?.id;
      if (b.dataset.add) { list.push(+b.dataset.add); await save("أُضيف المنتج (غير منشور)"); return; }
      const i = list.indexOf(id);
      if ("rm" in b.dataset) { list.splice(i, 1); await save("أُزيل المنتج (غير منشور)"); }
      if ("up" in b.dataset && i > 0) { [list[i - 1], list[i]] = [list[i], list[i - 1]]; await save(); }
      if ("down" in b.dataset && i < list.length - 1) { [list[i + 1], list[i]] = [list[i], list[i + 1]]; await save(); }
    });
    box.addEventListener("input", e => {
      const f = e.target.dataset.q; if (!f) return;
      if (f === "text") query[key] = e.target.value; else catQ[key] = e.target.value;
      renderPick(key);
    });
  });

  /* ---------- reviews (apply at once) ---------- */
  async function renderReviews() {
    const list = await C.reviews(), pending = list.filter(r => !r.approved && r.source === "customer").length;
    $("#rvPending").hidden = !pending; $("#rvPending").textContent = pending;
    $("#rvEmpty").hidden = list.length > 0;
    $("#rvList").innerHTML = list.map((r, i) => `<li class="adm-item${r.approved ? "" : " off"}" data-id="${r.id}">
      <span class="adm-no">${i + 1}</span>
      <div class="adm-item-t"><b>${esc(r.name)} <span class="hm-stars">${"★".repeat(r.rating)}</span></b><small>${esc(r.text)}</small>
        <span class="adm-badges"><span class="adm-badge${r.approved ? "" : " grey"}">${r.approved ? "معروض" : "مخفي"}</span><span class="adm-badge grey">${r.source === "customer" ? "من الموقع" : "أضافه المحل"}</span></span></div>
      <div class="adm-actions">
        <button class="ghost" data-mv="-1" ${i === 0 ? "disabled" : ""} aria-label="نقل للأعلى">↑</button><button class="ghost" data-mv="1" ${i === list.length - 1 ? "disabled" : ""} aria-label="نقل للأسفل">↓</button>
        <button class="btn soft xs" data-ap>${r.approved ? "إخفاء" : "عرض"}</button><button class="btn xs adm-del" data-del>حذف</button></div></li>`).join("");
  }
  $("#rvList").addEventListener("click", async e => {
    const li = e.target.closest("[data-id]"), b = e.target.closest("button"); if (!li || !b) return;
    const r = (await C.reviews()).find(x => x.id === li.dataset.id); if (!r) return;
    if (b.dataset.mv) return C.moveReview(r.id, +b.dataset.mv);
    if ("ap" in b.dataset) { await C.saveReview({ ...r, approved: !r.approved }); return toast(r.approved ? "أُخفي الرأي" : "يظهر الرأي الآن في الصفحة الرئيسية"); }
    if ("del" in b.dataset && confirm(`حذف رأي «${r.name}»؟ لا يمكن التراجع.`)) { await C.removeReview(r.id); toast("تم حذف الرأي"); }
  });
  $("#rvForm").addEventListener("submit", async e => {
    e.preventDefault();
    const name = $("#rvName").value.trim(), text = $("#rvText").value.trim(), er = $("#rvErr");
    if (name.length < 2 || text.length < 10) { er.textContent = "اكتب اسم الزبون ونص الرأي (10 أحرف على الأقل)."; er.hidden = false; return; }
    er.hidden = true;
    await C.saveReview({ name, text, rating: +$("#rvRating").value, source: "owner", approved: true });
    e.target.reset(); toast("أُضيف الرأي ويظهر الآن");
  });

  async function load() {
    cfg = await C.draft();
    renderSections(); renderWhy(); renderPick("featured"); renderPick("bestsellers");
    await Promise.all([renderReviews(), renderPub()]);
  }
  C.onChange(load);
  load();
})();
