#!/usr/bin/env python3
"""Build the SAYMHA public document suite.

Each file in content/ is one document: a short header block (between --- lines)
followed by the body in Markdown. Run:  python3 build.py  [slug ...]
Output: out/pdf/<NN> <Title>.pdf and out/html/<slug>.html (the HTML is the
editable rendering source). Needs: weasyprint, markdown, Montserrat and
Source Sans 3 installed as system fonts.
"""
import os, re, sys, glob, html, math, random
import markdown
from weasyprint import HTML

ROOT = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(ROOT, '..', 'out')
import organisation as O
PREPARED_BY = O.FOUNDER + ', ' + O.FOUNDER_TITLE
ORG = 'South African Youth Mental Health Association'
SUITE_TOTAL = 22

# ------------------------------------------------------------------ icons (24 x 24, stroke)
ICONS = {
    'compass': '<circle cx="12" cy="12" r="9"/><path d="M15.6 8.4l-2.2 5-5 2.2 2.2-5z"/>',
    'book': '<path d="M5 4.5h10.5A3.5 3.5 0 0 1 19 8v12H8.5A3.5 3.5 0 0 1 5 16.5z"/><path d="M5 16.5A3.5 3.5 0 0 1 8.5 13H19"/><path d="M9 7.5h6"/>',
    'board': '<circle cx="12" cy="6" r="2.4"/><circle cx="5" cy="9.5" r="2"/><circle cx="19" cy="9.5" r="2"/><path d="M3 20c0-3 2-5 4.5-5M21 20c0-3-2-5-4.5-5"/><path d="M7.5 20c0-4 2-7 4.5-7s4.5 3 4.5 7"/>',
    'bubbles': '<path d="M4 5h11v8H9l-3.5 3v-3H4z"/><path d="M15 9h5v8h-1.5v3L15 17h-4v-2"/>',
    'scales': '<path d="M12 4v16M8 20h8M5 7.5h14"/><path d="M5 7.5l-3 6a3 3 0 0 0 6 0z"/><path d="M19 7.5l-3 6a3 3 0 0 0 6 0z"/>',
    'shield': '<path d="M12 3l7.5 3v5.5c0 4.6-3.2 8.2-7.5 9.5-4.3-1.3-7.5-4.9-7.5-9.5V6z"/><path d="M8.6 12.2l2.4 2.4 4.4-4.6"/>',
    'lifebuoy': '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M5.6 5.6l3.6 3.6M18.4 5.6l-3.6 3.6M5.6 18.4l3.6-3.6M18.4 18.4l-3.6-3.6"/>',
    'leaf': '<path d="M5 19C5 10.5 10.5 5 20 4c-.6 9.4-6 15-15 15z"/><path d="M5 19l8.5-8.5"/>',
    'hands': '<circle cx="8" cy="6.5" r="2.4"/><circle cx="16.5" cy="6.5" r="2.4"/><path d="M3.5 20v-2.5A4.5 4.5 0 0 1 8 13a4.5 4.5 0 0 1 4.2 2.8"/><path d="M12 20v-2.5a4.5 4.5 0 0 1 9 0V20"/>',
    'easel': '<path d="M3.5 4.5h17v11h-17z"/><path d="M12 15.5V19M8 21l4-2 4 2"/><path d="M7 11.5l3-3 2.5 2.5 4-4"/>',
    'lock': '<rect x="5" y="10.5" width="14" height="10" rx="1.6"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/><path d="M12 14.5v2.4"/>',
    'key': '<circle cx="8" cy="15" r="4.2"/><path d="M11 12l8.5-8.5M16 7l2.5 2.5M14 9l2 2"/>',
    'lens': '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.3 15.3L20.5 20.5"/><path d="M7.5 12.5v-2M10.5 12.5V8M13.5 12.5v-3"/>',
    'grid': '<rect x="4" y="4" width="7" height="7" rx="1.4"/><rect x="13" y="4" width="7" height="7" rx="3.5"/><rect x="4" y="13" width="7" height="7" rx="3.5"/><rect x="13" y="13" width="7" height="7" rx="1.4"/>',
    'school': '<path d="M3 20.5h18M5 20.5V11l7-4.5 7 4.5v9.5"/><path d="M12 6.5V3h3.5"/><path d="M10 20.5v-4.5h4v4.5"/><circle cx="12" cy="11.5" r="1.6"/>',
    'network': '<circle cx="12" cy="5" r="2.2"/><circle cx="5" cy="12" r="2.2"/><circle cx="19" cy="12" r="2.2"/><circle cx="8" cy="19.5" r="2.2"/><circle cx="16" cy="19.5" r="2.2"/><path d="M10.4 6.6L6.6 10.4M13.6 6.6l3.8 3.8M6 14l1.3 3.4M18 14l-1.3 3.4M10.2 19.5h3.6"/>',
    'sprout': '<path d="M12 21v-9"/><path d="M12 12C12 7.6 9 5.5 4.5 5.5c0 4.4 3 6.5 7.5 6.5z"/><path d="M12 10c0-4.4 3-6.5 7.5-6.5 0 4.4-3 6.5-7.5 6.5z"/><path d="M7 21h10"/>',
    'flag': '<path d="M5 21V4"/><path d="M5 4.5h12l-2.5 4 2.5 4H5"/>',
    'ledger': '<path d="M4 20.5h16"/><path d="M6.5 20.5v-6M11 20.5V9M15.5 20.5v-8.5M20 20.5V5"/><path d="M4 9.5l5-4 4 3 7-5"/>',
    'access': '<circle cx="12" cy="4.6" r="2"/><path d="M4.5 8.5l7.5 1.6 7.5-1.6"/><path d="M12 10.1v4.4l-3.5 6.5M12 14.5l3.5 6.5"/>',
    'waves': '<circle cx="12" cy="12" r="2"/><path d="M8.2 8.2a5.4 5.4 0 0 0 0 7.6M15.8 8.2a5.4 5.4 0 0 1 0 7.6"/><path d="M5.2 5.2a9.6 9.6 0 0 0 0 13.6M18.8 5.2a9.6 9.6 0 0 1 0 13.6"/>',
    'map': '<path d="M3.5 6l5.5-2 6 2 5.5-2v14l-5.5 2-6-2-5.5 2z"/><path d="M9 4v14M15 6v14"/>',
    'sun': '<path d="M4 17.5h16"/><path d="M7 17.5a5 5 0 0 1 10 0"/><path d="M12 6.5v2.4M5.6 9.3l1.7 1.7M18.4 9.3l-1.7 1.7M2.8 14h2.2M19 14h2.2"/>',
}


