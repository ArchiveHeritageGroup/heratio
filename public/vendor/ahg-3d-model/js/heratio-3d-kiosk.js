/*
 * heratio-3d-kiosk.js - 3D kiosk window mode (heratio#1858).
 *
 * The screen becomes a window. The camera sits where the visitor's eyes are and
 * uses an off-axis (asymmetric) projection through the physical screen
 * rectangle, so an object placed in front of the screen plane appears to come
 * out of it, and a receding room behind it reads as depth.
 *
 * Head position: only after the visitor presses "Turn on head tracking". The
 * webcam picture goes to MediaPipe's BlazeFace detector running in this page
 * (WebAssembly, vendored under /vendor/mediapipe-tasks-vision, no telemetry).
 * Only two eye positions per frame are used and nothing is kept: no frame is
 * drawn, copied, stored or sent, and this file makes no network request of its
 * own after the models load. When nobody is seen for the presence time-out,
 * the camera is switched off and the consent screen returns for the next person.
 *
 * Without a camera, or when permission is refused, the mouse or a finger moves
 * the virtual eye and drags turn the object.
 * prefers-reduced-motion stops the attract-loop turning.
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { loadItem, contactShadow } from './heratio-3d-scene.js';

const root = document.getElementById('kiosk');
const cfg = JSON.parse(root.dataset.config || '{}');
const cal = cfg.calibration || {};
const items = cfg.items || [];
const S = cfg.strings || {};
const $ = (id) => document.getElementById(id);
const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const IPD = 0.063;           // average adult distance between pupils, metres
const DETECT_MS = 66;        // about 15 detections a second is plenty for a head

const stage = $('k-stage');
const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.outputColorSpace = THREE.SRGBColorSpace;
stage.appendChild(renderer.domElement);

const scene = new THREE.Scene();
scene.background = new THREE.Color(0x05070a);
scene.environment = new THREE.PMREMGenerator(renderer).fromScene(new RoomEnvironment(), 0.04).texture;
scene.add(new THREE.HemisphereLight(0xffffff, 0x222222, 0.6));
const key = new THREE.DirectionalLight(0xffffff, 1.2);
key.position.set(0.4, 1, 1);
scene.add(key);

const camera = new THREE.PerspectiveCamera();
camera.matrixAutoUpdate = true;

let W = cal.screenW || 0.6;
let H = cal.screenH || 0.34;
const restEye = () => new THREE.Vector3(0, 0, Math.max(0.25, cal.distance || 0.7));
const eye = restEye();
const eyeTarget = restEye();

const room = new THREE.Group();
scene.add(room);
const turntable = new THREE.Group();
scene.add(turntable);
let current = null;
let index = 0;
let dragging = false;
let lastInteraction = performance.now();
let itemStarted = performance.now();

function status(text) { $('k-status').textContent = text || ''; }

/* ---------- geometry: the window ---------- */

function resize() {
  const w = stage.clientWidth || window.innerWidth;
  const h = stage.clientHeight || window.innerHeight;
  renderer.setSize(w, h, false);
  // The calibrated width is the truth; the height follows the picture's shape,
  // so a window that is not full screen still projects without distortion.
  W = cal.screenW || 0.6;
  H = W * (h / Math.max(1, w));
  buildRoom();
  fitCurrent();
}

/** A receding box of lines behind the glass: the depth cue that sells the window. */
function buildRoom() {
  room.clear();
  const depth = Math.max(W, H) * 1.2;
  const mat = new THREE.LineBasicMaterial({ color: 0x2c5a63, transparent: true, opacity: 0.55 });
  const pts = [];
  const steps = 8;
  for (let i = 0; i <= steps; i++) {
    const z = -depth * (i / steps);
    pts.push(-W / 2, -H / 2, z, W / 2, -H / 2, z, W / 2, -H / 2, z, W / 2, H / 2, z,
      W / 2, H / 2, z, -W / 2, H / 2, z, -W / 2, H / 2, z, -W / 2, -H / 2, z);
  }
  for (let i = 0; i <= steps; i++) {
    const x = -W / 2 + W * (i / steps);
    pts.push(x, -H / 2, 0, x, -H / 2, -depth, x, H / 2, 0, x, H / 2, -depth);
    const y = -H / 2 + H * (i / steps);
    pts.push(-W / 2, y, 0, -W / 2, y, -depth, W / 2, y, 0, W / 2, y, -depth);
  }
  const g = new THREE.BufferGeometry();
  g.setAttribute('position', new THREE.Float32BufferAttribute(pts, 3));
  room.add(new THREE.LineSegments(g, mat));
}

