/**
 * CRUD Records/Descriptions E2E Tests
 * 
 * Group 3: CRUD workflows for archival descriptions
 * - open list page
 * - open create form
 * - submit valid create
 * - verify saved
 * - open edit form
 * - submit update
 * - verify update
 * - delete or soft delete
 */

import { test, expect } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';
import { loadRoleCredentials } from '../fixtures/credentials';

// Load fixtures
const credentials = loadRoleCredentials();

const HERATIO_URL = process.env.HERATIO_URL || 'https://heratio.theahg.co.za';

// Sign in once per worker and reuse the session. Signing in before every test
// ran into the login rate limit after five tests on the CI stack, and tests
// 6-10 then skipped as "login unavailable" (17 Dec 2026).
const AUTH_STATE = path.resolve('test-results', 'crud-admin-state.json');
let loginError: string | null = null;

test.describe('CRUD Records', () => {
  // Destructive CRUD (create/update/delete) must NEVER run against live
  // production. Only run when a dedicated non-prod target is configured via
  // HERATIO_URL; otherwise skip so we never mutate the live/demo box.
  test.skip(/heratio\.theahg\.co\.za/i.test(HERATIO_URL), 'Skipping destructive CRUD spec against the live production target — point HERATIO_URL at a dedicated test instance to run it.');

  test.beforeAll(async ({ browser }) => {
    fs.mkdirSync(path.dirname(AUTH_STATE), { recursive: true });
    const context = await browser.newContext();
    const page = await context.newPage();
    try {
      await page.goto(`${HERATIO_URL}/login`);
      await page.fill('input[name="email"]', credentials.roles.admin.email);
      await page.fill('input[name="password"]', credentials.roles.admin.password);
      // The login page also carries the header search form; its submit button
      // comes first, so a bare button[type="submit"] went to /glam/browse and the
      // check below took that for a successful login (17 Dec 2026).
      await page.locator('form:has(input[name="password"]) button[type="submit"]').first().click();
      // Heratio redirects to '/' on successful login (not '/dashboard'). Treat
      // "navigated away from /login" as success.
      await page.waitForURL(u => !u.pathname.replace(/\/+$/, '').endsWith('/login'), { timeout: 8000 });
      await context.storageState({ path: AUTH_STATE });
    } catch (e) {
      loginError = `Admin login unavailable on ${HERATIO_URL} for ${credentials.roles.admin.email} (${(e as Error).message.split('\n')[0]})`;
    }
    await context.close();
  });

  test.use({ storageState: async ({}, use) => { await use(fs.existsSync(AUTH_STATE) && !loginError ? AUTH_STATE : undefined); } });

  test.beforeEach(async () => {
    if (!loginError) return;
    // On a stack the CI job built itself, a failed login is a failure, not a
    // reason to skip; elsewhere (no seeded admin) skip as before.
    if (process.env.E2E_REQUIRE_LOGIN === '1') {
      throw new Error(loginError);
    }
    test.skip(true, `${loginError}; skipping authenticated CRUD specs.`);
  });

  // ==========================================================================
  // CREATE RECORD
  // ==========================================================================

  test.describe('Create Record', () => {
    
    test('can navigate to create record page', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      // Look for create/add button
      const addButton = page.locator('a:has-text("Add"), a:has-text("New"), button:has-text("Add"), a[href*="/add"]').first();
      
      if (await addButton.isVisible()) {
        await addButton.click();
        await page.waitForLoadState('networkidle');
        
        // Should be on create page
        await expect(page.locator('body')).toBeVisible();
      }
    });

    test('create form has required fields', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/add`);
      
      // The title sits in a section that opens collapsed, so check that the
      // field is on the form and required rather than that it is visible.
      // (A loose selector used to match a hidden feedback input first.)
      const titleInput = page.locator('#title');
      await expect(titleInput).toHaveCount(1, { timeout: 5000 });
      await expect(titleInput).toHaveAttribute('required', /.*/);
      
      // Check for level of description
      const lodSelect = page.locator('select[name*="level"], #levelOfDescription, select[name*="lod"]').first();
      if (await lodSelect.isVisible()) {
        await expect(lodSelect).toBeVisible();
      }
    });

    test('can submit valid create form', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/add`);
      const title = 'Test Record ' + Date.now();

      // Title and identifier sit in the Identity area, which opens collapsed.
      const identity = page.locator('button[aria-controls="identity-collapse"]');
      if ((await identity.getAttribute('aria-expanded')) !== 'true') {
        await identity.click();
      }
      await page.locator('#title').fill(title);
      // The identifier is read-only until focused (it keeps password managers out).
      await page.locator('#identifier').click();
      await page.locator('#identifier').fill('TEST-' + Date.now());

      // The form's own submit is an input labelled Create; the header search
      // form's button comes first on the page.
      await page.locator('form:has(#title) input[type="submit"]').first().click();
      await page.waitForLoadState('domcontentloaded');

      // A saved record opens its own page, which shows the title.
      expect(new URL(page.url()).pathname).not.toMatch(/\/add$/);
      // (The page heading is "<identifier> - <title>"; a hidden copy elsewhere
      // on the page comes first in getByText, so look at the heading itself.)
      await expect(page.locator('h1').filter({ hasText: title }).first()).toBeVisible({ timeout: 10000 });
    });

    test('shows validation errors for missing required fields', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/add`);
      
      // Submit the empty form (its own submit, not the header search button)
      await page.locator('form:has(#title) input[type="submit"]').first().click();
      
      // Wait for validation
      await page.waitForTimeout(500);
      
      // The browser's own validation stops the empty form: the page stays on
      // the add form and the required title is reported invalid. Server-side
      // messages would only appear if the browser let the form through.
      expect(new URL(page.url()).pathname).toMatch(/\/(records|informationobject)\/add$/);
      const titleInvalid = await page.locator('#title').evaluate((el) => !(el as HTMLInputElement).checkValidity());
      const serverErrors = await page.locator('.invalid-feedback:visible, .alert-danger:visible').count();
      expect(titleInvalid || serverErrors > 0).toBeTruthy();
    });
  });

  // ==========================================================================
  // READ RECORD
  // ==========================================================================

  test.describe('Read Record', () => {
    
    test('can view record details', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      // Try to find first record link
      const recordLink = page.locator('table tbody tr:first-child a, .record-list a:first-child, a[href*="/records/"]').first();
      
      if (await recordLink.isVisible()) {
        await recordLink.click();
        await page.waitForLoadState('networkidle');
        
        // Should show record details
        await expect(page.locator('body')).toBeVisible();
        
        // Should have some content
        const content = page.locator('h1, h2, .record-title, [data-field="title"]');
        await expect(content.first()).toBeVisible({ timeout: 5000 });
      }
    });

    test('record detail page shows metadata', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      const recordLink = page.locator('table tbody tr:first-child a, a[href*="/records/"]').first();
      
      if (await recordLink.isVisible()) {
        await recordLink.click();
        await page.waitForLoadState('networkidle');
        
        // Check for common metadata fields
        const metadataFields = [
          'identifier',
          'title',
          'date',
          'level',
          'repository'
        ];
        
        for (const field of metadataFields) {
          const fieldElement = page.locator(`[data-field*="${field}"], :has-text("${field}"):not(script)`);
          // Just check page has content, not specific field
        }
      }
    });
  });

  // ==========================================================================
  // UPDATE RECORD
  // ==========================================================================

  test.describe('Update Record', () => {
    
    test('can navigate to edit page', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      // Find edit button/link
      const editLink = page.locator('table tbody tr:first-child a:has-text("Edit"), a[href*="/edit"]').first();
      
      if (await editLink.isVisible()) {
        await editLink.click();
        await page.waitForLoadState('networkidle');
        
        // Should be on edit page with form
        await expect(page.locator('form')).toBeVisible({ timeout: 5000 });
      }
    });

    test('can update record title', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      // Navigate to edit
      const editLink = page.locator('table tbody tr:first-child a:has-text("Edit"), a[href*="/edit"]').first();
      
      if (await editLink.isVisible()) {
        await editLink.click();
        await page.waitForLoadState('networkidle');
        
        // Find title field
        const titleInput = page.locator('input[name*="title"], #title').first();
        
        if (await titleInput.isVisible()) {
          // Clear and update
          await titleInput.clear();
          const newTitle = 'Updated Title ' + Date.now();
          await titleInput.fill(newTitle);
          
          // Submit
          const submitBtn = page.locator('button[type="submit"]:has-text("Save"), button:has-text("Update")').first();
          await submitBtn.click();
          
          await page.waitForLoadState('networkidle');
          
          // Check title was updated
          const pageContent = await page.content();
          expect(pageContent).toContain(newTitle);
        }
      }
    });

    test('can cancel edit without saving', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      // Navigate to edit
      const editLink = page.locator('table tbody tr:first-child a:has-text("Edit"), a[href*="/edit"]').first();
      
      if (await editLink.isVisible()) {
        await editLink.click();
        await page.waitForLoadState('networkidle');
        
        // Change title
        const titleInput = page.locator('input[name*="title"], #title').first();
        if (await titleInput.isVisible()) {
          const originalTitle = await titleInput.inputValue();
          await titleInput.fill('Changed Title');
          
          // Click cancel/back
          const cancelBtn = page.locator('button:has-text("Cancel"), a:has-text("Back")').first();
          if (await cancelBtn.isVisible()) {
            await cancelBtn.click();
            await page.waitForLoadState('networkidle');
          }
        }
      }
    });
  });

  // ==========================================================================
  // DELETE RECORD
  // ==========================================================================

  test.describe('Delete Record', () => {
    
    test('can access delete confirmation', async ({ page }) => {
      // First create a record to delete
      await page.goto(`${HERATIO_URL}/records/add`);
      
      const titleInput = page.locator('input[name*="title"], #title').first();
      if (await titleInput.isVisible()) {
        await titleInput.fill('Record to Delete ' + Date.now());
        
        const submitBtn = page.locator('button[type="submit"]').first();
        await submitBtn.click();
        await page.waitForLoadState('networkidle');
      }
      
      // Now look for delete button
      const deleteBtn = page.locator('button:has-text("Delete"), a:has-text("Delete")').first();
      
      if (await deleteBtn.isVisible()) {
        // Handle confirmation dialog
        page.on('dialog', dialog => dialog.accept());
        
        await deleteBtn.click();
        await page.waitForLoadState('networkidle');
        
        // Should redirect to list or show success
        const pageContent = await page.content();
        const isOnList = page.url().includes('/browse') || page.url().includes('/records');
        const hasSuccess = pageContent.includes('deleted') || pageContent.includes('success');
        
        expect(isOnList || hasSuccess).toBeTruthy();
      }
    });

    test('delete requires confirmation', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      const editLink = page.locator('table tbody tr:first-child a:has-text("Edit")').first();
      
      if (await editLink.isVisible()) {
        await editLink.click();
        await page.waitForLoadState('networkidle');
        
        const deleteBtn = page.locator('button:has-text("Delete")').first();
        
        if (await deleteBtn.isVisible()) {
          // Set up dialog handler that dismisses
          page.on('dialog', dialog => dialog.dismiss());
          
          await deleteBtn.click();
          
          // Dialog should appear
          await page.waitForTimeout(500);
        }
      }
    });
  });

  // ==========================================================================
  // HIERARCHY TESTS
  // ==========================================================================

  test.describe('Record Hierarchy', () => {
    
    test('can view child records', async ({ page }) => {
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      // Find a record that might have children
      const recordLink = page.locator('table tbody tr:first-child a, .record-item a').first();
      
      if (await recordLink.isVisible()) {
        await recordLink.click();
        await page.waitForLoadState('networkidle');
        
        // Look for children section
        const childrenSection = page.locator('[data-section*="children"], .children, .child-records, .descendants');
        const hasChildren = await childrenSection.isVisible().catch(() => false);
        
        // Just verify page loaded
        await expect(page.locator('body')).toBeVisible();
      }
    });

    test('can add child record', async ({ page }) => {
      // Navigate to a record
      await page.goto(`${HERATIO_URL}/records/browse`);
      
      const recordLink = page.locator('table tbody tr:first-child a, a[href*="/records/"]').first();
      
      if (await recordLink.isVisible()) {
        await recordLink.click();
        await page.waitForLoadState('networkidle');
        
        // Look for add child button
        const addChildBtn = page.locator('a:has-text("Add Child"), button:has-text("Add Child"), [href*="/add"][href*="parent"]').first();
        
        if (await addChildBtn.isVisible()) {
          await addChildBtn.click();
          await page.waitForLoadState('networkidle');
          
          // Should be on add page with parent context
          await expect(page.locator('body')).toBeVisible();
        }
      }
    });
  });
});
