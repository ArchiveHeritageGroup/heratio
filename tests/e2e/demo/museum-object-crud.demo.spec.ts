/**
 * DEMO WALKTHROUGH - Museum Object (CIDOC CRM): full CRUD (narrated). Non-prod only.
 */
import { defineCrudDemo, ensureValue } from './demo-helpers';

defineCrudDemo({
  name: 'museum-object-crud',
  display: 'Museum Object CRUD',
  noun: 'museum object',
  browse: '/museum/browse',
  add: '/museum/add',
  req: 'title',
  makeVal: () => `Demo Museum Object ${Date.now()}`,
  extra: {
    object_number: () => `MUS-${Date.now()}`,
    work_type: 'painting',
    title_type: '',        // required select -> first real option
    creator_display: 'Demo Artist',
    creator_role: 'artist',
    // The Generic Object template refuses a save without these (Save anyway aside).
    creation_date_display: 'ca. 1950',
    dimensions_display: '50 x 60 cm',
    materials_display: 'oil on canvas',
    support: 'canvas',
    repository: '',        // required select -> first real option
  },
  hasRic: true,
  // The creator is an authority autocomplete with a hidden 'creator' id, which
  // fillFields cannot drive. Take the first authority record the search offers.
  beforeCreate: async (page) => {
    const res = await page.request.get(new URL('/actor/autocomplete?query=a&limit=1', page.url()).toString());
    const hit = ((await res.json().catch(() => [])) as Array<{ id: number }>)[0];
    if (hit) await ensureValue(page, 'creator', String(hit.id));
  },
});