def icon_g(name, x, y, size, stroke, sw=1.6):
    s = size / 24.0
    return (f'<g transform="translate({x:.2f},{y:.2f}) scale({s:.4f})" fill="none" stroke="{stroke}" '
            f'stroke-width="{sw}" stroke-linecap="round" stroke-linejoin="round">{ICONS[name]}</g>')


def icon_svg(name, stroke='#0F3300', bg=None, ring='#298600'):
    """Small standalone icon in a ring, for the suite index."""
    circ = f'<circle cx="30" cy="30" r="27" fill="{bg or "none"}" stroke="{ring}" stroke-width="2.4"/>'
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 60">{circ}{icon_g(name, 15, 15, 30, stroke, 1.7)}</svg>'


# ------------------------------------------------------------------ content loading
def load(path):
    raw = open(path, encoding='utf-8').read()
    m = re.match(r'---\n(.*?)\n---\n(.*)', raw, re.S)
    meta = {}
    for line in m.group(1).splitlines():
        if ':' in line:
            k, v = line.split(':', 1)
            meta[k.strip()] = v.strip()
    meta['body'] = m.group(2)
    meta['num'] = int(meta['num'])
    meta['related'] = [int(x) for x in meta.get('related', '').replace(' ', '').split(',') if x]
    meta['numbered'] = meta.get('numbered', 'yes') != 'no'
    return meta


def all_docs():
    docs = [load(p) for p in sorted(glob.glob(os.path.join(ROOT, 'content', '*.md')))]
    return {d['num']: d for d in docs}


