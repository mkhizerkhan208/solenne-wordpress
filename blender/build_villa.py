"""
Builds "The Glasshouse" villa procedurally and exports a web-ready GLB for the Three.js fly-through.
Run:  blender --background --factory-startup --python blender/build_villa.py -- <out.glb> [preview.png]
Units: metres, Z up (the glTF exporter converts to Y up).
"""
import bpy, bmesh, math, random, sys
from mathutils import Vector

argv = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else []
OUT = argv[0] if argv else "villa.glb"
PREVIEW = argv[1] if len(argv) > 1 else None
random.seed(7)

# ---------- reset ----------
bpy.ops.wm.read_factory_settings(use_empty=True)
scene = bpy.context.scene

# ---------- materials ----------
def mat(name, color, rough=0.6, metal=0.0, emit=None, emit_strength=0.0, transmission=0.0, alpha=1.0, ior=1.45):
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    b = m.node_tree.nodes["Principled BSDF"]
    b.inputs["Base Color"].default_value = (*color, 1)
    b.inputs["Roughness"].default_value = rough
    b.inputs["Metallic"].default_value = metal
    b.inputs["IOR"].default_value = ior
    if transmission:
        b.inputs["Transmission Weight"].default_value = transmission
    if alpha < 1:
        b.inputs["Alpha"].default_value = alpha
        m.blend_method = "BLEND" if hasattr(m, "blend_method") else None
    if emit:
        b.inputs["Emission Color"].default_value = (*emit, 1)
        b.inputs["Emission Strength"].default_value = emit_strength
    return m

M = {
    "concrete": mat("Concrete", (0.86, 0.84, 0.80), 0.85),
    "concrete_dark": mat("ConcreteDark", (0.28, 0.27, 0.26), 0.8),
    "wood": mat("Wood", (0.36, 0.22, 0.13), 0.55),
    "stone": mat("Stone", (0.55, 0.50, 0.44), 0.9),
    "deck": mat("Deck", (0.72, 0.68, 0.61), 0.8),
    "grass": mat("Grass", (0.07, 0.09, 0.05), 0.95),
    "glass": mat("Glass", (0.62, 0.70, 0.72), 0.04, 0.0, transmission=1.0, alpha=0.32, ior=1.5),
    "water": mat("Water", (0.04, 0.35, 0.42), 0.05, emit=(0.02, 0.32, 0.4), emit_strength=0.6),
    "frame": mat("Frame", (0.06, 0.06, 0.06), 0.4, 0.6),
    "foliage": mat("Foliage", (0.05, 0.09, 0.05), 0.9),
    "foliage2": mat("FoliageOlive", (0.20, 0.23, 0.15), 0.9),
    "trunk": mat("Trunk", (0.18, 0.13, 0.09), 0.9),
    "fabric": mat("Fabric", (0.80, 0.76, 0.69), 0.95),
    "fabric_dark": mat("FabricDark", (0.20, 0.19, 0.18), 0.95),
    "brass": mat("Brass", (0.69, 0.55, 0.34), 0.3, 1.0),
    "warm": mat("WarmLight", (1.0, 0.82, 0.58), 0.5, emit=(1.0, 0.72, 0.42), emit_strength=6.0),
    "fire": mat("Fire", (1.0, 0.5, 0.15), 0.5, emit=(1.0, 0.45, 0.12), emit_strength=10.0),
    "art": mat("Art", (0.62, 0.42, 0.28), 0.8),
    "hills": mat("Hills", (0.10, 0.11, 0.12), 1.0),
    "plaster": mat("Plaster", (0.62, 0.58, 0.52), 0.9),
    "floor": mat("FloorOak", (0.62, 0.50, 0.38), 0.45),
}

def apply(obj, m):
    obj.data.materials.clear()
    obj.data.materials.append(m)
    return obj

