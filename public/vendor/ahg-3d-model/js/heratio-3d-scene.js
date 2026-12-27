/*
 * heratio-3d-scene.js - shared loader for the kiosk window mode (heratio#1858)
 * and the headset view (heratio#1860).
 *
 * loadItem(item, opts) loads a GLB/glTF mesh (three.js GLTFLoader with the
 * self-hosted Draco decoder) or a Gaussian splat (GaussianSplats3D DropInViewer,
 * which sits in an ordinary three.js scene) and returns it centred on the origin
 * with its natural size, so both viewers can place and scale it the same way.
 * Everything is served from this site; nothing is fetched from elsewhere.
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/addons/loaders/DRACOLoader.js';

let gltfLoader = null;

function loaderFor(dracoPath) {
  if (!gltfLoader) {
    gltfLoader = new GLTFLoader();
    const draco = new DRACOLoader();
    draco.setDecoderPath(dracoPath);
    gltfLoader.setDRACOLoader(draco);
  }
  return gltfLoader;
}

async function loadMesh(item, opts) {
  const gltf = await loaderFor(opts.draco).loadAsync(item.url);
  const scene = gltf.scene;
  const box = new THREE.Box3().setFromObject(scene);
  const size = box.getSize(new THREE.Vector3());
  const center = box.getCenter(new THREE.Vector3());
  scene.position.sub(center);
  const holder = new THREE.Group();
  holder.add(scene);
  return { object: holder, size, center, dispose: () => disposeTree(holder) };
}

async function loadSplat(item) {
  const GS = await import('@mkkellogg/gaussian-splats-3d');
  const fmt = item.ext === 'ply' ? GS.SceneFormat.Ply : (item.ext === 'ksplat' ? GS.SceneFormat.KSplat : GS.SceneFormat.Splat);
  const viewer = new GS.DropInViewer({ sharedMemoryForWorkers: false, dynamicScene: false });
  await viewer.addSplatScene(item.url, { format: fmt, showLoadingUI: false, progressiveLoad: false, splatAlphaRemovalThreshold: 5 });
  const b = item.bounds && item.bounds.radius > 0 ? item.bounds : { center: [0, 0, 0], radius: 1 };
  // Splat captures (TRELLIS and most trainers) are stored with +Y down: turn them upright.
  const inner = new THREE.Group();
  inner.add(viewer);
  inner.position.set(-b.center[0], -b.center[1], -b.center[2]);
  const holder = new THREE.Group();
  holder.rotation.x = Math.PI;
  holder.add(inner);
  const outer = new THREE.Group();
  outer.add(holder);
  const d = b.radius * 2;
  return { object: outer, size: new THREE.Vector3(d, d, d), center: new THREE.Vector3(), dispose: () => { try { viewer.dispose(); } catch (e) { /* already gone */ } } };
}

export async function loadItem(item, opts) {
  return item.kind === 'splat' ? loadSplat(item) : loadMesh(item, opts);
}

export function disposeTree(root) {
  root.traverse((o) => {
    if (o.geometry) { o.geometry.dispose(); }
    if (o.material) {
      (Array.isArray(o.material) ? o.material : [o.material]).forEach((m) => {
        Object.values(m).forEach((v) => { if (v && v.isTexture) { v.dispose(); } });
        m.dispose();
      });
    }
  });
}

/** A soft round contact shadow, drawn once to a canvas (no image download). */
export function contactShadow(diameter) {
  const c = document.createElement('canvas');
  c.width = c.height = 128;
  const g = c.getContext('2d');
  const grad = g.createRadialGradient(64, 64, 0, 64, 64, 64);
  grad.addColorStop(0, 'rgba(0,0,0,0.55)');
  grad.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = grad;
  g.fillRect(0, 0, 128, 128);
  const tex = new THREE.CanvasTexture(c);
  const mesh = new THREE.Mesh(new THREE.PlaneGeometry(diameter, diameter),
    new THREE.MeshBasicMaterial({ map: tex, transparent: true, depthWrite: false }));
  mesh.rotation.x = -Math.PI / 2;
  return mesh;
}
