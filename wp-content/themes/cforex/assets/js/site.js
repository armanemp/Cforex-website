(() => {
  'use strict';
  const root = document.documentElement;
  const key = 'cforex-color-mode';
  const saved = (() => {
    try { return window.localStorage.getItem(key); } catch (error) { return null; }
  })();
  if (saved === 'light' || saved === 'dark') {
    root.dataset.cforexTheme = saved;
  }
  document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-cforex-theme-toggle]');
    if (!toggle) return;
    const next = root.dataset.cforexTheme === 'light' ? 'dark' : 'light';
    root.dataset.cforexTheme = next;
    try { window.localStorage.setItem(key, next); } catch (error) { /* Storage is optional. */ }
    toggle.setAttribute('aria-label', next === 'light' ? 'Switch to dark theme' : 'Switch to light theme');
  });
})();
