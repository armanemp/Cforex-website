#!/usr/bin/env node
'use strict';

const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const sourcePath = path.join(__dirname, '..', 'wp-content', 'themes', 'cforex', 'assets', 'js', 'site-chart.js');
const source = fs.readFileSync(sourcePath, 'utf8');
const start = source.indexOf('    function makeClosedBar(');
const end = source.indexOf('    function createLiveBar(previous)', start);
if (start < 0 || end < 0) {
  throw new Error('Could not locate the production OHLC history generator in site-chart.js.');
}

const productionModel = source.slice(start, end);
const dynamicSeed = 'let randomState = (Date.now() ^ Math.floor(Math.random() * 0x100000000)) >>> 0;';
if (!productionModel.includes(dynamicSeed)) {
  throw new Error('History generator is not using the expected per-load random seed.');
}

function historyForSeed(seed) {
  const model = productionModel.replace(dynamicSeed, `let randomState = ${seed >>> 0};`);
  const executable = `
    const DEMO_START_PRICE = 3650.25;
    const BAR_SECONDS = 300;
    const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
    ${model}
    buildHistory();
  `;
  return vm.runInNewContext(executable, { Date, Math });
}

function fail(message) {
  process.stderr.write(message + '\\n');
  process.exitCode = 1;
}

for (let seed = 1000; seed < 1032; seed += 1) {
  const bars = historyForSeed(seed);
  if (bars.length !== 190) {
    fail(`Seed ${seed}: expected 190 candles, got ${bars.length}.`);
    continue;
  }

  let bullish = 0;
  let bearish = 0;
  let longestRun = 0;
  let run = 0;
  let lastDirection = 0;
  let previousClose = null;

  for (const bar of bars) {
    if (!(bar.high >= Math.max(bar.open, bar.close) && bar.low <= Math.min(bar.open, bar.close))) {
      fail(`Seed ${seed}: invalid OHLC high/low at candle ${bar.index}.`);
      break;
    }
    if (!Number.isFinite(bar.open) || !Number.isFinite(bar.high) ||
        !Number.isFinite(bar.low) || !Number.isFinite(bar.close)) {
      fail(`Seed ${seed}: non-finite OHLC at candle ${bar.index}.`);
      break;
    }
    if (previousClose !== null && Math.abs(bar.open - previousClose) > 0.08) {
      fail(`Seed ${seed}: unexpected gap between candles near index ${bar.index}.`);
      break;
    }
    previousClose = bar.close;
  }

  const visible = bars.slice(-35);
  for (const bar of visible) {
    const direction = bar.close > bar.open ? 1 : (bar.close < bar.open ? -1 : 0);
    if (direction > 0) bullish += 1;
    if (direction < 0) bearish += 1;
    if (direction !== 0 && direction === lastDirection) {
      run += 1;
    } else {
      run = direction === 0 ? 0 : 1;
      lastDirection = direction;
    }
    longestRun = Math.max(longestRun, run);
  }

  if (bullish < 8 || bearish < 8) {
    fail(`Seed ${seed}: visible window is one-sided (${bullish} green / ${bearish} red).`);
  }
  if (longestRun > 10) {
    fail(`Seed ${seed}: excessive same-colour run of ${longestRun} visible candles.`);
  }
}

if (process.exitCode) {
  process.exit(process.exitCode);
}
process.stdout.write('Synthetic OHLC candle-distribution tests passed for 32 seeds.\\n');
