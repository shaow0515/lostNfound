(function () {
      const canvas = document.getElementById("oceanCanvas");
      const ctx = canvas.getContext("2d");
      const imgDay = document.getElementById("imgDay");
      const imgDusk = document.getElementById("imgDusk");
      const imgNight = document.getElementById("imgNight");
      const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
      const duskTransition = [0.23, 0.52];
      const nightTransition = [0.75, 1];
      const defaultShowcaseProgress = 65;
      const returnParams = new URLSearchParams(window.location.search);
      const showcaseReturn = window.history.state?.showcase ?? (returnParams.has("showcase") ? {
        item: returnParams.get("showcase"),
        mode: returnParams.get("mode"),
        progress: Number(returnParams.get("progress")) || defaultShowcaseProgress
      } : null);

      const stage = document.getElementById("stage");
      const heroCopy = document.getElementById("heroCopy");
      const crossingVeil = document.getElementById("crossingVeil");
      const archivePanel = document.getElementById("archivePanel");

      const eyebrowText = document.getElementById("eyebrowText");
      const heroTitle = document.getElementById("heroTitle");
      const heroSubtitle = document.getElementById("heroSubtitle");
      const showcaseJumpBtn = document.getElementById("showcaseJumpBtn");
      const showcaseBrowseLink = document.getElementById("showcaseBrowseLink");
      const autoPlayBtn = document.getElementById("autoPlayBtn");
      const autoPlayLabel = document.getElementById("autoPlayLabel");
      const playIcon = document.getElementById("playIcon");
      const header = document.getElementById("homeHeader");
      const scrollTrack = document.getElementById("scrollTrack");
      const aboutSection = document.getElementById("about-us");

      const scrollBarFill = document.getElementById("scrollBarFill");
      const depthBadge = document.getElementById("depthBadge");
      const scrollHintText = document.getElementById("scrollHintText");

      const archiveCountBadge = document.getElementById("archiveCountBadge");
      const statFoundCount = document.getElementById("statFoundCount");
      const statMatchedCount = document.getElementById("statMatchedCount");

      const carouselStage = document.getElementById("carouselStage");
      const carouselTrack = document.getElementById("carouselTrack");
      const modeButtons = Array.from(document.querySelectorAll("#showcaseModeToggle .mode-btn"));
      const showcaseActiveName = document.getElementById("showcaseActiveName");
      const showcaseActiveMeta = document.getElementById("showcaseActiveMeta");
      const showcaseIndex = document.getElementById("showcaseIndex");
      const showcaseOpenLink = document.getElementById("showcaseOpenLink");

      let foundItems = [];
      let statsSummary = { total: 0, available: 0 };

      const state = {
        targetScroll: 0,
        smoothScroll: 0,
        autoPlay: false,
        tourScrollY: 0,
        time: 0,
        lastFrame: performance.now(),
        mouseX: 0.5,
        mouseY: 0.5,
        smoothMouseX: 0.5,
        smoothMouseY: 0.5,
        carouselPos: 0,
        carouselTarget: 0,
        carouselMode: "coverflow",
        isDragging: false
      };

      function escapeHtml(str) {
        return String(str ?? "")
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;")
          .replace(/'/g, "&#39;");
      }

      function formatStatusLabel(status) {
        const s = String(status || "available").toLowerCase();
        if (s === "available" || s === "found") return { label: "Found", cls: "status-found" };
        if (s === "claimed") return { label: "Claimed", cls: "status-claimed" };
        if (s === "archived") return { label: "Archived", cls: "status-lost" };
        return { label: "Unavailable", cls: "status-lost" };
      }

      function formatDateShort(dateStr) {
        if (!dateStr) return "Recently";
        if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
          const parsed = new Date(dateStr + "T00:00:00");
          if (!Number.isNaN(parsed.getTime())) {
            return parsed.toLocaleDateString("en-MY", { day: "numeric", month: "short" });
          }
        }
        return dateStr;
      }

      function categoryIconSvg(category) {
        const c = String(category || "").toLowerCase();
        if (c.includes("book")) {
          return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22z"/><path d="M4 5.5V22"/></svg>';
        }
        if (c.includes("elec")) {
          return '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><line x1="9" y1="7" x2="15" y2="7"/><circle cx="12" cy="17" r="1"/></svg>';
        }
        if (c.includes("bag") || c.includes("wallet")) {
          return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8h12l1 12H5z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>';
        }
        if (c.includes("key")) {
          return '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="15" r="4"/><path d="M11.2 12.2 20 4"/><path d="M16 8l2 2"/></svg>';
        }
        return '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="M21 16l-5-5-6 6-2-2-5 4"/></svg>';
      }

      function wrapOffset(idx, pos, len) {
        let diff = ((idx - pos) % len + len) % len;
        if (diff > len / 2) diff -= len;
        return diff;
      }

      function activeCardIndex() {
        const len = foundItems.length;
        if (!len) return 0;
        return ((Math.round(state.carouselPos) % len) + len) % len;
      }

      function showcaseProgress() {
        return Math.max(48, Math.min(86, Math.round(state.targetScroll * 100)));
      }

      function showcaseItemUrl(item) {
        if (!item?.url) return "../public/found-items";
        const url = new URL(item.url, window.location.href);
        url.searchParams.set("from_list", "showcase");
        url.searchParams.set("showcase_mode", state.carouselMode);
        url.searchParams.set("showcase_progress", showcaseProgress());
        return url.href;
      }

      function rememberShowcase(item) {
        stopAutoPlay();
        window.history.replaceState({
          ...window.history.state,
          showcase: { item: String(item.id), mode: state.carouselMode, progress: showcaseProgress() }
        }, "");
      }

      function updateShowcaseLink() {
        const current = foundItems[activeCardIndex()];
        if (current) showcaseOpenLink.href = showcaseItemUrl(current);
      }

      showcaseOpenLink.addEventListener("click", () => {
        const current = foundItems[activeCardIndex()];
        if (current) rememberShowcase(current);
      });

      let cardNodes = [];
      let lastDisplayedIdx = -1;

      function renderCarouselCards() {
        const count = foundItems.length;
        archiveCountBadge.textContent = `${statsSummary.total} item${statsSummary.total === 1 ? "" : "s"}`;
        statFoundCount.textContent = String(statsSummary.total);
        statMatchedCount.textContent = String(statsSummary.available);

        if (!count) {
          carouselTrack.innerHTML = "";
          cardNodes = [];
          showcaseActiveName.textContent = "No found items yet";
          showcaseActiveMeta.textContent = "Visit Found items to browse or register records";
          showcaseIndex.textContent = "0 / 0";
          showcaseOpenLink.href = "../public/found-items";
          showcaseOpenLink.textContent = "Browse found items ↗";
          return;
        }

        carouselTrack.innerHTML = foundItems.map((item, idx) => {
          const st = formatStatusLabel(item.status);
          const safeName = escapeHtml(item.name);
          const safeCat = escapeHtml(item.category || "Found");
          const safeLoc = escapeHtml(item.location || "TAR UMT Campus");
          const photoMarkup = item.photoUrl
            ? `<img class="found-3d-photo" src="${escapeHtml(item.photoUrl)}" alt="${safeName}" draggable="false" loading="lazy">`
            : `<div class="found-3d-placeholder">${categoryIconSvg(item.category)}<span>${safeCat}</span></div>`;

          return `
            <div class="found-3d-card" role="button" tabindex="0" data-index="${idx}" aria-label="${safeName} — ${safeLoc}">
              <div class="found-3d-photo-wrap">
                ${photoMarkup}
                <div class="found-3d-photo-scrim"></div>
                <div class="found-3d-badges">
                  <span class="found-3d-cat">${safeCat}</span>
                  <span class="found-3d-status ${st.cls}">${st.label}</span>
                </div>
              </div>
              <div class="found-3d-body">
                <div class="found-3d-name">${safeName}</div>
                <div class="found-3d-foot">
                  <span class="found-3d-loc">${safeLoc}</span>
                  <span class="found-3d-cta">View →</span>
                </div>
              </div>
            </div>
          `;
        }).join("");

        cardNodes = Array.from(carouselTrack.querySelectorAll(".found-3d-card"));

        carouselTrack.querySelectorAll(".found-3d-photo").forEach((img) => {
          img.addEventListener("error", () => {
            const card = img.closest(".found-3d-card");
            const idx = Number(card?.dataset.index ?? 0);
            const item = foundItems[idx];
            const wrap = img.parentElement;
            if (!wrap) return;
            img.remove();
            const fallback = document.createElement("div");
            fallback.className = "found-3d-placeholder";
            fallback.innerHTML = `${categoryIconSvg(item?.category)}<span>${escapeHtml(item?.category || "Found")}</span>`;
            wrap.prepend(fallback);
          });
        });

        cardNodes.forEach((card) => {
          const handleActivate = () => {
            const idx = Number(card.dataset.index);
            if (idx === activeCardIndex()) {
              const item = foundItems[idx];
              rememberShowcase(item);
              window.location.href = showcaseItemUrl(item);
            } else {
              state.carouselTarget = state.carouselPos + wrapOffset(idx, state.carouselPos, foundItems.length);
            }
          };

          card.addEventListener("click", (event) => {
            if (!dragMoved || event.detail === 0) handleActivate();
          });
          card.addEventListener("keydown", (e) => {
            if (e.key === "Enter" || e.key === " ") {
              e.preventDefault();
              handleActivate();
            }
          });
        });

        lastDisplayedIdx = -1;
        updateCarouselTransforms();
      }

      function updateCarouselTransforms() {
        const len = cardNodes.length;
        if (!len) return;

        const activeIdx = activeCardIndex();
        const isMobile = window.innerWidth <= 960;
        carouselStage.dataset.mode = state.carouselMode;

        for (let idx = 0; idx < len; idx++) {
          const el = cardNodes[idx];
          const offset = wrapOffset(idx, state.carouselPos, len);
          const abs = Math.abs(offset);
          const isFront = abs < 0.35;
          el.classList.toggle("is-active", isFront);
          el.tabIndex = idx === activeIdx ? 0 : -1;

          if (state.carouselMode === "coverflow") {
            const spacing = isMobile ? 112 : 136;
            const tx = offset * spacing;
            const tz = Math.max(-165, 58 - abs * 102);
            const ry = Math.max(-44, Math.min(44, -offset * 38));
            const sc = Math.max(0.72, 1 - abs * 0.13);
            const op = abs > 2.35 ? 0 : Math.max(0.24, 1 - abs * 0.3);

            el.style.transform = `translateX(${tx.toFixed(1)}px) translateZ(${tz.toFixed(1)}px) rotateY(${ry.toFixed(2)}deg) scale(${sc.toFixed(3)})`;
            el.style.opacity = op.toFixed(3);
            el.style.pointerEvents = abs > 2.2 ? "none" : "auto";
            el.style.zIndex = String(Math.round(100 - abs * 20));
          } else {
            const stepDeg = len <= 5 ? 48 : Math.max(32, Math.min(48, 250 / len));
            const deg = offset * stepDeg;
            const radius = isMobile ? 195 : 235;
            const sc = Math.max(0.74, 1 - abs * 0.08);
            const op = abs > 2.4 ? 0.08 : Math.max(0.26, 1 - abs * 0.27);

            el.style.transform = `rotateY(${deg.toFixed(2)}deg) translateZ(${radius}px) scale(${sc.toFixed(3)})`;
            el.style.opacity = op.toFixed(3);
            el.style.pointerEvents = abs > 2.2 ? "none" : "auto";
            el.style.zIndex = String(Math.round(100 - abs * 20));
          }
        }

        if (activeIdx !== lastDisplayedIdx) {
          lastDisplayedIdx = activeIdx;
          const current = foundItems[activeIdx];
          if (current) {
            showcaseActiveName.textContent = current.name;
            showcaseActiveMeta.textContent = `${current.location} · ${formatDateShort(current.foundDate)} · Drag to rotate`;
            showcaseIndex.textContent = `${activeIdx + 1} / ${len}`;
            updateShowcaseLink();
          }
        }
      }

      function setCarouselMode(mode) {
        state.carouselMode = mode === "orbital" ? "orbital" : "coverflow";
        carouselStage.dataset.mode = state.carouselMode;
        modeButtons.forEach((button) => {
          const active = button.dataset.mode === state.carouselMode;
          button.classList.toggle("active", active);
          button.setAttribute("aria-pressed", String(active));
        });
        updateCarouselTransforms();
        updateShowcaseLink();
      }

      modeButtons.forEach((button) => {
        button.addEventListener("click", () => setCarouselMode(button.dataset.mode));
      });

      // Continuous press-and-hold mouse/touch rotation with inertia & snap
      let dragPointer = null;
      let dragStartX = 0;
      let dragStartY = 0;
      let dragLastX = 0;
      let dragLastTime = 0;
      let dragVelocity = 0;
      let dragMoved = false;

      carouselStage.addEventListener("pointerdown", (e) => {
        if (e.button !== 0 && e.pointerType === "mouse") return;
        if (dragPointer !== null || foundItems.length < 2) return;
        stopAutoPlay();
        dragPointer = e.pointerId;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
        dragLastX = e.clientX;
        dragLastTime = performance.now();
        dragVelocity = 0;
        dragMoved = false;
      });

      window.addEventListener("pointermove", (e) => {
        if (dragPointer !== e.pointerId) return;
        if (!state.isDragging) {
          const totalDx = Math.abs(e.clientX - dragStartX);
          if (e.pointerType === "touch" && Math.abs(e.clientY - dragStartY) > Math.max(7, totalDx)) {
            dragPointer = null;
            return;
          }
          if (totalDx <= 7) return;
          state.isDragging = true;
          dragMoved = true;
          carouselStage.classList.add("is-dragging");
          carouselStage.setPointerCapture(e.pointerId);
        }
        const now = performance.now();
        const dx = e.clientX - dragLastX;

        const pxPerCard = state.carouselMode === "orbital" ? 150 : 175;
        const deltaCards = -dx / pxPerCard;
        state.carouselPos += deltaCards;
        state.carouselTarget = state.carouselPos;

        const dt = Math.max(8, now - dragLastTime);
        dragVelocity = deltaCards / (dt / 1000);
        dragLastX = e.clientX;
        dragLastTime = now;
      });

      function endDrag(e) {
        if (e.pointerId !== dragPointer) return;
        dragPointer = null;
        if (!state.isDragging) return;
        state.isDragging = false;
        carouselStage.classList.remove("is-dragging");
        const coasting = e.type === "pointerup" && performance.now() - dragLastTime < 90 && !reducedMotion.matches;
        const momentum = coasting ? Math.max(-1.4, Math.min(1.4, dragVelocity * 0.16)) : 0;
        state.carouselTarget = Math.round(state.carouselPos + momentum);
      }

      window.addEventListener("pointerup", endDrag);
      window.addEventListener("pointercancel", endDrag);
      carouselStage.addEventListener("lostpointercapture", endDrag);

      carouselStage.addEventListener("keydown", (e) => {
        if (e.key === "ArrowLeft") {
          e.preventDefault();
          state.carouselTarget = Math.round(state.carouselTarget) - 1;
        } else if (e.key === "ArrowRight") {
          e.preventDefault();
          state.carouselTarget = Math.round(state.carouselTarget) + 1;
        }
      });

      async function loadLiveFoundItems() {
        try {
          const res = await fetch("../public/home-found-items.php", { credentials: "same-origin" });
          if (!res.ok) throw new Error("The found item list is unavailable.");
          const data = await res.json();
          if (Array.isArray(data.items)) {
            foundItems = data.items;
            statsSummary = {
              total: Number(data.stats?.total ?? data.items.length),
              available: Number(data.stats?.available ?? data.items.filter((i) => i.status === "available").length)
            };
            const restoredIndex = foundItems.findIndex((item) => String(item.id) === showcaseReturn?.item);
            state.carouselPos = Math.max(0, restoredIndex);
            state.carouselTarget = state.carouselPos;
            renderCarouselCards();
          }
        } catch (_err) {
          showcaseActiveName.textContent = "Found items are unavailable";
          showcaseActiveMeta.textContent = "Open Found items to try again";
          showcaseOpenLink.textContent = "Browse found items ↗";
        }
      }

      function maxScrollY() {
        return Math.max(1, scrollTrack.offsetHeight - stage.offsetHeight);
      }

      let viewingAbout = false;
      function syncScroll() {
        const inAbout = aboutSection.getBoundingClientRect().top <= header.offsetHeight + 1;
        if (inAbout !== viewingAbout) {
          viewingAbout = inAbout;
          document.body.classList.toggle("is-about", viewingAbout);
        }
        state.targetScroll = Math.max(0, Math.min(1, window.scrollY / maxScrollY()));
        if (state.targetScroll === 1) state.smoothScroll = 1;
        updateShowcaseLink();
      }
      function measureHeader() {
        document.documentElement.style.setProperty("--home-header-height", header.offsetHeight + "px");
        syncScroll();
      }
      measureHeader();
      new ResizeObserver(measureHeader).observe(header);
      window.addEventListener("scroll", syncScroll, { passive: true });
      window.addEventListener("wheel", stopAutoPlay, { passive: true });
      window.addEventListener("touchmove", stopAutoPlay, { passive: true });
      window.addEventListener("keydown", (event) => {
        if (event.key === "Escape" || event.key.startsWith("Arrow") ||
            ["Home", "End", "PageUp", "PageDown"].includes(event.key)) stopAutoPlay();
      });

      window.addEventListener("mousemove", (e) => {
        state.mouseX = e.clientX / Math.max(1, window.innerWidth);
        state.mouseY = e.clientY / Math.max(1, window.innerHeight);
      }, { passive: true });

      [document.getElementById("homeLink"), document.getElementById("brandHome")].forEach(link => {
        link.addEventListener("click", stopAutoPlay);
      });

      showcaseJumpBtn.addEventListener("click", () => {
        stopAutoPlay();
        window.scrollTo({
          top: maxScrollY() * defaultShowcaseProgress / 100,
          behavior: reducedMotion.matches ? "instant" : "smooth"
        });
      });
      showcaseBrowseLink.addEventListener("click", stopAutoPlay);

      function stopAutoPlay() {
        if (!state.autoPlay) return;
        state.autoPlay = false;
        playIcon.textContent = "▶";
        autoPlayLabel.textContent = "Auto scroll tour";
      }

      autoPlayBtn.addEventListener("click", () => {
        if (state.autoPlay) {
          stopAutoPlay();
          return;
        }
        state.tourScrollY = window.scrollY;
        state.autoPlay = true;
        playIcon.textContent = "❚❚";
        autoPlayLabel.textContent = "Pause tour";
      });

      let lastArchiveFlag = false;
      function updateUI(p) {
        const pct = Math.round(p * 100);
        scrollBarFill.style.width = pct + "%";

        const duskMix = smoothstep(...duskTransition, p);
        const nightMix = smoothstep(...nightTransition, p);
        depthBadge.textContent = duskMix < 0.5 ? "MORNING DESK" : "DUSK ARCHIVE";

        const crossingIntensity = reducedMotion.matches ? 0 : 1 - Math.abs(duskMix * 2 - 1);
        crossingVeil.style.opacity = (crossingIntensity * 0.78).toFixed(3);
        const blurPx = (crossingIntensity * 6.0).toFixed(1);
        crossingVeil.style.backdropFilter = `blur(${blurPx}px)`;
        crossingVeil.style.webkitBackdropFilter = `blur(${blurPx}px)`;

        const copyOpacity = 1 - crossingIntensity * 0.66;
        const copyBlur = (crossingIntensity * 1.6).toFixed(2);
        heroCopy.style.opacity = copyOpacity.toFixed(3);
        heroCopy.style.filter = `blur(${copyBlur}px)`;

        const fade = smoothstep(0.79, 0.98, Math.max(p, state.targetScroll));
        const stageOpacity = 1 - fade;
        stage.style.opacity = stageOpacity.toFixed(3);
        stage.inert = viewingAbout || stageOpacity <= 0.04;
        const isArchive = duskMix >= 0.5;
        const archiveVisible = duskMix > 0.76 && !stage.inert;
        archivePanel.classList.toggle("visible", archiveVisible);
        archivePanel.inert = !archiveVisible;
        document.body.classList.toggle("is-archive", isArchive);

        if (isArchive !== lastArchiveFlag) {
          lastArchiveFlag = isArchive;
          stage.classList.toggle("is-underwater", isArchive);
          const previousAction = isArchive ? showcaseJumpBtn : showcaseBrowseLink;
          const nextAction = isArchive ? showcaseBrowseLink : showcaseJumpBtn;
          const moveFocus = document.activeElement === previousAction;
          previousAction.hidden = true;
          nextAction.hidden = false;
          if (moveFocus) nextAction.focus({ preventScroll: true });
          if (isArchive) {
            eyebrowText.textContent = "LIVE CAMPUS ARCHIVE · GOLDEN DUSK";
            heroTitle.innerHTML = "Search, match,<br>and reclaim.";
            heroSubtitle.innerHTML = "Browse textbooks, calculators, and stationery turned in across TAR UMT blocks, or submit an ownership claim for admin handover.";
            scrollHintText.textContent = "SCROLL TO ABOUT US";
          } else {
            eyebrowText.textContent = "TAR UMT CAMPUS ARCHIVE";
            heroTitle.innerHTML = "Every missing page<br>finds its owner.";
            heroSubtitle.innerHTML = "Left a textbook in the library, a calculator in DK A, or a pencil case at the café? Report, match, and reclaim your belongings in one place.";
            scrollHintText.textContent = "SCROLL TO OPEN ARCHIVE";
          }
        }
      }

      function resize() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = Math.floor(window.innerWidth * dpr);
        const h = Math.floor(window.innerHeight * dpr);
        if (canvas.width !== w || canvas.height !== h) {
          canvas.width = w;
          canvas.height = h;
        }
        updateCarouselTransforms();
      }
      window.addEventListener("resize", resize);
      resize();

      function lerp(a, b, t) {
        return a + (b - a) * t;
      }

      function smoothstep(e0, e1, x) {
        const t = Math.max(0, Math.min(1, (x - e0) / (e1 - e0)));
        return t * t * (3 - 2 * t);
      }

      function drawCoverPhoto(img, w, h, zoom, shiftX, shiftY) {
        if (!img || !img.complete || !img.naturalWidth) return false;
        const iw = img.naturalWidth;
        const ih = img.naturalHeight;
        const scale = Math.max(w / iw, h / ih) * zoom;
        const dw = iw * scale;
        const dh = ih * scale;
        const dx = (w - dw) * 0.5 + shiftX;
        const dy = (h - dh) * 0.5 + shiftY;
        ctx.drawImage(img, dx, dy, dw, dh);
        return true;
      }

      function drawDayScene(w, h, t, p, mx, my) {
        const zoom = 1.04 + p * 0.06 + Math.sin(t * 0.25) * 0.008;
        const shiftX = (0.5 - mx) * 18;
        const shiftY = (0.5 - my) * 12 - p * 26;

        if (!drawCoverPhoto(imgDay, w, h, zoom, shiftX, shiftY)) {
          ctx.fillStyle = "#bcccd6";
          ctx.fillRect(0, 0, w, h);
        }

        ctx.save();
        for (let i = 0; i < 3; i++) {
          const bx = w * (0.25 + i * 0.24) + Math.sin(t * 0.35 + i * 1.4) * 32;
          const beam = ctx.createLinearGradient(bx, 0, bx + w * 0.18, h * 0.85);
          beam.addColorStop(0, "rgba(255, 252, 240, 0.16)");
          beam.addColorStop(0.6, "rgba(255, 248, 230, 0.05)");
          beam.addColorStop(1, "rgba(255, 248, 230, 0)");
          ctx.fillStyle = beam;
          ctx.beginPath();
          ctx.moveTo(bx, 0);
          ctx.lineTo(bx + w * 0.12, 0);
          ctx.lineTo(bx + w * 0.34, h);
          ctx.lineTo(bx + w * 0.14, h);
          ctx.closePath();
          ctx.fill();
        }
        ctx.restore();
      }

      function drawLibraryScene(img, fallback, t) {
        const w = canvas.width;
        const h = canvas.height;
        const zoom = 1.045 + Math.sin(t * 0.25) * 0.008;
        const shiftX = (0.5 - state.smoothMouseX) * 22;
        const shiftY = (0.5 - state.smoothMouseY) * 14;

        if (!drawCoverPhoto(img, w, h, zoom, shiftX, shiftY)) {
          ctx.fillStyle = fallback;
          ctx.fillRect(0, 0, w, h);
        }
      }

      function drawWaveReveal(img, fallback, t, mix) {
        const w = canvas.width;
        const h = canvas.height;
        const edgeY = lerp(h * 1.08, -h * 0.08, mix);
        const edge = new Path2D();
        const segments = 36;

        for (let i = 0; i <= segments; i++) {
          const u = i / segments;
          const wave = Math.sin(u * Math.PI * 3 + t * 2) * h * 0.024 +
            Math.cos(u * Math.PI * 6.2 - t * 2.5) * h * 0.010;
          edge.lineTo(u * w, edgeY + wave);
        }

        const mask = new Path2D(edge);
        mask.lineTo(w, h);
        mask.lineTo(0, h);
        mask.closePath();
        ctx.save();
        ctx.clip(mask);
        drawLibraryScene(img, fallback, t);
        ctx.restore();

        ctx.strokeStyle = "rgba(244, 210, 146, 0.28)";
        ctx.lineWidth = Math.max(1, h * 0.0025);
        ctx.stroke(edge);
      }

      function renderScene(t, p) {
        const duskMix = smoothstep(...duskTransition, p);
        const nightMix = smoothstep(...nightTransition, p);
        if (nightMix >= 1 || (reducedMotion.matches && nightMix >= 0.5)) {
          drawLibraryScene(imgNight, "#0b1420", t);
          return;
        }
        if (duskMix >= 1 || (reducedMotion.matches && duskMix >= 0.5)) {
          drawLibraryScene(imgDusk, "#49322b", t);
        } else {
          drawDayScene(canvas.width, canvas.height, t, p, state.smoothMouseX, state.smoothMouseY);
          if (duskMix > 0 && !reducedMotion.matches) {
            drawWaveReveal(imgDusk, "#49322b", t, duskMix);
          }
        }
        if (nightMix > 0 && !reducedMotion.matches) {
          drawWaveReveal(imgNight, "#0b1420", t, nightMix);
        }
      }

      let rafId = null;
      function startAnimation() {
        if (rafId !== null) return;
        state.lastFrame = performance.now();
        rafId = requestAnimationFrame(animate);
      }

      function animate(now) {
        const dt = Math.min(0.05, (now - state.lastFrame) / 1000);
        state.lastFrame = now;
        if (!reducedMotion.matches) state.time += dt;

        if (state.autoPlay) {
          const aboutTop = window.scrollY + aboutSection.getBoundingClientRect().top;
          state.tourScrollY = Math.min(aboutTop, state.tourScrollY + dt * window.innerHeight * 0.55);
          window.scrollTo(0, state.tourScrollY);
          if (state.tourScrollY >= aboutTop) stopAutoPlay();
        }

        if (reducedMotion.matches) {
          state.smoothScroll = state.targetScroll;
          state.smoothMouseX = 0.5;
          state.smoothMouseY = 0.5;
        } else {
          state.smoothScroll += (state.targetScroll - state.smoothScroll) * Math.min(1, dt * 8.5);
          state.smoothMouseX += (state.mouseX - state.smoothMouseX) * Math.min(1, dt * 4.5);
          state.smoothMouseY += (state.mouseY - state.smoothMouseY) * Math.min(1, dt * 4.5);
        }

        if (!state.isDragging && reducedMotion.matches) {
          state.carouselPos = state.carouselTarget;
        } else if (!state.isDragging) {
          const diff = state.carouselTarget - state.carouselPos;
          if (Math.abs(diff) > 0.0008) {
            state.carouselPos += diff * Math.min(1, dt * 10);
          } else {
            state.carouselPos = state.carouselTarget;
          }
        }
        updateCarouselTransforms();

        updateUI(state.smoothScroll);
        renderScene(state.time, state.smoothScroll);

        rafId = requestAnimationFrame(animate);
      }

      window.addEventListener("pagehide", () => {
        stopAutoPlay();
        if (dragPointer !== null) endDrag({ pointerId: dragPointer });
        cancelAnimationFrame(rafId);
        rafId = null;
      });

      function restoreShowcaseScroll(saved) {
        if (saved) {
          setCarouselMode(saved.mode);
          window.scrollTo(0, maxScrollY() * saved.progress / 100);
        }
        syncScroll();
        state.smoothScroll = state.targetScroll;
        updateUI(state.smoothScroll);
        startAnimation();
      }

      window.addEventListener("pageshow", (event) => {
        restoreShowcaseScroll(event.persisted ? window.history.state?.showcase : showcaseReturn);
      });

      loadLiveFoundItems();
      restoreShowcaseScroll(showcaseReturn);
    })();
