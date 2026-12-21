/* أزهار فلوريستا prototype — checkout (Baianati).
   Baianati Platform's /checkout (source/platform-pages/checkout.*.html): step bar (cart → confirm and pay), cart lines
   and order summary, the WhatsApp-code sign-in sheet, delivery method (fast delivery / pickup from the branch), the
   address sheet, car type and colour for street sales units, order notes, coupon, payment methods, then the success
   screen. Shop facts: source/admin-audit.md via prototype/data.js. Nothing is ever sent from this page. */
(() => {
  "use strict";
  const { D, P, $, $$, esc, money, t, nm, priceHTML } = FL;

  FL.strings({
    ar: {
      co_title: "السلة", from: "من", step_cart: "سلة التسوق", step_pay: "التأكيد والدفع",
      cart_empty: "سلة التسوق فارغة.", browse: "تصفح القائمة", remove: "حذف",
      summary: "ملخص الطلب", subtotal: "المجموع الفرعي", coupon_row: "كود الخصم", discounts: "خصومات على المنتجات",
      shipping: "تكلفة الشحن", eta: "الوقت المتوقع للتوصيل", prep_eta: "وقت التحضير المتوقع", due: "المبلغ المستحق",
      eta_drive: "وقت القيادة (Google)", eta_drive_prep: "التحضير {p} د + وقت القيادة (Google)", eta_need_addr: "بعد إضافة العنوان",
      continue: "متابعة الطلب", confirm_pay: "التأكيد والدفع", back_cart: "رجوع للسلة",
      method: "طريقة التوصيل", fast: "توصيل سريع", fast_l: "توصيل خلال ٣٠–٤٥ دقيقة", pickup: "استلام من الفرع", pickup_l: "بدون رسوم توصيل",
      table_l: "نوصل طلبك إلى الطاولة", street_l: "نوصل طلبك إلى سيارتك",
      address: "العنوان", address_tap: "حدد موقعك — اضغط لإضافة عنوان", change: "تغيير",
      car_h: "نوع السيارة / لون السيارة", car_need: "مطلوب للطلبات من هذه وحدة البيع.", car_type: "نوع السيارة", car_color: "لون السيارة",
      notes: "ملاحظات الطلب (اختياري)", coupon: "رمز الخصم", apply: "تطبيق الرمز", coupon_proto: "نموذج: الرمز ما بينفحص هون.",
      pay_h: "طريقة الدفع", pay_online: "الدفع عبر الإنترنت", not_avail: "غير متوفر حالياً",
      pay_cash: "الدفع عند الاستلام", pay_cash_l: "الدفع نقداً عند استلام الطلب",
      pay_visa: "الدفع عند الاستلام باستخدام فيزا", pay_visa_l: "ادفع ببطاقة فيزا عند استلام الطلب",
      pay_cliq: "CliQ Payment", pay_cliq_l: "ارفع صورة أو ملف التحويل؛ سيتم تأكيد الطلب بعد مراجعة الإدارة",
      cliq_alias: "الاسم المستعار / الجوال:", cliq_name: "اسم الحساب:", cliq_name_v: "كما هو في إعدادات المتجر",
      cliq_file: "إرفاق صورة/ملف المعاملة",
      // sign-in sheet (platform wording)
      signin: "تسجيل الدخول", signin_l: "أدخل اسمك ورقم هاتفك، ثم اضغط «إرسال الرمز» لاستلام رمز التحقق عبر واتساب.",
      name: "الاسم الكامل", phone: "رقم الهاتف", code: "رمز التحقق", send_code: "إرسال الرمز",
      signin_auto: "يُنشأ حساب جديد تلقائياً بعد التحقق — لا حاجة لصفحة تسجيل منفصلة.",
      code_proto: "نموذج تجريبي: لم يُرسل أي رمز. اكتب أي 4 أرقام.", signed_as: "مسجّل باسم",
      // address sheet
      addr_add: "إضافة عنوان", addr_search: "ابحث عن عنوان…", use_loc: "استخدام موقعي الحالي",
      loc_proto: "نموذج: الموقع ما بينقرأ هون.", map_ph: "الخريطة (Google Maps) بالموقع الحقيقي",
      addr_h: "عنوان التوصيل", addr_req: "جميع الحقول ذات * مطلوبة.",
      building: "المبنى / العنوان *", street: "الشارع *", apt: "رقم الشقة *", floor: "الطابق *", dirs: "توجيهات إضافية (اختياري)",
      addr_save: "حفظ العنوان", demo_dist: "تجربة: مسافة القيادة من المحل", km: "كم",
      out_range: "التوصيل غير متاح لموقعك.",
      // validation
      need_fields: "عبّي الحقول المطلوبة.", need_addr: "يرجى تأكيد عنوان التوصيل على الخريطة لحساب رسوم التوصيل.", need_car: "اكتب نوع ولون السيارة.",
      need_receipt: "ارفع صورة إيصال CliQ.", bad_phone: "رقم الهاتف لازم يكون 07XXXXXXXX.", bad_code: "اكتب رمز من 4 أرقام.",
      // success (platform wording)
      ok_title: "تمت عملية الدفع بنجاح!", ref: "رمز المرجع:", ok_prep: "التحضير المتوقع (الطلب):", ok_sum: "ملخص التوصيل",
      track: "تتبع الطلبات", home: "العودة إلى الصفحة الرئيسية", ok_proto: "هذا نموذج تجريبي: لم يُرسل أي طلب أو رسالة.",
      track_proto: "نموذج: صفحة تتبع الطلبات بتنبني بالموقع الحقيقي."
    },
    en: {
      co_title: "Cart", from: "from", step_cart: "Cart", step_pay: "Confirm and pay",
      cart_empty: "Your cart is empty.", browse: "Browse menu", remove: "Remove",
      summary: "Order summary", subtotal: "Subtotal", coupon_row: "Coupon code", discounts: "Product discounts",
      shipping: "Shipping", eta: "Est. delivery time", prep_eta: "Est. preparation time", due: "Amount due",
      eta_drive: "Drive time (Google)", eta_drive_prep: "{p} min preparation + drive time (Google)", eta_need_addr: "After you add the address",
      continue: "Continue", confirm_pay: "Confirm and pay", back_cart: "Back to cart",
      method: "Delivery method", fast: "Fast delivery", fast_l: "Delivery in 30–45 minutes", pickup: "Pickup at branch", pickup_l: "No delivery fee",
      table_l: "We bring the order to your table", street_l: "We bring the order to your car",
      address: "Address", address_tap: "Set your location — tap to add an address", change: "Change",
      car_h: "Car type / Car color", car_need: "Required for orders from this sale unit.", car_type: "Car type", car_color: "Car color",
      notes: "Order notes (optional)", coupon: "Discount code", apply: "Apply", coupon_proto: "Prototype: codes are not checked here.",
      pay_h: "Payment method", pay_online: "Pay online", not_avail: "Not available at the moment",
      pay_cash: "Cash on delivery", pay_cash_l: "Pay with cash when you receive your order",
      pay_visa: "Cash on Delivery Using Visa", pay_visa_l: "Pay by Visa card when you receive your order",
      pay_cliq: "CliQ Payment", pay_cliq_l: "Upload proof of transfer; your order will be confirmed after review",
      cliq_alias: "Alias / mobile:", cliq_name: "Account name:", cliq_name_v: "as set in the store settings",
      cliq_file: "Attach transfer receipt",
      signin: "Sign in", signin_l: "Enter your name and phone number, then tap Send code to receive a WhatsApp verification code.",
      name: "Full name", phone: "Phone number", code: "Verification code", send_code: "Send code",
      signin_auto: "New customers are registered automatically after verification — no separate sign-up needed.",
      code_proto: "Prototype: no code was sent. Type any 4 digits.", signed_as: "Signed in as",
      addr_add: "Add address", addr_search: "Search for an address…", use_loc: "Use current location",
      loc_proto: "Prototype: location is not read here.", map_ph: "Map (Google Maps) on the real site",
      addr_h: "Delivery address", addr_req: "All fields marked with * are required.",
      building: "Building / title *", street: "Street *", apt: "Apartment no. *", floor: "Floor *", dirs: "Additional directions (optional)",
      addr_save: "Save address", demo_dist: "Demo: driving distance from the shop", km: "km",
      out_range: "Delivery is not available for your location.",
      need_fields: "Fill in the required fields.", need_addr: "Please confirm the delivery address on the map to calculate the delivery fee.", need_car: "Enter the car type and colour.",
      need_receipt: "Upload the CliQ receipt.", bad_phone: "The phone number must be 07XXXXXXXX.", bad_code: "Enter a 4-digit code.",
      ok_title: "Payment successful!", ref: "Your reference:", ok_prep: "Est. preparation (order):", ok_sum: "Delivery summary",
      track: "Track orders", home: "Back to home", ok_proto: "This is a prototype: no order or message was sent.",
      track_proto: "Prototype: the order tracking page comes with the real site."
    }
  });
  const tf = (k, v) => t(k).replace(/\{(\w+)\}/g, (_, x) => v[x]);

  /* ---------- state (kept for the visit) ---------- */
  const S = JSON.parse(sessionStorage.getItem("fl_co") || "null") || {
    step: 1, method: sessionStorage.getItem("fl_channel") === "pickup" ? "pickup" : "delivery",
    address: null, km: 4, pay: "cash", notes: "", car: { type: "", color: "" }, user: null, receipt: ""
  };
  const save = () => sessionStorage.setItem("fl_co", JSON.stringify(S));
  const session = FL.session;
  const method = () => session ? (session.street ? "street" : "table") : S.method;
  let done = null;   // success screen data

  // Flat fee per driving-distance band (admin-audit: 0–6 km 2, 6–10 km 3, 10–150 km 5 JOD); outside every band = blocked
  const bands = D.shop.delivery_bands;
  const bandFee = km => { const b = bands.find(([a, z]) => km >= a && km <= z); return b ? b[2] : null; };
  const minFee = Math.min(...bands.map(b => b[2]));
  const prepMax = () => Math.max(0, ...FL.cart.map(l => P[l.id].prep || 0));
  function calc() {
    const sub = FL.subtotal(), m = method();
    const fee = m === "delivery" ? (S.address ? bandFee(S.address.km) : null) : 0;
    const blocked = m === "delivery" && S.address && fee == null;
    return { sub, m, fee, blocked, due: sub + (fee || 0) };
  }

  /* ---------- pieces ---------- */
  // The platform's third step "الدفع" belongs to the card gateway; the shop has none, so it never shows.
  const stepBar = () => `<ol class="steps">${[["1", t("step_cart")], ["2", t("step_pay")]].map(([n, l]) =>
    `<li class="${+n === S.step ? "on" : +n < S.step ? "done" : ""}"><span>${n}</span>${l}</li>`).join("")}</ol>`;
  function summaryHTML() {
    const { sub, m, fee, blocked, due } = calc();
    const onCart = S.step === 1;   // platform: shipping and time show "—" on the cart step
    const ship = onCart ? "—" : m === "delivery" ? (blocked ? `<span class="blocked">${t("out_range")}</span>` : fee == null ? "—" : money(fee)) : money(0);
    const p = prepMax();
    const eta = onCart ? "—" : m === "delivery" ? (S.address ? (p ? tf("eta_drive_prep", { p }) : t("eta_drive")) : t("eta_need_addr")) : (p ? `${p} ${t("min")}` : "—");
    return `<div class="sum-card"><h2>${t("summary")}</h2>
      <div class="sum"><span>${t("subtotal")}</span><b>${money(sub)}</b></div>
      <div class="sum"><span>${t("coupon_row")}</span><span>—</span></div>
      <div class="sum"><span>${t("discounts")}</span><span>${money(0)}</span></div>
      <div class="sum"><span>${t("shipping")}</span><span>${ship}</span></div>
      <div class="sum"><span>${m === "delivery" || onCart ? t("eta") : t("prep_eta")}</span><span>${eta}</span></div>
      <div class="sum total"><span>${t("due")}</span><span>${money(onCart ? sub : due)}</span></div></div>`;
  }
  function linesHTML() {
    return FL.cart.map(l => {
      const p = P[l.id], extra = [FL.selText(l), l.note].filter(Boolean).join(" — ");
      return `<div class="cline"><img src="${p.img}" alt=""><div class="cl-body"><b>${esc(nm(p))}</b>${extra ? `<small>${esc(extra)}</small>` : ""}<span class="cl-price">${priceHTML(p, FL.unitPrice(l))}</span></div>
        <div class="cl-act"><span class="mini-step"><button data-q="${esc(l.key)}" data-d="-1" aria-label="${t("qty_dec")}">−</button><b>${l.qty}</b><button data-q="${esc(l.key)}" data-d="1" aria-label="${t("qty_inc")}">+</button></span>
        <button class="cl-del" data-del="${esc(l.key)}" aria-label="${t("remove")}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button></div></div>`;
    }).join("");
  }
  const radioCard = (name, val, on, title, sub, extra = "", disabled = false) =>
    `<label class="rcard${disabled ? " off" : ""}"><input type="radio" name="${name}" value="${val}" ${on ? "checked" : ""} ${disabled ? "disabled" : ""}><span class="rc-t"><b>${title}</b><small>${sub}</small></span>${extra}</label>`;

  function step1() {
    if (!FL.cart.length) return `${stepBar()}<div class="co-empty"><p>${t("cart_empty")}</p><a class="btn primary" href="menu.html">${t("browse")}</a></div>`;
    return `${stepBar()}<div class="co-grid"><section class="co-main"><h1 class="co-h">${t("step_cart")} <span class="pill-n">${FL.count()}</span></h1>${linesHTML()}</section>
      <aside class="co-side">${summaryHTML()}<button class="btn primary block" id="goPay">${t("continue")}</button></aside></div>`;
  }
  function step2() {
    if (!FL.cart.length) { S.step = 1; save(); return step1(); }
    const m = method(), { blocked } = calc();
    let methodHTML;
    if (m === "table") methodHTML = `<div class="rcard sel"><span class="rc-t"><b>${FL.tableLabel()}</b><small>${t("table_l")}</small></span></div>`;
    else if (m === "street") methodHTML = `<div class="rcard sel"><span class="rc-t"><b>${FL.tableLabel()}</b><small>${t("street_l")}</small></span></div>
      <div class="co-box"><h3>${t("car_h")}</h3><p class="hint">${t("car_need")}</p>
        <label class="field"><span>${t("car_type")} *</span><input id="carType" value="${esc(S.car.type)}"></label>
        <label class="field"><span>${t("car_color")} *</span><input id="carColor" value="${esc(S.car.color)}"></label></div>`;
    else methodHTML = radioCard("method", "delivery", m === "delivery", t("fast"), t("fast_l"), `<span class="x">${t("from")} ${money(minFee)}</span>`) +
      radioCard("method", "pickup", m === "pickup", t("pickup"), t("pickup_l")) +
      (m === "delivery" ? `<button class="addr-row" id="addrOpen"><span class="pin" aria-hidden="true">📍</span><span><b>${t("address")}</b><small>${S.address ? `<bdi>${esc(S.address.building)}</bdi>، <bdi>${esc(S.address.street)}</bdi>، ${t("floor").replace(" *", "")} <bdi>${esc(S.address.floor)}</bdi> · <bdi>${S.address.km} ${t("km")}</bdi>` : t("address_tap")}</small></span><span class="link-btn">${S.address ? t("change") : "+"}</span></button>` : "");
    // Payment cards as the shop's checkout shows them: online card "not available" (no gateway), cash ON,
    // Visa on delivery OFF (not shown, as on the platform), CliQ ON
    const pay = D.shop.payments;
    const pays = [
      ["online", t("pay_online"), t("not_avail"), !pay.card],
      pay.cod && ["cash", t("pay_cash"), t("pay_cash_l")],
      pay.cod_visa && ["visa", t("pay_visa"), t("pay_visa_l")],
      pay.cliq && ["cliq", t("pay_cliq"), t("pay_cliq_l")]
    ].filter(Boolean).map(([k, a, b, off]) => radioCard("pay", k, !off && S.pay === k, a, b, "", off) +
      (k === "cliq" && S.pay === "cliq" ? `<div class="co-box cliq-box"><p>${t("cliq_alias")} <b dir="ltr">${esc(D.shop.cliq_alias)}</b></p><p>${t("cliq_name")} <span class="hint">${t("cliq_name_v")}</span></p>
        <label class="field"><span>${t("cliq_file")} *</span><input type="file" id="receipt" accept="image/*,.pdf"></label>${S.receipt ? `<p class="hint">✓ ${esc(S.receipt)}</p>` : ""}</div>` : "")).join("");
    return `${stepBar()}<div class="co-grid"><section class="co-main">
        ${S.user ? `<p class="signed">${t("signed_as")} <b>${esc(S.user.name)}</b> · <span dir="ltr">${esc(S.user.phone)}</span></p>` : ""}
        <h2 class="co-h2">${t("method")}</h2>${methodHTML}
        <label class="field"><span>${t("notes")}</span><textarea id="notes" maxlength="500">${esc(S.notes)}</textarea></label>
        <div class="coupon"><input id="coupon" placeholder="${t("coupon")}" aria-label="${t("coupon")}"><button class="btn outline sm" id="applyCoupon">${t("apply")}</button></div>
        <h2 class="co-h2">${t("pay_h")}</h2>${pays}
      </section>
      <aside class="co-side">${summaryHTML()}<button class="btn primary block" id="placeOrder" ${blocked ? "disabled" : ""}>${t("confirm_pay")}</button>
        <button class="btn outline block" id="backCart">${t("back_cart")}</button></aside></div>`;
  }
  function successHTML() {
    return `<div class="co-done"><div class="ok-ic">✅</div><h1 class="co-h">${t("ok_title")}</h1>
      <p>${t("ref")} <b dir="ltr">${done.ref}</b></p><p>${t("ok_prep")} <b>${done.prep ? `${done.prep} ${t("min")}` : "—"}</b></p>
      <div class="co-box"><h3>${t("ok_sum")}</h3><p>${esc(done.summary)}</p><p><b>${t("due")}: ${money(done.due)}</b></p></div>
      <p class="proto-note">${t("ok_proto")}</p>
      <div class="btn-row center"><button class="btn primary" id="trackBtn">${t("track")}</button><a class="btn outline" href="index.html">${t("home")}</a></div></div>`;
  }
  function render() {
    const y = scrollY;
    $("#co").innerHTML = done ? successHTML() : S.step === 2 ? step2() : step1();
    scrollTo(0, y);
  }

  /* ---------- sign-in sheet (WhatsApp code; the account is created automatically) ---------- */
  function openSignIn() {
    FL.ensure("signSheet", "sheet");
    const d = FL.openSheet("#signSheet", `<div class="sh-in"><div class="sh-top"><h2 class="sh-h">${t("signin")}</h2><button class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <p class="hint">${t("signin_l")}</p>
      <label class="field"><span>${t("name")}</span><input id="sName" autocomplete="off"></label>
      <label class="field"><span>${t("phone")}</span><input id="sPhone" inputmode="tel" autocomplete="off" placeholder="07XXXXXXXX" dir="ltr"></label>
      <button class="btn outline sm block" id="sSend">${t("send_code")}</button>
      <label class="field" style="margin-top:12px"><span>${t("code")}</span><input id="sCode" inputmode="numeric" maxlength="6" autocomplete="one-time-code" dir="ltr" disabled></label>
      <button class="btn primary block" id="sGo" disabled>${t("signin")}</button>
      <p class="hint" style="margin-top:10px">${t("signin_auto")}</p></div>`);
    const ok = () => $("#sName", d).value.trim() && /^07\d{8}$/.test($("#sPhone", d).value.trim());
    $("#sSend", d).onclick = () => {
      if (!$("#sName", d).value.trim()) { FL.toast(t("need_fields")); return; }
      if (!ok()) { FL.toast(t("bad_phone")); return; }
      $("#sCode", d).disabled = false; $("#sGo", d).disabled = false; $("#sCode", d).focus(); FL.toast(t("code_proto"));
    };
    $("#sGo", d).onclick = () => {
      if (!ok()) { FL.toast(t("bad_phone")); return; }
      if (!/^\d{4,6}$/.test($("#sCode", d).value.trim())) { FL.toast(t("bad_code")); return; }
      S.user = { name: $("#sName", d).value.trim(), phone: $("#sPhone", d).value.trim() };
      S.step = 2; save(); d.close(); render(); scrollTo(0, 0);
    };
  }

  /* ---------- address sheet (Google map search, my location, building*, street*, apartment*, floor*, directions) ---------- */
  function openAddress() {
    FL.ensure("addrSheet", "sheet");
    const a = S.address || { building: "", street: "", apt: "", floor: "", dirs: "", km: S.km };
    const d = FL.openSheet("#addrSheet", `<div class="sh-in"><div class="sh-top"><h2 class="sh-h">${t("addr_add")}</h2><button class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <label class="search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input placeholder="${t("addr_search")}" aria-label="${t("addr_search")}"></label>
      <div class="map-ph">${t("map_ph")}</div>
      <button class="btn outline sm block" id="useLoc">📍 ${t("use_loc")}</button>
      <div class="dist"><span>${t("demo_dist")}</span><input type="range" min="0.5" max="160" step="0.5" value="${a.km}" id="aKm"><b id="aKmV">${a.km} ${t("km")}</b></div>
      <p class="hint" id="aFee"></p>
      <h3 class="co-h3">${t("addr_h")}</h3><p class="hint">${t("addr_req")}</p>
      ${[["building", "building"], ["street", "street"], ["apt", "apt"], ["floor", "floor"]].map(([k, l]) => `<label class="field"><span>${t(l)}</span><input data-a="${k}" value="${esc(a[k])}"></label>`).join("")}
      <label class="field"><span>${t("dirs")}</span><textarea data-a="dirs">${esc(a.dirs)}</textarea></label>
      <button class="btn primary block" id="aSave">${t("addr_save")}</button></div>`);
    const fee = () => { const km = +$("#aKm", d).value, f = bandFee(km); $("#aKmV", d).textContent = `${km} ${t("km")}`;
      $("#aFee", d).innerHTML = f == null ? `<span class="blocked">${t("out_range")}</span>` : `${t("shipping")}: <b>${money(f)}</b>`; };
    $("#aKm", d).oninput = fee; fee();
    $("#useLoc", d).onclick = () => FL.toast(t("loc_proto"));
    $("#aSave", d).onclick = () => {
      const v = Object.fromEntries($$("[data-a]", d).map(i => [i.dataset.a, i.value.trim()]));
      const miss = ["building", "street", "apt", "floor"].filter(k => !v[k]);
      $$("[data-a]", d).forEach(i => i.closest(".field").classList.toggle("err", miss.includes(i.dataset.a)));
      if (miss.length) { FL.toast(t("need_fields")); return; }
      S.address = { ...v, km: +$("#aKm", d).value }; S.km = S.address.km; save(); d.close(); render();
    };
  }

  /* ---------- events ---------- */
  document.addEventListener("click", e => {
    const q = e.target.closest("[data-q]");
    if (q) { const l = FL.cart.find(x => x.key === q.dataset.q); if (l) FL.setQty(l.key, l.qty + +q.dataset.d); return; }
    const del = e.target.closest("[data-del]");
    if (del) { FL.setQty(del.dataset.del, 0); return; }
    const id = e.target.closest("button")?.id;
    if (id === "goPay") { if (S.user) { S.step = 2; save(); render(); scrollTo(0, 0); } else openSignIn(); }
    if (id === "backCart") { S.step = 1; save(); render(); scrollTo(0, 0); }
    if (id === "addrOpen") openAddress();
    if (id === "applyCoupon") FL.toast(t("coupon_proto"));
    if (id === "trackBtn") FL.toast(t("track_proto"));
    if (id === "placeOrder") place();
  });
  document.addEventListener("change", e => {
    if (e.target.name === "method") { S.method = e.target.value; sessionStorage.setItem("fl_channel", S.method); save(); render(); }
    if (e.target.name === "pay") { S.pay = e.target.value; save(); render(); }
    if (e.target.id === "receipt") { S.receipt = e.target.files[0]?.name || ""; save(); render(); }   // stays in the browser
  });
  document.addEventListener("input", e => {
    if (e.target.id === "notes") S.notes = e.target.value;
    if (e.target.id === "carType") S.car.type = e.target.value;
    if (e.target.id === "carColor") S.car.color = e.target.value;
    save();
  });
  function place() {
    const m = method(), { blocked, due } = calc();
    if (m === "delivery" && !S.address) { FL.toast(t("need_addr")); openAddress(); return; }
    if (blocked) return;
    if (m === "street" && (!S.car.type.trim() || !S.car.color.trim())) { FL.toast(t("need_car")); $("#carType")?.focus(); return; }
    if (S.pay === "cliq" && !S.receipt) { FL.toast(t("need_receipt")); $("#receipt")?.focus(); return; }
    const where = m === "delivery" ? `${t("fast")} — ${[S.address.building, S.address.street].join("، ")}` : m === "pickup" ? t("pickup") : FL.tableLabel();
    done = { ref: String(Math.floor(1e7 + Math.random() * 9e7)), prep: prepMax(), due, summary: where };
    FL.clearCart();
    S.step = 1; S.receipt = ""; S.notes = ""; save();
    render(); scrollTo(0, 0);
  }

  FL.onCart(() => { if (!done) render(); });
  FL.onLang(() => { document.title = `${FL.lang === "ar" ? D.shop.name_ar : D.shop.name_en} — ${t("co_title")}`; render(); });
  FL.applyLang();
})();
