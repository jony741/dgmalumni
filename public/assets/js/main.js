{
  /* ===== Settings: change these ===== */
  const EVENT_DATE = "2027-01-29T10:00:00+06:00"; // approximate: last week of January 2027 — update when the date is fixed (or set to null)
  const IMG = (document.body.dataset.assets || "assets") + "/images/real/";
  const GALLERY = [
    { src: "campus-building.jpg", cat: "campus", cap: "মাদ্রাসার নতুন চারতলা ভবন", size: "wide" },
    { src: "masjid-minaret.jpg", cat: "masjid", cap: "মসজিদ ও সুউচ্চ মিনার", size: "tall" },
    { src: "campus-gate.jpg", cat: "campus", cap: "আলহাজ্ব এম. এ. কাশেম কমপ্লেক্স — প্রধান ফটক", size: "tall" },
    { src: "reunion-banner.jpg", cat: "reunion", cap: "২০২৪ — প্রাক্তনদের ঈদ পুনর্মিলনী" },
    { src: "reunion-speech-4.jpg", cat: "reunion", cap: "পুনর্মিলনী ও আলোচনা সভায় বক্তব্য", size: "wide" },
    { src: "campus-gathering.jpg", cat: "campus", cap: "নতুন ভবনের সামনে প্রাক্তনরা" },
    { src: "reunion-hall-2.jpg", cat: "reunion", cap: "আলোচনা সভায় প্রাক্তনদের উপস্থিতি", size: "wide" },
    { src: "masjid-sky.jpg", cat: "masjid", cap: "নীল আকাশের নিচে মাদ্রাসা মসজিদ" },
    { src: "campus-students-1.jpg", cat: "campus", cap: "নতুন ভবনের সামনে শিক্ষার্থীরা", size: "wide" },
    { src: "campus-front-3.jpg", cat: "campus", cap: "পুরোনো ভবনের সামনে গ্রুপ ছবি" },
    { src: "reunion-guests.jpg", cat: "reunion", cap: "অতিথি ও আয়োজকবৃন্দ", size: "tall" },
    { src: "reunion-friends-4.jpg", cat: "reunion", cap: "ফুলেল শুভেচ্ছায় বরণ" },
    { src: "reunion-speech-5.jpg", cat: "reunion", cap: "আলোচনা সভায় প্রাক্তনদের অংশগ্রহণ", size: "tall" },
    { src: "masjid-group-1.jpg", cat: "masjid", cap: "মসজিদ প্রাঙ্গণে বন্ধুরা" },
    { src: "masjid-courtyard.jpg", cat: "masjid", cap: "মসজিদ প্রাঙ্গণ, মিনার ও নতুন ভবন", size: "tall" },
    { src: "reunion-speech-2.jpg", cat: "reunion", cap: "প্রাক্তনদের স্মৃতিচারণ", size: "wide" },
    { src: "campus-front-1.jpg", cat: "campus", cap: "মাদ্রাসা প্রাঙ্গণে পুনর্মিলনী" },
    { src: "campus-field-2.jpg", cat: "campus", cap: "মাঠে শিক্ষক ও শিক্ষার্থীদের গ্রুপ ছবি", size: "wide" },
    { src: "masjid-yard.jpg", cat: "masjid", cap: "মসজিদের সামনে প্রাক্তনদের মিলনমেলা" },
    { src: "reunion-friends-1.jpg", cat: "reunion", cap: "বহু বছর পর দেখা" },
    { src: "campus-front-2.jpg", cat: "campus", cap: "মাদ্রাসা ভবন ও প্রাক্তনরা", size: "wide" },
    { src: "reunion-stage-1.jpg", cat: "reunion", cap: "মঞ্চে আলোচনা" },
    { src: "campus-old-building-1.jpg", cat: "campus", cap: "পুরোনো ভবনের বারান্দায় এক ফ্রেমে" },
    { src: "masjid-group-3.jpg", cat: "masjid", cap: "সবুজ চত্বরে প্রাক্তনরা" },
    { src: "campus-field-1.jpg", cat: "campus", cap: "মাদ্রাসা মাঠে শিক্ষক-শিক্ষার্থীদের সারি" },
    { src: "reunion-friends-7.jpg", cat: "reunion", cap: "সহপাঠীদের আড্ডা" }
  ];
  const WALL = ["reunion-friends-1", "reunion-hall-1", "reunion-friends-3", "reunion-stage-2", "reunion-friends-5", "reunion-speech-1", "reunion-friends-6", "reunion-hall-3", "reunion-friends-2", "reunion-speech-3", "reunion-friends-8", "masjid-group-2", "campus-selfie", "campus-students-2", "campus-old-building-2", "reunion-friends-7"];
  /* ================================== */

  const bn = n => String(n).replace(/\d/g, d => "০১২৩৪৫৬৭৮৯"[d]);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const $ = s => document.querySelector(s);
  const calm = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const home = document.body.classList.contains("home");
  const fine = !calm && matchMedia("(hover:hover)").matches; // desktop pointer effects
  // a small burst of gold stars at a screen point (homepage celebration)
  const burst = (x, y, n = 10) => {
    if (calm) return;
    for (let k = 0; k < n; k++) {
      const s = document.createElement("i"), a = k / n * 6.283 + Math.random() * .5, d = 40 + Math.random() * 55;
      s.className = "burst";
      s.style.cssText = `left:${x}px;top:${y}px;--dx:${(Math.cos(a) * d).toFixed(1)}px;--dy:${(Math.sin(a) * d).toFixed(1)}px`;
      s.addEventListener("animationend", () => s.remove());
      document.body.appendChild(s);
    }
  };

  // preloader
  const loader = $(".loader");
  const ready = () => { document.body.classList.remove("loading"); document.documentElement.classList.add("ready"); loader && loader.classList.add("done"); };
  if (loader) { addEventListener("load", () => setTimeout(ready, calm ? 0 : 1500)); setTimeout(ready, 4500); } else ready();

  // nav + progress
  const nav = $(".nav"), bar = $(".progress"), toTop = $(".to-top"), ring = toTop && toTop.querySelector(".tt-ring");
  const onScroll = () => {
    nav && nav.classList.toggle("solid", scrollY > 40);
    const p = scrollY / Math.max(1, document.documentElement.scrollHeight - innerHeight);
    if (bar) bar.style.transform = `scaleX(${p})`;
    if (toTop) { toTop.classList.toggle("show", scrollY > innerHeight * .8); ring.style.strokeDashoffset = 100 - Math.min(1, p) * 100; }
  };
  addEventListener("scroll", onScroll, { passive: true }); onScroll();
  const menuBtn = $(".menu-btn"), links = $(".links");
  if (menuBtn) {
    menuBtn.addEventListener("click", () => { const o = links.classList.toggle("open"); menuBtn.setAttribute("aria-expanded", o); });
    links.addEventListener("click", e => { if (e.target.closest("a")) links.classList.remove("open"); });
  }

  // reveal
  const revealObs = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) { e.target.classList.add("in"); revealObs.unobserve(e.target); }
  }), { threshold: .12 });
  const watch = root => root.querySelectorAll(".reveal").forEach(el => revealObs.observe(el));
  watch(document);
  document.querySelectorAll("[data-in]").forEach(el => revealObs.observe(el));
  document.querySelectorAll("[data-stagger]").forEach(p => [...p.children].forEach((c, i) => c.style.setProperty("--i", i)));

  // homepage: nav scrollspy (gold underline under the section in view)
  const spyLinks = home ? [...document.querySelectorAll('.links a[href^="#"]')] : [];
  if (spyLinks.length) {
    const map = new Map([[$(".hero"), null]]);
    spyLinks.forEach(a => { const sec = document.querySelector(a.getAttribute("href")); if (sec) map.set(sec, a); });
    const spy = new IntersectionObserver(es => es.forEach(e => {
      if (!e.isIntersecting) return;
      spyLinks.forEach(a => a.classList.toggle("on", a === map.get(e.target)));
    }), { rootMargin: "-45% 0px -50% 0px" });
    map.forEach((_, sec) => sec && spy.observe(sec));
  }

  // homepage: teachers' quote appears word by word (split on spaces so Bangla conjuncts stay whole)
  const quote = home && !calm && $(".teachers blockquote");
  if (quote) {
    let qi = 0;
    const split = node => [...node.childNodes].forEach(n => {
      if (n.nodeType === 1) return split(n);
      if (n.nodeType !== 3) return;
      const frag = document.createDocumentFragment();
      n.textContent.split(/(\s+)/).forEach(w => {
        if (!w) return;
        if (/^\s+$/.test(w)) return frag.append(w);
        const sp = document.createElement("span"); sp.className = "qw"; sp.style.setProperty("--i", qi++); sp.textContent = w; frag.append(sp);
      });
      n.replaceWith(frag);
    });
    split(quote);
  }

  // homepage: hero pointer parallax + magnetic gold buttons with a star burst
  const hero = home && $(".hero");
  if (hero && fine) {
    hero.classList.add("px");
    let raf = 0, px = 0, py = 0;
    hero.addEventListener("pointermove", e => {
      px = e.clientX / innerWidth * 2 - 1; py = e.clientY / innerHeight * 2 - 1;
      if (!raf) raf = requestAnimationFrame(() => { raf = 0; hero.style.setProperty("--px", px.toFixed(3)); hero.style.setProperty("--py", py.toFixed(3)); });
    });
    hero.addEventListener("pointerleave", () => { hero.style.setProperty("--px", 0); hero.style.setProperty("--py", 0); });
  }
  if (home && !calm) document.querySelectorAll("main .btn-gold").forEach(b => {
    if (fine) {
      b.addEventListener("pointermove", e => {
        const r = b.getBoundingClientRect();
        b.style.translate = `${((e.clientX - r.left - r.width / 2) * .22).toFixed(1)}px ${((e.clientY - r.top - r.height / 2) * .35).toFixed(1)}px`;
      });
      b.addEventListener("pointerleave", () => { b.style.translate = ""; });
    }
    b.addEventListener("click", e => {
      const r = b.getBoundingClientRect();
      burst(e.detail ? e.clientX : r.left + r.width / 2, e.detail ? e.clientY : r.top + r.height / 2, 12);
      const href = b.getAttribute("href") || "";
      // let the burst show for a moment before leaving the page (plain clicks only)
      if (href && !href.startsWith("#") && e.button === 0 && !(e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) && !b.target) {
        e.preventDefault(); setTimeout(() => { location.href = b.href; }, 320);
      }
    });
  });

  // hero slideshow
  const slides = [...document.querySelectorAll(".slides img")], dots = $(".dots");
  if (slides.length) {
    let cur = 0, timer;
    dots.innerHTML = slides.map((_, i) => `<button aria-label="ছবি ${bn(i + 1)}"></button>`).join("");
    const db = [...dots.children];
    const go = i => {
      slides[cur].classList.remove("on"); db[cur].classList.remove("on");
      cur = (i + slides.length) % slides.length;
      slides[cur].classList.add("on"); db[cur].classList.add("on");
      clearTimeout(timer); if (!calm) timer = setTimeout(() => go(cur + 1), 6500);
    };
    db.forEach((b, i) => b.addEventListener("click", () => go(i)));
    slides[0].classList.remove("on"); go(0);
  }

  // gold sparks
  const cv = $("#sparks");
  if (cv && !calm) {
    const ctx = cv.getContext("2d"); let W, H, ps = [], run = true;
    const size = () => { const r = cv.getBoundingClientRect(); W = cv.width = r.width * devicePixelRatio; H = cv.height = r.height * devicePixelRatio; };
    const mk = () => ({ x: Math.random() * W, y: H + Math.random() * H * .3, r: (Math.random() * 2 + .6) * devicePixelRatio, s: (Math.random() * .6 + .25) * devicePixelRatio, w: Math.random() * 6.28, a: Math.random() * .6 + .3 });
    size(); ps = Array.from({ length: innerWidth < 600 ? 40 : 90 }, () => { const p = mk(); p.y = Math.random() * H; return p; });
    new ResizeObserver(size).observe(cv);
    const heroObs = new IntersectionObserver(([e]) => { run = e.isIntersecting; if (run) requestAnimationFrame(loop); });
    heroObs.observe(cv);
    function loop() {
      if (!run) return;
      ctx.clearRect(0, 0, W, H);
      for (const p of ps) {
        p.y -= p.s; p.w += .02; p.x += Math.sin(p.w) * .4;
        if (p.y < -10) Object.assign(p, mk());
        const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 4);
        g.addColorStop(0, `rgba(255,228,160,${p.a})`); g.addColorStop(1, "rgba(217,173,85,0)");
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 4, 0, 6.28); ctx.fill();
      }
      requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);
  }

  // counters
  const countObs = new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return;
    const el = e.target, to = +el.dataset.count, from = +(el.dataset.from || 0), t0 = performance.now(), dur = 2000;
    const step = t => { const p = Math.min(1, (t - t0) / dur); el.textContent = bn(Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3)))); if (p < 1) requestAnimationFrame(step); else if (home && !calm) { el.classList.add("glow"); const r = el.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height / 2, 8); } };
    requestAnimationFrame(step); countObs.unobserve(el);
  }), { threshold: .5 });
  document.querySelectorAll("[data-count]").forEach(el => countObs.observe(el));

  // countdown
  const cd = $("#countdown");
  if (cd) {
    if (!EVENT_DATE) cd.innerHTML = '<p class="note">তারিখ শীঘ্রই ঘোষণা করা হবে</p>';
    else {
      const target = new Date(EVENT_DATE).getTime();
      const units = [["দিন", 86400000], ["ঘণ্টা", 3600000], ["মিনিট", 60000], ["সেকেন্ড", 1000]];
      cd.innerHTML = units.map(([l]) => `<div class="cd"><b>০</b><span>${l}</span></div>`).join("");
      const bs = cd.querySelectorAll("b");
      const tick = () => {
        let left = Math.max(0, target - Date.now());
        units.forEach(([, ms], i) => {
          const v = Math.floor(left / ms), t = bn(String(v).padStart(2, "0")); left -= v * ms;
          if (bs[i].textContent === t) return;
          bs[i].textContent = t;
          if (home && !calm && bs[i].animate && !document.hidden) bs[i].animate([{ transform: "rotateX(-90deg)", opacity: 0 }, { transform: "none", opacity: 1 }], { duration: 450, easing: "cubic-bezier(.2,.8,.2,1)" });
        });
      };
      tick(); setInterval(tick, 1000);
    }
  }

  // parallax photos
  const par = [...document.querySelectorAll("[data-speed]")];
  if (par.length && !calm) {
    const pf = () => par.forEach(el => { const r = el.parentElement.getBoundingClientRect(); const c = (r.top + r.height / 2 - innerHeight / 2) / innerHeight; el.style.transform = `translateY(${c * -60 * el.dataset.speed}px)`; });
    addEventListener("scroll", () => requestAnimationFrame(pf), { passive: true }); pf();
  }

  // tilt cards
  if (!calm && matchMedia("(hover:hover)").matches) document.querySelectorAll(".card").forEach(c => {
    c.addEventListener("pointermove", e => {
      const r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      c.style.transform = `rotateX(${(.5 - y) * 10}deg) rotateY(${(x - .5) * 12}deg) translateZ(0)`;
      c.style.setProperty("--mx", x * 100 + "%"); c.style.setProperty("--my", y * 100 + "%");
    });
    c.addEventListener("pointerleave", () => { c.style.transform = ""; });
  });

  // memory wall
  const w1 = $("#wall1"), w2 = $("#wall2");
  if (w1) {
    const row = list => { const h = list.map(n => `<img src="${IMG + n}.jpg" alt="প্রাক্তনদের পুনর্মিলনীর মুহূর্ত" loading="lazy">`).join(""); return h + h; };
    const half = Math.ceil(WALL.length / 2); w1.innerHTML = row(WALL.slice(0, half)); w2.innerHTML = row(WALL.slice(half));
  }

  // gallery
  const grid = $("#grid");
  if (grid) {
    grid.innerHTML = GALLERY.map((g, i) =>
      `<figure class="tile ${g.size || ""} reveal zoom" data-cat="${esc(g.cat)}" data-i="${i}" tabindex="0" role="button" aria-label="${esc(g.cap)}">
        <img src="${IMG + esc(g.src)}" alt="${esc(g.cap)}" loading="lazy"><figcaption>${esc(g.cap)}</figcaption></figure>`).join("");
    watch(grid);
    let filterRun = 0;
    document.querySelectorAll(".tab").forEach(t => t.addEventListener("click", () => {
      document.querySelectorAll(".tab").forEach(x => x.setAttribute("aria-pressed", x === t));
      const c = t.dataset.filter, tiles = [...grid.querySelectorAll(".tile")], want = el => c === "all" || el.dataset.cat === c;
      if (calm || !home) return tiles.forEach(el => el.classList.toggle("hide", !want(el)));
      const run = ++filterRun;
      tiles.forEach(el => { el.classList.remove("pop"); if (!el.classList.contains("hide")) el.classList.add("out"); });
      setTimeout(() => {
        if (run !== filterRun) return;
        let i = 0;
        tiles.forEach(el => {
          el.classList.remove("out");
          const on = want(el); el.classList.toggle("hide", !on);
          if (on) { el.classList.add("in"); el.style.setProperty("--i", i++); void el.offsetWidth; el.classList.add("pop"); }
        });
      }, 260);
    }));
    grid.addEventListener("animationend", e => e.target.classList.remove("pop"));
    const lb = $("#lightbox"), lbImg = lb.querySelector("img"), lbCap = lb.querySelector("p");
    let cur = 0;
    const visible = () => [...grid.querySelectorAll(".tile:not(.hide)")].map(t => +t.dataset.i);
    const show = i => { cur = i; lbImg.src = IMG + GALLERY[i].src; lbImg.alt = GALLERY[i].cap; lbCap.textContent = GALLERY[i].cap; };
    const anim = (frames, ms) => { if (calm || !home || !lbImg.animate) return; (lbImg.decode ? lbImg.decode() : Promise.resolve()).then(() => lbImg.animate(frames(), { duration: ms, easing: "cubic-bezier(.2,.7,.2,1)" })).catch(() => {}); };
    const move = d => { const v = visible(); show(v[(v.indexOf(cur) + d + v.length) % v.length]); anim(() => [{ opacity: 0, transform: `translateX(${d * 40}px) scale(.97)` }, { opacity: 1, transform: "none" }], 380); };
    const open = (i, from) => {
      show(i); lb.classList.add("open"); lb.querySelector(".lb-close").focus();
      if (from) anim(() => {
        const a = from.getBoundingClientRect(), b = lbImg.getBoundingClientRect();
        if (!b.width) return [{ opacity: 0 }, { opacity: 1 }];
        return [{ transform: `translate(${(a.left + a.width / 2 - b.left - b.width / 2).toFixed(1)}px,${(a.top + a.height / 2 - b.top - b.height / 2).toFixed(1)}px) scale(${(a.width / b.width).toFixed(3)})`, opacity: .5 }, { transform: "none", opacity: 1 }];
      }, 520);
    };
    const close = () => lb.classList.remove("open");
    grid.addEventListener("click", e => { const t = e.target.closest(".tile"); if (t) open(+t.dataset.i, t); });
    grid.addEventListener("keydown", e => { const t = e.target.closest(".tile"); if (t && (e.key === "Enter" || e.key === " ")) { e.preventDefault(); open(+t.dataset.i, t); } });
    lb.querySelector(".lb-close").addEventListener("click", close);
    lb.querySelector(".lb-prev").addEventListener("click", () => move(-1));
    lb.querySelector(".lb-next").addEventListener("click", () => move(1));
    lb.addEventListener("click", e => { if (e.target === lb) close(); });
    addEventListener("keydown", e => {
      if (!lb.classList.contains("open")) return;
      if (e.key === "Escape") close(); if (e.key === "ArrowRight") move(1); if (e.key === "ArrowLeft") move(-1);
    });
  }

  // registration form: quick client-side check, then Laravel validates and saves
  const form = $("#regForm");
  if (form) {
    const ascii = v => v.replace(/[০-৯]/g, d => "০১২৩৪৫৬৭৮৯".indexOf(d));
    // batch year: only digits (Bangla or English) can be typed or pasted, at most four
    const year = form.querySelector("[data-year-min]");
    const digitsOnly = e => {
      if (e.isComposing) return; // phone keyboards: wait until the word is finished
      const clean = year.value.replace(/[^0-9০-৯]/g, "").slice(0, 4);
      if (clean !== year.value) year.value = clean;
    };
    ["input", "compositionend", "change"].forEach(type => year.addEventListener(type, digitsOnly));
    form.addEventListener("submit", e => {
      let ok = true;
      form.querySelectorAll("[required]").forEach(inp => {
        const box = inp.closest(".f");
        let bad = !inp.value.trim();
        if (inp.type === "tel" && inp.value && !/^(\+?88)?0?1[3-9]\d{8}$/.test(ascii(inp.value.replace(/[\s-]/g, "")))) bad = true;
        if (inp === year && !(/^\d{4}$/.test(ascii(inp.value)) && +ascii(inp.value) >= +inp.dataset.yearMin && +ascii(inp.value) <= +inp.dataset.yearMax)) bad = true;
        box && box.classList.toggle("invalid", bad);
        if (bad) ok = false;
      });
      if (!ok) { e.preventDefault(); form.querySelector(".invalid input,.invalid select")?.focus(); return; }
      const btn = form.querySelector("[type=submit]");
      if (btn) { btn.disabled = true; btn.textContent = "পাঠানো হচ্ছে…"; }
    });
    form.querySelector(".invalid input,.invalid select,.invalid textarea")?.focus();
    form.addEventListener("input", e => e.target.closest(".f")?.classList.remove("invalid"));
  }

  // photo picker: preview the chosen photo at once, check it, and shrink big phone photos before upload
  const MAX_ORIGINAL = 30 * 1048576, KEEP_AS_IS = 500 * 1024; // bigger could crash a phone's browser; smaller is not worth re-encoding
  // The server crops to a small square anyway, so the shorter side only needs targetPx pixels.
  // Drawing also turns the photo upright (phone rotation flag) and drops location data.
  const shrinkPhoto = (image, targetPx) => new Promise((resolve, reject) => {
    const w = image.naturalWidth, h = image.naturalHeight, scale = Math.min(1, targetPx / Math.min(w, h));
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(w * scale); canvas.height = Math.round(h * scale);
    const ctx = canvas.getContext("2d");
    ctx.fillStyle = "#fff"; ctx.fillRect(0, 0, canvas.width, canvas.height); // transparent PNG → white
    ctx.imageSmoothingQuality = "high";
    ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
    canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error("toBlob failed")), "image/jpeg", .88);
  });
  document.querySelectorAll("[data-photo-pick]").forEach(box => {
    const input = box.querySelector(".pp-input"), img = box.querySelector("[data-pp-img]"),
      empty = box.querySelector("[data-pp-empty]"), name = box.querySelector("[data-pp-name]"),
      clear = box.querySelector("[data-pp-clear]"), btn = box.querySelector("[data-pp-btn]"),
      field = box.closest(".f"), err = field.querySelector("[data-pp-err]"), submit = box.closest("form").querySelector("[type=submit]");
    const maxBytes = +box.dataset.maxBytes, minPx = +box.dataset.minPx, shrinkPx = +box.dataset.shrinkPx, original = img.dataset.original;
    let url = null, pick = 0; // pick: ignores a slow photo once another one is chosen
    const busy = on => { submit.disabled = on; }; // never send the big original while it is being shrunk
    const show = src => { img.hidden = !src; empty.hidden = !!src; if (src) img.src = src; btn.textContent = src ? btn.dataset.change : btn.dataset.choose; };
    const reset = () => { pick++; busy(false); if (url) URL.revokeObjectURL(url); url = null; show(original); name.hidden = true; clear.hidden = true; };
    const fail = msg => { input.value = ""; reset(); err.textContent = msg; field.classList.add("invalid"); };
    const mb = b => bn((b / 1048576).toFixed(1)) + " MB";
    clear.addEventListener("click", () => { input.value = ""; reset(); field.classList.remove("invalid"); });
    input.addEventListener("change", () => {
      const file = input.files[0];
      field.classList.remove("invalid");
      reset();
      if (!file) return;
      if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) return fail("শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন");
      if (file.size > MAX_ORIGINAL) return fail("ছবির আকার " + mb(file.size) + " — ৩০ MB-এর কম হতে হবে");
      const current = pick;
      url = URL.createObjectURL(file);
      busy(true);
      name.textContent = "ছবি প্রস্তুত হচ্ছে…"; name.hidden = false;
      const probe = new Image();
      probe.onload = async () => {
        if (current !== pick) return;
        if (probe.naturalWidth < minPx || probe.naturalHeight < minPx) return fail("ছবিটি খুব ছোট — কমপক্ষে ৩০০×৩০০ পিক্সেলের স্পষ্ট ছবি দিন");
        let size = file.size;
        if (file.size > KEEP_AS_IS) {
          try {
            const blob = await shrinkPhoto(probe, shrinkPx);
            if (current !== pick) return;
            if (blob.size < file.size) {
              const files = new DataTransfer();
              files.items.add(new File([blob], file.name.replace(/\.[^.]*$/, "") + ".jpg", { type: "image/jpeg" }));
              input.files = files.files;
              size = blob.size;
            }
          } catch { if (current !== pick) return; } // old browser: send the original if it is within the limit
        }
        if (size > maxBytes) return fail("ছবির আকার " + mb(size) + " — ৪ MB-এর কম হতে হবে");
        show(url);
        name.textContent = "✓ " + file.name + " (" + mb(size) + ")";
        clear.hidden = false;
        busy(false);
      };
      probe.onerror = () => { if (current === pick) fail("ছবিটি খোলা যাচ্ছে না, অন্য একটি ছবি দিন"); };
      probe.src = url;
    });
  });

  // forms that must only be submitted once (e.g. start bKash payment)
  document.querySelectorAll("form[data-once]").forEach(f => f.addEventListener("submit", e => {
    if (f.dataset.sent) { e.preventDefault(); return; }
    f.dataset.sent = "1";
    const b = f.querySelector("[type=submit]"); if (b) { b.disabled = true; b.textContent = "অপেক্ষা করুন…"; }
  }));

  const y = $("#year"); if (y) y.textContent = bn(new Date().getFullYear());
}
