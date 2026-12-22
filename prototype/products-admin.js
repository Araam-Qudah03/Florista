/* أزهار فلوريستا prototype — shop owner's Products dashboard (Baianati).
   Add products (one or more photos, name, price, optional description, category, published, available); edit names,
   prices, photos, descriptions and category; hide / show; available / not available; delete; restore an original
   product. Storage: catalog.js (IndexedDB in this browser); the menu applies it on its next load. */
(() => {
  "use strict";
  const C = window.FLCatalog, D = window.FL_DATA;
  const $ = s => document.querySelector(s);
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const money = n => `${(Math.round(n * 100) / 100).toFixed(2)} د.أ`;
  const cats = [...D.categories].sort((a, b) => a.sort - b.sort);
  const catName = id => cats.find(c => c.id === id)?.name_ar || "—";
  const PAGE = 40;
  let products = D.products, shown = PAGE;
  let editing = null;       // product being edited (null = new)
  let imgs = [];            // form photos: string paths or Blobs, first = card photo

  function toast(msg) {
    const el = $("#toast"); el.textContent = msg; el.classList.add("on");
    clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("on"), 2200);
  }
  const showErr = (sel, msg) => { const el = $(sel); el.textContent = msg || ""; el.hidden = !msg; };
  // Arabic number agreement, as on the menu page (BRIEF §8.5)
  const nProducts = n => n === 1 ? "منتج واحد" : n === 2 ? "منتجان" : n <= 10 ? `${n} منتجات` : `${n} منتجاً`;

  /* ---------- filters ---------- */
  const catOpts = cats.map(c => `<option value="${c.id}">${esc(c.name_ar)}</option>`).join("");
  $("#catFilter").innerHTML = `<option value="">كل الأقسام</option>${catOpts}`;
  $("#pCat").innerHTML = `<option value="">اختر القسم…</option>${catOpts}`;
  ["#q", "#catFilter", "#stFilter"].forEach(s => $(s).addEventListener("input", () => { shown = PAGE; render(); }));

  function filtered() {
    const q = $("#q").value.trim().toLowerCase(), cat = +$("#catFilter").value || 0, st = $("#stFilter").value;
    return products.filter(p => (!cat || p.cat === cat)
      && (!q || `${p.name_ar} ${p.name_en}`.toLowerCase().includes(q))
      && (!st || (st === "shown" && !p.hidden) || (st === "hidden" && p.hidden) || (st === "na" && !p.available)
        || (st === "new" && p.isNew) || (st === "changed" && p.changed)));
  }
  function render() {
    const list = filtered(), page = list.slice(0, shown);
    const hidden = products.filter(p => p.hidden).length;
    $("#count").textContent = `${nProducts(products.length)} · الظاهر في الأصناف: ${products.length - hidden}${list.length !== products.length ? ` · المعروض: ${list.length}` : ""}`;
    $("#empty").hidden = list.length > 0;
    $("#more").hidden = list.length <= shown;
    $("#list").innerHTML = page.map(p => `
      <li class="adm-item${p.hidden ? " off" : ""}" data-id="${p.id}">
        <img src="${esc(p.img)}" alt="" width="72" height="90" loading="lazy">
        <div class="adm-item-t">
          <b>${esc(p.name_ar)}</b>
          <span class="adm-price">${p.regular ? `<s>${money(p.regular)}</s> ` : ""}${money(p.price)}</span>
          <small>${esc(catName(p.cat))}${(p.imgs || []).length > 1 ? ` · ${p.imgs.length} صور` : ""}</small>
          <span class="adm-badges">
            <span class="adm-badge${p.hidden ? " grey" : ""}">${p.hidden ? "مخفي" : "ظاهر"}</span>
            ${p.available ? "" : `<span class="adm-badge grey">غير متوفر</span>`}
            ${p.isNew ? `<span class="adm-badge rose">جديد</span>` : p.changed ? `<span class="adm-badge rose">معدّل</span>` : ""}
          </span>
        </div>
        <div class="adm-actions">
          <button class="btn outline xs" data-edit>تعديل</button>
          <button class="btn soft xs" data-toggle="hidden">${p.hidden ? "إظهار" : "إخفاء"}</button>
          <button class="btn soft xs" data-toggle="available">${p.available ? "غير متوفر" : "متوفر"}</button>
          <button class="btn xs adm-del" data-del>حذف</button>
        </div>
      </li>`).join("");
  }
  $("#more").addEventListener("click", () => { shown += PAGE; render(); });

  async function reload() { products = C.merge(await C.records(), true); render(); }
  C.onChange(reload);

  /* ---------- save helpers: a record holds every field, so the menu needs nothing else ---------- */
  function recordOf(p, patch) {
    return { id: p.id, isNew: !!p.isNew || undefined, name_ar: p.name_ar, name_en: p.name_en, desc_ar: p.desc_ar || "", desc_en: p.desc_en || "",
      price: p.price, regular: p.regular || null, cat: p.cat, sub_ar: p.sub_ar || "", sub_en: p.sub_en || "", available: p.available, hidden: !!p.hidden, ...patch };
  }
  async function keepImages(p) { return (await C.get(p.id))?.images; }

  /* ---------- list actions ---------- */
  $("#list").addEventListener("click", async e => {
    const li = e.target.closest(".adm-item"), b = e.target.closest("button"); if (!li || !b) return;
    const p = products.find(x => x.id === +li.dataset.id); if (!p) return;
    if ("edit" in b.dataset) return openForm(p);
    if (b.dataset.toggle) {
      const k = b.dataset.toggle, v = k === "hidden" ? !p.hidden : !p.available;
      await C.put(recordOf(p, { [k]: v, images: await keepImages(p) }));
      return toast(k === "hidden" ? (v ? "تم إخفاء المنتج من الأصناف" : "تم إظهار المنتج في الأصناف") : (v ? "المنتج متوفر للطلب" : "المنتج غير متوفر الآن"));
    }
    if ("del" in b.dataset) {
      if (!confirm(`حذف «${p.name_ar}»؟ سيختفي من الأصناف ولا يمكن التراجع عن الحذف.`)) return;
      if (p.isNew) await C.drop(p.id); else await C.put({ id: p.id, deleted: true });
      toast("تم حذف المنتج");
    }
  });

  /* ---------- form ---------- */
  const dlg = $("#dlg");
  dlg.addEventListener("click", e => { if (e.target.closest("[data-close]") || e.target === dlg) dlg.close(); });
  function renderImgs() {
    $("#imgs").innerHTML = imgs.map((x, i) => `
      <figure class="adm-img${i === 0 ? " main" : ""}">
        <img src="${esc(C.src(x))}" alt="">
        ${i === 0 ? `<figcaption>صورة البطاقة</figcaption>` : `<button type="button" class="adm-img-b" data-first="${i}" title="اجعلها صورة البطاقة" aria-label="اجعلها صورة البطاقة">★</button>`}
        <button type="button" class="adm-img-b x" data-rm="${i}" title="إزالة الصورة" aria-label="إزالة الصورة">✕</button>
      </figure>`).join("");
  }
  $("#imgs").addEventListener("click", e => {
    const b = e.target.closest("button"); if (!b) return;
    if (b.dataset.rm) imgs.splice(+b.dataset.rm, 1);
    if (b.dataset.first) imgs.unshift(imgs.splice(+b.dataset.first, 1)[0]);
    renderImgs();
  });
  $("#pFiles").addEventListener("change", async e => {
    showErr("#imgErr", "");
    const files = [...e.target.files]; e.target.value = "";
    let bad = 0;
    for (const f of files) { try { imgs.push(await C.prepareImage(f)); } catch { bad++; } }
    if (bad) showErr("#imgErr", bad === 1 ? "ملف واحد ليس صورة أو أكبر من 20 ميغابايت، فلم يُضف." : `${bad} ملفات ليست صوراً أو أكبر من 20 ميغابايت، فلم تُضف.`);
    renderImgs();
  });

  function openForm(p) {
    editing = p || null;
    $("#pForm").reset(); showErr("#formErr", ""); showErr("#imgErr", "");
    imgs = p ? [...(p.imgs || [p.img])] : [];
    $("#dlgTitle").textContent = p ? `تعديل: ${p.name_ar}` : "إضافة منتج جديد";
    $("#saveBtn").textContent = p ? "حفظ التعديلات" : "حفظ ونشر";
    $("#restoreBtn").hidden = !(p && !p.isNew && p.changed);
    if (p) {
      $("#pNameAr").value = p.name_ar; $("#pNameEn").value = p.name_en || "";
      $("#pPrice").value = p.price; $("#pRegular").value = p.regular || "";
      $("#pCat").value = p.cat; $("#pDescAr").value = p.desc_ar || ""; $("#pDescEn").value = p.desc_en || "";
      $("#pSubAr").value = p.sub_ar || ""; $("#pSubEn").value = p.sub_en || "";
      $("#pShown").checked = !p.hidden; $("#pAvail").checked = !!p.available;
    } else {
      $("#pCat").value = $("#catFilter").value || ""; $("#pSubAr").value = ""; $("#pSubEn").value = "";
      $("#pShown").checked = true; $("#pAvail").checked = true;
    }
    renderImgs(); subOptions();
    dlg.showModal();
  }
  $("#addBtn").addEventListener("click", () => openForm(null));
  // Subcategory suggestions: the names already used in the chosen category
  function subOptions() {
    const cat = +$("#pCat").value, names = [...new Set(products.filter(p => p.cat === cat && p.sub_ar).map(p => p.sub_ar))];
    $("#subList").innerHTML = names.map(n => `<option value="${n.replace(/"/g, "&quot;")}">`).join("");
  }
  $("#pCat").addEventListener("change", subOptions);
  $("#restoreBtn").addEventListener("click", async () => {
    if (!editing || !confirm(`استرجاع «${editing.name_ar}» كما كان في الأصناف الأصلية؟ ستُلغى كل تعديلاته.`)) return;
    await C.drop(editing.id); dlg.close(); toast("تم استرجاع المنتج الأصلي");
  });

  $("#pForm").addEventListener("submit", async e => {
    e.preventDefault();
    const name_ar = $("#pNameAr").value.trim(), cat = +$("#pCat").value;
    const price = parseFloat($("#pPrice").value), regRaw = $("#pRegular").value.trim(), regular = regRaw ? parseFloat(regRaw) : null;
    const err = !imgs.length ? "أضف صورة واحدة على الأقل للمنتج."
      : !name_ar ? "اكتب اسم المنتج بالعربية."
      : !(price >= 0) || $("#pPrice").value === "" ? "اكتب سعر المنتج."
      : regular != null && !(regular > price) ? "السعر قبل الخصم يجب أن يكون أكبر من السعر."
      : !cat ? "اختر قسم المنتج." : "";
    if (err) return showErr("#formErr", err);
    showErr("#formErr", "");
    $("#saveBtn").disabled = true;
    try {
      const id = editing ? editing.id : await C.newId();
      const base = editing ? C.BASE.find(b => b.id === id) : null;
      // Keep the original photo path untouched when the owner did not change the photos
      const sameImgs = base && imgs.length === 1 && imgs[0] === base.img;
      await C.put({
        id, isNew: editing ? (editing.isNew || undefined) : true,
        name_ar, name_en: $("#pNameEn").value.trim(), desc_ar: $("#pDescAr").value.trim(), desc_en: $("#pDescEn").value.trim(),
        price: Math.round(price * 100) / 100, regular: regular != null ? Math.round(regular * 100) / 100 : null, cat,
        sub_ar: $("#pSubAr").value.trim(), sub_en: $("#pSubEn").value.trim(),
        available: $("#pAvail").checked, hidden: !$("#pShown").checked, images: sameImgs ? undefined : [...imgs]
      });
      dlg.close();
      toast(editing ? "تم حفظ التعديلات" : $("#pShown").checked ? `تمت إضافة المنتج إلى «${catName(cat)}»` : "تم حفظ المنتج (مخفي)");
    } catch (er) {
      console.error(er); showErr("#formErr", "تعذّر الحفظ. حاول مرة أخرى.");
    } finally { $("#saveBtn").disabled = false; }
  });

  render();
})();
