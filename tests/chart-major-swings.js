#!/usr/bin/env node
'use strict';

const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const sourcePath = path.join(__dirname, '..', 'wp-content', 'themes', 'cforex', 'assets', 'js', 'site-chart.js');
const source = fs.readFileSync(sourcePath, 'utf8');

function extract(startText, endText, description) {
  const start = source.indexOf(startText);
  const end = source.indexOf(endText, start);
  if (start < 0 || end < 0) throw new Error('Could not locate production ' + description + ' in site-chart.js.');
  return source.slice(start, end);
}

const structureCode = extract(
  '    function calculateAtr(source, period) {',
  '    function findFvgZones(source, averageRange) {',
  'swing and signal engine'
);
const positionCode = extract(
  '    function openDemoPosition(entry, side, averageRange, stopSwing, targetSwing, barIndex, bufferOverride) {',
  '    function positionFromSignal(signal) {',
  'fixed swing stop / target calculation'
);
const historyCode = extract(
  '    function makeClosedBar(index, open, close, time, random) {',
  '    function createLiveBar(previous) {',
  'synthetic OHLC generator'
);

const constants = [
  'const PIVOT_STRENGTH = 3;',
  'const MIN_MAJOR_SWING_BARS = 8;',
  'const MIN_MAJOR_SWING_DISTANCE = 5.5;',
  'const MAX_SIGNAL_CONFIRMATION_BARS = 12;',
  'const MIN_REWARD_RISK = 1.5;',
  'const MAX_STOP_ATR = 5.5;',
  'const SWING_ATR_FACTOR = 1.9;',
  'const STRUCTURE_BIAS_ATR_FACTOR = 0.12;',
  'const MIN_SIGNAL_GAP_BARS = 12;',
  'const MIN_SAME_SIDE_SIGNAL_GAP_BARS = 36;',
  'const SIGNAL_BREAK_LOOKBACK = 3;',
  'const SIGNAL_BODY_ATR_FACTOR = 0.22;',
  'const SIGNAL_MIN_EXTENSION_ATR = 0.20;',
  'const SIGNAL_MAX_EXTENSION_ATR = 2.4;'
].join('\n');

const engine = vm.runInNewContext(
  constants + '\n' + structureCode + '\n' + positionCode +
  '\n({ calculateAtr, findMajorSwings, getMarketBias, findConfirmedReversalSignals });',
  { Math, Number }
);

function fail(message) {
  process.stderr.write(message + '\n');
  process.exitCode = 1;
}

function historyForSeed(seed) {
  const dynamicSeed = 'let randomState = (Date.now() ^ Math.floor(Math.random() * 0x100000000)) >>> 0;';
  if (!historyCode.includes(dynamicSeed)) {
    throw new Error('History generator is not using the expected per-load random seed.');
  }
  const model = historyCode.replace(dynamicSeed, 'let randomState = ' + (seed >>> 0) + ';');
  const executable = [
    'const DEMO_START_PRICE = 3650.25;',
    'const BAR_SECONDS = 300;',
    'const clamp = (value, minimum, maximum) => Math.max(minimum, Math.min(maximum, value));',
    model,
    'buildHistory();'
  ].join('\n');
  return vm.runInNewContext(executable, { Date, Math });
}

function makeTrendScenario() {
  const bars = [];
  let previousClose = 110;
  bars.push({
    index: 0, time: 0, open: 109.5, high: 111, low: 109, close: 110
  });

  const legs = [
    { steps: 10, end: 125, extreme: 'high' },
    { steps: 10, end: 95, extreme: 'low' },
    { steps: 10, end: 140, extreme: 'high' },
    { steps: 10, end: 106, extreme: 'low' },
    { steps: 3, end: 112, extreme: 'normal' }
  ];

  for (const leg of legs) {
    const start = previousClose;
    for (let step = 1; step <= leg.steps; step += 1) {
      const close = start + (leg.end - start) * (step / leg.steps);
      const open = previousClose;
      const bodyHigh = Math.max(open, close);
      const bodyLow = Math.min(open, close);
      const upperWick = step === leg.steps && leg.extreme === 'high' ? 3 : 0.55;
      const lowerWick = step === leg.steps && leg.extreme === 'low' ? 1.8 : 0.55;
      const index = bars.length;
      bars.push({
        index,
        time: index * 300,
        open,
        high: bodyHigh + upperWick,
        low: bodyLow - lowerWick,
        close
      });
      previousClose = close;
    }
  }
  return bars;
}

function mirrorBars(bars, axis) {
  return bars.map((bar) => ({
    ...bar,
    open: axis - bar.open,
    high: axis - bar.low,
    low: axis - bar.high,
    close: axis - bar.close
  }));
}

