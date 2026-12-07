/**
 * DEMO WALKTHROUGH - Exhibition with artworks (narrated). Non-prod only.
 *
 * Makes two fictional artworks, creates an exhibition, adds a section and both
 * artworks, shows "Exhibited in" on an artwork page, uploads an installation
 * image, then removes one artwork and shows that staff still see its
 * exhibition history. There is no exhibition delete in the UI, so the
 * exhibition is cancelled at the end; the artworks are deleted.
 */
import { test, expect, Page } from '@playwright/test';
import { HERATIO_URL, isProd, startNarration, narrate, writeNarration, ensureLoggedIn } from './demo-helpers';
import { createArtwork, deleteArtwork, stamp, demoPng, DemoArtwork } from './gallery-demo-helpers';

const NAME = 'exhibition-with-artworks';

async function addArtwork(page: Page, art: DemoArtwork, section: string, position: string): Promise<void> {
  await page.locator('button[data-bs-target="#addObjectModal"]').first().click();
  const modal = page.locator('#addObjectModal');
  await expect(modal).toBeVisible();
  await page.locator('#objectSearch').pressSequentially(art.title.slice(0, 16), { delay: 60 });
  const hit = page.locator('#searchResults button', { hasText: art.title });
  await expect(hit).toBeVisible({ timeout: 10000 });
  await hit.click();
  await expect(page.locator('#selectedObjectId')).toHaveValue(String(art.id));
  await expect(page.locator('#selectedObject')).toContainText(art.title);
  await page.locator('#addSectionId').selectOption({ label: section });
  await modal.locator('[name="display_position"]').fill(position);
  await modal.locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle').catch(() => {});
  await expect(page.locator('table')).toContainText(art.title);
}

