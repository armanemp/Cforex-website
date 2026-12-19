(() => {
  'use strict';

  const root = document.documentElement;
  const header = document.querySelector('.cf-site-header');
  const menuToggle = document.querySelector('[data-cforex-menu-toggle]');
  const menu = menuToggle
    ? document.getElementById(menuToggle.getAttribute('aria-controls'))
    : null;
  const mobileQuery = window.matchMedia('(max-width: 900px)');
  const key = 'cforex-color-mode';

  const savedTheme = (() => {
    try {
      return window.localStorage.getItem(key);
    } catch (error) {
      return null;
    }
  })();

  if (savedTheme === 'light' || savedTheme === 'dark') {
    root.dataset.cforexTheme = savedTheme;
  }

  const closeMenu = (returnFocus = false) => {
    if (!menuToggle || !menu) return;

    menu.classList.remove('is-open');
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute(
      'aria-label',
      menuToggle.dataset.openLabel || 'Open menu'
    );

    const screenReaderText = menuToggle.querySelector('.screen-reader-text');
    if (screenReaderText) {
      screenReaderText.textContent = menuToggle.dataset.openLabel || 'Open menu';
    }

    if (returnFocus) menuToggle.focus();
  };

  const openMenu = () => {
    if (!menuToggle || !menu) return;

    menu.classList.add('is-open');
    menuToggle.setAttribute('aria-expanded', 'true');
    menuToggle.setAttribute(
      'aria-label',
      menuToggle.dataset.closeLabel || 'Close menu'
    );

    const screenReaderText = menuToggle.querySelector('.screen-reader-text');
    if (screenReaderText) {
      screenReaderText.textContent = menuToggle.dataset.closeLabel || 'Close menu';
    }

    const firstLink = menu.querySelector('a');
    if (firstLink && mobileQuery.matches) firstLink.focus();
  };

  if (menuToggle && menu) {
    menuToggle.addEventListener('click', () => {
      const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
      if (isOpen) {
        closeMenu();
      } else {
        openMenu();
      }
    });

    menu.addEventListener('click', (event) => {
      const link = event.target.closest('a');
      if (link && mobileQuery.matches) closeMenu();
    });

    document.addEventListener('click', (event) => {
      if (
        mobileQuery.matches &&
        menuToggle.getAttribute('aria-expanded') === 'true' &&
        header &&
        !header.contains(event.target)
      ) {
        closeMenu();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        if (menuToggle.getAttribute('aria-expanded') === 'true') {
          closeMenu(true);
        }

        document
          .querySelectorAll('.cforex-language-switcher[open]')
          .forEach((switcher) => switcher.removeAttribute('open'));
      }
    });

    const handleViewportChange = (event) => {
      if (!event.matches) closeMenu();
    };

    if (typeof mobileQuery.addEventListener === 'function') {
      mobileQuery.addEventListener('change', handleViewportChange);
    } else if (typeof mobileQuery.addListener === 'function') {
      mobileQuery.addListener(handleViewportChange);
    }
  }

  document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-cforex-theme-toggle]');
    if (!toggle) return;

    const next = root.dataset.cforexTheme === 'light' ? 'dark' : 'light';
    root.dataset.cforexTheme = next;

    try {
      window.localStorage.setItem(key, next);
    } catch (error) {
      // Theme persistence is optional; the visual toggle still works.
    }

    const label = next === 'light' ? 'Switch to dark theme' : 'Switch to light theme';
    toggle.setAttribute('aria-label', label);
  });
})();
