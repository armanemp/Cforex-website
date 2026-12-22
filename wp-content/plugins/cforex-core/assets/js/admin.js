(() => {
  'use strict';
  const imagePickers = [
    {
      select: '[data-cforex-select-hero-image]',
      reset: '[data-cforex-reset-hero-image]',
      inputId: 'cforex-hero-image-id',
      previewId: 'cforex-hero-image-preview',
      title: 'انتخاب تصویر بخش هرو',
      button: 'استفاده از این تصویر'
    },
    {
      select: '[data-cforex-select-brand-image]',
      reset: '[data-cforex-reset-brand-image]',
      inputId: 'cforex-brand-image-id',
      previewId: 'cforex-brand-image-preview',
      title: 'انتخاب نشان مربعی CFOREX',
      button: 'استفاده از این نشان',
      validate: (attachment) => {
        const width = Number(attachment.width || 0);
        const height = Number(attachment.height || 0);
        return width >= 512 && height >= 512 && Math.abs(width - height) <= 8;
      }
    }
  ];

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : event.target.parentElement;
    if (!target) return;

    const adminTab = target.closest('[data-cforex-admin-tab]');
    if (adminTab && event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
      try {
        if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual';
        document.documentElement.style.scrollBehavior = 'auto';
        window.scrollTo(0, 0);
      } catch (error) {}
    }

    for (const picker of imagePickers) {
      const selectButton = target.closest(picker.select);
      const resetButton = target.closest(picker.reset);
      const input = document.getElementById(picker.inputId);
      const preview = document.getElementById(picker.previewId);

      if (selectButton) {
        event.preventDefault();
        if (!window.wp || !wp.media || !input || !preview) return;

        const frame = wp.media({
          title: picker.title,
          button: { text: picker.button },
          library: { type: 'image' },
          multiple: false
        });
        frame.on('select', () => {
          const attachment = frame.state().get('selection').first().toJSON();
          if (!attachment || !attachment.id || !attachment.url) return;
          if (typeof picker.validate === 'function' && !picker.validate(attachment)) {
            window.alert('تصویر نشان باید مربعی و حداقل ۵۱۲×۵۱۲ پیکسل باشد.');
            return;
          }
          input.value = String(attachment.id);
          preview.src = attachment.sizes && attachment.sizes.large
            ? attachment.sizes.large.url
            : attachment.url;
        });
        frame.open();
        return;
      }

      if (resetButton) {
        event.preventDefault();
        if (!input || !preview) return;
        input.value = '0';
        preview.src = preview.getAttribute('data-cforex-default-src') || '';
        return;
      }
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
