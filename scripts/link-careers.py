#!/usr/bin/env python3
"""Rebuild the careers list on every degree in docs/source-data/degrees.json.

A degree's careers are every career the federal CIP 2020 to SOC 2018
crosswalk ties to its cip_codes (joined to careers.json on soc_code), plus
its hand picks in career-picks.json, sorted by title.

Download the crosswalk from NCES first:
  https://nces.ed.gov/ipeds/cipcode/Files/CIP2020_SOC2018_Crosswalk.xlsx

Usage:
  python3 scripts/link-careers.py <crosswalk.xlsx>           # dry run, prints a report
  python3 scripts/link-careers.py <crosswalk.xlsx> --write   # also rewrites degrees.json
"""
import collections
import json
import sys
import xml.etree.ElementTree as ET
import zipfile
from pathlib import Path

DATA = Path(__file__).resolve().parent.parent / 'docs' / 'source-data'

# SOC codes ending in 9 are "All Other" groups. careers.json stands one
# specific job in for each, so a crosswalk link to the group would claim that
# job for every major in it. Those careers get hand picks instead. Biologists
# is the exception: it is the whole group.
KEEP_CATCHALL = {'19-1029'}


def read_sheet(path, name):
    """Rows of one sheet in an xlsx file, without any library."""
    ns = {'m': 'http://schemas.openxmlformats.org/spreadsheetml/2006/main',
          'r': 'http://schemas.openxmlformats.org/officeDocument/2006/relationships'}
    z = zipfile.ZipFile(path)
    shared = [''.join(t.text or '' for t in si.iter('{%s}t' % ns['m']))
              for si in ET.fromstring(z.read('xl/sharedStrings.xml')).findall('m:si', ns)]
    rels = {r.get('Id'): r.get('Target') for r in ET.fromstring(z.read('xl/_rels/workbook.xml.rels'))}
    sheet = next(s for s in ET.fromstring(z.read('xl/workbook.xml')).find('m:sheets', ns) if s.get('name') == name)
    target = rels[sheet.get('{%s}id' % ns['r'])].lstrip('/')
    root = ET.fromstring(z.read(target if target.startswith('xl/') else 'xl/' + target))
    rows = []
    for row in root.iter('{%s}row' % ns['m']):
        cells = []
        for c in row.findall('m:c', ns):
            v = c.find('m:v', ns)
            cells.append(None if v is None else shared[int(v.text)] if c.get('t') == 's' else v.text)
        rows.append(cells)
    return rows


def main():
    args = [a for a in sys.argv[1:] if not a.startswith('--')]
    if not args:
        sys.exit(__doc__)
    write = '--write' in sys.argv

    soc_by_cip = collections.defaultdict(list)
    for cip, _, soc, _ in read_sheet(args[0], 'CIP-SOC')[1:]:
        soc_by_cip[cip].append(soc)

    careers = json.loads((DATA / 'careers.json').read_text())['careers']
    by_soc = {c['soc_code']: c for c in careers}
    title = {c['id']: c['title'] for c in careers}
    picks = {p['degree']: p['careers'] for p in json.loads((DATA / 'career-picks.json').read_text())['picks']}
    doc = json.loads((DATA / 'degrees.json').read_text())
    degree_ids = {d['id'] for d in doc['degrees']}

    bad = [(d, c) for d, cs in picks.items() for c in cs if c not in title] + [(d, None) for d in picks if d not in degree_ids]
    missing = [(d['id'], c) for d in doc['degrees'] for c in d['cip_codes'] if c not in soc_by_cip]
    if bad or missing:
        sys.exit(f'bad picks: {bad}\nCIP codes not in the crosswalk: {missing}')

    def eligible(soc):
        if soc not in by_soc or soc.startswith('25-1'):  # 25-1xxx: college teaching, needs a doctorate
            return False
        return not soc.endswith('9') or soc in KEEP_CATCHALL

    counts = collections.Counter()
    for d in doc['degrees']:
        found = {by_soc[s]['id'] for c in d['cip_codes'] for s in soc_by_cip[c] if eligible(s)}
        d['careers'] = sorted(found | set(picks.get(d['id'], [])), key=lambda c: title[c].lower())
        counts[len(d['careers'])] += 1

    linked = {c for d in doc['degrees'] for c in d['careers']}
    print(f"{sum(len(d['careers']) for d in doc['degrees'])} links, careers per degree {sorted(counts.items())}")
    print(f"{len(linked)} of {len(careers)} careers linked")
    print('degrees with none:', [d['id'] for d in doc['degrees'] if not d['careers']])
    if write:
        (DATA / 'degrees.json').write_text(json.dumps(doc, ensure_ascii=False, indent=2) + '\n')
        print('wrote', DATA / 'degrees.json')


if __name__ == '__main__':
    main()
