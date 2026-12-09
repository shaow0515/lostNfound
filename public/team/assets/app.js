// Generated educational scaffold. Contributor: ChatGPT; student author to review.
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});
const fileInput = document.querySelector('#photo');
const preview = document.querySelector('#photo-preview');
const selectedPhoto = document.querySelector('#selected-photo');
const removeSelectedPhoto = document.querySelector('#remove-selected-photo');
let previewUrl;
if (fileInput && preview) {
  fileInput.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    const file = fileInput.files[0];
    preview.hidden = true;
    if (selectedPhoto) selectedPhoto.hidden = true;
    if (file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 2097152) {
      previewUrl = URL.createObjectURL(file);
      preview.src = previewUrl;
      preview.hidden = false;
      if (selectedPhoto) selectedPhoto.hidden = false;
    }
  });
}

if (fileInput && removeSelectedPhoto) {
  removeSelectedPhoto.addEventListener('click', () => {
    fileInput.value = '';
    fileInput.setCustomValidity('');
    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    document.querySelector('#report-photo-label')?.focus();
  });
}
const accountTypeButton = document.querySelector('#signin_role_view');
if (accountTypeButton && accountTypeButton.classList.contains('account-type-button')) {
  accountTypeButton.addEventListener('click', () => {
    const isAdmin = accountTypeButton.getAttribute('aria-pressed') === 'true';
    accountTypeButton.setAttribute('aria-pressed', String(!isAdmin));
    document.querySelector('#account-type-value').textContent = isAdmin ? 'Student' : 'Admin';
  });
}

const upload = fileInput?.closest('.tulfms-upload-zone');
if (upload && typeof DataTransfer === 'function') {
  upload.addEventListener('dragover', (event) => {
    if (!event.dataTransfer.types.includes('Files')) return;
    event.preventDefault();
    upload.classList.add('is-dragging');
  });
  upload.addEventListener('dragleave', (event) => {
    if (!upload.contains(event.relatedTarget)) upload.classList.remove('is-dragging');
  });
  upload.addEventListener('drop', (event) => {
    event.preventDefault();
    upload.classList.remove('is-dragging');
    const file = event.dataTransfer.files[0];
    if (!file) return;
    const files = new DataTransfer();
    files.items.add(file);
    fileInput.files = files.files;
    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
  });
}
