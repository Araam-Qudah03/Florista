import {
  useState,
  useEffect,
  useLayoutEffect,
  useRef,
  useSyncExternalStore,
  type ReactNode,
} from "react";
import { createRoot } from "react-dom/client";
import {
  Menu,
  ShoppingBag,
  UserRound,
  Search,
  X,
  Heart,
  Plus,
  Minus,
  Trash2,
  SlidersHorizontal,
  Eye,
  ArrowUpRight,
  ArrowLeft,
} from "lucide-react";
import { StoryStage, skip } from "./StoryStage";
import {
  type Product,
  type Line,
  products,
  picks,
  byId,
  valid,
  check,
  total,
  normalize,
  demo,
} from "./adapter";
import { arNames, enNames, labels } from "./locale";
import { resolveProduct } from "./adapter";
import policies from "./policies.json";

type Order = {
  id: string;
  lines: Line[];
  address: string;
  payment: string;
  note: string;
  fee: number;
};
type Customer = {
  name: string;
  phone: string;
  addresses: string[];
  saved: string[];
  orders: Order[];
  reviews: string[];
};
const initial = {
  ar: true,
  bag: [] as Line[],
  customer: null as Customer | null,
};
let db: typeof initial = initial,
  storageError = false;
try {
  db = JSON.parse(localStorage.getItem("florista1") || "null") || initial;
} catch {
  storageError = true;
}
let revision = 0,
  notify = () => {},
  modal = "",
  previous = "",
  offline = !navigator.onLine;
function subscribe(fn: () => void) {
  notify = fn;
  return () => {
    notify = () => {};
  };
}
function update() {
  revision++;
  notify();
}
function save() {
  try {
    localStorage.setItem("florista1", JSON.stringify(db));
  } catch {
    storageError = true;
  }
  update();
}
function t(ar: string, en: string) {
  return db.ar ? ar : en;
}
function label(path: string) {
  return labels[path]?.[db.ar ? 0 : 1] || "";
}
function cat(n: number | null) {
  if (!n) return "";
  return (db.ar ? arNames : enNames)[n - 137];
}
function name(p: Product) {
  return t(p.title, p.en);
}
function money(n: number) {
  return (
    <bdi dir="ltr">
      {n.toFixed(2)} {t("د.أ", "JOD")}
    </bdi>
  );
}
function open(id: string) {
  previous = modal;
  modal = id;
  update();
}
function close() {
  modal = previous;
  previous = "";
  update();
}
function go(path: string) {
  modal = previous = "";
  location.hash = "/" + path;
  update();
}
function Link({ to, children }: { to: string; children?: ReactNode }) {
  return (
    <a
      href={"#/" + to}
      onClick={() => {
        modal = previous = "";
        update();
      }}
    >
      {children || label(to)}
    </a>
  );
}
function Language() {
  return (
    <button
      onClick={() => {
        db.ar = !db.ar;
        save();
      }}
    >
      {t("EN", "عربي")}
    </button>
  );
}
function Header() {
  return (
    <header>
      <button className="menuBtn" onClick={() => open("menu")}>
        <Menu />
        {t("القائمة", "Menu")}
      </button>
      <Link to="home">
        <img className="logo" src="./logo.jpg" alt="Florista" />
      </Link>
      <nav>
        <Language />
        <Link to="product-store/search">
          <Search aria-label={label("product-store/search")} />
        </Link>
        <Link to="profile">
          <UserRound aria-label={label("profile")} />
        </Link>
        <button aria-label={label("checkout")} onClick={() => open("bag")}>
          <span>{label("checkout")}</span>
          <ShoppingBag />
          {db.bag.length > 0 && (
            <sup>{db.bag.reduce((a, l) => a + l.qty, 0)}</sup>
          )}
        </button>
      </nav>
    </header>
  );
}
function Photo({
  p,
  index = 0,
  big = false,
}: {
  p: Product;
  index?: number;
  big?: boolean;
}) {
  const [failed, set] = useState(false),
    file = p.photos[index];
  return failed || !file ? (
    <div className="missing">{t("الصورة غير متوفرة", "Image unavailable")}</div>
  ) : (
    <img
      loading={big ? "eager" : "lazy"}
      src={"./" + file + (big || index ? "" : "s") + ".webp"}
      alt={name(p)}
      onError={() => set(true)}
    />
  );
}
function ProductCard({
  p,
  collection = false,
}: {
  p: Product;
  collection?: boolean;
}) {
  return (
    <article className={collection ? "collection" : ""} data-id={p.id}>
      <Link to={collection ? "categories/" + p.cat : p.path}>
        <div className="arch">
          <Photo p={p} />
        </div>
        <h3>{collection ? cat(p.cat) : name(p)}</h3>
      </Link>
      <div className="row meta">
        <div>
          {collection && <small dir="auto">{name(p)}</small>}
          {p.stock ? money(p.price) : t("نفد المخزون", "Sold out")}
        </div>
        <button
          aria-label={t("نظرة سريعة", "Quick view") + " " + p.id}
          onClick={() => open(p.id)}
        >
          <Eye />
        </button>
      </div>
    </article>
  );
}
function CollectionMenu() {
  return (
    <>
      <h2 className="display">{t("المجموعات", "COLLECTIONS")}</h2>
      <div className="grid">
        {picks.map((p) => (
          <ProductCard key={p.id} p={p} collection />
        ))}
      </div>
      <Link to="menu">
        <span className="pill">
          {label("menu")} <ArrowUpRight />
        </span>
      </Link>
    </>
  );
}

