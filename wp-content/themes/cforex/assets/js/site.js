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

  // The hero chart is a local OHLC simulation, never a live market feed.
  document.querySelectorAll('[data-cforex-chart-widget]').forEach((root) => {
    const canvas = root.querySelector('[data-cf-price-chart]');
    if (!canvas || canvas.dataset.initialized === 'true') return;
    const context = canvas.getContext('2d', { alpha: false });
    if (!context) return;
    canvas.dataset.initialized = 'true';

    const priceOutput = root.querySelector('[data-cf-live-price]');
    const stopOutput = root.querySelector('[data-cf-sl-state]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const initialHead = 82;
    const pivotStrength = 3;
    const majorSwingFactor = 1.65;
    const fvgMinimum = 0.000024;
    const scrollSpeed = 0.0125;
    let headIndex = initialHead;
    let scrollOffset = 0;
    let frameId = 0;
    let lastFrame = 0;
    let lastPricePaint = 0;
    let width = 0;
    let height = 0;
    let pixelRatio = 1;
    let isVisible = true;
    let isPageVisible = document.visibilityState !== 'hidden';
    let isRunning = false;

    function randomAt(index, salt) {
      const raw = Math.sin(index * 127.1 + salt * 311.7) * 43758.5453123;
      return raw - Math.floor(raw);
    }

    function priceAt(index) {
      const macro = 0.00037 * Math.sin(index * 0.029);
      const medium = 0.00018 * Math.sin(index * 0.105 + 1.2);
      const micro = 0.000085 * Math.sin(index * 0.47 + 0.4);
      const fast = 0.000031 * Math.sin(index * 1.13 + 0.7);
      const texture = (randomAt(index, 7) - 0.5) * 0.00005;
      const gentleDrift = index * 0.00000035;
      return 1.0842 + macro + medium + micro + fast + texture + gentleDrift;
    }

    function makeCandle(index, livePrice) {
      const open = priceAt(index - 1) + (randomAt(index, 0) - 0.5) * 0.000012;
      const close = Number.isFinite(livePrice)
        ? livePrice
        : priceAt(index) + (randomAt(index, 3) - 0.5) * 0.000023;
      const bodyTop = Math.max(open, close);
      const bodyBottom = Math.min(open, close);
      const volatility = Math.abs(close - open);
      const wickBase = 0.000012 + randomAt(index, 4) * 0.000033;
      const upperWick = wickBase * (0.48 + randomAt(index, 1) * 0.92) + volatility * 0.18;
      const lowerWick = wickBase * (0.48 + randomAt(index, 2) * 0.92) + volatility * 0.20;
      return {
        index,
        open,
        close,
        high: bodyTop + upperWick,
        low: bodyBottom - lowerWick
      };
    }

    function findPivots(candles) {
      const candidates = [];
      for (let i = pivotStrength; i < candles.length - pivotStrength; i += 1) {
        const candidate = candles[i];
        let isHigh = true;
        let isLow = true;

        for (let offset = 1; offset <= pivotStrength; offset += 1) {
          if (
            candidate.high <= candles[i - offset].high ||
            candidate.high <= candles[i + offset].high
          ) isHigh = false;
          if (
            candidate.low >= candles[i - offset].low ||
            candidate.low >= candles[i + offset].low
          ) isLow = false;
          if (!isHigh && !isLow) break;
        }

        // A wide outside candle is assigned one side only to avoid double arrows.
        if (isHigh && isLow) {
          if (candidate.close >= candidate.open) isLow = false;
          else isHigh = false;
        }
        if (isHigh) candidates.push({ type: 'high', index: candidate.index, price: candidate.high });
        if (isLow) candidates.push({ type: 'low', index: candidate.index, price: candidate.low });
      }

      const recent = candles.slice(-24);
      const averageRange = recent.length
        ? recent.reduce((sum, candle) => sum + candle.high - candle.low, 0) / recent.length
        : 0.00008;
      const minimumMajorSwing = Math.max(averageRange * majorSwingFactor, 0.000085);
      const major = [];

      candidates.forEach((pivot) => {
        const previous = major[major.length - 1];
        if (!previous) {
          major.push(pivot);
          return;
        }

        if (pivot.type === previous.type) {
          const moreExtreme = pivot.type === 'high'
            ? pivot.price > previous.price
            : pivot.price < previous.price;
          if (moreExtreme) major[major.length - 1] = pivot;
          return;
        }

        if (Math.abs(pivot.price - previous.price) >= minimumMajorSwing) {
          major.push(pivot);
        }
      });

      return {
        highs: major.filter((pivot) => pivot.type === 'high'),
        lows: major.filter((pivot) => pivot.type === 'low')
      };
    }

    function findFvgZones(candles) {
      const zones = [];
      for (let i = 2; i < candles.length; i += 1) {
        const older = candles[i - 2];
        const current = candles[i];

        if (current.low > older.high + fvgMinimum) {
          let mitigationIndex = null;
          for (let j = i + 1; j < candles.length; j += 1) {
            if (candles[j].low <= older.high) {
              mitigationIndex = candles[j].index;
              break;
            }
          }
          zones.push({
            type: 'bullish',
            index: current.index,
            lower: older.high,
            upper: current.low,
            endIndex: mitigationIndex === null ? current.index + 20 : mitigationIndex,
            mitigated: mitigationIndex !== null
          });
        }

        if (current.high < older.low - fvgMinimum) {
          let mitigationIndex = null;
          for (let j = i + 1; j < candles.length; j += 1) {
            if (candles[j].high >= older.low) {
              mitigationIndex = candles[j].index;
              break;
            }
          }
          zones.push({
            type: 'bearish',
            index: current.index,
            lower: current.high,
            upper: older.low,
            endIndex: mitigationIndex === null ? current.index + 20 : mitigationIndex,
            mitigated: mitigationIndex !== null
          });
        }
      }
      return zones.slice(-5);
    }

    function openDemoPosition(index, referencePrice, side) {
      const direction = side === 'sell' ? 'sell' : 'buy';
      const entry = referencePrice;
      const risk = 0.00025;
      const isBuy = direction === 'buy';
      const initialStop = isBuy ? entry - risk : entry + risk;
      const target = isBuy ? entry + risk * 2.1 : entry - risk * 2.1;

      return {
        openedAt: index,
        side: direction,
        entry,
        initialStop,
        stop: initialStop,
        target,
        best: referencePrice,
        trailDistance: risk * 1.28
      };
    }

    let position = openDemoPosition(initialHead, priceAt(initialHead), 'buy');
    let positionProcessedIndex = initialHead;

    function processPositionBars() {
      while (positionProcessedIndex < headIndex) {
        positionProcessedIndex += 1;
        const bar = makeCandle(positionProcessedIndex);
        const isBuy = position.side === 'buy';
        const stopHit = isBuy ? bar.low <= position.stop : bar.high >= position.stop;
        const targetHit = isBuy ? bar.high >= position.target : bar.low <= position.target;

        // After a simulated exit, reopen a sample position in the same swing direction.
        if (stopHit || targetHit) {
          position = openDemoPosition(positionProcessedIndex, bar.close, position.side);
          continue;
        }

        if (isBuy) {
          position.best = Math.max(position.best, bar.high);
          const candidateStop = Math.max(position.initialStop, position.best - position.trailDistance);
          const safeStop = Math.min(candidateStop, bar.close - 0.000055);
          position.stop = Math.max(position.stop, safeStop);
        } else {
          position.best = Math.min(position.best, bar.low);
          const candidateStop = Math.min(position.initialStop, position.best + position.trailDistance);
          const safeStop = Math.max(candidateStop, bar.close + 0.000055);
          position.stop = Math.min(position.stop, safeStop);
        }
      }
    }

    function roundedLabel(x, y, label, color, maxWidth) {
      context.font = '700 9px Inter, Arial, sans-serif';
      const textWidth = Math.min(maxWidth || 58, context.measureText(label).width + 13);
      const boxHeight = 17;
      context.fillStyle = 'rgba(7, 14, 23, .96)';
      context.fillRect(x, y - boxHeight / 2, textWidth, boxHeight);
      context.strokeStyle = color;
      context.lineWidth = 1;
      context.strokeRect(x + 0.5, y - boxHeight / 2 + 0.5, textWidth - 1, boxHeight - 1);
      context.fillStyle = color;
      context.fillText(label, x + 6, y + 3);
    }

    function drawLevel(plotLeft, plotRight, y, label, color, dash, plotTop, plotBottom, blockedYs) {
      if (!Number.isFinite(y)) return null;
      context.save();
      context.strokeStyle = color;
      context.lineWidth = 1.35;
      context.setLineDash(dash);
      context.globalAlpha = 0.96;
      context.beginPath();
      context.moveTo(plotLeft, y);
      context.lineTo(plotRight, y);
      context.stroke();
      context.setLineDash([]);

      const baseY = Math.max(plotTop + 10, Math.min(plotBottom - 10, y));
      const candidates = [baseY, baseY + 20, baseY - 20, baseY + 40, baseY - 40];
      const blocked = Array.isArray(blockedYs) ? blockedYs : [];
      const clearY = candidates.find((candidate) =>
        candidate >= plotTop + 9 &&
        candidate <= plotBottom - 9 &&
        blocked.every((reserved) => Math.abs(candidate - reserved) >= 20)
      );
      const labelY = Number.isFinite(clearY) ? clearY : baseY;
      roundedLabel(plotRight + 6, labelY, label, color, width - plotRight - 10);
      context.restore();
      return labelY;
    }

    function drawPivotArrow(x, y, isHigh, plotTop, plotBottom) {
      if (x < 8 || x > width - 8 || y < plotTop + 21 || y > plotBottom - 21) return;
      const color = isHigh ? '#ff985f' : '#38d6ef';
      context.save();
      context.strokeStyle = color;
      context.fillStyle = color;
      context.lineWidth = 2.65;
      context.lineCap = 'round';
      context.lineJoin = 'round';
      context.shadowColor = color;
      context.shadowBlur = 7;

      if (isHigh) {
        context.beginPath();
        context.moveTo(x, y - 20);
        context.lineTo(x, y - 8);
        context.stroke();
        context.beginPath();
        context.moveTo(x - 6, y - 10);
        context.lineTo(x, y);
        context.lineTo(x + 6, y - 10);
        context.closePath();
        context.fill();
      } else {
        context.beginPath();
        context.moveTo(x, y + 20);
        context.lineTo(x, y + 8);
        context.stroke();
        context.beginPath();
        context.moveTo(x - 6, y + 10);
        context.lineTo(x, y);
        context.lineTo(x + 6, y + 10);
        context.closePath();
        context.fill();
      }
      context.restore();
    }

    function drawStructureZones(pivots, xFor, yFor, plotLeft, plotRight, plotTop, plotBottom, candles) {
      const recentRanges = candles.slice(-16);
      const averageRange = recentRanges.length
        ? recentRanges.reduce((sum, candle) => sum + candle.high - candle.low, 0) / recentRanges.length
        : 0.00008;
      const zoneDepth = Math.max(averageRange * 0.85, 0.000035);

      const latestHigh = pivots.highs[pivots.highs.length - 1];
      if (latestHigh) {
        const x = Math.max(plotLeft, xFor(latestHigh.index));
        const top = yFor(latestHigh.price);
        const bottom = yFor(latestHigh.price - zoneDepth);
        context.fillStyle = 'rgba(112, 183, 255, .075)';
        context.fillRect(x, Math.min(top, bottom), Math.max(0, plotRight - x), Math.abs(bottom - top));
        context.strokeStyle = 'rgba(112, 183, 255, .30)';
        context.setLineDash([3, 5]);
        context.beginPath();
        context.moveTo(x, top);
        context.lineTo(plotRight, top);
        context.moveTo(x, bottom);
        context.lineTo(plotRight, bottom);
        context.stroke();
      }

      const latestLow = pivots.lows[pivots.lows.length - 1];
      if (latestLow) {
        const x = Math.max(plotLeft, xFor(latestLow.index));
        const top = yFor(latestLow.price + zoneDepth);
        const bottom = yFor(latestLow.price);
        context.fillStyle = 'rgba(199, 243, 107, .065)';
        context.fillRect(x, Math.min(top, bottom), Math.max(0, plotRight - x), Math.abs(bottom - top));
        context.strokeStyle = 'rgba(199, 243, 107, .27)';
        context.setLineDash([3, 5]);
        context.beginPath();
        context.moveTo(x, top);
        context.lineTo(plotRight, top);
        context.moveTo(x, bottom);
        context.lineTo(plotRight, bottom);
        context.stroke();
      }
      context.setLineDash([]);
    }

    function drawFvgZones(zones, xFor, yFor, plotLeft, plotRight) {
      zones.forEach((zone) => {
        const rawLeft = xFor(zone.index - 2);
        const rawRight = xFor(zone.endIndex);
        const left = Math.max(plotLeft, rawLeft);
        const right = Math.min(plotRight, Math.max(rawLeft + 3, rawRight));
        if (right <= left) return;

        const upper = yFor(zone.upper);
        const lower = yFor(zone.lower);
        const top = Math.min(upper, lower);
        const zoneHeight = Math.max(2, Math.abs(lower - upper));
        const bullish = zone.type === 'bullish';
        const opacity = zone.mitigated ? 0.045 : 0.12;
        context.save();
        context.fillStyle = bullish
          ? 'rgba(199, 243, 107, ' + opacity + ')'
          : 'rgba(174, 133, 255, ' + opacity + ')';
        context.fillRect(left, top, right - left, zoneHeight);
        context.strokeStyle = bullish
          ? 'rgba(199, 243, 107, ' + (zone.mitigated ? 0.22 : 0.55) + ')'
          : 'rgba(174, 133, 255, ' + (zone.mitigated ? 0.22 : 0.55) + ')';
        context.lineWidth = 1;
        context.setLineDash([3, 4]);
        context.strokeRect(left + 0.5, top + 0.5, Math.max(1, right - left - 1), Math.max(1, zoneHeight - 1));
        context.restore();
      });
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

    function draw(timestamp, elapsed) {
      if (!width || !height) return;
      if (elapsed > 0) scrollOffset += elapsed * scrollSpeed;

      const plotLeft = width < 440 ? 14 : 18;
      const rightGutter = width < 440 ? 74 : 82;
      const plotRight = Math.max(plotLeft + 110, width - rightGutter);
      const plotTop = 38;
      const plotBottom = height - 23;
      const plotWidth = plotRight - plotLeft;
      const step = Math.max(7.5, Math.min(12, plotWidth / 47));

      while (scrollOffset >= step) {
        scrollOffset -= step;
        headIndex += 1;
      }
      const visibleCount = Math.ceil(plotWidth / step) + 2;
      const startIndex = headIndex - visibleCount + 1;
      const dataStart = startIndex - pivotStrength - 4;
      const livePrice = priceAt(headIndex) + Math.sin(timestamp * 0.00135) * 0.000009;
      const candles = [];
      for (let index = dataStart; index <= headIndex; index += 1) {
        candles.push(index === headIndex
          ? makeCandle(index, livePrice)
          : makeCandle(index));
      }
      const visibleCandles = candles.filter((candle) => candle.index >= startIndex);
      // Structural signals use closed candles only; the live candle must not repaint swings or FVGs.
      const confirmedCandles = candles.slice(0, -1);
      const pivots = findPivots(confirmedCandles);
      const fvgZones = findFvgZones(confirmedCandles);
      const latestHigh = pivots.highs[pivots.highs.length - 1];
      const latestLow = pivots.lows[pivots.lows.length - 1];
      const latestPivot = !latestHigh ? latestLow
        : !latestLow ? latestHigh
          : latestHigh.index > latestLow.index ? latestHigh : latestLow;
      const desiredSide = latestPivot ? (latestPivot.type === 'high' ? 'sell' : 'buy') : position.side;

      if (desiredSide !== position.side) {
        position = openDemoPosition(headIndex, livePrice, desiredSide);
        positionProcessedIndex = headIndex;
      } else {
        processPositionBars();
      }

      const isBuy = position.side === 'buy';
      const liveStopHit = isBuy ? livePrice <= position.stop : livePrice >= position.stop;
      const liveTargetHit = isBuy ? livePrice >= position.target : livePrice <= position.target;
      if (liveStopHit || liveTargetHit) {
        position = openDemoPosition(headIndex, livePrice, position.side);
      }

      if (isBuy) {
        position.best = Math.max(position.best, livePrice);
        const liveTrailCandidate = Math.max(position.initialStop, position.best - position.trailDistance);
        position.stop = Math.max(position.stop, Math.min(liveTrailCandidate, livePrice - 0.000055));
      } else {
        position.best = Math.min(position.best, livePrice);
        const liveTrailCandidate = Math.min(position.initialStop, position.best + position.trailDistance);
        position.stop = Math.min(position.stop, Math.max(liveTrailCandidate, livePrice + 0.000055));
      }

      const stopPrice = position.stop;
      const entryPrice = position.entry;
      const targetPrice = position.target;

      let lowest = Math.min(stopPrice, targetPrice, livePrice);
      let highest = Math.max(stopPrice, targetPrice, livePrice);
      visibleCandles.forEach((candle) => {
        lowest = Math.min(lowest, candle.low);
        highest = Math.max(highest, candle.high);
      });

      const padding = Math.max(0.000065, (highest - lowest) * 0.10);
      lowest -= padding;
      highest += padding;
      const range = Math.max(0.00015, highest - lowest);
      const yFor = (price) => plotBottom - ((price - lowest) / range) * (plotBottom - plotTop);
      const xFor = (index) => plotLeft + (index - startIndex) * step - scrollOffset + step / 2;

      context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
      context.clearRect(0, 0, width, height);
      context.fillStyle = '#0b1420';
      context.fillRect(0, 0, width, height);

      // Subtle, evenly spaced chart grid.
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

      // Supply and demand are anchored to the latest confirmed swing points.
      drawStructureZones(pivots, xFor, yFor, plotLeft, plotRight, plotTop, plotBottom, visibleCandles);

      // Fair Value Gaps are measured from the three-candle imbalance, and stop at mitigation.
      drawFvgZones(fvgZones, xFor, yFor, plotLeft, plotRight);

      // Natural OHLC candles: varied bodies, asymmetric shadows and a calm candle rhythm.
      const bodyWidth = Math.max(4.5, Math.min(8.5, step * 0.72));
      visibleCandles.forEach((candle) => {
        const x = xFor(candle.index);
        if (x < plotLeft - step || x > plotRight + step) return;
        const bullish = candle.close >= candle.open;
        const color = bullish ? '#c7f36b' : '#ff7787';
        const highY = yFor(candle.high);
        const lowY = yFor(candle.low);
        const openY = yFor(candle.open);
        const closeY = yFor(candle.close);

        context.strokeStyle = color;
        context.lineWidth = 1.1;
        context.beginPath();
        context.moveTo(Math.round(x) + 0.5, highY);
        context.lineTo(Math.round(x) + 0.5, lowY);
        context.stroke();

        const top = Math.min(openY, closeY);
        const bodyHeight = Math.max(1.25, Math.abs(closeY - openY));
        context.fillStyle = color;
        context.fillRect(Math.round(x - bodyWidth / 2), top, Math.round(bodyWidth), bodyHeight);
        context.fillStyle = bullish ? 'rgba(199, 243, 107, .12)' : 'rgba(255, 119, 135, .12)';
        context.fillRect(Math.round(x - bodyWidth / 2), top, Math.round(bodyWidth), Math.min(1, bodyHeight));
      });

      // TP and SL follow the active swing direction; the entry remains internal only.
      const currentY = yFor(livePrice);
      const targetLabelY = drawLevel(plotLeft, plotRight, yFor(targetPrice), 'TP', '#48d5c7', [5, 4], plotTop, plotBottom, [currentY]);
      drawLevel(plotLeft, plotRight, yFor(stopPrice), 'SL', '#ff985f', [5, 3], plotTop, plotBottom, [currentY, targetLabelY]);

      // Every confirmed two-sided pivot gets one arrow at the exact wick price. No text labels.
      pivots.highs.forEach((pivot) => {
        const x = xFor(pivot.index);
        if (x >= plotLeft && x <= plotRight) {
          drawPivotArrow(x, yFor(pivot.price), true, plotTop, plotBottom);
        }
      });
      pivots.lows.forEach((pivot) => {
        const x = xFor(pivot.index);
        if (x >= plotLeft && x <= plotRight) {
          drawPivotArrow(x, yFor(pivot.price), false, plotTop, plotBottom);
        }
      });

      // Current price guide and right-edge quote.
      context.save();
      context.strokeStyle = 'rgba(199, 243, 107, .82)';
      context.lineWidth = 1;
      context.setLineDash([2, 4]);
      context.beginPath();
      context.moveTo(plotLeft, currentY);
      context.lineTo(plotRight, currentY);
      context.stroke();
      context.setLineDash([]);
      const quoteY = Math.max(plotTop, Math.min(plotBottom - 18, currentY - 9));
      context.fillStyle = '#c7f36b';
      const quoteWidth = Math.max(54, width - plotRight - 10);
      context.fillRect(plotRight + 4, quoteY, quoteWidth, 18);
      context.fillStyle = '#10170b';
      context.font = '700 9px Inter, Arial, sans-serif';
      context.fillText(livePrice.toFixed(5), plotRight + 7, quoteY + 12);
      context.restore();

      if (priceOutput && timestamp - lastPricePaint > 90) {
        priceOutput.textContent = livePrice.toFixed(5);
        lastPricePaint = timestamp;
      }
      const sideOutput = root.querySelector('[data-cf-position-side]');
      if (sideOutput) {
        const isSell = position.side === 'sell';
        const sideText = isSell ? root.dataset.sellLabel : root.dataset.buyLabel;
        if (sideText && sideOutput.textContent !== sideText) sideOutput.textContent = sideText;
        sideOutput.classList.toggle('is-sell', isSell);
      }
      if (stopOutput) {
        const isLocked = position.side === 'buy'
          ? stopPrice >= entryPrice
          : stopPrice <= entryPrice;
        const nextText = isLocked ? root.dataset.lockedLabel : root.dataset.trailingLabel;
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
