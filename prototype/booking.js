/* أزهار فلوريستا prototype — customer booking page (Baianati, Step 4h).
   booking.html?item=ID: the product, then a date (the next bookable days), then a free time slot, then name, phone
   and notes. Taken, blocked and closed slots cannot be chosen; the store checks the slot again when saving, so two
   customers can never get the same one. Booking categories only (FLBookings.DEFAULTS.cats). */
(() => {
  "use strict";
  const B = window.FLBookings;
  const { P, $, esc, t, nm, qs, priceHTML } = FL;
  FL.strings({
    ar: {
      bk_title: "حجز موعد مسبق", bk_sub: "اختر التاريخ والوقت، وسيتواصل معك المحل لتأكيد الحجز.",
      bk_date: "اختر التاريخ", bk_time: "اختر الوقت", bk_info: "بياناتك",
      bk_name: "الاسم", bk_phone: "رقم الهاتف", bk_notes: "ملاحظات أو طلبات خاصة (اختياري)", bk_notes_ph: "مثال: لون السيارة، الألوان المفضّلة، مكان التركيب…",
      bk_submit: "تأكيد طلب الحجز", bk_free: "متاح", bk_full: "محجوز", bk_blocked: "غير متاح", bk_past: "قريب جداً",
      bk_closed: "مغلق", bk_none_day: "لا توجد أوقات متاحة في هذا اليوم. اختر يوماً آخر.", bk_slots_n: n => n === 1 ? "وقت واحد" : n === 2 ? "وقتان" : n <= 10 ? `${n} أوقات` : `${n} وقتاً`,
      bk_err_date: "اختر التاريخ والوقت أولاً.", bk_err_name: "اكتب اسمك.", bk_err_phone: "اكتب رقم هاتف صحيحاً، مثل 0791234567.",
      bk_err_taken: "عذراً، حُجز هذا الوقت للتو. اختر وقتاً آخر.", bk_err_soon: "هذا الوقت قريب جداً. اختر وقتاً لاحقاً.", bk_err_other: "تعذّر حفظ الحجز. حاول مرة أخرى.",
      bk_done: "تم استلام طلب حجزك", bk_done_sub: "حجزك بانتظار تأكيد المحل. سنتواصل معك على رقمك قريباً.",
      bk_ref: "رقم الحجز", bk_when: "الموعد", bk_status: "الحالة", bk_pending: "بانتظار التأكيد",
      bk_more: "تصفّح الأصناف", bk_not: "الحجز المسبق متاح لزينة السيارات وستاندات الافتتاح فقط.", bk_pick: "اختر منتجاً للحجز",
      bk_cats_link: "زينة سيارات", bk_stand_link: "ستاند افتتاح", bk_change: "تغيير المنتج"
    },
    en: {
      bk_title: "Book an appointment", bk_sub: "Pick a date and time; the shop will contact you to confirm.",
      bk_date: "Choose a date", bk_time: "Choose a time", bk_info: "Your details",
      bk_name: "Name", bk_phone: "Phone number", bk_notes: "Notes or special requests (optional)", bk_notes_ph: "E.g. car colour, preferred colours, where to set it up…",
      bk_submit: "Request booking", bk_free: "Available", bk_full: "Booked", bk_blocked: "Unavailable", bk_past: "Too soon",
      bk_closed: "Closed", bk_none_day: "No times left on this day. Please pick another day.", bk_slots_n: n => `${n} ${n === 1 ? "slot" : "slots"}`,
      bk_err_date: "Choose a date and time first.", bk_err_name: "Enter your name.", bk_err_phone: "Enter a valid phone number, e.g. 0791234567.",
      bk_err_taken: "Sorry, this time was just booked. Please pick another.", bk_err_soon: "This time is too soon. Please pick a later one.", bk_err_other: "The booking could not be saved. Please try again.",
      bk_done: "Your booking request is in", bk_done_sub: "It is waiting for the shop's confirmation. We will contact you soon.",
      bk_ref: "Booking number", bk_when: "Appointment", bk_status: "Status", bk_pending: "Waiting for confirmation",
      bk_more: "Browse categories", bk_not: "Advance booking is available for Car Decoration and Opening Stands only.", bk_pick: "Choose a product to book",
      bk_cats_link: "Car Decoration", bk_stand_link: "Opening Stands", bk_change: "Change product"
    }
  });
  const tr = (k, ...a) => { const s = t(k); return typeof s === "function" ? s(...a) : s; };
  const p = P[+qs.get("item")];
  let st = null, days = [], date = null, time = null;
  const loc = () => (FL.lang === "ar" ? "ar-JO-u-nu-latn" : "en-GB");
  const dayLabel = d => B.parseYmd(d).toLocaleDateString(loc(), { weekday: "short" });
  const dateLabel = d => B.parseYmd(d).toLocaleDateString(loc(), { day: "numeric", month: "short" });
  const fullDate = d => B.parseYmd(d).toLocaleDateString(loc(), { weekday: "long", day: "numeric", month: "long", year: "numeric" });
  const timeLabel = hm => { const [h, m] = hm.split(":").map(Number); const d = new Date(2000, 0, 1, h, m); return d.toLocaleTimeString(loc(), { hour: "numeric", minute: "2-digit" }); };

  function notBookable() {
    $("#bk").innerHTML = `<section class="bk-card bk-empty"><h1 class="d-m">${t("bk_title")}</h1><p class="muted">${t("bk_not")}</p>
      <p class="bk-links"><a class="btn primary sm" href="menu.html#cat-142">${t("bk_cats_link")}</a><a class="btn primary sm" href="menu.html#cat-146">${t("bk_stand_link")}</a></p></section>`;
  }
  async function render() {
    if (!p || !p.available || !B.isBookable(p, st)) return notBookable();
    $("#bk").innerHTML = `
      <div class="bk-head"><p class="mp-eyebrow">${t("bk_title")}</p><h1 class="d-l">${esc(nm(p))}</h1><p class="muted">${t("bk_sub")}</p></div>
      <div class="bk-grid">
        <aside class="bk-card bk-prod">
          <div class="row-img"><img src="${p.img}" alt="" width="220" height="230"></div>
          <h2>${esc(nm(p))}</h2><span class="row-price">${priceHTML(p)}</span>
          <a class="bk-change" href="menu.html#cat-${p.cat}">${t("bk_change")}</a>
        </aside>
        <form class="bk-card bk-form" id="bkForm" novalidate>
          <h2 class="bk-step"><i>1</i>${t("bk_date")}</h2>
          <div class="bk-days" id="bkDays" role="listbox" aria-label="${t("bk_date")}"></div>
          <h2 class="bk-step"><i>2</i>${t("bk_time")}</h2>
          <div class="bk-slots" id="bkSlots" role="listbox" aria-label="${t("bk_time")}"></div>
          <h2 class="bk-step"><i>3</i>${t("bk_info")}</h2>
          <div class="bk-fields">
            <label class="field"><span>${t("bk_name")} *</span><input id="bkName" autocomplete="name" maxlength="60" required></label>
            <label class="field"><span>${t("bk_phone")} *</span><input id="bkPhone" type="tel" inputmode="tel" autocomplete="tel" maxlength="16" dir="ltr" placeholder="07XXXXXXXX" required></label>
            <label class="field bk-wide"><span>${t("bk_notes")}</span><textarea id="bkNotes" rows="3" maxlength="400" placeholder="${t("bk_notes_ph")}"></textarea></label>
          </div>
          <p class="adm-err bk-err" id="bkErr" role="alert" hidden></p>
          <button class="btn primary bk-submit" type="submit" id="bkSubmit">${t("bk_submit")}</button>
        </form>
      </div>`;
    await renderDays();
  }
  async function renderDays() {
    days = await B.calendar();
    if (!$("#bkDays")) return;   // the page moved on (booking done) while the calendar was read
    if (!date || !days.some(d => d.date === date && d.free)) { date = (days.find(d => d.free) || {}).date || null; time = null; }
    $("#bkDays").innerHTML = days.map(d => `<button type="button" class="bk-day${d.date === date ? " on" : ""}" data-day="${d.date}" ${d.free ? "" : "disabled"} role="option" aria-selected="${d.date === date}">
      <small>${dayLabel(d.date)}</small><b>${dateLabel(d.date)}</b><em>${!d.open ? t("bk_closed") : d.free ? tr("bk_slots_n", d.free) : t("bk_full")}</em></button>`).join("");
    // Bring the chosen day into the row's view without moving the page
    const on = $(".bk-day.on"), row = $("#bkDays");
    if (on) { const r = on.getBoundingClientRect(), rr = row.getBoundingClientRect(); if (r.left < rr.left || r.right > rr.right) row.scrollLeft += (r.left + r.width / 2) - (rr.left + rr.width / 2); }
    await renderSlots();
  }
  async function renderSlots() {
    if (!date) { $("#bkSlots").innerHTML = `<p class="muted">${t("bk_none_day")}</p>`; return; }
    const slots = await B.availability(date);
    if (!$("#bkSlots")) return;
    if (time && !slots.some(s => s.time === time && s.state === "free")) time = null;
    const label = { free: t("bk_free"), full: t("bk_full"), blocked: t("bk_blocked"), past: t("bk_past") };
    $("#bkSlots").innerHTML = slots.some(s => s.state === "free") ? slots.map(s => `<button type="button" class="bk-slot ${s.state}${s.time === time ? " on" : ""}" data-time="${s.time}" ${s.state === "free" ? "" : "disabled"} role="option" aria-selected="${s.time === time}">
      <b>${timeLabel(s.time)}</b><small>${label[s.state]}</small></button>`).join("") : `<p class="muted">${t("bk_none_day")}</p>`;
  }
  const err = m => { const e = $("#bkErr"); e.textContent = m || ""; e.hidden = !m; if (m) e.scrollIntoView({ block: "center", behavior: "smooth" }); };
  // Jordanian mobile: 07XXXXXXXX, 7XXXXXXXX, +9627XXXXXXXX or 009627XXXXXXXX; other numbers: 8–15 digits
  const normPhone = v => { const d = v.replace(/[\s\-()]/g, "").replace(/^\+/, "00"); return /^(00962|0)?7[789]\d{7}$/.test(d) ? "0" + d.replace(/^(00962|0)/, "") : /^\d{8,15}$/.test(d) ? d : null; };

  document.addEventListener("click", async e => {
    const d = e.target.closest("[data-day]");
    if (d && !d.disabled) { date = d.dataset.day; time = null; err(""); document.querySelectorAll(".bk-day").forEach(b => { const on = b === d; b.classList.toggle("on", on); b.setAttribute("aria-selected", on); }); await renderSlots(); return; }
    const s = e.target.closest("[data-time]");
    if (s && !s.disabled) { time = s.dataset.time; err(""); document.querySelectorAll(".bk-slot").forEach(b => { const on = b === s; b.classList.toggle("on", on); b.setAttribute("aria-selected", on); }); }
  });
  document.addEventListener("submit", async e => {
    if (e.target.id !== "bkForm") return;
    e.preventDefault();
    const name = $("#bkName").value.trim(), phone = normPhone($("#bkPhone").value);
    if (!date || !time) return err(t("bk_err_date"));
    if (name.length < 2) { $("#bkName").focus(); return err(t("bk_err_name")); }
    if (!phone) { $("#bkPhone").focus(); return err(t("bk_err_phone")); }
    err(""); $("#bkSubmit").disabled = true;
    try {
      const r = await B.create({ productId: p.id, product_ar: p.name_ar, product_en: p.name_en, cat: p.cat, price: p.price, date, time, name, phone, notes: $("#bkNotes").value.trim() });
      done(r);
    } catch (er) {
      const m = er.message === "slot_taken" || er.message === "blocked" ? t("bk_err_taken") : er.message === "too_soon" ? t("bk_err_soon") : t("bk_err_other");
      if (er.message !== "slot_taken" && er.message !== "blocked" && er.message !== "too_soon") console.error(er);
      err(m); await renderDays();
    } finally { const b = $("#bkSubmit"); if (b) b.disabled = false; }
  });
  function done(r) {
    $("#bk").innerHTML = `<section class="bk-card bk-done" role="status">
      <span class="bk-check" aria-hidden="true">✓</span>
      <h1 class="d-m">${t("bk_done")}</h1><p class="muted">${t("bk_done_sub")}</p>
      <dl class="bk-sum">
        <div><dt>${t("bk_ref")}</dt><dd dir="ltr">${esc(r.ref)}</dd></div>
        <div><dt>${t("bk_when")}</dt><dd>${fullDate(r.date)} · ${timeLabel(r.time)}</dd></div>
        <div><dt>${t("bk_status")}</dt><dd><span class="adm-badge">${t("bk_pending")}</span></dd></div>
      </dl>
      <p class="bk-prod-line"><img src="${p.img}" alt="" width="56" height="56"><b>${esc(nm(p))}</b></p>
      <a class="btn primary sm" href="menu.html">${t("bk_more")}</a></section>`;
    scrollTo({ top: 0, behavior: "smooth" });
  }

  B.onChange(() => { if ($("#bkDays")) renderDays(); });
  FL.onLang(() => { document.title = `${FL.lang === "ar" ? FL.D.shop.name_ar : FL.D.shop.name_en} — ${t("bk_title")}`; if ($("#bkForm") || $(".bk-empty")) render(); });
  B.settings().then(s => { st = s; FL.applyLang(); render(); });
})();
