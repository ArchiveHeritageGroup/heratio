/**
 * DEMO WALKTHROUGH - Gallery artwork with the Painting template (narrated).
 * Non-prod only: creates and deletes its own fictional artwork.
 *
 * Shows the Object Template sidebar changing the form in place (Print adds
 * required edition fields, Painting hides them again), the Required badges,
 * then create, reopen, edit and delete.
 */
import { test, expect } from '@playwright/test';
import {
  HERATIO_URL, isProd, startNarration, narrate, writeNarration, ensureLoggedIn,
  ensureValue, submitIn, expandAll,
} from './demo-helpers';
import { stamp, deleteArtwork } from './gallery-demo-helpers';

let leftover = ''; // artwork URL to clean up if the walkthrough stops early

const NAME = 'gallery-artwork-crud';

test.describe('Demo: Gallery artwork (Painting template)', () => {
  test.skip(isProd, 'Demo must run against a non-prod target - set HERATIO_URL to the dev box.');
  test.beforeEach(async ({ page }) => { await ensureLoggedIn(page); });
  test.afterEach(async ({ page }) => {
    if (!leftover) return;
    const slug = leftover.split('/gallery/')[1] || '';
    await deleteArtwork(page, { title: '', slug, id: 0, url: leftover });
    leftover = '';
  });

  test('Gallery artwork - choose Painting template, create, view, edit and delete', async ({ page }) => {
    startNarration();
    const s = stamp();
    const title = `Harbour at Dusk ${s}`;
    const edited = `${title} (edited)`;
    const objectNumber = `NWU-GAL-${s}`;
    let url = '';

    await test.step('Gallery browse', async () => {
      await narrate(page, 'In this walkthrough we catalogue a painting for the gallery, using the Painting object template.', 5200);
      await page.goto(`${HERATIO_URL}/gallery/browse`);
      await page.waitForLoadState('networkidle').catch(() => {});
      await expect(page.locator('body')).toContainText(/Gallery/i);
      await narrate(page, 'This is the gallery browse. We add a new gallery item.', 3400);
    });

    await test.step('Open the Add form', async () => {
      await page.goto(`${HERATIO_URL}/gallery/add`);
      await expect(page.locator('#editForm [name="title"]')).toBeAttached({ timeout: 15000 });
      await expect(page.locator('#template-selector')).toContainText('Painting');
      await expandAll(page);
      await narrate(page, 'The form opens on the Generic Object template. The sidebar lists the object templates.', 5000);
    });

    await test.step('Template changes the form in place', async () => {
      const edition = page.locator('.cco-field[data-field="edition_number"]');
      await page.locator('.template-option[data-template="print"]').click();
      await expect(page.locator('#editForm input[name="template"]')).toHaveValue('print');
      // The State/Edition area reappears (it had no visible field before), collapsed: open it.
      const editionArea = page.locator('.accordion-item:has(.cco-field[data-field="edition_number"])');
      await expect(editionArea).toBeVisible();
      const toggle = editionArea.locator('[data-bs-toggle="collapse"]').first();
      if ((await toggle.getAttribute('aria-expanded')) !== 'true') await toggle.click();
      await expect(edition).toBeVisible();
      await expect(edition.locator('.badge-required')).toHaveText('Required');
      await edition.scrollIntoViewIfNeeded();
      await narrate(page, 'Choosing Print adds edition number and edition size, both marked Required.', 4600);

      await page.locator('.template-option[data-template="painting"]').click();
      await expect(page.locator('#editForm input[name="template"]')).toHaveValue('painting');
      await expect(page.locator('.template-option[data-template="painting"]')).toHaveAttribute('aria-pressed', 'true');
      await expect(edition).toBeHidden();
      await expect(page.locator('#cco-template-description')).toContainText(/painted works/i);
      const support = page.locator('.cco-field[data-field="support"]');
      await support.scrollIntoViewIfNeeded();
      await expect(support).toBeVisible();
      await expect(support.locator('.badge-required')).toHaveText('Required');
      await narrate(page, 'Choosing Painting hides the edition fields again and makes support a required field.', 4800);
      await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'smooth' }));
      await expect(page.locator('.cco-field[data-field="title"] .badge-required')).toHaveText('Required');
    });

    await test.step('Complete the required fields and save', async () => {
      await narrate(page, 'We complete the required fields for a painting.', 2800);
      const f = page.locator('#editForm');
      await f.locator('[name="work_type"]').fill('painting');
      await f.locator('[name="object_number"]').fill(objectNumber);
      await f.locator('[name="title"]').fill(title);
      await f.locator('[name="title_type"]').selectOption('repository');
      await f.locator('[name="creator_display"]').fill('Demo Painter (example.test)');
      await f.locator('[name="creator_role"]').fill('painter');
      await f.locator('[name="creation_date_display"]').fill('ca. 1965');
      await f.locator('[name="dimensions_display"]').fill('60 x 45 cm');
      await f.locator('[name="materials_display"]').fill('oil on canvas');
      await f.locator('[name="support"]').fill('canvas');
      await f.locator('[name="repository"]').selectOption({ index: 1 });
      // Creator (authority) is an autocomplete with a hidden id: take the first authority record offered.
      const res = await page.request.get(`${HERATIO_URL}/actor/autocomplete?query=a&limit=1`);
      const hit = ((await res.json().catch(() => [])) as Array<{ id: number }>)[0];
      if (hit) await ensureValue(page, 'creator', String(hit.id));
      await narrate(page, 'The completeness meter rises as the template fields are filled. Now we save.', 4200);
      await submitIn(page, 'title');
      await expect(page.locator('h1').first()).toContainText(title, { timeout: 15000 });
      await expect(page.locator('#cco-template-errors')).toHaveCount(0);
      await expect(page.locator('body')).toContainText(objectNumber);
      await expect(page.locator('body')).toContainText('Repository (assigned by institution)');
      await expect(page.locator('body')).toContainText('painter');
      await expect(page.locator('body')).toContainText('ca. 1965');
      url = page.url();
      leftover = url;
      expect(url).toContain('/gallery/');
      await narrate(page, 'The artwork is saved with its object number, title type, creator and date.', 3800);
      // The template's display fields should be on the record page too (soft:
      // record the gap and carry on).
      for (const v of ['Demo Painter (example.test)', 'oil on canvas', '60 x 45 cm', 'canvas']) {
        expect.soft(await page.locator('main, #content, body').first().innerText(),
          `gallery record page should show the saved CCO value "${v}"`).toContain(v);
      }
    });

    await test.step('Reopen the artwork', async () => {
      await page.goto(`${HERATIO_URL}/gallery/browse`);
      await page.goto(url);
      await expect(page.locator('h1').first()).toContainText(title);
      await narrate(page, 'Reopening the record, and its edit form, shows what we entered.', 3400);
      await page.goto(`${url}/edit`);
      const f = page.locator('#editForm');
      await expect(f.locator('[name="materials_display"]')).toHaveValue('oil on canvas');
      await expect(f.locator('[name="dimensions_display"]')).toHaveValue('60 x 45 cm');
      await expect(f.locator('[name="creator_display"]')).toHaveValue('Demo Painter (example.test)');
      await expect(f.locator('[name="support"]'), 'the saved Support (required for Painting) should come back in the edit form').toHaveValue('canvas');
    });

    await test.step('Edit', async () => {
      await narrate(page, 'Next we edit the artwork. The form remembers the Painting template.', 3800);
      await page.goto(`${url}/edit`);
      await expect(page.locator('#editForm input[name="template"]')).toHaveValue('painting');
      await expect(page.locator('#editForm [name="object_number"]')).toHaveValue(objectNumber);
      await expandAll(page);   // the Title section is collapsed on the edit form too
      await page.locator('#editForm [name="title"]').fill(edited);
      await page.locator('#editForm [name="credit_line"]').fill('Gift of the Demo Trust (example.test), 2026').catch(() => {});
      await submitIn(page, 'title');
      await expect(page.locator('h1').first()).toContainText(edited, { timeout: 15000 });
      await expect(page.locator('#cco-template-errors')).toHaveCount(0);
      await expect(page.locator('body')).toContainText('Gift of the Demo Trust');
      url = page.url();
      leftover = url;
      await narrate(page, 'The new title and credit line are saved, and the other fields are kept.', 3800);
    });

    await test.step('Delete', async () => {
      await narrate(page, 'Finally we delete the artwork and confirm.', 2600);
      page.on('dialog', (d) => d.accept());
      const del = page.locator('form[action$="/delete"] button[type="submit"]').first();
      await del.scrollIntoViewIfNeeded();
      await del.click();
      await page.waitForLoadState('networkidle').catch(() => {});
      const res = await page.request.get(url);
      expect(res.status(), 'the deleted artwork should no longer be found').toBe(404);
      leftover = '';
      await narrate(page, 'The artwork is gone. That completes the gallery artwork lifecycle.', 3600);
    });

    writeNarration(NAME, 'Gallery Artwork with the Painting template');
  });
});
