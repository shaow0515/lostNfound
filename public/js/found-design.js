(() => {
  const form = document.querySelector('.found-register-form');
  if (!form) return;

  function closeMenus(except) {
    form.querySelectorAll('.found-picker-menu').forEach(menu => {
      if (menu === except) return;
      menu.hidden = true;
      menu.parentElement.querySelector('[aria-expanded]').setAttribute('aria-expanded', 'false');
    });
  }

  function createPicker(input, className) {
    const wrapper = document.createElement('div');
    wrapper.className = 'found-picker';
    input.before(wrapper);
    wrapper.append(input);
    input.tabIndex = -1;
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = className;
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-label', input.labels[0].textContent);
    const menu = document.createElement('div');
    menu.className = 'found-picker-menu';
    menu.hidden = true;
    wrapper.append(trigger, menu);
    trigger.addEventListener('click', () => {
      const opening = menu.hidden;
      closeMenus(menu);
      menu.hidden = !opening;
      trigger.setAttribute('aria-expanded', String(opening));
      if (opening) menu.querySelector('button:not(:disabled)')?.focus();
    });
    input.addEventListener('invalid', () => {
      trigger.focus();
    });
    return { trigger, menu };
  }

  form.querySelectorAll('select').forEach(select => {
    const { trigger, menu } = createPicker(select, 'found-select-trigger');
    menu.setAttribute('role', 'listbox');
    function update() {
      trigger.textContent = select.selectedOptions[0]?.textContent || '';
      menu.querySelectorAll('button').forEach((button, index) => {
        button.setAttribute('aria-selected', String(index === select.selectedIndex));
      });
    }
    Array.from(select.options).forEach((option, index) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'found-option';
      button.textContent = option.textContent;
      button.disabled = option.disabled;
      button.setAttribute('role', 'option');
      button.addEventListener('click', () => {
        select.selectedIndex = index;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        closeMenus();
        trigger.focus();
      });
      menu.append(button);
    });
    select.addEventListener('change', update);
    update();
  });

  const date = form.querySelector('#found_date');
  if (date && date.type === 'date') {
    const { trigger, menu } = createPicker(date, 'found-date-trigger');
    menu.classList.add('found-calendar');
    const parse = value => {
      const parts = value.split('-').map(Number);
      return parts.length === 3 && parts.every(Number.isFinite)
        ? new Date(parts[0], parts[1] - 1, parts[2]) : new Date();
    };
    const monthStart = value => {
      const day = parse(value);
      return new Date(day.getFullYear(), day.getMonth(), 1);
    };
    const firstMonth = date.min ? monthStart(date.min) : null;
    const lastMonth = date.max ? monthStart(date.max) : null;
    let month = monthStart(date.value || date.max);
    if (firstMonth && month < firstMonth) month = firstMonth;
    if (lastMonth && month > lastMonth) month = lastMonth;
    const formatValue = value => {
      if (!value) return 'Select a date';
      return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(parse(value));
    };
    function render() {
      trigger.replaceChildren(document.createTextNode(formatValue(date.value)));
      const badge = document.createElement('small');
      badge.textContent = 'Pick date';
      trigger.append(badge);
      menu.replaceChildren();
      const header = document.createElement('div');
      header.className = 'found-calendar-head';
      const title = document.createElement('span');
      title.textContent = new Intl.DateTimeFormat('en', { month: 'long', year: 'numeric' }).format(month);
      const prev = document.createElement('button');
      prev.type = 'button';
      prev.textContent = '‹';
      prev.setAttribute('aria-label', 'Previous month');
      const next = document.createElement('button');
      next.type = 'button';
      next.textContent = '›';
      next.setAttribute('aria-label', 'Next month');
      prev.disabled = Boolean(firstMonth && month <= firstMonth);
      next.disabled = Boolean(lastMonth && month >= lastMonth);
      prev.addEventListener('click', () => moveMonth(-1));
      next.addEventListener('click', () => moveMonth(1));
      header.append(prev, title, next);
      const grid = document.createElement('div');
      grid.className = 'found-calendar-grid';
      ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].forEach(day => {
        const label = document.createElement('span');
        label.textContent = day;
        grid.append(label);
      });
      for (let i = 0; i < month.getDay(); i++) grid.append(document.createElement('span'));
      const days = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
      for (let day = 1; day <= days; day++) {
        const iso = [month.getFullYear(), String(month.getMonth() + 1).padStart(2, '0'), String(day).padStart(2, '0')].join('-');
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = day;
        button.disabled = Boolean((date.max && iso > date.max) || (date.min && iso < date.min));
        button.setAttribute('aria-pressed', String(iso === date.value));
        button.setAttribute('aria-label', formatValue(iso));
        button.addEventListener('click', () => {
          date.value = iso;
          date.dispatchEvent(new Event('change', { bubbles: true }));
          closeMenus();
          trigger.focus();
        });
        grid.append(button);
      }
      menu.append(header, grid);
    }
    function moveMonth(offset) {
      month = new Date(month.getFullYear(), month.getMonth() + offset, 1);
      render();
      const label = offset < 0 ? 'Previous month' : 'Next month';
      const control = menu.querySelector('button[aria-label="' + label + '"]:not(:disabled)');
      (control || menu.querySelector('.found-calendar-grid button:not(:disabled)'))?.focus();
    }
    date.addEventListener('change', render);
    render();
  }

  document.addEventListener('click', event => {
    // A month change replaces the clicked button before the event reaches the document.
    if (!event.composedPath().some(element => element.classList?.contains('found-picker'))) {
      closeMenus();
    }
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const open = form.querySelector('.found-picker-menu:not([hidden])');
    if (open) {
      const trigger = open.parentElement.querySelector('[aria-expanded]');
      closeMenus();
      trigger.focus();
    }
  });

  const upload = form.querySelector('.upload-area');
  const photos = form.querySelector('#photos');
  if (upload && photos) {
    ['dragenter', 'dragover'].forEach(type => upload.addEventListener(type, event => event.preventDefault()));
    upload.addEventListener('drop', event => {
      event.preventDefault();
      if (!event.dataTransfer.files.length) return;
      photos.files = event.dataTransfer.files;
      photos.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }
})();
