---
category: User Guide
title: Exhibition spaces - front-of-house space allocation
---

# Exhibition spaces - front-of-house space allocation

Where the **Strongrooms** module manages back-of-house storage, **Exhibition spaces** manages your front-of-house: galleries, halls, display cases, plinths, vitrines. It tracks how much physical or wall space each room has, what's currently on display, and warns you before you over-commit a space.

## What's different from Strongrooms?

| | Strongrooms | Exhibition spaces |
|---|---|---|
| Audience | Back-of-house storage (curators, registrars) | Front-of-house display (curators, exhibition designers) |
| What's placed | Physical objects (boxes, crates, archival storage units) | Information objects - artworks, artefacts, the records that have an `informationobject` page |
| Time-boundedness | Open-ended (object lives in the strongroom until moved) | **Date-bounded** (an exhibit is in a gallery from Jun 1 to Aug 31) |
| Capacity model | Boxes, shelves, linear metres, cubic metres | Linear wall metres, display cases, plinths, square metres |
| Capacity validation | Total used vs total capacity | Total used **during the requested date range** vs capacity |
| Extra metadata | Location description, notes | Building, floor, lighting lux target (optional) |

## Adding an exhibition space

1. Go to **AHG Plugins → Exhibition spaces** (or the `/exhibition-space/browse` URL).
2. Click **Add exhibition space**.
3. Fill in:
   - **Name** (required) - e.g. *"Gallery 3 - Modern Wing"*
   - **Type** - Gallery / Hall / Display case / Plinth / Vitrine
   - **Building** + **Floor** (optional but useful for large institutions)
   - **Capacity** + **Unit** - leave blank if you don't want capacity enforcement; otherwise pick a unit (linear wall metres, display cases, plinths, square metres) and enter the number
   - **Lighting target (lux)** - optional, captures the target light level for conservation purposes
   - **Notes**
4. Save. You'll land on the space's detail page where you can start adding placements.

To change a space, open it and choose **Edit**. A field you empty is cleared when you save. The space's page shows its size, its building ID and its place in the room order as well as the fields above.

## Placing an information object in a space

From the exhibition space's detail page:

1. Scroll to the **Add a placement** form at the bottom.
2. Enter the **Information object ID** - the numeric id of the record (e.g. `1234`). Tip: the id appears in the URL when you view an information object.
3. **Units used** - how much of the space's capacity this placement consumes. For a wall-mounted painting needing 2.5 linear metres, enter `2.5`. For a sculpture on its own plinth, enter `1` (one plinth).
4. **Starts** + **Ends** - the date range the object will be on display. Leave both blank for an open-ended placement (rare but supported).
5. **Notes** - optional remarks about the placement.
6. Click **Place**.

## Capacity is date-aware

This is the most important difference from strongrooms. Two placements only **conflict** if their date ranges overlap.

Example: Gallery 3 has a 10 linear-metre wall.

