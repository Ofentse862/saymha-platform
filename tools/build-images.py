#!/usr/bin/env python3
"""Builds responsive photographs for the site.

For each public/photos/<name>.jpg it writes AVIF, WebP and JPEG copies at 480, 960 and 1600 px wide, named
<name>.<hash>-<width>.<ext>, where <hash> is the first eight hex digits of the source file's SHA-1. A new photograph
gets a new name, so the files can be cached as immutable. A manifest (public/photos/manifest.json) lists them.

Run:  python3 -I tools/build-images.py        (needs Pillow with AVIF and WebP support)
Old generated files for a changed source are removed.
"""
import glob, hashlib, json, os, re, sys
from PIL import Image

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'photos')
WIDTHS = [480, 960, 1600]
Q = {'avif': 42, 'webp': 62, 'jpg': 74}

manifest = {}
sources = sorted(f for f in glob.glob(os.path.join(ROOT, '*.jpg')) if not re.search(r'\.[0-9a-f]{8}-\d+\.jpg$', f))
for src in sources:
    name = os.path.basename(src)[:-4]
    h = hashlib.sha1(open(src, 'rb').read()).hexdigest()[:8]
    im = Image.open(src).convert('RGB')
    w0, h0 = im.size
    made = []
    for w in WIDTHS:
        if w > w0 and w != WIDTHS[0]:
            continue
        tw = min(w, w0)
        th = round(h0 * tw / w0)
        r = im.resize((tw, th), Image.LANCZOS)
        for ext in ('avif', 'webp', 'jpg'):
            out = os.path.join(ROOT, f'{name}.{h}-{tw}.{ext}')
            if not os.path.exists(out):
                kw = {'quality': Q[ext]}
                if ext == 'avif':
                    kw['speed'] = 4
                if ext == 'jpg':
                    kw.update(optimize=True, progressive=True)
                r.save(out, {'jpg': 'JPEG'}.get(ext, ext.upper()), **kw)
        made.append(tw)
    for old in glob.glob(os.path.join(ROOT, f'{name}.*-*.*')):
        m = re.search(r'\.([0-9a-f]{8})-\d+\.(avif|webp|jpg)$', old)
        if m and m.group(1) != h:
            os.remove(old)
    manifest[name] = {'hash': h, 'widths': made, 'w': w0, 'h': h0}
json.dump(manifest, open(os.path.join(ROOT, 'manifest.json'), 'w'), indent=1, sort_keys=True)
print(f'{len(manifest)} photographs')