/** Off-axis projection through the screen rectangle (z = 0) from the eye. */
function applyOffAxis() {
  const n = 0.01;
  const f = 50;
  const ez = Math.max(0.1, eye.z);
  const l = (-W / 2 - eye.x) * n / ez;
  const r = (W / 2 - eye.x) * n / ez;
  const b = (-H / 2 - eye.y) * n / ez;
  const t = (H / 2 - eye.y) * n / ez;
  camera.position.copy(eye);
  camera.quaternion.identity();
  camera.updateMatrixWorld(true);
  camera.projectionMatrix.makePerspective(l, r, t, b, n, f);
  camera.projectionMatrixInverse.copy(camera.projectionMatrix).invert();
}

/** Scale the object to the screen and stand it just in front of the glass. */
function fitCurrent() {
  if (!current) { return; }
  const largest = Math.max(current.size.x, current.size.y, current.size.z) || 1;
  const s = (Math.min(W, H) * 0.62) / largest;
  current.object.scale.setScalar(s);
  turntable.position.set(0, 0, Math.min(W, H) * 0.22);
  if (current.shadow) {
    // The shadow is a child of the scaled object, so it is placed in model units.
    current.shadow.position.set(0, -current.size.y / 2 - current.size.y * 0.01, 0);
  }
}

/* ---------- playlist ---------- */

async function show(i) {
  if (!items.length) { status(S.empty); return; }
  index = (i + items.length) % items.length;
  const item = items[index];
  $('k-item-title').textContent = item.title || '';
  if (current) {
    turntable.clear();
    current.dispose();
    current = null;
  }
  try {
    const loaded = await loadItem(item, { draco: cfg.draco });
    if (items[index] !== item) { loaded.dispose(); return; }
    current = loaded;
    turntable.rotation.set(0, 0, 0);
    turntable.add(loaded.object);
    current.shadow = contactShadow(Math.max(loaded.size.x, loaded.size.z) * 1.1);
    loaded.object.add(current.shadow);
    fitCurrent();
    status('');
  } catch (e) {
    status(S.loadFailed);
  }
  itemStarted = performance.now();
}

$('k-next').addEventListener('click', () => { lastInteraction = performance.now(); show(index + 1); });
$('k-prev').addEventListener('click', () => { lastInteraction = performance.now(); show(index - 1); });
$('k-full').addEventListener('click', () => {
  if (document.fullscreenElement) { document.exitFullscreen(); } else { document.documentElement.requestFullscreen().catch(() => {}); }
});

/* ---------- mouse, touch and keyboard (the fallback, and always available) ---------- */

let lastX = 0;
let lastY = 0;
renderer.domElement.addEventListener('pointerdown', (e) => { dragging = true; lastX = e.clientX; lastY = e.clientY; renderer.domElement.setPointerCapture(e.pointerId); });
renderer.domElement.addEventListener('pointerup', () => { dragging = false; });
renderer.domElement.addEventListener('pointercancel', () => { dragging = false; });
renderer.domElement.addEventListener('pointermove', (e) => {
  lastInteraction = performance.now();
  if (dragging) {
    turntable.rotation.y += (e.clientX - lastX) * 0.01;
    turntable.rotation.x = Math.max(-0.8, Math.min(0.8, turntable.rotation.x + (e.clientY - lastY) * 0.006));
    lastX = e.clientX;
    lastY = e.clientY;
  } else if (!tracker.active && e.pointerType === 'mouse') {
    // With no head tracking, the mouse stands in for the head: parallax to look around.
    const rect = renderer.domElement.getBoundingClientRect();
    eyeTarget.x = ((e.clientX - rect.left) / rect.width - 0.5) * W * 0.9;
    eyeTarget.y = -((e.clientY - rect.top) / rect.height - 0.5) * H * 0.9;
  }
});
window.addEventListener('keydown', (e) => {
  const k = e.key;
  if (k === 'ArrowLeft') { turntable.rotation.y -= 0.15; } else if (k === 'ArrowRight') { turntable.rotation.y += 0.15; } else if (k === 'ArrowUp') { turntable.rotation.x -= 0.1; } else if (k === 'ArrowDown') { turntable.rotation.x += 0.1; } else if (k === 'PageDown' || k === 'n') { show(index + 1); } else if (k === 'PageUp' || k === 'p') { show(index - 1); } else { return; }
  lastInteraction = performance.now();
});

/* ---------- head tracking (opt-in, on-device) ---------- */

