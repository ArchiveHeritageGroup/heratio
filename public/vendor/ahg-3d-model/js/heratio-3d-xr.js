/*
 * heratio-3d-xr.js - immersive headset mode (heratio#1860).
 *
 * WebXR Device API with three.js (vendored 0.169.0). On the page it is an
 * ordinary preview; the enter buttons appear only when navigator.xr reports
 * immersive-vr or immersive-ar support. In the headset:
 *   - true scale: the model is sized to its recorded real-world dimensions
 *     (or the glTF file's own metres when none are recorded); small objects
 *     stand on a plinth at table height, large ones on the floor;
 *   - grab and turn with one hand (trigger or pinch), resize with two,
 *     grip toggles life-size / enlarged, thumbstick spins, A/X toggles labels;
 *   - walk around it (local-floor reference space);
 *   - hotspot annotations as text panels that always face the visitor and keep
 *     a readable size whatever the object's scale.
 * Gaussian splats load through the same scene (GaussianSplats3D DropInViewer).
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { loadItem, contactShadow } from './heratio-3d-scene.js';

const panel = document.getElementById('xr-panel');
const cfg = JSON.parse(panel.dataset.config || '{}');
const $ = (id) => document.getElementById(id);
const LABEL_WIDTH = 0.32;          // metres, readable at arm's length in a headset
const PLINTH_HEIGHT = 0.9;
const SMALL_OBJECT = 0.6;          // shorter than this stands on the plinth

const stage = $('xr-stage');
const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
renderer.outputColorSpace = THREE.SRGBColorSpace;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.xr.enabled = true;
renderer.xr.setReferenceSpaceType('local-floor');
stage.appendChild(renderer.domElement);

const scene = new THREE.Scene();
const sky = new THREE.Color(0x10373e);
scene.background = sky;
scene.environment = new THREE.PMREMGenerator(renderer).fromScene(new RoomEnvironment(), 0.04).texture;
scene.add(new THREE.HemisphereLight(0xffffff, 0x333333, 0.7));
const sun = new THREE.DirectionalLight(0xffffff, 1.1);
sun.position.set(1, 3, 2);
scene.add(sun);

const floor = new THREE.Mesh(new THREE.CircleGeometry(4, 48), new THREE.MeshStandardMaterial({ color: 0x1c4a52, roughness: 1 }));
floor.rotation.x = -Math.PI / 2;
scene.add(floor);

const camera = new THREE.PerspectiveCamera(50, 1, 0.01, 100);
camera.position.set(0, 1.5, 0.6);
const controls = new OrbitControls(camera, renderer.domElement);
controls.target.set(0, 1.0, -1.2);
controls.enableDamping = true;

// pivot: what the visitor grabs, turns and resizes. holder: true-scale + centring.
const pivot = new THREE.Group();
pivot.position.set(0, 1.0, -1.2);
scene.add(pivot);
const holder = new THREE.Group();
pivot.add(holder);
const labels = new THREE.Group();
holder.add(labels);
let plinth = null;
let trueScale = 1;
let enlarged = false;
let natural = null;

function status(t) { $('xr-status').textContent = t || ''; }

/* ---------- true scale ---------- */

function realScale(size) {
  const d = cfg.dimensions;
  if (!d) { return 1; }   // glTF units are metres by definition
  const pairs = [[d.h, size.y], [d.w, size.x], [d.d, size.z]].filter((p) => p[0] && p[1] > 0);
  if (!pairs.length) { return 1; }
  // Height is the most reliably recorded dimension; fall back to width, then depth.
  return pairs[0][0] / pairs[0][1];
}

function place() {
  if (!natural) { return; }
  const s = trueScale * (enlarged ? (cfg.enlarge || 3) : 1);
  holder.scale.setScalar(s);
  const h = natural.y * s;
  const onPlinth = h < SMALL_OBJECT && !enlarged;
  const base = onPlinth ? PLINTH_HEIGHT : 0;
  pivot.position.y = base + h / 2;
  if (plinth) { plinth.visible = onPlinth; }
}

/* ---------- hotspot labels ---------- */