def box(name, size, loc, m, bevel=0.0, rot=(0, 0, 0)):
    bpy.ops.mesh.primitive_cube_add(size=1, location=loc, rotation=rot)
    o = bpy.context.active_object
    o.name = name
    o.scale = size
    bpy.ops.object.transform_apply(scale=True)
    if bevel:
        bv = o.modifiers.new("bevel", "BEVEL")
        bv.width = bevel
        bv.segments = 2
    return apply(o, m)

def cyl(name, r, h, loc, m, verts=16):
    bpy.ops.mesh.primitive_cylinder_add(radius=r, depth=h, location=loc, vertices=verts)
    o = bpy.context.active_object
    o.name = name
    return apply(o, m)

def blob(name, r, loc, m, sub=2, squash=1.0):
    bpy.ops.mesh.primitive_ico_sphere_add(radius=r, location=loc, subdivisions=sub)
    o = bpy.context.active_object
    o.name = name
    o.scale = (1, 1, squash)
    bpy.ops.object.transform_apply(scale=True)
    # gentle noise so crowns aren't perfect spheres
    for v in o.data.vertices:
        v.co += v.normal * random.uniform(-0.12, 0.12) * r
    bpy.ops.object.shade_smooth()
    return apply(o, m)

# ---------- site ----------
bpy.ops.mesh.primitive_plane_add(size=1, location=(0, 0, 0))
g = bpy.context.active_object
g.name = "Ground"
g.scale = (1400, 1400, 1)
bpy.ops.object.transform_apply(scale=True)
apply(g, M["grass"])

box("Terrace", (34, 24, 0.3), (2, -4, 0.15), M["deck"])
box("Plinth", (24, 13, 0.35), (0, 1.5, 0.48), M["concrete"], 0.03)

# Pool: coping frame + recessed water
box("PoolCopingN", (20.6, 0.5, 0.1), (1, -6.25, 0.35), M["stone"])
box("PoolCopingS", (20.6, 0.5, 0.1), (1, -12.25, 0.35), M["stone"])
box("PoolCopingW", (0.5, 6.5, 0.1), (-9.05, -9.25, 0.35), M["stone"])
box("PoolCopingE", (0.5, 6.5, 0.1), (11.05, -9.25, 0.35), M["stone"])
box("PoolWater", (19.6, 5.5, 0.05), (1, -9.25, 0.33), M["water"])

# ---------- ground floor (lower volume, glass to the south) ----------
FL = 0.65            # floor level
H1 = 3.4             # storey height
X0, X1, Y0, Y1 = -11, 11, -4.5, 7.5
box("FloorSlab", (X1 - X0, Y1 - Y0, 0.25), (0, (Y0 + Y1) / 2, FL - 0.12), M["floor"])
box("RoofSlab1", (X1 - X0 + 1.6, Y1 - Y0 + 2.4, 0.4), (0, (Y0 + Y1) / 2 - 0.9, FL + H1 + 0.2), M["concrete"], 0.04)
box("WallBack", (X1 - X0, 0.3, H1), (0, Y1 - 0.15, FL + H1 / 2), M["plaster"])
box("WallWest", (0.3, Y1 - Y0, H1), (X0 + 0.15, (Y0 + Y1) / 2, FL + H1 / 2), M["stone"])
box("WallEast", (0.3, 5, H1), (X1 - 0.15, Y1 - 2.5, FL + H1 / 2), M["concrete"])
# Glass front with slim mullions
box("GlassFront", (X1 - X0 - 0.4, 0.04, H1 - 0.1), (0, Y0 + 0.1, FL + H1 / 2), M["glass"])
for i in range(9):
    x = X0 + 0.3 + i * (X1 - X0 - 0.6) / 8
    box(f"Mullion{i}", (0.06, 0.1, H1), (x, Y0 + 0.1, FL + H1 / 2), M["frame"])
box("GlassEast", (0.04, Y1 - Y0 - 5, H1 - 0.1), (X1 - 0.1, Y0 + (Y1 - Y0 - 5) / 2, FL + H1 / 2), M["glass"])

