/**
 * Role credentials for the E2E suites.
 *
 * role-credentials.json keeps the shape (roles -> email, password) but no
 * passwords: each password is a "${E2E_..._PASSWORD}" placeholder filled from
 * the environment here. Set E2E_ADMIN_PASSWORD, E2E_EDITOR_PASSWORD,
 * E2E_USER_PASSWORD and E2E_RESEARCHER_PASSWORD locally or as CI secrets.
 * An unset variable becomes an empty string, so a login simply fails.
 */
import fs from 'fs';

export interface RoleCredential {
  email: string;
  password: string;
  description?: string;
}

export interface RoleCredentials {
  roles: Record<string, RoleCredential>;
}

export function expandEnv(value: string): string {
  return value.replace(/\$\{([A-Z0-9_]+)\}/g, (_m, name: string) => process.env[name] ?? '');
}

export function loadRoleCredentials(): RoleCredentials {
  const file = new URL('./role-credentials.json', import.meta.url);
  const raw = JSON.parse(fs.readFileSync(file, 'utf-8')) as RoleCredentials;
  for (const role of Object.values(raw.roles)) {
    role.email = expandEnv(role.email ?? '');
    role.password = expandEnv(role.password ?? '');
  }

  return raw;
}
