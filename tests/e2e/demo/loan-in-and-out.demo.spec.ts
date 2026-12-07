/**
 * DEMO WALKTHROUGH - Gallery loans in and out (narrated). Non-prod only.
 *
 * Makes its own fictional artwork, creates an outgoing and an incoming gallery
 * loan through the loan module, adds the artwork to the outgoing loan, moves it
 * through the workflow to On Loan, records its return, and shows the loan on
 * the artwork page. Deletes both loans and the artwork afterwards.
 */
import { test, expect, Page } from '@playwright/test';
import { HERATIO_URL, isProd, startNarration, narrate, writeNarration, ensureLoggedIn } from './demo-helpers';
import { createArtwork, deleteArtwork, stamp, csrf, DemoArtwork } from './gallery-demo-helpers';

const NAME = 'loan-in-and-out';

/** Fill and submit the gallery loan form; returns the new loan's URL. */
async function createLoan(page: Page, type: 'out' | 'in', title: string, partner: string): Promise<string> {
  await page.goto(`${HERATIO_URL}/loan/create?sector=gallery`);
  await expect(page.locator('#sector')).toHaveValue('gallery');
  await page.selectOption('#loan_type', type);
  await page.fill('#title', title);
  await page.fill('#partner_institution', partner);
  await page.fill('#partner_contact_email', 'registrar@example.test');
  const today = new Date();
  const iso = (d: Date) => d.toISOString().slice(0, 10);
  await page.fill('#start_date', iso(today));
  await page.fill('#end_date', iso(new Date(today.getTime() + 90 * 86400000)));
  await page.locator('#loanForm button[type="submit"]').click();
  await page.waitForLoadState('networkidle').catch(() => {});
  await expect(page).toHaveURL(/\/loan\/\d+$/);
  await expect(page.locator('body')).toContainText(title);
  await expect(page.locator('body')).toContainText(partner);
  return page.url();
}

/** Move the loan on to its next status through the Change Status menu. */
async function transition(page: Page, status: string): Promise<void> {
  const label = status.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  await page.locator('button:has-text("Change Status")').click();
  await page.locator('.dropdown-menu.show button.dropdown-item', { hasText: label }).first().click();
  const modal = page.locator('#transitionModal');
  await expect(modal).toBeVisible();
  await expect(page.locator('#transition-new-status')).toHaveValue(status);
  await modal.locator('button[type="submit"]').click();
  await page.waitForLoadState('networkidle').catch(() => {});
  await expect(page.locator('body')).toContainText(label);
}

async function deleteLoan(page: Page, url: string): Promise<void> {
  if (!url) return;
  await page.goto(url).catch(() => {});
  const token = await csrf(page);
  await page.request.post(`${url}/delete`, { form: { _token: token }, maxRedirects: 0 }).catch(() => {});
}

