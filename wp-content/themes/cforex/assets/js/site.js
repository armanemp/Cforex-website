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

    visit(document.body);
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
    activate(hasRegistrationErrors ? 'register' : 'login');
  });

  // CFOREX Atlas XAUUSD sample chart. The feed is illustrative, not connected to a broker.
  document.querySelectorAll('[data-cforex-chart-widget]').forEach((root) => {
    const canvas = root.querySelector('[data-cf-price-chart]');
    if (!canvas || canvas.dataset.initialized === 'true') return;
    const ctx = canvas.getContext('2d', { alpha: false });
    if (!ctx) return;
    canvas.dataset.initialized = 'true';

    const priceOutput = root.querySelector('[data-cf-live-price]');
    const sessionOutput = root.querySelector('[data-cf-session]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    // Seeded illustrative XAU/USD range only; this is not broker or historical market data.
    const DEMO_START_PRICE = 3650.25;
    const BAR_SECONDS = 300;
    const MAX_HISTORY = 240;
    // Major structure is deliberately slower than minor candle noise.
    const PIVOT_STRENGTH = 3;
    const MIN_MAJOR_SWING_BARS = 8;
    const MIN_MAJOR_SWING_DISTANCE = 5.5;
    const MAX_SIGNAL_CONFIRMATION_BARS = 12;
    const MAX_SIGNAL_MARKERS = 8;
    const MAX_TP_MARKERS = 6;
    const MIN_REWARD_RISK = 1.5;
    const MAX_STOP_ATR = 5.5;
    const SWING_ATR_FACTOR = 1.9;
    const STRUCTURE_BIAS_ATR_FACTOR = 0.12;
    const MIN_SIGNAL_GAP_BARS = 12;
    const MIN_SAME_SIDE_SIGNAL_GAP_BARS = 36;
    const SIGNAL_BREAK_LOOKBACK = 3;
    const SIGNAL_BODY_ATR_FACTOR = 0.22;
    const SIGNAL_MIN_EXTENSION_ATR = 0.20;
    const SIGNAL_MAX_EXTENSION_ATR = 2.4;
    const SCROLL_SPEED = 0.0075;
    const UP = '#35d5a2';
    const DOWN = '#ff647d';
    const TEAL = '#56d5e8';
    const ORANGE = '#ffbd72';
    const GRID = 'rgba(135,159,187,.13)';

    let width = 0;
    let height = 0;
    let pixelRatio = 1;
    let frameId = 0;
    let lastFrame = 0;
    let lastDomPaint = 0;
    let scrollOffset = 0;
    let randomState = (Date.now() ^ Math.floor(Math.random() * 0x100000000)) >>> 0;
    let isVisible = true;
    let isPageVisible = document.visibilityState !== 'hidden';
    let isRunning = false;
    let pointer = null;
    let chartBounds = null;
    let bars = [];
    let liveBar = null;
    let liveTrend = null;
    let atr = 2.8;
    let position = null;
    let pendingReversal = null;
    let signalMarkers = [];
    let tpMarkers = [];
    let historyReplayed = false;
    let lastSeenSignalIndex = -1;
    let scaleMin = null;
    let scaleMax = null;
    let structure = { swings: [], signals: [], gaps: [], orderBlocks: [], breakers: [], supply: null, demand: null, latestPivot: null };

    function clamp(value, minimum, maximum) {
      return Math.max(minimum, Math.min(maximum, value));
    }


    function nextRandom() {
      randomState = (Math.imul(randomState, 1664525) + 1013904223) >>> 0;
      return randomState / 4294967296;
    }

    function formatPrice(value) {
      return Number(value).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function formatTime(seconds) {
      const date = new Date(seconds * 1000);
      return String(date.getUTCHours()).padStart(2, '0') + ':' +
        String(date.getUTCMinutes()).padStart(2, '0');
    }

    function formatSession(seconds) {
      const date = new Date(seconds * 1000);
      const months = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
      return String(date.getUTCDate()).padStart(2, '0') + ' ' + months[date.getUTCMonth()] +
        ' ' + String(date.getUTCFullYear()).slice(-2) + ' · UTC';
    }


    function makeClosedBar(index, open, close, time, random) {
      const bodyHigh = Math.max(open, close);
      const bodyLow = Math.min(open, close);
      const body = Math.abs(close - open);
      const wickVolatility = 0.82 + random() * 0.72;
      const upperSpike = random() < 0.055 ? 0.65 + random() * 1.65 : 0;
      const lowerSpike = random() < 0.055 ? 0.65 + random() * 1.65 : 0;
      const upperWick = (0.16 + random() * 1.35) * wickVolatility + upperSpike + body * 0.16;
      const lowerWick = (0.16 + random() * 1.35) * wickVolatility + lowerSpike + body * 0.16;
      const high = bodyHigh + upperWick;
      const low = bodyLow - lowerWick;

      return {
        index,
        time,
        open,
        high: Math.max(high, bodyHigh),
        low: Math.min(low, bodyLow),
        close
      };
    }

    function buildHistory() {
      const result = [];
      const startTime = Math.floor(Date.UTC(2026, 11, 19, 7, 0, 0) / 1000);
      let randomState = (Date.now() ^ Math.floor(Math.random() * 0x100000000)) >>> 0;
      const random = () => {
        randomState = (Math.imul(randomState, 1664525) + 1013904223) >>> 0;
        return randomState / 4294967296;
      };

      // Directional regimes shape the broad market path; candle colour is driven
      // by volatility, short memory, pullbacks and rejection candles independently.
      let previousClose = DEMO_START_PRICE;
      let previousRegime = 0;
      let regimeDirection = 1;
      let regimeBarsLeft = 0;
      let regimeDrift = 0.35;
      let regimeVolatility = 1.3;
      let previousReturn = 0;
      let previousCandleDirection = 0;
      let sameDirectionRun = 0;

      for (let index = 0; index < 190; index += 1) {
        if (regimeBarsLeft <= 0) {
          regimeDirection = previousRegime === 0
            ? (random() < 0.5 ? 1 : -1)
            : (random() < 0.62 ? -previousRegime : previousRegime);
          const regimeLength = 11 + Math.floor(random() * 12);
          regimeBarsLeft = regimeLength;
          const regimeAmplitude = 5 + random() * 5;
          regimeDrift = regimeAmplitude / regimeLength;
          regimeVolatility = 1.0 + random() * 0.65;
          previousRegime = regimeDirection;
        }

        // A small opening variation avoids mechanically identical bars while
        // preserving continuity between neighbouring candles.
        const open = previousClose + (random() - 0.5) * 0.12;
        const shock = (
          random() + random() + random() + random() + random() + random() - 3
        ) * 2.05 * regimeVolatility;
        const shortMemory = clamp(previousReturn * 0.075, -0.22, 0.22);
        const ordinaryPullback = random() < 0.14
          ? -regimeDirection * (0.55 + random() * 1.20)
          : 0;

        // After a run of same-colour candles, increase the probability and size
        // of a counter candle. It is a soft pressure, never a forced alternation.
        let correctionPressure = 0;
        if (sameDirectionRun >= 3 && random() < 0.65) {
          correctionPressure -= previousCandleDirection * (0.65 + random() * 1.10);
        }
        if (sameDirectionRun >= 6 && random() < 0.85) {
          correctionPressure -= previousCandleDirection * (0.35 + random() * 0.55);
        }

        let candleMove = regimeDirection * regimeDrift * (0.60 + random() * 0.80) +
          shock + shortMemory + ordinaryPullback + correctionPressure;

        // Small real bodies (near-doji candles) and occasional news-like impulses
        // make the OHLC sequence less uniform without changing the trend regime.
        if (random() < 0.035) {
          candleMove = (candleMove >= 0 ? 1 : -1) * (0.025 + random() * 0.10);
        }
        if (random() < 0.018) {
          candleMove += (random() < 0.5 ? -1 : 1) * (1.4 + random() * 2.0);
        }

        const close = open + candleMove;
        const bar = makeClosedBar(
          index, open, close, startTime + index * BAR_SECONDS, random
        );
        result.push(bar);
        previousClose = close;
        previousReturn = candleMove;
        regimeBarsLeft -= 1;

        const candleDirection = close > open ? 1 : (close < open ? -1 : 0);
        if (candleDirection !== 0 && candleDirection === previousCandleDirection) {
          sameDirectionRun += 1;
        } else if (candleDirection !== 0) {
          sameDirectionRun = 1;
          previousCandleDirection = candleDirection;
        } else {
          sameDirectionRun = 0;
          previousCandleDirection = 0;
        }
      }

      return result;
    }

    function createLiveBar(previous) {
      const open = previous.close;
      return {
        index: previous.index + 1,
        time: previous.time + BAR_SECONDS,
        open,
        high: open,
        low: open,
        close: open
      };
    }

    function createLiveTrend() {
      const recent = bars[Math.max(0, bars.length - 12)];
      const latest = bars[bars.length - 1];
      const momentum = recent && latest ? latest.close - recent.close : 0;
      const momentumDirection = Math.abs(momentum) > 0.25 ? Math.sign(momentum) : (nextRandom() < 0.5 ? 1 : -1);
      const previousDirection = liveTrend ? liveTrend.direction : momentumDirection;
      const direction = nextRandom() < 0.62 ? -previousDirection : previousDirection;

      return {
        direction,
        barsRemaining: 12 + Math.floor(nextRandom() * 11),
        step: 0.0025 + nextRandom() * 0.0020,
        volatility: 1.0 + nextRandom() * 0.42
      };
    }

    function updateLiveBar(elapsed) {
      if (!liveBar || elapsed <= 0) return;
      if (!liveTrend) liveTrend = createLiveTrend();

      const frameScale = Math.min(45, elapsed) / 16.67;
      const noiseScale = Math.sqrt(frameScale);
      const noise = nextRandom() + nextRandom() + nextRandom() + nextRandom() - 2;
      const directionalMove = liveTrend.direction * liveTrend.step * frameScale;
      const randomMove = noise * 0.15 * liveTrend.volatility * noiseScale;
      const pullback = nextRandom() < 0.006 * frameScale
        ? -liveTrend.direction * (0.10 + nextRandom() * 0.28)
        : 0;
      const nextClose = liveBar.close + directionalMove + randomMove + pullback;
      const maxCandleMove = Math.max(5, atr * 2.8);

      // Intrabar noise competes with the regime bias; candles can close against
      // the broader trend, while multi-candle price structure remains visible.
      liveBar.close = clamp(
        nextClose,
        liveBar.open - maxCandleMove,
        liveBar.open + maxCandleMove
      );
      const wickNoise = 0.025 + nextRandom() * 0.055;
      liveBar.high = Math.max(liveBar.high, liveBar.close + wickNoise);
      liveBar.low = Math.min(liveBar.low, liveBar.close - wickNoise);
    }

    function calculateAtr(source, period) {
      let sum = 0;
      let count = 0;
      for (let i = Math.max(1, source.length - period); i < source.length; i += 1) {
        const bar = source[i];
        const previousClose = source[i - 1].close;
        sum += Math.max(
          bar.high - bar.low,
          Math.abs(bar.high - previousClose),
          Math.abs(bar.low - previousClose)
        );
        count += 1;
      }
      return count ? sum / count : 2.8;
    }

    function findMajorSwings(source) {
      const candidates = [];
      for (let i = PIVOT_STRENGTH; i < source.length - PIVOT_STRENGTH; i += 1) {
        const bar = source[i];
        const pivotAtr = calculateAtr(source.slice(0, i + 1), 14);
        let isHigh = true;
        let isLow = true;

        for (let offset = 1; offset <= PIVOT_STRENGTH; offset += 1) {
          // A pivot is not known until all three candles on its right have closed.
          if (bar.high < source[i - offset].high || bar.high <= source[i + offset].high) isHigh = false;
          if (bar.low > source[i - offset].low || bar.low >= source[i + offset].low) isLow = false;
          if (!isHigh && !isLow) break;
        }

        if (isHigh && isLow) {
          if (bar.close >= bar.open) isLow = false;
          else isHigh = false;
        }
        if (isHigh) candidates.push({ type: 'high', index: bar.index, price: bar.high, atr: pivotAtr });
        if (isLow) candidates.push({ type: 'low', index: bar.index, price: bar.low, atr: pivotAtr });
      }

      // Alternating ATR-sized pivots form a ZigZag structure. A same-side,
      // more-extreme candidate extends the active leg; small counter-swings
      // are ignored instead of being promoted to major structure.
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

        if (pivot.index - previous.index < MIN_MAJOR_SWING_BARS) return;
        const referenceAtr = Math.max(previous.atr || 0, pivot.atr || 0);
        const minimumReversal = Math.max(
          referenceAtr * SWING_ATR_FACTOR,
          MIN_MAJOR_SWING_DISTANCE
        );
        if (Math.abs(pivot.price - previous.price) >= minimumReversal) {
          major.push(pivot);
        }
      });

      // A lone first fractal is not enough evidence to call a major swing.
      return major.length >= 2 ? major.slice(-12) : [];
    }

    // Direction is directional only when both recent highs and lows confirm it.
    function getMarketBias(source, knownSwings) {
      const swings = Array.isArray(knownSwings) ? knownSwings : findMajorSwings(source);
      const highs = swings.filter((pivot) => pivot.type === 'high');
      const lows = swings.filter((pivot) => pivot.type === 'low');
      if (highs.length < 2 || lows.length < 2) return 'neutral';

      const margin = Math.max(calculateAtr(source, 14) * STRUCTURE_BIAS_ATR_FACTOR, 0.25);
      const previousHigh = highs[highs.length - 2];
      const latestHigh = highs[highs.length - 1];
      const previousLow = lows[lows.length - 2];
      const latestLow = lows[lows.length - 1];

      const higherHigh = latestHigh.price > previousHigh.price + margin;
      const higherLow = latestLow.price > previousLow.price + margin;
      const lowerHigh = latestHigh.price < previousHigh.price - margin;
      const lowerLow = latestLow.price < previousLow.price - margin;

      if (higherHigh && higherLow) return 'bullish';
      if (lowerHigh && lowerLow) return 'bearish';
      return 'neutral';
    }

    // Signals are emitted only from a confirmed major HL in a bullish structure
    // or a confirmed major LH in a bearish structure. Neutral/counter-trend
    // entries are intentionally suppressed.
    function findConfirmedReversalSignals(source, swings) {
      const signals = [];
      swings.forEach((pivot) => {
        const pivotPosition = source.findIndex((bar) => bar.index === pivot.index);
        if (pivotPosition < 0) return;

        const pivotBar = source[pivotPosition];
        const pivotAtr = pivot.atr || calculateAtr(source.slice(0, pivotPosition + 1), 14);
        const pivotBody = Math.abs(pivotBar.close - pivotBar.open);
        const rejectionWick = pivot.type === 'high'
          ? pivotBar.high - Math.max(pivotBar.open, pivotBar.close)
          : Math.min(pivotBar.open, pivotBar.close) - pivotBar.low;
        if (rejectionWick < Math.max(pivotBody * 0.45, pivotAtr * 0.12)) return;

        const firstConfirmation = pivotPosition + PIVOT_STRENGTH;
        const lastConfirmation = Math.min(
          source.length - 1,
          pivotPosition + MAX_SIGNAL_CONFIRMATION_BARS
        );

        for (let i = firstConfirmation; i <= lastConfirmation; i += 1) {
          const bar = source[i];
          const prefix = source.slice(0, i + 1);
          const confirmationAtr = calculateAtr(prefix, 14);
          const body = Math.abs(bar.close - bar.open);
          if (body < confirmationAtr * SIGNAL_BODY_ATR_FACTOR) continue;

          // Recompute the structure using data available at this exact candle.
          // This prevents a future-confirmed pivot from backdating an entry.
          const knownSwings = findMajorSwings(prefix);
          const confirmedPivot = knownSwings.find(
            (item) => item.type === pivot.type && item.index === pivot.index
          );
          if (!confirmedPivot) continue;

          const side = pivot.type === 'high' ? 'sell' : 'buy';
          const marketBias = getMarketBias(prefix, knownSwings);
          if (marketBias !== (side === 'buy' ? 'bullish' : 'bearish')) continue;

          const sameSideSwings = knownSwings.filter((item) => item.type === pivot.type);
          if (sameSideSwings.length < 2) continue;
          const latestSameSide = sameSideSwings[sameSideSwings.length - 1];
          const previousSameSide = sameSideSwings[sameSideSwings.length - 2];
          if (latestSameSide.index !== pivot.index) continue;

          const structureMargin = Math.max(
            confirmationAtr * STRUCTURE_BIAS_ATR_FACTOR,
            0.25
          );
          if (side === 'buy' &&
              latestSameSide.price <= previousSameSide.price + structureMargin) continue;
          if (side === 'sell' &&
              latestSameSide.price >= previousSameSide.price - structureMargin) continue;

          const previousBars = prefix.slice(-SIGNAL_BREAK_LOOKBACK - 1, -1);
          if (previousBars.length !== SIGNAL_BREAK_LOOKBACK) continue;

          let confirmed = false;
          if (side === 'sell') {
            const localSupport = Math.min(...previousBars.map((item) => item.low));
            const extension = pivot.price - bar.close;
            confirmed = bar.close < bar.open &&
              bar.close < localSupport - confirmationAtr * 0.08 &&
              extension >= Math.max(pivotAtr * SIGNAL_MIN_EXTENSION_ATR, 0.65) &&
              extension <= pivotAtr * SIGNAL_MAX_EXTENSION_ATR;
          } else {
            const localResistance = Math.max(...previousBars.map((item) => item.high));
            const extension = bar.close - pivot.price;
            confirmed = bar.close > bar.open &&
              bar.close > localResistance + confirmationAtr * 0.08 &&
              extension >= Math.max(pivotAtr * SIGNAL_MIN_EXTENSION_ATR, 0.65) &&
              extension <= pivotAtr * SIGNAL_MAX_EXTENSION_ATR;
          }
          if (!confirmed) continue;

          // The opposing major swing must predate the pivot and provide a valid
          // structural target. Stops remain fixed beyond the signal's own swing.
          const targetSwing = [...knownSwings].reverse().find(
            (item) => item.type !== pivot.type && item.index < pivot.index
          );
          if (!targetSwing) continue;

          const setup = openDemoPosition(
            bar.close, side, confirmationAtr, pivot, targetSwing, bar.index
          );
          if (!setup) continue;

          const markerOffset = Math.max(confirmationAtr * 0.20, 0.8);
          signals.push({
            ...setup,
            type: pivot.type,
            index: bar.index,
            price: pivot.type === 'high'
              ? bar.high + markerOffset
              : bar.low - markerOffset,
            pivotIndex: pivot.index,
            pivotPrice: pivot.price
          });
          break;
        }
      });

      signals.sort((a, b) => a.index - b.index);
      const separated = [];
      signals.forEach((signal) => {
        if (separated.some((item) => item.pivotIndex === signal.pivotIndex)) return;
        const previous = separated[separated.length - 1];
        const gap = previous ? signal.index - previous.index : Infinity;
        if (previous && gap < MIN_SIGNAL_GAP_BARS) return;
        const lastSameSideIndex = separated.reduce(
          (latest, item) => item.side === signal.side ? Math.max(latest, item.index) : latest,
          -Infinity
        );
        if (signal.index - lastSameSideIndex < MIN_SAME_SIDE_SIGNAL_GAP_BARS) return;
        separated.push(signal);
      });
      return separated.slice(-12);
    }

    function findFvgZones(source, averageRange) {
      const zones = [];
      const minimumGap = Math.max(averageRange * 0.14, 0.35);
      const start = Math.max(2, source.length - 90);

      for (let i = start; i < source.length; i += 1) {
        const first = source[i - 2];
        const third = source[i];

        if (third.low > first.high + minimumGap) {
          let mitigatedAt = null;
          for (let j = i + 1; j < source.length; j += 1) {
            if (source[j].low <= first.high) {
              mitigatedAt = source[j].index;
              break;
            }
          }
          zones.push({
            type: 'bullish',
            index: third.index,
            lower: first.high,
            upper: third.low,
            endIndex: mitigatedAt === null ? source[source.length - 1].index + 7 : mitigatedAt,
            mitigated: mitigatedAt !== null
          });
        }

        if (third.high < first.low - minimumGap) {
          let mitigatedAt = null;
          for (let j = i + 1; j < source.length; j += 1) {
            if (source[j].high >= first.low) {
              mitigatedAt = source[j].index;
              break;
            }
          }
          zones.push({
            type: 'bearish',
            index: third.index,
            lower: third.high,
            upper: first.low,
            endIndex: mitigatedAt === null ? source[source.length - 1].index + 7 : mitigatedAt,
            mitigated: mitigatedAt !== null
          });
        }
      }
      return zones.slice(-5);
    }

    // Lightweight visual approximation of the packaged OB/Breaker concepts.
    // The homepage feed is synthetic and this layer is illustrative, not the
    // exact MT5 engine or live market data.
    function findOrderBlockZones(source) {
      const orderBlocks = [];
      const breakers = [];
      const usedOrigins = new Set();
      const start = Math.max(12, source.length - 110);

      for (let i = start + 8; i < source.length; i += 1) {
        const bar = source[i];
        const prefix = source.slice(0, i);
        const atrAt = calculateAtr(source.slice(0, i + 1), 14);
        const body = Math.abs(bar.close - bar.open);
        if (body < atrAt * 0.90) continue;

        const prior = source.slice(Math.max(start, i - 8), i);
        if (prior.length < 5) continue;
        const priorHigh = Math.max(...prior.map((item) => item.high));
        const priorLow = Math.min(...prior.map((item) => item.low));
        const bullishBreak = bar.close > bar.open && bar.close > priorHigh + atrAt * 0.08;
        const bearishBreak = bar.close < bar.open && bar.close < priorLow - atrAt * 0.08;
        if (!bullishBreak && !bearishBreak) continue;

        const originFrom = Math.max(start, i - 6);
        let origin = -1;
        for (let j = i - 1; j >= originFrom; j -= 1) {
          const candidate = source[j];
          if (bullishBreak && candidate.close < candidate.open) { origin = j; break; }
          if (bearishBreak && candidate.close > candidate.open) { origin = j; break; }
        }
        if (origin < 0 || usedOrigins.has(source[origin].index)) continue;
        usedOrigins.add(source[origin].index);

        const base = source[origin];
        const bullish = bullishBreak;
        const zone = {
          type: bullish ? 'bullish' : 'bearish',
          index: base.index,
          top: bullish ? Math.max(base.open, base.close) : base.high,
          bottom: bullish ? base.low : Math.min(base.open, base.close),
          mitigated: false,
          breakIndex: null
        };
        let brokenAt = -1;

        for (let k = i + 1; k < source.length; k += 1) {
          const later = source[k];
          if (later.high >= zone.bottom && later.low <= zone.top) zone.mitigated = true;
          if ((bullish && later.close < zone.bottom - atrAt * 0.05) ||
              (!bullish && later.close > zone.top + atrAt * 0.05)) {
            brokenAt = k;
            break;
          }
        }

        if (brokenAt >= 0) {
          breakers.push({
            type: bullish ? 'bearish' : 'bullish',
            index: zone.index,
            breakIndex: source[brokenAt].index,
            top: zone.top,
            bottom: zone.bottom
          });
        } else {
          orderBlocks.push(zone);
        }
      }

      orderBlocks.sort((a, b) => a.index - b.index);
      breakers.sort((a, b) => a.breakIndex - b.breakIndex);
      return {
        orderBlocks: orderBlocks.slice(-3),
        breakers: breakers.slice(-3)
      };
    }

    function openDemoPosition(entry, side, averageRange, stopSwing, targetSwing, barIndex, bufferOverride) {
      if (!stopSwing || !targetSwing) return null;
      const isBuy = side === 'buy';
      const buffer = Number.isFinite(bufferOverride) ? bufferOverride : Math.max(averageRange * 0.42, 1.2);
      const stop = isBuy ? stopSwing.price - buffer : stopSwing.price + buffer;
      const target = isBuy ? targetSwing.price - buffer : targetSwing.price + buffer;
      const riskDistance = isBuy ? entry - stop : stop - entry;
      const rewardDistance = isBuy ? target - entry : entry - target;
      const rewardRisk = riskDistance > 0 ? rewardDistance / riskDistance : 0;
      // No arbitrary fallback stop: if structure cannot support the setup, do not signal.
      if (!Number.isFinite(stop) || !Number.isFinite(target) ||
          riskDistance < Math.max(averageRange * 0.55, 1) ||
          riskDistance > averageRange * MAX_STOP_ATR ||
          rewardDistance <= 0 || rewardRisk < MIN_REWARD_RISK) return null;
      return {
        side, entry, stop, target,
        stopSwing: { type: stopSwing.type, index: stopSwing.index, price: stopSwing.price },
        targetSwing: { type: targetSwing.type, index: targetSwing.index, price: targetSwing.price },
        buffer, averageRange, rewardRisk, openedBar: barIndex
      };
    }

    function positionFromSignal(signal) {
      return {
        side: signal.side, entry: signal.entry, stop: signal.stop, target: signal.target,
        stopSwing: signal.stopSwing, targetSwing: signal.targetSwing,
        buffer: signal.buffer, averageRange: signal.averageRange,
        rewardRisk: signal.rewardRisk, openedBar: signal.openedBar
      };
    }

    function recordSignalMarker(signal, kind) {
      signalMarkers.push({ index: signal.index, type: signal.type, side: signal.side, price: signal.price, kind: kind || 'entry' });
      signalMarkers = signalMarkers.slice(-MAX_SIGNAL_MARKERS);
    }

    function recordTakeProfitMarker(bar, level, type) {
      tpMarkers.push({ index: bar.index, price: level, type });
      tpMarkers = tpMarkers.slice(-MAX_TP_MARKERS);
    }

    function tryPendingReversal(bar) {
      if (!pendingReversal || !bar) return false;
      const pending = pendingReversal;
      const age = bar.index - pending.createdBar;
      if (age < 0) return false;
      if (age > 6) { pendingReversal = null; return false; }
      const isSell = pending.side === 'sell';
      const invalidated = isSell
        ? bar.high >= pending.stopSwing.price + pending.buffer
        : bar.low <= pending.stopSwing.price - pending.buffer;
      if (invalidated) { pendingReversal = null; return false; }
      const body = Math.abs(bar.close - bar.open);
      const hasBody = body >= pending.averageRange * 0.18;
      const rejected = isSell
        ? bar.close < bar.open && bar.close < pending.level - pending.averageRange * 0.03
        : bar.close > bar.open && bar.close > pending.level + pending.averageRange * 0.03;
      if (!hasBody || !rejected) return false;
      const nextPosition = openDemoPosition(
        bar.close, pending.side, pending.averageRange,
        pending.stopSwing, pending.targetSwing, bar.index, pending.buffer
      );
      pendingReversal = null;
      if (!nextPosition) return false;
      position = nextPosition;
      const markerOffset = Math.max(pending.averageRange * 0.20, 0.8);
      recordSignalMarker({
        index: bar.index, type: isSell ? 'high' : 'low', side: pending.side,
        price: isSell ? bar.high + markerOffset : bar.low - markerOffset
      }, 'tp-reversal');
      return true;
    }

    function advancePosition(bar) {
      if (!bar) return;
      if (!position) {
        if (pendingReversal) tryPendingReversal(bar);
        return;
      }
      if (bar.index <= position.openedBar) return;
      const current = position;
      const isBuy = current.side === 'buy';
      const stopTouched = isBuy ? bar.low <= current.stop : bar.high >= current.stop;
      const targetTouched = isBuy ? bar.high >= current.target : bar.low <= current.target;
      // If both levels were crossed inside one OHLC candle, stop wins conservatively.
      if (stopTouched) { position = null; pendingReversal = null; return; }
      if (targetTouched) {
        const reverseSide = isBuy ? 'sell' : 'buy';
        recordTakeProfitMarker(bar, current.target, isBuy ? 'high' : 'low');
        position = null;
        pendingReversal = {
          side: reverseSide, level: current.target,
          stopSwing: current.targetSwing, targetSwing: current.stopSwing,
          buffer: current.buffer, averageRange: current.averageRange,
          createdBar: bar.index
        };
        // Same-candle reversal is allowed only if price rejects the target in that candle.
        tryPendingReversal(bar);
      }
    }

    function seedHistoricalCycle(signals) {
      position = null; pendingReversal = null; signalMarkers = []; tpMarkers = [];
      const signalByIndex = new Map();
      signals.forEach(signal => signalByIndex.set(signal.index, signal));
      bars.forEach(bar => {
        if (position || pendingReversal) advancePosition(bar);
        if (!position && !pendingReversal) {
          const signal = signalByIndex.get(bar.index);
          if (signal) { position = positionFromSignal(signal); recordSignalMarker(signal, 'entry'); }
        }
      });
      lastSeenSignalIndex = signals.reduce((latest,signal)=>Math.max(latest,signal.index),lastSeenSignalIndex);
      historyReplayed = true;
    }

    function refreshStructure() {
      atr = calculateAtr(bars, 14);
      const swings = findMajorSwings(bars);
      const signals = findConfirmedReversalSignals(bars, swings);
      const gaps = findFvgZones(bars, atr);
      const marketZones = findOrderBlockZones(bars);
      const latestHigh = [...swings].reverse().find(pivot=>pivot.type==='high') || null;
      const latestLow = [...swings].reverse().find(pivot=>pivot.type==='low') || null;
      const latestPivot = swings[swings.length-1] || null;
      if (!historyReplayed) {
        seedHistoricalCycle(signals);
      } else {
        const freshSignals = signals.filter(signal=>signal.index>lastSeenSignalIndex);
        freshSignals.forEach(signal=>{
          if (!position && !pendingReversal) {
            position = positionFromSignal(signal);
            recordSignalMarker(signal,'entry');
          }
          lastSeenSignalIndex = Math.max(lastSeenSignalIndex,signal.index);
        });
      }
      structure = {
        swings, signals: signalMarkers, gaps,
        orderBlocks: marketZones.orderBlocks,
        breakers: marketZones.breakers,
        latestPivot,
        supply: latestHigh ? {price:latestHigh.price,index:latestHigh.index} : null,
        demand: latestLow ? {price:latestLow.price,index:latestLow.index} : null
      };
    }

    function niceStep(value) {
      const power = Math.pow(10, Math.floor(Math.log10(Math.max(value, 0.01))));
      const fraction = value / power;
      const nice = fraction <= 1 ? 1 : fraction <= 2 ? 2 : fraction <= 2.5 ? 2.5 : fraction <= 5 ? 5 : 10;
      return nice * power;
    }

    function drawPill(x, y, label, color, railWidth) {
      const boxHeight = 18;
      ctx.font = '700 8px Inter, Arial, sans-serif';
      const boxWidth = Math.min(railWidth - 7, ctx.measureText(label).width + 11);
      ctx.fillStyle = 'rgba(5,12,20,.98)';
      ctx.fillRect(x, y, boxWidth, boxHeight);
      ctx.strokeStyle = color;
      ctx.lineWidth = 1;
      ctx.strokeRect(x + 0.5, y + 0.5, boxWidth - 1, boxHeight - 1);
      ctx.fillStyle = color;
      ctx.fillText(label, x + 5, y + 12);
    }

    function drawPriceRailTags(items, axisX, axisWidth, plotTop, plotBottom, plotRight) {
      const tagHeight = 18;
      const gap = 3;
      const minTop = plotTop + 2;
      const maxTop = plotBottom - tagHeight - 2;
      const placed = items
        .filter((item) => Number.isFinite(item.y))
        .sort((a, b) => a.y - b.y)
        .map((item) => ({ ...item, top: clamp(item.y - tagHeight / 2, minTop, maxTop) }));

      for (let i = 1; i < placed.length; i += 1) {
        placed[i].top = Math.max(placed[i].top, placed[i - 1].top + tagHeight + gap);
      }
      if (placed.length && placed[placed.length - 1].top > maxTop) {
        const overflow = placed[placed.length - 1].top - maxTop;
        placed.forEach((item) => { item.top -= overflow; });
        for (let i = placed.length - 2; i >= 0; i -= 1) {
          placed[i].top = Math.min(placed[i].top, placed[i + 1].top - tagHeight - gap);
        }
      }
      if (placed.length && placed[0].top < minTop) {
        placed[0].top = minTop;
        for (let i = 1; i < placed.length; i += 1) {
          placed[i].top = Math.max(placed[i].top, placed[i - 1].top + tagHeight + gap);
        }
      }

      placed.forEach((item) => {
        ctx.save();
        ctx.strokeStyle = item.color;
        ctx.globalAlpha = 0.72;
        ctx.lineWidth = 1;
        ctx.setLineDash([2, 3]);
        ctx.beginPath();
        ctx.moveTo(plotRight + 1, item.y);
        ctx.lineTo(axisX + 4, item.top + tagHeight / 2);
        ctx.stroke();
        ctx.setLineDash([]);
        drawPill(axisX + 4, item.top, item.label, item.color, axisWidth - 5);
        ctx.restore();
      });
      return placed;
    }

    function drawSignalMarker(x, y, type, plotTop, plotBottom) {
      const isSell = type === 'high';
      if (x < chartBounds.plotLeft + 5 || x > chartBounds.plotRight - 5) return;
      const color = isSell ? ORANGE : '#70b7ff';
      const markerY = clamp(y, plotTop + 29, plotBottom - 29);
      const label = isSell ? 'SELL' : 'BUY';
      const labelWidth = 38;
      const labelX = clamp(x + 10, chartBounds.plotLeft + 3, chartBounds.plotRight - labelWidth - 3);
      const labelY = clamp(isSell ? markerY - 29 : markerY + 13, plotTop + 3, plotBottom - 20);

      ctx.save();
      ctx.strokeStyle = color;
      ctx.fillStyle = color;
      ctx.lineWidth = 2.8;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      ctx.shadowColor = color;
      ctx.shadowBlur = 6;

      if (isSell) {
        ctx.beginPath();
        ctx.moveTo(x, markerY - 26);
        ctx.lineTo(x, markerY - 9);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(x - 7, markerY - 11);
        ctx.lineTo(x, markerY);
        ctx.lineTo(x + 7, markerY - 11);
        ctx.closePath();
        ctx.fill();
      } else {
        ctx.beginPath();
        ctx.moveTo(x, markerY + 26);
        ctx.lineTo(x, markerY + 9);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(x - 7, markerY + 11);
        ctx.lineTo(x, markerY);
        ctx.lineTo(x + 7, markerY + 11);
        ctx.closePath();
        ctx.fill();
      }

      ctx.shadowBlur = 0;
      ctx.fillStyle = 'rgba(5,12,20,.96)';
      ctx.fillRect(labelX, labelY, labelWidth, 17);
      ctx.strokeStyle = color;
      ctx.lineWidth = 1;
      ctx.strokeRect(labelX + 0.5, labelY + 0.5, labelWidth - 1, 16);
      ctx.fillStyle = color;
      ctx.font = '800 8px Inter, Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(label, labelX + labelWidth / 2, labelY + 11.5);
      ctx.restore();
    }

    function drawTakeProfitMarker(x, y, plotTop, plotBottom) {
      if (x < chartBounds.plotLeft + 5 || x > chartBounds.plotRight - 5 ||
          y < plotTop + 8 || y > plotBottom - 8) return;
      ctx.save();
      ctx.fillStyle = TEAL;
      ctx.strokeStyle = '#07121b';
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(x, y - 5); ctx.lineTo(x + 5, y);
      ctx.lineTo(x, y + 5); ctx.lineTo(x - 5, y);
      ctx.closePath(); ctx.fill(); ctx.stroke();
      ctx.font = '700 7px Inter, Arial, sans-serif';
      ctx.textAlign = 'left'; ctx.fillStyle = TEAL;
      ctx.fillText('TP', x + 7, y + 2);
      ctx.restore();
    }

    function drawStructureZones(xFor, yFor, plotRight, plotTop, plotBottom) {
      const depth = Math.max(atr * 0.58, 1.0);
      // The reference screenshot shows several long structure bands. Draw only
      // the latest confirmed alternating swings, not every minor pivot.
      const pivots = (structure.swings || []).slice(-6).slice(-4);
      pivots.forEach((pivot) => {
        const isSupply = pivot.type === 'high';
        const zone = {
          item: pivot,
          top: isSupply ? pivot.price : pivot.price + depth,
          bottom: isSupply ? pivot.price - depth : pivot.price,
          fill: isSupply ? 'rgba(255,173,98,.055)' : 'rgba(50,197,210,.055)',
          line: isSupply ? 'rgba(255,173,98,.24)' : 'rgba(50,197,210,.24)'
        };
        const x = Math.max(chartBounds.plotLeft, xFor(zone.item.index));
        if (x >= plotRight) return;
        const top = clamp(yFor(zone.top), plotTop, plotBottom);
        const bottom = clamp(yFor(zone.bottom), plotTop, plotBottom);
        const y = Math.min(top, bottom);
        const h = Math.abs(bottom - top);
        if (h < 1) return;
        ctx.fillStyle = zone.fill;
        ctx.fillRect(x, y, plotRight - x, h);
        ctx.strokeStyle = zone.line;
        ctx.lineWidth = 1;
        ctx.setLineDash([3, 5]);
        ctx.beginPath();
        ctx.moveTo(x, top);
        ctx.lineTo(plotRight, top);
        ctx.moveTo(x, bottom);
        ctx.lineTo(plotRight, bottom);
        ctx.stroke();
        ctx.setLineDash([]);
      });
    }

    function drawOrderBlockZones(xFor, yFor, plotRight, plotTop, plotBottom) {
      (structure.orderBlocks || []).forEach((zone) => {
        const left = Math.max(chartBounds.plotLeft, xFor(zone.index));
        if (left >= plotRight) return;
        const top = clamp(yFor(zone.top), plotTop, plotBottom);
        const bottom = clamp(yFor(zone.bottom), plotTop, plotBottom);
        const y = Math.min(top, bottom);
        const h = Math.abs(bottom - top);
        if (h < 1) return;
        const bullish = zone.type === 'bullish';
        ctx.save();
        ctx.fillStyle = bullish
          ? (zone.mitigated ? 'rgba(50,197,210,.035)' : 'rgba(50,197,210,.075)')
          : (zone.mitigated ? 'rgba(255,173,98,.035)' : 'rgba(255,173,98,.075)');
        ctx.fillRect(left, y, plotRight - left, h);
        ctx.strokeStyle = bullish ? 'rgba(50,197,210,.38)' : 'rgba(255,173,98,.38)';
        ctx.lineWidth = 1;
        ctx.setLineDash([2, 4]);
        ctx.strokeRect(left + 0.5, y + 0.5, Math.max(1, plotRight - left - 1), Math.max(1, h - 1));
        ctx.setLineDash([]);
        ctx.font = '700 7px Inter, Arial, sans-serif';
        ctx.textAlign = 'left';
        ctx.fillStyle = bullish ? 'rgba(106,218,206,.82)' : 'rgba(255,190,135,.82)';
        ctx.fillText('OB', Math.min(plotRight - 16, left + 4), Math.min(plotBottom - 3, y + 10));
        ctx.restore();
      });
    }

    function drawBreakerZones(xFor, yFor, plotRight, plotTop, plotBottom) {
      (structure.breakers || []).forEach((zone) => {
        const left = Math.max(chartBounds.plotLeft, xFor(zone.breakIndex));
        if (left >= plotRight) return;
        const top = clamp(yFor(zone.top), plotTop, plotBottom);
        const bottom = clamp(yFor(zone.bottom), plotTop, plotBottom);
        const y = Math.min(top, bottom);
        const h = Math.abs(bottom - top);
        if (h < 1) return;
        const bullish = zone.type === 'bullish';
        ctx.save();
        ctx.fillStyle = bullish ? 'rgba(112,183,255,.065)' : 'rgba(239,83,80,.055)';
        ctx.fillRect(left, y, plotRight - left, h);
        ctx.strokeStyle = bullish ? 'rgba(112,183,255,.46)' : 'rgba(239,83,80,.42)';
        ctx.lineWidth = 1;
        ctx.setLineDash([4, 3]);
        ctx.strokeRect(left + 0.5, y + 0.5, Math.max(1, plotRight - left - 1), Math.max(1, h - 1));
        ctx.setLineDash([]);
        ctx.font = '700 7px Inter, Arial, sans-serif';
        ctx.textAlign = 'left';
        ctx.fillStyle = bullish ? 'rgba(137,195,255,.9)' : 'rgba(255,137,132,.88)';
        ctx.fillText('BRK', Math.min(plotRight - 22, left + 4), Math.min(plotBottom - 3, y + 10));
        ctx.restore();
      });
    }

    function getSwingStructureLabel(pivot, swings) {
      const previous = [...swings].reverse().find(
        (item) => item.type === pivot.type && item.index < pivot.index
      );
      if (!previous) return pivot.type === 'high' ? 'SH' : 'SL';

      const margin = Math.max(
        (pivot.atr || 0) * STRUCTURE_BIAS_ATR_FACTOR,
        0.25
      );
      const difference = pivot.price - previous.price;
      if (pivot.type === 'high') {
        if (difference > margin) return 'HH';
        if (difference < -margin) return 'LH';
        return 'EQH';
      }
      if (difference > margin) return 'HL';
      if (difference < -margin) return 'LL';
      return 'EQL';
    }

    function drawSwingPath(pivots, xFor, yFor, plotLeft, plotRight) {
      const points = (pivots || []).slice(-8).map((pivot) => ({
        x: xFor(pivot.index),
        y: yFor(pivot.price)
      })).filter((point) => point.x >= plotLeft - 24 && point.x <= plotRight + 24);
      if (points.length < 2) return;

      ctx.save();
      ctx.strokeStyle = 'rgba(86, 190, 186, .38)';
      ctx.lineWidth = 1.35;
      ctx.setLineDash([3, 4]);
      ctx.lineJoin = 'round';
      ctx.beginPath();
      points.forEach((point, index) => {
        if (index === 0) ctx.moveTo(point.x, point.y);
        else ctx.lineTo(point.x, point.y);
      });
      ctx.stroke();
      ctx.restore();
    }

    function drawSwingMarker(x, y, type, plotTop, plotBottom, label) {
      if (x < chartBounds.plotLeft + 3 || x > chartBounds.plotRight - 3) return;
      const isHigh = type === 'high';
      const color = isHigh ? '#e66b70' : '#48c49d';
      const markerY = clamp(y, plotTop + 5, plotBottom - 5);
      ctx.save();
      ctx.strokeStyle = color;
      ctx.fillStyle = color;
      ctx.lineWidth = 1.65;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      ctx.beginPath();
      if (isHigh) {
        ctx.moveTo(x, markerY - 12);
        ctx.lineTo(x, markerY - 3);
        ctx.moveTo(x - 4, markerY - 7);
        ctx.lineTo(x, markerY - 2);
        ctx.lineTo(x + 4, markerY - 7);
      } else {
        ctx.moveTo(x, markerY + 12);
        ctx.lineTo(x, markerY + 3);
        ctx.moveTo(x - 4, markerY + 7);
        ctx.lineTo(x, markerY + 2);
        ctx.lineTo(x + 4, markerY + 7);
      }
      ctx.stroke();

      if (label) {
        ctx.font = '700 9px Inter, Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.shadowColor = 'rgba(0, 0, 0, .9)';
        ctx.shadowBlur = 3;
        ctx.fillText(label, x, isHigh
          ? Math.max(plotTop + 8, markerY - 19)
          : Math.min(plotBottom - 8, markerY + 19));
      }
      ctx.restore();
    }

    function drawFvgZones(xFor, yFor, plotRight, plotTop, plotBottom) {
      structure.gaps.forEach((zone) => {
        const left = Math.max(chartBounds.plotLeft, xFor(zone.index - 2));
        const right = Math.min(plotRight, xFor(zone.endIndex));
        if (right <= left) return;
        const top = clamp(Math.min(yFor(zone.upper), yFor(zone.lower)), plotTop, plotBottom);
        const bottom = clamp(Math.max(yFor(zone.upper), yFor(zone.lower)), plotTop, plotBottom);
        if (bottom - top < 1) return;
        const bullish = zone.type === 'bullish';
        ctx.save();
        ctx.fillStyle = bullish
          ? (zone.mitigated ? 'rgba(50,197,210,.035)' : 'rgba(50,197,210,.10)')
          : (zone.mitigated ? 'rgba(167,139,250,.035)' : 'rgba(167,139,250,.10)');
        ctx.fillRect(left, top, right - left, bottom - top);
        ctx.strokeStyle = bullish ? 'rgba(50,197,210,.5)' : 'rgba(167,139,250,.5)';
        ctx.lineWidth = 1;
        ctx.setLineDash([3, 4]);
        ctx.strokeRect(left + 0.5, top + 0.5, Math.max(1, right - left - 1), Math.max(1, bottom - top - 1));
        ctx.restore();
      });
    }

    function drawCandles(source, xFor, yFor, step, plotLeft, plotRight) {
      const candleWidth = Math.max(5.2, Math.min(13.8, step * 0.82));
      source.forEach((bar) => {
        const x = xFor(bar.index);
        if (x < plotLeft - step || x > plotRight + step) return;
        const bullish = bar.close > bar.open;
        const bearish = bar.close < bar.open;
        const color = bullish ? UP : (bearish ? DOWN : '#8998a8');
        const wickColor = bullish
          ? 'rgba(68,190,174,.96)'
          : (bearish ? 'rgba(239,83,80,.96)' : 'rgba(137,152,168,.96)');
        const highY = yFor(bar.high);
        const lowY = yFor(bar.low);
        const openY = yFor(bar.open);
        const closeY = yFor(bar.close);
        const bodyTop = Math.min(openY, closeY);
        const bodyHeight = Math.max(1, Math.abs(closeY - openY));

        ctx.strokeStyle = wickColor;
        ctx.lineWidth = 1.15;
        ctx.beginPath();
        ctx.moveTo(Math.round(x) + 0.5, highY);
        ctx.lineTo(Math.round(x) + 0.5, lowY);
        ctx.stroke();

        ctx.fillStyle = color;
        ctx.fillRect(Math.round(x - candleWidth / 2), bodyTop, Math.round(candleWidth), bodyHeight);
        ctx.strokeStyle = bullish ? 'rgba(89,211,190,.9)' : 'rgba(255,122,116,.9)';
        ctx.lineWidth = 0.75;
        ctx.strokeRect(
          Math.round(x - candleWidth / 2) + 0.5,
          bodyTop + 0.5,
          Math.max(1, Math.round(candleWidth) - 1),
          Math.max(1, bodyHeight - 1)
        );
      });
    }

    function drawMovingAverage(source, xFor, yFor, plotLeft, plotRight) {
      if (!Array.isArray(source) || source.length < 21) return;
      const multiplier = 2 / 22;
      let average = source[0].close;
      const points = [];
      source.forEach((bar) => {
        average = (bar.close - average) * multiplier + average;
        const x = xFor(bar.index);
        if (x >= plotLeft - 8 && x <= plotRight + 8) points.push({ x, y: yFor(average) });
      });
      if (points.length < 2) return;

      ctx.save();
      ctx.beginPath();
      points.forEach((point, index) => {
        if (index === 0) ctx.moveTo(point.x, point.y);
        else ctx.lineTo(point.x, point.y);
      });
      ctx.strokeStyle = 'rgba(112,190,255,.95)';
      ctx.lineWidth = 1.65;
      ctx.lineJoin = 'round';
      ctx.lineCap = 'round';
      ctx.shadowColor = 'rgba(72,159,237,.25)';
      ctx.shadowBlur = 7;
      ctx.stroke();
      ctx.restore();
    }

    function drawCrosshair(plotLeft, plotRight, plotTop, plotBottom) {
      if (!pointer || pointer.x < plotLeft || pointer.x > plotRight ||
          pointer.y < plotTop || pointer.y > plotBottom) return;
      ctx.save();
      ctx.strokeStyle = 'rgba(206,220,235,.62)';
      ctx.lineWidth = 1;
      ctx.setLineDash([3, 4]);
      ctx.beginPath();
      ctx.moveTo(pointer.x + 0.5, plotTop);
      ctx.lineTo(pointer.x + 0.5, plotBottom);
      ctx.moveTo(plotLeft, pointer.y + 0.5);
      ctx.lineTo(plotRight, pointer.y + 0.5);
      ctx.stroke();
      ctx.setLineDash([]);
      ctx.restore();
    }

    function draw(timestamp, elapsed) {
      if (!width || !height || !liveBar) return;
      if (elapsed > 0) {
        scrollOffset += elapsed * SCROLL_SPEED;
        updateLiveBar(elapsed);
      }

      const axisWidth = clamp(width * 0.15, 84, 96);
      const plotLeft = width < 440 ? 12 : 17;
      const axisX = width - axisWidth;
      const plotRight = axisX - 1;
      const plotTop = 39;
      const timeAxisHeight = 27;
      const plotBottom = height - timeAxisHeight - 5;
      const plotWidth = plotRight - plotLeft;
      const step = clamp(plotWidth / 35, 9, 17);
      const futureGap = step * 4.5;

      while (scrollOffset >= step) {
        scrollOffset -= step;
        const completedBar = {
          index: liveBar.index,
          time: liveBar.time,
          open: liveBar.open,
          high: liveBar.high,
          low: liveBar.low,
          close: liveBar.close
        };

        // Evaluate exits once the complete candle is known, never against a partial wick.
        advancePosition(completedBar);
        bars.push(completedBar);
        if (bars.length > MAX_HISTORY) bars.shift();
        if (liveTrend) liveTrend.barsRemaining -= 1;
        if (!liveTrend || liveTrend.barsRemaining <= 0) {
          liveTrend = createLiveTrend();
        }
        liveBar = createLiveBar(bars[bars.length - 1]);
        refreshStructure();
      }

      const visibleSlotCount = Math.max(18, Math.floor((plotWidth - futureGap) / step) + 1);
      const firstVisibleIndex = liveBar.index - visibleSlotCount + 1;
      const visibleBars = bars.filter((bar) => bar.index >= firstVisibleIndex).concat([liveBar]);
      const currentPrice = liveBar.close;
      const visiblePrices = visibleBars.flatMap((bar) => [bar.low, bar.high]);
      // Keep the fixed structural SL/TP levels inside the visible price scale.
      if (position) visiblePrices.push(position.stop, position.target);
      const rawLow = Math.min(...visiblePrices);
      const rawHigh = Math.max(...visiblePrices);
      const visibleRange = Math.max(0.5, rawHigh - rawLow);
      const padding = Math.max(atr * 1.25, visibleRange * 0.12, 1.4);
      const desiredMin = rawLow - padding;
      const desiredMax = rawHigh + padding;

      if (!Number.isFinite(scaleMin) || !Number.isFinite(scaleMax)) {
        scaleMin = desiredMin;
        scaleMax = desiredMax;
      } else {
        const scaleEase = elapsed > 0 ? 1 - Math.exp(-elapsed / 420) : 1;
        // Expand immediately so no wick is clipped; contract gradually to avoid scale jitter.
        scaleMin = desiredMin < scaleMin ? desiredMin : scaleMin + (desiredMin - scaleMin) * scaleEase;
        scaleMax = desiredMax > scaleMax ? desiredMax : scaleMax + (desiredMax - scaleMax) * scaleEase;
      }
      const minimumPrice = scaleMin;
      const maximumPrice = Math.max(scaleMin + 0.5, scaleMax);
      const priceRange = Math.max(0.5, maximumPrice - minimumPrice);
      const yFor = (value) => plotBottom - ((value - minimumPrice) / priceRange) * (plotBottom - plotTop);
      const xFor = (index) => plotLeft + (index - firstVisibleIndex) * step + step / 2 - scrollOffset;

      chartBounds = { plotLeft, plotRight, axisX, axisWidth, plotTop, plotBottom };
      ctx.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
      ctx.clearRect(0, 0, width, height);
      const plotGradient = ctx.createLinearGradient(0, 0, 0, height);
      plotGradient.addColorStop(0, '#0a1421');
      plotGradient.addColorStop(1, '#07101b');
      ctx.fillStyle = plotGradient;
      ctx.fillRect(0, 0, width, height);

      // A separate price rail reserves the final right edge for all numeric labels.
      const railGradient = ctx.createLinearGradient(axisX, 0, width, 0);
      railGradient.addColorStop(0, '#0e1a29');
      railGradient.addColorStop(1, '#101e2e');
      ctx.fillStyle = railGradient;
      ctx.fillRect(axisX, 0, axisWidth, height);
      ctx.strokeStyle = 'rgba(144,164,186,.18)';
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(axisX + 0.5, 0);
      ctx.lineTo(axisX + 0.5, height);
      ctx.stroke();

      ctx.strokeStyle = GRID;
      ctx.lineWidth = 1;
      const priceTick = niceStep(priceRange / 6);
      const firstTick = Math.ceil(minimumPrice / priceTick) * priceTick;
      const tickRows = [];
      for (let value = firstTick; value <= maximumPrice; value += priceTick) {
        const y = yFor(value);
        if (y < plotTop || y > plotBottom) continue;
        ctx.beginPath();
        ctx.moveTo(plotLeft, Math.round(y) + 0.5);
        ctx.lineTo(plotRight, Math.round(y) + 0.5);
        ctx.stroke();
        tickRows.push({ value, y });
      }
      for (let i = 0; i <= 6; i += 1) {
        const x = plotLeft + plotWidth / 6 * i;
        ctx.beginPath();
        ctx.moveTo(Math.round(x) + 0.5, plotTop);
        ctx.lineTo(Math.round(x) + 0.5, plotBottom);
        ctx.stroke();
      }

      drawStructureZones(xFor, yFor, plotRight, plotTop, plotBottom);
      drawOrderBlockZones(xFor, yFor, plotRight, plotTop, plotBottom);
      drawBreakerZones(xFor, yFor, plotRight, plotTop, plotBottom);
      drawFvgZones(xFor, yFor, plotRight, plotTop, plotBottom);
      drawCandles(visibleBars, xFor, yFor, step, plotLeft, plotRight);
      drawMovingAverage(visibleBars, xFor, yFor, plotLeft, plotRight);

      drawSwingPath(structure.swings || [], xFor, yFor, plotLeft, plotRight);
      (structure.swings || []).forEach((pivot) => {
        const x = xFor(pivot.index);
        if (x >= plotLeft && x <= plotRight) {
          const label = getSwingStructureLabel(pivot, structure.swings || []);
          drawSwingMarker(x, yFor(pivot.price), pivot.type, plotTop, plotBottom, label);
        }
      });
      signalMarkers.forEach((signal) => {
        const x = xFor(signal.index);
        if (x >= plotLeft && x <= plotRight) drawSignalMarker(x, yFor(signal.price), signal.type, plotTop, plotBottom);
      });
      tpMarkers.forEach((marker) => {
        const x = xFor(marker.index);
        if (x >= plotLeft && x <= plotRight) drawTakeProfitMarker(x, yFor(marker.price), plotTop, plotBottom);
      });

      const currentY = yFor(currentPrice);
      ctx.save();
      ctx.strokeStyle = 'rgba(215,229,241,.82)';
      ctx.lineWidth = 1;
      ctx.setLineDash([3, 4]);
      ctx.beginPath();
      ctx.moveTo(plotLeft, currentY + 0.5);
      ctx.lineTo(plotRight, currentY + 0.5);
      ctx.stroke();
      ctx.setLineDash([]);
      ctx.restore();

      const positionTags = [
        { label: formatPrice(currentPrice), color: '#c4e1f8', y: currentY }
      ];
      if (position) {
        const stopY = yFor(position.stop);
        const targetY = yFor(position.target);
        ctx.save();
        ctx.lineWidth = 1.35;
        ctx.setLineDash([5, 4]);
        if (stopY >= plotTop && stopY <= plotBottom) {
          ctx.strokeStyle = ORANGE;
          ctx.beginPath(); ctx.moveTo(plotLeft, stopY); ctx.lineTo(plotRight, stopY); ctx.stroke();
          positionTags.push({ label: 'SL ' + formatPrice(position.stop), color: ORANGE, y: stopY });
        }
        if (targetY >= plotTop && targetY <= plotBottom) {
          ctx.strokeStyle = TEAL;
          ctx.beginPath(); ctx.moveTo(plotLeft, targetY); ctx.lineTo(plotRight, targetY); ctx.stroke();
          positionTags.push({ label: 'TP ' + formatPrice(position.target), color: TEAL, y: targetY });
        }
        ctx.setLineDash([]);
        ctx.restore();
      }
      const positionedTags = drawPriceRailTags(
        positionTags, axisX, axisWidth, plotTop, plotBottom, plotRight
      );

      ctx.save();
      ctx.font = '10px Inter, Arial, sans-serif';
      ctx.fillStyle = '#9aacc0';
      ctx.textAlign = 'left';
      tickRows.forEach((row) => {
        const blocked = positionedTags.some((tag) => Math.abs(row.y - (tag.top + 9)) < 12);
        if (!blocked) ctx.fillText(formatPrice(row.value), axisX + 7, row.y + 3);
      });
      ctx.restore();

      // The time axis is the only secondary strip; price now uses the full chart height.
      ctx.strokeStyle = 'rgba(144,164,186,.20)';
      ctx.beginPath();
      ctx.moveTo(plotLeft, plotBottom + 5);
      ctx.lineTo(plotRight, plotBottom + 5);
      ctx.stroke();
      ctx.fillStyle = '#8294a8';
      ctx.font = '10px Inter, Arial, sans-serif';
      ctx.textAlign = 'center';
      for (let i = 0; i <= 6; i += 1) {
        const x = plotLeft + plotWidth / 6 * i;
        const index = Math.round(firstVisibleIndex + ((x - plotLeft + scrollOffset - step / 2) / step));
        const bar = visibleBars.find((item) => item.index === index) ||
          visibleBars.reduce((best, item) =>
            Math.abs(item.index - index) < Math.abs(best.index - index) ? item : best, visibleBars[0]);
        if (bar) ctx.fillText(formatTime(bar.time), x, height - 8);
      }
      ctx.textAlign = 'right';
      ctx.fillStyle = '#75889d';
      ctx.font = '700 9px Inter, Arial, sans-serif';
      ctx.fillText('UTC', axisX - 7, height - 8);

      drawCrosshair(plotLeft, plotRight, plotTop, plotBottom);

      ctx.textAlign = 'left';
      ctx.font = '700 9px Inter, Arial, sans-serif';
      ctx.fillStyle = '#a8bbce';
      const ohlc = 'O ' + formatPrice(liveBar.open) +
        '   H ' + formatPrice(liveBar.high) +
        '   L ' + formatPrice(liveBar.low) +
        '   C ' + formatPrice(liveBar.close);
      ctx.fillText(ohlc, plotLeft + 2, 20, Math.max(120, plotWidth - 12));

      if (timestamp - lastDomPaint > 80) {
        if (priceOutput) priceOutput.textContent = formatPrice(currentPrice);
        if (sessionOutput) sessionOutput.textContent = formatSession(liveBar.time);
        lastDomPaint = timestamp;
      }
    }

    function resize() {
      const rect = canvas.getBoundingClientRect();
      width = Math.max(1, rect.width);
      height = Math.max(1, rect.height);
      pixelRatio = Math.min(2, Math.max(1, window.devicePixelRatio || 1));
      const targetWidth = Math.round(width * pixelRatio);
      const targetHeight = Math.round(height * pixelRatio);
      if (canvas.width !== targetWidth || canvas.height !== targetHeight) {
        canvas.width = targetWidth;
        canvas.height = targetHeight;
      }
      draw(performance.now(), 0);
    }

    function tick(timestamp) {
      if (!isRunning || !isVisible || !isPageVisible || reducedMotion.matches) return;
      // The decorative chart does not need 60 redraws per second. A 30 FPS
      // ceiling cuts continuous canvas work while keeping its motion smooth.
      if (lastFrame && timestamp - lastFrame < 1000 / 30) {
        frameId = window.requestAnimationFrame(tick);
        return;
      }
      const elapsed = lastFrame ? Math.min(50, timestamp - lastFrame) : 0;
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

    bars = buildHistory();
    liveTrend = createLiveTrend();
    liveBar = createLiveBar(bars[bars.length - 1]);
    refreshStructure();
    resize();

    canvas.addEventListener('pointermove', (event) => {
      const rect = canvas.getBoundingClientRect();
      pointer = { x: event.clientX - rect.left, y: event.clientY - rect.top };
    }, { passive: true });
    canvas.addEventListener('pointerleave', () => { pointer = null; }, { passive: true });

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
    } else {
      start();
    }

    document.addEventListener('visibilitychange', () => {
      isPageVisible = document.visibilityState !== 'hidden';
      if (isPageVisible) start();
      else stop();
    });

    const onMotionChange = () => {
      if (reducedMotion.matches) {
        stop();
        draw(performance.now(), 0);
      } else {
        start();
      }
    };
    if (typeof reducedMotion.addEventListener === 'function') reducedMotion.addEventListener('change', onMotionChange);
    else if (typeof reducedMotion.addListener === 'function') reducedMotion.addListener(onMotionChange);
    start();
  });
})();