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

  // Load CFOREX tabs in place instead of reloading the full WordPress admin page.
  // This keeps the tab bar mounted and prevents browser scroll restoration from jumping.
  const adminTabSelector = '.cforex-admin-tabs a[href]';
  let adminTabController = null;
  let adminTabRequestId = 0;

  const getAdminTabSlug = (value) => {
    const url = new URL(value, window.location.href);
    if (url.origin !== window.location.origin || url.searchParams.get('page') !== 'cforex-core') {
      return null;
    }
    return url.searchParams.get('tab') || 'overview';
  };

  const setActiveAdminTab = (slug) => {
    document.querySelectorAll(adminTabSelector).forEach((link) => {
      const active = getAdminTabSlug(link.href) === slug;
      link.classList.toggle('is-active', active);
      if (active) {
        link.setAttribute('aria-current', 'page');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  };

  const loadAdminTab = async (url, updateHistory = true) => {
    const slug = getAdminTabSlug(url.href);
    const currentContent = document.querySelector('.cforex-admin-content');
    const config = window.cforexAdmin || {};
    if (!slug || !currentContent || !config.ajaxUrl || !config.nonce) return false;
    const previousScroll = { x: window.scrollX || 0, y: window.scrollY || 0 };

    const requestId = ++adminTabRequestId;
    if (adminTabController) adminTabController.abort();
    const controller = new AbortController();
    adminTabController = controller;

    currentContent.setAttribute('aria-busy', 'true');

    try {
      const body = new URLSearchParams({
        action: 'cforex_load_admin_tab',
        tab: slug,
        nonce: config.nonce
      });
      const response = await fetch(config.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: body.toString(),
        signal: controller.signal
      });
      if (!response.ok || response.redirected) {
        throw new Error('The CFOREX tab request did not return a panel response.');
      }

      const payload = await response.json();
      if (
        !payload ||
        payload.success !== true ||
        !payload.data ||
        typeof payload.data.html !== 'string' ||
        payload.data.tab !== slug ||
        requestId !== adminTabRequestId
      ) {
        throw new Error('The CFOREX tab panel response was incomplete.');
      }

      const activeContent = document.querySelector('.cforex-admin-content');
      if (!activeContent) return false;
      activeContent.innerHTML = payload.data.html;
      setActiveAdminTab(slug);

      if (updateHistory) {
        window.history.pushState({ cforexAdminTab: slug }, '', url.href);
      }

      // Replacing a tab panel can change document height. Keep the viewport
      // anchored at the same position instead of letting the browser jump.
      const restoreScroll = () => {
        window.scrollTo(previousScroll.x, previousScroll.y);
      };
      restoreScroll();
      if (typeof window.requestAnimationFrame === 'function') {
        window.requestAnimationFrame(restoreScroll);
      }
      return true;
    } catch (error) {
      if (error && error.name === 'AbortError') return false;
      const activeContent = document.querySelector('.cforex-admin-content');
      if (activeContent) {
        const notice = document.createElement('div');
        notice.className = 'notice notice-error inline';
        notice.setAttribute('role', 'alert');
        notice.textContent = 'بارگذاری این بخش انجام نشد. اتصال مدیریت را بررسی و دوباره تلاش کنید.';
        activeContent.prepend(notice);
      }
      return false;
    } finally {
      if (requestId === adminTabRequestId) {
        const activeContent = document.querySelector('.cforex-admin-content');
        if (activeContent) activeContent.removeAttribute('aria-busy');
        adminTabController = null;
      }
    }
  };

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : event.target && event.target.parentElement;
    const link = target && target.closest(adminTabSelector);
    if (
      !link ||
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      event.altKey ||
      (link.target && link.target !== '_self')
    ) {
      return;
    }

    const url = new URL(link.href, window.location.href);
    if (
      url.origin !== window.location.origin ||
      url.pathname !== window.location.pathname ||
      getAdminTabSlug(url.href) === null
    ) {
      return;
    }

    const nextSlug = getAdminTabSlug(url.href);
    const currentSlug = new URL(window.location.href).searchParams.get('tab') || 'overview';
    if (nextSlug === currentSlug) {
      event.preventDefault();
      return;
    }

    // The Media API is enqueued on the CFOREX screen before the first click,
    // so every tab can use the same in-place navigation path.
    event.preventDefault();
    loadAdminTab(url, true);
  });

  window.addEventListener('popstate', () => {
    const url = new URL(window.location.href);
    if (url.searchParams.get('page') === 'cforex-core') {
      loadAdminTab(url, false);
    }
  });

})();
