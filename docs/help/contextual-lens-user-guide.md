# Contextual lenses

A contextual lens is a saved question about how things in the catalogue are connected. It says where to start, which relations to follow and in which direction, how many steps to go, and which kinds of assertion count. Run it, and Heratio keeps what it found as one result with its own identifier. You can open that result again later, as a graph or as a table, without choosing anything a second time.

Lenses follow the Contextual Lens of the OpenRiC CDKR framework (Contextual Discovery and Knowledge Representation). A lens definition uses the same exchange form as the RelaRiC lens, so a definition can be copied from one system to the other.

Open it from **Admin > RiC > Contextual lenses** (`/admin/ric/lenses`). You need to be signed in.

## Starting a lens

Three presets give you a sensible starting point, and every choice they make can be changed on the form:

| Preset | Follows | Direction | Depth |
| --- | --- | --- | --- |
| Institution governance | subordinate bodies, successors, functions performed, mandates and rules, members, holding repository | either way | 2 |
| Person or family relations | family members, parent and child, siblings, associated agents, creators and accumulators | either way | 1 |
| Arrangement | inclusion in a higher level of description | the other way (from a fonds down to its parts) | 3 |

: Lens presets

You can also start from nothing, or paste a lens definition in JSON (for example one exported from another Heratio or from RelaRiC). When the JSON box is filled in, it is used instead of the form.

## What a lens says

- **Starting points** - one per line: a slug, an object id, or a RiC identifier of this catalogue. A starting point you may not see is reported as not found, exactly as one that does not exist.
- **Relation types** - the RiC-O relations to follow. The list holds the RiC relation types in the Dropdown Manager, those already used in the catalogue, and the relations Heratio keeps elsewhere: arrangement (included in), creation and accumulation (has creator, has accumulator) and the holding repository.
- **Direction** - "as it reads" follows a relation from its subject to its object, "the other way" from object to subject, "either way" both.
- **Depth** - 0 to 3 steps from a starting point. Depth 0 shows only the starting points.
- **Entity types** - which kinds of entity to keep, such as people, corporate bodies or units of description. Leave them all unticked to keep every type. An entity of a type the lens does not keep is not walked through either.
- **Assertion kinds** - documented, inferred or unknown. A catalogue relation with no certainty recorded counts as documented; one marked inferred or derived counts as inferred.
- **Review statuses** - catalogue relations carry no review of their own and count as accepted.
- **Limits** - the most entities (default 200, at most 1000), relations (default 500, at most 5000) and seconds (default 10, at most 30) a run may use.

Anything the lens does not understand is refused with the reason, never quietly ignored: a field it has no name for, a relation type Heratio does not know, a depth above 3, an entity type it cannot select, or a term that is not in the Dropdown Manager.

## Revisions

Saving a change keeps a new numbered revision. Earlier revisions, and the results run from them, stay as they were. **Definition (JSON)** on the lens page gives the current revision in the exchange form.

## Running a lens and reading the result

**Run lens** follows the relations from every starting point, breadth first. Each entity is visited once, so a cycle ends, and the order is fixed so the same catalogue gives the same result. If a limit is reached the result is marked **Partial** and says which limit stopped it.

The result opens as a **Table** - entities with their type, steps from a starting point and identifier, then the relations with their assertion kind and review status - or as a **Graph** of the same result, with the starting points in gold. The table is the accessible view and holds everything the graph shows.

## Who sees what

A lens runs under your own read rights. Every entity is checked before it is followed, counted or named, by the same rules as the record pages and the RiC explorer: unpublished descriptions, restricted records and unpublished authority records are left out for anyone who is not staff, and record and repository read rules apply to everyone. Something reached only through a record you may not see is left out too.

A result is checked again each time it is opened, against the rights of whoever opens it. If a record has been restricted since the run, it drops out of the result, together with anything that was reached only through it. Passing a result's link to someone else gives them no access to any record they could not already open.

Only the lens's maker and administrators can see, revise or run a lens. A result can be opened by any signed-in user who has its link.

## What a lens never does

A lens reads the catalogue and writes only to its own tables. It never changes a description, an authority record or a relation.
