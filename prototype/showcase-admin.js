/* أزهار فلوريستا prototype — shop owner's "Homepage Showcase" dashboard (Baianati).
   Add, edit, replace photo, delete, publish / hide and reorder the bouquets shown on the home page.
   Storage: showcase.js (IndexedDB in this browser). */
(() => {
  "use strict";
  const S = window.FLShowcase;
  const $ = s => document.querySelector(s);
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const urls = [];
  const url = blob => { const u = URL.createObjectURL(blob); urls.push(u); return u; };
  let pendingImage = null;   // prepared Blob for the form
  let editing = null;        // record being edited

  function toast(msg) {
    const el = $("#toast"); el.textContent = msg; el.classList.add("on");
    clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("on"), 2200);
  }
  const showErr = (sel, msg) => { const el = $(sel); el.textContent = msg || ""; el.hidden = !msg; };

  /* ---------- photo picker (click or drop) ---------- */
  async function takeFile(file) {
    showErr("#fileErr", "");
    try {
      pendingImage = await S.prepareImage(file);
      const p = $("#preview"); p.src = url(pendingImage); p.hidden = false;
      $("#dropTxt").hidden = true;
    } catch (e) {
      pendingImage = null;
      showErr("#fileErr", e.message === "too_big" ? "الصورة أكبر من 20 ميغابايت." : "هذا الملف ليس صورة. اختر JPG أو PNG أو WebP.");
    }
  }
  $("#bqFile").addEventListener("change", e => { if (e.target.files[0]) takeFile(e.target.files[0]); e.target.value = ""; });
  const drop = $("#drop");
  ["dragenter", "dragover"].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add("over"); }));
  ["dragleave", "drop"].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove("over"); }));
  drop.addEventListener("drop", e => { const f = e.dataTransfer.files[0]; if (f) takeFile(f); });

  /* ---------- form ---------- */
  function resetForm() {
    editing = null; pendingImage = null;
    $("#bqForm").reset(); $("#published").checked = true;
    $("#preview").hidden = true; $("#preview").removeAttribute("src"); $("#dropTxt").hidden = false;
    $("#formTitle").textContent = "إضافة باقة جديدة"; $("#saveBtn").textContent = "إضافة الباقة"; $("#cancelBtn").hidden = true;
    showErr("#formErr", ""); showErr("#fileErr", "");
  }
  function startEdit(rec) {
    resetForm(); editing = rec;
    $("#nameAr").value = rec.name_ar || ""; $("#nameEn").value = rec.name_en || "";
    $("#descAr").value = rec.desc_ar || ""; $("#descEn").value = rec.desc_en || "";
    $("#published").checked = !!rec.published;
    const p = $("#preview"); p.src = url(rec.image); p.hidden = false; $("#dropTxt").hidden = true;
    $("#formTitle").textContent = `تعديل: ${rec.name_ar}`; $("#saveBtn").textContent = "حفظ التعديلات"; $("#cancelBtn").hidden = false;
    $("#bqForm").scrollIntoView({ behavior: "smooth", block: "start" });
  }
  $("#cancelBtn").addEventListener("click", resetForm);
  $("#bqForm").addEventListener("submit", async e => {
    e.preventDefault();
    const name_ar = $("#nameAr").value.trim();
    const image = pendingImage || editing?.image;
    if (!image) return showErr("#formErr", "اختر صورة للباقة.");
    if (!name_ar) { $("#nameAr").focus(); return showErr("#formErr", "اكتب اسم الباقة بالعربية."); }
    showErr("#formErr", "");
    $("#saveBtn").disabled = true;
    try {
      await S.save({ ...(editing || {}), name_ar, name_en: $("#nameEn").value.trim(), desc_ar: $("#descAr").value.trim(),
        desc_en: $("#descEn").value.trim(), published: $("#published").checked, image });
      toast(editing ? "تم حفظ التعديلات" : "تمت إضافة الباقة");
      resetForm();
    } catch (err) {
      console.error(err); showErr("#formErr", "تعذّر الحفظ. حاول مرة أخرى.");
    } finally { $("#saveBtn").disabled = false; }
  });

  /* ---------- list ---------- */
  // Arabic number agreement, as on the menu page (BRIEF §8.5)
  const bouquets = n => n === 1 ? "باقة واحدة" : n === 2 ? "باقتان" : n <= 10 ? `${n} باقات` : `${n} باقة`;
  async function render() {
    while (urls.length > 40) URL.revokeObjectURL(urls.shift());
    const list = await S.all();
    const pub = list.filter(x => x.published).length;
    $("#listCount").textContent = list.length ? `${bouquets(list.length)} · ${pub} منها ظاهرة في الصفحة الرئيسية` : "";
    $("#empty").hidden = list.length > 0;
    $("#list").innerHTML = list.map((x, i) => `
      <li class="adm-item${x.published ? "" : " off"}" data-id="${x.id}">
        <span class="adm-no">${i + 1}</span>
        <img src="${url(x.image)}" alt="" width="72" height="90">
        <div class="adm-item-t">
          <b>${esc(x.name_ar)}</b>${x.name_en ? `<span dir="ltr">${esc(x.name_en)}</span>` : ""}
          ${x.desc_ar ? `<small>${esc(x.desc_ar)}</small>` : ""}
          <span class="adm-badge">${x.published ? "ظاهرة" : "مخفية"}</span>
        </div>
        <div class="adm-actions">
          <button class="ghost" data-move="-1" ${i === 0 ? "disabled" : ""} aria-label="نقل للأعلى" title="نقل للأعلى">↑</button>
          <button class="ghost" data-move="1" ${i === list.length - 1 ? "disabled" : ""} aria-label="نقل للأسفل" title="نقل للأسفل">↓</button>
          <button class="btn soft xs" data-toggle>${x.published ? "إخفاء" : "نشر"}</button>
          <button class="btn outline xs" data-edit>تعديل</button>
          <button class="btn xs adm-del" data-del>حذف</button>
        </div>
      </li>`).join("");
  }
  $("#list").addEventListener("click", async e => {
    const li = e.target.closest(".adm-item"); if (!li) return;
    const id = li.dataset.id, b = e.target.closest("button"); if (!b) return;
    const rec = await S.get(id); if (!rec) return;
    if (b.dataset.move) { await S.move(id, +b.dataset.move); return; }
    if ("toggle" in b.dataset) { await S.save({ ...rec, published: !rec.published }); toast(rec.published ? "تم إخفاء الباقة" : "تم نشر الباقة"); return; }
    if ("edit" in b.dataset) { startEdit(rec); return; }
    if ("del" in b.dataset) {
      if (!confirm(`حذف «${rec.name_ar}»؟ لا يمكن التراجع عن الحذف.`)) return;
      await S.remove(id); if (editing?.id === id) resetForm(); toast("تم حذف الباقة");
    }
  });

  S.onChange(render);
  render();
})();
