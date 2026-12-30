"""
Renders every 3D icon and sample avatar of HireSwipe with Blender (the bpy module).
The website does not need this file to run. It is kept so the icons can be rebuilt:

    pip install bpy pillow
    python tools/render_icons.py OUTPUT_FOLDER [name name ...]

Each icon is a small function that places simple shapes. X is right, Z is up,
and the camera looks along +Y, so a smaller Y is closer to the viewer.
"""
import math, os, sys
import bpy
from mathutils import Vector

OUT = sys.argv[1]
ONLY = set(sys.argv[2:])

COLORS = {
    'peach': '#FF9F5E', 'coral': '#FF7657', 'sky': '#6DB9F2', 'deep': '#3E82CF', 'mint': '#6FD3B8', 'butter': '#FFCF5C',
    'blush': '#F79FBC', 'white': '#FFFBF6', 'paper': '#F1F4FA', 'ink': '#2C4163', 'grey': '#C3CEDD', 'green': '#3DBE8B', 'red': '#F4625F',
}

def linear(hex_):
    c = [int(hex_[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    return [x / 12.92 if x <= .04045 else ((x + .055) / 1.055) ** 2.4 for x in c] + [1]

_mats = {}
def mat(color, rough=.32):
    key = (color, rough)
    if key not in _mats:
        m = bpy.data.materials.new(str(key))
        m.use_nodes = True
        b = m.node_tree.nodes['Principled BSDF']
        b.inputs['Base Color'].default_value = linear(COLORS.get(color, color))
        b.inputs['Roughness'].default_value = rough
        b.inputs['Coat Weight'].default_value = .35
        b.inputs['Coat Roughness'].default_value = .15
        _mats[key] = m
    return _mats[key]

def done(o, color, parent=True, rough=.32):
    o.data.materials.clear()
    o.data.materials.append(mat(color, rough))
    if parent:
        o.parent = ROOT
    if o.type == 'MESH':
        for p in o.data.polygons:
            p.use_smooth = True
    return o

def bevel(o, w, seg=6):
    m = o.modifiers.new('b', 'BEVEL')
    m.width, m.segments, m.limit_method = w, seg, 'ANGLE'
    m.harden_normals = False
    return o

def box(size, at=(0, 0, 0), color='white', r=.08, rot=(0, 0, 0)):
    bpy.ops.mesh.primitive_cube_add(size=1, location=at, rotation=rot)
    o = bpy.context.object
    o.scale = size
    bpy.ops.object.transform_apply(location=False, rotation=False, scale=True)
    return done(bevel(o, min(r, min(size) * .49)), color)

def cyl(r, depth, at=(0, 0, 0), color='white', axis='Y', b=.05, r2=None, rot=None):
    rot = rot or {'Y': (math.pi / 2, 0, 0), 'X': (0, math.pi / 2, 0), 'Z': (0, 0, 0)}[axis]
    if r2 is None:
        bpy.ops.mesh.primitive_cylinder_add(vertices=72, radius=r, depth=depth, location=at, rotation=rot)
    else:
        bpy.ops.mesh.primitive_cone_add(vertices=72, radius1=r, radius2=r2, depth=depth, location=at, rotation=rot)
    return done(bevel(bpy.context.object, min(b, depth * .45)), color)

def ball(r, at=(0, 0, 0), color='white', scale=(1, 1, 1)):
    bpy.ops.mesh.primitive_uv_sphere_add(segments=64, ring_count=32, radius=r, location=at)
    o = bpy.context.object
    o.scale = scale
    return done(o, color)

def ring(r, t, at=(0, 0, 0), color='white', rot=(math.pi / 2, 0, 0)):
    bpy.ops.mesh.primitive_torus_add(major_segments=96, minor_segments=28, major_radius=r, minor_radius=t, location=at, rotation=rot)
    return done(bpy.context.object, color)

def tube(points, t, color='white', closed=False, smooth=False, at=(0, 0, 0)):
    """A round stroke through 3D points."""
    c = bpy.data.curves.new('t', 'CURVE')
    c.dimensions, c.bevel_depth, c.bevel_resolution, c.resolution_u = '3D', t, 8, 16
    s = c.splines.new('NURBS' if smooth else 'POLY')
    s.points.add(len(points) - 1)
    for p, q in zip(s.points, points):
        p.co = (*q, 1)
    s.use_cyclic_u = closed
    if smooth:
        s.use_endpoint_u, s.order_u = not closed, 3
    o = bpy.data.objects.new('t', c)
    o.location = at
    bpy.context.collection.objects.link(o)
    done(o, color)
    ends = points if not smooth else (points[0], points[-1])
    if not closed or not smooth:
        for p in ends:   # round joints and ends
            ball(t, Vector(p) + Vector(at), color)
    return o

def rounded(points, r, n=8):
    """Round the corners of a 2D polygon."""
    out = []
    for i, p in enumerate(points):
        a, b, c = Vector(points[i - 1]), Vector(p), Vector(points[(i + 1) % len(points)])
        u, v = (a - b), (c - b)
        d = min(r, u.length * .45, v.length * .45)
        s, e = b + u.normalized() * d, b + v.normalized() * d
        for k in range(n + 1):
            t = k / n
            out.append(tuple((1 - t) ** 2 * s + 2 * (1 - t) * t * b + t * t * e))
    return out

def plate(points, depth, color, at=(0, 0, 0), r=.12, b=.05, rot=(0, 0, 0)):
    """A flat 2D shape (x, z) with thickness and soft edges."""
    c = bpy.data.curves.new('p', 'CURVE')
    c.dimensions, c.fill_mode = '2D', 'BOTH'
    c.extrude, c.bevel_depth, c.bevel_resolution = max(.001, depth / 2 - b), b, 6
    c.offset = -b
    pts = rounded(points, r) if r else points
    s = c.splines.new('POLY')
    s.points.add(len(pts) - 1)
    for p, q in zip(s.points, pts):
        p.co = (q[0], q[1], 0, 1)
    s.use_cyclic_u = True
    o = bpy.data.objects.new('p', c)
    o.rotation_euler = (math.pi / 2 + rot[0], rot[1], rot[2])
    o.location = at
    bpy.context.collection.objects.link(o)
    return done(o, color)

def arc(r, a0, a1, n=28, y=0, cx=0, cz=0):
    return [(cx + r * math.cos(math.radians(a0 + (a1 - a0) * k / n)), y, cz + r * math.sin(math.radians(a0 + (a1 - a0) * k / n))) for k in range(n + 1)]

def tick(s=1, at=(0, 0, 0), color='white', t=.11):
    tube([(-.42 * s, 0, .02 * s), (-.12 * s, 0, -.28 * s), (.46 * s, 0, .34 * s)], t * s, color, at=at)

def cross(s=1, at=(0, 0, 0), color='white', t=.12):
    tube([(-.33 * s, 0, -.33 * s), (.33 * s, 0, .33 * s)], t * s, color, at=at)
    tube([(-.33 * s, 0, .33 * s), (.33 * s, 0, -.33 * s)], t * s, color, at=at)

RECT = lambda w, h: [(-w / 2, -h / 2), (w / 2, -h / 2), (w / 2, h / 2), (-w / 2, h / 2)]
STAR = lambda R, r, n=5: [((R if i % 2 == 0 else r) * math.sin(math.pi * i / n), (R if i % 2 == 0 else r) * math.cos(math.pi * i / n)) for i in range(2 * n)]

def dome(r, h, color, at):
    """Rounded shoulders: half an egg with a soft lower edge."""
    lathe([(0, h)] + [(r * math.sin(math.radians(a)), h * math.cos(math.radians(a))) for a in range(12, 91, 13)] + [(r * .97, -.06 * h), (r * .85, -.1 * h), (0, -.1 * h)], color, at).scale = (1, .62, 1)

def person(x, z, s, y=0, head='white', body='sky'):
    ball(.3 * s, (x, y, z + .34 * s), head)
    dome(.48 * s, .5 * s, body, (x, y, z - .5 * s))

# ------------------------------------------------------------------ icons

def home():
    box((1.25, .9, 1.0), (0, 0, -.38), 'white', .1)
    plate([(-1.02, -.1), (1.02, -.1), (0, .92)], 1.16, 'peach', (0, 0, .06), r=.2, b=.09)
    box((.42, .1, .62), (-.02, -.46, -.56), 'sky', .06)
    ball(.045, (.1, -.53, -.56), 'butter')
    box((.24, .24, .5), (.56, .1, .62), 'coral', .05)

def briefcase():
    box((1.8, .6, 1.2), (0, 0, -.14), 'sky', .2)
    box((1.84, .64, .16), (0, 0, -.02), 'deep', .06)
    box((.36, .12, .34), (0, -.33, -.04), 'butter', .07)
    tube([(-.36, 0, .4), (-.36, 0, .72), (.36, 0, .72), (.36, 0, .4)], .085, 'ink')

def post():
    box((1.3, .22, 1.7), (-.12, 0, .04), 'white', .14)
    for i, w in enumerate((.8, .55, .8)):
        box((w, .08, .13), (-.12 - (.8 - w) / 2, -.13, .52 - i * .32), ['peach', 'grey', 'grey'][i], .05)
    cyl(.5, .26, (.56, -.22, -.58), 'coral', b=.09)
    tube([(-.2, 0, 0), (.2, 0, 0)], .075, 'white', at=(.56, -.38, -.58))
    tube([(0, 0, -.2), (0, 0, .2)], .075, 'white', at=(.56, -.38, -.58))

def video():
    box((1.35, .62, 1.05), (-.28, 0, 0), 'mint', .24)
    plate([(.32, -.2), (.95, -.5), (.95, .5), (.32, .2)], .5, 'peach', (.05, 0, 0), r=.12, b=.08)
    cyl(.28, .12, (-.28, -.34, 0), 'white', b=.05)
    plate([(-.09, -.14), (.15, 0), (-.09, .14)], .1, 'coral', (-.28, -.44, 0), r=.03, b=.025)

def user():
    ball(.42, (0, 0, .46), 'peach')
    dome(.84, .82, 'sky', (0, 0, -.88))

def bell():
    prof = [(0, .78), (.3, .72), (.48, .5), (.55, .1), (.62, -.2), (.82, -.44), (.8, -.52), (0, -.52)]
    lathe(prof, 'butter')
    ring(.13, .055, (0, 0, .86), 'peach')
    ball(.2, (0, 0, -.62), 'coral')

def lathe(profile, color, at=(0, 0, 0)):
    """Spin an (r, z) outline around the vertical axis."""
    pts = [Vector((r, 0, z)) for r, z in profile]
    me = bpy.data.meshes.new('l')
    n, m = 72, len(pts)
    verts = [(p.x * math.cos(2 * math.pi * k / n), p.x * math.sin(2 * math.pi * k / n), p.z) for k in range(n) for p in pts]
    faces = [(k * m + i, ((k + 1) % n) * m + i, ((k + 1) % n) * m + i + 1, k * m + i + 1) for k in range(n) for i in range(m - 1)]
    me.from_pydata(verts, [], faces)
    o = bpy.data.objects.new('l', me)
    o.location = at
    bpy.context.collection.objects.link(o)
    w = o.modifiers.new('w', 'WELD'); w.merge_threshold = .001
    s = o.modifiers.new('s', 'SUBSURF'); s.levels = s.render_levels = 2
    return done(o, color)

def search():
    ring(.56, .13, (-.2, 0, .22), 'coral')
    cyl(.53, .08, (-.2, 0, .22), '#CDE9FF', b=.03)
    box((.09, .06, .3), (-.42, -.07, .38), 'white', .03, (0, math.radians(35), 0))
    tube([(.26, 0, -.24), (.8, 0, -.78)], .15, 'ink')
    tube([(.2, 0, -.18), (.34, 0, -.32)], .1, 'butter')

def match():
    box((.95, .16, 1.3), (-.42, .12, .1), 'sky', .13, (0, math.radians(-12), 0))
    box((.95, .16, 1.3), (.42, -.1, .1), 'peach', .13, (0, math.radians(12), 0))
    ball(.17, (-.56, -.02, .36), 'white'); ball(.17, (.6, -.24, .36), 'white')
    cyl(.5, .24, (0, -.36, -.5), 'white', b=.09)
    tick(.62, (-.01, -.5, -.5), 'green', .16)

def building():
    box((.95, .8, 1.75), (-.3, 0, .02), 'sky', .1)
    box((.8, .72, 1.1), (.55, .02, -.31), 'peach', .1)
    for r in range(4):
        for c in range(2):
            box((.2, .06, .2), (-.5 + c * .4, -.41, .62 - r * .36), 'white' if (r + c) % 3 else 'butter', .04)
    for r in range(2):
        box((.36, .06, .18), (.62, -.36, 0 - r * .36), 'white', .04)

def send():
    # A paper plane made of two folded wings
    def wing(pts, color):
        me = bpy.data.meshes.new('w'); me.from_pydata(pts, [], [tuple(range(len(pts)))])
        o = bpy.data.objects.new('w', me); bpy.context.collection.objects.link(o)
        s = o.modifiers.new('s', 'SOLIDIFY'); s.thickness = .09; s.offset = 0
        bevel(o, .035, 4); done(o, color)
    nose, tail = (.95, -.1, .8), (-.35, -.1, -.3)
    wing([nose, (-1.0, -.35, .22), tail], 'sky')
    wing([nose, tail, (.3, -.35, -.95)], 'deep')
    wing([nose, tail, (-.42, .3, -.78)], '#A9D8FA')

def pencil():
    d = Vector((1, 0, 1)).normalized()
    rot = (0, math.radians(45), 0)
    cyl(.24, 1.15, d * .06, 'butter', rot=rot, b=.03)
    cyl(.25, .16, d * .72, 'grey', rot=rot, b=.04)
    cyl(.24, .3, d * .92, 'blush', rot=rot, b=.12)
    cyl(.04, .42, d * -.72, '#FFE3C4', r2=.24, rot=rot, b=.005)
    cyl(.004, .13, d * -.92, 'ink', r2=.085, rot=rot, b=.002)

def card():
    box((1.8, .16, 1.18), (.08, .22, .2), 'mint', .16, (0, math.radians(-9), 0))
    box((1.8, .16, 1.18), (-.04, -.06, -.12), 'peach', .16)
    box((1.8, .02, .24), (-.04, -.146, .1), 'ink', .008)
    box((.34, .06, .24), (-.62, -.15, -.4), 'butter', .05)
    box((.5, .05, .1), (.5, -.15, -.42), 'white', .03)

def switch():
    for k, c in ((0, 'sky'), (180, 'coral')):
        tube(arc(.66, 25 + k, 165 + k), .13, c)
        a = math.radians(165 + k + 14); x, z = .66 * math.cos(a), .66 * math.sin(a)
        t = a + math.pi / 2
        p = lambda f, s: (x + f * math.cos(t) + s * math.cos(a), z + f * math.sin(t) + s * math.sin(a))
        plate([p(.3, 0), p(-.14, .36), p(-.14, -.36)], .28, c, r=.05, b=.05)

def exit():
    box((1.05, .3, 1.7), (-.3, .1, 0), 'mint', .12)
    box((.78, .1, 1.42), (-.3, -.08, -.04), 'white', .08)
    ball(.06, (-.02, -.16, -.05), 'butter')
    tube([(.05, 0, 0), (.85, 0, 0)], .11, 'coral', at=(.08, -.36, 0))
    tube([(.6, 0, .28), (.9, 0, 0), (.6, 0, -.28)], .11, 'coral', at=(.08, -.36, 0))

def pin():
    lathe([(0, .92), (.36, .85), (.6, .6), (.64, .3), (.5, -.05), (.26, -.45), (.05, -.82), (0, -.86)], 'coral')
    ball(.27, (0, -.5, .36), 'white', (1, .5, 1))
    ring(.42, .05, (0, 0, -.84), 'sky', (0, 0, 0))

def cv():
    plate([(-.68, -.92), (.68, -.92), (.68, .5), (.26, .92), (-.68, .92)], .22, 'white', r=.12)
    plate([(.26, .92), (.26, .5), (.68, .5)], .14, 'sky', (-.01, -.09, -.01), r=.05, b=.04)
    ball(.17, (-.32, -.12, .52), 'peach', (1, .5, 1))
    for i, w in enumerate((.9, .9, .6)):
        box((w, .08, .12), (-.45 + w / 2, -.13, .06 - i * .28), ['coral', 'grey', 'grey'][i], .04)

def phone():
    box((1.0, .2, 1.85), (0, 0, 0), 'ink', .2)
    box((.86, .05, 1.6), (0, -.1, 0), '#D8ECFF', .02)
    box((.5, .06, .3), (0, -.15, .3), 'white', .02)
    for i in range(3):
        ball(.05, (-.13 + i * .13, -.2, .3), 'coral')
    cyl(.24, .12, (0, -.17, -.32), 'green', b=.04)
    tick(.3, (0, -.25, -.32), 'white', .16)

def calendar():
    box((1.55, .36, 1.45), (0, 0, -.1), 'white', .16)
    box((1.57, .38, .42), (0, 0, .44), 'coral', .14)
    for x in (-.42, .42):
        tube([(x, -.1, .5), (x, -.1, .86)], .075, 'ink')
    for r in range(2):
        for c in range(4):
            box((.2, .06, .2), (-.5 + c * .335, -.19, -.1 - r * .34), ['sky', 'butter', 'mint', 'grey'][(c + r * 3) % 4], .05)

def cap():
    lathe([(0, .02), (.52, .02), (.55, -.05), (.52, -.5), (.4, -.56), (0, -.56)], 'deep')
    plate([(0, -.72), (1.12, 0), (0, .72), (-1.12, 0)], .14, 'sky', (0, 0, .16), r=.08, rot=(-math.pi / 2, 0, 0))
    ball(.09, (0, 0, .26), 'butter')
    tube([(0, 0, .26), (.6, -.3, .26), (.72, -.36, .1), (.72, -.36, -.4)], .04, 'butter')
    cyl(.1, .26, (.72, -.36, -.52), 'butter', 'Z', .03, r2=.05)

def badge():
    tube([(-.4, .05, .95), (-.06, 0, .55)], .085, 'coral'); tube([(.4, .05, .95), (.06, 0, .55)], .085, 'coral')
    box((1.2, .18, 1.45), (0, 0, -.22), 'white', .16)
    box((.34, .2, .1), (0, -.02, .4), 'grey', .04)
    ball(.21, (0, -.12, .1), 'peach', (1, .5, 1))
    plate([(.34 * math.cos(math.radians(a)), .3 * math.sin(math.radians(a)) - .38) for a in range(0, 181, 9)], .14, 'sky', (0, -.12, 0), r=.05, b=.05)
    box((.7, .06, .11), (0, -.11, -.62), 'grey', .04)

def medal():
    plate([(-.6, .95), (-.2, .95), (.14, .1), (-.22, .1)], .12, 'sky', (0, .06, 0), r=.03)
    plate([(.6, .95), (.2, .95), (-.14, .1), (.22, .1)], .12, 'coral', (0, 0, 0), r=.03)
    cyl(.6, .24, (0, -.04, -.36), 'butter', b=.09)
    ring(.44, .045, (0, -.17, -.36), 'peach')
    plate(STAR(.32, .15), .14, 'white', (0, -.2, -.36), r=.03, b=.04)

def coin():
    for i in range(4):
        cyl(.6, .2, (-.3 + (i % 2) * .05, .1, -.72 + i * .22), 'butter' if i % 2 == 0 else 'peach', 'Z', .07)
    cyl(.58, .2, (.42, -.42, .1), 'butter', b=.08)
    ring(.42, .04, (.42, -.52, .1), 'peach')
    # Rupee sign
    at = (.42, -.56, .1)
    tube([(-.18, 0, .22), (.2, 0, .22)], .042, 'white', at=at); tube([(-.18, 0, .08), (.2, 0, .08)], .042, 'white', at=at)
    tube([(-.18, 0, .22), (-.02, 0, .22), (.1, 0, .1), (-.02, 0, -.04), (-.18, 0, -.04), (.12, 0, -.28)], .042, 'white', at=at)

def clock():
    cyl(.86, .36, (0, 0, 0), 'peach', b=.13)
    cyl(.68, .1, (0, -.17, 0), 'white', b=.04)
    for a in range(0, 360, 90):
        ball(.05, (.52 * math.cos(math.radians(a)), -.24, .52 * math.sin(math.radians(a))), 'grey')
    tube([(0, 0, 0), (0, 0, .4)], .055, 'ink', at=(0, -.27, 0)); tube([(0, 0, 0), (.28, 0, -.14)], .055, 'coral', at=(0, -.27, 0))

def camera():
    box((1.75, .62, 1.18), (0, 0, -.1), 'blush', .24)
    box((.62, .5, .3), (0, 0, .54), 'coral', .1)
    cyl(.46, .26, (0, -.36, -.1), 'white', b=.08); cyl(.33, .16, (0, -.5, -.1), 'ink', b=.05)
    ball(.2, (0, -.5, -.1), 'sky', (1, .5, 1)); ball(.055, (-.08, -.62, 0), 'white')
    ball(.09, (.64, -.3, .28), 'butter')

def globe():
    ball(.78, (0, 0, .08), 'sky')
    for a, b, r in ((20, 25, .3), (-35, -5, .34), (30, -35, .26), (-50, 50, .2), (75, 5, .28)):
        a, b = math.radians(a), math.radians(b)
        ball(r, (.6 * math.sin(a) * math.cos(b), -.6 * math.cos(a) * math.cos(b), .08 + .6 * math.sin(b)), 'mint')
    ring(.98, .05, (0, 0, .08), 'butter', (math.radians(80), math.radians(25), 0))
    cyl(.42, .12, (0, 0, -.94), 'peach', 'Z', .05)

def empty():
    box((1.05, .14, 1.35), (-.3, .3, .06), 'mint', .14, (0, math.radians(-16), 0))
    box((1.05, .14, 1.35), (.28, .1, .06), 'butter', .14, (0, math.radians(13), 0))
    box((1.05, .16, 1.35), (0, -.14, -.04), 'white', .14)
    for x in (-.2, .2):
        ball(.075, (x, -.23, .1), 'ink')
    tube(arc(.2, 215, 325, y=-.23, cz=-.02), .035, 'ink')

def shield():
    P = [(0, .95), (.72, .68), (.74, .05), (.5, -.5), (0, -.92), (-.5, -.5), (-.74, .05), (-.72, .68)]
    plate(P, .34, 'mint', r=.16, b=.1)
    plate([(x * .74, z * .74) for x, z in P], .14, 'white', (0, -.16, .01), r=.12, b=.05)
    tick(.72, (0, -.26, 0), 'green', .15)

def tick_btn():
    cyl(.86, .4, color='green', b=.16); tick(.95, (0, -.24, 0), 'white', .17)

def cross_btn():
    cyl(.86, .4, color='red', b=.16); cross(.95, (0, -.24, 0), 'white', .17)

def trash():
    cyl(.5, 1.25, (0, 0, -.2), 'coral', 'Z', .08, r2=.62)
    cyl(.72, .16, (0, 0, .52), 'peach', 'Z', .07); tube([(-.2, 0, .6), (-.2, 0, .8), (.2, 0, .8), (.2, 0, .6)], .06, 'peach')
    for x in (-.24, 0, .24):
        tube([(x * .95, -.53 + abs(x) * .3, -.55), (x * 1.1, -.62 + abs(x) * .3, .2)], .045, 'white')

def download():
    tube([(0, 0, .85), (0, 0, -.12)], .17, 'sky')
    tube([(-.42, 0, .22), (0, 0, -.2), (.42, 0, .22)], .17, 'sky')
    tube([(-.82, 0, -.4), (-.82, 0, -.76), (.82, 0, -.76), (.82, 0, -.4)], .15, 'peach')

def megaphone():
    cyl(.24, .95, (.12, 0, .12), 'peach', r2=.72, rot=(0, math.radians(75), 0), b=.05)
    cyl(.6, .06, (.6, 0, .25), 'white', rot=(0, math.radians(75), 0), b=.02)
    cyl(.27, .42, (-.52, 0, -.04), 'coral', rot=(0, math.radians(75), 0), b=.08)
    box((.2, .26, .62), (-.32, 0, -.52), 'ink', .08, (0, math.radians(-14), 0))
    for a in (-22, 8, 38):
        a = math.radians(a); tube([(.95 * math.cos(a), 0, .2 + .7 * math.sin(a)), (1.15 * math.cos(a) + .05, 0, .2 + .95 * math.sin(a))], .045, 'butter')

def people():
    person(-.56, .06, 1.0, .3, 'peach', 'mint'); person(.56, .06, 1.0, .3, 'peach', 'butter')
    person(0, -.14, 1.3, -.25, 'peach', 'sky')

ICONS = dict(home=home, briefcase=briefcase, post=post, video=video, user=user, bell=bell, search=search, match=match, building=building,
    send=send, pencil=pencil, card=card, switch=switch, exit=exit, pin=pin, cv=cv, phone=phone, calendar=calendar, cap=cap, badge=badge,
    medal=medal, coin=coin, clock=clock, camera=camera, globe=globe, empty=empty, shield=shield, check=tick_btn, cross=cross_btn,
    trash=trash, download=download, megaphone=megaphone, people=people)

# ------------------------------------------------------------------ sample avatars and logos

SKIN = ['#E9B48A', '#C98A5E', '#A86B42', '#DDA277']
def avatar(skin, hair, shirt, style, extra=''):
    neck_z = -.42
    cyl(.17, .4, (0, 0, neck_z), skin, 'Z', .04)
    ball(.47, (0, 0, .16), skin, (.9, .9, 1.02))
    for s in (-1, 1):
        ball(.09, (s * .42, .02, .12), skin, (.7, .9, 1.1))
        ball(.048, (s * .155, -.4, .17), '#2A2430', (1, .5, 1.15))
        tube([(s * .23, -.37, .32), (s * .1, -.41, .33)], .018, hair)
        ball(.07, (s * .25, -.35, .03), '#F29A86', (1, .3, .65))
    ball(.05, (0, -.44, .07), skin)
    tube(arc(.13, 212, 328, 12, y=-.4, cz=.02), .017, '#8E3F36')
    # shoulders
    ball(1, (0, .05, -1.22), shirt, (.8, .5, .72))
    ring(.2, .055, (0, 0, -.53), shirt, (math.radians(10), 0, 0))
    if style != 'scarf':
        ball(.5, (0, .09, .27), hair, (.98, .92, .98))      # cap of hair
    if style == 'short':
        ball(.24, (-.16, -.27, .52), hair, (1.25, .7, .55)); ball(.2, (.18, -.25, .53), hair, (1.1, .7, .5))
    elif style == 'side':
        ball(.26, (.1, -.27, .52), hair, (1.5, .75, .55)); ball(.13, (-.3, -.16, .47), hair)
    elif style == 'long':
        for s in (-1, 1):
            ball(.2, (s * .4, .1, -.12), hair, (.85, 1.1, 2.4))
            ball(.24, (s * .18, -.26, .5), hair, (1.15, .65, .55))
    elif style == 'bun':
        ball(.23, (0, .12, .84), hair)
        for s in (-1, 1): ball(.24, (s * .17, -.26, .5), hair, (1.15, .65, .5))
    elif style == 'curly':
        for k in range(11):
            a = math.radians(-10 + k * 20); ball(.17, (.47 * math.cos(a), -.05, .3 + .42 * math.sin(a)), hair)
        for x in (-.26, 0, .26): ball(.15, (x, -.3, .52), hair)
    if 'beard' in extra:
        ball(.36, (0, -.09, -.1), hair, (1.03, .92, .82)); ball(.16, (0, -.36, -.08), skin, (1.1, .5, .55))
        tube(arc(.11, 212, 328, 12, y=-.46, cz=.0), .017, '#8E3F36')
    if 'glasses' in extra:
        for s in (-1, 1): ring(.115, .018, (s * .165, -.44, .16), '#2A2430')
        tube([(-.05, -.45, .17), (.05, -.45, .17)], .016, '#2A2430')
    if 'scarf' in extra:
        ball(.55, (0, .12, .2), shirt, (.98, .9, 1.02)); ring(.42, .08, (0, -.17, .13), shirt, (math.radians(84), 0, 0)); ball(.3, (0, -.02, -.44), shirt, (1.15, 1, .75))

BLACK, BROWN, GREY = '#29212A', '#4B2F26', '#A9ADB8'
A = lambda *a: (lambda: avatar(*a))
AVATARS = {
    'person-arjun':  A(SKIN[1], BLACK, '#5AA9E6', 'side'),            'person-riya':   A(SKIN[0], BLACK, '#FF8F6B', 'long'),
    'person-kabir':  A(SKIN[1], BLACK, '#5DC5A8', 'short', 'beard'),  'person-sneha':  A(SKIN[3], BROWN, '#F2A3BF', 'bun'),
    'person-imran':  A(SKIN[3], BROWN, '#FFC659', 'side', 'glasses'), 'person-pooja':  A(SKIN[2], BLACK, '#5AA9E6', 'long', 'glasses'),
    'person-dev':    A(SKIN[2], BLACK, '#FF9F5E', 'curly'),           'person-ananya': A(SKIN[0], BROWN, '#6FD3B8', 'curly'),
    'person-rahul':  A(SKIN[1], BLACK, '#F27C6A', 'short'),           'person-fatima': A(SKIN[3], BROWN, '#6C9BD9', 'scarf', 'scarf'),
    'person-vikram': A(SKIN[3], GREY, '#4F7FB8', 'side', 'glasses'),  'person-nisha':  A(SKIN[1], BLACK, '#FFCF5C', 'bun'),
    'person-joseph': A(SKIN[2], GREY, '#5DC5A8', 'short', 'beard'),   'person-kavya':  A(SKIN[1], BROWN, '#F2A3BF', 'long'),
    'person-harsh':  A(SKIN[0], BLACK, '#8FBDF0', 'curly', 'glasses'),
}

def logo_kite():
    plate([(0, .95), (-.62, .2), (0, -.55)], .24, 'sky', (0, 0, 0), r=.05); plate([(0, .95), (0, -.55), (.62, .2)], .24, 'deep', (0, -.02, 0), r=.05)
    tube([(0, 0, -.55), (.14, 0, -.68), (-.1, 0, -.82), (.1, 0, -.98)], .04, 'peach', smooth=True)
def logo_cup():
    lathe([(0, .42), (.58, .42), (.62, .38), (.6, -.1), (.42, -.5), (.3, -.56), (0, -.56)], 'coral', (-.1, 0, 0))
    ring(.24, .075, (.58, 0, .08), 'coral'); cyl(.53, .04, (-.1, 0, .43), '#5B3527', 'Z', .015)
    cyl(.85, .1, (-.1, 0, -.66), 'white', 'Z', .04)
    for x in (-.28, .08): tube([(x, 0, .6), (x + .08, 0, .72), (x - .06, 0, .86), (x + .04, 0, 1.0)], .045, 'white', smooth=True)
def logo_leaf():
    def leaf(c, m, y):
        P = [(-.1, -.1), (.02, .42), (.5, .82), (.95, .86), (.92, .4), (.55, -.02), (.1, -.14)]
        plate([(m * x, z) for x, z in P], .24, c, (0, y, 0), r=.22, b=.08)
    leaf('green', 1, 0); leaf('mint', -1, .1)
    tube([(0, 0, -.95), (0, 0, -.1), (.5, -.14, .42)], .055, 'butter')
def logo_plus():
    box((.62, .4, 1.6), color='mint', r=.17); box((1.6, .42, .62), color='mint', r=.17)
    box((.95, .44, .2), color='white', r=.08); box((.2, .45, .95), color='white', r=.08)
def logo_arrow():
    for x, c in ((-.5, 'butter'), (.22, 'coral')):
        plate([(x - .32, .8), (x + .08, .8), (x + .68, 0), (x + .08, -.8), (x - .32, -.8), (x + .28, 0)], .34, c, r=.07, b=.07)

LOGOS = {'logo-kite': logo_kite, 'logo-cup': logo_cup, 'logo-leaf': logo_leaf, 'logo-plus': logo_plus, 'logo-arrow': logo_arrow}

# ------------------------------------------------------------------ scene

def scene(size, samples):
    global ROOT, _mats
    bpy.ops.wm.read_factory_settings(use_empty=True)
    _mats = {}
    s = bpy.context.scene
    s.render.engine = 'CYCLES'
    s.cycles.samples, s.cycles.use_denoising = samples, True
    s.cycles.max_bounces = 5
    s.render.film_transparent = True
    s.render.resolution_x = s.render.resolution_y = size
    s.view_settings.view_transform = 'Standard'
    w = bpy.data.worlds.new('w'); s.world = w; w.use_nodes = True
    w.node_tree.nodes['Background'].inputs[0].default_value = (.93, .96, 1, 1)
    w.node_tree.nodes['Background'].inputs[1].default_value = .55
    def area(at, power, size_, color):
        l = bpy.data.lights.new('a', 'AREA'); l.energy, l.size, l.color = power, size_, color
        o = bpy.data.objects.new('a', l); o.location = at
        o.rotation_euler = (-Vector(at)).to_track_quat('-Z', 'Y').to_euler()
        bpy.context.collection.objects.link(o)
    area((-3, -4, 5), 210, 2.4, (1, .97, .92)); area((4, -3, 1), 50, 3, (.88, .94, 1)); area((1, 3, 4), 120, 2, (1, .9, .85))
    ROOT = bpy.data.objects.new('root', None); bpy.context.collection.objects.link(ROOT)
    cam = bpy.data.cameras.new('c'); cam.type, cam.lens = 'PERSP', 85
    c = bpy.data.objects.new('c', cam); c.location = (0, -6.9, 1.35)
    c.rotation_euler = (Vector((0, 0, 0)) - c.location).to_track_quat('-Z', 'Y').to_euler()
    bpy.context.collection.objects.link(c); s.camera = c
    return s, c

for group, spin, size in ((ICONS, 24, 320), (AVATARS, 10, 440), (LOGOS, 18, 440)):
    for name, build in group.items():
        if ONLY and name not in ONLY:
            continue
        s, cam = scene(size, 48)
        build()
        ROOT.rotation_euler = (0, 0, math.radians(spin))
        if group is AVATARS:
            cam.location = (0, -5.6, .3); cam.rotation_euler = (Vector((0, 0, .04)) - cam.location).to_track_quat('-Z', 'Y').to_euler()
        s.render.filepath = os.path.join(OUT, name + '.png')
        bpy.ops.render.render(write_still=True)
        print('rendered', name, flush=True)
