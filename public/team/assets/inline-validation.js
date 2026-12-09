(() => {
  document.querySelectorAll('form').forEach((form) => {
    if (form.hasAttribute('novalidate')) return;
    form.noValidate = true;
    const clear = (field) => {
      const old = field._tulfmsValidation;
      if (old) { old.remove(); field._tulfmsValidation = null; }
      field.removeAttribute('aria-invalid');
    };
    const hint = (field) => {
      if (field.validity.valueMissing) return field.type === 'file' ? 'Please choose a file.' : (field.tagName === 'SELECT' ? 'Please choose an option.' : 'Please fill in this field.');
      if (field.validity.typeMismatch) return field.type === 'email' ? 'Please enter a valid email address.' : 'Please enter a valid value.';
      if (field.validity.tooShort) return `Please enter at least ${field.minLength} characters.`;
      if (field.validity.tooLong) return `Please enter no more than ${field.maxLength} characters.`;
      if (field.validity.rangeOverflow) return 'The value is later or greater than allowed.';
      if (field.validity.rangeUnderflow) return 'The value is earlier or less than allowed.';
      return field.validationMessage || 'Please check this field.';
    };
    form.addEventListener('submit', (event) => {
      let first = null;
      for (const field of form.elements) {
        if (!field.willValidate) continue;
        clear(field);
        if (field.validity.valid) continue;
        event.preventDefault();
        const note = document.createElement('span');
        note.className = 'tulfms-inline-validation';
        note.setAttribute('role', 'alert');
        note.textContent = hint(field);
        const picker = field.closest('.found-picker, .tulfms-select-wrap');
        const upload = field.type === 'file' ? field.closest('.tulfms-upload-zone, .upload-area, .tulfms-dark-upload') : null;
        (upload || picker || field).after(note);
        field._tulfmsValidation = note;
        field.setAttribute('aria-invalid', 'true');
        if (!first) first = field;
      }
      if (first) {
        event.stopImmediatePropagation();
        const picker = first.closest('.found-picker, .tulfms-select-wrap');
        const target = picker?.querySelector('button') || first;
        target.focus();
      }
    }, true);
    form.addEventListener('input', (event) => { if (event.target.willValidate && event.target.validity.valid) clear(event.target); });
    form.addEventListener('change', (event) => { if (event.target.willValidate && event.target.validity.valid) clear(event.target); });
  });
})();