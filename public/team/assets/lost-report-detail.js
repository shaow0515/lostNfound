(function () {
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('[data-lrd-reveal]').forEach((el, idx) => {
    window.setTimeout(() => el.classList.add('is-visible'), prefersReduced ? 0 : 60 + idx * 95);
  });

  // One-click Copy Reference
  document.querySelectorAll('[data-lrd-copy]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const ref = btn.getAttribute('data-lrd-copy') || '';
      const text = ref + ' · ' + window.location.href;
      const label = btn.querySelector('[data-lrd-copy-label]');
      const orig = label ? label.textContent : '';
      const done = () => {
        btn.classList.add('is-copied');
        if (label) label.textContent = 'Copied!';
        window.setTimeout(() => {
          btn.classList.remove('is-copied');
          if (label) label.textContent = orig;
        }, 1800);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(() => {
          const ta = document.createElement('textarea');
          ta.value = text;
          document.body.appendChild(ta);
          ta.select();
          document.execCommand('copy');
          document.body.removeChild(ta);
          done();
        });
      } else {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        done();
      }
    });
  });

  // Glass Confirmation Modal for Withdraw Form
  const wForm = document.getElementById('lrdWithdrawForm');
  const modal = document.getElementById('lrdConfirmModal');
  const modalReason = document.getElementById('lrdModalReasonText');
  const modalConfirm = document.getElementById('lrdModalConfirmBtn');
  let allowSubmit = false;

  if (wForm && modal && modalConfirm) {
    wForm.addEventListener('submit', (e) => {
      if (allowSubmit) return;
      e.preventDefault();
      const reasonEl = wForm.querySelector('textarea[name="reason"]');
      if (reasonEl && !reasonEl.checkValidity()) {
        reasonEl.focus();
        return;
      }
      if (modalReason && reasonEl) modalReason.textContent = reasonEl.value.trim();
      modal.hidden = false;
      requestAnimationFrame(() => modal.classList.add('is-open'));
    });

    const closeModal = () => {
      modal.classList.remove('is-open');
      window.setTimeout(() => { modal.hidden = true; }, 200);
    };

    modal.querySelectorAll('[data-lrd-modal-cancel]').forEach((el) => el.addEventListener('click', closeModal));
    modalConfirm.addEventListener('click', () => {
      if (allowSubmit) return;
      allowSubmit = true;
      modalConfirm.disabled = true;
      wForm.submit();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
  }

  // Lightbox
  const lightbox = document.getElementById('lrdLightbox');
  const lbImg = document.getElementById('lrdLightboxImg');
  const lbCap = document.getElementById('lrdLightboxCaption');
  if (lightbox && lbImg) {
    document.querySelectorAll('[data-lrd-zoom]').forEach((btn) => {
      btn.addEventListener('click', () => {
        lbImg.src = btn.getAttribute('data-lrd-zoom') || '';
        lbImg.alt = btn.getAttribute('data-lrd-caption') || 'Item photograph';
        if (lbCap) lbCap.textContent = btn.getAttribute('data-lrd-caption') || '';
        lightbox.hidden = false;
        requestAnimationFrame(() => lightbox.classList.add('is-open'));
      });
    });

    const closeLightbox = () => {
      lightbox.classList.remove('is-open');
      window.setTimeout(() => { lightbox.hidden = true; }, 200);
    };

    lightbox.querySelectorAll('[data-lrd-close]').forEach((el) => el.addEventListener('click', closeLightbox));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !lightbox.hidden) closeLightbox();
    });
  }
})();