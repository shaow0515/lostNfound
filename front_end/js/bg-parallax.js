(function () {
  const layer = document.querySelector(".tulfms-bg-layer");
  if (!layer || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  let tx = 0;
  let ty = 0;
  let sx = 0;
  let sy = 0;
  let t = 0;
  let last = performance.now();
  window.addEventListener("pointermove", (e) => {
    tx = (e.clientX / Math.max(1, window.innerWidth) - 0.5) * 2;
    ty = (e.clientY / Math.max(1, window.innerHeight) - 0.5) * 2;
  }, { passive: true });
  window.addEventListener("pointerleave", () => {
    tx = 0;
    ty = 0;
  });
  function tick(now) {
    const dt = Math.min(0.05, (now - last) / 1000);
    last = now;
    t += dt;
    sx += (tx - sx) * Math.min(1, dt * 5.2);
    sy += (ty - sy) * Math.min(1, dt * 5.2);
    const ox = -sx * 22 + Math.sin(t * 0.55) * 8;
    const oy = -sy * 14 + Math.cos(t * 0.42) * 5;
    layer.style.transform = `translate3d(${ox.toFixed(2)}px, ${oy.toFixed(2)}px, 0) scale(1.09)`;
    requestAnimationFrame(tick);
  }
  requestAnimationFrame(tick);
})();

(function () {
  const pass = document.getElementById("tiltPass");
  if (!pass || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  pass.addEventListener("pointermove", (e) => {
    const r = pass.getBoundingClientRect();
    const px = (e.clientX - r.left) / r.width - 0.5;
    const py = (e.clientY - r.top) / r.height - 0.5;
    pass.style.transform = `rotateY(${(px * 12).toFixed(2)}deg) rotateX(${(-py * 10).toFixed(2)}deg)`;
  });
  pass.addEventListener("pointerleave", () => {
    pass.style.transform = "rotateY(0deg) rotateX(0deg)";
  });
})();

(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const cards = document.querySelectorAll('.tulfms-found-card');
  cards.forEach((card) => {
    card.addEventListener('pointermove', (event) => {
      if (event.pointerType !== 'mouse') return;
      const bounds = card.getBoundingClientRect();
      const x = (event.clientX - bounds.left) / bounds.width - 0.5;
      const y = (event.clientY - bounds.top) / bounds.height - 0.5;
      card.style.transform = 'perspective(750px) rotateY(' + x * 20 +
        'deg) rotateX(' + -y * 16 + 'deg) translateY(-7px)';
    });
    card.addEventListener('pointerleave', () => card.style.removeProperty('transform'));
  });
})();
