# 3D presentation: floating, kiosk window and headset

This guide covers three ways of showing a 3D object that go beyond the ordinary viewer on a record page. A model can float above the page. A gallery screen can act as a window that follows the visitor's head. And anyone with a headset can stand next to the object at its real size.

All three start from the same file: a GLB or glTF model, or a Gaussian splat (.splat, .ksplat or a splat .ply), attached to a record as its master digital object. Nothing extra has to be uploaded. Only visitors who may open the file on the record page see these views; draft or restricted records stay hidden.

## Floating presentation and scroll-in

In floating mode the model sits on a transparent background, rises and falls slowly, and turns. A soft shadow stays on the floor below it. As the object rises the shadow shrinks, fades and blurs, which is what makes it look as if it is hovering.

Scroll-in is meant for stories, exhibition texts and articles. The object starts small and further back, then grows and comes forward as the reader scrolls it into view. Once it is fully in view it settles and stays put.

Every float has a **Pause motion** button that works from the keyboard. Visitors whose device asks for reduced motion get a still model: no rise and fall, no turning and no scroll-in movement. The model's text alternative is the alternative text from the model record, or the record title when none is set.

### Choosing the mode

- **For the whole site:** Admin > 3D Models > Settings, card **Floating and scroll-in**, field **Default presentation**.
- **For one model:** open the model's edit page (Edit 3D metadata on the record) and pick **How this model is presented** in the Presentation card. Leave it on "Use the site default" to follow the site setting.

On the same settings card you set the float height in pixels, the seconds for one rise and fall, the turning speed, whether the floor shadow shows and how dark it is, the scroll-in movement and the starting size. The list of modes and scroll-in movements comes from the Dropdown Manager (taxonomies `model_3d_presentation_mode` and `model_3d_scroll_behaviour`).

### Putting a model in a story or article

Signed-in staff see **Embed this model in a story or article** under the viewer on a record page. Copy the code into a Heratio page; it opens the model with scroll-in. Change `mode=scroll_in` to `mode=float` or `mode=standard` if you want something else. The embed only works on pages of this site.

## View in your room on desktop

Phones and tablets already offer augmented reality through the AR button in the viewer. A desktop computer cannot, so where AR is switched on for a model, desktop visitors now see a **View in your room** button. It opens a QR code. Scanning it with a phone opens the same model on the phone and goes straight into AR. Some phone browsers insist on a tap first, so the phone page also shows one large **Open in your room** button.

On iPhone and iPad, AR needs a USDZ copy of the model uploaded next to the GLB, as before. The QR code is made on the server, so no outside service learns which record is being looked at. Switch it off with **Offer "View in your room" on desktop with a QR code** on the settings card.

## Kiosk window mode

Window mode turns a screen into a window. With the visitor's permission, the webcam finds where their eyes are and the picture is drawn from that point of view, so the object appears to stand in front of the glass, with a room of lines receding behind it.

### What visitors see

A kiosk opens with a short explanation and two buttons: **Turn on head tracking** and **Use touch or mouse instead**. While tracking is on, a notice at the top says so and offers a **Stop** button. When nobody has been seen for the time set (10 seconds by default) the camera is switched off and the explanation comes back for the next person.

Without a camera, or when permission is refused, the screen works with the mouse or a finger. Moving the mouse shifts the point of view, and dragging turns the object. The arrow keys turn it too, and Page Up and Page Down move through the playlist.

### Privacy

Face detection runs entirely in the visitor's browser, using a small model stored on this site. The camera picture is never shown, saved, copied or sent: two eye positions are read from each frame and then discarded. The kiosk page also tells the browser not to let any script send data anywhere but this site, and there is no table in the database for anything about visitors. A network inspector on the kiosk shows the model files loading and nothing else leaving the machine.

### Setting up a kiosk

Go to Admin > 3D Models > Settings and choose **3D kiosks (window mode)** under Quick Links, or open **Set up kiosks and playlists** on the Window mode card. For each kiosk you enter:

- the **screen width and height** in centimetres (measure the picture, not the frame);
- the usual **viewing distance**;
- the **webcam field of view** (60 degrees suits most webcams);
- what happens when **nobody is in front of it**: keep turning the current object, or turn each object and then move on to the next;
- how many **seconds** each object gets in that loop, and after how long without a visitor tracking stops.

Then add 3D models or splats to the playlist and put them in order. Open the kiosk address shown on the edit page on the gallery computer and press **Full screen**. The webcam should sit at the top centre of the screen.

Head tracking needs a secure (https) address: browsers do not allow the camera on plain http.

Record pages also offer **Window mode** for their own object, using the default calibration on the settings card. Switch this off with **Offer Window mode on record pages**.

## Headset view (WebXR)

Visitors whose browser supports WebXR (for example the Meta Quest browser or Safari on Apple Vision Pro) see **View in headset** on the record page. Every other browser never shows the button and keeps today's viewer.

On the headset page, **Enter headset view** starts virtual reality and **Enter mixed reality** places the object in the visitor's real room, where the headset offers it. The object is shown life-size when its real dimensions are known. Heratio reads them from the dimensions on the 3D model record (Edit 3D metadata: real width, height and depth with a unit), or failing that from the object's measurements, such as "H 32 x W 20 x D 11 cm". When neither is recorded the page says so and uses the scale stored in the model file. Small objects stand on a plinth at table height; large ones stand on the floor. **Enlarge** makes the object several times life-size; the factor is set on the settings card.

In the headset, visitors can walk around the object. They grab and turn it with the trigger or a pinch, resize it by grabbing with both hands, switch between life-size and enlarged with the grip button, spin it with the thumbstick, and show or hide annotations with A or X. Hotspot annotations from the model are shown as text panels that face the visitor and stay readable whatever size the object is.

### Lighter copies for large models

A headset has to draw every frame twice, so very detailed models can stutter. Heratio can make a lighter, compressed copy for the headset alone. The original is never changed. Run:

```
php artisan ahg:3d-xr-lod --all
```

to make copies for every model above the vertex limit on the settings card, or `--do=<digital object id>` for one model. The settings card also sets how much detail the copy keeps. Copies are kept under `3d-xr-lod` in Heratio's storage. The headset page uses the copy automatically when the model is above the limit and says so on the page.

## Settings at a glance

All values are on Admin > 3D Models > Settings, in three cards under **3D presentation**, and are stored in the 3D viewer settings table:

| Card | Settings |
| --- | --- |
| Floating and scroll-in | default presentation, float height, seconds per rise and fall, turning speed, floor shadow and strength, scroll-in movement and starting size, QR code on desktop |
| Window mode (head tracking) | offer on record pages, default screen width and height, viewing distance, webcam field of view, time before tracking stops |
| Headset view (WebXR) | offer to supporting browsers, enlarge factor, vertex limit for the lighter copy, detail kept in the copy |

: 3D presentation settings