function Occasions() {
  const choices = [
    { p: picks[3], title: t("أعراس", "Weddings") },
    { p: picks[1], title: t("تخرّج", "Graduations") },
    { p: picks[8], title: t("مواليد", "New babies") },
    { p: picks[9], title: t("افتتاحات", "Grand openings") },
  ].filter(({ p }) => p?.stock);
  const [active, setActive] = useState(0);
  if (!choices.length) return null;
  return (
    <section className="events" aria-labelledby="occasion-heading">
      <div className="occasion-copy">
        <h2 id="occasion-heading">
          {t("لكلّ مناسبة وردها", "Flowers for every occasion")}
        </h2>
        <div className="occasion-list">
          {choices.map(({ p, title }, i) => (
            <a
              key={p.id}
              href={"#/categories/" + p.cat}
              onFocus={() => setActive(i)}
              onPointerEnter={() => setActive(i)}
              className={i === active ? "chosen" : ""}
            >
              <span>{title}</span>
              <ArrowUpRight aria-hidden="true" />
            </a>
          ))}
        </div>
      </div>
      <div className="still-life">
        <div className="portrait">
          {choices.map(({ p }, i) => (
            <img
              key={p.id}
              src={"./" + p.photos[0] + ".webp"}
              loading="lazy"
              className={i === active ? "visible" : ""}
              alt={i === active ? cat(p.cat) : ""}
              onError={(e) => {
                e.currentTarget.hidden = true;
              }}
            />
          ))}
        </div>
        <div className="sprig" aria-hidden="true">
          <img src="./stem0.webp" alt="" />
          <img src="./stem1.webp" alt="" />
        </div>
      </div>
    </section>
  );
}
function Home() {
  return (
    <>
      <button className="skip" onClick={skip}>
        {t("تخطّ إلى المجموعات", "Skip to collections")}
      </button>
      <StoryStage ar={db.ar}>
        <section id="shop" tabIndex={-1}>
          <CollectionMenu />
        </section>
        <Occasions />
      </StoryStage>
    </>
  );
}
function Footer() {
  return (
    <footer>
      {[
        "home",
        "categories",
        "menu",
        "product-store/saved",
        "profile#orders",
        "reviews",
        "about",
        "contact",
        "manage-branches",
        "terms",
        "privacy",
      ].map((k) => (
        <Link key={k} to={k} />
      ))}
      <small>© Florista Flowers</small>
    </footer>
  );
}
function Dialog({
  id,
  children,
  onClose,
}: {
  id: string;
  children: ReactNode;
  onClose: () => void;
}) {
  const ref = useRef<HTMLDialogElement>(null);
  useLayoutEffect(() => {
    const d = ref.current!;
    d.showModal();
    return () => d.close();
  }, []);
  return (
    <dialog
      aria-label={id}
      ref={ref}
      className={id}
      onCancel={(e) => {
        e.preventDefault();
        onClose();
      }}
      onClick={(e) => {
        if (e.target === ref.current) onClose();
      }}
    >
      <div>
        <div className="row tools">
          <button onClick={onClose}>
            <ArrowLeft />
            {t("عودة", "Back")}
          </button>
          <Language />
          <button onClick={onClose} aria-label={t("إغلاق", "Close")}>
            <X />
          </button>
        </div>
        {children}
      </div>
    </dialog>
  );
}
function Qty({ value, set }: { value: number; set: (v: number) => void }) {
  return (
    <div className="qty" dir="ltr">
      <button
        disabled={value <= 1}
        aria-label="−"
        onClick={() => set(value - 1)}
      >
        <Minus />
      </button>
      {value}
      <button aria-label="+" onClick={() => set(value + 1)}>
        <Plus />
      </button>
    </div>
  );
}
function ProductGallery({ p }: { p: Product }) {
  const [i, set] = useState(0);
  return (
    <div className="gallery">
      <div className="photo">
        <Photo key={i} p={p} index={i} big />
      </div>
      <div className="thumbs">
        {p.photos.map((f, j) => (
          <button key={f} aria-pressed={i === j} onClick={() => set(j)}>
            <Photo p={p} index={j} />
          </button>
        ))}
      </div>
    </div>
  );
}
function ProductView({ p, quick = false }: { p: Product; quick?: boolean }) {
  const [line, set] = useState<Line>({
    id: p.id,
    qty: 1,
    note: "",
    option: "",
  });
  const user = db.customer,
    liked = user?.saved.includes(p.id),
    can = check([...db.bag, line]);
  function wish() {
    if (!user) {
      sessionStorage.setItem("return", p.path);
      go("customer/login");
      return;
    }
    user.saved = liked
      ? user.saved.filter((id) => id !== p.id)
      : [...user.saved, p.id];
    save();
  }
  return (
    <>
      <div className="detail">
        <ProductGallery p={p} />
        <div className="details">
          <Link to={p.cat ? "categories/" + p.cat : "menu"}>
            {cat(p.cat) || label("menu")}
          </Link>
          <h1 dir="auto">{name(p)}</h1>
          <div className="row">
            {money(p.price)}
            <button
              aria-pressed={!!liked}
              aria-label={label("product-store/saved")}
              onClick={wish}
            >
              <Heart fill={liked ? "currentColor" : "none"} />
            </button>
          </div>
          <p>
            {p.stock ? t("متوفر", "In stock") : t("نفد المخزون", "Sold out")} ·
            #{p.id}
          </p>
          <p dir="auto">{t(p.description, p.desc)}</p>
          {p.options?.map((opt) => (
            <button
              key={opt}
              aria-pressed={line.option === opt}
              onClick={() => set({ ...line, option: opt })}
            >
              {opt}
            </button>
          ))}
          <label>
            {t("طلبات خاصة", "Special requests")}
            <input
              value={line.note}
              maxLength={300}
              onChange={(e) => set({ ...line, note: e.target.value })}
            />
          </label>
          {!can && !!p.stock && (
            <p role="alert">
              {valid(p, line)
                ? t("تجاوزت الكمية المتاحة", "Quantity exceeds stock")
                : t("تحقق من الكمية والخيارات", "Check quantity and options")}
            </p>
          )}
          <div className="buy row">
            <Qty value={line.qty} set={(qty) => set({ ...line, qty })} />
            <button
              className="pill"
              disabled={!can}
              onClick={() => {
                db.bag.push(line);
                save();
                previous = "";
                modal = "bag";
                update();
              }}
            >
              {t("أضف للسلة", "Add to bag")} {money(p.price * line.qty)}
            </button>
          </div>
          {quick ? (
            <Link to={p.path}>{t("عرض التفاصيل", "View details")}</Link>
          ) : (
            <Link to={"reviews?sku=" + p.id}>
              {t("اكتب تقييماً", "Write a review")}
            </Link>
          )}
        </div>
      </div>
      <h2>{t("قد يعجبك أيضاً", "You may also like")}</h2>
      <div className="grid">
        {products
          .filter((a) => a.cat === p.cat && a.id !== p.id)
          .slice(0, 5)
          .map((a) => (
            <ProductCard key={a.id} p={a} />
          ))}
      </div>
    </>
  );
}
function Bag({
  drawer = false,
  next,
}: {
  drawer?: boolean;
  next?: () => void;
}) {
  return (
    <div className="narrow">
      <h1>{label("checkout")}</h1>
      {!db.bag.length ? (
        <Empty />
      ) : (
        <>
          {db.bag.map((l, i) => {
            const p = byId(l.id);
            return (
              <div key={i} className="line">
                <Link to={p.path}>
                  <Photo p={p} />
                </Link>
                <div>
                  <Link to={p.path}>{name(p)}</Link> {money(p.price * l.qty)}
                  <div className="row">
                    <Qty
                      value={l.qty}
                      set={(qty) => {
                        l.qty = qty;
                        save();
                      }}
                    />
                    <button
                      aria-label={t("حذف", "Delete")}
                      onClick={() => {
                        db.bag.splice(i, 1);
                        save();
                      }}
                    >
                      <Trash2 />
                    </button>
                  </div>
                  <input
                    placeholder={t("ملاحظة", "Note")}
                    value={l.note}
                    onChange={(e) => {
                      l.note = e.target.value;
                      save();
                    }}
                  />
                </div>
              </div>
            );
          })}
          <h2>
            {t("المجموع الفرعي", "Subtotal")} {money(total(db.bag))}
          </h2>
          {!check(db.bag) && (
            <p role="alert">
              {t("تحقق من الكمية المتاحة", "Check available quantity")}
            </p>
          )}
          <button
            className="pill"
            disabled={!check(db.bag)}
            onClick={drawer ? () => go("checkout") : next}
          >
            {drawer
              ? t("عرض السلة", "View bag")
              : t("متابعة الطلب", "Continue")}
          </button>
        </>
      )}
    </div>
  );
}
function Empty() {
  return (
    <p>
      {t("لا توجد عناصر", "No items here")} ·{" "}
      <Link to="menu">{label("menu")}</Link>
    </p>
  );
}

