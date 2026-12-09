(() => {
  if (!window.DataTransfer || !window.File || !HTMLCanvasElement.prototype.toBlob) return;
  const inputs = [document.querySelector('.found-register-form input#photos'), document.querySelector('.tulfms-lost-form input#photo')].filter(Boolean);
  if (!inputs.length) return;
  const root = document.createElement('div');
  root.className = 'tulfms-crop-overlay';
  root.hidden = true;
  root.innerHTML = `<section class="tulfms-crop-dialog" role="dialog" aria-modal="true" aria-labelledby="crop-title"><div class="tulfms-crop-head"><div><h2 id="crop-title">Adjust your photo</h2><p class="tulfms-crop-step"></p></div><button type="button" class="tulfms-crop-close" aria-label="Close photo editor">×</button></div><p class="tulfms-crop-help">Drag the photo and adjust the zoom to choose what appears in the square.</p><canvas class="tulfms-crop-canvas" width="360" height="360" tabindex="0" aria-label="Photo crop preview, use arrow keys to move"></canvas><label class="tulfms-crop-zoom">Zoom <input type="range" min="1" max="3" step="0.01" value="1"></label><p class="tulfms-crop-error" role="alert" hidden></p><div class="tulfms-crop-actions"><button type="button" class="tulfms-crop-original">Use originals</button><button type="button" class="tulfms-crop-save">Use this crop</button></div></section>`;
  document.body.append(root);
  const canvas = root.querySelector('canvas'), ctx = canvas.getContext('2d');
  const slider = root.querySelector('input[type=range]'), step = root.querySelector('.tulfms-crop-step');
  const save = root.querySelector('.tulfms-crop-save'), error = root.querySelector('.tulfms-crop-error');
  let input, files, output, index, img, url, cx, cy, zoom, dragging, processing = false, updating = false;
  const release = () => { if (url) URL.revokeObjectURL(url); url = null; };
  const close = () => { if (processing) return; root.hidden = true; release(); input?.focus({preventScroll:true}); };
  const geometry = () => {
    const side = Math.min(img.naturalWidth, img.naturalHeight) / zoom;
    cx = Math.max(side / 2, Math.min(img.naturalWidth - side / 2, cx));
    cy = Math.max(side / 2, Math.min(img.naturalHeight - side / 2, cy));
    return { side, x: cx - side / 2, y: cy - side / 2 };
  };
  const render = () => { if (!img) return; const g=geometry(); ctx.clearRect(0,0,360,360); ctx.drawImage(img,g.x,g.y,g.side,g.side,0,0,360,360); };
  const load = () => {
    release(); error.hidden = true; slider.value = '1'; zoom = 1;
    step.textContent = files.length > 1 ? `Photo ${index + 1} of ${files.length} · ${files[index].name}` : files[index].name;
    save.textContent = index + 1 < files.length ? 'Crop next photo' : 'Use this crop';
    img = new Image(); url = URL.createObjectURL(files[index]);
    img.onload = () => { cx = img.naturalWidth / 2; cy = img.naturalHeight / 2; render(); };
    img.onerror = () => { error.textContent = 'This photo could not be opened. You can use the original or select another image.'; error.hidden = false; save.disabled = true; };
    save.disabled = false; img.src = url;
  };
  inputs.forEach((field) => {
    field.addEventListener('change', (event) => {
      if (updating || event.tulfmsRemove || !field.files?.length) return;
      const selected = Array.from(field.files), max = field.multiple ? 5 : 1, limit = field.multiple ? 4194304 : 2097152;
      const previous = field._cropNotice;
      if (previous) { previous.remove(); field._cropNotice = null; }
      if (selected.length > max || selected.some(f => !['image/jpeg','image/png','image/webp'].includes(f.type) || f.size > 20971520)) {
        const notice = document.createElement('span');
        notice.className = 'tulfms-inline-validation'; notice.setAttribute('role', 'alert');
        notice.textContent = `Choose up to ${max} JPG, PNG or WebP photo${max > 1 ? 's' : ''}, each no larger than 20 MB.`;
        (field.closest('.tulfms-upload-zone, .upload-area') || field).after(notice);
        field._cropNotice = notice;
        field.setCustomValidity(notice.textContent);
        return;
      }
      field.setCustomValidity('');
      input = field; files = selected; output = []; index = 0; root.hidden = false; load(); slider.focus({preventScroll:true});
    });
    field.form?.addEventListener('submit', (event) => { if (!root.hidden && input === field) { event.preventDefault(); event.stopImmediatePropagation(); save.focus(); } }, true);
  });
  slider.addEventListener('input', () => { zoom = Number(slider.value); render(); });
  canvas.addEventListener('keydown', (event) => {
    if (!img || !['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key)) return;
    event.preventDefault(); const delta = Math.min(img.naturalWidth,img.naturalHeight) / zoom * .025;
    if (event.key === 'ArrowLeft') cx -= delta; if (event.key === 'ArrowRight') cx += delta;
    if (event.key === 'ArrowUp') cy -= delta; if (event.key === 'ArrowDown') cy += delta; render();
  });
  canvas.addEventListener('pointerdown', (event) => { if (!img?.complete) return; dragging = {x:event.clientX,y:event.clientY}; canvas.setPointerCapture(event.pointerId); });
  canvas.addEventListener('pointermove', (event) => {
    if (!dragging || !img) return;
    const side = Math.min(img.naturalWidth,img.naturalHeight) / zoom, size = canvas.getBoundingClientRect().width;
    cx -= (event.clientX-dragging.x)*side/size; cy -= (event.clientY-dragging.y)*side/size;
    dragging = {x:event.clientX,y:event.clientY}; render();
  });
  canvas.addEventListener('pointerup', () => { dragging = null; });
  canvas.addEventListener('pointercancel', () => { dragging = null; });
  root.querySelector('.tulfms-crop-original').addEventListener('click', () => {
    const limit = input.multiple ? 4194304 : 2097152;
    if (files.some(file => file.size > limit)) {
      error.textContent = `The original photo exceeds the ${input.multiple ? 4 : 2} MB upload limit. Crop it to reduce its size, or choose a smaller photo.`;
      error.hidden = false;
      return;
    }
    close();
  });
  root.querySelector('.tulfms-crop-close').addEventListener('click', () => {
    if (files.some(file => file.size > (input.multiple ? 4194304 : 2097152))) {
      input.value = '';
      updating = true; input.dispatchEvent(new Event('change', {bubbles:true})); updating = false;
    }
    close();
  });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && !root.hidden && !processing) root.querySelector('.tulfms-crop-close').click(); });
  save.addEventListener('click', async () => {
    if (!img?.naturalWidth || processing) return;
    processing = true; save.disabled = true; error.hidden = true;
    const g = geometry(), result = document.createElement('canvas'); result.width=1200; result.height=1200;
    result.getContext('2d').drawImage(img,g.x,g.y,g.side,g.side,0,0,1200,1200);
    const limit = input.multiple ? 4194304 : 2097152;
    let blob = null;
    for (const quality of [0.88,0.76,0.62,0.48]) {
      blob = await new Promise(resolve => result.toBlob(resolve, 'image/webp', quality));
      if (blob && blob.size <= limit) break;
    }
    if (!blob || blob.size > limit) { error.textContent = 'The cropped photo is too large. Please use a smaller image.'; error.hidden = false; processing=false; save.disabled=false; return; }
    output.push(new File([blob], files[index].name.replace(/\.[^.]+$/, '') + '.webp', {type:'image/webp', lastModified:Date.now()}));
    processing=false; save.disabled=false;
    if (++index < files.length) { load(); return; }
    const transfer = new DataTransfer(); output.forEach(file => transfer.items.add(file));
    updating=true; input.files=transfer.files; input.dispatchEvent(new Event('change',{bubbles:true})); updating=false; close();
  });
})();