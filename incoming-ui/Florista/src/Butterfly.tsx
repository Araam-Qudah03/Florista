import { useRef, useEffect } from "react";

function Wing({ side }: { side: string }) {
  return (
    <svg className={"garden-wing " + side} viewBox="0 0 54 84">
      <defs>
        <linearGradient id={side} x1="0" x2="1" y1="1" y2="0">
          <stop stopColor="#d95718" />
          <stop offset=".52" stopColor="#ffbe49" />
          <stop offset="1" stopColor="#fff3b0" />
        </linearGradient>
      </defs>
      <g
        stroke="#321524"
        strokeWidth="2.3"
        fill={"url(#" + side + ")"}
        strokeLinejoin="round"
      >
        <path d="M1 41Q49 24 45 55Q43 65 34 65Q29 68 27 78L25 68Q5 76 1 41Z" />
        <path d="M1 43Q4 14 48 3Q57 5 48 23Q42 45 1 46Z" />
        <path
          d="M2 43Q15 25 47 7M2 43Q27 39 44 29M16 30L18 19M24 25L46 21M2 46L39 54M3 46L28 64M5 48L16 66M3 45L41 40"
          fill="none"
          strokeWidth="1.45"
        />
        <path
          d="M32 10Q54 -2 50 13L44 28L38 32L40 19L31 20Z M13 65Q31 65 41 48L44 56L33 65L26 68Z"
          fill="#321524"
        />
      </g>
      {[
        [45, 10],
        [42, 16],
        [36, 14],
        [42, 22],
        [38, 56],
        [33, 61],
        [26, 65],
        [18, 66],
      ].map(([cx, cy]) => (
        <circle key={cy} cx={cx} cy={cy} r="1.65" fill="#fff4ce" />
      ))}
    </svg>
  );
}
export function Butterfly() {
  const insect = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const el = insect.current!,
      reduce = matchMedia("(prefers-reduced-motion: reduce)");
    let frame = 0,
      elapsed = 0,
      last = performance.now(),
      offset = 0;
    function fly(now: number) {
      const dt = Math.min(50, now - last) / 1000;
      last = now;
      if (!document.querySelector("dialog[open]")) {
        elapsed += dt;
        offset += (scrollY / innerHeight - offset) * (1 - Math.exp(-dt * 3));
        const a = elapsed * 0.34 + offset * 1.18 + 0.9;
        const x = 0.5 + 0.39 * Math.sin(a) + 0.036 * Math.sin(5 * a);
        const y =
          0.51 +
          0.26 * Math.sin(2 * a + 2.9) +
          0.075 * Math.sin(5 * a) +
          0.018 * Math.cos(elapsed * 3.8);
        const dx = (0.39 * Math.cos(a) + 0.18 * Math.cos(5 * a)) * innerWidth;
        const dy =
          (0.52 * Math.cos(2 * a + 2.9) + 0.375 * Math.cos(5 * a)) *
          innerHeight;
        const heading = Math.atan2(dy, dx) + Math.PI / 2;
        el.style.transform =
          "translate3d(" +
          x * innerWidth +
          "px," +
          y * innerHeight +
          "px,0) translate(-50%,-50%) rotate(" +
          heading +
          "rad) scale(" +
          (1 + 0.18 * Math.sin(3 * a)) +
          ")";
      }
      frame = requestAnimationFrame(fly);
    }
    function start() {
      cancelAnimationFrame(frame);
      if (!reduce.matches) frame = requestAnimationFrame(fly);
    }
    start();
    reduce.addEventListener("change", start);
    return () => {
      cancelAnimationFrame(frame);
      reduce.removeEventListener("change", start);
    };
  }, []);
  return (
    <div className="butterfly" aria-hidden="true" ref={insect}>
      <div className="mirror">
        <Wing side="leftWing" />
      </div>
      <Wing side="rightWing" />
      <svg className="thorax" viewBox="0 0 108 84">
        <path
          d="M54 35Q50 21 43 19M54 35Q58 21 65 19"
          stroke="#26101a"
          strokeWidth="1.5"
          fill="none"
        />
        <ellipse cx="54" cy="47" rx="3.6" ry="17" fill="#26101a" />
        <path d="M53 36L53 47" stroke="#dba26a" strokeWidth="1.5" />
      </svg>
    </div>
  );
}
