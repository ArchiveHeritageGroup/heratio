> Heratio Help Center article. Category: User Guide.

# AI agent policy (llms.txt)

**Issue:** heratio#1867 - from Heratio 2.0.0

AI assistants and automated tools increasingly read archive websites and pass enquiries to reference staff. The agent policy tells them, in a form they can read, how this site wants to be used: which interfaces to use, what the descriptions are and are not, what limits apply, and what staff will and will not do.

Each site publishes its policy at two addresses:

| Address | What it is |
| --- | --- |
| `/llms.txt` | The policy as plain Markdown, following the llms.txt convention |
| `/agent-policy.json` | The same policy, structured, for tools that prefer JSON |

: Published addresses of the agent policy

## Setting it up

Go to **Admin > Settings > Agent policy**. The settings are:

| Setting | What it does |
| --- | --- |
| Enabled | Publishes the policy. Switched off, both addresses answer "not found". On by default. |
| About | A short description of the site and its collections, shown at the top. Blank by default. |
| Rules | The rules for agents, one per line. The default explains that descriptions form a hierarchy and are not the records themselves, forbids invented reference codes and identifiers, and asks agents to say so when the site does not hold an answer. |
| Remote services | What reference staff will and will not do remotely, one per line. The default says staff answer specific questions but will not check text produced by an AI system or do open-ended research. |
| Machine enquiries | Whether the site accepts enquiries written or sent by AI agents without a person having checked them. Off by default. |
| Contact | Where legitimate requests go: a web address or an email address. Blank uses the site's feedback page. |

: Agent policy settings

Edit the wording to match your institution's real practice. Everything you save is published at once.

## What the site fills in itself

Two parts are not typed in, so the policy cannot promise something the site does not have:

- **Interfaces** - search, browse, IIIF manifests, the RiC API (`/api/ric/v1`), OAI-PMH and the sitemap, each listed only when this site has it.
- **Request limits** - read from the limits actually set on those routes (for example the RiC API's requests per minute). If a limit changes in a later release, the policy changes with it.

## Notes

- The policy is advice to well-behaved agents. It does not block anything; the request limits themselves still apply to every visitor.
- Marking each description as checked by a person or drafted by a machine is not part of this feature.
- Before 2.0.0 every Heratio site served the same product description as `/llms.txt`. On heratio.org, paste that text (kept in `docs/reference/heratio-org-llms-about.md`) into the About field after upgrading.
