import { chromium } from "playwright";
import fs from "node:fs";
import assert from "node:assert/strict";
import ts from "typescript";
import vm from "node:vm";
let catalog = JSON.parse(fs.readFileSync("src/products.json"));
let featured = JSON.parse(fs.readFileSync("src/featured.json"));
const adapter = {};
vm.runInNewContext(
  ts.transpile(fs.readFileSync("src/adapter.ts", "utf8"), {
    module: ts.ModuleKind.CommonJS,
    target: ts.ScriptTarget.ES2022,
  }),
  {
    exports: adapter,
    require: (id) =>
      id.includes("featured")
        ? featured
        : id.includes("routes")
          ? JSON.parse(fs.readFileSync("src/routes.json"))
          : catalog,
  },
);
let fixture = { stock: 3, options: ["A", "B"] };
assert(!adapter.valid(fixture, { qty: 1, option: "" }));
assert(adapter.valid(fixture, { qty: 1, option: "A" }));
assert(!adapter.valid(fixture, { qty: 4, option: "A" }));
assert.equal(adapter.normalize("أَحْمَر"), "احمر");
assert.equal(catalog.length, 365);
for (const p of catalog) {
  const [path, params] = p.path.split("?");
  assert.equal(
    adapter.resolveProduct(path, new URLSearchParams(params).get("sku")).id,
    p.id,
  );
}
featured.forEach((id, i) => {
  let p = catalog.find((a) => a.id == id);
  assert.equal(p.cat, i + 137);
  assert(p.stock > 0 && p.photos.length);
});
let b = await chromium.launch({ channel: process.env.CHANNEL || "msedge" }),
  url = new URL("./dist/index.html", import.meta.url).href;
