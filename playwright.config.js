// Audit H-29: playwright.config.ts is the only Playwright configuration. This
// file used to be a second, different config (localhost default, its own
// projects and dev server), so which one a command picked was ambiguous. It now
// just re-exports the TypeScript config.
export { default } from './playwright.config.ts';
