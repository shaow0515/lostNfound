// Generated educational scaffold. Contributor: ChatGPT; student author to review.
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});
const fileInput = document.querySelector('#photo');
const preview = document.querySelector('#photo-preview');
let previewUrl;
if (fileInput && preview) {
  fileInput.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    const file = fileInput.files[0];
    preview.hidden = true;
    if (file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 2097152) {
      previewUrl = URL.createObjectURL(file);
      preview.src = previewUrl;
      preview.hidden = false;
    }
  });
}
