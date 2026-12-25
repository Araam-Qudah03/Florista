import { useId } from "react";

export function BouquetWrap() {
  const uid = useId();
  const paint = (name: string) => "url(#" + uid + name + ")";
  const gradients = {
    ivory: ["#b78162", "#f1caaa", "#fff7e4", "#f5d5b7", "#fff4db", "#bd8769"],
    rose: ["#995c46", "#eca381", "#ffdebf", "#f1b092", "#cb805f"],
    fold: ["#90553e", "#efc0a3", "#ffead2", "#ffe6ca", "#c58364"],
    silk: ["#472519", "#a25e30", "#efb569", "#fff0b2", "#ca8746", "#633017"],
    sage: ["#12281e", "#456341", "#94a478", "#c5caa1", "#556c49", "#142b21"],
  };
  return (
    <>
      <svg
        className="paper paper-back"
        viewBox="0 0 620 500"
        aria-hidden="true"
      >
        <defs>
          {Object.entries(gradients).map(([name, colors]) => (
            <linearGradient
              key={name}
              id={uid + name}
              x2="1"
              y2={name === "silk" ? ".16" : ".32"}
            >
              {colors.map((color, i) => (
                <stop
                  key={i}
                  offset={i / (colors.length - 1)}
                  stopColor={color}
                />
              ))}
            </linearGradient>
          ))}
        </defs>
        <path
          d="M288 414L32 206 179 53 315 135 470 52 582 200 338 416Z"
          fill={paint("rose")}
        />
        <path
          d="M284 404L9 255 76 130 255 198 425 145 547 115 608 233 349 407Z"
          fill={paint("ivory")}
        />
        <path
          d="M284 402L20 253 130 196 311 229 517 162 585 233 339 396Z"
          fill="#855434"
          opacity=".52"
        />
      </svg>
      <svg className="paper left-fold" viewBox="0 0 620 500" aria-hidden="true">
        <path
          d="M20 224 Q141 276 229 262 L360 390 399 514 295 497 263 403Z"
          fill={paint("rose")}
        />
        <path
          d="M20 224 Q154 311 252 291 L367 386 386 500 272 512 265 401Z"
          fill={paint("ivory")}
        />
        <path d="M20 224L264 401 245 366Z" fill={paint("fold")} />
        <path
          d="M102 276Q214 337 289 388 L252 291Z"
          fill="#fffbdf"
          opacity=".4"
        />
        <path
          d="M246 310L303 399 334 496 369 498 336 398Z"
          fill={paint("fold")}
        />
        <path
          d="M34 236Q155 319 251 297"
          fill="none"
          stroke="#bc8a53"
          strokeWidth="1.7"
        />
      </svg>
      <svg
        className="paper right-fold"
        viewBox="0 0 620 500"
        aria-hidden="true"
      >
        <path
          d="M602 207Q499 276 412 262L259 377 214 493 294 515 359 398Z"
          fill={paint("rose")}
        />
        <path
          d="M591 234Q513 273 423 285L252 383 225 484 356 508 348 399Z"
          fill={paint("ivory")}
        />
        <path d="M591 234L348 399 372 359Z" fill={paint("fold")} />
        <path
          d="M423 285L304 393 282 496 225 484 252 383Z"
          fill={paint("fold")}
        />
        <path
          d="M427 289L337 390 346 503 314 500 316 400Z"
          fill="#fff7df"
          opacity=".57"
        />
        <path
          d="M579 244Q514 278 425 291L255 389"
          fill="none"
          stroke="#b88a56"
          strokeWidth="1.8"
        />
      </svg>
      <svg className="paper bow" viewBox="0 0 620 500" aria-hidden="true">
        <path
          d="M249 378Q306 391 359 379L355 403Q302 412 251 400Z"
          fill={paint("sage")}
        />
        <path
          d="M307 390C246 401 279 487 179 511L210 517 204 540C288 499 271 428 316 398Z"
          fill={paint("sage")}
        />
        <path
          d="M305 393C380 405 332 488 434 510L417 488 445 475C375 474 394 397 318 385Z"
          fill={paint("sage")}
        />
        <path
          d="M312 390C268 344 197 326 197 365S273 412 312 396C357 420 425 399 422 360S336 367 312 390"
          fill={paint("sage")}
        />
        <path
          d="M304 392Q205 376 204 357Q188 404 304 392M322 394Q421 371 416 351Q445 393 322 394"
          fill="#172d1e"
        />
        <path
          d="M297 379Q308 374 321 381L324 402Q310 411 296 401Z"
          fill={paint("silk")}
        />
      </svg>
    </>
  );
}
