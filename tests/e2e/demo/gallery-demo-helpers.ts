/**
 * Shared helpers for the gallery demo walkthroughs (valuation, loans,
 * exhibition, artwork request, condition report). Each walkthrough needs an
 * artwork of its own to work on; these make one quickly through the same
 * gallery form the cataloguer uses (posted with the page's own CSRF token, so
 * it goes through the real validation) and remove it again afterwards.
 */
import { Page, expect } from '@playwright/test';
import * as zlib from 'zlib';
import { HERATIO_URL } from './demo-helpers';

export interface DemoArtwork { title: string; slug: string; id: number; url: string }

/** The CSRF token of the page the browser has open. */
export async function csrf(page: Page): Promise<string> {
  const t = await page.locator('meta[name="csrf-token"]').first().getAttribute('content').catch(() => null)
    ?? await page.locator('input[name="_token"]').first().inputValue().catch(() => '');
  return t || '';
}

/** A short unique suffix for fictional demo names. */
export const stamp = (): string => `${Date.now()}`.slice(-7);

/**
 * Create a gallery artwork through the gallery add form's own endpoint and
 * return its slug, id and URL. "Save anyway" skips the Generic template's
 * required-field check, which the artwork walkthrough itself demonstrates.
 */
export async function createArtwork(page: Page, title: string, extra: Record<string, string> = {}): Promise<DemoArtwork> {
  await page.goto(`${HERATIO_URL}/gallery/add`);
  const token = await page.locator('#editForm input[name="_token"]').inputValue();
  const res = await page.request.post(`${HERATIO_URL}/gallery/store`, {
    form: {
      _token: token,
      template: 'painting',
      title,
      object_number: `NWU-DEMO-${stamp()}`,
      work_type: 'painting',
      creator_display: 'Demo Painter (example.test)',
      creation_date_display: 'ca. 1965',
      materials_display: 'oil on canvas',
      dimensions_display: '60 x 45 cm',
      saveAnyway: '1',
      ...extra,
    },
    maxRedirects: 0,
  });
  const loc = res.headers()['location'] || '';
  const slug = loc.split('/gallery/')[1]?.replace(/[?#].*$/, '') || '';
  expect(slug, `gallery store should redirect to the new artwork (status ${res.status()})`).toBeTruthy();
  const url = `${HERATIO_URL}/gallery/${slug}`;
  const id = await artworkId(page, url);
  return { title, slug, id, url };
}

/** The information_object id of an artwork, read from its page (the Add valuation link carries it). */
export async function artworkId(page: Page, url: string): Promise<number> {
  const html = await (await page.request.get(url)).text();
  const m = html.match(/valuations\/create\?object_id=(\d+)/) || html.match(/ahgTranslateSbsModal-(\d+)/);
  return m ? Number(m[1]) : 0;
}

/** Delete an artwork through the gallery delete action (clean-up, off camera). */
export async function deleteArtwork(page: Page, art: DemoArtwork | null): Promise<void> {
  if (!art?.slug) return;
  await page.goto(art.url).catch(() => {});
  const token = await csrf(page);
  await page.request.post(`${HERATIO_URL}/gallery/${art.slug}/delete`, { form: { _token: token }, maxRedirects: 0 }).catch(() => {});
}

/** Scroll smoothly to an element so the viewer sees it, then pause briefly. */
export async function showOnScreen(page: Page, selector: string): Promise<void> {
  const el = page.locator(selector).first();
  await el.scrollIntoViewIfNeeded().catch(() => {});
  await page.waitForTimeout(800);
}

/**
 * A small, valid PNG made in memory (a diagonal colour gradient), so the
 * upload walkthroughs need no binary fixture in the repo.
 */
export function demoPng(width = 320, height = 200): Buffer {
  const crcTable = Array.from({ length: 256 }, (_, n) => {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    return c >>> 0;
  });
  const crc = (buf: Buffer) => {
    let c = 0xffffffff;
    for (const b of buf) c = crcTable[(c ^ b) & 0xff] ^ (c >>> 8);
    return (c ^ 0xffffffff) >>> 0;
  };
  const chunk = (type: string, data: Buffer) => {
    const len = Buffer.alloc(4); len.writeUInt32BE(data.length);
    const td = Buffer.concat([Buffer.from(type, 'ascii'), data]);
    const c = Buffer.alloc(4); c.writeUInt32BE(crc(td));
    return Buffer.concat([len, td, c]);
  };
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(width, 0); ihdr.writeUInt32BE(height, 4);
  ihdr[8] = 8; ihdr[9] = 2; ihdr[10] = 0; ihdr[11] = 0; ihdr[12] = 0; // 8-bit RGB
  const raw = Buffer.alloc((width * 3 + 1) * height);
  for (let y = 0; y < height; y++) {
    const row = y * (width * 3 + 1);
    raw[row] = 0;
    for (let x = 0; x < width; x++) {
      const i = row + 1 + x * 3;
      raw[i] = 16 + Math.round((x / width) * 200);   // towards gold
      raw[i + 1] = 55 + Math.round((y / height) * 120);
      raw[i + 2] = 62;
    }
  }
  return Buffer.concat([
    Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
    chunk('IHDR', ihdr),
    chunk('IDAT', zlib.deflateSync(raw)),
    chunk('IEND', Buffer.alloc(0)),
  ]);
}
