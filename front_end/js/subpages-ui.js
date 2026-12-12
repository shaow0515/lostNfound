(() => {
  const filters = document.querySelector('[data-match-filters]');
  if (filters) {
    filters.addEventListener('change', () => filters.requestSubmit());
    filters.querySelector('button[type="submit"]').hidden = true;
  }

  const report = document.querySelector('[data-report-preview]');
  if (report) {
    const form = report.querySelector('.tulfms-lost-form');
    const fields = form.elements;
    const set = (id, value) => { report.querySelector('#' + id).textContent = value; };
    const dateFormat = new Intl.DateTimeFormat('en-GB', {
      day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC'
    });
    function updatePreview() {
      const description = fields.description.value.trim();
      set('report-description-count', Array.from(fields.description.value).length + ' / 2000');
      set('report-preview-title', fields.title.value.trim() || 'Black laptop sleeve');
      set('report-preview-location', fields.location.value.trim() || 'Main library, level 2');
      set('report-preview-category', fields.category.selectedOptions[0].textContent.trim());
      set('report-preview-date', fields.lost_date.value ? dateFormat.format(new Date(fields.lost_date.value)) : '');
      set('report-preview-description', description.length > 180 ? description.slice(0, 180) + '…' :
        description || 'Colour, brand, size and any identifying features will appear on the details page.');
      set('report-photo-label', fields.photo.files[0]?.name || 'Click to upload or drop a photograph');
    }
    form.addEventListener('input', updatePreview);
    form.addEventListener('change', updatePreview);
    updatePreview();

    if (fields.submission_key) {
      const submitButton = form.querySelector('button[type="submit"]');
      form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (submitButton.disabled) {
          event.preventDefault();
          return;
        }
        submitButton.disabled = true;
      });
      window.addEventListener('pageshow', () => { submitButton.disabled = false; });
    }
  }

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const useMouse = window.matchMedia('(hover: hover) and (pointer: fine)');
  if (!reduceMotion.matches && useMouse.matches) {
    document.querySelectorAll('[data-magnetic-btn]').forEach(button => {
      button.addEventListener('pointermove', event => {
        if (event.pointerType !== 'mouse' || reduceMotion.matches) return;
        const bounds = button.parentElement.getBoundingClientRect();
        const offsetX = Math.max(-6, Math.min(6, (event.clientX - bounds.left - bounds.width / 2) * 0.06));
        const offsetY = Math.max(-8, Math.min(8, (event.clientY - bounds.top - bounds.height / 2) * 0.3));
        button.style.transform = 'translate(' + offsetX + 'px, ' + offsetY + 'px)';
      });
      button.addEventListener('pointerleave', () => button.style.removeProperty('transform'));
    });
  }
})();
