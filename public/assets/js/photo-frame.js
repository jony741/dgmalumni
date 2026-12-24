/*
 * Golden Jubilee photo frame (/golden-jubilee/photo-frame).
 * Everything happens in this browser: the photo is never sent anywhere or stored.
 * The preview and the saved picture are drawn by the same code: photo first, frame on top.
 */
{
  const SIZE = 1080, MAX_BYTES = 10 * 1048576, MAX_PIXELS = 100e6, MIN_SIDE = 200;
  const WORK_SIDE = 2600; // bigger photos are reduced once: sharp enough for the largest zoom, light enough for phones
  const MAX_ZOOM = 4;

  const root = document.querySelector("#photoFrame");
  const el = Object.fromEntries([...root.querySelectorAll("[data-pf]")].map(e => [e.dataset.pf, e]));
  const ctx = el.canvas.getContext("2d");
  const clamp = (v, min, max) => Math.min(max, Math.max(min, v));

  let frame = null;                                        // the overlay image
  let area = { x: 0, y: 0, w: SIZE, h: SIZE };             // the part of the frame the photo shows through
  let photo = null;                                        // canvas holding the (reduced) photo
  let zoom = 1, cx = 0, cy = 0;                            // zoom, and where the photo's centre is on the picture
  let picks = 0, version = 0, resultUrl = null, resultFile = null, queued = false;

  const MESSAGES = {
    type: "শুধু JPG, PNG বা WebP ছবি দেওয়া যাবে।",
    heic: "এটি HEIC ছবি। ছবিটি JPG হিসেবে সংরক্ষণ করে অথবা ছবির স্ক্রিনশট নিয়ে আবার চেষ্টা করুন।",
    size: "ছবিটি ১০ MB-এর চেয়ে বড়। ছোট আকারের একটি ছবি দিন।",
    empty: "ফাইলটি খালি। অন্য একটি ছবি দিন।",
    broken: "ছবিটি খোলা যাচ্ছে না। ফাইলটি নষ্ট হতে পারে, অন্য একটি ছবি দিন।",
    small: "ছবিটি খুব ছোট। কমপক্ষে ২০০×২০০ পিক্সেলের ছবি দিন।",
    huge: "ছবিটির মাপ অনেক বড়। ছোট মাপের একটি ছবি দিন।",
    frame: "ফ্রেমটি লোড হয়নি। ইন্টারনেট সংযোগ দেখে পাতাটি আবার খুলুন।",
    make: "ছবি তৈরি করা যায়নি। আবার চেষ্টা করুন।",
  };
  const showError = key => { el.error.textContent = MESSAGES[key] || MESSAGES.broken; el.error.hidden = false; };
  const clearError = () => { el.error.hidden = true; };
  const problem = key => Object.assign(new Error(key), { key });

  /* ---------- drawing ---------- */
  const baseScale = () => Math.max(area.w / photo.width, area.h / photo.height); // zoom 1 just fills the opening
  const keepInside = () => {
    const s = baseScale() * zoom, w = photo.width * s, h = photo.height * s;
    cx = clamp(cx, area.x + area.w - w / 2, area.x + w / 2);
    cy = clamp(cy, area.y + area.h - h / 2, area.y + h / 2);
  };
  const paint = () => {
    ctx.clearRect(0, 0, SIZE, SIZE);
    if (photo) {
      const s = baseScale() * zoom, w = photo.width * s, h = photo.height * s;
      ctx.imageSmoothingQuality = "high";
      ctx.drawImage(photo, cx - w / 2, cy - h / 2, w, h);
    }
    if (frame) ctx.drawImage(frame, 0, 0, SIZE, SIZE);
  };
  const redraw = () => {
    if (queued) return;
    queued = true;
    requestAnimationFrame(() => { queued = false; paint(); });
  };

  /* ---------- result ---------- */
  const dropResult = () => {
    version++;
    el.result.hidden = el.shareError.hidden = true;
    el.output.removeAttribute("src");
    el.download.removeAttribute("href");
    if (resultUrl) URL.revokeObjectURL(resultUrl);
    resultUrl = resultFile = null;
  };
  const changed = () => { keepInside(); el.zoom.value = zoom; if (resultUrl) dropResult(); else version++; redraw(); };

  /* ---------- moving and zooming ---------- */
  const zoomTo = (value, px = area.x + area.w / 2, py = area.y + area.h / 2) => {
    const next = clamp(value, 1, MAX_ZOOM), k = next / zoom;
    cx = px + (cx - px) * k; cy = py + (cy - py) * k; zoom = next; // the point under the fingers stays put
    changed();
  };
  const reset = () => {
    zoom = 1;
    const h = photo.height * baseScale();
    cx = area.x + area.w / 2;
    cy = area.y + h / 2 - (h - area.h) * .2; // tall photo: keep the head, which is usually near the top
    changed();
  };

  const pointers = new Map();
  const toPicture = e => { const r = el.canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) * SIZE / r.width, y: (e.clientY - r.top) * SIZE / r.height }; };
  const grip = () => {
    const p = [...pointers.values()], n = p.length;
    return { x: p.reduce((t, q) => t + q.x, 0) / n, y: p.reduce((t, q) => t + q.y, 0) / n, d: n > 1 ? Math.hypot(p[0].x - p[1].x, p[0].y - p[1].y) : 0 };
  };
  el.canvas.addEventListener("pointerdown", e => {
    if (!photo || e.button > 0 || pointers.size > 1) return;
    el.canvas.setPointerCapture(e.pointerId);
    pointers.set(e.pointerId, toPicture(e));
    el.stage.classList.add("drag");
  });
  el.canvas.addEventListener("pointermove", e => {
    if (!photo || !pointers.has(e.pointerId)) return;
    const before = grip();
    pointers.set(e.pointerId, toPicture(e));
    const after = grip();
    cx += after.x - before.x; cy += after.y - before.y;
    before.d && after.d ? zoomTo(zoom * after.d / before.d, after.x, after.y) : changed();
  });
  const release = e => { pointers.delete(e.pointerId); if (!pointers.size) el.stage.classList.remove("drag"); };
  ["pointerup", "pointercancel", "lostpointercapture"].forEach(type => el.canvas.addEventListener(type, release));
  // trackpad pinch or Ctrl + wheel; a plain wheel keeps scrolling the page
  el.canvas.addEventListener("wheel", e => {
    if (!photo || !(e.ctrlKey || e.metaKey)) return;
    e.preventDefault();
    const p = toPicture(e);
    zoomTo(zoom * Math.exp(-clamp(e.deltaY, -50, 50) / 100), p.x, p.y);
  }, { passive: false });
  el.canvas.addEventListener("keydown", e => {
    if (!photo) return;
    const move = { ArrowLeft: [-15, 0], ArrowRight: [15, 0], ArrowUp: [0, -15], ArrowDown: [0, 15] }[e.key];
    if (move) { cx += move[0]; cy += move[1]; changed(); }
    else if (e.key === "+" || e.key === "=") zoomTo(zoom + .1);
    else if (e.key === "-") zoomTo(zoom - .1);
    else return;
    e.preventDefault();
  });
  el.zoom.max = MAX_ZOOM;
  el.zoom.addEventListener("input", () => photo && zoomTo(+el.zoom.value));
  el.in.addEventListener("click", () => zoomTo(zoom + .15));
  el.out.addEventListener("click", () => zoomTo(zoom - .15));
  el.reset.addEventListener("click", reset);

  /* ---------- choosing a photo ---------- */
  // Look at the first bytes, not only the name: a renamed file is refused before the browser tries to open it.
  const realType = async file => {
    const b = new Uint8Array(await file.slice(0, 16).arrayBuffer()), text = (from, to) => String.fromCharCode(...b.subarray(from, to));
    if (b[0] === 0xff && b[1] === 0xd8 && b[2] === 0xff) return "image/jpeg";
    if (b[0] === 0x89 && text(1, 4) === "PNG") return "image/png";
    if (text(0, 4) === "RIFF" && text(8, 12) === "WEBP") return "image/webp";
    if (text(4, 8) === "ftyp" && /^(hei|hev|mif|msf)/.test(text(8, 12))) return "heic";
    return null;
  };
  const loadImage = src => new Promise((resolve, reject) => {
    const img = new Image();
    img.onload = () => resolve(img);
    img.onerror = () => reject(problem("broken"));
    img.src = src;
  });
  const readPhoto = async file => {
    if (!file.size) throw problem("empty");
    const type = await realType(file);
    if (type === "heic") throw problem("heic");
    if (!type) throw problem("type");
    if (file.size > MAX_BYTES) throw problem("size");
    const url = URL.createObjectURL(new Blob([file], { type }));
    let img;
    try {
      img = await loadImage(url);
      const w = img.naturalWidth, h = img.naturalHeight;
      if (Math.min(w, h) < MIN_SIDE) throw problem("small");
      if (w * h > MAX_PIXELS) throw problem("huge");
      const k = Math.min(1, WORK_SIDE / Math.max(w, h)), work = document.createElement("canvas");
      work.width = Math.max(1, Math.round(w * k)); work.height = Math.max(1, Math.round(h * k));
      const c = work.getContext("2d");
      if (!c) throw problem("huge");
      c.fillStyle = "#fff"; c.fillRect(0, 0, work.width, work.height); // see-through PNG or WebP: white behind it
      c.imageSmoothingQuality = "high";
      c.drawImage(img, 0, 0, work.width, work.height); // the browser also turns phone photos upright here
      return work;
    } finally {
      URL.revokeObjectURL(url);
      if (img) img.src = "";
    }
  };
  const freePhoto = canvas => { if (canvas) canvas.width = canvas.height = 0; }; // gives the memory back at once on phones

  const choose = async file => {
    if (!file) return;
    const pick = ++picks;
    clearError();
    el.stage.setAttribute("aria-busy", "true");
    try {
      const next = await readPhoto(file);
      if (pick !== picks) return freePhoto(next); // another photo was chosen meanwhile
      freePhoto(photo);
      photo = next;
      pointers.clear();
      dropResult();
      reset();
      el.stage.classList.add("ready");
      el.canvas.tabIndex = 0;
      el.drop.hidden = el.start.hidden = true;
      el.tools.hidden = false;
      el.make.disabled = !frame;
    } catch (e) {
      if (pick === picks) showError(e.key); // the photo already in the editor stays
    } finally {
      if (pick === picks) el.stage.removeAttribute("aria-busy");
    }
  };
  el.file.addEventListener("change", () => { const file = el.file.files[0]; choose(file); el.file.value = ""; }); // cleared so the same photo can be chosen again
  // dropping a file anywhere on the card works; elsewhere it must not replace the page
  ["dragover", "drop"].forEach(type => addEventListener(type, e => { if (e.dataTransfer?.types.includes("Files")) e.preventDefault(); }));
  root.addEventListener("dragover", () => el.stage.classList.add("over"));
  root.addEventListener("dragleave", e => { if (!root.contains(e.relatedTarget)) el.stage.classList.remove("over"); });
  root.addEventListener("drop", e => { el.stage.classList.remove("over"); choose(e.dataTransfer.files[0]); });

  /* ---------- making the picture ---------- */
  el.make.addEventListener("click", async () => {
    if (!photo || !frame) return;
    clearError();
    dropResult();
    const label = el.make.textContent, mine = version;
    el.make.disabled = true; el.make.textContent = "তৈরি হচ্ছে…";
    try {
      paint();
      const blob = await new Promise(done => el.canvas.toBlob(done, "image/png"));
      if (!blob) throw problem("make");
      if (mine !== version) return; // moved while it was being made: the old picture would be wrong
      resultUrl = URL.createObjectURL(blob);
      resultFile = new File([blob], root.dataset.filename, { type: "image/png" });
      el.output.src = resultUrl;
      el.download.href = resultUrl;
      el.download.download = root.dataset.filename;
      el.share.hidden = !(navigator.canShare && navigator.canShare({ files: [resultFile] }));
      el.result.hidden = false;
      el.result.focus({ preventScroll: true });
      el.result.scrollIntoView({ block: "nearest" });
    } catch {
      showError("make");
    } finally {
      el.make.disabled = false; el.make.textContent = label;
    }
  });
  el.share.addEventListener("click", async () => {
    if (!resultFile) return;
    el.shareError.hidden = true;
    const picture = { files: [resultFile] }, withText = { ...picture, text: root.dataset.shareText };
    try {
      await navigator.share(navigator.canShare(withText) ? withText : picture);
    } catch (e) {
      if (e.name !== "AbortError") el.shareError.hidden = false; // AbortError: the visitor closed the share menu
    }
  });

  /* ---------- sharing the page link ---------- */
  const copy = document.querySelector("#pfCopy"), copyLabel = copy.textContent;
  copy.addEventListener("click", async () => {
    let ok = true;
    try {
      await navigator.clipboard.writeText(copy.dataset.link);
    } catch { // older browsers and non-https addresses
      const box = document.createElement("textarea");
      box.value = copy.dataset.link; box.style.cssText = "position:fixed;opacity:0";
      document.body.append(box); box.select();
      ok = document.execCommand("copy");
      box.remove();
    }
    copy.textContent = ok ? "✓ কপি হয়েছে" : copy.dataset.link;
    setTimeout(() => { copy.textContent = copyLabel; }, 2500);
  });
  addEventListener("pagehide", e => { if (!e.persisted) { dropResult(); freePhoto(photo); photo = null; } });

  /* ---------- frame ---------- */
  // Find the see-through part of the frame, so new artwork needs no change here.
  const findArea = img => {
    const n = 270, c = document.createElement("canvas");
    c.width = c.height = n;
    const g = c.getContext("2d", { willReadFrequently: true });
    g.drawImage(img, 0, 0, n, n);
    const data = g.getImageData(0, 0, n, n).data;
    let x0 = n, y0 = n, x1 = -1, y1 = -1;
    for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) if (data[(y * n + x) * 4 + 3] < 250) {
      x0 = Math.min(x0, x); x1 = Math.max(x1, x); y0 = Math.min(y0, y); y1 = Math.max(y1, y);
    }
    if (x1 < 0) return area;
    const k = SIZE / n;
    x0 = Math.max(0, x0 - 1); y0 = Math.max(0, y0 - 1); x1 = Math.min(n, x1 + 2); y1 = Math.min(n, y1 + 2);
    return { x: x0 * k, y: y0 * k, w: (x1 - x0) * k, h: (y1 - y0) * k };
  };
  loadImage(root.dataset.frame).then(img => {
    frame = img;
    area = findArea(img);
    el.make.disabled = false;
    photo ? reset() : redraw();
  }).catch(() => showError("frame"));

  // Facebook, Messenger and Instagram open links in their own browser, where downloads often fail.
  if (/FBAN|FBAV|FB_IAB|Instagram|; wv\)/.test(navigator.userAgent)) el.webview.hidden = false;
}
