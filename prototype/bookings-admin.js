/* أزهار فلوريستا prototype — shop owner's bookings dashboard (Baianati, Step 4h).
   List with status, period and search filters; confirm, reject, mark done, cancel, re-open; change date and time
   (only free slots, checked again on save); working hours, slot length, capacity, booking horizon and notice;
   close a whole day or one slot. Storage: bookings.js. */
(() => {
  "use strict";
  const B = window.FLBookings, D = window.FL_DATA;
  const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const P = Object.fromEntries(D.products.map(p => [p.id, p]));
  const STATUS = { pending: "بانتظار التأكيد", suggested: "موعد مقترح", confirmed: "مؤكد", completed: "تم التنفيذ", rejected: "مرفوض", cancelled: "ملغى" };
  const DAYS = ["الأحد", "الاثنين", "الثلاثاء", "الأربعاء", "الخميس", "الجمعة", "السبت"];
  const loc = "ar-JO-u-nu-latn";
  const fullDate = d => B.parseYmd(d).toLocaleDateString(loc, { weekday: "long", day: "numeric", month: "long" });
  const timeLabel = hm => { const [h, m] = hm.split(":").map(Number); return new Date(2000, 0, 1, h, m).toLocaleTimeString(loc, { hour: "numeric", minute: "2-digit" }); };
  const stamp = ms => new Date(ms).toLocaleString(loc, { day: "numeric", month: "short", hour: "numeric", minute: "2-digit" });
  const nBookings = n => n === 1 ? "حجز واحد" : n === 2 ? "حجزان" : n <= 10 ? `${n} حجوزات` : `${n} حجزاً`;
  const errText = m => ({ slot_taken: "هذا الوقت محجوز بحجز آخر.", blocked: "هذا الوقت مغلق.", closed: "هذا الوقت خارج ساعات العمل." }[m] || "تعذّر الحفظ. حاول مرة أخرى.");
  function toast(msg) { const el = $("#toast"); el.textContent = msg; el.classList.add("on"); clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("on"), 2400); }
  const showErr = (sel, m) => { const e = $(sel); e.textContent = m || ""; e.hidden = !m; };

  /* ---------- tabs ---------- */
  document.querySelector(".bka-tabs").addEventListener("click", e => {
    const b = e.target.closest("[data-tab]"); if (!b) return;
    $$(".bka-tabs [data-tab]").forEach(x => { const on = x === b; x.classList.toggle("on", on); x.setAttribute("aria-selected", on); });
    ["list", "hours", "blocks"].forEach(k => { $(`#tab-${k}`).hidden = k !== b.dataset.tab; });
  });

  /* ---------- bookings list ---------- */
  let bookings = [];
  async function renderList() {
    bookings = await B.all();
    const today = B.ymd(new Date());
    const counts = Object.fromEntries(Object.keys(STATUS).map(k => [k, bookings.filter(b => b.status === k && (k !== "pending" || b.date >= today)).length]));
    const next = bookings.filter(b => b.status === "confirmed" && b.date >= today)[0];
    $("#stats").innerHTML = `
      <div class="bka-stat hot"><b>${counts.pending}</b><span>بانتظار التأكيد</span></div>
      <div class="bka-stat"><b>${counts.suggested}</b><span>موعد مقترح</span></div>
      <div class="bka-stat"><b>${counts.confirmed}</b><span>مؤكد</span></div>
      <div class="bka-stat"><b>${bookings.filter(b => b.date === today && B.ACTIVE.includes(b.status)).length}</b><span>مواعيد اليوم</span></div>
      <div class="bka-stat wide"><span>أقرب موعد مؤكد</span><b class="sm">${next ? `${fullDate(next.date)} · ${timeLabel(next.time)}` : "—"}</b></div>`;
    const q = $("#q").value.trim().toLowerCase(), fs = $("#fStatus").value, fw = $("#fWhen").value;
    const list = bookings.filter(b => (!fs || b.status === fs)
      && (fw === "all" || (fw === "today" ? b.date === today : fw === "past" ? b.date < today : b.date >= today))
      && (!q || [b.name, b.phone, b.ref, b.product_ar].join(" ").toLowerCase().includes(q)));
    if (fw === "past") list.reverse();
    $("#count").textContent = nBookings(list.length);
    $("#empty").hidden = list.length > 0;
    $("#list").innerHTML = list.map(b => {
      const p = P[b.productId], wa = "https://wa.me/" + b.phone.replace(/^0/, "962");
      const acts = b.status === "pending" ? `<button class="btn primary xs" data-st="confirmed">اعتماد الموعد المطلوب</button><button class="btn outline xs" data-suggest>اقتراح موعد آخر</button><button class="btn xs adm-del" data-st="rejected">رفض</button>`
        : b.status === "suggested" ? `<button class="btn primary xs" data-st="confirmed">الزبون وافق: تأكيد</button><a class="btn soft xs" href="${wa}?text=${encodeURIComponent(suggestMsg(b))}" target="_blank" rel="noopener">إرسال الاقتراح واتساب</a><button class="btn outline xs" data-suggest>موعد آخر</button><button class="btn xs adm-del" data-st="rejected">رفض</button>`
        : b.status === "confirmed" ? `<button class="btn soft xs" data-st="completed">تم التنفيذ</button><button class="btn xs adm-del" data-st="cancelled">إلغاء الحجز</button>`
        : `<button class="btn outline xs" data-st="pending">إعادة فتح</button>`;
      return `<li class="bka-item st-${b.status}" data-id="${b.id}">
        <div class="bka-when"><b>${timeLabel(b.time)}</b><span>${fullDate(b.date)}</span></div>
        <div class="bka-main">
          <p class="bka-top"><span class="adm-badge st-${b.status}">${STATUS[b.status]}</span><span class="muted small" dir="ltr">${esc(b.ref)}</span></p>
          <p class="bka-prod">${p ? `<img src="${p.img}" alt="" width="44" height="44">` : ""}<b>${esc(b.product_ar)}</b></p>
          <p class="bka-cust"><b>${esc(b.name)}</b> · <a href="tel:${esc(b.phone)}" dir="ltr">${esc(b.phone)}</a> · <a href="${wa}" target="_blank" rel="noopener">واتساب</a></p>
          ${b.date_text ? `<p class="bka-typed">التاريخ كما كتبه الزبون: <b dir="ltr">${esc(b.date_text)}</b></p>` : ""}
          ${b.requested && (b.requested.date !== b.date || b.requested.time !== b.time) ? `<p class="bka-typed">الموعد الذي طلبه الزبون: <b>${fullDate(b.requested.date)} · ${timeLabel(b.requested.time)}</b></p>` : ""}
          ${b.notes ? `<p class="bka-notes">${esc(b.notes)}</p>` : ""}
          <details class="bka-hist"><summary>سجل الحجز</summary><ol>${(b.history || []).map(h => `<li>${stamp(h.at)} — ${STATUS[h.status]}${h.note ? ` <span dir="ltr">(${esc(h.note)})</span>` : ""}</li>`).join("")}</ol></details>
        </div>
        <div class="adm-actions bka-acts">${acts}${b.status === "confirmed" ? `<button class="btn outline xs" data-move>تغيير الموعد</button>` : ""}</div>
      </li>`;
    }).join("");
  }
  ["#q", "#fStatus", "#fWhen"].forEach(s => $(s).addEventListener("input", renderList));
  $("#list").addEventListener("click", async e => {
    const li = e.target.closest(".bka-item"), b = e.target.closest("button"); if (!li || !b) return;
    const bk = bookings.find(x => x.id === li.dataset.id); if (!bk) return;
    if (b.dataset.st) {
      const st = b.dataset.st;
      if ((st === "rejected" || st === "cancelled") && !confirm(`${st === "rejected" ? "رفض" : "إلغاء"} حجز ${bk.name} يوم ${fullDate(bk.date)} الساعة ${timeLabel(bk.time)}؟ سيصبح الوقت متاحاً لغيره.`)) return;
      try { await B.setStatus(bk.id, st); toast({ confirmed: "تم تأكيد الحجز", rejected: "تم رفض الحجز", completed: "تم تسجيل الحجز كمنفّذ", cancelled: "تم إلغاء الحجز", pending: "أُعيد فتح الحجز" }[st]); }
      catch (er) { toast(errText(er.message)); }
      return;
    }
    if ("move" in b.dataset) openMove(bk, false);
    if ("suggest" in b.dataset) openMove(bk, true);
  });
  const suggestMsg = b => `مرحباً ${b.name}، بخصوص طلب حجز «${b.product_ar}» (رقم ${b.ref}) من أزهار فلوريستا: الموعد المطلوب غير متاح، ونقترح ${fullDate(b.date)} الساعة ${timeLabel(b.time)}. هل يناسبك؟`;

  /* ---------- change date and time ---------- */
  const dlg = $("#moveDlg"); let moving = null, mTime = null, suggesting = false;
  async function renderMoveSlots() {
    mTime = null; showErr("#moveErr", "");
    const d = $("#mDate").value; if (!d) { $("#mSlots").innerHTML = ""; return; }
    const slots = await B.availability(d, moving.id);
    const label = { free: "متاح", full: "محجوز", blocked: "مغلق", past: "مضى" };
    $("#mSlots").innerHTML = slots.length ? slots.map(s => { const cur = d === moving.date && s.time === moving.time;
      return `<button type="button" class="bk-slot ${s.state}${cur ? " cur" : ""}" data-time="${s.time}" ${s.state === "free" && !cur ? "" : "disabled"}><b>${timeLabel(s.time)}</b><small>${cur ? "الحالي" : label[s.state]}</small></button>`; }).join("")
      : `<p class="muted">المحل مغلق في هذا اليوم.</p>`;
  }
  function openMove(bk, suggest) {
    moving = bk; suggesting = suggest;
    $("#moveTitle").textContent = suggest ? "اقتراح موعد آخر" : "تغيير الموعد";
    $("#moveSave").textContent = suggest ? "حفظ الاقتراح" : "حفظ الموعد الجديد";
    $("#moveWho").textContent = `${bk.name} — ${bk.product_ar} (${suggest ? "الموعد المطلوب" : "الموعد الحالي"}: ${fullDate(bk.date)} · ${timeLabel(bk.time)})${suggest ? ". يُحجز الموعد المقترح للزبون ويبقى الطلب غير مؤكد حتى يوافق." : ""}`;
    $("#mDate").min = B.ymd(new Date()); $("#mDate").value = bk.date; renderMoveSlots(); dlg.showModal();
  }
  $("#mDate").addEventListener("change", renderMoveSlots);
  $("#mSlots").addEventListener("click", e => { const s = e.target.closest("[data-time]"); if (!s || s.disabled) return; mTime = s.dataset.time; $$("#mSlots .bk-slot").forEach(x => x.classList.toggle("on", x === s)); });
  $("#moveForm").addEventListener("submit", async e => {
    if (e.submitter && e.submitter.value === "cancel") return;
    e.preventDefault();
    if (!mTime) return showErr("#moveErr", "اختر وقتاً متاحاً.");
    try {
      if (suggesting) { await B.suggest(moving.id, $("#mDate").value, mTime); dlg.close(); toast("حُفظ الاقتراح. أرسله للزبون بزر «إرسال الاقتراح واتساب»"); }
      else { await B.reschedule(moving.id, $("#mDate").value, mTime); dlg.close(); toast("تم تغيير الموعد"); }
    }
    catch (er) { showErr("#moveErr", errText(er.message)); renderMoveSlots(); }
  });

  /* ---------- working hours ---------- */
  async function renderHours() {
    const st = await B.settings();
    $("#hoursRows").innerHTML = [6, 0, 1, 2, 3, 4, 5].map(d => { const v = st.days[d]; return `<tr data-d="${d}">
      <td>${DAYS[d]}</td><td><input type="checkbox" class="hOpen" ${v.open ? "checked" : ""} aria-label="مفتوح ${DAYS[d]}"></td>
      <td><input type="time" class="hFrom" value="${v.from}" step="900" aria-label="من"></td><td><input type="time" class="hTo" value="${v.to}" step="900" aria-label="إلى"></td></tr>`; }).join("");
    $("#sSlot").value = st.slotMinutes; $("#sCap").value = st.capacity; $("#sHorizon").value = st.horizonDays; $("#sNotice").value = st.noticeHours;
  }
  $("#hoursForm").addEventListener("submit", async e => {
    e.preventDefault();
    const st = await B.settings(), days = {};
    for (const tr of $$("#hoursRows tr")) {
      const d = +tr.dataset.d, open = tr.querySelector(".hOpen").checked, from = tr.querySelector(".hFrom").value, to = tr.querySelector(".hTo").value;
      if (open && (!from || !to || from >= to)) return showErr("#hoursErr", `وقت الإغلاق يجب أن يكون بعد وقت الفتح (${DAYS[d]}).`);
      days[d] = { open, from: from || "10:00", to: to || "22:00" };
    }
    const cap = Math.round(+$("#sCap").value), hz = Math.round(+$("#sHorizon").value), nt = Math.round(+$("#sNotice").value);
    if (!(cap >= 1 && cap <= 10) || !(hz >= 1 && hz <= 365) || !(nt >= 0 && nt <= 168)) return showErr("#hoursErr", "تحقّق من الأرقام: الحجوزات 1–10، الأيام 1–365، الساعات 0–168.");
    showErr("#hoursErr", "");
    await B.saveSettings({ ...st, days, slotMinutes: +$("#sSlot").value, capacity: cap, horizonDays: hz, noticeHours: nt });
    toast("تم حفظ ساعات العمل");
  });

  /* ---------- blocked days and slots ---------- */
  async function renderBlockTimes() {
    const d = $("#bDate").value, st = await B.settings();
    const day = d ? st.days[B.parseYmd(d).getDay()] : null, opts = [`<option value="">اليوم كاملاً</option>`];
    if (day && day.open) {
      const [fh, fm] = day.from.split(":").map(Number), [th, tm] = day.to.split(":").map(Number);
      for (let m = fh * 60 + fm; m + st.slotMinutes <= th * 60 + tm; m += st.slotMinutes) { const hm = `${String(Math.floor(m / 60)).padStart(2, "0")}:${String(m % 60).padStart(2, "0")}`; opts.push(`<option value="${hm}">${timeLabel(hm)}</option>`); }
    }
    $("#bTime").innerHTML = opts.join("");
  }
  async function renderBlocks() {
    const today = B.ymd(new Date()), list = (await B.blocks()).filter(b => b.date >= today).sort((a, b) => (a.date + (a.time || "")).localeCompare(b.date + (b.time || "")));
    $("#blocksEmpty").hidden = list.length > 0;
    $("#blocks").innerHTML = list.map(b => `<li class="adm-item" data-id="${b.id}"><div class="adm-item-t"><b>${fullDate(b.date)} · ${b.time ? timeLabel(b.time) : "اليوم كاملاً"}</b>${b.reason ? `<small>${esc(b.reason)}</small>` : ""}</div>
      <div class="adm-actions"><button class="btn xs adm-del" data-unblock>فتح</button></div></li>`).join("");
  }
  $("#bDate").min = B.ymd(new Date());
  $("#bDate").addEventListener("change", renderBlockTimes);
  $("#blockForm").addEventListener("submit", async e => {
    e.preventDefault();
    const date = $("#bDate").value, time = $("#bTime").value || null;
    if (!date) return showErr("#blockErr", "اختر التاريخ.");
    const busy = bookings.filter(b => b.date === date && (!time || b.time === time) && B.ACTIVE.includes(b.status));
    if (busy.length && !confirm(`يوجد ${nBookings(busy.length)} في هذا ${time ? "الوقت" : "اليوم"}. الإغلاق يمنع الحجوزات الجديدة فقط ولا يلغي الحجوزات الحالية. متابعة؟`)) return;
    showErr("#blockErr", "");
    await B.addBlock({ date, time, reason: $("#bReason").value.trim() });
    $("#bReason").value = ""; toast(time ? "تم إغلاق الوقت" : "تم إغلاق اليوم");
  });
  $("#blocks").addEventListener("click", async e => { const b = e.target.closest("[data-unblock]"); if (!b) return; await B.removeBlock(b.closest("[data-id]").dataset.id); toast("تم فتح الوقت للحجز"); });

  const all = () => { renderList(); renderBlocks(); };
  B.onChange(all);
  all(); renderHours();
})();