# ---------- upper volume (cantilevered, timber clad) ----------
Z2 = FL + H1 + 0.4
H2 = 3.1
UX0, UX1, UY0, UY1 = -4, 14, -3.0, 6.5
box("UpperFloor", (UX1 - UX0, UY1 - UY0, 0.3), ((UX0 + UX1) / 2, (UY0 + UY1) / 2, Z2), M["concrete"], 0.03)
box("UpperRoof", (UX1 - UX0 + 1.2, UY1 - UY0 + 1.6, 0.35), ((UX0 + UX1) / 2, (UY0 + UY1) / 2 - 0.4, Z2 + H2 + 0.2), M["concrete"], 0.04)
box("UpperBack", (UX1 - UX0, 0.25, H2), ((UX0 + UX1) / 2, UY1 - 0.12, Z2 + H2 / 2 + 0.15), M["wood"])
box("UpperEast", (0.25, UY1 - UY0, H2), (UX1 - 0.12, (UY0 + UY1) / 2, Z2 + H2 / 2 + 0.15), M["wood"])
box("UpperWest", (0.25, UY1 - UY0, H2), (UX0 + 0.12, (UY0 + UY1) / 2, Z2 + H2 / 2 + 0.15), M["wood"])
box("UpperGlass", (UX1 - UX0 - 0.5, 0.04, H2 - 0.2), ((UX0 + UX1) / 2, UY0 + 0.3, Z2 + H2 / 2 + 0.15), M["glass"])
for i in range(7):
    x = UX0 + 0.3 + i * (UX1 - UX0 - 0.6) / 6
    box(f"UMullion{i}", (0.06, 0.1, H2), (x, UY0 + 0.3, Z2 + H2 / 2 + 0.15), M["frame"])
# Balcony glass balustrade along the cantilever
box("BalconyFloor", (UX1 - UX0, 1.4, 0.2), ((UX0 + UX1) / 2, UY0 - 0.7, Z2 - 0.05), M["concrete"])
box("Balustrade", (UX1 - UX0, 0.04, 1.05), ((UX0 + UX1) / 2, UY0 - 1.35, Z2 + 0.55), M["glass"])

# Stone feature chimney through both storeys
box("Chimney", (1.4, 1.4, 8.8), (-6.5, 6.0, 4.4), M["stone"])

# ---------- interior: living room ----------
box("Rug", (6.5, 4.2, 0.03), (-3.5, 1.2, FL + 0.02), M["fabric"])
box("SofaBase", (4.6, 1.1, 0.42), (-3.5, 3.3, FL + 0.21), M["fabric"], 0.08)
box("SofaBack", (4.6, 0.3, 0.75), (-3.5, 3.85, FL + 0.55), M["fabric"], 0.08)
box("SofaArmL", (0.3, 1.1, 0.6), (-5.95, 3.3, FL + 0.3), M["fabric"], 0.06)
box("SofaArmR", (0.3, 1.1, 0.6), (-1.05, 3.3, FL + 0.3), M["fabric"], 0.06)
box("Chair1", (0.95, 0.95, 0.45), (-6.4, 0.4, FL + 0.23), M["fabric_dark"], 0.1)
box("Chair2", (0.95, 0.95, 0.45), (-0.6, 0.4, FL + 0.23), M["fabric_dark"], 0.1)
cyl("CoffeeTable", 0.85, 0.32, (-3.5, 1.4, FL + 0.16), M["wood"], 32)
box("Fireplace", (2.6, 0.5, 0.55), (-6.5, 5.1, FL + 1.1), M["concrete_dark"])
box("Fire", (2.0, 0.08, 0.22), (-6.5, 4.84, FL + 1.12), M["fire"])
box("Art", (2.4, 0.05, 1.5), (-1.5, 7.3, FL + 1.9), M["art"])
# Kitchen
box("Island", (4.2, 1.2, 0.95), (6.0, 2.2, FL + 0.48), M["stone"], 0.03)
box("IslandTop", (4.4, 1.35, 0.06), (6.0, 2.2, FL + 0.98), M["concrete"])
box("KitchenRun", (7.0, 0.7, 0.95), (6.0, 7.0, FL + 0.48), M["wood"])
box("KitchenTall", (7.0, 0.6, 2.4), (6.0, 7.05, FL + 2.15), M["wood"])
for i in range(3):
    x = 4.8 + i * 1.2
    cyl(f"PendantCord{i}", 0.01, 1.2, (x, 2.2, FL + H1 - 0.6), M["frame"], 6)
    blob(f"Pendant{i}", 0.17, (x, 2.2, FL + H1 - 1.25), M["warm"], 2)
