(function () {
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const cards = document.querySelectorAll('[data-tilt-card]');

  function animateCardMetrics(card, duration) {
    const countEls = Array.from(card.querySelectorAll('[data-countup]')).map((el) => ({
      el,
      target: Number(el.getAttribute('data-countup') || 0),
      suffix: el.getAttribute('data-suffix') || ''
    }));

    const sparks = Array.from(card.querySelectorAll('[data-sparkline]')).map((box) => {
      const line = box.querySelector('.spark-line');
      const dot = box.querySelector('.spark-dot');
      const clipRect = box.querySelector('.spark-clip-rect');
      const len = line ? line.getTotalLength() : 0;
      if (line && len > 0) {
        line.style.strokeDasharray = String(len);
        line.style.strokeDashoffset = String(len);
      }
      return { line, dot, clipRect, len };
    });

    if (prefersReduced || duration <= 0) {
      countEls.forEach(({ el, target, suffix }) => { el.textContent = target + suffix; });
      sparks.forEach(({ line, dot, clipRect, len }) => {
        if (!line || len <= 0) return;
        line.style.strokeDashoffset = '0';
        const endPt = line.getPointAtLength(len);
        if (dot) { dot.setAttribute('cx', endPt.x.toFixed(1)); dot.setAttribute('cy', endPt.y.toFixed(1)); }
        if (clipRect) clipRect.setAttribute('width', String(endPt.x + 2));
      });
      return;
    }

    const start = performance.now();
    function tick(now) {
      const raw = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - raw, 3);

      countEls.forEach(({ el, target, suffix }) => {
        el.textContent = Math.round(target * eased) + suffix;
      });

      sparks.forEach(({ line, dot, clipRect, len }) => {
        if (!line || len <= 0) return;
        const drawn = len * eased;
        line.style.strokeDashoffset = (len - drawn).toFixed(2);
        const pt = line.getPointAtLength(drawn);
        if (dot) {
          dot.setAttribute('cx', pt.x.toFixed(1));
          dot.setAttribute('cy', pt.y.toFixed(1));
        }
        if (clipRect) {
          clipRect.setAttribute('width', (pt.x + 1).toFixed(1));
        }
      });

      if (raw < 1) {
        requestAnimationFrame(tick);
      } else {
        countEls.forEach(({ el, target, suffix }) => { el.textContent = target + suffix; });
      }
    }
    requestAnimationFrame(tick);
  }


  cards.forEach((card, index) => {
    const delay = prefersReduced ? 0 : 90 + index * 130;
    window.setTimeout(() => {
      card.classList.add('is-visible');
      animateCardMetrics(card, 950);
    }, delay);

    if (prefersReduced) return;

    const maxTilt = card.classList.contains('bento-hero') ? 5.5 : 8;

    card.addEventListener('pointermove', (event) => {
      if (event.pointerType === 'touch') return;
      const rect = card.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width;
      const y = (event.clientY - rect.top) / rect.height;
      const rotateY = (x - 0.5) * (maxTilt * 2);
      const rotateX = (0.5 - y) * (maxTilt * 2);

      card.style.setProperty('--rx', rotateX.toFixed(2) + 'deg');
      card.style.setProperty('--ry', rotateY.toFixed(2) + 'deg');
      card.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
      card.style.setProperty('--my', (y * 100).toFixed(1) + '%');
      card.classList.add('is-tilting');
    });

    card.addEventListener('pointerleave', () => {
      card.classList.remove('is-tilting');
      card.style.setProperty('--rx', '0deg');
      card.style.setProperty('--ry', '0deg');
    });
  });
})();