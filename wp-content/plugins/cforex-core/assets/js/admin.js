(() => {
  'use strict';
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