test.describe('Demo: Gallery loans in and out', () => {
  test.skip(isProd, 'Demo must run against a non-prod target - set HERATIO_URL to the dev box.');
  test.beforeEach(async ({ page }) => { await ensureLoggedIn(page); });

  test('Loans - outgoing through to on loan and returned, plus an incoming loan', async ({ page }) => {
    startNarration();
    const s = stamp();
    let art: DemoArtwork | null = null;
    let outUrl = '';
    let inUrl = '';
    const outTitle = `Travelling show ${s}`;
    const inTitle = `Borrowed portrait ${s}`;

    try {
      await test.step('Create an outgoing loan', async () => {
        art = await createArtwork(page, `Loan Study ${s}`);
        await narrate(page, 'Gallery loans use the loan module. We start with an outgoing loan to another gallery.', 5000);
        outUrl = await createLoan(page, 'out', outTitle, 'Demo Regional Gallery (example.test)');
        await expect(page.locator('body')).toContainText('Outgoing');
        await expect(page.locator('body')).toContainText('Gallery');
        await expect(page.locator('body')).toContainText('Draft');
        await narrate(page, 'The loan is created as a draft, in the gallery sector, with its own loan number.', 4600);
      });

      await test.step('Add the artwork', async () => {
        await page.locator('#object-search').scrollIntoViewIfNeeded();
        await page.locator('#object-search').pressSequentially(art!.title.slice(0, 14), { delay: 60 });
        const hit = page.locator('#object-search-results a', { hasText: art!.title });
        await expect(hit).toBeVisible({ timeout: 10000 });
        await hit.click();
        await expect(page.locator('#object-id')).toHaveValue(String(art!.id));
        await page.locator('input[name="insurance_value"]').first().fill('25000');
        await narrate(page, 'We search for the artwork by title and add it to the loan with its insurance value.', 4600);
        await page.locator('form[action*="/add-object"] button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('Loan Objects (1)');
        await expect(page.locator('body')).toContainText(art!.title);
      });

      await test.step('Move it through the workflow to on loan', async () => {
        await narrate(page, 'The loan now moves through its workflow: submitted, reviewed, approved, prepared, dispatched, in transit and received.', 6400);
        for (const st of ['submitted', 'under_review', 'approved', 'preparing', 'dispatched', 'in_transit', 'received']) {
          await transition(page, st);
        }
        await transition(page, 'on_loan');
        await expect(page.locator('.badge', { hasText: 'On Loan' }).first()).toBeVisible();
        await narrate(page, 'The artwork is now on loan to the borrowing gallery.', 3000);
      });

      await test.step('Seen on the artwork page', async () => {
        await page.goto(art!.url);
        const area = page.locator('#loansArea');
        await area.scrollIntoViewIfNeeded();
        await expect(area).toContainText(outTitle);
        await expect(area).toContainText('Demo Regional Gallery (example.test)');
        await narrate(page, 'Staff see the loan on the artwork page, with the partner, dates and status.', 4200);
        await area.locator('a').first().click();
        await page.waitForLoadState('networkidle').catch(() => {});
        expect(page.url()).toBe(outUrl);
      });

      await test.step('Record the return', async () => {
        await page.locator('button[data-bs-target="#returnModal"]').click();
        const modal = page.locator('#returnModal');
        await expect(modal).toBeVisible();
        await page.fill('#return-date', new Date().toISOString().slice(0, 10));
        await page.fill('#return-notes', 'Returned in good order (demo).');
        await narrate(page, 'When the work comes back we record the return.', 2800);
        await modal.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await expect(page.locator('body')).toContainText('Loan return recorded. Status is now: returned.');
        await expect(page.locator('.badge', { hasText: 'Returned' }).first()).toBeVisible();
        // The header button goes; the modal's own submit stays in the markup.
        await expect(page.locator('button[data-bs-target="#returnModal"]')).toHaveCount(0);
        await page.goto(art!.url);
        const area = page.locator('#loansArea');
        await area.scrollIntoViewIfNeeded();
        await expect(area).toContainText(/Returned/);
        await narrate(page, 'The loan shows as returned, here on the artwork as well.', 3200);
      });

      await test.step('An incoming loan', async () => {
        await narrate(page, 'Incoming loans, where the gallery borrows a work, are recorded the same way.', 4000);
        inUrl = await createLoan(page, 'in', inTitle, 'Demo Private Collection (example.test)');
        await expect(page.locator('body')).toContainText('Incoming');
        await page.goto(`${HERATIO_URL}/gallery/loans`);
        await expect(page.locator('body')).toContainText(inTitle);
        await expect(page.locator('body')).toContainText(outTitle);
        await narrate(page, 'Both loans are listed under the gallery loans.', 2800);
      });
    } finally {
      await deleteLoan(page, outUrl);
      await deleteLoan(page, inUrl);
      await deleteArtwork(page, art);
    }

    writeNarration(NAME, 'Gallery Loans In and Out');
  });
});
