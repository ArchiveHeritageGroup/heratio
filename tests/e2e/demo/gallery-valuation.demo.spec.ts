/**
 * DEMO WALKTHROUGH - Gallery valuation on an artwork (narrated). Non-prod only.
 *
 * Makes its own fictional artwork, adds an insurance valuation from the
 * artwork page, shows it on the artwork, the valuations register and the
 * gallery dashboard total, edits it, deletes it, then removes the artwork.
 */
import { test, expect, Page } from '@playwright/test';
import { HERATIO_URL, isProd, startNarration, narrate, writeNarration, ensureLoggedIn } from './demo-helpers';
import { createArtwork, deleteArtwork, stamp, DemoArtwork } from './gallery-demo-helpers';

const NAME = 'gallery-valuation';

/** The dashboard's current ZAR total, as a number (0 when none is shown). */
async function zarTotal(page: Page): Promise<number> {
  await page.goto(`${HERATIO_URL}/gallery/dashboard`);
  const el = page.locator('[data-total-value="ZAR"]').first();
  if ((await el.count()) === 0) return 0;
  const txt = (await el.innerText()).replace(/[^0-9.]/g, '');
  return Math.round(Number(txt) * 100) / 100;
}

test.describe('Demo: Gallery valuation', () => {
  test.skip(isProd, 'Demo must run against a non-prod target - set HERATIO_URL to the dev box.');
  test.beforeEach(async ({ page }) => { await ensureLoggedIn(page); });

  test('Gallery valuation - add, see on artwork, register and dashboard, edit, delete', async ({ page }) => {
    startNarration();
    const s = stamp();
    const amount = 12345;
    const edited = 15500;
    const appraiser = `Demo Appraiser ${s} (example.test)`;
    let art: DemoArtwork | null = null;
    let before = 0;

    try {
      await test.step('An artwork to value', async () => {
        art = await createArtwork(page, `Valuation Study ${s}`);
        before = await zarTotal(page);
        await expect(page.locator('body')).toContainText('Total current valuation');
        await narrate(page, 'The gallery dashboard shows the total current valuation of the collection.', 4400);
        await page.goto(art.url);
        await expect(page.locator('h1').first()).toContainText(art.title);
        const area = page.locator('#valuationsArea');
        await area.scrollIntoViewIfNeeded();
        await expect(area).toContainText('No current valuation recorded.');
        await narrate(page, 'This artwork has no valuation yet. Staff see a Valuations panel with an Add valuation button.', 5200);
      });

      await test.step('Add a valuation', async () => {
        await page.locator('#valuationsArea a:has-text("Add valuation")').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        expect(page.url()).toContain(`object_id=${art!.id}`);
        await expect(page.locator('#object_id')).toHaveValue(String(art!.id));
        await expect(page.locator('body')).toContainText(art!.title);
        await narrate(page, 'The form opens with the artwork already chosen.', 3000);
        await page.selectOption('#valuation_type', 'insurance');
        await page.fill('#value_amount', String(amount));
        await page.selectOption('#currency', 'ZAR');
        await page.fill('#valuation_date', new Date().toISOString().slice(0, 10));
        await page.fill('#appraiser_name', appraiser);
        await page.fill('#appraiser_organization', 'Demo Fine Art Valuers (example.test)');
        await page.fill('#notes', 'Insurance valuation for the NWU demo walkthrough.');
        if (!(await page.locator('#is_current').isChecked())) await page.locator('#is_current').check();
        await narrate(page, 'We record an insurance valuation in rand, with the appraiser, and mark it as the current value.', 5200);
        await page.locator('form[action$="/gallery/valuations/store"] button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('Valuation saved.');
        await expect(page.locator('body')).toContainText(appraiser);
        await expect(page.locator('body')).toContainText('12,345.00');
        await narrate(page, 'The valuation is saved and listed in the valuations register.', 3400);
      });

      await test.step('Seen on the artwork page', async () => {
        await page.goto(art!.url);
        const area = page.locator('#valuationsArea');
        await area.scrollIntoViewIfNeeded();
        await expect(area).toContainText('ZAR 12,345.00');
        await expect(area).toContainText(appraiser);
        await narrate(page, 'The artwork page now shows it as the current value.', 3000);
      });

      await test.step('Register and dashboard total', async () => {
        await page.goto(`${HERATIO_URL}/gallery/valuations`);
        const row = page.locator('tr', { hasText: art!.title });
        await expect(row).toContainText('12,345.00');
        await expect(row).toContainText('Insurance');
        await narrate(page, 'The full valuations register lists it against the artwork.', 3200);
        const after = await zarTotal(page);
        expect(Math.round((after - before) * 100) / 100, `dashboard ZAR total should grow by ${amount}`).toBe(amount);
        await page.locator('[data-total-value="ZAR"]').first().scrollIntoViewIfNeeded();
        await expect(page.locator('[data-last-valuation]')).toBeVisible();
        await narrate(page, 'And the dashboard total has grown by the new value.', 3000);
      });

      await test.step('Edit the valuation', async () => {
        await page.goto(`${HERATIO_URL}/gallery/valuations`);
        await page.locator('tr', { hasText: art!.title }).locator('a:has-text("Edit")').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('#value_amount')).toHaveValue(/^12345(\.0+)?$/);
        await page.fill('#value_amount', String(edited));
        await narrate(page, 'We edit the valuation and correct the amount.', 2800);
        await page.locator('form[action*="/update"] button[type="submit"]').first().click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('Valuation updated.');
        await page.goto(art!.url);
        await expect(page.locator('#valuationsArea')).toContainText('ZAR 15,500.00');
        await narrate(page, 'The artwork shows the corrected value.', 2600);
      });

      await test.step('Delete the valuation', async () => {
        await page.goto(`${HERATIO_URL}/gallery/valuations`);
        page.on('dialog', (d) => d.accept());
        await page.locator('tr', { hasText: art!.title }).locator('button:has-text("Delete")').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('Valuation deleted.');
        await expect(page.locator('tr', { hasText: art!.title })).toHaveCount(0);
        await page.goto(art!.url);
        await expect(page.locator('#valuationsArea')).toContainText('No current valuation recorded.');
        expect(await zarTotal(page)).toBe(before);
        await narrate(page, 'The valuation is deleted, and the dashboard total is back where it was.', 3800);
      });
    } finally {
      await deleteArtwork(page, art);
    }

    writeNarration(NAME, 'Gallery Valuation');
  });
});
