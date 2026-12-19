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
