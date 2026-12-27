"""
Hologram view renderer for 3D models using Blender (heratio#1859).

Renders a list of views of one model on a strictly black background, for the
hologram exports (Pepper's ghost, four-sided pyramid, LED fan) and the
light-field quilt. All layout maths (turntable angles, quilt camera offsets and
lens shifts) is done in PHP (Ahg3dModel\\Services\\Hologram\\HologramLayout);
this script only places the camera and renders what the spec asks for.

CPU only: Cycles on the CPU with a small sample count and a fixed thread count,
so it never needs or starts a GPU service.

Usage:
    blender --background --factory-startup --python render_hologram.py -- <spec.json>

spec.json:
    {
      "input": "/path/model.glb",
      "output_dir": "/path/frames",
      "width": 720, "height": 720,
      "samples": 16, "threads": 4,
      "lighting": "studio" | "soft" | "dramatic",
      "fov_h": 30.0,            # horizontal field of view in degrees
      "elevation": 10.0,        # camera elevation in degrees
      "fill": 0.8,              # share of the frame the model fills
      "views": [
        {"file": "v0000.png", "rotation": 0.0, "tan_offset": 0.0, "shift_x": 0.0},
        ...
      ]
    }

rotation   - model turned about the vertical axis, degrees (turntable)
tan_offset - camera moved sideways by distance * tan_offset (light field)
shift_x    - horizontal lens shift, as a fraction of the frame width

@author Johan Pieterse <johan@theahg.co.za>
"""

import json
import math
import os
import sys

import bpy
import mathutils

sys.path.insert(0, os.path.dirname(os.path.realpath(__file__)))
from render_multiangle import clear_scene, import_model  # noqa: E402  (reuse the thumbnail importer)


def bbox(objects):
    lo = [float('inf')] * 3
    hi = [float('-inf')] * 3
    for obj in objects:
        if obj.type != 'MESH':
            continue
        for corner in obj.bound_box:
            w = obj.matrix_world @ mathutils.Vector(corner)
            for i in range(3):
                lo[i] = min(lo[i], w[i])
                hi[i] = max(hi[i], w[i])
    if lo[0] == float('inf'):
        return [0, 0, 0], [1, 1, 1]
    return lo, hi


def black_world():
    scene = bpy.context.scene
    world = scene.world or bpy.data.worlds.new('World')
    scene.world = world
    world.use_nodes = True
    bg = world.node_tree.nodes.get('Background')
    if bg:
        bg.inputs[0].default_value = (0, 0, 0, 1)
        bg.inputs[1].default_value = 0.0
    scene.render.film_transparent = False
    # Standard view transform keeps black at 0 (Filmic would lift it).
    scene.view_settings.view_transform = 'Standard'
    scene.view_settings.look = 'None'


LIGHTING = {
    # name: [(type, (x, y, z) in units of model radius, energy factor, size)]
    'studio': [('AREA', (2.5, -3.0, 3.0), 1.0, 2.0), ('AREA', (-3.0, -2.0, 1.5), 0.45, 3.0), ('AREA', (0.0, 3.0, 2.5), 0.8, 1.5)],
    'soft': [('AREA', (2.0, -3.0, 2.5), 0.7, 5.0), ('AREA', (-2.5, -3.0, 2.0), 0.6, 5.0), ('AREA', (0.0, 2.5, 3.0), 0.4, 4.0)],
    'dramatic': [('SPOT', (2.0, -2.0, 3.5), 1.4, 0.3), ('AREA', (-3.0, -2.0, 1.0), 0.12, 2.0), ('AREA', (-1.0, 3.0, 1.5), 1.6, 1.0)],
}


def add_lights(preset, centre, radius):
    for kind, (x, y, z), factor, size in LIGHTING.get(preset, LIGHTING['studio']):
        loc = (centre[0] + x * radius, centre[1] + y * radius, centre[2] + z * radius)
        bpy.ops.object.light_add(type=kind, location=loc)
        light = bpy.context.object
        dist2 = (x * x + y * y + z * z) * radius * radius
        # Watts scaled with distance so the preset looks the same at any model size.
        light.data.energy = 8.0 * factor * dist2
        if kind == 'AREA':
            light.data.size = size * radius
        direction = mathutils.Vector(centre) - light.location
        light.rotation_euler = direction.to_track_quat('-Z', 'Y').to_euler()


