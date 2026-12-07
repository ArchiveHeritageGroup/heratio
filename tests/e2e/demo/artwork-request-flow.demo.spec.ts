/**
 * DEMO WALKTHROUGH - Artwork request for an office (narrated). Non-prod only.
 *
 * Makes its own fictional artwork, requests it for an office through the work
 * picker, approves it in the review queue, marks it handed over on the
 * placements list, marks it returned and shows it leaving the list. Requests
 * have no delete in the UI (they are the audit record); the artwork is deleted.
 */
import { test, expect } from '@playwright/test';
import { HERATIO_URL, isProd, startNarration, narrate, writeNarration, ensureLoggedIn } from './demo-helpers';
import { createArtwork, deleteArtwork, stamp, DemoArtwork } from './gallery-demo-helpers';

const NAME = 'artwork-request-flow';

test.describe('Demo: Artwork request for an office', () => {
  test.skip(isProd, 'Demo must run against a non-prod target - set HERATIO_URL to the dev box.');
  test.beforeEach(async ({ page }) => { await ensureLoggedIn(page); });

  test('Artwork request - request, approve, hand over, return', async ({ page }) => {
    startNarration();
    const s = stamp();
    let art: DemoArtwork | null = null;
    let requestUrl = '';
    let requestNumber = '';
    const occupant = `Prof. Demo Dean ${s} (example.test)`;

    try {
      await test.step('Request an artwork', async () => {
        art = await createArtwork(page, `Office Still Life ${s}`);
        await narrate(page, 'Staff can ask for an artwork to hang in an office or a shared space.', 4000);
        await page.goto(`${HERATIO_URL}/artwork-request/new`);
        await expect(page.locator('h1').first()).toContainText('Request an artwork for placement');
        await page.locator('#workSearch').pressSequentially(art.title.slice(0, 16), { delay: 60 });
        const hit = page.locator('#workResults button', { hasText: art.title });
        await expect(hit).toBeVisible({ timeout: 10000 });
        await narrate(page, 'We search for the work by title and pick it from the list.', 3200);
        await hit.click();
        const chosen = page.locator(`#worksList li[data-object-id="${art.id}"]`);
        await expect(chosen).toContainText(art.title);
        await expect(chosen.locator('input[name="object_ids[]"]')).toHaveValue(String(art.id));
        const today = new Date();
        const iso = (d: Date) => d.toISOString().slice(0, 10);
        await page.fill('#placement_building', 'Demo Admin Building');
        await page.fill('#placement_floor', '2');
        await page.fill('#placement_room', 'Room 2.14');
        await page.fill('#placement_occupant', occupant);
        await page.fill('#department', 'Faculty of Demo Studies');
        await page.fill('#requested_from', iso(today));
        await page.fill('#requested_to', iso(new Date(today.getTime() + 180 * 86400000)));
        await page.selectOption('#purpose', 'office');
        await page.fill('#justification', 'A work for the dean\'s office, visible to visiting guests.');
        await expect(chosen.locator('.availability')).not.toHaveText(/^\s*$/, { timeout: 10000 });
        await narrate(page, 'We say where it will hang, for whom, and for how long. Availability is checked as we go.', 5200);
        await page.locator('#artworkRequestForm button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page).toHaveURL(/\/artwork-request\/\d+$/);
        await expect(page.locator('body')).toContainText('Request submitted. The gallery has been notified.');
        await expect(page.locator('body')).toContainText(art.title);
        requestUrl = page.url();
        requestNumber = (await page.locator('body').innerText()).match(/AR-\d{4}-\d{4}/)?.[0] || '';
        expect(requestNumber, 'the request should get a number like AR-2026-0001').not.toBe('');
        await narrate(page, 'The request is submitted and the gallery is notified.', 3000);
      });

      await test.step('Approve in the review queue', async () => {
        await page.goto(`${HERATIO_URL}/artwork-request/review`);
        const card = page.locator('.card', { hasText: requestNumber }).first();
        await expect(card).toContainText(art!.title);
        await expect(card).toContainText('Room 2.14');
        await card.scrollIntoViewIfNeeded();
        await narrate(page, 'Gallery staff see it in the review queue, with the placement and any clash.', 4200);
        await expect(card.locator('input[value="approved"]')).toBeChecked();
        await card.locator('input[name="review_notes"]').fill('Approved. Please keep out of direct sunlight.');
        await card.locator('button[type="submit"]:has-text("Record")').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('Decision recorded and the requester notified.');
        await expect(page.locator('.card', { hasText: requestNumber })).toHaveCount(0);
        await narrate(page, 'We approve the work and the requester is told.', 2800);
      });

      await test.step('Hand it over', async () => {
        await page.goto(`${HERATIO_URL}/artwork-request/placements`);
        const row = page.locator('tr', { hasText: requestNumber });
        await expect(row).toContainText(art!.title);
        await expect(row).toContainText('approved, not yet handed over');
        await narrate(page, 'The placements list shows works approved and out on campus.', 3400);
        await row.locator('button:has-text("Mark handed over")').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('One work marked as handed over.');
        await expect(page.locator('tr', { hasText: requestNumber })).toContainText('handed over');
        await expect(page.locator('tr', { hasText: requestNumber })).not.toContainText('not yet handed over');
        await narrate(page, 'When the work is hung we mark it handed over.', 2800);
      });

      await test.step('Return it', async () => {
        page.on('dialog', (d) => d.accept());
        await page.locator('tr', { hasText: requestNumber }).locator('button:has-text("Mark returned")').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('One work marked as returned.');
        await page.goto(`${HERATIO_URL}/artwork-request/placements`);
        await expect(page.locator('tr', { hasText: requestNumber })).toHaveCount(0);
        await narrate(page, 'When it comes back we mark it returned, and it leaves the placements list.', 4000);
        await page.goto(requestUrl);
        await expect(page.locator('body')).toContainText(art!.title);
        await expect(page.locator('body')).toContainText(/returned/i);
        await narrate(page, 'The request keeps the full history of what was asked and decided.', 3400);
      });
    } finally {
      await deleteArtwork(page, art);
    }

    writeNarration(NAME, 'Artwork Request for an Office');
  });
});
