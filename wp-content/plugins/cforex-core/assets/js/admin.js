(() => {
  'use strict';
  document.addEventListener('click', (event) => {
    const selectImage = event.target.closest('[data-cforex-select-hero-image]');
    const resetImage = event.target.closest('[data-cforex-reset-hero-image]');
    const imageInput = document.getElementById('cforex-hero-image-id');
    const imagePreview = document.getElementById('cforex-hero-image-preview');
    if (selectImage) {
      event.preventDefault();
      if (!window.wp || !wp.media || !imageInput || !imagePreview) return;
      const frame = wp.media({
        title: 'انتخاب تصویر بخش هرو',
        button: { text: 'استفاده از این تصویر' },
        library: { type: 'image' },
        multiple: false
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        if (!attachment || !attachment.id || !attachment.url) return;
        imageInput.value = String(attachment.id);
        imagePreview.src = attachment.sizes && attachment.sizes.large ? attachment.sizes.large.url : attachment.url;
      });
      frame.open();
      return;
    }
    if (resetImage) {
      event.preventDefault();
      if (!imageInput || !imagePreview) return;
      imageInput.value = '0';
      imagePreview.src = imagePreview.getAttribute('data-cforex-default-src') || '';
      return;
    }
  });

  // The selected square brand image is shared by the public wordmark and favicon.
  document.addEventListener('click', (event) => {
    const selectBrand = event.target.closest('[data-cforex-select-brand-image]');
    const resetBrand = event.target.closest('[data-cforex-reset-brand-image]');
    const brandInput = document.getElementById('cforex-brand-image-id');
    const brandPreview = document.getElementById('cforex-brand-image-preview');

    if (selectBrand) {
      event.preventDefault();
      if (!window.wp || !wp.media || !brandInput || !brandPreview) return;

      const frame = wp.media({
        title: 'انتخاب نشان مربعی CFOREX',
        button: { text: 'استفاده از این نشان' },
        library: { type: 'image' },
        multiple: false
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        if (!attachment || !attachment.id || !attachment.url) return;
        brandInput.value = String(attachment.id);
        brandPreview.src = attachment.sizes && attachment.sizes.large
          ? attachment.sizes.large.url
          : attachment.url;
      });
      frame.open();
      return;
    }

    if (resetBrand) {
      event.preventDefault();
      if (!brandInput || !brandPreview) return;
      brandInput.value = '0';
      brandPreview.src = brandPreview.getAttribute('data-cforex-default-src') || '';
    }
  });

  document.addEventListener('click', (event) => {
    const selectZip = event.target.closest('[data-cforex-select-product-zip]');
    const clearZip = event.target.closest('[data-cforex-clear-product-zip]');
    const zipUrl = document.getElementById('cforex-product-file-url');
    const zipName = document.getElementById('cforex-product-file-name');
    const zipAttachment = document.getElementById('cforex-product-file-attachment-id');
    if (selectZip) {
      event.preventDefault();
      if (!window.wp || !wp.media || !zipUrl || !zipAttachment) return;
      const frame = wp.media({
        title: 'انتخاب یا بارگذاری فایل ZIP نهایی CFOREX',
        button: { text: 'انتخاب این فایل' },
        multiple: false
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        if (!attachment || !attachment.id || !attachment.url) return;
        zipUrl.value = attachment.url;
        zipAttachment.value = String(attachment.id);
        if (zipName) zipName.value = attachment.title || attachment.filename || 'CFOREX-Atlas.zip';
      });
      frame.open();
      return;
    }
    if (clearZip) {
      event.preventDefault();
      if (zipUrl) zipUrl.value = '';
      if (zipName) zipName.value = '';
      if (zipAttachment) zipAttachment.value = '0';
    }
  });

  document.addEventListener('input', (event) => {
    if (event.target && event.target.id === 'cforex-product-file-url') {
      const attachment = document.getElementById('cforex-product-file-attachment-id');
      if (attachment) attachment.value = '0';
    }
  });

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-cforex-copy]');
    if (!button) return;
    const value = button.getAttribute('data-cforex-copy') || '';
    try {
      await navigator.clipboard.writeText(value);
      const original = button.textContent;
      button.textContent = 'کپی شد';
      window.setTimeout(() => { button.textContent = original; }, 1400);
    } catch (error) {
      button.textContent = 'کپی انجام نشد';
    }
  });
})();