- **Placement A** - Painting X, uses 8 m, Jun 1 - Aug 31. ✓
- **Placement B** - Painting Y, uses 9 m, Sep 1 - Nov 30. ✓ (No overlap. Even though 8+9=17 exceeds 10, they're not in the gallery at the same time.)
- **Placement C** - Sculpture Z, uses 5 m, Jul 15 - Sep 30. ✗ **Rejected** - between Jul 15 and Aug 31, this would put 8+5=13 m on a 10 m wall.

When a placement is rejected for over-capacity, the system tells you the date range and the amount of overflow, so you can shrink the placement, shift its dates, or pick a different space.

## Removing a placement

From the space's detail page, each placement row has a delete button (shown to users with edit rights). Removing a placement frees up the capacity immediately for that date range.

## Digital Twin Builder (visual layout)

Every space has a **Digital Twin Builder** (the **Digital Twin Builder** button on the space page, or `/exhibition-space/{slug}/builder`). It turns the placement list into a visual layout you arrange by hand.

- **Add an object** - search by title in the left panel; selecting it drops it on the canvas. Set **Initial size (units)** first to record its capacity footprint on drop.
- **Arrange** - drag objects around the canvas; use the corner handles or the **Rotate** / **Smaller / Bigger** buttons in the *Selected object* panel.
- **Floorplan** - upload a floorplan image (optionally with real-world width/height in metres); it becomes the canvas background and the floor of the 3D walkthrough.
- **Size vs scale** - *Size (units)* is the **capacity footprint** (feeds the capacity meter); the **Smaller / Bigger** buttons set the **display scale** (how large the object appears, including in the 3D walkthrough). They are independent.
- **3D orientation** - for a 3D object, a **Tilt X / Tilt Z** (degrees) panel appears. Leave blank for the automatic guess, or enter `0` / `90` / `-90` / `180` to stand a model upright. (Turning on the spot is the **Rotate** buttons.)
- **Pictures on the plan** - each object shows its thumbnail. An object whose record has no picture (no image file, or a 3D model without a poster) shows a grey picture icon instead; attach an image to the record, or have a system administrator build the missing thumbnails (`php artisan ahg:regen-derivatives`, and `php artisan ahg:3d-derivatives` for 3D models, which renders a picture of the model), to show its own picture. A newly uploaded 3D model gets its picture rendered a few seconds after the upload. The grey "FILE" tile older uploads and thumbnail runs made for 3D models is not used.
- Changes **save automatically**.

## 3D Walkthrough (virtual gallery)

The **Walkthrough** button (`/exhibition-space/{slug}/walkthrough`, public, no login) opens a first-person 3D gallery built from your layout:

- The floorplan is the floor; 3D objects load as **real interactive models** (GLB/GLTF/OBJ/STL/PLY), 2D objects hang as **framed pictures on the walls**, and PDFs render their first page.
- **Loading:** while the room's models and images load, the room shows "Loading virtual room...". It clears when the room is ready (at most 25 seconds), then shows "Click to enter the gallery".
- **One voice at a time:** spoken descriptions, tour narration and the voice assistant never talk over each other; starting one stops the others.
- **Desktop:** click to enter, **W A S D** / arrows to walk, **mouse** to look, **mouse-wheel** forward/back, **click** an object for details, **right-click** to free the mouse and scroll the panel, **V** to open the full record, **left-click / Esc** to close, **H** for the on-screen controls.
- **Mobile / touch:** drag to look, pinch to zoom, tap an object for details, and tap a numbered **walk-to** button to travel to it. To walk, hold an arrow on the round pad in the bottom-left corner: up walks forward the way you are facing, down walks back, and left and right step sideways. Walls stop you as they do on a PC. The pad shows only on touch screens.
- A rotating preview of 3D objects appears in the details panel.

### Books you can open and page through

An album, scrapbook or folio placed in a room can be opened and read in the walkthrough. When a visitor clicks it, the details panel shows an **Open the book** button. The book opens over the room, with two pages side by side on a wide screen and one page at a time on a phone. Visitors turn the pages by swiping, by tapping the right or left half of the page, with the arrow buttons, or with the arrow keys. **Esc** or **Close the book** returns to the room. Under the book, **This page's record** and **The whole book** open the records.

An object opens as a book in either of two cases:

- Its own record has child records (the pages) with images.
- It is linked as a **related description** to such a record. Use this when the object on display is one page or one photograph of the book, such as a newspaper lying open in a scrapbook on a desk. Link the object's record to the scrapbook record, and the button appears.

The pages are the child records in their archival order, up to 400. Visitors see only published pages that they are allowed to see, so a draft page stays hidden until it is published.

Each page first shows its small preview, then the original photograph replaces it once it has loaded, so the small print can be read. When **Protect originals** is on, visitors who may not fetch originals keep the preview, as they do on the record page.

## Browsing your spaces

The browse page (`/exhibition-space/browse`) shows every space with:

- **Current utilisation** - a progress bar showing what fraction of capacity is in use **today** (not for any other date - for that, open the specific space)
- **Current placements** - how many information objects are currently on display in this space

The progress bar turns amber at 70% and red at 90% of capacity, so you can spot pressure at a glance.

## What visitors can see

Rooms are public pages. A visitor meets only records that are published and not restricted (embargo, security class, cultural protocol or rights policy). A draft you place in a room is visible to administrators, editors and contributors while you build, and appears to visitors once you publish the record. The same rule covers the walkthrough, the tours, the printable catalogue, the exports and the AI guide. The room itself, with its name and notes, is public as soon as you create it.

### Who sees which page

Visitors, signed in or not, can open the room page, the walkthrough, the accessible tour, the wayfinding plan, the printable catalogue and the exports, and can ask the AI guide questions. The builder, the building plan, analytics, forecast, live openings and the edit page need edit rights (administrator, editor or contributor); anyone else is sent to sign in or refused. Their buttons are hidden from visitors, and so are the Edit, Delete and placement controls on the room page.

Only staff with edit rights can delete a note a visitor left on a wall. Only staff can force a fresh AI description of an object; visitors get the saved one. The AI guide, spoken narration, wall notes and sensor readings are rate-limited per address, so one visitor cannot run up AI use. A school group on one network shares that limit, which is set well above normal use.

## Deleting an exhibition space

You can delete an empty space (no placements). A space with placements is blocked - remove the placements first. This is a safety check, not a deletion of placement history per se; you can always delete the placements then the space.

Deleting a space also deletes its live openings, their tickets and its furniture. The confirmation page tells you how many openings will go.

## Laying a picture flat

Select a picture or document in the builder and choose **Lay flat**. In the walkthrough it then lies on a table instead of hanging, under low glass if **Case** is also on, or on the floor if **On floor** is on (Case wins when both are set). The table and glass grow with the display scale. **Prop up the far edge** tilts the picture towards the visitor by up to 60 degrees; 15 to 30 reads best from eye height. 3D models keep their own orientation controls.

## Putting an item on top of another item

To put an item on another item placed in the room, for example a bowl on a museum table:

1. In the builder, select the item that goes on top (the bowl).
2. Choose **Add on top of**. A note asks you to click the item to put it on.
3. Click the item underneath (the table). The bowl moves onto the table and gets a small dark triangle badge.

Drag the bowl on the plan to slide it to another spot on the table. Drag the table and the bowl goes with it. To take the bowl off, select it and choose **Take off**; it then stands on its own pedestal again. To cancel before clicking the table, click an empty spot on the plan. If you remove the table, the bowl stands on its own again.

In the walkthrough the bowl stands on the table's top at its spot, with no pedestal. If you slide it past the edge, it keeps the height of the table's top. Set the table itself to **On floor**, or it keeps its own pedestal and the bowl sits up there with it. An item cannot go on an item that already stands on it.

## Putting an object on a desk, table or other furniture

For furniture from **Furniture & fittings**, such as a desk uploaded to the furniture library, a table or a display case, use **On top** instead. It also works over a placed 3D item, but **Add on top of** lets you move the item around on it:

1. In the builder, drag the object's tile over the furniture on the plan.
2. Select the object and choose **On top**. The button turns dark when it is on.

In the walkthrough the object then stands on the highest surface under its spot, with no pedestal. A 3D model stands on the furniture, a picture stands up on it, and a picture with **Lay flat** lies on it without its own table. If nothing is under the spot, the object stands on the floor. **Case** wins when both are set, because the case is its own furniture. To take it off, choose **On top** again.

Uploaded furniture and 3D items load in the background, so an item on top of them can appear a moment after the room.

## Putting an object inside a display case

A display case from the furniture library, such as a library case with glass sides, is one model, so **On top** finds its outer top, not the floor inside it. For an object that sits inside the case, give the height instead:

1. In the builder, drag the object's tile over the case on the plan.
2. Select the object and type the height in **Sits in a case at (metres)**, for example 0.9. Use the height of the case floor, tray or plinth; the library item's description usually gives it. The value saves as soon as you leave the field.

In the walkthrough the object then stands at that height, with no pedestal or table of its own: a 3D model stands on it, a picture stands up on it, and a picture with **Lay flat** lies on it. The height wins over **On top** and **Add on top of**. **Case** still wins over both, because that case is the object's own. Heights from 0 to 3 metres are accepted. Clear the field to go back to the object's own pedestal or table.

## What this doesn't (yet) do

- **No best-fit allocator** - the system tells you when a placement won't fit, but doesn't suggest alternatives.
- **No lighting/temp/humidity monitoring** - the `lighting_lux_target` field is captured but not actively monitored. Pair with your environmental monitoring system out-of-band.
- **No automatic placement from an exhibition** - if you have a curated exhibition with an object list, the placements still need to be entered here individually. Future work.

## Quick links

- **Browse all spaces** - `/exhibition-space/browse`
- **Add a space** - `/exhibition-space/add` (edit rights)
- **Digital Twin Builder** - `/exhibition-space/{slug}/builder` (edit rights)
- **3D Walkthrough** - `/exhibition-space/{slug}/walkthrough` (public)
- **Strongrooms** (sibling module for back-of-house storage) - `/strongroom/browse`
