#!/usr/bin/env python3
"""Builds a static, clickable snapshot of the public site for review (no server needed).
Usage: start the app on :8099, then  python3 -I tools/build-preview.py <output-dir>
Forms are inert in the snapshot; AVIF sources are dropped so every file can be reviewed outside the organisation."""
import os, re, sys, shutil, urllib.request
BASE = 'http://localhost:8099'
out = sys.argv[1]
root = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public')
os.makedirs(out, exist_ok=True)
def get(p):
    return urllib.request.urlopen(BASE + p).read().decode('utf-8')
def flat(p):
    p = p.split('#')[0].split('?')[0].strip('/')
    return 'index.html' if p == '' else p.replace('/', '__') + '.html'
seeds = set(['/'] + re.findall(r'<loc>https?://[^/]+(/[^<]*)</loc>', get('/sitemap.xml')))
seeds |= {'/login', '/register', '/forgot-password', '/events', '/research-library', '/volunteer', '/volunteer/opportunities', '/volunteer/training', '/sponsor', '/membership', '/oli'}
seeds |= {'/prog-%d' % i for i in range(1, 9)} | {'/course-%d' % i for i in range(1, 9)} | {'/pillar-%d' % i for i in range(1, 6)}
seeds |= {'/programmes?category=' + c for c in ['community-engagement', 'neurodiversity-and-inclusion', 'recognition-and-awards', 'research-initiatives', 'school-mental-health-advocacy', 'school-mental-health-education', 'youth-development']}
done, assets, pages = set(), set(), {}
queue = sorted(seeds)
while queue:
    p = queue.pop()
    key = flat(p) if '?' not in p else flat(p.split('?')[0]).replace('.html', '--' + p.split('=')[1] + '.html')
    if key in done: continue
    done.add(key)
    try: h = get(p)
    except Exception as e:
        print('skip', p, e); continue
    pages[key] = h
    for m in re.findall(r'href="(/[^"#]*)', h):
        if re.match(r'/(css|js|img|photos|fonts|documents|favicon)', m) or m.startswith('//'): continue
        if re.match(r'/(admin|my-saymha|logout|auth|pay|verify|search|up)', m): continue
        if m not in queue and flat(m) not in done and '?' not in m: queue.append(m)
def rewrite(h, key):
    h = re.sub(r'<source type="image/avif"[^>]*>', '', h)
    def link(m):
        u = m.group(1); frag = ''
        if '#' in u: u, frag = u.split('#', 1); frag = '#' + frag
        if u == '' : return 'href="' + frag + '"'
        q = u.split('?')
        if u.startswith('/documents') or u.startswith('/favicon'):
            return 'href="https://saymha.org.za' + u + frag + '"'
        if re.match(r'/(css|js|img|photos|fonts)', u): return 'href="' + u.lstrip('/') + frag + '"'
        f = flat(q[0])
        if len(q) > 1 and q[0] == '/programmes' and 'category=' in q[1]: f = f.replace('.html', '--' + q[1].split('=')[1] + '.html')
        if f.replace('.html', '') and (f in pages): return 'href="' + f + frag + '"'
        return 'href="login.html"' if re.match(r'/(login|my-saymha|register)', u) else 'href="index.html"'
    h = re.sub(r'href="(/[^"]*|#[^"]*)"', lambda m: link(re.match(r'href="([^"]*)"', m.group(0))) if m.group(1).startswith('/') else m.group(0), h)
    h = re.sub(r'(src|srcset|href)="/(css|js|img|photos|fonts)/', r'\1="\2/', h)
    h = re.sub(r'(srcset="[^"]*)', lambda m: m.group(1).replace(', /', ', '), h)
    h = re.sub(r'(srcset=")/', r'\1', h)
    h = re.sub(r' ?/(photos|img)/', lambda m: ' ' + m.group(1) + '/', h) if False else h
    h = h.replace('?v=', '?v=')
    for a in re.findall(r'(?:src|srcset)="([^"]*)"', h):
        for part in a.split(','):
            u = part.strip().split(' ')[0]
            if re.match(r'(photos|img)/', u): assets.add(u.split('?')[0])
    h = h.replace('<form', '<form data-preview onsubmit="return false"')
    h = h.replace('</body>', '<div style="position:fixed;left:0;right:0;bottom:0;background:#0F3300;color:#FFF8EC;padding:8px 14px;font:600 14px Montserrat,sans-serif;text-align:center;z-index:900">Preview snapshot: pages are clickable, forms and sign-in are not live.</div></body>')
    return h
for key, h in pages.items():
    open(os.path.join(out, key), 'w').write(rewrite(h, key))
for sub in ['css', 'js', 'fonts', 'img']:
    shutil.copytree(os.path.join(root, sub), os.path.join(out, sub), dirs_exist_ok=True)
css = open(os.path.join(out, 'css/saymha.css')).read().replace('url(/fonts/', 'url(../fonts/')
open(os.path.join(out, 'css/saymha.css'), 'w').write(css)
os.makedirs(os.path.join(out, 'photos'), exist_ok=True)
for a in sorted(assets):
    if a.startswith('photos/') and os.path.exists(os.path.join(root, a)):
        shutil.copy(os.path.join(root, a), os.path.join(out, a))
print(len(pages), 'pages', len(assets), 'assets')
