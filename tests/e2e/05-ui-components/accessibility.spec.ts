/**
 * Accessibility scans (heratio#1532)
 *
 * axe-core checks the main public and staff pages against WCAG 2.2 AA (axe tags
 * wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa). The run FAILS on a
 * REGRESSION: a critical or serious rule that a11y-baseline.json does not list
 * for the page, or more failing nodes than it lists. Every violation is
 * printed, so the baseline can be lowered as fixes land.
 *
 * Self-assessment only: automated tools find roughly a third of WCAG
 * failures. A public conformance claim still needs a manual / external audit.
 */

import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import * as fs from 'fs';
import * as path from 'path';
import { loadRoleCredentials } from '../fixtures/credentials';
import { gotoPastBotCheck } from '../helpers/crawl-helpers';

const HERATIO_URL = process.env.HERATIO_URL || 'https://heratio.theahg.co.za';
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const BLOCKING = ['critical', 'serious'];
const BASELINE: Record<string, Record<string, number>> = JSON.parse(
  fs.readFileSync(path.resolve(process.cwd(), 'tests/e2e/05-ui-components/a11y-baseline.json'), 'utf8')
);

// Staff pages, scanned signed in as the test administrator. They carry the
// most varied markup (forms, tables, badges, admin cards), which is where the
// staff-side failures of 27 Oct 2026 were.
const STAFF_PAGES = [
  { name: 'staff browse', path: '/glam/browse' },
  { name: 'staff authority browse', path: '/actor/browse' },
  { name: 'staff settings', path: '/admin/settings' },
  { name: 'staff export', path: '/export' },
  { name: 'staff data migration', path: '/admin/data-migration' },
  { name: 'staff error log', path: '/admin/errorLog' },
  { name: 'staff dropdowns', path: '/admin/dropdowns' },
];

const PAGES = [
  { name: 'home', path: '/' },
  { name: 'browse', path: '/glam/browse' },
  { name: 'login', path: '/login' },
  { name: 'accessibility statement', path: '/accessibility-statement' },
  { name: 'advanced search', path: '/search/advanced' },
  { name: 'help', path: '/help' },
  { name: 'register', path: '/user/register' },
  { name: 'library catalogue', path: '/opac' },
  { name: 'heritage', path: '/heritage' },
  { name: 'capabilities', path: '/solutions/capabilities' },
  { name: 'browse with digital objects', path: '/glam/browse?hasDigital=1' },
];

async function scan(page, name: string) {
  const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
  for (const v of results.violations) {
    console.log(`[a11y] ${name}: ${v.impact} ${v.id} (${v.nodes.length}) ${v.helpUrl}`);
  }
  const known = BASELINE[name] || {};
  return results.violations
    .filter((v) => BLOCKING.includes(v.impact || ''))
    .filter((v) => v.nodes.length > (known[v.id] ?? 0))
    .map((v) => `${v.impact} ${v.id}: ${v.nodes.length} node(s), baseline ${known[v.id] ?? 0} - ${v.help}`);
}

test.describe('Accessibility (WCAG 2.2 AA, automated)', () => {
  for (const p of PAGES) {
    test(`${p.name} has no new critical or serious violations`, async ({ page }) => {
      await gotoPastBotCheck(page, `${HERATIO_URL}${p.path}`, { waitUntil: 'domcontentloaded' });
      expect(await scan(page, p.name)).toEqual([]);
    });
  }

  test('a published record page has no new critical or serious violations', async ({ page }) => {
    await gotoPastBotCheck(page, `${HERATIO_URL}/glam/browse`, { waitUntil: 'domcontentloaded' });
    const first = page.locator('a[href*="/"]').filter({ hasText: /\S/ }).locator('xpath=ancestor-or-self::a[contains(@class,"record") or ancestor::*[contains(@class,"browse")]]').first();
    const href = await first.getAttribute('href').catch(() => null);
    test.skip(!href, 'no published record on this instance');
    await gotoPastBotCheck(page, href!.startsWith('http') ? href! : `${HERATIO_URL}${href}`, { waitUntil: 'domcontentloaded' });
    expect(await scan(page, 'record')).toEqual([]);
  });

  // heratio#1788: pages the issue listed that a fixed path cannot reach on
  // every instance. Each one skips, with a reason, where the content is absent.
  test('an exhibition walkthrough has no new critical or serious violations', async ({ page }) => {
    await gotoPastBotCheck(page, `${HERATIO_URL}/exhibition-space/browse`, { waitUntil: 'domcontentloaded' });
    const href = await page.locator('a[href$="/walkthrough"]').first().getAttribute('href').catch(() => null);
    test.skip(!href, 'no exhibition walkthrough on this instance');
    await gotoPastBotCheck(page, href!.startsWith('http') ? href! : `${HERATIO_URL}${href}`, { waitUntil: 'domcontentloaded' });
    expect(await scan(page, 'exhibition walkthrough')).toEqual([]);
  });

  test('a video record has no new critical or serious violations', async ({ page }) => {
    const res = await gotoPastBotCheck(page, `${HERATIO_URL}/mp4-sample-1280x720-surfing-with-audio-mp4`, { waitUntil: 'domcontentloaded' });
    test.skip(!!res && res.status() === 404, 'the sample video record is not on this instance');
    expect(await scan(page, 'video record')).toEqual([]);
  });
});

test.describe('Accessibility (WCAG 2.2 AA, automated), staff pages', () => {
  test.beforeEach(async ({ page }) => {
    // The test administrator exists on the CI host; anywhere else, skip rather
    // than report a login failure as an accessibility one. Credentials are read
    // with fs (as the baseline is): importing the JSON fails under ESM.
    const roles = loadRoleCredentials().roles;
    const admin = { email: process.env.TEST_ADMIN_EMAIL || roles.admin.email, password: process.env.TEST_ADMIN_PASSWORD || roles.admin.password };
    await gotoPastBotCheck(page, `${HERATIO_URL}/login`, { waitUntil: 'domcontentloaded' });
    await page.locator('input[name="email"], input[type="email"]').first().fill(admin.email);
    await page.locator('input[name="password"]').first().fill(admin.password);
    await page.locator('button[type="submit"]').first().click();
    await page.waitForLoadState('domcontentloaded');
    // Signed in means a way to sign out, not merely "not on /login": a failed
    // login that lands elsewhere would scan the public pages instead.
    const signedIn = await page.locator('a[href*="logout"], form[action*="logout"]').count();
    // With an account configured, a failed sign-in is a failure: a skip hid the
    // staff scans for weeks (heratio#1788).
    if (process.env.TEST_ADMIN_EMAIL) expect(signedIn, 'the configured administrator could not sign in').toBeGreaterThan(0);
    test.skip(signedIn === 0, 'test administrator could not sign in on this host');
  });

  for (const p of STAFF_PAGES) {
    test(`${p.name} has no new critical or serious violations`, async ({ page }) => {
      await gotoPastBotCheck(page, `${HERATIO_URL}${p.path}`, { waitUntil: 'domcontentloaded' });
      expect(await scan(page, p.name)).toEqual([]);
    });
  }
});