const tracker = {
  active: false,
  stream: null,
  detector: null,
  lastSeen: 0,
  lastDetect: 0,
  video: $('k-video'),

  async start() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { this.fallback(S.noCamera); return; }
    try {
      this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
    } catch (e) {
      this.fallback(e && (e.name === 'NotAllowedError' || e.name === 'SecurityError') ? S.refused : S.noCamera);
      return;
    }
    try {
      if (!this.detector) {
        const vision = await import(cfg.mediapipe.bundle);
        const fileset = { wasmLoaderPath: cfg.mediapipe.loader, wasmBinaryPath: cfg.mediapipe.binary };
        this.detector = await vision.FaceDetector.createFromOptions(fileset, {
          baseOptions: { modelAssetPath: cfg.mediapipe.model, delegate: 'CPU' },
          runningMode: 'VIDEO',
          minDetectionConfidence: 0.5,
        });
      }
    } catch (e) {
      this.stopStream();
      this.fallback(S.trackerFailed);
      return;
    }
    this.video.srcObject = this.stream;
    await this.video.play().catch(() => {});
    this.active = true;
    this.lastSeen = performance.now();
    $('k-consent').hidden = true;
    $('k-privacy').hidden = false;
    status('');
  },

  /** Read the eyes from the current frame. Nothing about the frame is kept. */
  detect(now) {
    if (!this.active || now - this.lastDetect < DETECT_MS || this.video.readyState < 2) { return; }
    this.lastDetect = now;
    let res;
    try { res = this.detector.detectForVideo(this.video, now); } catch (e) { return; }
    const det = res && res.detections && res.detections[0];
    if (det && det.keypoints && det.keypoints.length >= 2) {
      this.lastSeen = now;
      eyeTarget.copy(this.eyeFrom(det.keypoints[0], det.keypoints[1]));
    } else if (now - this.lastSeen > (cal.presenceTimeout || 10) * 1000) {
      this.stop(S.left);
    }
  },

  /** Eye position in metres, screen-centred: +x right, +y up, +z towards the visitor. */
  eyeFrom(right, left) {
    const vw = this.video.videoWidth || 640;
    const vh = this.video.videoHeight || 480;
    const focal = (vw / 2) / Math.tan(((cal.fov || 60) / 2) * Math.PI / 180);
    const ipdPx = Math.max(4, Math.hypot((left.x - right.x) * vw, (left.y - right.y) * vh));
    const z = Math.max(0.25, Math.min(3, IPD * focal / ipdPx));
    const cx = (left.x + right.x) / 2;
    const cy = (left.y + right.y) / 2;
    // The webcam faces the visitor and sits at the top centre of the screen, so
    // moving right in the room moves left in the camera picture.
    return new THREE.Vector3((0.5 - cx) * vw / focal * z, H / 2 + (0.5 - cy) * vh / focal * z, z);
  },

  stopStream() {
    if (this.stream) { this.stream.getTracks().forEach((t) => t.stop()); }
    this.stream = null;
    this.video.srcObject = null;
  },

  stop(message) {
    this.active = false;
    this.stopStream();
    eyeTarget.copy(restEye());
    $('k-privacy').hidden = true;
    $('k-consent').hidden = false;
    status(message || '');
  },

  fallback(message) {
    this.active = false;
    $('k-consent').hidden = true;
    $('k-privacy').hidden = true;
    status(message);
  },
};

$('k-start').addEventListener('click', () => tracker.start());
$('k-manual').addEventListener('click', () => tracker.fallback(''));
$('k-stop').addEventListener('click', () => tracker.stop(''));
window.addEventListener('pagehide', () => tracker.stopStream());

/* ---------- loop ---------- */

function attract(now, dt) {
  const idle = now - lastInteraction > 4000;
  if (!idle || tracker.active || dragging) { return; }
  if (!reduced) { turntable.rotation.y += dt * 0.35; }
  if (cal.attract === 'cycle' && items.length > 1 && now - itemStarted > (cal.itemSeconds || 20) * 1000) {
    show(index + 1);
  }
}

let prev = performance.now();
function frame(now) {
  const dt = Math.min(0.1, (now - prev) / 1000);
  prev = now;
  tracker.detect(now);
  eye.lerp(eyeTarget, tracker.active ? 0.35 : 0.08);
  attract(now, dt);
  applyOffAxis();
  renderer.render(scene, camera);
  requestAnimationFrame(frame);
}

window.addEventListener('resize', resize);
resize();
show(0);
requestAnimationFrame(frame);