type Change = (k: string, v: string) => void;
function FilterSheet({
  q,
  change,
  count,
  done,
}: {
  q: URLSearchParams;
  change: Change;
  count: number;
  done: () => void;
}) {
  return (
    <>
      <h2>{t("الفلاتر", "Filters")}</h2>
      <div className="row">
        {["min", "max"].map((k, i) => (
          <label key={k}>
            {i ? t("أعلى سعر", "Maximum") : t("أقل سعر", "Minimum")}
            <input
              type="number"
              min="0"
              value={q.get(k) || ""}
              onChange={(e) => change(k, e.target.value)}
            />
          </label>
        ))}
      </div>
      {[...picks.map((p) => String(p.cat)), "in", "out"].map((k) => (
        <label className="check" key={k}>
          <input
            type="checkbox"
            checked={q.has(k)}
            onChange={() => change(k, q.has(k) ? "" : "1")}
          />
          {cat(+k) ||
            (k === "in"
              ? t("متوفر", "In stock")
              : t("نفد المخزون", "Sold out"))}
        </label>
      ))}
      <button className="pill sticky" onClick={done}>
        {t("عرض النتائج", "Show results")} ({count})
      </button>
    </>
  );
}
function Listing({ path, q }: { path: string; q: URLSearchParams }) {
  const [filters, set] = useState(false);
  const fixed = Number(path.split("/")[1]) || 0;
  if (fixed) q.set(String(fixed), "1");
  function change(k: string, v: string) {
    if (!k) q = new URLSearchParams();
    else if (v) q.set(k, v);
    else q.delete(k);
    const base =
      fixed &&
      (!q.has(String(fixed)) ||
        picks.filter((p) => q.has(String(p.cat))).length > 1)
        ? "menu"
        : path;
    if (base === path && fixed) q.delete(String(fixed));
    history.replaceState(
      history.state,
      "",
      "#/" + base + (q.size ? "?" + q : ""),
    );
    current = location.hash;
    update();
  }
  const groups = picks.filter((p) => q.has(String(p.cat))).map((p) => p.cat);
  const list = products.filter(
    (p) =>
      (!groups.length || groups.includes(p.cat || 0)) &&
      p.price >= Number(q.get("min")) &&
      p.price <= Number(q.get("max") || Infinity) &&
      ((!q.has("in") && !q.has("out")) || q.has(p.stock ? "in" : "out")) &&
      normalize(p.search_text + " " + cat(p.cat) + " " + p.id).includes(
        normalize(q.get("q") || ""),
      ),
  );
  if (q.get("sort"))
    list.sort(
      (a, b) => (a.price - b.price) * (q.get("sort") === "asc" ? 1 : -1),
    );
  return (
    <>
      <h1>{cat(fixed) || label(path)}</h1>
      <div className="row search">
        <input
          type="search"
          aria-label={label("product-store/search")}
          placeholder={t("ابحث عن الورد", "Search flowers")}
          value={q.get("q") || ""}
          onChange={(e) => change("q", e.target.value)}
        />
        <button onClick={() => set(true)}>
          <SlidersHorizontal />
          {t("فلترة", "Filter")}
        </button>
        <select
          aria-label={t("ترتيب", "Sort")}
          value={q.get("sort") || ""}
          onChange={(e) => change("sort", e.target.value)}
        >
          <option value="">{t("ترتيب المتجر", "Store order")}</option>
          <option value="asc">{t("السعر ↑", "Price ↑")}</option>
          <option value="desc">{t("السعر ↓", "Price ↓")}</option>
        </select>
      </div>
      <div className="chips">
        <span aria-live="polite">
          {list.length} {t("نتيجة", "results")}
        </span>
        {Array.from(q).map(([k, v]) => (
          <button key={k} onClick={() => change(k, "")}>
            {cat(+k) ||
              (
                {
                  in: t("متوفر", "In stock"),
                  out: t("نفد", "Sold out"),
                  min: "≥ " + v,
                  max: "≤ " + v,
                  sort: v === "asc" ? "↑" : "↓",
                } as Record<string, string>
              )[k] ||
              v}
            <X />
          </button>
        ))}
        {!!q.size && (
          <button onClick={() => change("", "")}>
            {t("مسح الكل", "Clear all")}
          </button>
        )}
      </div>
      {filters && (
        <Dialog id="filters" onClose={() => set(false)}>
          <FilterSheet
            {...{ q, change, count: list.length, done: () => set(false) }}
          />
        </Dialog>
      )}
      {list.length ? (
        <div className="grid">
          {list.map((p) => (
            <ProductCard key={p.id} p={p} />
          ))}
        </div>
      ) : (
        <Empty />
      )}
    </>
  );
}
function Login() {
  const [sent, set] = useState(false),
    [error, fail] = useState(false);
  return (
    <form
      className="narrow"
      onSubmit={(e) => {
        e.preventDefault();
        const f = new FormData(e.currentTarget);
        if (!sent) {
          set(true);
          return;
        }
        if (f.get("otp") !== demo.otp) {
          fail(true);
          return;
        }
        db.customer = {
          name: String(f.get("name")),
          phone: String(f.get("phone")),
          saved: [],
          orders: [],
          addresses: [],
          reviews: [],
        };
        const dest = location.hash.includes("login")
          ? sessionStorage.getItem("return")
          : null;
        const requested = products.find((a) => a.path === dest);
        if (requested) db.customer.saved.push(requested.id);
        save();
        sessionStorage.removeItem("return");
        if (dest || location.hash.includes("login")) go(dest || "profile");
      }}
    >
      <h1>{label("customer/login")}</h1>
      <p>
        {t(
          "محاكاة واتساب محلية فقط. استخدم بيانات اختبارية.",
          "Local WhatsApp simulation. Use test data only.",
        )}
      </p>
      <label>
        {t("الاسم", "Full name")}
        <input required name="name" readOnly={sent} pattern=".*\S.*" />
      </label>
      <label>
        {t("الهاتف", "Phone")}
        <input
          required
          name="phone"
          type="tel"
          readOnly={sent}
          pattern="[+]?[0-9]{8,15}"
        />
      </label>
      {sent && (
        <label>
          {t("رمز الاختبار", "Test code")} {demo.otp}
          <input required name="otp" inputMode="numeric" />
        </label>
      )}
      {error && <p role="alert">{t("رمز غير صحيح", "Invalid code")}</p>}
      <button className="pill">
        {sent ? label("customer/login") : t("إرسال الرمز", "Send code")}
      </button>
      {sent && (
        <button
          type="button"
          onClick={() => {
            set(false);
            fail(false);
          }}
        >
          {t("تعديل", "Edit")}
        </button>
      )}
    </form>
  );
}
function Receipt({ o }: { o: Order }) {
  return (
    <>
      <h2>#{o.id}</h2>
      <p>
        {o.address} · {o.payment} · {o.note}
      </p>
      {o.lines.map((l, i) => (
        <p key={i}>
          {name(byId(l.id))} × {l.qty} {money(byId(l.id).price * l.qty)}{" "}
          {l.note}
        </p>
      ))}
      <p>
        {t("رسوم تجريبية", "Sample fee")} {money(o.fee)}
      </p>
      <h2>
        {t("الإجمالي", "Total")} {money(total(o.lines) + o.fee)}
      </h2>
    </>
  );
}
function Checkout() {
  const [step, set] = useState(0),
    user = db.customer,
    [address, addr] = useState(user?.addresses[0] || ""),
    [payment, pay] = useState("COD"),
    [note, notes] = useState(""),
    [failed, fail] = useState(false),
    sent = useRef(false);
  if (!step || !db.bag.length) return <Bag next={() => set(1)} />;
  if (!user) return <Login />;
  const order = {
    address,
    payment,
    note,
    id: String(Date.now()),
    lines: db.bag,
    fee: demo.fee,
  };
  return (
    <div className="narrow">
      <button onClick={() => set(step - 1)}>← {t("عودة", "Back")}</button>
      <h1>
        {step === 1
          ? t("التوصيل والدفع", "Delivery & payment")
          : t("مراجعة الطلب", "Review")}
      </h1>
      <p>
        {t(
          "طلب تجريبي فقط. لا دفع أو توصيل فعلي.",
          "Simulation only. No payment or delivery.",
        )}
      </p>
      {step === 1 ? (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            if (address.trim()) set(2);
          }}
        >
          <select aria-label={t("الخدمة", "Service")}>
            <option>{t("توصيل", "Delivery")}</option>
            <option disabled>
              {t("استلام • لا توجد فروع", "Pickup • no branches")}
            </option>
          </select>
          <label>
            {t("عنوان التوصيل", "Delivery address")}
            <input
              list="addresses"
              required
              value={address}
              onChange={(e) => addr(e.target.value)}
            />
          </label>
          <datalist id="addresses">
            {user.addresses.map((a) => (
              <option key={a}>{a}</option>
            ))}
          </datalist>
          <label>
            {t("ملاحظات", "Notes")}
            <input value={note} onChange={(e) => notes(e.target.value)} />
          </label>
          <label>
            {t("الدفع", "Payment")}
            <select value={payment} onChange={(e) => pay(e.target.value)}>
              <option value="COD">
                {t("الدفع عند الاستلام", "Cash on delivery")}
              </option>
              <option>CliQ</option>
              <option disabled>
                {t("عبر الإنترنت • غير متوفر", "Online • unavailable")}
              </option>
            </select>
          </label>
          {payment === "CliQ" && (
            <label>
              <input type="checkbox" required />
              {t("محاكاة إرفاق إيصال", "Simulate attaching receipt")}
            </label>
          )}
          <button className="pill">{t("مراجعة", "Review")}</button>
        </form>
      ) : (
        <>
          <Receipt o={order} />
          {failed && (
            <p role="alert">
              {t("فشل الاختبار، السلة محفوظة", "Test failed. Bag retained.")}
            </p>
          )}
          <button
            className="pill"
            disabled={!check(db.bag)}
            onClick={() => {
              if (sent.current || !check(db.bag)) return;
              sent.current = true;
              user.orders.unshift(order);
              if (!user.addresses.includes(address))
                user.addresses.push(address);
              db.bag = [];
              save();
              go("confirmation");
            }}
          >
            {failed
              ? t("إعادة المحاولة", "Retry")
              : t("تأكيد تجريبي", "Confirm test order")}
          </button>
          <button onClick={() => fail(true)}>
            {t("محاكاة الفشل", "Simulate failure")}
          </button>
        </>
      )}
    </div>
  );
}
function Account({ path, q }: { path: string; q: URLSearchParams }) {
  const u = db.customer;
  if (!u) return <Login />;
  const order =
    path === "confirmation"
      ? u.orders[0]
      : u.orders.find((o) => "order/" + o.id === path);
  return (
    <div className={path.includes("saved") ? "" : "narrow"}>
      <h1>{label(path) || label("profile#orders")}</h1>
      <div className="chips">
        {[
          "profile",
          "profile#settings",
          "profile#addresses",
          "product-store/saved",
          "profile#orders",
          "reviews",
        ].map((k) => (
          <Link key={k} to={k} />
        ))}
      </div>
      {order ? (
        <>
          <p>{t("محاكاة فقط", "Simulation only")}</p>
          <Receipt o={order} />
        </>
      ) : path.includes("saved") ? (
        u.saved.length ? (
          <div className="grid">
            {u.saved.map((id) => (
              <ProductCard key={id} p={byId(id)} />
            ))}
          </div>
        ) : (
          <Empty />
        )
      ) : path.includes("orders") ? (
        u.orders.length ? (
          u.orders.map((o) => (
            <p key={o.id}>
              <Link to={"order/" + o.id}>
                #{o.id} · {money(total(o.lines) + o.fee)}
              </Link>
            </p>
          ))
        ) : (
          <Empty />
        )
      ) : path.includes("addresses") || path === "reviews" ? (
        <>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              const f = new FormData(e.currentTarget),
                v = String(f.get("value")).trim();
              if (!v) return;
              if (path === "reviews")
                u.reviews.push(
                  (q.get("sku") || "") + " " + f.get("rate") + " ★ " + v,
                );
              else u.addresses.push(v);
              e.currentTarget.reset();
              save();
            }}
          >
            {path === "reviews" && (
              <>
                <p>
                  {t("تقييم محلي فقط", "Local review only")} {q.get("sku")}
                </p>
                <select name="rate" required aria-label="★">
                  {[5, 4, 3, 2, 1].map((n) => (
                    <option key={n}>{n}</option>
                  ))}
                </select>
              </>
            )}
            <input name="value" required aria-label={label(path)} />
            <button className="pill">{t("حفظ", "Save")}</button>
          </form>
          {(path === "reviews" ? u.reviews : u.addresses).map((v, i, a) => (
            <p key={i}>
              {v}
              <button
                onClick={() => {
                  a.splice(i, 1);
                  save();
                }}
              >
                <Trash2 aria-label={t("حذف", "Delete")} />
              </button>
            </p>
          ))}
        </>
      ) : (
        <>
          {path.includes("settings") ? (
            <form
              onSubmit={(e) => {
                e.preventDefault();
                u.name = String(new FormData(e.currentTarget).get("name"));
                save();
                go("profile");
              }}
            >
              <input
                aria-label={t("الاسم", "Name")}
                required
                name="name"
                defaultValue={u.name}
              />
              <button className="pill">{t("حفظ", "Save")}</button>
            </form>
          ) : (
            <h2>{u.name}</h2>
          )}
          <p>{u.phone}</p>
          <button
            onClick={() => {
              db.customer = null;
              save();
              go("home");
            }}
          >
            {t(
              "خروج ومسح بيانات الحساب التجريبي",
              "Sign out and clear test account",
            )}
          </button>
        </>
      )}
    </div>
  );
}