# Dining
box("DiningTable", (3.0, 1.1, 0.06), (2.0, 4.6, FL + 0.75), M["wood"])
box("DiningLegs", (2.6, 0.8, 0.72), (2.0, 4.6, FL + 0.37), M["frame"])
# Ceiling light strips (warm at night)
for i, x in enumerate((-7, -3.5, 0, 3.5, 7)):
    box(f"CeilingStrip{i}", (0.1, 8.5, 0.04), (x, 1.6, FL + H1 - 0.05), M["warm"])
# Upper floor interior hints
box("Bed", (2.2, 2.4, 0.5), (8.5, 2.0, Z2 + 0.4), M["fabric"], 0.08)
box("UpperLight", (12, 0.1, 0.04), (5, 1.0, Z2 + H2 - 0.05), M["warm"])

# ---------- terrace furniture ----------
for i in range(4):
    x = -5 + i * 2.6
    box(f"Lounger{i}", (0.75, 2.0, 0.28), (x, -14.3, 0.45), M["fabric"], 0.05)
    box(f"LoungerBack{i}", (0.75, 0.7, 0.5), (x, -13.45, 0.6), M["fabric"], 0.05, rot=(math.radians(-35), 0, 0))
cyl("Umbrella", 0.04, 2.4, (6.2, -14.3, 1.5), M["frame"], 8)
bpy.ops.mesh.primitive_cone_add(radius1=1.6, radius2=0.05, depth=0.5, location=(6.2, -14.3, 2.7), vertices=12)
apply(bpy.context.active_object, M["fabric"]).name = "UmbrellaTop"
box("OutdoorTable", (2.4, 1.0, 0.06), (14.0, -3.0, 1.05), M["wood"])
box("FirePitBowl", (1.6, 1.6, 0.4), (14.5, -9.5, 0.5), M["concrete_dark"], 0.1)
box("FirePit", (1.1, 1.1, 0.05), (14.5, -9.5, 0.72), M["fire"])

# Garden uplights
for i, (x, y) in enumerate([(-12, -5), (-12, 4), (12.5, 6), (-8, -16), (10, -16), (16, 2)]):
    cyl(f"Uplight{i}", 0.12, 0.12, (x, y, 0.36), M["warm"], 10)

# ---------- landscape ----------
def tree(i, x, y, s=1.0, olive=False):
    if olive:
        # Olive: short twisted trunk, wide silvery crown of several blobs
        cyl(f"Trunk{i}", 0.22 * s, 2.2 * s, (x, y, 1.1 * s), M["trunk"], 8)
        for k in range(5):
            blob(f"Crown{i}_{k}", random.uniform(1.0, 1.5) * s,
                 (x + random.uniform(-1.4, 1.4) * s, y + random.uniform(-1.4, 1.4) * s, (2.6 + random.uniform(0, 0.9)) * s), M["foliage2"], 2, 0.62)
    else:
        # Italian cypress: tall, narrow, dark
        cyl(f"Trunk{i}", 0.12 * s, 1.0 * s, (x, y, 0.5 * s), M["trunk"], 6)
        bpy.ops.mesh.primitive_uv_sphere_add(radius=1.0, location=(x, y, 5.2 * s), segments=14, ring_count=10)
        o = bpy.context.active_object
        o.name = f"Cypress{i}"
        o.scale = (0.95 * s, 0.95 * s, 4.6 * s)
        bpy.ops.object.transform_apply(scale=True)
        for v in o.data.vertices:
            v.co += v.normal * random.uniform(-0.08, 0.08)
        bpy.ops.object.shade_smooth()
        apply(o, M["foliage"])

