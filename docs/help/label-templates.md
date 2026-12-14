# Label Templates - User Guide

Configurable label / barcode **sheet templates** for batch printing (e.g. Avery-style sheets). Previously the batch label layout was fixed; now you can define reusable presets - page size, grid, label dimensions, what to show, and the barcode/QR source - and mark one as the default.

Manage them at **Admin -> Label Templates** (`/admin/label/templates`).

## What a template defines

| Setting | Meaning |
|---|---|
| Page size | A4 or Letter |
| Columns / Rows | Labels across and down the sheet |
| Label width / height (mm) | Physical size of each label |
| Page margin (mm) | Outer margin of the printed sheet |
| Gutter (mm) | Gap between labels |
| Font size (pt) | Base text size on the label |
| Show title / identifier / repository | Which fields print |
| Show barcode + barcode source | Whether to print a barcode, and from which field (identifier, accession number, call number, ISBN) |
| Show QR + QR target | Whether to print a QR code, holding the record page address or the same code as the barcode |
| Default | The template batch printing uses when none is chosen |

The names and order of the page sizes, barcode sources and QR targets come from the Dropdown Manager (`/admin/dropdowns`, lists **label_page_size**, **label_barcode_source** and **label_qr_target**). You can rename, reorder or switch off a value there; the codes are fixed, because each one has printing behaviour behind it. The template list shows each template's page, grid, label size and what it prints, including the repository and what the QR holds.

A default **Avery L7159 (A4, 3 x 8, 63.5 x 33.9 mm)** template ships out of the box.

## How it's used

When you batch-print labels, the selected template (or the default) drives the printed sheet: the page is laid out as a real `columns x rows` grid at the exact millimetre dimensions, so labels line up with the physical sheet in your printer. The per-template show-flags and barcode source are applied unless overridden for that print run.

## Notes

- The default template also sets the starting choices on the single label page (`/label/{record}`): which parts show, the barcode source and the QR target. A barcode assigned to a record always wins over the template's barcode source, because it is the code scanners know the record by. See [Barcodes, labels and scanning](/help/article/barcode-user-guide).

- Marking a template as **Default** automatically clears the default flag on the others (only one default at a time).
- Templates are additive presets - editing or deleting one never changes already-printed output.

Source: PSIS `ahgLabelPlugin` parity (issue #1281).

## Scanning with a phone or tablet camera

On the **Scan** page, **Use camera** appears when your browser can read barcodes (Chrome on Android can) and the site is opened over https. Allow the camera when the browser asks, then point it at the label. The code is filled in and looked up for you. If the button is not there, use a handheld scanner or type the code.