function labelSprite(h) {
  const c = document.createElement('canvas');
  c.width = 512;
  const g = c.getContext('2d');
  const title = (h.title || '').slice(0, 80);
  const words = (h.description || '').split(/\s+/).filter(Boolean);
  const lines = [];
  let line = '';
  g.font = '28px Arial, sans-serif';
  words.forEach((w) => {
    const next = line ? line + ' ' + w : w;
    if (g.measureText(next).width > 470) { lines.push(line); line = w; } else { line = next; }
  });
  if (line) { lines.push(line); }
  const shown = lines.slice(0, 6);
  c.height = 70 + shown.length * 36;
  const ctx = c.getContext('2d');
  ctx.fillStyle = 'rgba(16,55,62,0.92)';
  ctx.fillRect(0, 0, c.width, c.height);
  ctx.strokeStyle = '#e1b34f';
  ctx.lineWidth = 4;
  ctx.strokeRect(2, 2, c.width - 4, c.height - 4);
  ctx.fillStyle = '#e1b34f';
  ctx.font = 'bold 32px Arial, sans-serif';
  ctx.fillText(title, 20, 46);
  ctx.fillStyle = '#f2ede6';
  ctx.font = '28px Arial, sans-serif';
  shown.forEach((l, i) => ctx.fillText(l, 20, 86 + i * 36));
  const tex = new THREE.CanvasTexture(c);
  tex.colorSpace = THREE.SRGBColorSpace;
  const sprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, depthTest: false }));
  sprite.userData.aspect = c.height / c.width;
  sprite.renderOrder = 10;
  return sprite;
}

function buildLabels(center) {
  (cfg.hotspots || []).forEach((h) => {
    const p = new THREE.Vector3(h.position[0], h.position[1], h.position[2]).sub(center || new THREE.Vector3());
    const dot = new THREE.Mesh(new THREE.SphereGeometry(1, 16, 12), new THREE.MeshBasicMaterial({ color: h.color || '#1a73e8', depthTest: false }));
    dot.position.copy(p);
    dot.userData.dot = true;
    dot.renderOrder = 9;
    labels.add(dot);
    const s = labelSprite(h);
    s.position.copy(p);
    labels.add(s);
  });
}

/** Keep labels the same size in the world, whatever the object's scale. */
function sizeLabels() {
  const k = 1 / (holder.scale.x * pivot.scale.x || 1);
  labels.children.forEach((o) => {
    if (o.userData.dot) {
      o.scale.setScalar(0.012 * k);
    } else {
      o.scale.set(LABEL_WIDTH * k, LABEL_WIDTH * o.userData.aspect * k, 1);
      o.center.set(0.5, -0.15);
    }
  });
}

/* ---------- controllers: grab, two-hand scale, grip, thumbstick ---------- */

const grabbing = new Set();
let twoHand = null;

function controller(i) {
  const c = renderer.xr.getController(i);
  const ray = new THREE.Line(new THREE.BufferGeometry().setFromPoints([new THREE.Vector3(), new THREE.Vector3(0, 0, -1)]),
    new THREE.LineBasicMaterial({ color: 0xe1b34f }));
  ray.scale.z = 2;
  c.add(ray);
  c.addEventListener('selectstart', () => {
    grabbing.add(c);
    if (grabbing.size === 1) {
      c.attach(pivot);
    } else {
      scene.attach(pivot);
      const [a, b] = [...grabbing];
      twoHand = { a, b, d0: a.position.distanceTo(b.position), s0: pivot.scale.x };
    }
  });
  c.addEventListener('selectend', () => {
    grabbing.delete(c);
    twoHand = null;
    scene.attach(pivot);
    if (grabbing.size === 1) { [...grabbing][0].attach(pivot); }
  });
  c.addEventListener('squeezestart', () => { enlarged = !enlarged; $('xr-enlarge').checked = enlarged; pivot.scale.setScalar(1); place(); });
  scene.add(c);
  return c;
}
controller(0);
controller(1);

