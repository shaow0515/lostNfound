(() => {
  const body = document.body;
  const header = body.querySelector(':scope > .tulfms-header-wrap');
  if (!body.classList.contains('tulfms-shell') || !header) return;
  const content = Array.from(body.children).filter((element) =>
    !element.matches('.tulfms-bg-layer, .tulfms-header-wrap, .skip, script, link, style, noscript')
  );
  if (!content.length) return;
  const area = document.createElement('div');
  area.className = 'tulfms-scroll-area';
  area.tabIndex = 0;
  area.setAttribute('aria-label', 'Page content');
  content[0].before(area);
  content.forEach((element) => area.append(element));
  const setHeight = () => body.style.setProperty('--tulfms-nav-height', `${header.offsetHeight}px`);
  setHeight();
  if (window.ResizeObserver) new ResizeObserver(setHeight).observe(header);
  window.addEventListener('resize', setHeight, { passive: true });
  body.classList.add('tulfms-contained-scroll');
})();