import { useLayoutEffect, useRef, type ReactNode } from "react";
import { Butterfly } from "./Butterfly";
import { BouquetWrap } from "./BouquetWrap";
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
gsap.registerPlugin(ScrollTrigger);
export function skip() {
  const el = document.getElementById("shop")!;
  window.scrollTo(0, el.getBoundingClientRect().top + scrollY);
  ScrollTrigger.update();
  ScrollTrigger.getById("story")?.getTween()?.progress(1);
  el.focus({ preventScroll: true });
}
const stems = [0, 2, 1, 0, 2, 0, 1];
function Flowers() {
  return (
    <div className="flowers">
      {stems.map((s, i) => (
        <img
          key={i}
          className="stem"
          alt=""
          src={"./stem" + s + ".webp"}
          style={{ "--i": i - 3 } as React.CSSProperties}
        />
      ))}
      <BouquetWrap />
    </div>
  );
}
export function StoryStage({
  ar,
  children,
}: {
  ar: boolean;
  children: ReactNode;
}) {
  const ref = useRef<HTMLDivElement>(null);
  useLayoutEffect(() => {
    const mm = gsap.matchMedia();
    mm.add(
      {
        desktop: "(min-width: 761px)",
        mobile: "(max-width: 760px)",
        motion: "(prefers-reduced-motion: no-preference)",
      },
      (ctx) => {
        if (!ctx.conditions?.motion) return;
        const small = ctx.conditions.mobile,
          root = ref.current!,
          q = gsap.utils.selector(root);
        const tl = gsap.timeline({
          defaults: { ease: "none" },
          scrollTrigger: {
            id: "story",
            trigger: root,
            start: "top top",
            pin: q(".scene")[0],
            end: () => "+=" + innerHeight * (small ? 2.55 : 4),
            scrub: 0.55,
            invalidateOnRefresh: true,
          },
        });
        const go = (
          sel: string,
          at: number,
          duration: number,
          vars: gsap.TweenVars,
        ) => tl.to(q(sel), { duration, ...vars }, at);
        go(".garden", 0, 26, { scale: 1.32, xPercent: -4, yPercent: -5 });
        go(".garden", 26, 46, { scale: 1.08, xPercent: 4, yPercent: 3 });
        go(".garden", 72, 28, { scale: 1.25, xPercent: -3, yPercent: -3 });
        gsap.fromTo(
          document.querySelector(".site-garden"),
          { yPercent: -9 },
          {
            yPercent: 9,
            ease: "none",
            scrollTrigger: {
              trigger: q("#shop")[0],
              start: "top bottom",
              end: "bottom top",
              scrub: 0.55,
            },
          },
        );
        go(".hero", 0, 16, { scale: 1.12, yPercent: -3 });
        go(".hero", 16, 10, {
          scale: 4.7,
          y: () => -innerHeight * 0.21,
          ease: "power2.in",
        });
        go(".word", 10, 12, { scale: 1.2, opacity: 0 });
        go(".macro", 24, 2, { opacity: 1, scale: 1.16 });
        go(".hero", 26, 1, { opacity: 0 });
        go(".macro", 29, 5, { opacity: 0, scale: 1.55 });
        go(".composed", 32, 9, { opacity: 1, y: 0 });
        go(".flowers", 32, 6, { opacity: 1, scale: 1 });
        q(".stem").forEach((el: HTMLElement, i: number) => {
          const j = i - 3;
          tl.fromTo(
            el,
            { rotation: j * 11, scale: 0.72, x: 0, y: 0 },
            {
              rotation: j * 2.1,
              scale: i % 2 ? 0.89 : 1,
              x: () => j * innerWidth * 0.123,
              y: () => Math.abs(j) * innerHeight * 0.033,
              duration: 13,
              ease: "power2.inOut",
            },
            33 + i * 0.8,
          ).to(
            el,
            {
              x: 0,
              xPercent: -50,
              y: 0,
              width: () =>
                Math.min(innerHeight * 0.46, innerWidth * 0.64) * 0.46,
              height: () => Math.min(innerHeight * 0.46, innerWidth * 0.64),
              bottom: () =>
                innerHeight * (innerWidth / innerHeight < 0.71 ? 0.24 : 0.185),
              left: "50%",
              rotation: j * 12,
              scale: [0.93, 0.82, 1, 0.84, 1, 0.8, 0.91][i],
              duration: 8,
              ease: "power2.inOut",
            },
            53 + i * 0.55,
          );
        });
        go(".composed", 53, 6, { opacity: 0, xPercent: -25 });
        go(".bound", 57, 9, { opacity: 1, x: 0 });

        go(".paper-back", 58, 5, {
          opacity: 1,
          y: 0,
          scale: 1,
          ease: "power2.out",
        });
        go(".left-fold", 61, 5, {
          opacity: 1,
          rotationY: 0,
          rotation: 0,
          ease: "power2.out",
        });
        go(".right-fold", 63, 5, {
          opacity: 1,
          rotationY: 0,
          rotation: 0,
          ease: "power2.out",
        });
        go(".bow", 67, 3, { opacity: 1, scale: 1, ease: "back.out(1.25)" });
        go(".bound", 73, 5, { opacity: 0, xPercent: 18 });
        go(".cta", 73, 4, { autoAlpha: 0 });
        go(".flowers", 75, 13, {
          scale: 0.25,
          x: () => {
            const b = q(".arch")[3].getBoundingClientRect();
            return b.left + b.width / 2 - innerWidth / 2;
          },
          y: () =>
            q(".arch")[3].getBoundingClientRect().top -
            q("#shop")[0].getBoundingClientRect().top +
            q(".arch")[3].offsetHeight / 2 -
            innerHeight * 0.57,
        });
        go(".flowers", 84, 5, { opacity: 0 });
        go(".scene", 76, 10, { autoAlpha: 0 });
        go("#shop", 78, 6, { autoAlpha: 1 });
        go("#shop .collection", 79, 14, {
          y: 0,
          opacity: 1,
          stagger: 0.7,
          ease: "power2.out",
        });
        q(".petal").forEach((p: HTMLElement, i: number) => {
          tl.to(
            p,
            {
              xPercent: 90 * Math.sin(i),
              y: () => innerHeight * ((i % 3) + 1) * 0.22,
              rotation: 200 + i * 35,
              duration: 25,
            },
            0,
          )
            .fromTo(
              p,
              {
                x: () => -innerWidth * 1.2,
                y: () => innerHeight * (0.3 - ((i * 7) % 10) / 12),
              },
              {
                x: () => innerWidth * 1.1,
                y: () => innerHeight * 0.34,
                immediateRender: false,
                rotation: 620,
                duration: 22,
              },
              25 + i * 0.44,
            )
            .fromTo(
              p,
              { x: () => -innerWidth * 1.15, y: 0 },
              {
                x: () => innerWidth * 1.15,
                y: () => innerHeight * Math.cos(i) * 0.42,
                immediateRender: false,
                rotation: 990,
                duration: 20,
              },
              53 + i * 0.35,
            );
        });
        gsap.fromTo(
          q(".sprig"),
          { yPercent: 16, rotation: -6 },
          {
            yPercent: -6,
            rotation: 3,
            scrollTrigger: {
              trigger: q(".events")[0],
              scrub: true,
              start: "top bottom",
              end: "bottom top",
            },
          },
        );
      },
      ref,
    );
    return () => mm.revert();
  }, []);
  return (
    <div ref={ref} className="story">
      <Butterfly />
      <div className="scene">
        <div className="garden-frame" aria-hidden="true">
          <img
            className="garden"
            fetchPriority="high"
            src="./garden.webp"
            alt=""
          />
        </div>
        <h1 className="word">FLORISTA</h1>
        <img
          className="hero"
          fetchPriority="high"
          src="./hero1536.webp"
          srcSet="./hero820.webp 820w, ./hero1536.webp 1536w"
          alt={ar ? "باقة فلوريستا" : "Florista bouquet"}
        />
        <img className="macro" alt="" src="./macro.webp" />
        <div className="composed title">
          COMPOSED<span lang="ar">نختار الورد</span>
        </div>
        <div className="bound title">
          BOUND<span lang="ar">نربط الباقة</span>
        </div>
        <Flowers />
        {Array.from({ length: 24 }, (_, i) => (
          <i
            key={i}
            className="petal"
            style={{
              left: ([6, 88, 3, 92, 21, 76][i] ?? (i * 37) % 100) + "%",
              top: ([44, 42, 70, 68, 87, 92][i] ?? -15 - i * 3) + "%",
              transform:
                "rotate(" +
                i * 67 +
                "deg) scale(" +
                ((i % 3) * 0.3 + 0.6) +
                ")",
            }}
          />
        ))}
        <button className="cta pill" onClick={skip}>
          {ar ? "تسوّق الورد" : "Shop flowers"}
        </button>
      </div>
      <div className="staticBound">
        <div className="title">
          BOUND<span lang="ar">نربط الباقة</span>
        </div>
        <Flowers />
      </div>
      {children}
    </div>
  );
}

