import { chromium } from "playwright";
import fs from "node:fs";
import assert from "node:assert/strict";
import sharp from "sharp";
const b = await chromium.launch({ channel: "msedge" });
let url = new URL("dist/index.html", import.meta.url).href;
fs.mkdirSync("docs/plates", { recursive: true });
try {
  for (let [width, height, format] of [
    [1440, 900, "landscape"],
    [390, 844, "portrait"],
  ]) {
    let p = await b.newPage({ viewport: { width, height } });
    p.setDefaultTimeout(4000);
    await p.addInitScript(() => {
      window.stats = { cls: 0, lcp: 0 };
      new PerformanceObserver((list) => {
        for (const e of list.getEntries())
          if (!e.hadRecentInput) stats.cls += e.value;
      }).observe({ type: "layout-shift", buffered: true });
      new PerformanceObserver(
        (list) => (stats.lcp = list.getEntries().at(-1).startTime),
      ).observe({ type: "largest-contentful-paint", buffered: true });
    });
    await p.goto(url);
    await p.waitForSelector(".pin-spacer");
    await p.waitForTimeout(900);
    console.log(format, await p.evaluate(() => window.stats));
    let css = await p.addStyleTag({
      content: "header,.word,.title,.cta,.petal,.butterfly{visibility:hidden!important}",
    });
    for (let [pos, scene] of [
      [0, "bouquet"],
      [0.28, "macro"],
      [0.49, "composed"],
      [0.709, "bound"],
    ]) {
      await p.evaluate(
        (n) =>
          scrollTo(
            0,
            (scrollY +
              document.querySelector("#shop").getBoundingClientRect().top) *
              n,
          ),
        pos,
      );
      await p.waitForTimeout(800);
      await sharp(await p.screenshot())
        .avif({ quality: 65, speed: 8 })
        .toFile("docs/plates/" + format + "-" + scene + ".avif");
    }
    await css.evaluate((e) => e.remove());
    await p.evaluate(() => document.querySelector(".events").scrollIntoView());
    await p.waitForTimeout(700);
    await p.screenshot({ path: "screenshots/" + format + "-events.jpg" });
    await p.goto(url + "#/categories/137");
    await p.waitForSelector("main article");
    await p.locator("main article").nth(16).scrollIntoViewIfNeeded();
    await p.waitForTimeout(160);
    let y = await p.evaluate(() => scrollY);
    await p.locator("main article a").nth(16).click();
    await p.waitForSelector(".detail");
    await p.goBack();
    await p.waitForTimeout(300);
    console.log("restore", y, await p.evaluate(() => scrollY));
    await p.goto(url + "#/menu?out=1");
    await p.waitForSelector("main article");
    assert.equal(await p.locator("main article").count(), 1);
    await p.click("main article a");
    await p.waitForSelector(".buy .pill");
    assert(await p.isDisabled(".buy .pill"));
    await p.goto(url + "#/product/rose-368");
    await p.waitForSelector(".buy .pill");
    await p.click(".buy .pill");
    await p.click("dialog .line button:has(svg.lucide-trash-2)");
    assert.equal(await p.locator("dialog .line").count(), 0);
    console.log("sold out and delete passed");
    await p.close();
  }
} finally {
  await b.close();
}

