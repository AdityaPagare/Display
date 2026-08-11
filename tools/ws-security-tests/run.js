'use strict';

require('dotenv').config();
const fs = require('fs');
const path = require('path');
const {
  STATUS,
  tc01_originPolicy,
  tc02_anonPrivateSubscribe,
  tc03_broadcastingAuthIdor,
  tc04_fullChainUnauthorizedRead,
  tc05_clientEventInjection,
  tc06_signedUrlTamper,
  tc07_authReplayAcrossSockets,
} = require('./tests');

const cfg = {
  APP_BASE_URL: process.env.APP_BASE_URL,
  REVERB_HOST: process.env.REVERB_HOST,
  REVERB_PORT: process.env.REVERB_PORT,
  REVERB_SCHEME: process.env.REVERB_SCHEME || 'http',
  REVERB_APP_KEY: process.env.REVERB_APP_KEY,
  TEST_VICTIM_DEVICE_ID: process.env.TEST_VICTIM_DEVICE_ID,
  TEST_SECOND_DEVICE_ID: process.env.TEST_SECOND_DEVICE_ID || `bioagent-test-${Date.now()}`,
  TEST_ADMIN_EMAIL: process.env.TEST_ADMIN_EMAIL,
  TEST_ADMIN_PASSWORD: process.env.TEST_ADMIN_PASSWORD,
  ALLOWED_TEST_HOSTS: (process.env.ALLOWED_TEST_HOSTS || '').split(',').map((s) => s.trim()).filter(Boolean),
};

function hostOf(url) {
  try { return new URL(url).hostname; } catch { return null; }
}

function assertSafeToRun() {
  const problems = [];
  if (!cfg.APP_BASE_URL) problems.push('APP_BASE_URL is not set.');
  if (!cfg.REVERB_HOST) problems.push('REVERB_HOST is not set.');
  if (!cfg.REVERB_PORT) problems.push('REVERB_PORT is not set.');
  if (!cfg.REVERB_APP_KEY) problems.push('REVERB_APP_KEY is not set.');
  if (!cfg.TEST_VICTIM_DEVICE_ID) problems.push('TEST_VICTIM_DEVICE_ID is not set.');
  if (!cfg.ALLOWED_TEST_HOSTS.length) problems.push('ALLOWED_TEST_HOSTS is not set — refusing to run without an explicit allow-list.');

  if (problems.length) {
    console.error('\n[SAFETY GUARD] Refusing to run — fix .env first:\n');
    problems.forEach((p) => console.error('  - ' + p));
    console.error('\nCopy .env.example to .env and fill it in with values from YOUR local Laragon instance.\n');
    process.exit(2);
  }

  const appHost = hostOf(cfg.APP_BASE_URL);
  const targets = [appHost, cfg.REVERB_HOST];
  for (const t of targets) {
    if (!cfg.ALLOWED_TEST_HOSTS.includes(t)) {
      console.error(`\n[SAFETY GUARD] Target host "${t}" is not in ALLOWED_TEST_HOSTS (${cfg.ALLOWED_TEST_HOSTS.join(', ')}).`);
      console.error('This suite only runs against hosts you explicitly allow-list. Refusing to run.\n');
      process.exit(2);
    }
  }
}

function printResult(r) {
  const color = {
    [STATUS.SECURE]: '\x1b[32m', // green
    [STATUS.VULNERABLE]: '\x1b[31m', // red
    [STATUS.SKIPPED]: '\x1b[33m', // yellow
    [STATUS.ERROR]: '\x1b[35m', // magenta
  }[r.status] || '';
  const reset = '\x1b[0m';
  console.log(`${color}[${r.status}]${reset} ${r.id} — ${r.name}`);
  console.log(`        severity: ${r.severity}`);
  console.log(`        ${r.detail}`);
  if (r.remediation) console.log(`        fix: ${r.remediation}`);
  console.log('');
}

async function main() {
  assertSafeToRun();

  console.log('BioDisplayBackend — WebSocket / Reverb security test suite');
  console.log(`Target app:    ${cfg.APP_BASE_URL}`);
  console.log(`Target Reverb: ${cfg.REVERB_SCHEME}://${cfg.REVERB_HOST}:${cfg.REVERB_PORT}`);
  console.log('');

  const results = [];

  results.push(await tc01_originPolicy(cfg)); printResult(results.at(-1));
  results.push(await tc02_anonPrivateSubscribe(cfg)); printResult(results.at(-1));
  const tc03 = await tc03_broadcastingAuthIdor(cfg); results.push(tc03); printResult(tc03);
  results.push(await tc04_fullChainUnauthorizedRead(cfg, tc03)); printResult(results.at(-1));
  results.push(await tc05_clientEventInjection(cfg)); printResult(results.at(-1));
  results.push(await tc06_signedUrlTamper(cfg)); printResult(results.at(-1));
  results.push(await tc07_authReplayAcrossSockets(cfg)); printResult(results.at(-1));

  const summary = {
    ranAt: new Date().toISOString(),
    target: { app: cfg.APP_BASE_URL, reverb: `${cfg.REVERB_SCHEME}://${cfg.REVERB_HOST}:${cfg.REVERB_PORT}` },
    results,
    counts: results.reduce((acc, r) => {
      acc[r.status] = (acc[r.status] || 0) + 1;
      return acc;
    }, {}),
  };

  const outDir = path.join(__dirname, 'reports');
  fs.mkdirSync(outDir, { recursive: true });
  const outFile = path.join(outDir, `report-${Date.now()}.json`);
  fs.writeFileSync(outFile, JSON.stringify(summary, null, 2));

  console.log('----------------------------------------------------------');
  console.log('Summary:', summary.counts);
  console.log('Full JSON report:', outFile);
  console.log('----------------------------------------------------------');

  const vulnerable = results.filter((r) => r.status === STATUS.VULNERABLE);
  if (vulnerable.length) {
    console.log(`\n${vulnerable.length} exploitable issue(s) found. Overall: FAIL\n`);
    process.exit(1);
  }
  console.log('\nOverall: PASS (no exploitable issues found in this run)\n');
  process.exit(0);
}

main().catch((err) => {
  console.error('Fatal error running suite:', err);
  process.exit(3);
});
