{
  /* ===== Settings: change these ===== */
  const EVENT_DATE = "2027-01-29T10:00:00+06:00"; // approximate: last week of January 2027 — update when the date is fixed (or set to null)
  const IMG = (document.body.dataset.assets || "assets") + "/images/real/";
  const GALLERY = [
    { src: "campus-building.jpg", cat: "campus", cap: "মাদ্রাসার নতুন চারতলা ভবন", size: "wide" },
    { src: "masjid-minaret.jpg", cat: "masjid", cap: "মসজিদ ও সুউচ্চ মিনার", size: "tall" },
    { src: "reunion-banner.jpg", cat: "reunion", cap: "২০২৪ — প্রাক্তনদের ঈদ পুনর্মিলনী" },
    { src: "campus-gathering.jpg", cat: "campus", cap: "নতুন ভবনের সামনে প্রাক্তনরা" },
    { src: "reunion-hall-2.jpg", cat: "reunion", cap: "আলোচনা সভায় প্রাক্তনদের উপস্থিতি", size: "wide" },
    { src: "masjid-sky.jpg", cat: "masjid", cap: "নীল আকাশের নিচে মাদ্রাসা মসজিদ" },
    { src: "campus-front-3.jpg", cat: "campus", cap: "পুরোনো ভবনের সামনে গ্রুপ ছবি" },
    { src: "reunion-guests.jpg", cat: "reunion", cap: "অতিথি ও আয়োজকবৃন্দ", size: "tall" },
    { src: "reunion-friends-4.jpg", cat: "reunion", cap: "ফুলেল শুভেচ্ছায় বরণ" },
    { src: "masjid-group-1.jpg", cat: "masjid", cap: "মসজিদ প্রাঙ্গণে বন্ধুরা" },
    { src: "reunion-speech-2.jpg", cat: "reunion", cap: "প্রাক্তনদের স্মৃতিচারণ", size: "wide" },
    { src: "campus-front-1.jpg", cat: "campus", cap: "মাদ্রাসা প্রাঙ্গণে পুনর্মিলনী" },
    { src: "masjid-yard.jpg", cat: "masjid", cap: "মসজিদের সামনে প্রাক্তনদের মিলনমেলা" },
    { src: "reunion-friends-1.jpg", cat: "reunion", cap: "বহু বছর পর দেখা" },
    { src: "campus-front-2.jpg", cat: "campus", cap: "মাদ্রাসা ভবন ও প্রাক্তনরা", size: "wide" },
    { src: "reunion-stage-1.jpg", cat: "reunion", cap: "মঞ্চে আলোচনা" },
    { src: "masjid-group-3.jpg", cat: "masjid", cap: "সবুজ চত্বরে প্রাক্তনরা" },
    { src: "reunion-friends-7.jpg", cat: "reunion", cap: "সহপাঠীদের আড্ডা" }
  ];
  const WALL = ["reunion-friends-1", "reunion-hall-1", "reunion-friends-3", "reunion-stage-2", "reunion-friends-5", "reunion-speech-1", "reunion-friends-6", "reunion-hall-3", "reunion-friends-2", "reunion-speech-3", "reunion-friends-8", "masjid-group-2", "campus-selfie", "reunion-friends-7"];
  /* ================================== */

  const bn = n => String(n).replace(/\d/g, d => "০১২৩৪৫৬৭৮৯"[d]);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const $ = s => document.querySelector(s);
  const calm = matchMedia("(prefers-reduced-motion: reduce)").matches;

  // preloader
  const loader = $(".loader");
  const ready = () => { document.body.classList.remove("loading"); document.documentElement.classList.add("ready"); loader && loader.classList.add("done"); };
  if (loader) { addEventListener("load", () => setTimeout(ready, calm ? 0 : 1500)); setTimeout(ready, 4500); } else ready();

  // nav + progress
  const nav = $(".nav"), bar = $(".progress");
  const onScroll = () => {
    nav && nav.classList.toggle("solid", scrollY > 40);
    if (bar) bar.style.transform = `scaleX(${scrollY / Math.max(1, document.documentElement.scrollHeight - innerHeight)})`;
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
    const step = t => { const p = Math.min(1, (t - t0) / dur); el.textContent = bn(Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3)))); if (p < 1) requestAnimationFrame(step); };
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
      const tick = () => { let left = Math.max(0, target - Date.now()); units.forEach(([, ms], i) => { const v = Math.floor(left / ms); left -= v * ms; bs[i].textContent = bn(String(v).padStart(2, "0")); }); };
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
    w1.innerHTML = row(WALL.slice(0, 7)); w2.innerHTML = row(WALL.slice(7));
  }

  // gallery
  const grid = $("#grid");
  if (grid) {
    grid.innerHTML = GALLERY.map((g, i) =>
      `<figure class="tile ${g.size || ""} reveal zoom" data-cat="${esc(g.cat)}" data-i="${i}" tabindex="0" role="button" aria-label="${esc(g.cap)}">
        <img src="${IMG + esc(g.src)}" alt="${esc(g.cap)}" loading="lazy"><figcaption>${esc(g.cap)}</figcaption></figure>`).join("");
    watch(grid);
    document.querySelectorAll(".tab").forEach(t => t.addEventListener("click", () => {
      document.querySelectorAll(".tab").forEach(x => x.setAttribute("aria-pressed", x === t));
      const c = t.dataset.filter;
      grid.querySelectorAll(".tile").forEach(el => el.classList.toggle("hide", c !== "all" && el.dataset.cat !== c));
    }));
    const lb = $("#lightbox"), lbImg = lb.querySelector("img"), lbCap = lb.querySelector("p");
    let cur = 0;
    const visible = () => [...grid.querySelectorAll(".tile:not(.hide)")].map(t => +t.dataset.i);
    const show = i => { cur = i; lbImg.src = IMG + GALLERY[i].src; lbImg.alt = GALLERY[i].cap; lbCap.textContent = GALLERY[i].cap; };
    const move = d => { const v = visible(); show(v[(v.indexOf(cur) + d + v.length) % v.length]); };
    const open = i => { show(i); lb.classList.add("open"); lb.querySelector(".lb-close").focus(); };
    const close = () => lb.classList.remove("open");
    grid.addEventListener("click", e => { const t = e.target.closest(".tile"); if (t) open(+t.dataset.i); });
    grid.addEventListener("keydown", e => { const t = e.target.closest(".tile"); if (t && (e.key === "Enter" || e.key === " ")) { e.preventDefault(); open(+t.dataset.i); } });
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
    form.addEventListener("submit", e => {
      let ok = true;
      form.querySelectorAll("[required]").forEach(inp => {
        const box = inp.closest(".f");
        let bad = !inp.value.trim();
        if (inp.type === "tel" && inp.value && !/^(\+?88)?0?1[3-9]\d{8}$/.test(inp.value.replace(/[\s-]/g, "").replace(/[০-৯]/g, d => "০১২৩৪৫৬৭৮৯".indexOf(d)))) bad = true;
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

  // photo picker: preview the chosen photo at once and check type / size / dimensions before upload
  document.querySelectorAll("[data-photo-pick]").forEach(box => {
    const input = box.querySelector(".pp-input"), img = box.querySelector("[data-pp-img]"),
      empty = box.querySelector("[data-pp-empty]"), name = box.querySelector("[data-pp-name]"),
      clear = box.querySelector("[data-pp-clear]"), btn = box.querySelector("[data-pp-btn]"),
      field = box.closest(".f"), err = field.querySelector("[data-pp-err]");
    const maxBytes = +box.dataset.maxBytes, minPx = +box.dataset.minPx, original = img.dataset.original;
    let url = null;
    const show = src => { img.hidden = !src; empty.hidden = !!src; if (src) img.src = src; btn.textContent = src ? btn.dataset.change : btn.dataset.choose; };
    const fail = msg => { input.value = ""; reset(); err.textContent = msg; field.classList.add("invalid"); };
    const reset = () => { if (url) URL.revokeObjectURL(url); url = null; show(original); name.hidden = true; clear.hidden = true; };
    const mb = b => bn((b / 1048576).toFixed(1)) + " MB";
    clear.addEventListener("click", () => { input.value = ""; reset(); field.classList.remove("invalid"); });
    input.addEventListener("change", () => {
      const file = input.files[0];
      field.classList.remove("invalid");
      if (!file) return reset();
      if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) return fail("শুধু ছবি (JPG, PNG, WEBP) আপলোড করুন");
      if (file.size > maxBytes) return fail("ছবির আকার " + mb(file.size) + " — ৪ MB-এর কম হতে হবে");
      if (url) URL.revokeObjectURL(url);
      url = URL.createObjectURL(file);
      const probe = new Image();
      probe.onload = () => {
        if (probe.naturalWidth < minPx || probe.naturalHeight < minPx) return fail("ছবিটি খুব ছোট — কমপক্ষে ৩০০×৩০০ পিক্সেলের স্পষ্ট ছবি দিন");
        show(url);
        name.textContent = "✓ " + file.name + " (" + mb(file.size) + ")";
        name.hidden = false; clear.hidden = false;
      };
      probe.onerror = () => fail("ছবিটি খোলা যাচ্ছে না, অন্য একটি ছবি দিন");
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