function assertSignalQuality(bars, signal, label) {
  const position = bars.findIndex((bar) => bar.index === signal.index);
  if (position < 0) {
    fail(label + ': signal candle is missing.');
    return;
  }
  const prefix = bars.slice(0, position + 1);
  const knownSwings = engine.findMajorSwings(prefix);
  const bias = engine.getMarketBias(prefix, knownSwings);
  const expectedBias = signal.side === 'buy' ? 'bullish' : 'bearish';
  if (bias !== expectedBias) fail(label + ': signal was issued against or without confirmed market bias.');
  if (signal.side !== (signal.type === 'low' ? 'buy' : 'sell')) {
    fail(label + ': signal side does not match its major pivot type.');
  }

  const sameType = knownSwings.filter((pivot) => pivot.type === signal.type);
  if (!sameType.length || sameType[sameType.length - 1].index !== signal.pivotIndex) {
    fail(label + ': signal is not attached to the latest confirmed major swing of its type.');
  }
  if (signal.stopSwing.index !== signal.pivotIndex) {
    fail(label + ': stop is not anchored to the signal pivot.');
  }
  if (!(signal.rewardRisk >= 1.5)) fail(label + ': reward/risk is below 1.5.');
  if (signal.side === 'buy' && !(signal.stop < signal.pivotPrice && signal.target > signal.entry)) {
    fail(label + ': buy stop/target are not on the correct sides of the entry.');
  }
  if (signal.side === 'sell' && !(signal.stop > signal.pivotPrice && signal.target < signal.entry)) {
    fail(label + ': sell stop/target are not on the correct sides of the entry.');
  }

  const previous = prefix.slice(-4, -1);
  if (previous.length !== 3) {
    fail(label + ': signal has insufficient closed-bar structure history.');
    return;
  }
  if (signal.side === 'buy') {
    const resistance = Math.max(...previous.map((bar) => bar.high));
    if (!(bars[position].close > resistance)) fail(label + ': buy did not break the previous three-bar resistance.');
  } else {
    const support = Math.min(...previous.map((bar) => bar.low));
    if (!(bars[position].close < support)) fail(label + ': sell did not break the previous three-bar support.');
  }
}

const bullishScenario = makeTrendScenario();
const bullishBeforeConfirmation = engine.findMajorSwings(bullishScenario.slice(0, 43));
if (bullishBeforeConfirmation.some((pivot) => pivot.index === 40)) {
  fail('A swing was exposed before its third right-side candle had closed.');
}
const bullishSwings = engine.findMajorSwings(bullishScenario);
const bullishSignals = engine.findConfirmedReversalSignals(bullishScenario, bullishSwings);
if (!bullishSwings.some((pivot) => pivot.type === 'low' && pivot.index === 40)) {
  fail('The major higher-low test swing was not detected.');
}
if (!bullishSignals.some((signal) => signal.side === 'buy' && signal.pivotIndex === 40)) {
  fail('A confirmed major higher-low in a bullish structure did not produce its expected buy signal.');
}
bullishSignals.forEach((signal) => assertSignalQuality(bullishScenario, signal, 'Bullish scenario'));

const bearishScenario = mirrorBars(bullishScenario, 300);
const bearishSwings = engine.findMajorSwings(bearishScenario);
const bearishSignals = engine.findConfirmedReversalSignals(bearishScenario, bearishSwings);
if (!bearishSwings.some((pivot) => pivot.type === 'high' && pivot.index === 40)) {
  fail('The major lower-high test swing was not detected.');
}
if (!bearishSignals.some((signal) => signal.side === 'sell' && signal.pivotIndex === 40)) {
  fail('A confirmed major lower-high in a bearish structure did not produce its expected sell signal.');
}
bearishSignals.forEach((signal) => assertSignalQuality(bearishScenario, signal, 'Bearish scenario'));

const minorNoise = [];
let previousClose = 100;
minorNoise.push({ index: 0, time: 0, open: 100, high: 100.3, low: 99.7, close: 100 });
for (let index = 1; index < 70; index += 1) {
  const close = 100 + Math.sin(index * 0.77) * 1.15 + Math.sin(index * 0.19) * 0.18;
  const open = previousClose;
  minorNoise.push({
    index,
    time: index * 300,
    open,
    high: Math.max(open, close) + 0.20,
    low: Math.min(open, close) - 0.20,
    close
  });
  previousClose = close;
}
if (engine.findMajorSwings(minorNoise).length !== 0) {
  fail('Small oscillations were incorrectly promoted to major swings.');
}

let totalSwings = 0;
let totalSignals = 0;
for (let seed = 1000; seed < 1032; seed += 1) {
  const bars = historyForSeed(seed);
  const swings = engine.findMajorSwings(bars);
  const signals = engine.findConfirmedReversalSignals(bars, swings);
  totalSwings += swings.length;
  totalSignals += signals.length;

  for (let index = 1; index < swings.length; index += 1) {
    const previous = swings[index - 1];
    const current = swings[index];
    if (previous.type === current.type) {
      fail('Seed ' + seed + ': major swings do not alternate.');
      break;
    }
    if (current.index - previous.index < 8) {
      fail('Seed ' + seed + ': two major swings are less than eight candles apart.');
      break;
    }
    const requiredMove = Math.max(Math.max(previous.atr, current.atr) * 1.9, 5.5);
    if (Math.abs(current.price - previous.price) + 1e-9 < requiredMove) {
      fail('Seed ' + seed + ': a minor retracement was promoted to a major swing.');
      break;
    }
  }

  for (const signal of signals) {
    assertSignalQuality(bars, signal, 'Seed ' + seed);
  }
}

if (totalSwings < 32) fail('The 32-seed sample did not form enough validated major swings (' + totalSwings + ').');
if (totalSignals < 1) fail('No valid structure-aligned major-swing signal was produced across 32 seeds.');

if (process.exitCode) process.exit(process.exitCode);
process.stdout.write(
  'Major-swing and signal-quality tests passed: bullish/bearish scenarios, minor-noise rejection, and 32 randomized seeds (' +
  totalSwings + ' major swings, ' + totalSignals + ' valid signals).\n'
);
