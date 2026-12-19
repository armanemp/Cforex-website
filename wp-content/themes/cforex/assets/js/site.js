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

  // The hero chart is a local visual simulation, never a live market feed.
  document.querySelectorAll('[data-cforex-chart-widget]').forEach((root) => {
    const canvas = root.querySelector('[data-cf-price-chart]');
    if (!canvas || canvas.dataset.initialized === 'true') return;
    const context = canvas.getContext('2d', { alpha: false });
    if (!context) return;
    canvas.dataset.initialized = 'true';

    const priceOutput = root.querySelector('[data-cf-live-price]');
    const stopOutput = root.querySelector('[data-cf-sl-state]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const initialHead = 56;
    const entryPrice = priceAt(initialHead - 11);
    let headIndex = initialHead;
    let scrollOffset = 0;
    let bestPrice = priceAt(initialHead);
    let frameId = 0;
    let lastFrame = 0;
    let lastPricePaint = 0;
    let width = 0;
    let height = 0;
    let pixelRatio = 1;
    let isVisible = true;
    let isPageVisible = document.visibilityState !== 'hidden';
    let isRunning = false;

    function modulo(value, divisor) {
      return ((value % divisor) + divisor) % divisor;
    }

    function priceAt(index) {
      const cycle = modulo(index, 84);
      const swing = -0.00046 * Math.cos((cycle - 24) * Math.PI * 2 / 84);
      const micro = 0.000075 * Math.sin(index * 0.47) + 0.000032 * Math.sin(index * 1.19);
      return 1.084 + swing + micro;
    }

    function resize() {
      const bounds = canvas.getBoundingClientRect();
      width = Math.max(1, bounds.width);
      height = Math.max(1, bounds.height);
      pixelRatio = Math.min(2, Math.max(1, window.devicePixelRatio || 1));
      const targetWidth = Math.round(width * pixelRatio);
      const targetHeight = Math.round(height * pixelRatio);
      if (canvas.width !== targetWidth || canvas.height !== targetHeight) {
        canvas.width = targetWidth;
        canvas.height = targetHeight;
      }
      draw(performance.now(), 0);
    }

    function roundedLabel(x, y, label, color, maxWidth) {
      const fontSize = 9;
      context.font = '700 ' + fontSize + 'px Inter, Arial, sans-serif';
      const textWidth = Math.min(maxWidth || 68, context.measureText(label).width + 13);
      const boxHeight = 17;
      context.fillStyle = 'rgba(7, 14, 23, .94)';
      context.fillRect(x, y - boxHeight + 3, textWidth, boxHeight);
      context.strokeStyle = color;
      context.lineWidth = 1;
      context.strokeRect(x + 0.5, y - boxHeight + 3.5, textWidth - 1, boxHeight - 1);
      context.fillStyle = color;
      context.fillText(label, x + 6, y - 3);
    }

    function drawLevel(plotLeft, plotRight, y, label, color, dash, labelX, canvasWidth) {
      if (!Number.isFinite(y)) return;
      context.save();
      context.strokeStyle = color;
      context.lineWidth = 1;
      context.setLineDash(dash || [4, 4]);
      context.globalAlpha = 0.9;
      context.beginPath();
      context.moveTo(plotLeft, y);
      context.lineTo(plotRight, y);
      context.stroke();
      context.setLineDash([]);
      roundedLabel(labelX, Math.max(20, Math.min(height - 6, y + 7)), label, color, canvasWidth - labelX - 5);
      context.restore();
    }

    function drawSignal(x, y, label, confirmed, plotTop, plotBottom, plotLeft, plotRight) {
      if (x < plotLeft + 4 || x > plotRight - 4) return;
      const arrowColor = confirmed ? '#c7f36b' : '#70b7ff';
      const shaftTop = Math.max(plotTop + 8, Math.min(plotBottom - 32, y + 7));
      context.save();
      context.strokeStyle = arrowColor;
      context.fillStyle = arrowColor;
      context.lineWidth = 2;
      context.beginPath();
      context.moveTo(x, shaftTop + 15);
      context.lineTo(x, shaftTop + 2);
      context.stroke();
      context.beginPath();
      context.moveTo(x - 5, shaftTop + 7);
      context.lineTo(x, shaftTop + 1);
      context.lineTo(x + 5, shaftTop + 7);
      context.closePath();
      context.fill();
      context.font = '700 8px Inter, Arial, sans-serif';
      const width = Math.max(42, context.measureText(label).width + 13);
      const left = Math.max(plotLeft + 2, Math.min(plotRight - width - 2, x - width / 2));
      const top = Math.min(plotBottom - 3, shaftTop + 31);
      context.fillStyle = 'rgba(7, 14, 23, .94)';
      context.fillRect(left, top - 13, width, 16);
      context.strokeStyle = arrowColor;
      context.lineWidth = 0.8;
      context.strokeRect(left + 0.4, top - 12.6, width - 0.8, 15.2);
      context.fillStyle = arrowColor;
      context.fillText(label, left + 6, top - 2);
      context.restore();
    }

    function draw(timestamp, elapsed) {
      if (!width || !height) return;
      if (elapsed > 0) {
        // Fractional pixel movement keeps the candle stream fluid between bar updates.
        scrollOffset += elapsed * 0.0048;
      }
      const plotLeft = 14;
      const plotRight = Math.max(plotLeft + 80, width - 66);
      const plotTop = 18;
      const plotBottom = height - 23;
      const plotWidth = plotRight - plotLeft;
      const step = Math.max(8, Math.min(13, plotWidth / 47));
      while (scrollOffset >= step) {
        scrollOffset -= step;
        headIndex += 1;
      }
      const candleCount = Math.ceil(plotWidth / step) + 2;
      const startIndex = headIndex - candleCount + 1;
      const livePrice = priceAt(headIndex) + Math.sin(timestamp * 0.00115) * 0.000018;
      bestPrice = Math.max(bestPrice, livePrice);
      const stopPrice = Math.max(entryPrice - 0.00028, bestPrice - 0.00034);
      const targetPrice = entryPrice + 0.00105;
      const candles = [];
      let lowest = Math.min(entryPrice, stopPrice, targetPrice, livePrice);
      let highest = Math.max(entryPrice, stopPrice, targetPrice, livePrice);

      for (let i = 0; i < candleCount; i += 1) {
        const index = startIndex + i;
        const open = priceAt(index - 1);
        const close = index === headIndex ? livePrice : priceAt(index);
        const wick = 0.000055 + Math.abs(Math.sin(index * 0.83)) * 0.000055;
        const high = Math.max(open, close) + wick;
        const low = Math.min(open, close) - wick * (0.82 + Math.abs(Math.cos(index)) * 0.2);
        candles.push({ index, open, close, high, low });
        lowest = Math.min(lowest, low);
        highest = Math.max(highest, high);
      }

      const padding = Math.max(0.00009, (highest - lowest) * 0.1);
      lowest -= padding;
      highest += padding;
      const range = Math.max(0.0001, highest - lowest);
      const yFor = (price) => plotBottom - ((price - lowest) / range) * (plotBottom - plotTop);
      const xFor = (index) => plotLeft + (index - startIndex) * step - scrollOffset + step / 2;

      context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
      context.clearRect(0, 0, width, height);
      context.fillStyle = '#0b1420';
      context.fillRect(0, 0, width, height);

      // Subtle chart grid.
      context.save();
      context.strokeStyle = 'rgba(135, 158, 183, .12)';
      context.lineWidth = 1;
      for (let row = 0; row <= 5; row += 1) {
        const y = plotTop + ((plotBottom - plotTop) / 5) * row;
        context.beginPath();
        context.moveTo(plotLeft, y + 0.5);
        context.lineTo(plotRight, y + 0.5);
        context.stroke();
      }
      for (let column = 0; column <= 8; column += 1) {
        const x = plotLeft + (plotWidth / 8) * column;
        context.beginPath();
        context.moveTo(x + 0.5, plotTop);
        context.lineTo(x + 0.5, plotBottom);
        context.stroke();
      }
      context.restore();

      // Broad supply and demand regions, behind the candles.
      const supplyTop = plotTop + (plotBottom - plotTop) * 0.13;
      const supplyBottom = plotTop + (plotBottom - plotTop) * 0.24;
      context.fillStyle = 'rgba(112, 183, 255, .09)';
      context.fillRect(plotLeft, supplyTop, plotWidth, supplyBottom - supplyTop);
      context.strokeStyle = 'rgba(112, 183, 255, .36)';
      context.setLineDash([3, 5]);
      context.beginPath();
      context.moveTo(plotLeft, supplyTop);
      context.lineTo(plotRight, supplyTop);
      context.moveTo(plotLeft, supplyBottom);
      context.lineTo(plotRight, supplyBottom);
      context.stroke();

      const demandTop = plotTop + (plotBottom - plotTop) * 0.73;
      const demandBottom = plotTop + (plotBottom - plotTop) * 0.86;
      context.fillStyle = 'rgba(199, 243, 107, .075)';
      context.fillRect(plotLeft, demandTop, plotWidth, demandBottom - demandTop);
      context.strokeStyle = 'rgba(199, 243, 107, .32)';
      context.beginPath();
      context.moveTo(plotLeft, demandTop);
      context.lineTo(plotRight, demandTop);
      context.moveTo(plotLeft, demandBottom);
      context.lineTo(plotRight, demandBottom);
      context.stroke();
      context.setLineDash([]);
      context.font = '700 8px Inter, Arial, sans-serif';
      context.fillStyle = 'rgba(161, 191, 220, .72)';
      context.fillText('SUPPLY', plotLeft + 8, supplyTop + 12);
      context.fillStyle = 'rgba(199, 243, 107, .72)';
      context.fillText('DEMAND', plotLeft + 8, demandTop + 12);

      // Candlesticks and wicks.
      const bodyWidth = Math.max(4, Math.min(8, step * 0.62));
      candles.forEach((candle) => {
        const x = xFor(candle.index);
        if (x < plotLeft - step || x > plotRight + step) return;
        const bullish = candle.close >= candle.open;
        const color = bullish ? '#c7f36b' : '#ff7787';
        const highY = yFor(candle.high);
        const lowY = yFor(candle.low);
        const openY = yFor(candle.open);
        const closeY = yFor(candle.close);
        context.strokeStyle = color;
        context.lineWidth = 1.15;
        context.beginPath();
        context.moveTo(x, highY);
        context.lineTo(x, lowY);
        context.stroke();
        context.fillStyle = color;
        const bodyTop = Math.min(openY, closeY);
        const bodyHeight = Math.max(1.7, Math.abs(closeY - openY));
        context.fillRect(x - bodyWidth / 2, bodyTop, bodyWidth, bodyHeight);
      });

      // The open example position: entry is fixed; stop follows the best price; target stays set.
      drawLevel(plotLeft, plotRight, yFor(targetPrice), 'TP', '#70b7ff', [5, 4], plotRight + 7, width);
      drawLevel(plotLeft, plotRight, yFor(entryPrice), 'ENTRY', '#9cabc0', [2, 4], plotRight + 7, width);
      drawLevel(plotLeft, plotRight, yFor(stopPrice), 'SL', '#c7f36b', [5, 3], plotRight + 7, width);

      // Repeating, illustrative swing and confirmation markers remain attached to their candles.
      candles.forEach((candle) => {
        const cycle = modulo(candle.index, 84);
        const x = xFor(candle.index);
        if (cycle === 24) drawSignal(x, yFor(candle.low), 'SWING', false, plotTop, plotBottom, plotLeft, plotRight);
        if (cycle === 31) drawSignal(x, yFor(candle.low), 'ENTRY', true, plotTop, plotBottom, plotLeft, plotRight);
      });

      // Current price guide and right-edge quote.
      const currentY = yFor(livePrice);
      context.save();
      context.strokeStyle = 'rgba(199, 243, 107, .82)';
      context.lineWidth = 1;
      context.setLineDash([2, 4]);
      context.beginPath();
      context.moveTo(plotLeft, currentY);
      context.lineTo(plotRight, currentY);
      context.stroke();
      context.setLineDash([]);
      context.fillStyle = '#c7f36b';
      context.fillRect(plotRight + 4, Math.max(plotTop, Math.min(plotBottom - 18, currentY - 9)), 57, 18);
      context.fillStyle = '#10170b';
      context.font = '700 9px Inter, Arial, sans-serif';
      context.fillText(livePrice.toFixed(5), plotRight + 7, Math.max(plotTop + 12, Math.min(plotBottom - 6, currentY + 3)));
      context.restore();

      if (priceOutput && timestamp - lastPricePaint > 90) {
        priceOutput.textContent = livePrice.toFixed(5);
        lastPricePaint = timestamp;
      }
      if (stopOutput) {
        const state = stopPrice >= entryPrice ? 'locked' : 'trailing';
        const nextText = state === 'locked' ? root.dataset.lockedLabel : root.dataset.trailingLabel;
        if (nextText && stopOutput.textContent !== nextText) stopOutput.textContent = nextText;
      }
    }

    function tick(timestamp) {
      if (!isRunning || !isVisible || !isPageVisible || reducedMotion.matches) return;
      const elapsed = lastFrame ? Math.min(40, timestamp - lastFrame) : 0;
      lastFrame = timestamp;
      draw(timestamp, elapsed);
      frameId = window.requestAnimationFrame(tick);
    }

    function start() {
      if (isRunning || !isVisible || !isPageVisible || reducedMotion.matches) return;
      isRunning = true;
      lastFrame = 0;
      frameId = window.requestAnimationFrame(tick);
    }

    function stop() {
      isRunning = false;
      if (frameId) window.cancelAnimationFrame(frameId);
      frameId = 0;
      lastFrame = 0;
    }

    resize();
    if (typeof ResizeObserver === 'function') {
      const observer = new ResizeObserver(resize);
      observer.observe(canvas);
    } else {
      window.addEventListener('resize', resize, { passive: true });
    }

    if (typeof IntersectionObserver === 'function') {
      const observer = new IntersectionObserver((entries) => {
        isVisible = entries.some((entry) => entry.isIntersecting);
        if (isVisible) start();
        else stop();
      }, { threshold: 0.05 });
      observer.observe(root);
    }

    document.addEventListener('visibilitychange', () => {
      isPageVisible = document.visibilityState !== 'hidden';
      if (isPageVisible) start();
      else stop();
    });

    const onMotionPreferenceChange = () => {
      if (reducedMotion.matches) {
        stop();
        draw(performance.now(), 0);
      } else {
        start();
      }
    };
    if (typeof reducedMotion.addEventListener === 'function') reducedMotion.addEventListener('change', onMotionPreferenceChange);
    else if (typeof reducedMotion.addListener === 'function') reducedMotion.addListener(onMotionPreferenceChange);

    if (reducedMotion.matches) draw(performance.now(), 0);
    else start();
  });

})();