positions = [(-18, 9, 1.2, False), (-19.5, 4, 1.05, False), (-21, -1, 1.15, False), (-17, -12, 1.0, True),
             (19, 11, 1.25, False), (20.5, 6, 1.1, False), (22, -6, 1.2, True), (17, -19, 0.9, True),
             (-24, 15, 1.3, False), (3, 16, 1.2, False), (7, 16.5, 1.05, False), (-10, 16, 1.1, True),
             (26, 3, 1.0, True), (-28, -10, 1.3, True), (12, 18, 1.15, False), (-14, -20, 0.8, True)]
for i, (x, y, s, o) in enumerate(positions):
    tree(i, x, y, s, o)
# Hedges & planters
box("HedgeW", (0.9, 18, 1.1), (-15.5, -4, 0.55), M["foliage"], 0.2)
box("HedgeE", (0.9, 14, 1.1), (19, -7, 0.55), M["foliage"], 0.2)
for i in range(6):
    blob(f"Shrub{i}", random.uniform(0.5, 0.8), (-10 + i * 4.2, -17.5, 0.5), M["foliage2"], 2, 0.7)
# Distant hills
for i in range(14):
    a = math.radians(-20 + i * 16)
    r = random.uniform(230, 290)
    bpy.ops.mesh.primitive_uv_sphere_add(radius=1, location=(math.cos(a) * r, math.sin(a) * r, -6), segments=32, ring_count=16)
    o = bpy.context.active_object
    o.name = f"Ridge{i}"
    o.scale = (random.uniform(70, 110), random.uniform(40, 60), random.uniform(18, 34))
    bpy.ops.object.transform_apply(scale=True)
    bpy.ops.object.shade_smooth()
    apply(o, M["hills"])

# ---------- export ----------
for o in bpy.data.objects:
    o.select_set(o.type == "MESH")
bpy.ops.export_scene.gltf(
    filepath=OUT, export_format="GLB", use_selection=True, export_apply=True,
    export_yup=True, export_materials="EXPORT", export_cameras=False, export_lights=False,
)
print("EXPORTED", OUT, len([o for o in bpy.data.objects if o.type == "MESH"]), "meshes")

# ---------- optional preview render ----------
if PREVIEW:
    cam_data = bpy.data.cameras.new("Cam")
    cam = bpy.data.objects.new("Cam", cam_data)
    scene.collection.objects.link(cam)
    cam.location = (24, -34, 12)
    d = Vector((0, 0, 3)) - cam.location
    cam.rotation_euler = d.to_track_quat("-Z", "Y").to_euler()
    cam_data.lens = 32
    scene.camera = cam
    sun = bpy.data.objects.new("Sun", bpy.data.lights.new("Sun", "SUN"))
    sun.data.energy = 3
    sun.rotation_euler = (math.radians(55), 0, math.radians(35))
    scene.collection.objects.link(sun)
    world = bpy.data.worlds.new("W")
    world.use_nodes = True
    world.node_tree.nodes["Background"].inputs[0].default_value = (0.55, 0.6, 0.7, 1)
    scene.world = world
    scene.render.engine = "BLENDER_WORKBENCH"
    scene.display.shading.light = "STUDIO"
    scene.display.shading.color_type = "MATERIAL"
    scene.render.resolution_x, scene.render.resolution_y = 1280, 720
    scene.render.filepath = PREVIEW
    bpy.ops.render.render(write_still=True)
    print("PREVIEW", PREVIEW)
