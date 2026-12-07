> Heratio Help Center article. Category: Integration.

# GraphQL Query Interface User Guide

Heratio has a **limited query interface that accepts GraphQL-style text. It is not full GraphQL.** It recognises a fixed list of query names and returns a fixed set of fields for each one. Use it for quick lookups from the playground; for integrations, scripts and AI agents use the REST API v2 (see the API user guide and `docs/api-worked-examples.md`).

> **Read-only, staff session only.** There are no mutations, and the interface is not reachable with an API key. heratio#1539.

## What it does and does not do

The server looks for one known query name in the text you send (for example `informationObjects` or `actor(id: 12)`) and answers that one query. Everything else in the text is ignored. In particular:

- **No selection sets.** The fields you list inside `{ }` are not read. Each query always returns the fields shown in the table below.
- **One query per request.** If the text names several queries, only the first one the server recognises is answered.
- **No fragments, aliases, directives or nested relations.**
- **Arguments:** only the numeric `id` (and `targetIri` / `projectId` / `researcherId` where listed) is read from the query text. Paging comes from the JSON `variables` object (`limit`, `offset`), not from arguments written in the query.
- **Introspection:** `__schema` returns the short summary below, not a standard GraphQL introspection result. Standard GraphQL clients and code generators will not work against it.

## Endpoint

| Item | Value |
|------|-------|
| Endpoint | `POST /admin/graphql/execute` |
| Authentication | Signed-in browser session with read permission; no API keys |
| Request body | JSON: `query` (text) and optional `variables` (object) |
| Playground | `/admin/graphql/playground` |

## Supported queries

| Query | Returns | Fields returned |
|-------|---------|-----------------|
| `informationObject(id: N)` | one description | id, identifier, parent_id, repository_id, level_of_description_id, title, scope_and_content, slug |
| `informationObjects` | list of descriptions | id, identifier, title, slug (variables: `limit` up to 100, `offset`) |
| `ricO(id: N)` | Records in Contexts JSON-LD for one description | RiC-O JSON-LD document |
| `actor(id: N)` | one authority record | id, entity_type_id, authorized_form_of_name, history, slug |
| `actors` | list of authority records | id, authorized_form_of_name, slug (variable: `limit` up to 100) |
| `repositories` | list of repositories | id, authorized_form_of_name, slug |
| `researchProject(id: N)` | one research project | project fields, collections, studio outputs |
| `researchProjects` | list of research projects | id, title, project_type, status (variable: `limit`) |
| `researchAnnotations(targetIri: "...")` | annotations on a target | uuid, project_id, visibility, body, created_by, created_at |
| `researchCollections(projectId: N)` | collections of a project | collection fields and items |
| `researcherView(researcherId: N)` | a researcher's overview | researcher, projects, annotations, ORCID sync |

Anything else returns an error listing the supported queries.

## Example

```bash
curl -X POST https://your-instance.com/admin/graphql/execute \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: <token from the page>" \
  -b "laravel_session=<your session cookie>" \
  -d '{"query": "{ informationObjects }", "variables": {"limit": 5, "offset": 0}}'
```

Response:

```json
{
  "data": {
    "informationObjects": [
      { "id": 123, "identifier": "REF-001", "title": "Example title", "slug": "example-title" }
    ]
  }
}
```

## Access rules

- Administrators and editors see drafts; everyone else sees published records only.
- Records outside your tenant are not returned when tenant enforcement is on.
- `limit` is capped at 100 per request.
- Research annotations, collections and projects follow their own visibility settings (public, or your own).

## When to use REST instead

Use the REST API v2 whenever you need more than one of these fixed lookups: other fields, related records, search, filtering, writes, or access with an API key.
