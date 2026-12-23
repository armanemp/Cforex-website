(() => {
  'use strict';

  const qrNodes = document.querySelectorAll('[data-dusdt-qr][data-address]');
  qrNodes.forEach((node) => {
    const address = node.getAttribute('data-address') || '';
    if (!address) return;

    if (typeof window.QRCode !== 'function') {
      node.textContent = address;
      return;
    }

    try {
      new window.QRCode(node, {
        text: address,
        width: 220,
        height: 220,
        colorDark: '#0b1521',
        colorLight: '#ffffff',
        correctLevel: window.QRCode.CorrectLevel.M
      });
    } catch (error) {
      node.textContent = address;
    }
  });

  const fallbackCopy = (value) => {
    const field = document.createElement('textarea');
    field.value = value;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.insetInlineStart = '-9999px';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    let copied = false;
    try {
      copied = document.execCommand('copy');
    } catch (error) {
      copied = false;
    }
    field.remove();
    return copied;
  };

  document.querySelectorAll('[data-dusdt-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      const value = button.getAttribute('data-dusdt-copy') || '';
      if (!value || button.disabled) return;

      button.disabled = true;
      const defaultLabel = button.getAttribute('data-copy-label') || button.textContent;
      const copiedLabel = button.getAttribute('data-copied-label') || defaultLabel;
      let copied = false;

      try {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
          await navigator.clipboard.writeText(value);
          copied = true;
        } else {
          copied = fallbackCopy(value);
        }
      } catch (error) {
        copied = fallbackCopy(value);
      }

      if (copied) {
        button.textContent = copiedLabel;
        button.setAttribute('aria-label', copiedLabel);
      }
      window.setTimeout(() => {
        button.textContent = defaultLabel;
        button.setAttribute('aria-label', defaultLabel);
        button.disabled = false;
      }, copied ? 1800 : 0);
    });
  });
})();