let errors = [];
const pages = async (
  width = 1440,
  height = 900,
  reducedMotion = "no-preference",
) => {
  let p = await b.newPage({
    viewport: { width, height },
    hasTouch: width <= 768,
    reducedMotion,
  });
  p.setDefaultTimeout(4500);
  p.on("pageerror", (e) => errors.push(e.message));
  p.on("request", (r) => {
    if (r.url().startsWith("http")) errors.push(r.url());
  });
  await p.goto(url);
  await p.waitForSelector("header");
  await p.evaluate(() => document.fonts.ready);
  return p;
};
fs.mkdirSync("screenshots", { recursive: true });
async function snap(p, file) {
  await p.waitForTimeout(150);
  await p.screenshot({ path: "screenshots/" + file + ".jpg", quality: 87 });
}
async function scroll(p, v) {
  await p.evaluate(
    (v) =>
      window.scrollTo(
        0,
        (document.getElementById("shop").getBoundingClientRect().top +
          window.scrollY) *
          v,
      ),
    v,
  );
  await p.waitForTimeout(700);
}
try {
  for (let [w, h] of [
    [360, 800],
    [390, 844],
    [768, 1024],
    [1440, 900],
    [1920, 1080],
  ]) {
    let p = await pages(w, h);
    for (let lang of ["ar", "en"]) {
      assert.equal(await p.getAttribute("html", "lang"), lang);
      await snap(p, w + lang);
      if (w === 1440 && lang === "ar") {
        for (let n of [0, 0.26, 0.49, 0.705, 0.96, 0]) {
          await scroll(p, n);
          if (n) await snap(p, "stage" + n);
          let y = await p.evaluate(() => scrollY);
          await p.focus(".menuBtn");
          await p.keyboard.press("Enter");
          await p.waitForSelector("dialog.menu");
          await p.keyboard.press("Escape");
          assert(Math.abs(y - (await p.evaluate(() => scrollY))) < 3);
          assert(
            await p.evaluate(() =>
              document.activeElement.classList.contains("menuBtn"),
            ),
          );
        }
        assert.equal(
          await p.locator(".hero").evaluate((e) => getComputedStyle(e).opacity),
          "1",
        );
      }
      if (w <= 768) await p.tap(".menuBtn");
      else await p.click(".menuBtn");
      await p.waitForSelector("dialog.menu");
      assert.equal(await p.locator("dialog article").count(), 10);
      assert.equal(
        await p
          .locator("dialog .grid")
          .evaluate(
            (e) => getComputedStyle(e).gridTemplateColumns.split(" ").length,
          ),
        w <= 390 ? 2 : w === 768 ? 3 : 5,
      );
      assert(
        await p.evaluate(
          () => document.querySelector("dialog").scrollWidth <= innerWidth,
        ),
      );
      await snap(p, w + lang + "menu");
      await p.keyboard.press("Escape");
      await p.click(".cta");
      await p.waitForTimeout(650);
      assert(
        Math.abs(
          await p
            .locator("#shop")
            .evaluate((e) => e.getBoundingClientRect().top),
        ) < 4,
      );
      await scroll(p, 0);
      await p.click("nav button:first-child");
    }
    console.log(w, "Arabic and English passed");
    await p.close();
  }
  let p = await pages(390, 844, "reduce");
  assert.equal(await p.locator(".pin-spacer").count(), 0);
  await p.click(".menuBtn");
  await p.click("dialog article:first-child .meta button");
  await p.waitForSelector(".quick");
  await p.fill(".quick input", "Test");
  await p.click(".quick .qty button:last-child");
  await p.click(".quick .tools button:nth-child(2)");
  assert.equal(await p.inputValue(".quick input"), "Test");
  await snap(p, "quick");
  await p.click(".buy .pill");
  await p.waitForSelector("dialog.bag");
  await p.click("dialog .qty button:first-child");
  await p.reload();
  await p.click("nav button:last-child");
  await p.waitForSelector(".bag .line");
  await p.click(".bag .pill");
  await p.click("main .pill");
  await p.fill("[name=name]", "Demo");
  await p.fill("[name=phone]", "0000000000");
  await p.click("form .pill");
  await p.fill("[name=otp]", "246810");
  await p.click("form .pill");
  await p.fill("[list=addresses]", "Test address");
  await p.click("form .pill");
  await p.getByText("Simulate failure").click();
  await snap(p, "failure");
  await p.getByText("Retry").click();
  await p.waitForURL("**/confirmation");
  await p.reload();
  assert.equal(
    await p.evaluate(
      () => JSON.parse(localStorage.florista1).customer.orders.length,
    ),
    1,
  );
  await p.click("nav a:first-of-type");
  await p.fill("input[type=search]", "احمر");
  await p.click(".search button");
  await p.check("dialog .check:nth-last-of-type(2) input");
  await p.click(".sticky");
  await p.click(".chips button:last-child");
  await p.waitForFunction(
    () => document.querySelectorAll("main article").length === 365,
  );
  await p.selectOption(".search select", "asc");
  await p.click("main article:first-child a");
  await p.waitForSelector(".detail");
  await p.goBack();
  await p.waitForSelector(".search");
  assert.equal(await p.inputValue("select"), "asc");
  await p.goto(url + "#/product/rose-368");
  await p.waitForSelector(".thumbs button:nth-child(2)");
  await p.click(".thumbs button:nth-child(2)");
  await p.click('.details button[aria-label="Wishlist"]');
  await p.goto(url + "#/product-store/saved");
  await p.waitForSelector("article");
  await p.goto(url + "#/invalid");
  await p.waitForSelector('h1:text("404")');
  await p.goto(url + "#/categories");
  await p
    .locator("article img")
    .first()
    .evaluate((e) => (e.src = "./missing.webp"));
  await p.waitForSelector(".missing");
  await p.context().setOffline(true);
  await p.waitForSelector("aside");
  console.log(
    "Reduced motion, cart, checkout, search, gallery, wishlist, 404, media and offline passed",
  );
  assert.deepEqual(errors, []);
  console.log("No page errors or network dependencies");
} finally {
  console.log(errors);
  await b.close();
}
