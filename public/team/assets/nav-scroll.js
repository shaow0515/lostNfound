(() => {
  const header = document.querySelector('body.tulfms-shell .tulfms-header-wrap');
  if (!header) return;
  const update = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
  window.addEventListener('scroll', update, { passive: true });
  update();
})();