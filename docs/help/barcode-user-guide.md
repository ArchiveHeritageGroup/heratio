> Heratio Help Center article. Category: Labels & Forms.

# Barcodes, labels and scanning

## User Guide

Print a label with a barcode for an artwork, object, box or shelf, then scan it to see where the thing is, confirm it is where the system says, or record that it has moved.

## What a label carries

Every barcode is drawn by Heratio itself, on the server, as a Code 128 symbol. Nothing is sent to an outside website to make it, so labels print in a store room with no internet, and no identifier leaves your building. The QR code next to it is drawn the same way.

What the barcode encodes depends on what is being labelled:

| Label for | The barcode is |
| --- | --- |
| Artwork, object or description | The barcode assigned to it, if there is one. Otherwise its identifier (object number). A record with neither gets the record name from its web address. |
| Box or other container | The box's own barcode field, else its reference code, else `BOX-` and its number, for example `BOX-412` |
| Storage location (room, bay, shelf) | `LOC-` and its number, for example `LOC-37` |

: What each kind of label encodes

You do not need to assign barcodes before you start. The object number printed on the label scans back to the object.

## Printing labels

**An artwork or object.** Open `/label/{record}` (from the record's **Print label** link). The page offers every code the record has, with the assigned barcode first. Pick a size, choose what to show, and print. Changing the barcode source swaps between images the page already has; nothing is fetched.

**Several records at once.** The batch sheet (`/label/batch-print`) lays labels out on the sheet template you choose, up to 100 per run.

**Boxes.** On a box's page choose **Print label**, or tick several boxes on **Storage containers** (`/admin/storage/containers`) and choose **Print labels (barcode and QR) for selected**.

**Locations.** On a location's page choose **Print label**, or **Labels for this and the places in it** to print the location and everything directly under it, for example every shelf of a new rack.

### Label templates

Templates are set up at **Admin > Label templates** (`/admin/label/templates`). The default template now decides what a label shows:

- **Title, Identifier, Repository, Barcode, QR** switch those parts on or off on the single label page and on batch sheets.
- **Barcode source** picks the code for records that have no assigned barcode (identifier, accession number, call number or ISBN). An assigned barcode always wins, because it is the code your scanners already know the object by.
- **QR target** `url` puts the record's web address in the QR; `identifier` puts the same code as the barcode.

On the single label page you can still change any of these for one print.

## Scanning

Open **Scan** at **`/admin/storage/scan`**. It is also linked from the storage locations list, every location page, every box page and the containers list. It is for signed-in staff and is on by default; there is nothing to switch on.

You can scan three ways:

- **A USB or Bluetooth barcode scanner.** These type the code and press Enter. Click once in the page and scan; the code box keeps the focus.
- **A phone or tablet camera.** If the browser has a built-in barcode reader (Chrome and Edge on Android do), a **Use camera** button appears. It reads both the barcode and the QR code. The camera needs the site on a secure `https://` address and your permission. Where the button does not appear, use a scanner or type the code.
- **By hand.** Type the code, or the object number, and press Enter.

### Find an artwork

Scan its label. The page shows the artwork, its identifier, and its current location (the box it is in and that box's place in the storage tree), with **Open record**. Tick **Open the record page after scanning it** if you would rather go straight to the record.

### Confirm where it is, or move it

1. Scan the artwork (or box).
2. Scan the label of the location you are standing at.

If the system already has it there, the page says **Location confirmed** and a check is written to its movement history: same place in both columns, with the note "Location confirmed by scan", your name and the time.

If the system has it somewhere else, it is moved to the scanned location. The move is recorded the same way the **Move** screen records one, so the history reads "from Store B, shelf 2 to Gallery 1" with your name. On museum and gallery records the **Current location** field is updated to the new place as well.

An artwork that is in no box yet is given a storage unit of its own, named after it, on its first scanned move. That is how a single artwork gets a place in the storage tree.

### Check only

Choose **Check only (never move)** for a stock-take. A scan at the wrong location then reports where the system has it ("Not recorded here") and changes nothing.

### Check a whole shelf

Scan the location first, then each item on it, one after another. The location stays selected, so every item is confirmed (or moved, or reported in check-only mode) against that shelf. **Start again** clears the selection.

### When a scan finds nothing, or too much

- "No artwork, object, box or location has the code" means the code matches no assigned barcode, identifier, box barcode, box reference code, location code or record address.
- When several records share an identifier, the page lists them to choose from.
- An artwork held in more than one box cannot be placed by scanning the artwork; scan the box label instead.

## Permissions

Anyone with staff access can look things up. Recording a check or a move needs update permission, the same as the **Move** screen. Records you may not open are treated as not found.

## Assigning barcodes

If your objects already carry barcode stickers, or you want to use pre-printed ones, give the record that code. On the record's label page choose **Assign a barcode** (shown to staff who may edit the record), scan or type the code and choose **Assign**. From then on the label prints that code and the Scan page finds the record by it. A code can belong to one record only; a second record trying to use it gets a clear message. The form is at `/admin/spectrum/barcode/assign?slug={record}`.

The old lookup address, `/admin/spectrum/barcode/scan`, now forwards to the Scan page.

## Troubleshooting

- **The camera button does not appear.** The browser has no built-in barcode reader (Safari and Firefox at the time of writing), or the page is not on `https://`. Use a USB or Bluetooth scanner, or type the code.
- **The scanner types into the wrong place.** Click anywhere on the Scan page first; letters typed outside a form field are sent to the code box.
- **A label printed before December 2026 does not scan.** Older labels were drawn by an outside website from the identifier. If yours printed, the identifier still scans back. Reprint any that did not print.

*Part of the Heratio AHG Framework*
