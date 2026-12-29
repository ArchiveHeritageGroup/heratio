# Signing in through your organisation (OpenID Connect)

Heratio can add a sign-in button that sends staff to the organisation's identity provider, such as Microsoft Entra ID, Google Workspace, Okta or Keycloak. The provider confirms who the person is; Heratio still decides what they may do.

Set it up under **Admin > Settings > Single sign-on (OIDC)** (`/admin/settings/oidc`). Only administrators can change it.

## How it works

- With single sign-on on, the sign-in page shows a button (by default "Sign in with your organisation") under the normal password form.
- The button takes the person to the identity provider. After they sign in there, the provider sends them back to Heratio at the redirect URI.
- The provider only confirms who the person is. They must **already have an active Heratio account with the same email address** as the one the provider gives. Heratio does not create accounts. When the provider says the email address is not verified, the sign-in is refused.
- Permissions come from the person's Heratio groups, exactly as before. Groups at the identity provider can set some Heratio groups when group mapping is on (below).
- The password form stays, so the local administrator can always sign in, even when the identity provider is down.
- Two-factor sign-in, where a person has set it up in Heratio, still applies after a single sign-on. Heratio's password expiry rules do not, because the password belongs to the identity provider.
- When single sign-on fails, the person sees one general message and is back on the sign-in page. The reason goes to the Laravel log, marked `[oidc]`.

## Setting it up

1. Open `/admin/settings/oidc` and copy the **Redirect URI** shown there, for example `https://archive.example.org/oidc/callback`.
2. At the identity provider, create an application (a "client") of the web type, with that redirect URI. Note its client ID, and its client secret if it has one.
3. Back in Heratio, enter the issuer and client ID (and the secret, if any), switch **Sign in through OpenID Connect** on and save.
4. Sign out and try the button with an account whose email address matches a Heratio account.

| Setting | What to enter |
| --- | --- |
| Sign in through OpenID Connect | The switch. Off by default; the button and the sign-on addresses do not exist while it is off. |
| Redirect URI | Shown, not entered: register it with the identity provider. |
| Issuer | The provider's issuer address, which must start with `https://`. Heratio reads the rest from the provider's discovery document (`/.well-known/openid-configuration`). |
| Client ID | From the application at the identity provider. |
| Client secret | Optional; leave it empty for a public client. It is stored encrypted and never shown again; leave it blank to keep the stored one. |
| Scopes | Usually `openid email profile`. |
| Email claim | The ID token claim that holds the email address, usually `email`. Some Entra ID set-ups use `preferred_username`. It is matched against the Heratio account's email, ignoring capitals. |
| Button label | The text on the sign-in button, for example "Sign in with Staff ID". |

: Single sign-on settings

Issuer examples: Keycloak `https://login.example.org/realms/staff`; Microsoft Entra ID `https://login.microsoftonline.com/<tenant id>/v2.0`; Google `https://accounts.google.com`.

## Group mapping

Group mapping is off by default. Switch it on in the **Group mapping** block of the settings page when you want the identity provider to decide some of a person's Heratio groups.

- **Group attribute**: where the identity provider lists the person's groups. A claim in the ID token, usually `groups`, which is used when the field is empty. Microsoft Entra ID puts group object IDs there unless the application is set to send names, so write the IDs in the map.
- **Map**: one line per mapping, `provider group = Heratio group`, where the Heratio group is its name or number. Capitals are ignored, and lines starting with `#` are notes. Several lines may name the same provider group or the same Heratio group.

At each sign-in Heratio adds the mapped Heratio groups the person's provider groups give, and removes mapped Heratio groups they no longer qualify for. Heratio groups that do not appear in the map are never changed, so groups given by hand stay. The administrator, authenticated and anonymous groups cannot be mapped: administrator rights are always given in Heratio, and the provider cannot take away the local administrator's access. Changes reach the person's permissions at once and are written to the Laravel log.

Example:

```
archive-staff = editor
# Entra ID group object ID
3f1c2a9e-0000-4000-8000-000000000001 = contributor
```

## Security

Heratio uses the authorisation code flow with PKCE, a one-time state value against forged returns, and a nonce against replayed tokens. The ID token's signature is checked against the provider's published keys, along with its issuer, audience and expiry. The provider's discovery document and keys are kept for an hour.

## When it does not work

- **"Single sign-on did not work"**: the Laravel log line starting `[oidc]` says why, for example `no active account has the email address the identity provider gave`, `the identity provider has not verified the email address`, `the ID token was issued for another client` or `callback without a matching state` (the person waited too long, or used the back button).
- **The provider says the redirect URI is not allowed**: register exactly the address shown on the settings page, including `https`.
- After changing the identity provider's keys or issuer, allow up to an hour, or clear the application cache.

## See also

Sign-in through a SAML 2.0 identity provider is described in [Signing in through your institution (SAML 2.0)](saml-sign-in-user-guide.md), and directory sign-in by username and password in [Signing in through an LDAP directory](ldap-sign-in-user-guide.md).

*Part of the Heratio platform | Added 29 December 2026*