const pressed = new Map();
function gamepads(dt) {
  const session = renderer.xr.getSession();
  if (!session) { return; }
  for (const src of session.inputSources) {
    const gp = src.gamepad;
    if (!gp) { continue; }
    const x = gp.axes.length >= 4 ? gp.axes[2] : (gp.axes[0] || 0);
    if (Math.abs(x) > 0.2) { pivot.rotation.y += x * dt * 1.8; }
    const btn = gp.buttons[4];
    const was = pressed.get(src) || false;
    const now = !!(btn && btn.pressed);
    if (now && !was) { labels.visible = !labels.visible; const l = $('xr-labels'); if (l) { l.checked = labels.visible; } }
    pressed.set(src, now);
  }
}

/* ---------- entering the headset ---------- */

async function enter(mode) {
  const init = { optionalFeatures: ['local-floor', 'bounded-floor', 'hand-tracking'] };
  try {
    const session = await navigator.xr.requestSession(mode, init);
    if (mode === 'immersive-ar') { scene.background = null; floor.visible = false; }
    session.addEventListener('end', () => { scene.background = sky; floor.visible = true; status(''); });
    await renderer.xr.setSession(session);
  } catch (e) {
    status(e && e.message ? e.message : String(e));
  }
}

async function offerButtons() {
  if (!navigator.xr || typeof navigator.xr.isSessionSupported !== 'function') { $('xr-unsupported').hidden = false; return; }
  const [vr, ar] = await Promise.all([
    navigator.xr.isSessionSupported('immersive-vr').catch(() => false),
    navigator.xr.isSessionSupported('immersive-ar').catch(() => false),
  ]);
  if (vr) { $('xr-enter-vr').hidden = false; $('xr-enter-vr').addEventListener('click', () => enter('immersive-vr')); }
  if (ar) { $('xr-enter-ar').hidden = false; $('xr-enter-ar').addEventListener('click', () => enter('immersive-ar')); }
  if (!vr && !ar) { $('xr-unsupported').hidden = false; }
}

$('xr-enlarge').addEventListener('change', (e) => { enlarged = e.target.checked; pivot.scale.setScalar(1); place(); });
const labelToggle = $('xr-labels');
if (labelToggle) { labelToggle.addEventListener('change', (e) => { labels.visible = e.target.checked; }); }

/* ---------- load and run ---------- */

function resize() {
  const w = stage.clientWidth || window.innerWidth;
  const h = stage.clientHeight || window.innerHeight;
  renderer.setSize(w, h, false);
  camera.aspect = w / Math.max(1, h);
  camera.updateProjectionMatrix();
}

async function load() {
  try {
    const loaded = await loadItem(cfg, { draco: cfg.draco });
    natural = loaded.size;
    trueScale = realScale(loaded.size);
    holder.add(loaded.object);
    const shadow = contactShadow(Math.max(natural.x, natural.z) * 1.2);
    shadow.position.y = -natural.y / 2 - 0.001;
    holder.add(shadow);
    buildLabels(loaded.center);
    const foot = Math.max(natural.x, natural.z) * trueScale;
    plinth = new THREE.Mesh(new THREE.BoxGeometry(Math.max(0.3, foot * 1.4), PLINTH_HEIGHT, Math.max(0.3, foot * 1.4)),
      new THREE.MeshStandardMaterial({ color: 0xf2ede6, roughness: 0.9 }));
    plinth.position.set(0, PLINTH_HEIGHT / 2, -1.2);
    scene.add(plinth);
    place();
    controls.target.copy(pivot.position);
  } catch (e) {
    status(cfg.loadFailed || '');
  }
}

let last = performance.now();
renderer.setAnimationLoop((t) => {
  const dt = Math.min(0.1, (t - last) / 1000);
  last = t;
  if (twoHand) {
    const d = twoHand.a.position.distanceTo(twoHand.b.position);
    pivot.scale.setScalar(Math.max(0.05, Math.min(20, twoHand.s0 * d / Math.max(0.01, twoHand.d0))));
  }
  gamepads(dt);
  sizeLabels();
  if (!renderer.xr.isPresenting) { controls.update(); }
  renderer.render(scene, camera);
});

window.addEventListener('resize', resize);
resize();
offerButtons();
load();
