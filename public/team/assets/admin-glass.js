(function () {
  const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('[data-glass-reveal]').forEach((el, index) => {
    el.style.animationDelay = reduced ? '0ms' : `${Math.min(index * 80, 400)}ms`;
    el.querySelectorAll('[data-bar-width]').forEach((bar) => {
      bar.style.width = `${Math.max(0, Math.min(100, Number(bar.dataset.barWidth) || 0))}%`;
    });
  });
  document.querySelectorAll('.admin-glass-page [data-countup]').forEach((el) => {
    const target = Number(el.dataset.countup) || 0;
    if (reduced || target <= 0) return;
    const start = performance.now();
    function tick(now) {
      const progress = Math.min(1, (now - start) / 760);
      el.textContent = String(Math.round(target * (1 - Math.pow(2, -10 * progress))));
      if (progress < 1) requestAnimationFrame(tick);
      else el.textContent = String(target);
    }
    requestAnimationFrame(tick);
  });
})();