# ------------------------------------------------------------------ body rendering
def render_body(d):
    body = markdown.markdown(d['body'], extensions=['tables', 'attr_list', 'md_in_html', 'sane_lists'])
    body = re.sub(r'<li>\[ \] ', '<li class="chk">', body)
    body = re.sub(r'\[([A-Z][A-Z0-9 ,"\'()/.\-]{6,})\]', r'<span class="ph">[\1]</span>', body)
    toc, n2, n3 = [], 0, 0

    def heads(m):
        nonlocal n2, n3
        tag, attrs, text = m.group(1), m.group(2) or '', m.group(3)
        if tag == 'h2':
            n2 += 1; n3 = 0
            anchor = f's{n2}'
            toc.append((n2, re.sub('<[^>]+>', '', text), anchor))
            num = f'<span class="n">{n2}</span>' if d['numbered'] else ''
            cls = ' class="first"' if n2 == 1 else ''
            return f'<h2 id="{anchor}"{cls}{attrs}>{num}{text}</h2>'
        n3 += 1
        num = f'<span class="n">{n2}.{n3}</span>' if d['numbered'] and n2 else ''
        return f'<h3{attrs}>{num}{text}</h3>'

    body = re.sub(r'<(h2|h3)( [^>]*)?>(.*?)</\1>', heads, body)
    return body, toc


# ------------------------------------------------------------------ cover network motif
def cover_network(seed):
    rnd = random.Random(seed)
    # badge centre in mm (cover badge: right 30mm, top 66mm, 58mm square)
    cx, cy = 210 - 30 - 29, 66 + 29
    nodes = [(cx, cy, 'hub')]
    for _ in range(15):
        a = rnd.uniform(math.radians(40), math.radians(250))
        r = rnd.uniform(42, 118)
        x, y = cx + r * math.cos(a), cy + r * math.sin(a)
        if 0 < x < 206 and 128 < y < 250 or (x > 120 and 100 < y < 250):
            if not (14 < x < 150 and 150 < y < 222):  # keep the title area clear
                nodes.append((x, y, 'n'))
    lines = []
    pts = nodes[1:]
    for i, (x, y, _) in enumerate(pts):
        near = sorted(pts, key=lambda p: (p[0] - x) ** 2 + (p[1] - y) ** 2)[1:3]
        for (x2, y2, _) in near:
            lines.append((x, y, x2, y2))
        if rnd.random() < .45:
            lines.append((x, y, cx, cy))
    out = ['<svg class="cv-net" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 210 297">']
    for (x1, y1, x2, y2) in lines:
        out.append(f'<line x1="{x1:.1f}" y1="{y1:.1f}" x2="{x2:.1f}" y2="{y2:.1f}" stroke="#298600" stroke-width=".35"/>')
    for (x, y, k) in pts:
        r = rnd.choice([1.1, 1.4, 1.8])
        fill = rnd.choice(['#298600', '#298600', '#FFF8EC', '#FCA20C'])
        out.append(f'<circle cx="{x:.1f}" cy="{y:.1f}" r="{r}" fill="{fill}"/>')
    out.append('</svg>')
    return ''.join(out)


def cover_badge(icon):
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
            '<circle cx="50" cy="50" r="47" fill="#0F3300" stroke="#298600" stroke-width="3.2"/>'
            '<circle cx="50" cy="50" r="39" fill="none" stroke="#FFF8EC" stroke-width=".5" stroke-dasharray="1.2 2.4"/>'
            + icon_g(icon, 26, 26, 48, '#FFF8EC', 1.35) + '</svg>')


def cover_html(d, total):
    return f'''<section class="cover">
  <div class="cv-sun"></div>
  {cover_network(d['num'] * 7919)}
  <div class="cv-logo"><img src="assets/primary_reversed.svg" alt="SAYMHA logo"></div>
  <div class="cv-badge">{cover_badge(d['icon'])}</div>
  <div class="cv-mid">
    <div class="cv-num"><b></b>Document {d['num']:02d} of {total:02d}</div>
    <div class="cv-title">{html.escape(d['title'])}</div>
    <div class="cv-sub">{html.escape(d['sub'])}</div>
  </div>
  <div class="cv-prep"><div class="l">PREPARED BY</div><div class="n">{PREPARED_BY}</div></div>
  <div class="cv-foot"></div>
</section>'''


