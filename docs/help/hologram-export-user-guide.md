> Heratio Help Center article. Category: Viewers & Media.

# Hologram Export - Pepper's Ghost, Pyramid, LED Fan and Light-Field Quilt

## User Guide

Hologram export makes an object look as if it floats in mid-air at an exhibition, a launch or a stand. Heratio renders a turntable of the record's 3D model on a pure black background and lays it out for the display you have. Black is the key: on every one of these displays black shows as nothing, so only the object is seen.

There are four outputs:

| Output | File | For |
|---|---|---|
| Pepper's ghost video | MP4, 16:9, one view centred on black | A single sheet of glass or film at 45 degrees over a screen |
| Four-sided pyramid video | MP4, square, four views on black | A clear four-sided pyramid standing on a flat screen or tablet |
| LED fan video | MP4, square, one view centred on black | Spinning LED "hologram" fans |
| Light-field quilt image | PNG, a grid of views | Light-field displays that read quilt images (Looking Glass style) |

All videos loop cleanly: each holds a whole number of turns, and the last frame leads straight back into the first.

**What has been checked.** The files have been checked by their properties only - format, size, frame rate, frame count, black background and layout. None of them has yet been tried on real Pepper's ghost, pyramid, LED fan or light-field hardware. Try a short export on your own display before you prepare a whole exhibition.

## Who can export

You must be signed in, and you must be allowed to open the 3D model itself - the same rules as downloading it (published record, no restriction, community protocol or repository rule in the way). An export is a reproduction, so the record's rights policy must also allow **reproduce**. If a policy forbids reproduction, the Hologram export card says so and the export page is refused. Administrators are not held to rights policies, as elsewhere in Heratio.

Every export carries the model's credit line: the attribution on the model, or else its licence holder and licence, or else the record title and repository. The credit line is written into the video's copyright and comment metadata, and you can also show it on screen as a caption.

You see your own exports; administrators and editors see everyone's for that model.

## Making an export

1. Open a record that has a 3D model. In the side panel, under the 3D technical metadata, find the **Hologram export** card and click **Export for hologram display**.
2. Choose the **Display**.
3. For a video, choose:
   - **Resolution** - the height of the video. Fans usually want a square of 512, 720, 1024 or 1080 pixels; check your fan's manual or app. A Pepper's ghost video is 16:9 at the chosen height.
   - **Length** and **One turn** - the length in seconds and how many seconds one full turn takes. The length is rounded to whole turns so the loop has no jump. A slow turn (10 to 15 seconds) usually looks best.
   - **Caption** - an optional line of text under the object. Tick **Show the credit line in the caption** to add the credit line to it.
   - For the pyramid, **Prepare the four views so the reflections read the right way round** (on by default). Leave it on unless your pyramid shows the object mirrored.
4. For a light-field quilt, choose the **Light-field display**.
5. Choose the **Lighting** (Studio, Soft or Dramatic) and the **Camera height**.
6. Click **Queue export**.

The render runs in the background on the server's processor, never while you wait on the page. The page checks every ten seconds and shows **Ready** with a download button when it is done, or **Failed** with the reason. A short, small video takes under a minute; a 60-second 1080 video can take a good while. You can have two exports waiting or rendering at once.

## Playing each output on the hardware

### Pepper's ghost (single glass)

Lay the screen flat, face up, with the glass or film leaning away from the audience at 45 degrees above it. Turn the screen so that the **top of the picture is the edge furthest from the audience**: the object then stands upright behind the glass and reads the right way round. Play the MP4 full screen on loop with every on-screen control hidden, and darken the room around the display - the brighter the surroundings, the weaker the effect. If your rig has the screen above the glass or the glass leaning towards the audience, flip the picture in the player instead.

### Four-sided pyramid

Lay the tablet or screen flat and stand the pyramid upside down (tip down) in the middle of the picture, so each of its four sides sits over one of the four views. Play the MP4 full screen on loop. Each side shows the object upright, and walking around the pyramid shows the object from the front, sides and back, a quarter turn apart. Match the pyramid's size to the screen: the four views fill the outer thirds of the square and the middle stays black under the tip.

### LED fan

Copy the MP4 to the fan the way its maker describes - most take a memory card or have a phone app. Many fans convert the video in their own software; choose the resolution the fan lists. The object sits in the middle of a black square, which the fan shows as empty air. Some fans need their own file format: in that case open the MP4 in the maker's converter.

### Light-field quilt

The quilt is one PNG holding all the views of the object from left to right. Open it in the light-field display's own viewer or library software. The file name ends with the quilt settings, for example `_qs8x6a0.75`, which most players read to show it at once. If your display is not in the list, add its quilt layout in the Dropdown Manager (see below); until then it is not supported, and Heratio says so rather than making a file that will not play. A moving (video) quilt is not offered yet - it would mean dozens of renders per frame.

## Quilt layout (open format)

A quilt is a plain image grid, so no vendor software is needed to make one. The layout Heratio writes:

- The grid has **columns x rows** views; each view tile has the display's own aspect ratio (width divided by height).
- **View 0 is the leftmost camera** and sits at the **bottom-left** of the quilt. Views run left to right along the bottom row, then row by row upwards; the last view (rightmost camera) is top-right.
- The cameras stand on a straight line, all facing the same way, spread evenly across the **view cone** (40 degrees by default). Each camera's lens is shifted so the middle of the object stays in the same place in every view; that middle sits on the display's focal plane.
- The file name carries `_qs{columns}x{rows}a{aspect}`.

The presets shipped with Heratio are:

| Preset | Grid | Quilt size | Aspect | View cone |
|---|---|---|---|---|
| Portrait display | 8 x 6 (48 views) | 3360 x 3360 | 0.75 | 40 |
| Portrait display, quick preview | 8 x 6 | 1680 x 1680 | 0.75 | 40 |
| 16-inch landscape display | 7 x 7 (49 views) | 4096 x 4096 | 1.7778 | 40 |

Check these numbers against the quilt settings your display's maker publishes before an exhibition. To add or correct a display, edit the **Light-field Quilt Preset** list in the Dropdown Manager: the code and label are free text, and the settings sit in the value's metadata as `{"cols": 8, "rows": 6, "width": 3360, "height": 3360, "aspect": 0.75, "view_cone": 40}`.

## For administrators

Export types, statuses, lighting presets, resolutions and quilt presets are Dropdown Manager lists (**Hologram Export Type**, **Hologram Export Status**, **Hologram Lighting Preset**, **Hologram Video Resolution**, **Light-field Quilt Preset**). Switch a value off to stop offering it.

The limits are settings in the **hologram** group: `hologram_export_enabled`, `hologram_max_resolution` (default 1080), `hologram_max_duration` (60 seconds), `hologram_max_seconds_per_turn` (20), `hologram_render_samples` (24), `hologram_render_threads` (4) and `hologram_max_active_per_user` (2).

Renders use Blender on the processor only (Cycles, no graphics card) and ffmpeg, so they never start a GPU service. They run as queue jobs (`HologramRenderJob`) on the default queue; the queue worker must be running. On a site whose queue connection is `sync`, exports go to the database queue so the render still never runs inside a web request. Finished files are kept under Heratio's own storage path in `hologram-exports/<model>/<export>/`, not in the uploads folder, and are served only through the download link, which checks the rights again each time. Deleting an export removes its file.
