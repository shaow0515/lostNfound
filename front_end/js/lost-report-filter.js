document.addEventListener('DOMContentLoaded', () => {
  const select = document.querySelector('.tulfms-lost-sidebar select[name="category"]');
  if (!select) return;

  const menu = document.createElement('details');
  menu.className = 'lost-category-menu';
  const label = document.createElement('summary');
  label.setAttribute('aria-label', 'Category');
  const options = document.createElement('div');
  options.className = 'lost-category-options';

  function update() {
    label.textContent = select.selectedOptions[0].textContent;
    options.querySelectorAll('button').forEach((button) => {
      button.setAttribute('aria-pressed', String(button.dataset.value === select.value));
    });
  }

  Array.from(select.options).forEach((option) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = option.textContent;
    button.dataset.value = option.value;
    button.addEventListener('click', () => {
      select.value = option.value;
      select.dispatchEvent(new Event('change', { bubbles: true }));
      update();
      menu.open = false;
      label.focus();
    });
    options.append(button);
  });

  menu.append(label, options);
  select.insertAdjacentElement('afterend', menu);
  select.hidden = true;
  update();
  document.addEventListener('click', (event) => {
    if (!menu.contains(event.target)) menu.open = false;
  });
  menu.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.open) {
      menu.open = false;
      label.focus();
    }
  });
});