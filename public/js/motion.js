/* Motion and interaction layer. Everything works without it; with reduced motion it only adds controls. */
(function () {
  var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var d = document, root = d.documentElement;

  // Scroll reveals, staggered inside a group.
  if (!reduce && "IntersectionObserver" in window) {
    root.classList.add("x-motion");
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add("x-in"); io.unobserve(e.target); } });
    }, { rootMargin: "0px 0px -8% 0px", threshold: 0.05 });
    d.querySelectorAll(".x-rv-group").forEach(function (g) {
      Array.prototype.forEach.call(g.children, function (c, i) { c.style.setProperty("--i", Math.min(i, 8)); io.observe(c); });
    });
    d.querySelectorAll(".x-rv").forEach(function (el) { io.observe(el); });
  }

  // Counters count up once, to the figure already in the markup.
  d.querySelectorAll("[data-count]").forEach(function (el) {
    var end = parseInt(el.getAttribute("data-count"), 10);
    if (isNaN(end) || reduce || !("IntersectionObserver" in window)) return;
    var o = new IntersectionObserver(function (es) {
      if (!es[0].isIntersecting) return; o.disconnect();
      var t0 = null; function step(t) { t0 = t0 || t; var p = Math.min((t - t0) / 900, 1); el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); }
      requestAnimationFrame(step);
    }); o.observe(el);
  });

  // Rails: native scrolling (touch, wheel, keyboard) plus previous and next buttons. No automatic movement.
  d.querySelectorAll("[data-carousel]").forEach(function (rail) {
    var track = rail.querySelector(".x-rail-track"); if (!track) return;
    var ctl = d.createElement("div"); ctl.className = "x-rail-ctl";
    ctl.innerHTML = '<button type="button" data-dir="-1" aria-label="Previous items">&larr;</button><button type="button" data-dir="1" aria-label="Next items">&rarr;</button><span class="x-rail-status" role="status" aria-live="polite"></span>';
    rail.appendChild(ctl);
    var prev = ctl.children[0], next = ctl.children[1], st = ctl.children[2];
    function items() { return track.children.length; }
    function update() {
      var max = track.scrollWidth - track.clientWidth;
      prev.disabled = track.scrollLeft <= 2; next.disabled = track.scrollLeft >= max - 2;
      var w = track.children[0] ? track.children[0].offsetWidth + 24 : 1, i = Math.min(items(), Math.round(track.scrollLeft / w) + 1);
      st.textContent = "Item " + i + " of " + items();
      ctl.style.display = max <= 2 ? "none" : "flex";
    }
    function go(dir) { var w = track.children[0] ? track.children[0].offsetWidth + 24 : 300; track.scrollBy({ left: dir * w, behavior: reduce ? "auto" : "smooth" }); }
    ctl.addEventListener("click", function (e) { var b = e.target.closest("button"); if (b) go(parseInt(b.getAttribute("data-dir"), 10)); });
    track.addEventListener("keydown", function (e) { if (e.key === "ArrowRight") { go(1); e.preventDefault(); } else if (e.key === "ArrowLeft") { go(-1); e.preventDefault(); } });
    track.addEventListener("scroll", function () { window.requestAnimationFrame(update); }, { passive: true });
    window.addEventListener("resize", update); update();
  });

  // Reading progress for long pages.
  var bar = d.querySelector("[data-progress]");
  if (bar) {
    var tick = function () { var h = root.scrollHeight - window.innerHeight; bar.style.setProperty("--p", (h > 0 ? Math.min(100, Math.max(0, window.scrollY / h * 100)) : 0) + "%"); };
    window.addEventListener("scroll", tick, { passive: true }); tick();
  }

  // Confirmation before a destructive action: an accessible dialog in place of the browser prompt.
  d.addEventListener("submit", function (e) {
    var f = e.target, m = f.getAttribute && f.getAttribute("data-confirm");
    if (!m || f.__ok || typeof HTMLDialogElement === "undefined") return;
    e.preventDefault(); e.stopImmediatePropagation();
    var dlg = d.createElement("dialog"); dlg.className = "x-dialog"; dlg.setAttribute("aria-labelledby", "xd-t");
    dlg.innerHTML = '<h2 id="xd-t" style="font-size:20px">Please confirm</h2><p></p><div class="acts"><button type="button" class="btn line" data-no>Cancel</button><button type="button" class="btn primary" data-yes>Confirm</button></div>';
    dlg.querySelector("p").textContent = m; d.body.appendChild(dlg); dlg.showModal();
    dlg.querySelector("[data-no]").focus();
    dlg.addEventListener("click", function (ev) {
      if (ev.target.hasAttribute("data-no")) { dlg.close(); }
      if (ev.target.hasAttribute("data-yes")) { f.__ok = true; dlg.close(); f.requestSubmit ? f.requestSubmit() : f.submit(); }
    });
    dlg.addEventListener("close", function () { dlg.remove(); });
  }, true);
})();
