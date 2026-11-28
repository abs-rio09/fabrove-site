#!/usr/bin/env python3
"""Generate the "Orna" (dupatta ribbon) paths for the homepage hero.

Each ribbon = a smooth centreline (Catmull-Rom through waypoints) with a width that varies along it
(narrowing to a pinch where the fabric twists). Prints SVG path data for:
  band   — filled ribbon shape
  edgeA  — upper edge (white sheen line)
  edgeB  — lower edge (gold line on ribbon A)
  stitch — running-stitch lines inside the band (offset at a fraction of the half-width)
All in the 1600x800 viewBox used by template-parts/hero-silk.html.

usage: build_orna.py  (prints JSON)
"""
import json
import math

RIBBONS = {
    # waypoints (x, y) and full width at each waypoint
    "A": ([(1720, -40), (1500, 110), (1350, 290), (1260, 460), (1080, 610), (780, 690), (430, 742), (-120, 800)],
          [150, 125, 80, 8, 58, 84, 52, 30]),
    "B": ([(-120, 712), (220, 662), (540, 706), (860, 652), (1110, 548), (1370, 486), (1720, 512)],
          [36, 64, 84, 26, 62, 86, 60]),
}
STITCH = {"A": [0.42, -0.5], "B": [0.3]}  # offsets as a fraction of the half-width (sign = side)


def catmull(pts, n=12):
    """Sample a centripetal-ish uniform Catmull-Rom spline; returns [(x, y, seg_t)]."""
    p = [pts[0]] + pts + [pts[-1]]
    out = []
    for i in range(1, len(p) - 2):
        p0, p1, p2, p3 = p[i - 1], p[i], p[i + 1], p[i + 2]
        for k in range(n):
            t = k / n
            t2, t3 = t * t, t * t * t
            x = 0.5 * (2 * p1[0] + (-p0[0] + p2[0]) * t + (2 * p0[0] - 5 * p1[0] + 4 * p2[0] - p3[0]) * t2 + (-p0[0] + 3 * p1[0] - 3 * p2[0] + p3[0]) * t3)
            y = 0.5 * (2 * p1[1] + (-p0[1] + p2[1]) * t + (2 * p0[1] - 5 * p1[1] + 4 * p2[1] - p3[1]) * t2 + (-p0[1] + 3 * p1[1] - 3 * p2[1] + p3[1]) * t3)
            out.append((x, y, i - 1 + t))
    out.append((pts[-1][0], pts[-1][1], len(pts) - 1))
    return out


def width_at(widths, s):
    i = min(int(s), len(widths) - 2)
    f = s - i
    f = f * f * (3 - 2 * f)  # smoothstep between waypoints
    return widths[i] * (1 - f) + widths[i + 1] * f


def offset(samples, widths, frac):
    pts = []
    for j, (x, y, s) in enumerate(samples):
        a = samples[max(j - 1, 0)]
        b = samples[min(j + 1, len(samples) - 1)]
        dx, dy = b[0] - a[0], b[1] - a[1]
        L = math.hypot(dx, dy) or 1
        nx, ny = -dy / L, dx / L
        h = width_at(widths, s) / 2 * frac
        pts.append((x + nx * h, y + ny * h))
    return pts


def smooth_path(pts, move=True):
    """Points -> cubic Bezier path (Catmull-Rom to Bezier), whole units."""
    f = lambda v: str(round(v))  # whole units are invisible at this scale
    d = (f"M{f(pts[0][0])} {f(pts[0][1])}" if move else f"L{f(pts[0][0])} {f(pts[0][1])}")
    step = 3  # every 3rd sample (4 curves per waypoint gap) is plenty
    q = pts[::step] + ([pts[-1]] if (len(pts) - 1) % step else [])
    for i in range(len(q) - 1):
        p0 = q[max(i - 1, 0)]; p1 = q[i]; p2 = q[i + 1]; p3 = q[min(i + 2, len(q) - 1)]
        c1 = (p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6)
        c2 = (p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6)
        d += f"C{f(c1[0])} {f(c1[1])} {f(c2[0])} {f(c2[1])} {f(p2[0])} {f(p2[1])}"
    return d


def main():
    out = {}
    for name, (way, widths) in RIBBONS.items():
        s = catmull(way)
        up, low = offset(s, widths, -1), offset(s, widths, 1)
        band = smooth_path(up) + smooth_path(low[::-1], move=False) + "Z"
        out[name] = {
            "band": band,
            "edgeA": smooth_path(up),
            "edgeB": smooth_path(low),
            "stitch": [smooth_path(offset(s, widths, k)) for k in STITCH.get(name, [])],
        }
    print(json.dumps(out))


if __name__ == "__main__":
    main()
