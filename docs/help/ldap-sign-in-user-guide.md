# Signing in through an LDAP directory

Heratio can let staff sign in with the username and password they already use for the organisation's directory (OpenLDAP, Active Directory or another LDAP server). The directory checks the password; Heratio still decides who may do what.

Set it up under **Admin > Settings > LDAP** (`/admin/settings/ldap`). Only administrators can change it.

## How it works

- A person types their directory username (or email address, if that is what the directory uses) and directory password on the normal sign-in page. While LDAP sign-in is on, the first field is labelled "Email or username" and accepts a plain username (from 2.0.0-beta.16; before that the browser asked for an email address).
- Heratio first checks the password against the person's Heratio account, as it always has. If that fails and LDAP sign-in is on, it asks the directory.
- The directory only proves the password. The person must **already have an active Heratio account with the same email address** as their directory entry. Heratio does not create accounts from the directory.
- Permissions come from the person's Heratio groups, exactly as before. Directory groups can set some Heratio groups when group mapping is on (below).
- Heratio passwords keep working, so the local administrator can always sign in, even when the directory is down.
- Failed attempts count towards the normal lockout (Security settings), whichever way the password was checked.
- Two-factor sign-in, where a person has set it up, still applies after a directory sign-in.

## Settings

| Setting | What to enter |
| --- | --- |
| Sign in through LDAP | The switch. Off by default; nothing reaches the directory while it is off. |
| Host | The directory server, for example `ldap.example.org`. |
| Port | 389 for StartTLS or no encryption, 636 for LDAPS. |
| Encryption | StartTLS (default) or LDAPS. "None" sends passwords in the clear and is for test directories only. The options come from the Dropdown Manager (`ldap_encryption`). |
| Base DN | Where people's entries live, for example `ou=people,dc=example,dc=org`. |
| Bind Lookup Attribute | The attribute holding the username people type: `uid` (OpenLDAP), `sAMAccountName` or `userPrincipalName` (Active Directory). |
| Email attribute | The attribute holding the email address, usually `mail`. It is matched against the Heratio account's email, ignoring capitals. |
| Service account DN and password | Optional. See below. The password is stored encrypted and is never shown again; leave it blank to keep the stored one. |

: LDAP sign-in settings

## Direct bind or look-up first

- **Without a service account**, Heratio signs in to the directory as `<attribute>=<username>,<Base DN>`, for example `uid=tndlovu,ou=people,dc=example,dc=org`. This suits directories where every person's entry sits directly under one Base DN.
- **With a service account**, Heratio first signs in as that account, searches under the Base DN for the entry whose lookup attribute equals the username, and then checks the person's password against that entry. Use this for Active Directory, or where entries sit in several branches. If the search finds no entry, or more than one, the sign-in fails.

Usernames are escaped before they reach the directory, so characters such as `*`, `(` or `,` cannot change the search or the entry name. An empty password is never sent: many directories treat it as an anonymous sign-in and would let it through.

## When it does not work

- **"The provided credentials do not match our records"** for a person whose directory password is right: check that their Heratio account exists, is active, and has the same email address as the directory entry's email attribute.
- **Nobody can sign in through the directory**: check host, port and encryption, and that the server can reach the directory. The Laravel log notes `[ldap] could not connect to the directory`, `StartTLS failed` or `the service account could not bind`.
- The PHP `ldap` extension must be installed on the server.

## Group mapping

Group mapping is off by default. Switch it on in the **Group mapping** block of the settings page when you want the directory to decide some of a person's Heratio groups.

- **Group attribute**: where the directory lists the person's groups. Usually `memberOf`, which is used when the field is empty. Active Directory fills it in; OpenLDAP needs its memberof overlay. For a group, the full DN or its first value both work, so `cn=Archivists,ou=Groups,dc=example,dc=org` can be written as `Archivists`.
- **Map**: one line per mapping, `provider group = Heratio group`, where the Heratio group is its name or number. Capitals are ignored, and lines starting with `#` are notes. Several lines may name the same provider group or the same Heratio group.

At each sign-in Heratio adds the mapped Heratio groups the person's provider groups give, and removes mapped Heratio groups they no longer qualify for. Heratio groups that do not appear in the map are never changed, so groups given by hand stay. The administrator, authenticated and anonymous groups cannot be mapped: administrator rights are always given in Heratio, and the provider cannot take away the local administrator's access. Changes reach the person's permissions at once and are written to the Laravel log.

Example:

```
# full DN or first value
cn=Archivists,ou=Groups,dc=example,dc=org = editor
Library Staff = contributor
```

## See also

Sign-in through your organisation's identity provider is described in [Signing in through your organisation](oidc-sign-in-user-guide.md) (OpenID Connect) and [Signing in through your institution](saml-sign-in-user-guide.md) (SAML 2.0).

*Part of the Heratio platform | Added 29 December 2026*
