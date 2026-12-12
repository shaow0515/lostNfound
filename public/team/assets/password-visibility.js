// Module owner: Lim Zhan Li.
(() => {
  const eye = '<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path data-eye-slash d="m3 3 18 18" hidden/></svg>';
  document.querySelectorAll('input[type="password"]').forEach((input) => {
    if (input.closest('.tulfms-password-field')) return;
    const wrapper = document.createElement('div');
    wrapper.className = 'tulfms-password-field';
    input.before(wrapper);
    wrapper.append(input);
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'tulfms-password-toggle';
    button.innerHTML = eye;
    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('aria-pressed', 'false');
    if (input.id) button.setAttribute('aria-controls', input.id);
    button.title = 'Show password';
    button.addEventListener('click', () => {
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(visible));
      button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
      button.title = visible ? 'Hide password' : 'Show password';
      button.querySelector('[data-eye-slash]').toggleAttribute('hidden', !visible);
    });
    wrapper.append(button);
  });
})();
