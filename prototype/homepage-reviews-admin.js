/* أزهار فلوريستا prototype — Homepage Management: customer reviews and the best-sellers status (Baianati, Step 4r).
   Reviews: customers send them from the homepage («شاركنا رأيك»); they arrive hidden. The owner shows, hides, orders
   or deletes them, and can add a real review received on WhatsApp / Instagram. Only shown reviews reach the homepage
   («شو بيحكوا زبائننا؟»). Same review store and actions as Step 4h (home-config.js).
   Best sellers: read only. The section ranks products by real orders; with fewer than 3 orders it stays hidden. */
(() => {
  "use strict";
  const C = window.FLHomeCfg;
  const $ = s => document.querySelector(s);
  if (!C || !$("#rvList")) return;
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  function toast(msg) { const el = $("#toast"); if (!el) return; el.textContent = msg; el.classList.add("on"); clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("on"), 2200); }

  async function renderReviews() {
    const list = await C.reviews(), pending = list.filter(r => !r.approved && r.source === "customer").length;
    $("#rvPending").hidden = !pending; $("#rvPending").textContent = `${pending} بانتظار المراجعة`;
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

  async function renderBest() {
    const orders = window.FLOrders && FLOrders.completed ? (await FLOrders.completed()) || [] : [];
    $("#bsState").textContent = orders.length >= 3
      ? `القسم ظاهر: يُحسب من ${orders.length} طلباً مكتملاً.`
      : `القسم مخفي الآن: عدد الطلبات المكتملة ${orders.length} (المحل لم يستلم طلبات بعد). يظهر تلقائياً عندما تصل الطلبات المكتملة إلى 3.`;
  }
  C.onChange(renderReviews);
  renderReviews(); renderBest();
})();