def setup_render(spec):
    scene = bpy.context.scene
    scene.render.engine = 'CYCLES'
    scene.cycles.device = 'CPU'
    scene.cycles.samples = int(spec.get('samples', 16))
    scene.cycles.max_bounces = 4
    # Denoise on the CPU only when this Blender build carries OpenImageDenoise
    # (the distribution package on Ubuntu 24.04 does not).
    oidn = bool(getattr(bpy.app.build_options, 'openimagedenoise', False))
    scene.cycles.use_denoising = oidn
    if oidn:
        scene.cycles.denoiser = 'OPENIMAGEDENOISE'
    scene.render.threads_mode = 'FIXED'
    scene.render.threads = max(1, int(spec.get('threads', 4)))
    scene.render.resolution_x = int(spec['width'])
    scene.render.resolution_y = int(spec['height'])
    scene.render.resolution_percentage = 100
    scene.render.image_settings.file_format = 'PNG'
    scene.render.image_settings.color_mode = 'RGB'
    scene.render.image_settings.color_depth = '8'
    scene.render.dither_intensity = 0.0  # no noise in the black background


def main():
    argv = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else []
    if not argv:
        print('Usage: blender --background --python render_hologram.py -- <spec.json>')
        sys.exit(1)
    with open(argv[0], encoding='utf-8') as fh:
        spec = json.load(fh)

    os.makedirs(spec['output_dir'], exist_ok=True)
    clear_scene()
    black_world()
    setup_render(spec)

    objects = import_model(spec['input'])
    lo, hi = bbox(objects)
    centre = [(lo[i] + hi[i]) / 2 for i in range(3)]
    # Turning about the vertical axis sweeps the horizontal half-diagonal.
    half_w = max(math.hypot(hi[0] - lo[0], hi[1] - lo[1]) / 2, 0.0005)
    half_h = max((hi[2] - lo[2]) / 2, 0.0005)
    radius = max(half_w, half_h)

    # Pivot at the model centre so the turntable spins in place.
    bpy.ops.object.empty_add(location=centre)
    pivot = bpy.context.object
    for obj in objects:
        if obj.parent is None and obj != pivot:
            mw = obj.matrix_world.copy()
            obj.parent = pivot
            obj.matrix_parent_inverse = pivot.matrix_world.inverted()
            obj.matrix_world = mw

    add_lights(spec.get('lighting', 'studio'), centre, radius)

    width, height = int(spec['width']), int(spec['height'])
    fov_h = math.radians(float(spec.get('fov_h', 30.0)))
    fov_v = 2 * math.atan(math.tan(fov_h / 2) * height / width)
    fill = min(max(float(spec.get('fill', 0.8)), 0.3), 1.0)
    distance = max(half_w / math.tan(fov_h / 2), half_h / math.tan(fov_v / 2)) / fill + radius

    bpy.ops.object.camera_add()
    cam = bpy.context.object
    cam.data.sensor_fit = 'HORIZONTAL'
    cam.data.angle = fov_h
    cam.data.clip_start = max(distance / 1000, 0.0001)
    cam.data.clip_end = distance * 10
    bpy.context.scene.camera = cam

    el = math.radians(float(spec.get('elevation', 10.0)))
    base = mathutils.Vector((centre[0], centre[1] - distance * math.cos(el), centre[2] + distance * math.sin(el)))
    look = (mathutils.Vector(centre) - base).to_track_quat('-Z', 'Y')
    right = look @ mathutils.Vector((1, 0, 0))

    rendered = 0
    for view in spec['views']:
        pivot.rotation_euler = (0, 0, math.radians(float(view.get('rotation', 0.0))))
        cam.location = base + right * (distance * float(view.get('tan_offset', 0.0)))
        cam.rotation_euler = look.to_euler()
        cam.data.shift_x = float(view.get('shift_x', 0.0))
        out = os.path.join(spec['output_dir'], view['file'])
        bpy.context.scene.render.filepath = out
        bpy.ops.render.render(write_still=True)
        if os.path.exists(out) and os.path.getsize(out) > 100:
            rendered += 1

    print(f'HOLOGRAM rendered {rendered}/{len(spec["views"])} views')
    sys.exit(0 if rendered == len(spec['views']) else 1)


if __name__ == '__main__':
    main()
