# Signing in through your institution (SAML 2.0)

Heratio can add a sign-in button that sends staff to the institution's SAML identity provider: Shibboleth, a university or research federation, Microsoft Entra ID, ADFS or Keycloak. The provider confirms who the person is; Heratio still decides what they may do.

Set it up under **Admin > Settings > Single sign-on (SAML)** (`/admin/settings/saml`). Only administrators can change it.

## How it works

- With SAML sign-in on, the sign-in page shows a button (by default "Sign in through your institution (SAML)") under the normal password form.
- The button sends the person to the identity provider with a sign-in request. After they sign in there, the provider posts a signed answer back to Heratio at the assertion consumer service address.
- The provider only confirms who the person is. They must **already have an active Heratio account with the same email address** as the one the provider gives. Heratio does not create accounts.
- Permissions come from the person's Heratio groups, exactly as before. Groups at the identity provider can set some Heratio groups when group mapping is on (below).
- The password form stays, so the local administrator can always sign in, even when the identity provider is down.
- Two-factor sign-in, where a person has set it up in Heratio, still applies after a single sign-on. Heratio's password expiry rules do not, because the password belongs to the identity provider.
- Only sign-ins started from Heratio's button are accepted. A sign-in started at the provider's own portal (IdP-initiated) is refused; give people the Heratio address instead.
- Signing out of Heratio does not sign the person out of the identity provider (single logout is not supported).
- When single sign-on fails, the person sees one general message and is back on the sign-in page. The reason goes to the Laravel log, marked `[saml]`.

## Setting it up

1. Open `/admin/settings/saml`. Under **Give these to the identity provider** you see Heratio's entity ID, for example `https://archive.example.org/saml/metadata`, and the assertion consumer service, for example `https://archive.example.org/saml/acs`.
2. At the identity provider, register Heratio as a service provider. Most providers can read Heratio's metadata straight from the entity ID address. Ask the provider to release the person's email address, either as the NameID or as an attribute.
3. From the provider's metadata, copy its entity ID, its single sign-on address for the HTTP-Redirect binding, and its signing certificate into Heratio.
4. Enter the name of the email attribute, or leave it empty to use the NameID. Switch **Sign in through SAML 2.0** on and save.
5. Sign out and try the button with an account whose email address matches a Heratio account.

| Setting | What to enter |
| --- | --- |
| Sign in through SAML 2.0 | The switch. Off by default; the button and the sign-in addresses do not exist while it is off. The metadata address always answers. |
| Service provider entity ID | Shown, not entered. It is also the address of Heratio's metadata. |
| Assertion consumer service | Shown, not entered: where the provider posts its answer (HTTP-POST binding). |
| Identity provider entity ID | The provider's `entityID`, from its metadata. |
| Single sign-on address | The provider's `SingleSignOnService` address for the HTTP-Redirect binding. It must start with `https://`. |
| Signing certificate | The X.509 certificate the provider signs with, from its metadata, with or without the BEGIN and END lines. Heratio checks that it can be read before saving. |
| Email attribute | The attribute that holds the email address. Leave empty to use the NameID. It is matched against the Heratio account's email, ignoring capitals. |
| Button label | The text on the sign-in button, for example "Sign in with University ID". |

: SAML single sign-on settings

Common email attributes: Shibboleth and most federations `urn:oid:0.9.2342.19200300.100.1.3` (mail); Microsoft Entra ID and ADFS `http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress`; Keycloak `email`, or the NameID with the email format.

## Group mapping

Group mapping is off by default. Switch it on in the **Group mapping** block of the settings page when you want the identity provider to decide some of a person's Heratio groups.

- **Group attribute**: where the identity provider lists the person's groups. The name of the SAML attribute that carries the groups, for example `eduPersonEntitlement`, `urn:oid:1.3.6.1.4.1.5923.1.1.1.7` or `http://schemas.microsoft.com/ws/2008/06/identity/claims/groups`. There is no default; ask the provider to release the attribute.
- **Map**: one line per mapping, `provider group = Heratio group`, where the Heratio group is its name or number. Capitals are ignored, and lines starting with `#` are notes. Several lines may name the same provider group or the same Heratio group.

At each sign-in Heratio adds the mapped Heratio groups the person's provider groups give, and removes mapped Heratio groups they no longer qualify for. Heratio groups that do not appear in the map are never changed, so groups given by hand stay. The administrator, authenticated and anonymous groups cannot be mapped: administrator rights are always given in Heratio, and the provider cannot take away the local administrator's access. Changes reach the person's permissions at once and are written to the Laravel log.

Example:

```
urn:mace:example.org:archive-staff = editor
library = contributor
```

## Security

Heratio accepts only assertions signed with the certificate entered on the settings page. Each answer is also checked for issuer, audience, destination, time window and the schema. It must answer a sign-in request Heratio sent in the last 10 minutes. Each request can be answered once, so a replayed or forged answer is refused. Heratio refuses answers larger than 256 KB, and answers that carry their own RSA key in place of the pinned certificate. Heratio's requests are not signed and it does not ask for encrypted assertions.

## When it does not work

- **"Single sign-on did not work"**: the Laravel log line starting `[saml]` says why. For example:
  - `no active account has the email address the identity provider gave`;
  - `the assertion has no email address`: the provider is not releasing it, or the email attribute name is wrong;
  - `the response does not answer a sign-in this site started`: an IdP-initiated sign-in, a second use of the same answer, or more than 10 minutes at the provider;
  - `the response failed its checks`, followed by the reason php-saml gives, for example a wrong certificate, entity ID or clock.
- **The provider says Heratio is not a known service provider**: register exactly the entity ID shown on the settings page, including `https`.
- When the provider renews its signing certificate, paste the new one into Heratio at the time of the change.

## See also

See also [Signing in through your organisation (OpenID Connect)](oidc-sign-in-user-guide.md) and [Signing in through an LDAP directory](ldap-sign-in-user-guide.md).

*Part of the Heratio platform | Added 29 December 2026*
