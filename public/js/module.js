/* Module owner: Ng Shao Wei. Progressive enhancement; forms work without JavaScript. */
document.querySelectorAll('[data-save-form]').forEach(function (form) {
    const button = form.querySelector('[data-save-button]');
    if (button) button.dataset.originalLabel = button.textContent;
    form.addEventListener('submit', function () {
        const button = form.querySelector('[data-save-button]');
        const status = form.querySelector('.save-status');
        if (button) {
            button.disabled = true;
            button.textContent = 'Saving…';
        }
        if (status)
            status.textContent = 'Saving your record. Please wait.';
    });
});
const photoInput = document.getElementById('photos');
const preview = document.getElementById('photo-preview');
let previewUrls = [];
if (photoInput && preview) {
    photoInput.addEventListener('change', function () {
        previewUrls.forEach(function (url) {
            URL.revokeObjectURL(url);
        });
        previewUrls = [];
        preview.replaceChildren();
        const files = Array.from(photoInput.files);
        if (
            files.length > 5 ||
            files.some(function (file) {
                return (
                    file.size > 4194304 ||
                    !['image/jpeg', 'image/png', 'image/webp'].includes(
                        file.type,
                    )
                );
            })
        ) {
            photoInput.setCustomValidity(
                'Choose at most 5 JPG, PNG or WebP photos, each no larger than 4 MB.',
            );
            preview.textContent = photoInput.validationMessage;
            preview.setAttribute('role', 'alert');
            return;
        }
        photoInput.setCustomValidity('');
        files.forEach(function (file) {
            const figure = document.createElement('figure');
            const img = document.createElement('img');
            const caption = document.createElement('figcaption');
            const url = URL.createObjectURL(file);
            previewUrls.push(url);
            img.src = url;
            img.alt = 'Selected photo: ' + file.name;
            caption.textContent = file.name;
            const imageWrap = document.createElement('div');
            imageWrap.className = 'tulfms-upload-image-wrap';
            imageWrap.append(img);
            if (typeof DataTransfer === 'function') {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'tulfms-upload-remove';
                remove.setAttribute('aria-label', 'Remove selected photo ' + file.name);
                remove.textContent = '×';
                remove.addEventListener('click', function () {
                    const updated = new DataTransfer();
                    Array.from(photoInput.files).forEach(function (selected, index) {
                        if (index !== files.indexOf(file)) updated.items.add(selected);
                    });
                    photoInput.files = updated.files;
                    const event = new Event('change', { bubbles: true });
                    event.tulfmsRemove = true;
                    photoInput.dispatchEvent(event);
                });
                imageWrap.append(remove);
            }
            figure.append(imageWrap, caption);
            preview.append(figure);
        });
    });
}
window.addEventListener('pageshow', function () {
    document
        .querySelectorAll('[data-save-button]')
        .forEach(function (button) {
            button.disabled = false;
            if (button.dataset.originalLabel)
                button.textContent = button.dataset.originalLabel;
        });
    document
        .querySelectorAll('.save-status')
        .forEach(function (status) {
            status.textContent = '';
        });
});

document.querySelectorAll('.tulfms-existing-image').forEach(function (wrap) {
    const button = wrap.querySelector('.tulfms-upload-remove');
    const checkbox = wrap.parentElement.querySelector('input[name="remove_photos[]"]');
    if (!button || !checkbox) return;
    const sync = function () {
        wrap.classList.toggle('is-marked-for-removal', checkbox.checked);
        button.setAttribute('aria-pressed', String(checkbox.checked));
        button.setAttribute('aria-label', checkbox.checked ? 'Undo photo removal' : 'Mark saved photo for removal');
        button.title = checkbox.checked ? 'Undo photo removal' : 'Remove photo when changes are saved';
    };
    button.addEventListener('click', function () { checkbox.checked = !checkbox.checked; checkbox.dispatchEvent(new Event('change', {bubbles:true})); });
    checkbox.addEventListener('change', sync);
    sync();
});