# ------------------------------------------------------------------ purpose page and web
def wrap_label(text, width=19):
    words, lines, cur = text.split(), [], ''
    for w in words:
        if len(cur) + len(w) + 1 > width and cur:
            lines.append(cur); cur = w
        else:
            cur = (cur + ' ' + w).strip()
    lines.append(cur)
    return lines


def web_svg(d, docs):
    rel = [docs[n] for n in d['related'] if n in docs]
    W, H = 180, 58
    cx, cy = W / 2, H / 2
    out = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" font-family="Source Sans 3">']
    k = len(rel)
    left = rel[: (k + 1) // 2]
    right = rel[(k + 1) // 2:]
    pos = []
    for side, group in ((-1, left), (1, right)):
        m = len(group)
        for i, r in enumerate(group):
            y = H / 2 if m == 1 else 9 + i * (H - 18) / (m - 1)
            x = cx + side * 46
            pos.append((r, x, y, side))
    for (r, x, y, side) in pos:
        out.append(f'<path d="M{cx},{cy} C{cx + side * 22},{cy} {x - side * 22},{y} {x},{y}" fill="none" stroke="#298600" stroke-width=".45"/>')
    out.append(f'<circle cx="{cx}" cy="{cy}" r="13" fill="#0F3300"/><circle cx="{cx}" cy="{cy}" r="15.2" fill="none" stroke="#FCA20C" stroke-width="1.1"/>')
    out.append(icon_g(d['icon'], cx - 7.5, cy - 7.5, 15, '#FFF8EC', 1.5))
    for (r, x, y, side) in pos:
        out.append(f'<circle cx="{x}" cy="{y}" r="6.2" fill="#FFF8EC" stroke="#298600" stroke-width=".8"/>')
        out.append(icon_g(r['icon'], x - 4, y - 4, 8, '#0F3300', 1.7))
        lines = wrap_label(r['short'])
        anchor = 'end' if side < 0 else 'start'
        tx = x - 9 if side < 0 else x + 9
        y0 = y - (len(lines) - 1) * 1.9 + 1
        out.append(f'<text x="{tx}" y="{y0 - 3.6:.1f}" text-anchor="{anchor}" font-family="Montserrat" font-weight="700" font-size="2.5" fill="#298600">{r["num"]:02d}</text>')
        for j, ln in enumerate(lines):
            out.append(f'<text x="{tx}" y="{y0 + j * 3.8:.1f}" text-anchor="{anchor}" font-size="3.1" font-weight="600" fill="#0F3300">{html.escape(ln)}</text>')
    out.append('</svg>')
    return ''.join(out)


STATUS = ('SAYMHA is an organisation in establishment. Where this document describes structures, '
          'programmes and procedures, they are commitments of the organisation, to be put into '
          'practice as each part of SAYMHA is established. Nothing here should be read as a report '
          'that a programme or partnership already exists.')


def purpose_html(d, docs, toc):
    items = ''.join(f'<li><a href="#{a}"><span class="tn">{n if d["numbered"] else ""}</span>{html.escape(t)}</a></li>' for n, t, a in toc)
    web = ''
    if d['related']:
        web = f'<div class="pp-k">Read it with</div><div class="pp-web">{web_svg(d, docs)}</div>'
    return f'''<section class="purpose">
  <div class="docmeta" data-short="{html.escape(d['short'])}" data-full="{ORG}  |  {html.escape(d['title'])}"></div>
  <h1>Purpose of this document</h1>
  <p class="pp-lead">{d['purpose']}</p>
  <div class="pp-grid">
    <div class="pp-col"><div class="pp-k">Who it is for</div><p>{d['audience']}</p><div class="pp-k" style="margin-top:7mm">Status</div><p class="pp-status">{d.get('status', STATUS)}</p></div>
    <div class="pp-col"><div class="pp-k">In this document</div><ul class="pp-toc">{items}</ul></div>
  </div>
  {web}
</section>'''


def ph(v):
    v = html.escape(v)
    return re.sub(r'(\[[^\]]+\])', r'<span class="ph">\1</span>', v)


def control_html(d, total):
    ref = f"SAYMHA/DOC/{d['num']:02d}"
    ident = ''.join(f'<tr><th>{html.escape(k)}</th><td>{ph(v)}</td></tr>' for k, v in O.IDENTITY)
    people = ''.join(f'<tr><th>{html.escape(a)}</th><td><b>{ph(b)}</b></td><td>{ph(c)}</td></tr>' for a, b, c in O.PEOPLE)
    hist = ''.join(f'<tr><td>{v}</td><td>{dt}</td><td>{html.escape(ch)}</td><td>{html.escape(by)}</td></tr>' for v, dt, ch, by in O.HISTORY)
    return f"""<section class="control">
  <h1>Organisation details and document control</h1>
  <h3>The organisation</h3>
  <table class="ctl kv">{ident}</table>
  <h3>Office-bearers</h3>
  <table class="ctl">{people}</table>
  <h3 class="pb">This document</h3>
  <table class="ctl kv">
    <tr><th>Document reference</th><td>{ref}</td></tr>
    <tr><th>Title</th><td>{html.escape(d['title'])}</td></tr>
    <tr><th>Current version</th><td>{O.VERSION}, issued {O.ISSUE_DATE}</td></tr>
    <tr><th>Document owner</th><td>{O.FOUNDER}, {O.FOUNDER_TITLE}</td></tr>
    <tr><th>Approved by</th><td>{O.FOUNDER}, {O.FOUNDER_TITLE}</td></tr>
    <tr><th>Board adoption</th><td>{ph(O.BOARD_ADOPTION)}</td></tr>
    <tr><th>Next review</th><td>{O.NEXT_REVIEW}, or earlier if the law or the organisation changes</td></tr>
  </table>
  <h3>Version history</h3>
  <table class="ctl"><tr><th>Version</th><th>Date</th><th>Change</th><th>Approved by</th></tr>{hist}</table>
  <div class="sign"><div><span></span>Signature<br><b>{O.FOUNDER}</b><br>{O.FOUNDER_TITLE}</div><div><span></span>Date</div></div>
</section>"""


def back_html(total):
    return f'''<section class="back">
  <div class="b-logo"><img src="assets/primary_reversed.svg" alt="SAYMHA logo"></div>
  <div class="b-line">One of {total} documents in the public document suite of the<br>{ORG}.<br><span class="b-id">{O.WEBSITE}</span></div>
  <div class="b-sun"></div>
</section>'''


def page(d, docs):
    total = SUITE_TOTAL
    body, toc = render_body(d)
    doc = f'''<!DOCTYPE html><html lang="en-ZA"><head><meta charset="utf-8">
<title>SAYMHA | {html.escape(d['title'])}</title>
<meta name="author" content="{PREPARED_BY}"><meta name="description" content="{html.escape(d['sub'])}">
<link rel="stylesheet" href="style.css"></head><body>
{cover_html(d, total)}
{purpose_html(d, docs, toc)}
{control_html(d, total)}
<main class="body">{body}</main>
{back_html(total)}
</body></html>'''
    return doc


def build(slugs=None):
    docs = all_docs()
    os.makedirs(os.path.join(OUT, 'pdf'), exist_ok=True)
    for n, d in sorted(docs.items()):
        if slugs and d['slug'] not in slugs and str(n) not in slugs:
            continue
        src = page(d, docs)
        hp = os.path.join(ROOT, f"{d['num']:02d}-{d['slug']}.html")
        open(hp, 'w', encoding='utf-8').write(src)
        pdf = os.path.join(OUT, 'pdf', f"SAYMHA {d['num']:02d} {d['title']}.pdf")
        HTML(hp, base_url=ROOT).write_pdf(pdf, pdf_variant=None)
        print('built', os.path.basename(pdf))


if __name__ == '__main__':
    build(sys.argv[1:] or None)
