> Heratio Help Center article. Category: User Guide.

# Custom Fields - User Guide

Custom fields let an administrator add new fields to a record type without any programming: a "Purchase fund" on gallery artworks, a "Grant number" on archival descriptions, a "Donor agreement signed" tick box on museum objects. Once a field is defined it appears on the record type's add and edit form and on the record's page.

Record types that can take custom fields:

| Entity type | Where the fields appear |
|-------------|-------------------------|
| Information Object (archival descriptions) | The archival description add and edit forms (ISAD(G), DACS, Dublin Core, MODS) and the description page |
| Actor / Authority Record | The authority record edit form and page |
| Gallery artwork | The gallery artwork add and edit form (`/gallery/add`, `/gallery/{slug}/edit`) and the artwork page |
| Museum object | The museum object add and edit form (`/museum/add`, `/museum/{slug}/edit`) and the object page |
| Accession, Repository, Donor, Function | Fields can be defined; these forms do not show them yet |

## Open the Custom Fields screen

1. Sign in as an administrator.
2. Open the **AHG Plugins** menu (the cubes icon at the top) and choose **Custom Fields** (`/admin/custom-fields`).

To load several fields at once, use **Import CSV** at the top of the list. The file needs the columns `field_label`, `field_type` and `entity_type` (the same columns **Export** writes). Rows with an unknown type or entity, or a key that already exists, are skipped, and the message after the import says how many were added and how many were skipped.

The list shows every field with its label, key, type, entity type, order, and whether it is required and active.

## Define a new field

1. Click **Add Field**.
2. Fill in the form and click **Create Field**.

| Setting | What it does |
|---------|--------------|
| **Field Label** (required) | The name shown on the form and the record page, for example "Purchase fund". |
| **Field key** | The machine name used in exports. Left blank, it is made from the label ("purchase_fund"). Lowercase letters, numbers and underscores only, unique within the entity type. |
| **Field Type** (required) | Text (single line), Text (multi-line), Number, Date, Yes/No, Dropdown, Multi-select or URL. |
| **Entity Type** (required) | The record type the field belongs to, for example **Gallery artwork** or **Museum object**. |
| **Dropdown list** | For Dropdown and Multi-select fields: the Dropdown Manager list whose values the field offers. |
| **Field Group** | A heading that groups related fields inside the section. |
| **Default Value** | Pre-filled on new records. |
| **Help Text** | Guidance shown under the field. |
| **Validation rule** | `max:255` (at most 255 characters) or `regex:/^[A-Z]/` (must match a pattern). |
| **Sort Order** | Lower numbers come first. |

The tick boxes:

| Option | Default | Meaning |
|--------|---------|---------|
| **Required** | Off | The record cannot be saved with this field empty. |
| **Repeatable** | Off | The field takes several values; the form gets an **Add another** button. |
| **Shown on the edit form** | On | Off keeps the field (and its stored values) but takes it off the form. |
| **Visible to the public** | On | Off shows the value to signed-in staff only. |
| **Included in finding aids and exports** | On | Off keeps the value out of EAD, Dublin Core, MODS and CSV exports. |
| **Searchable** | Off | Marks the field for search indexing. |
| **Active** | On | Off hides the field everywhere without deleting its values. |

## Dropdown and multi-select fields

A Dropdown field offers one value from a Dropdown Manager list; a Multi-select field allows several. Choose the list under **Dropdown list** when you define the field. To add or change the values, go to **Admin > Dropdown Manager** and edit that list: every field that uses it picks up the change. The record page shows the value's label, and a multi-select shows its labels separated by semicolons.

To empty a multi-select field on a record, remove every choice and save (hold Ctrl, or Cmd on a Mac, and click a chosen value to remove it).

## Gallery artworks and museum objects

Fields defined for **Gallery artwork** appear on the gallery form, and fields defined for **Museum object** on the museum form. They are separate sets: a field defined for one does not appear on the other, or on archival descriptions.

On the add and edit form the fields sit in their own section, **Additional fields**, below the cataloguing sections. Click the heading to open it. Fill in the values and save the record as usual with **Save**: the custom values are saved with the rest of the artwork or object, and shown again the next time you edit it. On the record page they appear in an **Additional fields** panel, above the exhibitions, loans and valuations.

A few things worth knowing:

- Editing other fields leaves the custom values as they were. Emptying a custom field and saving clears that field only.
- The Object Template (Artwork Template) never hides custom fields. Switching to a template that hides creator, style or support fields leaves the Additional fields section and its values alone.
- A required custom field is checked on every save. If it is empty the form comes back with the Additional fields section open and the message under the field. **Save anyway** on a template warning does not skip a required custom field.
- Imports and the API do not touch custom values: only the add and edit form writes them.

## Edit a field

In the list, click **Edit** next to the field, change the settings and click **Update Field**. Changing the key of a field that already has values is possible, but exports will then use the new key.

## Delete or retire a field

Clicking the bin icon next to a field and confirming **deletes the field and every value stored for it**. This cannot be undone. To stop using a field but keep what was entered, edit it and untick **Active** instead.

## Export field definitions

**Export** downloads every field definition as a CSV file, so the same fields can be set up on another Heratio installation.

## Troubleshooting

| Problem | What to check |
|---------|---------------|
| A field does not appear on the form | Is it **Active** and **Shown on the edit form**, and is its entity type the right one (Gallery artwork, Museum object, ...)? |
| A value shows to staff but not to visitors | Tick **Visible to the public** on the field. |
| A dropdown has no choices | The chosen Dropdown Manager list has no active values. |
| The record will not save | A required custom field is empty: open **Additional fields** and fill it in. |
