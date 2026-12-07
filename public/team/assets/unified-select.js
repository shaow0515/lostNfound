(() => {
  let active = null;
  const close = (focus = false) => {
    if (!active) return;
    const { menu, trigger } = active;
    menu.remove();
    trigger.setAttribute('aria-expanded', 'false');
    active = null;
    if (focus) trigger.focus({ preventScroll: true });
  };
  const open = (select, trigger) => {
    if (active?.trigger === trigger) { close(); return; }
    close();
    const menu = document.createElement('div');
    menu.className = 'tulfms-select-menu';
    menu.setAttribute('role', 'listbox');
    const label = select.getAttribute('aria-label') || select.labels?.[0]?.textContent.trim() || 'Options';
    menu.setAttribute('aria-label', label);
    Array.from(select.options).forEach((option) => {
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'tulfms-select-option';
      item.textContent = option.textContent;
      item.disabled = option.disabled || option.parentElement.disabled;
      item.setAttribute('role', 'option');
      item.setAttribute('aria-selected', String(option.selected));
      item.addEventListener('click', () => {
        select.value = option.value;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        close(true);
      });
      menu.append(item);
    });
    document.body.append(menu);
    const rect = trigger.getBoundingClientRect();
    const height = Math.min(menu.scrollHeight, 260);
    const top = innerHeight - rect.bottom < height + 10 && rect.top > height + 10 ? rect.top - height - 6 : rect.bottom + 6;
    menu.style.left = `${Math.max(8, Math.min(rect.left, innerWidth - rect.width - 8))}px`;
    menu.style.top = `${Math.max(8, top)}px`;
    menu.style.width = `${rect.width}px`;
    trigger.setAttribute('aria-expanded', 'true');
    active = { menu, trigger };
    (menu.querySelector('[aria-selected="true"]:not(:disabled)') || menu.querySelector('button:not(:disabled)'))?.focus({ preventScroll: true });
  };
  document.querySelectorAll('select:not([multiple])').forEach((select) => {
    if (select.closest('.found-register-form') || select.matches('.tulfms-lost-sidebar select[name=category]') || select.size > 1) return;
    const wrap = document.createElement('span');
    wrap.className = 'tulfms-select-wrap';
    select.before(wrap);
    wrap.append(select);
    select.classList.add('tulfms-select-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'tulfms-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    const label = select.getAttribute('aria-label') || select.labels?.[0]?.textContent.trim();
    if (label) trigger.setAttribute('aria-label', label);
    wrap.append(trigger);
    const sync = () => { trigger.textContent = select.selectedOptions[0]?.textContent || ''; trigger.disabled = select.disabled; };
    select.addEventListener('change', sync);
    select.addEventListener('invalid', () => trigger.focus());
    select.form?.addEventListener('reset', () => setTimeout(sync));
    trigger.addEventListener('click', () => open(select, trigger));
    trigger.addEventListener('keydown', (event) => {
      if (['ArrowDown', 'ArrowUp'].includes(event.key)) { event.preventDefault(); open(select, trigger); }
    });
    sync();
  });
  document.addEventListener('click', (event) => { if (active && !active.menu.contains(event.target) && !active.trigger.contains(event.target)) close(); });
  document.addEventListener('keydown', (event) => {
    if (!active) return;
    if (event.key === 'Escape') { event.preventDefault(); close(true); return; }
    if (event.key === 'Tab') { close(); return; }
    if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
      event.preventDefault();
      const buttons = Array.from(active.menu.querySelectorAll('button:not(:disabled)'));
      const index = buttons.indexOf(document.activeElement);
      const next = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : -1) + buttons.length) % buttons.length;
      buttons[next]?.focus({ preventScroll: true });
    }
  });
  document.addEventListener('wheel', (event) => { if (active && !active.menu.contains(event.target)) close(); }, { passive: true });
  document.addEventListener('touchmove', (event) => { if (active && !active.menu.contains(event.target)) close(); }, { passive: true });
  window.addEventListener('resize', () => close());
})();