test.describe('Demo: Exhibition with artworks', () => {
  test.skip(isProd, 'Demo must run against a non-prod target - set HERATIO_URL to the dev box.');
  test.beforeEach(async ({ page }) => { await ensureLoggedIn(page); });

  test('Exhibition - section, two artworks, exhibited in, installation image, removal keeps history', async ({ page }) => {
    startNarration();
    const s = stamp();
    const exTitle = `Light and Land ${s}`;
    const section = `North Gallery ${s}`;
    let a1: DemoArtwork | null = null;
    let a2: DemoArtwork | null = null;
    let exUrl = '';

    try {
      await test.step('Create the exhibition', async () => {
        a1 = await createArtwork(page, `Morning Veld ${s}`);
        a2 = await createArtwork(page, `Evening Ridge ${s}`);
        await narrate(page, 'In this walkthrough we plan a gallery exhibition and place two artworks in it.', 4600);
        await page.goto(`${HERATIO_URL}/exhibition/add`);
        await page.fill('#ex-title', exTitle);
        await page.fill('#ex-subtitle', 'Landscapes from the collection');
        await page.selectOption('#ex-type', 'temporary');
        const today = new Date();
        await page.fill('#ex-opening', today.toISOString().slice(0, 10));
        await page.fill('#ex-closing', new Date(today.getTime() + 60 * 86400000).toISOString().slice(0, 10));
        await page.fill('#ex-venue-name', 'Demo Campus Gallery (example.test)');
        await page.fill('#ex-curator', 'Demo Curator (example.test)');
        await narrate(page, 'We give it a title, type, dates, venue and curator.', 3200);
        await page.locator('form[action$="/exhibition/add"] button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page).toHaveURL(/\/exhibition\/\d+$/);
        await expect(page.locator('h1').first()).toContainText(exTitle);
        await expect(page.locator('body')).toContainText('Demo Campus Gallery (example.test)');
        exUrl = page.url();
      });

      await test.step('Edit the exhibition', async () => {
        await page.locator(`a[href="${exUrl}/edit"]`).first().click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('#ex-title')).toHaveValue(exTitle);
        await page.fill('#ex-theme', 'Light on the South African landscape');
        await page.locator('form:has(#ex-title) button[type="submit"]').first().click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await page.goto(exUrl);
        await expect(page.locator('body')).toContainText(exTitle);
        const editRes = await page.request.get(`${exUrl}/edit`);
        expect(await editRes.text()).toContain('Light on the South African landscape');
        await narrate(page, 'A quick edit adds the exhibition theme.', 2600);
      });

      await test.step('Add a section', async () => {
        await page.goto(`${exUrl}/sections`);
        await page.locator('button[data-bs-target="#addSectionModal"]').first().click();
        await expect(page.locator('#addSectionModal')).toBeVisible();
        await page.fill('#addTitle', section);
        await page.selectOption('#addSectionType', 'gallery');
        await page.fill('#addFloor', 'Ground floor');
        await narrate(page, 'We add a section for the north gallery.', 2600);
        await page.locator('#addSectionModal button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText(section);
        await expect(page.locator('body')).toContainText('1 sections');
      });

      await test.step('Add two artworks', async () => {
        await page.goto(`${exUrl}/objects`);
        await narrate(page, 'Then we add the two artworks, searching by title and placing each in the section.', 4400);
        await addArtwork(page, a1!, section, 'North wall, left');
        await addArtwork(page, a2!, section, 'North wall, right');
        await expect(page.locator('table tbody tr')).toHaveCount(2);
        await page.goto(exUrl);
        await expect(page.locator('body')).toContainText('Objects (2)');
        await narrate(page, 'The exhibition now lists both artworks.', 2600);
      });

      await test.step('Exhibited in, on the artwork page', async () => {
        await page.goto(a1!.url);
        const area = page.locator('#exhibitedInArea');
        await area.scrollIntoViewIfNeeded();
        await expect(area).toContainText('Exhibited in');
        await expect(area).toContainText(exTitle);
        await expect(area).toContainText('Demo Campus Gallery (example.test)');
        await narrate(page, 'Each artwork page now shows the exhibition it is in, with dates, venue and status.', 4600);
      });

      await test.step('Upload an installation image', async () => {
        await page.goto(exUrl);
        await page.locator('button[data-bs-target="#addImageForm"]').click();
        await expect(page.locator('#mediaImage')).toBeVisible();
        await page.locator('#mediaImage').setInputFiles({ name: 'installation-view.png', mimeType: 'image/png', buffer: demoPng() });
        await page.selectOption('#mediaUsage', 'installation');
        await page.fill('#mediaTitle', 'North gallery installation view');
        await page.fill('#mediaCredits', 'Photo: Demo Photographer (example.test)');
        await narrate(page, 'We upload an installation photograph of the hang.', 2800);
        await page.locator('form[action$="/media"] button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('Installation images (1)');
        const img = page.locator('img[alt="North gallery installation view"]');
        await img.scrollIntoViewIfNeeded();
        await expect(img).toBeVisible();
        const src = await img.getAttribute('src');
        const res = await page.request.get(src!);
        expect(res.status()).toBe(200);
        expect(res.headers()['content-type']).toContain('image/');
        expect(await img.evaluate((el: HTMLImageElement) => el.naturalWidth)).toBeGreaterThan(0);
        await narrate(page, 'The image is shown on the exhibition page.', 2600);
      });

      await test.step('Remove one artwork; history is kept', async () => {
        await page.goto(`${exUrl}/objects`);
        page.on('dialog', (d) => d.accept());
        const row = page.locator('table tbody tr', { hasText: a2!.title });
        await row.locator('form[action*="/remove"] button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('table tbody tr', { hasText: a1!.title })).toHaveCount(1);
        await narrate(page, 'We take the second artwork out of the exhibition.', 2800);
        await page.goto(a2!.url);
        const area = page.locator('#exhibitedInArea');
        await area.scrollIntoViewIfNeeded();
        await expect(area).toContainText(exTitle);
        await expect(area).toContainText('Removed from this exhibition on');
        await narrate(page, 'Staff still see that it was in the exhibition, with the date it was removed.', 4200);
      });
    } finally {
      // No exhibition delete in the UI: cancel it so it drops out of current lists.
      if (exUrl) {
        await page.goto(exUrl).catch(() => {});
        const cancel = page.locator('.exhibition-transition[data-status="canceled"], .exhibition-transition[data-status="cancelled"]').first();
        if (await cancel.count()) {
          await page.locator('button:has-text("Change Status")').first().click().catch(() => {});
          await cancel.click().catch(() => {});
          await page.locator('#exhibitionConfirmStatus').click().catch(() => {});
          await page.waitForLoadState('networkidle').catch(() => {});
        }
      }
      await deleteArtwork(page, a1);
      await deleteArtwork(page, a2);
    }

    writeNarration(NAME, 'Exhibition with Artworks');
  });
});
