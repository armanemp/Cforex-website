(() => {
  'use strict';
  delete document.documentElement.dataset.cforexTheme;
  const header = document.querySelector('.cf-site-header');
  const menuToggle = document.querySelector('[data-cforex-menu-toggle]');
  const menu = menuToggle ? document.getElementById(menuToggle.getAttribute('aria-controls')) : null;
  const mobileQuery = window.matchMedia('(max-width: 900px)');

  const closeMenu = (returnFocus = false) => {
    if (!menuToggle || !menu) return;
    menu.classList.remove('is-open');
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-label', menuToggle.dataset.openLabel || 'Open menu');
    const textNode = menuToggle.querySelector('.screen-reader-text');
    if (textNode) textNode.textContent = menuToggle.dataset.openLabel || 'Open menu';
    if (returnFocus) menuToggle.focus();
  };
  const openMenu = () => {
    if (!menuToggle || !menu) return;
    menu.classList.add('is-open');
    menuToggle.setAttribute('aria-expanded', 'true');
    menuToggle.setAttribute('aria-label', menuToggle.dataset.closeLabel || 'Close menu');
    const textNode = menuToggle.querySelector('.screen-reader-text');
    if (textNode) textNode.textContent = menuToggle.dataset.closeLabel || 'Close menu';
    const firstLink = menu.querySelector('a');
    if (firstLink && mobileQuery.matches) firstLink.focus();
  };

  if (menuToggle && menu) {
    menuToggle.addEventListener('click', () => {
      menuToggle.getAttribute('aria-expanded') === 'true' ? closeMenu() : openMenu();
    });
    menu.addEventListener('click', (event) => {
      if (event.target.closest('a') && mobileQuery.matches) closeMenu();
    });
    document.addEventListener('click', (event) => {
      if (mobileQuery.matches && menuToggle.getAttribute('aria-expanded') === 'true' && header && !header.contains(event.target)) closeMenu();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      if (menuToggle.getAttribute('aria-expanded') === 'true') closeMenu(true);
      document.querySelectorAll('.cforex-language-switcher[open]').forEach((el) => el.removeAttribute('open'));
    });
    const onViewportChange = (event) => { if (!event.matches) closeMenu(); };
    if (typeof mobileQuery.addEventListener === 'function') mobileQuery.addEventListener('change', onViewportChange);
    else if (typeof mobileQuery.addListener === 'function') mobileQuery.addListener(onViewportChange);
  }
})();
