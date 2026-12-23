(() => {
  'use strict';

  // Apply locale-native digits to visible copy. Financial chart quotes, code,
  // form values and technical identifiers intentionally remain Latin.
  const initializeNativeNumerals = () => {
    const numberSystem = document.documentElement.getAttribute('data-cforex-number-system') || 'latn';
    const digitSets = {
      arabext: '۰۱۲۳۴۵۶۷۸۹',
      arab: '٠١٢٣٤٥٦٧٨٩',
      deva: '०१२३४५६७८९',
      thai: '๐๑๒๓๔๕๖๗๘๙'
    };
    const localDigits = digitSets[numberSystem];
    if (!localDigits || !document.body) return;

    const excluded = 'script,style,noscript,code,pre,kbd,samp,svg,canvas,input,textarea,select,option,[contenteditable="true"],[data-cforex-chart-widget],.cf-chart-widget,[data-cforex-numerals="latn"]';
    const localizeTextNode = (node) => {
      if (!node || node.nodeType !== 3) return;
      const parent = node.parentElement;
      if (!parent || parent.closest(excluded)) return;
      const source = node.nodeValue;
      if (!/[0-9]/.test(source)) return;
      const localized = source.replace(/[0-9]+/g, (number, offset, whole) => {
        const before = whole.charAt(offset - 1);
        const after = whole.charAt(offset + number.length);
        if (/[A-Za-z]/.test(before) || /[A-Za-z]/.test(after)) return number;
        return number.replace(/[0-9]/g, (digit) => localDigits[digit.charCodeAt(0) - 48]);
      });
      if (localized !== source) node.nodeValue = localized;
    };
    const visit = (node) => {
      if (!node) return;
      if (node.nodeType === 3) {
        localizeTextNode(node);
        return;
      }
      if (node.nodeType !== 1 || node.matches(excluded)) return;
      const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
      let textNode;
      while ((textNode = walker.nextNode())) localizeTextNode(textNode);
    };

    if (document.documentElement.dataset.cforexNumeralsServer !== '1') visit(document.body);
    if (typeof MutationObserver === 'function') {
      const observer = new MutationObserver((records) => {
        records.forEach((record) => {
          if (record.type === 'characterData') localizeTextNode(record.target);
          record.addedNodes.forEach(visit);
        });
      });
      observer.observe(document.body, { childList: true, characterData: true, subtree: true });
    }
  };
  initializeNativeNumerals();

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

  // Close the language popover when focus or a click moves anywhere outside it.
  const languageSwitchers = Array.from(document.querySelectorAll('.cforex-language-switcher'));
  if (languageSwitchers.length) {
    const closeLanguageSwitchers = (target) => {
      languageSwitchers.forEach((switcher) => {
        if (switcher.open && !switcher.contains(target)) switcher.removeAttribute('open');
      });
    };
    document.addEventListener('click', (event) => closeLanguageSwitchers(event.target));
    document.addEventListener('focusin', (event) => closeLanguageSwitchers(event.target));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        languageSwitchers.forEach((switcher) => switcher.removeAttribute('open'));
      }
    });
  }

      // Customer account: expose one EDD form at a time through accessible tabs.
  document.querySelectorAll('[data-cf-account-tabs]').forEach((panels) => {
    const account = panels.closest('.cf-customer-account--guest');
    const tablist = account ? account.querySelector('.cf-customer-account__tabs[role="tablist"]') : null;
    if (!tablist) return;

    const tabs = Array.from(tablist.querySelectorAll('[data-cf-account-tab][role="tab"]'));
    const panelsByName = new Map(
      Array.from(panels.querySelectorAll('[data-cf-account-panel][role="tabpanel"]'))
        .map((panel) => [panel.dataset.cfAccountPanel, panel])
    );
    if (!tabs.length || !panelsByName.size) return;

    const activate = (name, moveFocus = false) => {
      tabs.forEach((tab) => {
        const selected = tab.dataset.cfAccountTab === name;
        tab.classList.toggle('is-active', selected);
        tab.setAttribute('aria-selected', selected ? 'true' : 'false');
        tab.tabIndex = selected ? 0 : -1;
        if (selected && moveFocus) tab.focus();
      });
      panelsByName.forEach((panel, panelName) => {
        panel.hidden = panelName !== name;
      });
    };

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => activate(tab.dataset.cfAccountTab));
      tab.addEventListener('keydown', (event) => {
        const currentIndex = tabs.indexOf(tab);
        const rtl = document.documentElement.dir === 'rtl';
        let nextIndex = currentIndex;
        if (event.key === 'Home') nextIndex = 0;
        else if (event.key === 'End') nextIndex = tabs.length - 1;
        else if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
          const forward = event.key === 'ArrowRight' ? !rtl : rtl;
          nextIndex = (currentIndex + (forward ? 1 : -1) + tabs.length) % tabs.length;
        } else {
          return;
        }
        event.preventDefault();
        activate(tabs[nextIndex].dataset.cfAccountTab, true);
      });
    });

    const registerPanel = panelsByName.get('register');
    const hasRegistrationErrors = registerPanel &&
      registerPanel.querySelector('.edd_errors, .edd_error, .edd-alert, [aria-invalid="true"]');
    const requestedTab = account.dataset.cfAccountDefaultTab === 'register' ? 'register' : 'login';
    activate(hasRegistrationErrors ? 'register' : requestedTab);
  });
})();
