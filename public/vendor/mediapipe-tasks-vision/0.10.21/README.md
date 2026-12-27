# MediaPipe Tasks Vision 0.10.21 (vendored)

Used only by the 3D kiosk window mode (heratio#1858) for on-device face
detection, so the screen can follow the visitor's head. Everything runs in the
visitor's browser: camera frames are never uploaded, stored or logged.

- Package: `@mediapipe/tasks-vision` 0.10.21 from npm (Apache-2.0, see LICENSE).
- Files kept: `vision_bundle.js` (the package's `vision_bundle.mjs`, unchanged),
  `wasm/vision_wasm_internal.js` and `wasm/vision_wasm_internal.wasm` (SIMD
  build; every current browser has WebAssembly SIMD).
- Model: `models/blaze_face_short_range.tflite.bin` is the BlazeFace short-range
  face detector (float16, version 1) from Google's MediaPipe model catalogue,
  Apache-2.0. The `.bin` suffix is only so the web server serves it.

Version 0.10.21 is pinned on purpose. Releases from 1.x onwards include a usage
logger that posts statistics to a Google endpoint every minute; 0.10.21 has no
such code, so nothing leaves the device.

Upgrade: `npm pack @mediapipe/tasks-vision@<version>`, copy the three files
above, check the bundle for network endpoints (`grep -o 'https://[^"]*'`), and
update the paths in `public/vendor/ahg-3d-model/js/heratio-3d-kiosk.js`.