function Information({ path }: { path: string }) {
  const policy = path === "privacy" || path === "terms";
  return (
    <div className="narrow">
      <h1>{label(path) || "404"}</h1>
      {policy ? (
        <p>{(db.ar ? policies.ar : policies)[path as "terms" | "privacy"]}</p>
      ) : path === "about" ? (
        <>
          <Photo big p={picks[4]} />
          <p>
            {t(
              "أزهار فلوريستا للمناسبات والزهور",
              "Florista Flowers • Events & Flowers",
            )}
          </p>
          <p>
            {t(
              "نختار وروداً طازجة كل صباح لتبقى باقاتك نضرة وتدوم أطول فترة ممكنة",
              "We select fresh flowers every morning to keep your bouquets fresh for as long as possible.",
            )}
          </p>
          <Link to="contact" />
        </>
      ) : path === "contact" || path === "manage-branches" ? (
        <>
          {path === "manage-branches" && (
            <p>{t("لا توجد فروع مطابقة", "No branches match your search.")}</p>
          )}
          <p>GVH8+GV9, Irbid, Jordan</p>
          <p>
            <a href="tel:0797359626">0797359626</a> ·{" "}
            <a href="tel:0777388085">0777388085</a>
          </p>
          <p>
            <a href="mailto:florista@gmail.com">florista@gmail.com</a>
          </p>
          <a href="https://wa.me/9620797359626">WhatsApp</a> ·{" "}
          <a href="https://www.instagram.com/flo_rista1?igsh=M2tyMXExN2owYzV1">
            Instagram
          </a>{" "}
          · <a href="https://www.facebook.com/share/1YTXqjhrxE/">Facebook</a>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              location.href =
                "mailto:florista@gmail.com?body=" +
                encodeURIComponent(
                  String(new FormData(e.currentTarget).get("message")),
                );
            }}
          >
            <textarea
              aria-label={t("رسالة", "Message")}
              required
              name="message"
            />
            <button className="pill">
              {t("فتح مسودة بريد", "Open email draft")}
            </button>
          </form>
        </>
      ) : (
        <Link to="home" />
      )}
    </div>
  );
}
function Page({
  path,
  q,
  p,
}: {
  path: string;
  q: URLSearchParams;
  p?: Product;
}) {
  if (p) return <ProductView p={p} />;
  if (path === "categories") return <CollectionMenu />;
  if (
    ["menu", "product-store/search"].includes(path) ||
    picks.some((a) => "categories/" + a.cat === path)
  )
    return <Listing path={path} q={q} />;
  if (path === "checkout") return <Checkout />;
  if (
    [
      "profile",
      "profile#orders",
      "profile#addresses",
      "profile#settings",
      "product-store/saved",
      "reviews",
      "confirmation",
      "customer/login",
    ].includes(path) ||
    path.startsWith("order/")
  )
    return <Account path={path} q={q} />;
  return <Information path={path} />;
}
history.scrollRestoration = "manual";
const positions = new Map<string, number>();
let current = location.hash;
window.addEventListener("scroll", () => {
  if (current === location.hash && !modal) positions.set(current, scrollY);
});
let goingBack = false;
window.addEventListener("popstate", () => {
  goingBack = !!history.state?.seen;
});
window.addEventListener("hashchange", () => {
  modal = previous = "";
  current = location.hash;
  const y = goingBack ? positions.get(current) || 0 : 0;
  history.replaceState({ seen: true }, "");
  update();
  requestAnimationFrame(() => scrollTo(0, y));
});
history.replaceState({ seen: true }, "");
for (const event of ["online", "offline"])
  window.addEventListener(event, () => {
    offline = !navigator.onLine;
    update();
  });
