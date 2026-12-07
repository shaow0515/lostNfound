(function () {
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const cards = document.querySelectorAll('[data-tilt-card]');
  const meter = document.querySelector('[data-active-percent]');
  if (meter) meter.style.width = meter.dataset.activePercent + '%';

  cards.forEach((card, index) => {
    const delay = prefersReduced ? 0 : 90 + index * 130;
    window.setTimeout(() => {
      card.classList.add('is-visible');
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