#!/usr/bin/env python3
"""Build the internal Digital Readiness Master Plan with the suite layout.
Source: internal/23-digital-readiness-master-plan.md. Run: python3 build_plan.py
Output: 23-digital-readiness-master-plan.html here, and the PDF in ../digital-readiness/.
Needs weasyprint, markdown, Montserrat and Source Sans 3 (same as build.py)."""
import os, re
import build
from weasyprint import HTML

ROOT = build.ROOT
SRC = os.path.join(ROOT, 'internal', '23-digital-readiness-master-plan.md')
OUTDIR = os.path.join(ROOT, '..', 'digital-readiness')

EXTRA = """<style>
table.plan { font-size: 8.2pt; line-height: 1.36; table-layout: fixed; }
table.plan th, table.plan td { padding-right: 2.2mm; }
table.plan thead th:nth-child(1){width:27%} table.plan thead th:nth-child(2){width:17%}
table.plan thead th:nth-child(3){width:24%} table.plan thead th:nth-child(4){width:24%}
table.plan thead th:nth-child(5){width:8%}
table.plan tbody td:first-child { font: 400 8.2pt/1.36 'Source Sans 3', sans-serif; color: var(--ink); width: auto; padding-right: 2.2mm; }
table.plan tbody td:first-child strong { font: 700 8.2pt Montserrat, sans-serif; color: var(--green); margin-right: 1mm; }
table.plan tbody td:last-child { font: 700 7.2pt Montserrat, sans-serif; color: var(--forest); padding-right: 0; }
table.plan tbody td:nth-child(2) { color: #46563F; }
.pp-lead { font-size: 11.4pt; margin-bottom: 5mm; }
.pp-grid { display: block; }
.pp-col { margin-bottom: 5mm; }
.pp-toc { columns: 2; column-gap: 8mm; }
.pp-toc li { font-size: 8.4pt; break-inside: avoid; margin-bottom: .6mm; }
.pp-col p { font-size: 9pt; }
</style>"""


def patched_page(d, docs):
    build.SUITE_TOTAL = 23
    src = build.page(d, docs)
    src = src.replace('Document 23 of 23', 'Internal working plan')
    src = src.replace('One of 23 documents in the public document suite of the', 'Internal working plan of the')
    src = re.sub(r'<table>(\s*<thead>\s*<tr>\s*<th>Task)', r'<table class="plan">\1', src)
    return src.replace('</head>', EXTRA + '</head>')


if __name__ == '__main__':
    d = build.load(SRC)
    docs = {d['num']: d}
    html = patched_page(d, docs)
    hp = os.path.join(ROOT, '23-digital-readiness-master-plan.html')
    open(hp, 'w', encoding='utf-8').write(html)
    os.makedirs(OUTDIR, exist_ok=True)
    pdf = os.path.join(OUTDIR, 'SAYMHA Digital Readiness Master Plan.pdf')
    HTML(hp, base_url=ROOT).write_pdf(pdf)
    print('built', pdf)
