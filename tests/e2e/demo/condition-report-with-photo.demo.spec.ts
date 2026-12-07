/**
 * DEMO WALKTHROUGH - Condition report with a photo (narrated). Non-prod only.
 *
 * Makes its own fictional artwork, writes a condition report with a rating and
 * a damage entry, uploads a photo on the saved report, and opens it again to
 * see the rating and the photo. Reports have no delete in the UI, so only the
 * artwork is removed afterwards.
 */
import { test, expect } from '@playwright/test';
import { HERATIO_URL, isProd, startNarration, narrate, writeNarration, ensureLoggedIn } from './demo-helpers';
import { createArtwork, deleteArtwork, stamp, demoPng, DemoArtwork } from './gallery-demo-helpers';

const NAME = 'condition-report-with-photo';

test.describe('Demo: Condition report with a photo', () => {
  test.skip(isProd, 'Demo must run against a non-prod target - set HERATIO_URL to the dev box.');
  test.beforeEach(async ({ page }) => { await ensureLoggedIn(page); });

  test('Condition report - rating, damage, photo, reopen', async ({ page }) => {
    startNarration();
    const s = stamp();
    let art: DemoArtwork | null = null;
    let reportUrl = '';
    const summary = `Stable overall; light surface dirt and a small tear lower left (${s}).`;
    const caption = `Tear, lower left corner ${s}`;

    try {
      await test.step('Open the condition reports for the artwork', async () => {
        art = await createArtwork(page, `Condition Study ${s}`);
        await narrate(page, 'Before a loan or a hang, the conservator records the condition of the artwork.', 4600);
        await page.goto(`${HERATIO_URL}/condition/${art.slug}`);
        await expect(page.locator('body')).toContainText(art.title);
        await expect(page.locator('body')).toContainText('No condition reports found for this object.');
        await page.locator('a:has-text("New Condition Report")').first().click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('h1, h2, h3').filter({ hasText: 'New Condition Report' }).first()).toBeVisible();
      });

      await test.step('Write the report', async () => {
        await page.fill('#assessment_date', new Date().toISOString().slice(0, 10));
        await page.selectOption('#context', 'loan_out');
        await page.selectOption('#overall_rating', 'fair');
        await page.selectOption('#priority', 'normal');
        await page.locator('select[name="damage_type[]"]').first().selectOption('tear');
        await page.locator('input[name="damage_location[]"]').first().fill('lower left corner');
        await page.locator('select[name="damage_severity[]"]').first().selectOption('minor');
        await page.locator('input[name="damage_description[]"]').first().fill('2 cm tear in the canvas, stable');
        await page.fill('#summary', summary);
        await page.fill('#recommendations', 'Consolidate the tear before travel; surface clean.');
        await page.fill('#handling_notes', 'Handle by the stretcher only, two people.');
        await narrate(page, 'We record the date, the reason, an overall rating of Fair, and a minor tear in the lower left corner.', 6000);
        await page.locator('form[action$="/store"] button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        expect(page.url()).toContain(`/condition/${art!.slug}`);
        await expect(page.locator('body')).toContainText('Latest Condition');
        await expect(page.locator('body')).toContainText('Fair');
        await expect(page.locator('body')).toContainText(summary);
        await narrate(page, 'The report is saved and becomes the latest condition for the artwork.', 3800);
        await page.locator('a[href*="/condition/report/"]:has-text("View")').first().click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page).toHaveURL(/\/condition\/report\/\d+/);
        reportUrl = page.url().replace(/#.*$/, '');
      });

      await test.step('Add a photo', async () => {
        await expect(page.locator('body')).toContainText('No photos uploaded yet.');
        const form = page.locator('form[action$="/photo"]');
        await form.locator('select[name="image_type"]').selectOption('damage');
        await form.locator('input[name="caption"]').fill(caption);
        await form.locator('input[name="photo"]').setInputFiles({ name: 'tear-lower-left.png', mimeType: 'image/png', buffer: demoPng() });
        await narrate(page, 'On the saved report we upload a damage photograph with a caption.', 3600);
        await form.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).not.toContainText('No photos uploaded yet.');
        await expect(page.locator('body')).toContainText(caption);
      });

      await test.step('Reopen the report: rating and photo', async () => {
        await page.goto(reportUrl);
        await expect(page.locator('body')).toContainText('Overall Rating');
        await expect(page.locator('body')).toContainText('Fair');
        await expect(page.locator('body')).toContainText(summary);
        await expect(page.locator('body')).toContainText(caption);
        const img = page.locator(`img.card-img-top[alt="${caption}"]`).first();
        await img.scrollIntoViewIfNeeded();
        await expect(img).toBeVisible();
        expect(await img.evaluate((el: HTMLImageElement) => el.complete && el.naturalWidth), 'the condition photo should load').toBeGreaterThan(0);
        await narrate(page, 'Reopening the report shows the rating, the notes and the photo, ready for annotation.', 4600);
        await page.goto(`${HERATIO_URL}/condition/${art!.slug}`);
        await expect(page.locator('body')).toContainText('Condition History');
        await expect(page.locator('tr', { hasText: summary.slice(0, 30) })).toContainText('Fair');
        await narrate(page, 'The condition history keeps every report for the artwork.', 3000);
      });
    } finally {
      await deleteArtwork(page, art);
    }

    writeNarration(NAME, 'Condition Report with a Photo');
  });
});
