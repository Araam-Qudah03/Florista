/* أزهار فلوريستا prototype — shop owner's "Homepage Management" dashboard (Baianati).
   Upload home page images; choose the main image (hero); add banners with an optional title and promo text;
   publish / hide, reorder, edit, replace the photo, delete. Storage: home-media.js (IndexedDB in this browser). */
(() => {
  "use strict";
  const H = window.FLHome;
  const $ = s => document.querySelector(s);
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  let pending = null, editing = null, storyPoster = "img/scene/bouquet.jpg";
  // The story's own first photo (shown when the owner has no main image)
  fetch("../data/scenes.json", { cache: "no-cache" }).then(r => r.json()).then(c => { storyPoster = c.scenes?.[0]?.media?.poster || storyPoster; render(); }).catch(() => {});

  function toast(msg) {
    const el = $("#toast"); el.textContent = msg; el.classList.add("on");
    clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("on"), 2200);
  }
  const showErr = (sel, msg) => { const el = $(sel); el.textContent = msg || ""; el.hidden = !msg; };
  const images = n => n === 1 ? "صورة واحدة" : n === 2 ? "صورتان" : n <= 10 ? `${n} صور` : `${n} صورة`;

  /* ---------- photo picker ---------- */
  async function takeFile(file) {
    showErr("#fileErr", "");
    try {
      pending = await H.prepareImage(file);
      $("#preview").src = H.src(pending); $("#preview").hidden = false; $("#dropTxt").hidden = true;
    } catch (e) {
      pending = null;
      showErr("#fileErr", e.message === "too_big" ? "الصورة أكبر من 25 ميغابايت." : "هذا الملف ليس صورة. اختر JPG أو PNG أو WebP.");
    }
  }
  $("#hFile").addEventListener("change", e => { if (e.target.files[0]) takeFile(e.target.files[0]); e.target.value = ""; });
  const drop = $("#drop");
  ["dragenter", "dragover"].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add("over"); }));
  ["dragleave", "drop"].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove("over"); }));
  drop.addEventListener("drop", e => { const f = e.dataTransfer.files[0]; if (f) takeFile(f); });

  /* ---------- form ---------- */
  function resetForm() {
    editing = null; pending = null; $("#hForm").reset(); $("#hPub").checked = true; $("#hHero").checked = false;
    $("#preview").hidden = true; $("#preview").removeAttribute("src"); $("#dropTxt").hidden = false;
    $("#formTitle").textContent = "إضافة صورة جديدة"; $("#saveBtn").textContent = "إضافة الصورة"; $("#cancelBtn").hidden = true;
    showErr("#formErr", ""); showErr("#fileErr", "");
  }
  function startEdit(r) {
    resetForm(); editing = r;
    $("#tAr").value = r.title_ar || ""; $("#tEn").value = r.title_en || ""; $("#xAr").value = r.text_ar || ""; $("#xEn").value = r.text_en || "";
    $("#hPub").checked = !!r.published; $("#hHero").checked = !!r.hero;
    $("#preview").src = H.src(r.image); $("#preview").hidden = false; $("#dropTxt").hidden = true;
    $("#formTitle").textContent = "تعديل الصورة"; $("#saveBtn").textContent = "حفظ التعديلات"; $("#cancelBtn").hidden = false;
    $("#hForm").scrollIntoView({ behavior: "smooth", block: "start" });
  }
  $("#cancelBtn").addEventListener("click", resetForm);
  $("#hForm").addEventListener("submit", async e => {
    e.preventDefault();
    const image = pending || editing?.image;
    if (!image) return showErr("#formErr", "اختر صورة أولاً.");
    const hero = $("#hHero").checked;
    if (hero && !$("#hPub").checked) $("#hPub").checked = true;   // the main image is always published
    showErr("#formErr", ""); $("#saveBtn").disabled = true;
    try {
      await H.save({ ...(editing || {}), image, title_ar: $("#tAr").value.trim(), title_en: $("#tEn").value.trim(),
        text_ar: $("#xAr").value.trim(), text_en: $("#xEn").value.trim(), published: $("#hPub").checked, hero });
      toast(hero ? "تم تعيين الصورة الرئيسية" : editing ? "تم حفظ التعديلات" : "تمت إضافة الصورة");
      resetForm();
    } catch (er) { console.error(er); showErr("#formErr", "تعذّر الحفظ. حاول مرة أخرى."); }
    finally { $("#saveBtn").disabled = false; }
  });
  $("#heroReset").addEventListener("click", async () => { await H.clearHero(); toast("عادت الصورة الأصلية إلى أعلى الصفحة"); });

  /* ---------- list ---------- */
  async function render() {
    const list = await H.all(), hero = list.find(x => x.hero && x.published);
    $("#heroImg").src = hero ? H.src(hero.image) : storyPoster;
    $("#heroInfo").textContent = hero ? `صورتك${hero.title_ar ? `: «${hero.title_ar}»` : ""}` : "الصورة الأصلية لقصة المحل";
    $("#heroReset").hidden = !hero;
    const banners = list.filter(x => x.published && !x.hero).length;
    $("#listCount").textContent = list.length ? `${images(list.length)} · البانرات المنشورة: ${banners}` : "";
    $("#empty").hidden = list.length > 0;
    $("#list").innerHTML = list.map((x, i) => `
      <li class="adm-item${x.published ? "" : " off"}" data-id="${x.id}">
        <span class="adm-no">${i + 1}</span>
        <img class="hm-thumb" src="${H.src(x.image)}" alt="" width="120" height="75">
        <div class="adm-item-t">
          <b>${esc(x.title_ar || "بدون عنوان")}</b>
          ${x.text_ar ? `<small>${esc(x.text_ar)}</small>` : ""}
          <span class="adm-badges">
            ${x.hero ? `<span class="adm-badge rose">الصورة الرئيسية</span>` : `<span class="adm-badge${x.published ? "" : " grey"}">${x.published ? "بانر منشور" : "مخفية"}</span>`}
          </span>
        </div>
        <div class="adm-actions">
          <button class="ghost" data-move="-1" ${i === 0 ? "disabled" : ""} aria-label="نقل للأعلى" title="نقل للأعلى">↑</button>
          <button class="ghost" data-move="1" ${i === list.length - 1 ? "disabled" : ""} aria-label="نقل للأسفل" title="نقل للأسفل">↓</button>
          ${x.hero || i === 0 ? "" : `<button class="btn soft xs" data-first>اجعلها الأولى</button>`}
          ${x.hero ? "" : `<button class="btn soft xs" data-hero>اجعلها الرئيسية</button>`}
          ${x.hero ? "" : `<button class="btn soft xs" data-toggle>${x.published ? "إخفاء" : "نشر"}</button>`}
          <button class="btn outline xs" data-edit>تعديل</button>
          <button class="btn xs adm-del" data-del>حذف</button>
        </div>
      </li>`).join("");
  }
  $("#list").addEventListener("click", async e => {
    const li = e.target.closest(".adm-item"), b = e.target.closest("button"); if (!li || !b) return;
    const r = await H.get(li.dataset.id); if (!r) return;
    if (b.dataset.move) return H.move(r.id, +b.dataset.move);
    if ("first" in b.dataset) { const n = (await H.all()).findIndex(x => x.id === r.id); for (let k = 0; k < n; k++) await H.move(r.id, -1); return toast("أصبحت الصورة الأولى في السلايدر"); }
    if ("hero" in b.dataset) { await H.setHero(r.id); return toast("تم تعيين الصورة الرئيسية"); }
    if ("toggle" in b.dataset) { await H.save({ ...r, published: !r.published }); return toast(r.published ? "تم إخفاء الصورة" : "تم نشر الصورة"); }
    if ("edit" in b.dataset) return startEdit(r);
    if ("del" in b.dataset) {
      if (!confirm(`حذف هذه الصورة${r.title_ar ? ` «${r.title_ar}»` : ""}؟ لا يمكن التراجع عن الحذف.${r.hero ? " ستعود الصورة الأصلية إلى أعلى الصفحة." : ""}`)) return;
      await H.remove(r.id); if (editing?.id === r.id) resetForm(); toast("تم حذف الصورة");
    }
  });

  H.onChange(render);
  render();
})();