function App() {
  useSyncExternalStore(subscribe, () => revision);
  const [rawPath, params] = location.hash.replace(/^#\/?/, "").split("?");
  const path = !rawPath || rawPath === "home#home" ? "home" : rawPath;
  const q = new URLSearchParams(params),
    p = resolveProduct(path, q.get("sku"));
  useLayoutEffect(() => {
    document.documentElement.dir = t("rtl", "ltr");
    document.documentElement.lang = t("ar", "en");
    document.title =
      (p ? name(p) : label(path) || cat(+path.split("/")[1]) || "Florista") +
      " • " +
      t("أزهار فلوريستا", "Florista Flowers");
    document
      .querySelector("meta[name=description]")
      ?.setAttribute("content", p ? t(p.description, p.desc) : document.title);
  }, [path, p, db.ar]);
  useEffect(() => {
    if (modal) document.body.style.overflow = "hidden";
    return () => {
      document.body.style.overflow = "";
    };
  }, [modal]);
  return (
    <>
      <Header />
      {offline && <aside>{t("وضع عدم الاتصال", "Offline")}</aside>}
      {storageError && (
        <aside role="alert">
          {t("تعذر حفظ البيانات", "Storage unavailable")}
        </aside>
      )}
      {path === "home" ? (
        <Home />
      ) : (
        <main
          key={
            path.startsWith("categories/") || path === "menu"
              ? "listing"
              : p?.id || path
          }
        >
          <Page {...{ path, q, p }} />
        </main>
      )}
      <Footer />
      {modal && (
        <Dialog
          key={modal}
          id={modal === "menu" ? "menu" : modal === "bag" ? "bag" : "quick"}
          onClose={close}
        >
          {modal === "menu" ? (
            <>
              <CollectionMenu />
              <Footer />
            </>
          ) : modal === "bag" ? (
            <Bag drawer />
          ) : (
            <ProductView p={byId(modal)} quick />
          )}
        </Dialog>
      )}
    </>
  );
}
createRoot(document.getElementById("root")!).render(<App />);
